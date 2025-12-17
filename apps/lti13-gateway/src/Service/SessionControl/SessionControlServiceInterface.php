<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\SessionControl;

use App\Model\ProctorUser;
use OAT\Library\Lti1p3Core\Registration\RegistrationInterface;

interface SessionControlServiceInterface
{
    public const ACS_FEATURE_NAME = 'acs.feature';

    public function executeActions(
        RegistrationInterface $registration,
        string $proctorContextId,
        array $data,
        ProctorUser $proctorUser,
    ): array;
}
