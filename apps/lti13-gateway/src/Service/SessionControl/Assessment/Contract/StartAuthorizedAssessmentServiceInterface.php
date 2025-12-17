<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\SessionControl\Assessment\Contract;

use App\Service\SessionControl\Assessment\Exception\AssessmentNotAuthorized;
use App\Service\SessionControl\Assessment\Exception\AuthorizedAssessmentNotFound;
use OAT\Library\Lti1p3Core\Message\LtiMessageInterface;

interface StartAuthorizedAssessmentServiceInterface
{
    /**
     * @throws AssessmentNotAuthorized
     * @throws AuthorizedAssessmentNotFound
     */
    public function start(string $id): LtiMessageInterface;
}
