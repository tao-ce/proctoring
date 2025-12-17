<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Validator\LTI;

use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use InvalidArgumentException;

class AcsLtiMessagePayloadValidator implements AcsLtiMessagePayloadValidatorInterface
{
    /**
     * @throws InvalidArgumentException
     */
    public function validateMessagePayload(LtiMessagePayloadInterface $ltiMessagePayload): void
    {
        if (null === $ltiMessagePayload->getResourceLink()) {
            throw new InvalidArgumentException('ACS message must have a valid `ResourceLink` claim');
        }

        if (null === $ltiMessagePayload->getContext()) {
            throw new InvalidArgumentException('ACS message must have a valid `Context` claim');
        }

        if (null === $ltiMessagePayload->getUserIdentity()) {
            throw new InvalidArgumentException('ACS message must have a valid `UserIdentity` claim');
        }

        if (null === $ltiMessagePayload->getProctoringAttemptNumber()) {
            throw new InvalidArgumentException('ACS message must have a valid `AttemptNumber` claim');
        }

        if (null === $ltiMessagePayload->getProctoringStartAssessmentUrl()) {
            throw new InvalidArgumentException('ACS message must have a valid `StartAssessmentUrl` claim');
        }

        if (null === $ltiMessagePayload->getProctoringSessionData()) {
            throw new InvalidArgumentException('ACS message must have a valid `SessionData` claim');
        }
    }
}
