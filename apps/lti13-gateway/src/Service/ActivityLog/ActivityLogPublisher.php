<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\ActivityLog;

use App\Messenger\Message\ActivityLogMessage;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Exception;

readonly class ActivityLogPublisher
{
    public function __construct(
        private MessageBusInterface $messageBus,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * Publish a single Activity Log to the audit log pipeline.
     */
    public function publish(ActivityLogMessage $message): void
    {
        try {
            $this->messageBus->dispatch($message);
        } catch (Exception $e) {
            $this->logger->error('Failed to publish activity log', [
                'exception' => $e,
                'error' => $e->getMessage(),
                'eventId' => $message->getEventId(),
                'tenantId' => $message->getTenantId(),
                'userId' => $message->getUserId(),
                'action' => $message->getAction(),
                'entityId' => $message->getEntityId(),
                'success' => $message->isSuccess(),
            ]);
        }
    }

    /**
     * Helper to build and publish a proctoring session activity log.
     */
    public function publishProctoringSession(
        ?string $userId,
        ?string $userName,
        ?string $action,
        ?string $entityId,
        bool $success,
        string $tenantId = 'unknown',
        ?string $errorDetails = null,
        ?string $data = null,
        bool $personalData = false,
    ): void {
        $this->publish(new ActivityLogMessage(
            userId: $userId ?: 'system',
            action: $action ?: 'unknown',
            success: $success,
            entityId: $entityId,
            tenantId: $tenantId,
            userName: $userName,
            errorDetails: $errorDetails,
            component: 'proctoring',
            entityType: 'sessions',
            data: $data,
            personalData: $personalData,
        ));
    }
}
