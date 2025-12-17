<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory\Acs;

use App\Entity\Acs\AcsPayload;
use App\Validator\LTI\AcsLtiMessagePayloadValidatorInterface;
use OAT\Library\Lti1p3Core\Message\Payload\Claim\AcsClaim;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use InvalidArgumentException;

readonly class AcsPayloadFactory implements AcsPayloadFactoryInterface
{
    public function __construct(private AcsLtiMessagePayloadValidatorInterface $validator)
    {
    }

    /**
     * @throws InvalidArgumentException
     *
     * @psalm-suppress PossiblyNullReference
     * @psalm-suppress PossiblyNullArgument
     */
    public function createFromLtiMessagePayload(
        LtiMessagePayloadInterface $ltiMessagePayload,
        string $tenantId,
    ): AcsPayload {
        $this->validator->validateMessagePayload($ltiMessagePayload);

        $assessmentControlUrl = '';
        $acsActions = [];
        if (($acsClaim = $ltiMessagePayload->getAcs()) instanceof AcsClaim) {
            $assessmentControlUrl = $acsClaim->getAssessmentControlUrl();
            $acsActions = $acsClaim->getActions();
        }

        return new AcsPayload(
            /* TODO: verify the correct id population after test-runner implementation */
            $this->extractIdFromStartAssessmentUrl($assessmentControlUrl),
            $ltiMessagePayload->getResourceLink()->getIdentifier(),
            $ltiMessagePayload->getContext()->getIdentifier(),
            $ltiMessagePayload->getUserIdentity()->getIdentifier(),
            $tenantId,
            $ltiMessagePayload->getProctoringAttemptNumber(),
            $ltiMessagePayload->getProctoringStartAssessmentUrl(),
            $ltiMessagePayload->getProctoringSessionData(),
            $assessmentControlUrl,
            $acsActions,
        );
    }

    private function extractIdFromStartAssessmentUrl(string $startAssessmentUrl): string
    {
        $key = basename($startAssessmentUrl);
        $queryPointer = strpos($key, '?');

        if (false !== $queryPointer) {
            $key = substr($key, 0, $queryPointer);
        }

        return urldecode($key);
    }
}
