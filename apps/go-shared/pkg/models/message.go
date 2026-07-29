// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

package models

type Message struct {
	Attributes           map[string]string      `json:"-"`
	ID                   string                 `json:"id"`
	ContextID            string                 `json:"contextId"`
	TenantID             string                 `json:"tenantId"`
	DeliveryExecutionID  string                 `json:"deliveryExecutionId"`
	Data                 map[string]interface{} `json:"data"`
	PublicationTimestamp int64                  `json:"publicationTimestamp"`
}
