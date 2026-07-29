// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

package transformer

import (
	"encoding/json"

	"github.com/oat-sa/proctoring/apps/go-shared/pkg/models"
)

const (
	ProctoringAssessmentInteraction   = "App\\Messenger\\Message\\ProctoringAssessmentInteraction"
	TestRunnerInteraction             = "App\\Messenger\\Message\\InteractionMessage"
	TransportConfigurationKey         = "X-Message-Stamp-App\\Messenger\\Stamp\\MetadataStamp"
	FallbackTransportConfigurationKey = "X-Message-Stamp-Enqueue\\MessengerAdapter\\EnvelopeItem\\TransportConfiguration"
)

type Wrapper struct {
	Body    string            `json:"body"`   // this is coming from PHP enqueue
	Headers map[string]string `map:"headers"` // this is coming from PHP enqueue
}

type TestRunnerInteractionBody struct {
	Payload map[string]interface{} `json:"payload"` // this is coming from PHP enqueue
	Version string                 `json:"version"` // this is coming from PHP enqueue
}

type ProctoringAssessmentInteractionBody struct {
	AssessmentStatus string `json:"assessmentStatus"`
	ContextID        string `json:"contextId"`
	AssessmentID     string `json:"assessmentId"`
	TenantID         string `json:"tenantId"`
}

type MessageServiceData struct {
	Attributes map[string]string
	ID         string
	PubTS      int64
}

func TransformProctoringAssessmentInteractionToMessage(
	wrapper Wrapper,
	msgServiceData *MessageServiceData,
) (*models.Message, error) {
	var proctoringAssessmentInteractionBody ProctoringAssessmentInteractionBody
	if err := json.Unmarshal([]byte(wrapper.Body), &proctoringAssessmentInteractionBody); err != nil {
		return nil, err
	}

	data := map[string]interface{}{
		"deliveryExecution": map[string]interface{}{
			"status": proctoringAssessmentInteractionBody.AssessmentStatus,
		},
	}
	return &models.Message{
		Attributes:           msgServiceData.Attributes,
		ID:                   msgServiceData.ID,
		ContextID:            proctoringAssessmentInteractionBody.ContextID,
		DeliveryExecutionID:  proctoringAssessmentInteractionBody.AssessmentID,
		TenantID:             proctoringAssessmentInteractionBody.TenantID,
		Data:                 data,
		PublicationTimestamp: msgServiceData.PubTS,
	}, nil
}

func TransformTestRunnerInteractionToMessage(
	wrapper Wrapper,
	msgServiceData *MessageServiceData,
) (*models.Message, error) {
	contextID := ""
	var testRunnerInteractionBody TestRunnerInteractionBody
	if err := json.Unmarshal([]byte(wrapper.Body), &testRunnerInteractionBody); err != nil {
		return nil, err
	}
	transConfig := wrapper.Headers[TransportConfigurationKey]
	var m []map[string]interface{}
	err := json.Unmarshal([]byte(transConfig), &m)

	if err == nil {
		contextID = m[0]["contextId"].(string)
	} else {
		fallbackTransConfig := wrapper.Headers[FallbackTransportConfigurationKey]
		err = json.Unmarshal([]byte(fallbackTransConfig), &m)

		if err != nil {
			return nil, err
		}

		contextID = m[0]["metadata"].(map[string]interface{})["key"].(string)
	}

	payload := testRunnerInteractionBody.Payload

	return &models.Message{
		Attributes:           msgServiceData.Attributes,
		ID:                   msgServiceData.ID,
		ContextID:            contextID,
		TenantID:             payload["tenantId"].(string),
		DeliveryExecutionID:  payload["deliveryExecution"].(map[string]interface{})["id"].(string),
		Data:                 payload,
		PublicationTimestamp: msgServiceData.PubTS,
	}, nil
}
