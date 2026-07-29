<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Entity\Acs;

interface AcsPayloadInterface
{
    public function getResourceLink(): string;
    public function getContextId(): string;
    public function getUserId(): string;
    public function getAttemptNumber(): int;
    public function getAssessmentControlUrl(): string;
    public function getActions(): array;
}
