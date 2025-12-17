// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

package main

import (
	"context"
	"fmt"
	"os"
	"time"

	ps "cloud.google.com/go/pubsub"
)

func main() {
	const seconds = 30
	ctx, cancel := context.WithTimeout(context.Background(), time.Second*seconds)
	defer cancel()

	client, err := ps.NewClient(ctx, getEnv("PROJECT_ID", "project_id"))
	if err != nil {
		panic(err)
	}

	topic, err := client.CreateTopic(ctx, getEnv("TOPIC", "test-ps-topic"))
	if err != nil {
		panic(err)
	}

	_, err = client.CreateSubscription(ctx, getEnv("FWD_SUBSCRIPTION", "test-ps-topic-fwd-sub"), ps.SubscriptionConfig{Topic: topic})
	if err != nil {
		panic(err)
	}

	_, err = client.CreateSubscription(ctx, getEnv("INGESTER_SUBSCRIPTION", "test-ps-topic-ing-sub"), ps.SubscriptionConfig{Topic: topic})
	if err != nil {
		panic(err)
	}

	_, err = client.CreateSubscription(ctx, getEnv("ACS_INGESTER_SUBSCRIPTION", "test-ps-topic-acs-ing-sub"), ps.SubscriptionConfig{Topic: topic})
	if err != nil {
		panic(err)
	}

	fmt.Println("All subscriptions are created! Exiting...")
}

func getEnv(key, fallback string) string {
	if value, ok := os.LookupEnv(key); ok {
		return value
	}
	return fallback
}
