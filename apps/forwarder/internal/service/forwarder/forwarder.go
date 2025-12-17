// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

package forwarder

import (
	"context"
	"errors"
	"sync"

	"github.com/oat-sa/proctoring/apps/forwarder/internal/service/proctoringcontext"
	"github.com/oat-sa/proctoring/apps/go-shared/pkg/models"
	"github.com/rs/zerolog"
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

func (f Forwarder) Start(ctx context.Context, numWorkers int, msgChan <-chan *models.Message, wg *sync.WaitGroup) {
	for i := 0; i < numWorkers; i++ {
		wg.Add(1)
		go f.listen(ctx, i, msgChan, wg)
	}
}

func (f Forwarder) listen(ctx context.Context, id int, msgChan <-chan *models.Message, wg *sync.WaitGroup) {
	defer wg.Done()

	for msg := range msgChan {
		log := getLogger(f, msg, id)

		log.Debug().
			Int("WorkerID", id).
			Msg("message received")
		if err := f.processMessage(ctx, id, msg); err != nil {
			log.Error().
				Err(err).
				Msg("could not forward message")
		}
	}
}

func getLogger(f Forwarder, msg *models.Message, id int) zerolog.Logger {
	log := f.log.With().
		Str("msg_id", msg.ID).
		Int("worker_id", id).
		Str("tenant_id", msg.TenantID).
		Str("lti_context_id", msg.ContextID).
		Str("delivery_execution_id", msg.DeliveryExecutionID).
		Logger()
	return log
}

func (f Forwarder) processMessage(ctx context.Context, id int, msg *models.Message) error {
	if msg.ContextID == "" || msg.TenantID == "" || msg.DeliveryExecutionID == "" {
		return errMissingFields
	}
	if err := f.contextControlSvc.InjectInteractionToContext(ctx, msg); err != nil {
		log := getLogger(f, msg, id)

		log.Error().
			Err(err).
			Msg("could not store message in firestore")
	}

	return nil
}
