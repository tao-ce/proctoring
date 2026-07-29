<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Messenger\Message;

use Ramsey\Uuid\Uuid;

use function floor;
use function microtime;

/**
 * Activity Log message published to the audit log pipeline.
 */
final class ActivityLogMessage
{
    public function __construct(
        private string $userId,
        private string $action,
        private bool $success,
        private ?string $entityId,
        private string $tenantId,
        private ?string $userName = null,
        private ?string $errorDetails = null,
        private string $component = 'proctoring',
        private string $entityType = 'sessions',
        private ?string $data = null,
        private bool $personalData = false,
        private ?int $eventTimestamp = null,
        private ?string $eventId = null,
    ) {
        $this->eventId = $this->eventId ?? Uuid::uuid4()->toString();
        $this->eventTimestamp = $this->eventTimestamp ?? (int)floor(microtime(true) * 1000);
    }

    public function getEventId(): string
    {
        return $this->eventId;
    }

    public function getUserId(): string
    {
        return $this->userId;
    }

    public function getUserName(): ?string
    {
        return $this->userName;
    }

    public function getAction(): string
    {
        return $this->action;
    }

    public function isSuccess(): bool
    {
        return $this->success;
    }

    public function getErrorDetails(): ?string
    {
        return $this->errorDetails;
    }

    public function getComponent(): string
    {
        return $this->component;
    }

    public function getEntityType(): string
    {
        return $this->entityType;
    }

    public function getEntityId(): ?string
    {
        return $this->entityId;
    }

    /**
     * @return string|null JSON or plain string
     */
    public function getData(): ?string
    {
        return $this->data;
    }

    public function hasPersonalData(): bool
    {
        return $this->personalData;
    }

    public function getEventTimestamp(): int
    {
        return $this->eventTimestamp;
    }

    public function getTenantId(): string
    {
        return $this->tenantId;
    }
}
