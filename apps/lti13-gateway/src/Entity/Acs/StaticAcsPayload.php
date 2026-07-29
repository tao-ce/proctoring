<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Entity\Acs;

use OAT\Library\Lti1p3Proctoring\Model\AcsControlInterface;

class StaticAcsPayload implements AcsPayloadInterface
{
    public function __construct(
        private string $resourceLink,
        private string $contextId,
        private string $userId,
        private string $assessmentControlUrl,
        private int $attemptNumber = 1,
        private array $actions = AcsControlInterface::SUPPORTED_ACTIONS,
    ) {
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

    public function getAttemptNumber(): int
    {
        return $this->attemptNumber;
    }

    public function getAssessmentControlUrl(): string
    {
        return $this->assessmentControlUrl;
    }

    public function getActions(): array
    {
        return $this->actions;
    }
}
