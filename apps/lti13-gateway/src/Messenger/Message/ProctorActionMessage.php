<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Messenger\Message;

use DateTimeInterface;

readonly class ProctorActionMessage
{
    public function __construct(
        private string $proctorId,
        private string $proctorName,
        private string $proctorAction,
        private string $testTakerId,
        private string $deliveryExecutionId,
        private string $tenantId,
        private string $ip,
        private string $userAgent,
        private DateTimeInterface $triggeredAt,
    ) {
    }

    public function getProctorId(): string
    {
        return $this->proctorId;
    }

    public function getProctorName(): string
    {
        return $this->proctorName;
    }

    public function getProctorAction(): string
    {
        return $this->proctorAction;
    }

    public function getTestTakerId(): string
    {
        return $this->testTakerId;
    }

    public function getDeliveryExecutionId(): string
    {
        return $this->deliveryExecutionId;
    }

    public function getTenantId(): string
    {
        return $this->tenantId;
    }

    public function getIp(): string
    {
        return $this->ip;
    }

    public function getUserAgent(): string
    {
        return $this->userAgent;
    }

    public function getTriggeredAt(): DateTimeInterface
    {
        return $this->triggeredAt;
    }
}
