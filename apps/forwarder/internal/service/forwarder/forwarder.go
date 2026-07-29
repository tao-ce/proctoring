// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

package forwarder

import (
	"context"
	"errors"
	"hash/fnv"
	"sync"

	"github.com/oat-sa/proctoring/apps/forwarder/internal/config"
	"github.com/oat-sa/proctoring/apps/forwarder/internal/service/proctoringcontext"
	"github.com/oat-sa/proctoring/apps/go-shared/pkg/models"
	"github.com/rs/zerolog"
	"go.opentelemetry.io/otel"
	"go.opentelemetry.io/otel/attribute"
	"go.opentelemetry.io/otel/codes"
	"go.opentelemetry.io/otel/propagation"
	"go.opentelemetry.io/otel/trace"
)

var errMissingFields = errors.New("message is missing mandatory fields")

type Sender interface {
	SendMessage(context.Context, *models.Message, string) error
}

type Forwarder struct {
	contextControlSvc *proctoringcontext.ContextControlService
	log               *zerolog.Logger
}

func NewForwarder(
	contextControlSvc *proctoringcontext.ContextControlService,
	logger *zerolog.Logger,
) *Forwarder {
	return &Forwarder{
		contextControlSvc: contextControlSvc,
		log:               logger,
	}
}

func (f Forwarder) Start(ctx context.Context, cfg *config.Config, msgChan <-chan *models.DeliveryMessage, wg *sync.WaitGroup) {
	if cfg.ServiceConfig.Workers < 1 {
		cfg.ServiceConfig.Workers = 1
	}
	// Per-worker channels with affinity: each message is routed to a fixed worker
	// by hashing its DeliveryExecutionID, so all interactions for the same
	// assessment are processed serially by one worker. This prevents concurrent
	// Firestore transactions on the same document, which is the root cause of the
	// "Too much contention on these documents" (ABORTED) errors.
	workerChans := make([]chan *models.DeliveryMessage, cfg.ServiceConfig.Workers)
	for i := 0; i < cfg.ServiceConfig.Workers; i++ {
		workerChans[i] = make(chan *models.DeliveryMessage, 1)
		wg.Add(1)
		go f.listen(ctx, cfg, i, workerChans[i], wg)
	}

	wg.Add(1)
	go func() {
		defer wg.Done()
		defer func() {
			for _, ch := range workerChans {
				close(ch)
			}
		}()
		for env := range msgChan {
			workerChans[workerIndex(env.Message.DeliveryExecutionID, cfg.ServiceConfig.Workers)] <- env
		}
	}()
}

// workerIndex maps a routing key to a worker slot in [0, n) using a stable hash,
// guaranteeing the same key always lands on the same worker.
func workerIndex(key string, n int) int {
	if n <= 1 {
		return 0
	}
	h := fnv.New32a()
	_, _ = h.Write([]byte(key))
	return int(h.Sum32() % uint32(n))
}

func (f Forwarder) listen(ctx context.Context, cfg *config.Config, id int, msgChan <-chan *models.DeliveryMessage, wg *sync.WaitGroup) {
	defer wg.Done()
	otel.SetTextMapPropagator(
		propagation.NewCompositeTextMapPropagator(
			propagation.TraceContext{},
			propagation.Baggage{},
		),
	)
	for env := range msgChan {
		wg.Add(1)
		f.handleMessage(ctx, cfg, id, env, wg)
	}
}

func (f Forwarder) handleMessage(ctx context.Context, cfg *config.Config, id int, env *models.DeliveryMessage, wg *sync.WaitGroup) {
	defer wg.Done()
	msg := env.Message
	parentCtx := otel.GetTextMapPropagator().Extract(
		ctx,
		propagation.MapCarrier(msg.Attributes),
	)
	ctx, span := otel.Tracer("pubsub-consumer").Start(
		parentCtx,
		"handle a message from "+cfg.PubsubConfig.SubscriptionID,
		trace.WithSpanKind(trace.SpanKindConsumer),
		trace.WithAttributes(
			attribute.String("messaging.system", "gcp_pubsub"),
			attribute.String("messaging.operation.type", "receive"),
			attribute.String("messaging.destination.subscription.name", cfg.PubsubConfig.SubscriptionID),
			attribute.String("messaging.message.id", msg.ID),
		),
	)
	defer span.End()
	log := f.getLogger(ctx, msg, id)
	log.Debug().
		Int("WorkerID", id).
		Msg("message received")

	err := f.processMessage(ctx, &log, msg)
	switch {
	case err == nil:
		env.Ack()
	case errors.Is(err, errMissingFields):
		// Permanent failure: the message can never succeed, so ack (drop) it
		// instead of nacking to avoid an endless redelivery loop.
		log.Error().
			Err(err).
			Msg("dropping malformed message")
		span.RecordError(err)
		span.SetStatus(codes.Error, "malformed pubsub message")
		span.SetAttributes(attribute.String("error.type", "missing_fields"))
		env.Ack()
	default:
		// Transient failure (e.g. Firestore "Too much contention" / ABORTED):
		// nack so Pub/Sub redelivers later with its retry backoff, instead of
		// silently losing the interaction.
		log.Error().
			Err(err).
			Msg("could not forward message; nacking for retry")
		span.RecordError(err)
		span.SetStatus(codes.Error, "pubsub message processing failed")
		span.SetAttributes(attribute.String("error.type", "transient_processing_error"))
		env.Nack()
	}
}

func (f Forwarder) getLogger(ctx context.Context, msg *models.Message, id int) zerolog.Logger {
	lgCtx := f.log.With().
		Str("msg_id", msg.ID).
		Int("worker_id", id).
		Str("tenant_id", msg.TenantID).
		Str("lti_context_id", msg.ContextID).
		Str("delivery_execution_id", msg.DeliveryExecutionID)
	sc := trace.SpanContextFromContext(ctx)
	if sc.IsValid() {
		lgCtx = lgCtx.
			Str("trace_id", sc.TraceID().String()).
			Str("span_id", sc.SpanID().String())
	}
	return lgCtx.Logger()
}

func (f Forwarder) processMessage(ctx context.Context, log *zerolog.Logger, msg *models.Message) error {
	if msg.ContextID == "" || msg.TenantID == "" || msg.DeliveryExecutionID == "" {
		return errMissingFields
	}
	// Return the error so the caller can decide whether to ack or nack. A
	// Firestore failure here (e.g. contention) must trigger a nack so the
	// message is redelivered rather than dropped.
	return f.contextControlSvc.InjectInteractionToContext(ctx, log, msg)
}
