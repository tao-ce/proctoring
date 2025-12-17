<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\SessionControl\Assessment;

use App\Repository\Contract\AcsReadRepositoryInterface;
use App\Service\RegistrationProvider;
use App\Service\SessionControl\Assessment\Contract\StartAuthorizedAssessmentServiceInterface;
use App\Service\SessionControl\Assessment\Exception\AssessmentNotAuthorized;
use App\Service\SessionControl\Assessment\Exception\AuthorizedAssessmentNotFound;
use OAT\Library\Lti1p3Core\Message\LtiMessageInterface;
use OAT\Library\Lti1p3Core\Message\Payload\Claim\ResourceLinkClaim;
use OAT\Library\Lti1p3Proctoring\Message\Launch\Builder\StartAssessmentLaunchRequestBuilder;

class StartAuthorizedAssessmentService implements StartAuthorizedAssessmentServiceInterface
{
    public function __construct(
        private readonly AcsReadRepositoryInterface $acsReadRepository,
        private readonly RegistrationProvider $registrationProvider,
        private readonly StartAssessmentLaunchRequestBuilder $startAssessmentLaunchRequestBuilder = new StartAssessmentLaunchRequestBuilder(),
    ) {
    }

    public function start(string $id): LtiMessageInterface
    {
        $assessment = $this->acsReadRepository->find($id) ?? throw new AuthorizedAssessmentNotFound();
        if (!$assessment->isAuthorized()) {
            throw new AssessmentNotAuthorized();
        }

        $registration = $this->registrationProvider->provideByTenantId($assessment->getTenantId());

        return $this->startAssessmentLaunchRequestBuilder->buildStartAssessmentLaunchRequest(
            new ResourceLinkClaim($assessment->getResourceLink()),
            $registration,
            $assessment->getStartAssessmentUrl(),
            $assessment->getSessionData(),
            $assessment->getAttemptNumber(),
        );
    }
}
