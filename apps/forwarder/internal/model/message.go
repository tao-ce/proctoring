// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

package model

type Message struct {
	ID                  string
	CtxID               string
	TenantID            string
	DeliveryExecutionID string
	Data                []byte
}
