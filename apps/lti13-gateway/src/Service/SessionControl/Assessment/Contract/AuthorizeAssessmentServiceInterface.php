<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\SessionControl\Assessment\Contract;

use App\Model\ProctorActionMetadata;

interface AuthorizeAssessmentServiceInterface
{
    /**
     * @param array<string> $ids
     *
     * @return array<string> - id of not found assessments
     */
    public function authorizeBulk(array $ids, ?ProctorActionMetadata $metadata = null): array;
}
