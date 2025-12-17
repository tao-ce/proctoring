<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Event;

use App\Model\ProctorActionMetadata;
use DateTimeInterface;

readonly class ProctorActionEvent
{
    public const ACTION_AUTHORIZE = 'authorize';

    public function __construct(
        private string $proctorAction,
        private ProctorActionMetadata $proctorActionMetadata,
        private string $testTakerId,
        private string $deliveryExecutionId,
        private string $tenantId,
        private DateTimeInterface $triggeredAt,
    ) {
    }

    public function getProctorAction(): string
    {
        return $this->proctorAction;
    }

    public function getProctorActionMetadata(): ProctorActionMetadata
    {
        return $this->proctorActionMetadata;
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

    public function getTriggeredAt(): DateTimeInterface
    {
        return $this->triggeredAt;
    }

    public function normalize(): array
    {
        return [
            'proctor_action' => $this->proctorAction,
            'proctor_action_metadata' => $this->proctorActionMetadata->normalize(),
            'test_taker_id' => $this->testTakerId,
            'delivery_execution_id' => $this->deliveryExecutionId,
            'tenant_id' => $this->tenantId,
            'triggered_at' => $this->triggeredAt->format('Y-m-d H:i:s'),
        ];
    }
}
