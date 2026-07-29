// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

package events

import (
	"context"
	"encoding/json"
	"errors"
	"math/rand"
	"reflect"
	"strconv"
	"sync"
	"testing"
	"time"

	"github.com/oat-sa/proctoring/apps/forwarder/internal/providers/transformer"
	"github.com/oat-sa/proctoring/apps/go-shared/pkg/models"

	"github.com/rs/zerolog"

	"cloud.google.com/go/pubsub/v2"
)

type mockPubsub struct {
	execReceiveToChannel func(messages chan *pubsub.Message) error
	execAckMessage       func(id string) error
}

func (m mockPubsub) ReceiveToChannel(_ context.Context, messages chan *pubsub.Message) error {
	return m.execReceiveToChannel(messages)
}

func (m mockPubsub) AckMessage(id string) error {
	return m.execAckMessage(id)
}

var (
	log = &zerolog.Logger{}
)

func init() {
	log.Level(zerolog.Disabled)
}

func TestConsume(t *testing.T) {
	expectErr := errors.New("test err")
	nMsgs := 10

	var psMsgs []*pubsub.Message
	expectedMsgs := make(map[string]*models.Message, nMsgs)
	for i := 0; i < nMsgs; i++ {
		var inputMsg *pubsub.Message
		var expectedMessage *models.Message
		if i%2 == 0 {
			inputMsg, expectedMessage = provideTestRunnerInteraction()
		} else {
			inputMsg, expectedMessage = provideProctoringAssessmentInteractionMessage()
		}

		psMsgs = append(psMsgs, inputMsg)
		expectedMsgs[expectedMessage.ID] = expectedMessage
	}
	m := mockPubsub{
		execReceiveToChannel: func(messages chan *pubsub.Message) error {
			for i := 0; i < nMsgs; i++ {
				messages <- psMsgs[i]
			}

			close(messages)
			return expectErr
		},

		execAckMessage: func(id string) error {
			if id != "ID9" {
				return nil
			} else {
				return expectErr
			}
		},
	}

	wg := sync.WaitGroup{}
	wg.Add(1)
	msgs := make(chan *models.DeliveryMessage, 10)
	go testConsume(nMsgs, expectedMsgs, msgs, &wg, t)
	if err := Consume(context.Background(), msgs, 10, m, log); err != nil {
		if err != expectErr {
			t.Errorf("expected to get error='%v' but got error='%v'", expectErr, err)
		}
	} else {
		t.Errorf("expected to get error='%v' but got nothing", expectErr)
	}

	wg.Wait()
}

func TestToModelWithProctoringAssessmentInteraction(t *testing.T) {
	input, expectedMessage := provideProctoringAssessmentInteractionMessage()

	if gotMsg := toModel(input, log); !reflect.DeepEqual(expectedMessage, gotMsg) {
		t.Errorf("expected to receive message=%+v but got message=%+v", expectedMessage, gotMsg)
	}
}

func TestToModelWithTestRunnerInteraction(t *testing.T) {
	input, expectedMessage := provideTestRunnerInteraction()

	if gotMsg := toModel(input, log); !reflect.DeepEqual(expectedMessage, gotMsg) {
		t.Errorf("expected to receive message=%+v but got message=%+v", expectedMessage, gotMsg)
	}
}

func TestToModelUnexpectedInteractionType(t *testing.T) {
	expectedEnvelope := transformer.Wrapper{
		Body: "BODY",
		Headers: map[string]string{
			"type": "",
		},
	}
	var (
		expectedMsgID = "ID"
		expectedPubTs = time.Now()
	)

	marshaledData, _ := json.Marshal(expectedEnvelope)
	input := &pubsub.Message{
		ID:          expectedMsgID,
		Data:        marshaledData,
		PublishTime: expectedPubTs,
	}

	defer func() {
		if r := recover(); r == nil {
			t.Errorf("The code did not panic")
		}
	}()
	_ = toModel(input, log)
}

func testConsume(expectMsgs int, expectedMsgs map[string]*models.Message, msgs chan *models.DeliveryMessage, wg *sync.WaitGroup, t *testing.T) {
	var n int
	for env := range msgs {
		msg := env.Message
		if !reflect.DeepEqual(msg, expectedMsgs[msg.ID]) {
			t.Errorf("expected to receive message=%+v but got message=%+v", expectedMsgs[msg.ID], msg)
		}

		n++
	}

	if n != expectMsgs {
		t.Errorf("expected to receive '%d' messages but got '%d'", expectMsgs, n)
	}

	wg.Done()
}

func provideProctoringAssessmentInteractionMessage() (*pubsub.Message, *models.Message) {
	expectedMsgId := strconv.Itoa(rand.Int())
	expectedPubTs := time.Now()
	expectedAssessmentID := "assessmentID"
	expectedTenantID := "tenantId"
	expectedContextID := "context"
	expectedAssessmentStatus := "AUTHORIZED"

	expectedBody := &transformer.ProctoringAssessmentInteractionBody{
		AssessmentStatus: expectedAssessmentStatus,
		ContextID:        expectedContextID,
		AssessmentID:     expectedAssessmentID,
		TenantID:         expectedTenantID,
	}
	marshaledBody, _ := json.Marshal(expectedBody)
	expectedEnvelope := &transformer.Wrapper{
		Body: string(marshaledBody),
		Headers: map[string]string{
			"type": transformer.ProctoringAssessmentInteraction,
		},
	}
	data := map[string]interface{}{
		"deliveryExecution": map[string]interface{}{
			"status": expectedAssessmentStatus,
		},
	}

	marshaledData, _ := json.Marshal(expectedEnvelope)
	inputPubSubMsg := &pubsub.Message{
		ID:          expectedMsgId,
		Data:        marshaledData,
		PublishTime: time.Now(),
	}
	expectedMessage := &models.Message{
		ID:                   expectedMsgId,
		ContextID:            expectedContextID,
		TenantID:             expectedTenantID,
		DeliveryExecutionID:  expectedAssessmentID,
		Data:                 data,
		PublicationTimestamp: expectedPubTs.UnixMilli(),
	}
	return inputPubSubMsg, expectedMessage
}

func provideTestRunnerInteraction() (*pubsub.Message, *models.Message) {
	expectedMsgId := strconv.Itoa(rand.Int())
	expectedPubTs := time.Now()
	expectedDeliveryExecutionID := "deliveryExecutionID"
	expectedTenantID := "tenantId"
	expectedContextID := "context"

	expectedBody := &transformer.TestRunnerInteractionBody{
		Version: "version",
		Payload: map[string]interface{}{
			"tenantId":          expectedTenantID,
			"deliveryExecution": map[string]interface{}{"id": expectedDeliveryExecutionID},
		},
	}
	marshaledBody, _ := json.Marshal(expectedBody)
	expectedEnvelope := transformer.Wrapper{
		Body: string(marshaledBody),
		Headers: map[string]string{
			"type":                                transformer.TestRunnerInteraction,
			transformer.TransportConfigurationKey: "[{\"contextId\":\"context\"}]",
		},
	}
	marshaledData, _ := json.Marshal(expectedEnvelope)
	inputPubSubMsg := &pubsub.Message{
		ID:          expectedMsgId,
		Data:        marshaledData,
		PublishTime: expectedPubTs,
	}
	expectedMessage := &models.Message{
		ID:                   expectedMsgId,
		ContextID:            expectedContextID,
		TenantID:             expectedTenantID,
		DeliveryExecutionID:  expectedDeliveryExecutionID,
		Data:                 expectedBody.Payload,
		PublicationTimestamp: expectedPubTs.UnixMilli(),
	}

	return inputPubSubMsg, expectedMessage
}

func provideTestRunnerInteractionWithFallBackTransportConfiguration() (*pubsub.Message, *models.Message) {
	expectedMsgId := strconv.Itoa(rand.Int())
	expectedPubTs := time.Now()
	expectedDeliveryExecutionID := "deliveryExecutionID"
	expectedTenantID := "tenantId"
	expectedContextID := "context"

	expectedBody := &transformer.TestRunnerInteractionBody{
		Version: "version",
		Payload: map[string]interface{}{
			"tenantId":          expectedTenantID,
			"deliveryExecution": map[string]interface{}{"id": expectedDeliveryExecutionID},
		},
	}
	marshaledBody, _ := json.Marshal(expectedBody)
	expectedEnvelope := transformer.Wrapper{
		Body: string(marshaledBody),
		Headers: map[string]string{
			"type": transformer.TestRunnerInteraction,
			transformer.FallbackTransportConfigurationKey: "[{\"metadata\":{\"key\": \"context\"}}]",
		},
	}
	marshaledData, _ := json.Marshal(expectedEnvelope)
	inputPubSubMsg := &pubsub.Message{
		ID:          expectedMsgId,
		Data:        marshaledData,
		PublishTime: expectedPubTs,
	}
	expectedMessage := &models.Message{
		ID:                   expectedMsgId,
		ContextID:            expectedContextID,
		TenantID:             expectedTenantID,
		DeliveryExecutionID:  expectedDeliveryExecutionID,
		Data:                 expectedBody.Payload,
		PublicationTimestamp: expectedPubTs.UnixMilli(),
	}

	return inputPubSubMsg, expectedMessage
}
