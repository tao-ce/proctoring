<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025-2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\EventSubscriber;

use App\Event\ProctorActionEvent;
use App\Service\ActivityLog\ActivityLogPublisher;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener]
readonly class ActivityLogEventSubscriber
{
    public function __construct(private ActivityLogPublisher $publisher)
    {
    }

    public function __invoke(ProctorActionEvent $event): void
    {
        $metadata = $event->getProctorActionMetadata();

        $this->publisher->publishProctoringSession(
            userId: $metadata->getProctorId(),
            userName: $metadata->getProctorName(),
            action: $event->getProctorAction(),
            entityId: $event->getDeliveryExecutionId(),
            success: true,
            tenantId: $event->getTenantId(),
            data: json_encode([
                'testTakerId' => $event->getTestTakerId(),
                'ip' => $metadata->getIp(),
                'userAgent' => $metadata->getUserAgent(),
                'triggeredAt' => $event->getTriggeredAt()->format('c'),
            ]),
        );
    }
}
