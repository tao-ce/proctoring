<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Validator\LTI;

use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use InvalidArgumentException;

interface AcsLtiMessagePayloadValidatorInterface
{
    /**
     * @throws InvalidArgumentException
     */
    public function validateMessagePayload(LtiMessagePayloadInterface $ltiMessagePayload): void;
}
