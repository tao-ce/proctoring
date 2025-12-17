// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

package main

import (
	"context"
	"os"
	"os/signal"
	"sync"

	"github.com/oat-sa/proctoring/apps/forwarder/internal/config"
	"github.com/oat-sa/proctoring/apps/forwarder/internal/providers/events"
	"github.com/oat-sa/proctoring/apps/forwarder/internal/service/forwarder"
	"github.com/oat-sa/proctoring/apps/forwarder/internal/service/proctoringcontext"
	"github.com/oat-sa/proctoring/apps/forwarder/pkg/consumer"
	logger "github.com/oat-sa/proctoring/apps/go-shared/pkg/log"
	"github.com/oat-sa/proctoring/apps/go-shared/pkg/models"
	"github.com/oat-sa/proctoring/apps/go-shared/pkg/routes/store"
	"github.com/rs/zerolog"
)

func main() {
	cfg := config.New(context.Background())
	log := logger.Init(cfg.LogLevel)
	wg := sync.WaitGroup{}

	log.Info().
		Interface("config", cfg).
		Msg("starting forwarder")
	go run(log, cfg, &wg)

	control := make(chan os.Signal, 1)
	signal.Notify(control, os.Interrupt)
	<-control
	wg.Wait()
	log.Warn().Msg("terminating: via signal")
}

func run(log *zerolog.Logger, cfg *config.Config, wg *sync.WaitGroup) {
	ctx := context.Background()
	projectID := cfg.FirestoreConfig.ProjectID
	databaseID := cfg.FirestoreConfig.DatabaseID
	namespace := cfg.FirestoreConfig.Namespace
	messageStore, err := store.NewMessageStore(ctx, projectID, databaseID, namespace)
	if err != nil {
		log.Fatal().
			Err(err).
			Msg("could not connect to firestore store")
	}

	psClient, err := consumer.NewClient(context.Background(), cfg.PubsubConfig.ProjectID, cfg.PubsubConfig.SubscriptionID)
	if err != nil {
		log.Fatal().
			Err(err).
			Msg("can not listen to pubsub")
	}

	msgs := make(chan *models.Message, cfg.ServiceConfig.QueueSize)
	go func() {
		if err := events.Consume(msgs, cfg.PubsubConfig.QueueSize, psClient, log); err != nil {
			log.Fatal().
				Err(err).
				Msg("lost connection to pubsub")
		}
	}()
	contextControlSvc := proctoringcontext.NewContextControlService(messageStore, log, cfg.FirestoreConfig.Prefix, cfg.FirestoreConfig.PrefixSeparator)
	fwdSvc := forwarder.NewForwarder(contextControlSvc, log)
	fwdSvc.Start(ctx, cfg.ServiceConfig.Workers, msgs, wg)
}
