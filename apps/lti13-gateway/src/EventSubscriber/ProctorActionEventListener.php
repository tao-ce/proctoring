<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\EventSubscriber;

use App\Event\ProctorActionEvent;
use App\Messenger\Message\ProctorActionMessage;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsEventListener]
readonly class ProctorActionEventListener
{
    public function __construct(
        private LoggerInterface $logger,
        private MessageBusInterface $messageBus,
    ) {
    }

    public function __invoke(ProctorActionEvent $event): void
    {
        $this->logger->info('Proctor action event received', $event->normalize());

        $metadata = $event->getProctorActionMetadata();

        $this->messageBus->dispatch(
            new ProctorActionMessage(
                $metadata->getProctorId(),
                $metadata->getProctorName(),
                $event->getProctorAction(),
                $event->getTestTakerId(),
                $event->getDeliveryExecutionId(),
                $event->getTenantId(),
                $metadata->getIp(),
                $metadata->getUserAgent(),
                $event->getTriggeredAt(),
            ),
        );

        $this->logger->info('Proctor action message dispatched');
    }
}
