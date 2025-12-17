// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

package consumer

import (
	"context"

	"cloud.google.com/go/pubsub"
)

type Client struct {
	c   *pubsub.Client
	sub *pubsub.Subscription
}

func NewClient(ctx context.Context, projectID, subscriptionID string) (*Client, error) {
	c, err := pubsub.NewClient(ctx, projectID)
	if err != nil {
		return nil, err
	}

	return &Client{
		c:   c,
		sub: c.Subscription(subscriptionID),
	}, nil
}

func (c *Client) ReceiveToChannel(ctx context.Context, msgs chan *pubsub.Message) error {
	if err := c.sub.Receive(ctx, func(ctx context.Context, msg *pubsub.Message) {
		msgs <- msg
	}); err != nil {
		close(msgs)
		return err
	}

	return nil
}
