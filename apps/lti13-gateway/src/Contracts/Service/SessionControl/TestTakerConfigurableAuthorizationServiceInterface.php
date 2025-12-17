<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Contracts\Service\SessionControl;

use OAT\Library\Lti1p3Core\Message\Payload\Claim\ProctoringSettingsClaim;

interface TestTakerConfigurableAuthorizationServiceInterface extends TestTakerAuthorizationServiceInterface
{
    /**
     * Allows to set ProctoringSettingsClaim in order to override the authorization requirement.
     */
    public function setProctorSettings(ProctoringSettingsClaim $proctoringSettingsClaim): void;
}
