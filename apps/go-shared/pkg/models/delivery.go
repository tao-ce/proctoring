// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

package models

// DeliveryMessage couples a decoded Message with the acknowledgement callbacks
// of the underlying transport message (e.g. a Pub/Sub message). It lets the
// processing stage acknowledge a message only after it has been handled:
// Ack on success, Nack on a transient failure so the message is redelivered
// instead of being silently lost.
type DeliveryMessage struct {
	Message *Message
	Ack     func()
	Nack    func()
}
