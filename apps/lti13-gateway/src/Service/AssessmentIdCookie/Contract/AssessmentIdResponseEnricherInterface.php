<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\AssessmentIdCookie\Contract;

use App\Entity\Acs\AcsPayload;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

interface AssessmentIdResponseEnricherInterface
{
    public function enrichResponseByAssessmentId(RedirectResponse $response, AcsPayload $assessment): Response;
}
