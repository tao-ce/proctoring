<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Entity\Acs;

use App\Entity\AssessmentStatus;

class AcsPayload implements AcsPayloadInterface
{
    public function __construct(
        private string $id,
        private string $resourceLink,
        private string $contextId,
        private string $userId,
        private string $tenantId,
        private int $attemptNumber,
        private string $startAssessmentUrl,
        private string $sessionData,
        private string $assessmentControlUrl = '',
        private array $actions = [],
        private AssessmentStatus $assessmentStatus = AssessmentStatus::INITIAL,
    ) {
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getResourceLink(): string
    {
        return $this->resourceLink;
    }

    public function getContextId(): string
    {
        return $this->contextId;
    }

    public function getUserId(): string
    {
        return $this->userId;
    }

    public function getSessionData(): string
    {
        return $this->sessionData;
    }

    public function getAttemptNumber(): int
    {
        return $this->attemptNumber;
    }

    public function getStartAssessmentUrl(): string
    {
        return $this->startAssessmentUrl;
    }

    public function getAssessmentControlUrl(): string
    {
        return $this->assessmentControlUrl;
    }

    public function getActions(): array
    {
        return $this->actions;
    }

    public function getTenantId(): string
    {
        return $this->tenantId;
    }

    public function getAssessmentStatus(): AssessmentStatus
    {
        return $this->assessmentStatus;
    }

    public function authorize(): void
    {
        $this->assessmentStatus = AssessmentStatus::AUTHORIZED;
    }

    public function isAuthorized(): bool
    {
        return AssessmentStatus::AUTHORIZED === $this->assessmentStatus;
    }

    public function actualizeLaunchData(self $newLaunchAssessment): void
    {
        $this->resourceLink = $newLaunchAssessment->getResourceLink();
        $this->contextId = $newLaunchAssessment->getContextId();
    }
}
