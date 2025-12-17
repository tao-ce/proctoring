<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Messenger\Message;

class AcsPayloadMessage
{
    private string $id;
    private string $resourceLink;
    private string $contextId;
    private string $userId;
    private int $attemptNumber;
    private string $startAssessmentUrl;
    private string $sessionData;
    private ?string $assessmentControlUrl;
    private ?array $actions;

    public function __construct(
        string $id,
        string $resourceLink,
        string $contextId,
        string $userId,
        int $attemptNumber,
        string $startAssessmentUrl,
        string $sessionData,
        ?string $assessmentControlUrl = null,
        ?array $actions = null,
    ) {
        $this->id = $id;
        $this->resourceLink = $resourceLink;
        $this->contextId = $contextId;
        $this->userId = $userId;
        $this->attemptNumber = $attemptNumber;
        $this->startAssessmentUrl = $startAssessmentUrl;
        $this->sessionData = $sessionData;
        $this->assessmentControlUrl = $assessmentControlUrl;
        $this->actions = $actions;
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

    public function getAssessmentControlUrl(): ?string
    {
        return $this->assessmentControlUrl;
    }

    public function getActions(): ?array
    {
        return $this->actions;
    }
}
