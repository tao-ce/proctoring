// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

package config

import (
	"context"
	"time"

	"github.com/sethvargo/go-envconfig"
)

type Config struct {
	ServiceConfig   `json:"service"`
	PubsubConfig    `json:"pubsub"`
	FirestoreConfig `json:"firestore"`
	GRPCConfig      `json:"grpc"`
}

type ServiceConfig struct {
	LogLevel  int    `env:"LOG_LEVEL,default=1" json:"logLevel"`
	Port      string `env:"SERVER_PORT,default=8082" json:"port"`
	Workers   int    `env:"NUM_WORKERS,default=512" json:"workers"`
	QueueSize int    `env:"QUEUE_SIZE,default=8192"  json:"queueSize"`
}

type FirestoreConfig struct {
	ProjectID       string `env:"FIRESTORE_PROJECT_ID,required" json:"projectId"`
	DatabaseID      string `env:"FIRESTORE_DATABASE_ID" json:"databaseId"`
	Namespace       string `env:"NAMESPACE,required" json:"namespace"`
	Prefix          string `env:"PREFIX,required" json:"prefix"`
	PrefixSeparator string `env:"PREFIX_SEPARATOR,required" json:"prefixSeparator"`
}

type PubsubConfig struct {
	ProjectID      string `env:"PUBSUB_PROJECT_ID,required" json:"projectId"`
	SubscriptionID string `env:"PUBSUB_SUBSCRIPTION,required" json:"subscriptionId"`
	QueueSize      int    `env:"PUBSUB_QUEUE_SIZE,default=8192" json:"queueSize"`
}

type GRPCConfig struct {
	KeepAlive struct {
		PingPeriod          time.Duration `env:"GRPC_PING_PERIOD,default=1s" json:"pingPeriod"`
		Timeout             time.Duration `env:"GRPC_TIMEOUT,default=3s" json:"timeout"`
		PermitWithoutStream bool          `env:"GRPC_PERMIT_WITHOUT_STREAM,default=true" json:"permitWithoutStream"`
	}
}

func New(ctx context.Context) *Config {
	var cfg Config
	if err := envconfig.Process(ctx, &cfg); err != nil {
		panic(err)
	}
	return &cfg
}
