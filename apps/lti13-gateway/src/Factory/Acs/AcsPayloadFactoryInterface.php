<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory\Acs;

use App\Entity\Acs\AcsPayload;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use InvalidArgumentException;

interface AcsPayloadFactoryInterface
{
    /**
     * @throws InvalidArgumentException
     */
    public function createFromLtiMessagePayload(
        LtiMessagePayloadInterface $ltiMessagePayload,
        string $tenantId,
    ): AcsPayload;
}
