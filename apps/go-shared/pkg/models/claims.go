// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

package models

import (
	"encoding/json"
	"errors"
	"fmt"
)

var (
	errEmptyCtxID    = errors.New("empty context id")
	errCtxNotInClaim = errors.New("context is not present in custom groups claim")
)

type LtiContext struct {
	ID    string `json:"id"`
	Label string `json:"label"`
}

type CustomClaims struct {
	Groups         []LtiContext `json:"groups.allContexts"`
	NrpsURLPattern string       `json:"groups.nrpsUrlPattern"`
}

type Claims struct {
	Context         LtiContext `json:"https://purl.imsglobal.org/spec/lti/claim/context"`
	NrpsRoleService struct {
		URL string `json:"context_memberships_url"`
	} `json:"https://purl.imsglobal.org/spec/lti-nrps/claim/namesroleservice"`
	LaunchPresentation struct {
		Locale string `json:"locale"`
	} `json:"https://purl.imsglobal.org/spec/lti/claim/launch_presentation"`
	ExpiredAt        float64      `json:"exp"`
	RegistrationID   string       `json:"registrationId"`
	ProctorSessionID string       `json:"proctorSessionId"`
	Custom           CustomClaims `json:"https://purl.imsglobal.org/spec/lti/claim/custom"`
}

func (c LtiContext) GetLabel() string {
	if c.Label == "" {
		return c.ID
	}

	return c.Label
}

func (c *Claims) GetContext(contextID string) (*LtiContext, error) {
	if contextID == "" {
		return nil, errEmptyCtxID
	}

	if c.Context.ID == contextID {
		return &c.Context, nil
	}

	for _, group := range c.Custom.Groups {
		if group.ID == contextID {
			return &group, nil
		}
	}

	return nil, fmt.Errorf("%w: %s", errCtxNotInClaim, contextID)
}

func (c *CustomClaims) UnmarshalJSON(data []byte) error {
	type tmp CustomClaims
	err := json.Unmarshal(data, (*tmp)(c))
	if err != nil {
		return nil
	}

	return err
}

type ContextType string
