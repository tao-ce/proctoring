// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

package events

import (
	"context"
	"encoding/json"

	"cloud.google.com/go/pubsub/v2"
	"github.com/oat-sa/proctoring/apps/forwarder/internal/providers/transformer"
	"github.com/oat-sa/proctoring/apps/go-shared/pkg/models"
	"github.com/rs/zerolog"
)

type Pubsub interface {
	ReceiveToChannel(context.Context, chan *pubsub.Message) error
}

func Consume(ctx context.Context, msgs chan *models.DeliveryMessage, psQueueSize int, ps Pubsub, log *zerolog.Logger) error {
	psMsgs := make(chan *pubsub.Message, psQueueSize)

	go func() {
		for msg := range psMsgs {
			// Carry the ack/nack callbacks downstream so the message is
			// acknowledged only after processing succeeds. Previously the
			// message was acked here, before the Firestore write, which meant a
			// failed write (e.g. "Too much contention" / ABORTED) silently lost
			// the interaction instead of being redelivered.
			msgs <- &models.DeliveryMessage{
				Message: toModel(msg, log),
				Ack:     msg.Ack,
				Nack:    msg.Nack,
			}
		}

		close(msgs)
	}()

	return ps.ReceiveToChannel(ctx, psMsgs)
}

func toModel(msg *pubsub.Message, log *zerolog.Logger) *models.Message {
	var wrapper transformer.Wrapper
	if err := json.Unmarshal(msg.Data, &wrapper); err != nil {
		log.Error().Err(err).Msg("error while unmarshalling pubsub message")
		panic(err)
	}
	msgServiceData := &transformer.MessageServiceData{Attributes: msg.Attributes, ID: msg.ID, PubTS: msg.PublishTime.UnixMilli()}

	switch wrapper.Headers["type"] {
	case transformer.ProctoringAssessmentInteraction:
		message, err := transformer.TransformProctoringAssessmentInteractionToMessage(wrapper, msgServiceData)
		if err != nil {
			log.Error().Err(err).Msg("error while transforming ProctoringAssessmentInteraction to message")
			panic(err)
		}
		return message
	case transformer.TestRunnerInteraction:
		message, err := transformer.TransformTestRunnerInteractionToMessage(wrapper, msgServiceData)
		if err != nil {
			log.Error().Err(err).Msg("error while transforming TestRunnerInteraction to message")
			panic(err)
		}
		return message
	default:
		panic("unexpected message type")
	}
}
