<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\SessionControl;

use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

interface StartProctoringServiceInterface
{
    /**
     * @throws Throwable
     */
    public function start(
        LtiMessagePayloadInterface $ltiMessagePayload,
        string $tenantId,
    ): Response;
}
