<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Validator;

use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;

abstract class AbstractLtiRequestValidator extends AbstractRequestValidator
{
    private ?LtiMessagePayloadInterface $ltiMessagePayload = null;

    abstract protected function getLtiMessagePayloadData(): array;

    abstract protected function getLtiMessagePayloadValidationRules(): array;

    protected function getLtiMessagePayload(): ?LtiMessagePayloadInterface
    {
        return $this->ltiMessagePayload;
    }

    public function setLtiMessagePayload(LtiMessagePayloadInterface $ltiMessagePayload): void
    {
        $this->ltiMessagePayload = $ltiMessagePayload;
    }
}
