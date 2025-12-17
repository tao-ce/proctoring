<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Contracts\Service\LTI;

use OAT\Library\Lti1p3Core\Message\Payload\Claim\ProctoringSettingsClaim;

interface ProctoringSettingsClaimNormalizerInterface
{
    public const REQUIRE_AUTHORIZATION = 'requireAuthorization';
    public const FORCE_AUTHORIZATION = 'forceAuthorization';

    public function normalize(ProctoringSettingsClaim $proctoringSettingsClaim): array;
}
