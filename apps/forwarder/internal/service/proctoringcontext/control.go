// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

package proctoringcontext

import (
	"context"
	"encoding/json"
	"errors"
	"fmt"

	"cloud.google.com/go/firestore"

	"google.golang.org/grpc/codes"
	"google.golang.org/grpc/status"

	"github.com/imdario/mergo"

	"github.com/oat-sa/proctoring/apps/go-shared/pkg/models"
	"github.com/oat-sa/proctoring/apps/go-shared/pkg/routes/store"
	"github.com/rs/zerolog"
	"strings"
)

func NewContextControlService(
	firestoreStorage *store.FirestoreStorage,
	logger *zerolog.Logger,
	prefix string,
	prefixSeparator string,
) *ContextControlService {
	return &ContextControlService{
		firestoreStorage: firestoreStorage,
		log:              logger,
		prefix:           []byte(prefix),
		prefixSeparator:  []byte(prefixSeparator),
	}
}

type ContextControlService struct {
	firestoreStorage *store.FirestoreStorage
	log              *zerolog.Logger
	prefix           []byte
	prefixSeparator  []byte
}

func (ccs *ContextControlService) InjectInteractionToContext(ctx context.Context, message *models.Message) error {
	key := getKey(ccs.Prefix(), ccs.PrefixSeparator(), message.ContextID, message)

	if err := ccs.resolveContextMapping(ctx, message); err != nil {
		ccs.log.Error().
			Err(err).
			Msg("Error in resolveContextMapping")
		return err
	}

	docRef := ccs.firestoreStorage.GetProctoringDocRef(key)
	return ccs.firestoreStorage.
		RunTransaction(ctx, func(ctx context.Context, transaction *firestore.Transaction) error {
			value, err := transaction.Get(docRef)
			if err != nil && status.Code(err) != codes.NotFound {
				return err
			}

			doc, err := loadMessageFromMap(value.Data())
			if err != nil {
				ccs.log.Error().Err(err).Msg("Error in loadMessageFromMap")
				return err
			}
			storingMessage, err := ccs.resolvePersistedMessage(doc, message)
			if err != nil {
				ccs.log.Error().Err(err).Msg("Error in resolvePersistedMessage")
				return err
			}

			jsonMsg, _ := json.Marshal(storingMessage)
			ccs.log.Info().Bytes("jsonMsg", jsonMsg).Msg("persisting resolved interaction message")
			ccs.log.Info().
				Str("assessmentID", storingMessage.DeliveryExecutionID).
				Str("tenantID", storingMessage.TenantID).
				Msg("putting new interaction for assessment")

			var interaction map[string]interface{}
			err = json.Unmarshal(jsonMsg, &interaction)
			if err != nil {
				ccs.log.Error().Err(err).Msg("failed to unmarshall")
				return err
			}
			return transaction.Set(docRef, interaction, firestore.MergeAll)
		})
}

func (ccs *ContextControlService) Prefix() string {
	return string(ccs.prefix)
}

func (ccs *ContextControlService) PrefixSeparator() string {
	return string(ccs.prefixSeparator)
}

func (ccs *ContextControlService) resolveContextMapping(ctx context.Context, message *models.Message) error {
	contextMappingKey := getExecToCtxMappingKey(message.DeliveryExecutionID)

	oldContextMap, err := ccs.firestoreStorage.Get(ctx, contextMappingKey)
	if !errors.Is(err, store.ErrNotFound) && err != nil {
		return err
	}

	oldContextBytes, err := json.Marshal(oldContextMap)
	if err != nil {
		ccs.log.Error().
			Err(err).
			Msg("Error in resolveContextMapping:json.Marshal")
		return err
	}

	oldContext := string(oldContextBytes)

	if oldContext != message.ContextID {
		ccs.log.Debug().
			Str("context", message.ContextID).
			Str("assessment", message.DeliveryExecutionID).
			Msg("put in context")
		if err := ccs.firestoreStorage.Put(ctx, contextMappingKey, map[string]interface{}{"ContextID": message.ContextID}); err != nil {
			return err
		}
		if oldContextBytes != nil {
			ccs.log.Debug().
				Str("context", oldContext).
				Str("assessment", message.DeliveryExecutionID).
				Msg("remove from old context")
			if err := ccs.firestoreStorage.Delete(ctx, getKey(ccs.Prefix(), ccs.PrefixSeparator(), oldContext, message)); err != nil {
				return err
			}
		}
	}

	return nil
}

func (ccs *ContextControlService) resolvePersistedMessage(
	storedMessage *models.Message,
	newMessage *models.Message,
) (*models.Message, error) {
	if storedMessage != nil {
		if newMessage.PublicationTimestamp >= storedMessage.PublicationTimestamp {
			ccs.log.Debug().Msg("update interaction by latest data")
			if err := mergo.Merge(storedMessage, newMessage, mergo.WithOverride); err != nil {
				return nil, err
			}
			return storedMessage, nil
		}
		ccs.log.Debug().Msg("add missed old data to latest interaction")
		if err := mergo.Merge(newMessage, storedMessage, mergo.WithOverride); err != nil {
			return nil, err
		}
		return newMessage, nil
	}
	ccs.log.Debug().Msg("add first interaction")
	return newMessage, nil
}

func getKey(prefix, sep, proctoringContext string, message *models.Message) []byte {
	return []byte(strings.Join([]string{"", prefix, message.TenantID, proctoringContext, message.DeliveryExecutionID}, sep))
}

func getExecToCtxMappingKey(deliveryExecutionID string) []byte {
	return []byte(fmt.Sprintf("exectoctxmapping_%s", deliveryExecutionID))
}

func loadMessageFromMap(m map[string]interface{}) (*models.Message, error) {
	var message *models.Message
	data, err := json.Marshal(m)
	if err == nil {
		err = json.Unmarshal(data, &message)
	}

	return message, err
}
