<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\AssessmentIdCookie\Contract;

use App\Service\AssessmentIdCookie\Exception\AssessmentIdCookieNotProvided;
use Symfony\Component\HttpFoundation\Request;

interface AssessmentIdRequestExtractorInterface
{
    /**
     * @throws AssessmentIdCookieNotProvided
     */
    public function extractAssessmentId(Request $request): string;
}
