<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\SessionControl;

use App\Contracts\Service\SessionControl\TestTakerConfigurableAuthorizationServiceInterface;
use App\Entity\Acs\AcsPayload;
use App\Entity\AssessmentStatus;
use App\Factory\Acs\AcsPayloadFactoryInterface;
use App\Factory\Assessment\Contract\AssessmentAwaitingAuthorizationResponseFactoryInterface;
use App\Messenger\Message\ProctoringAssessmentInteraction;
use App\Repository\Contract\AssessmentRepositoryInterface;
use App\Service\RegistrationProvider;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use OAT\Library\Lti1p3Proctoring\Message\Launch\Builder\StartAssessmentLaunchRequestBuilder;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Throwable;

class StartProctoringService implements StartProctoringServiceInterface
{
    public function __construct(
        private readonly TestTakerConfigurableAuthorizationServiceInterface $authorizationService,
        private readonly AcsPayloadFactoryInterface $factory,
        private readonly AssessmentRepositoryInterface $repository,
        private readonly LoggerInterface $logger,
        private readonly RegistrationProvider $registrationProvider,
        private readonly MessageBusInterface $messageBus,
        private readonly AssessmentAwaitingAuthorizationResponseFactoryInterface $assessmentAwaitingAuthorizationResponseFactory,
        private readonly StartAssessmentLaunchRequestBuilder $startAssessmentLaunchRequestBuilder = new StartAssessmentLaunchRequestBuilder(),
    ) {
    }

    /**
     * @throws Throwable
     */
    public function start(
        LtiMessagePayloadInterface $ltiMessagePayload,
        string $tenantId,
    ): Response {
        $proctoringSettingsClaim = $ltiMessagePayload->getProctoringSettings();
        if (null !== $proctoringSettingsClaim) {
            $this->logger->debug(
                'Setting proctoring settings, "{claim}".',
                ['claim' => $proctoringSettingsClaim],
            );
            $this->authorizationService->setProctorSettings($proctoringSettingsClaim);
        }

        $assessment = $this->actualizeAssessment($ltiMessagePayload, $tenantId);

        if ($this->isRequiredProctoringAuthorization($assessment)) {
            return $this->assessmentAwaitingAuthorizationResponseFactory->create(
                $assessment->getId(),
                $ltiMessagePayload->getLaunchPresentation()?->getLocale(),
            );
        }

        $message = $this->startAssessmentLaunchRequestBuilder->buildStartAssessmentLaunchRequestFromPayload(
            $ltiMessagePayload,
            $this->registrationProvider->provideByTenantId($assessment->getTenantId()),
        );

        return new Response($message->toHtmlRedirectForm());
    }

    private function isRequiredProctoringAuthorization(AcsPayload $storedAssessment): bool
    {
        return $this->authorizationService->authorizationRequired()
            && !$storedAssessment->isAuthorized();
    }

    private function actualizeAssessment(
        LtiMessagePayloadInterface $ltiMessagePayload,
        string $tenantId,
    ): AcsPayload {
        $acsPayload = $this->factory->createFromLtiMessagePayload($ltiMessagePayload, $tenantId);

        $assessment = $this->repository->find($acsPayload->getId());

        if (null === $assessment || $this->authorizationService->authorizationForced()) {
            $this->save($acsPayload);

            if (null !== $assessment) {
                $this->messageBus->dispatch(
                    new ProctoringAssessmentInteraction(
                        $acsPayload->getId(),
                        AssessmentStatus::INITIAL->label(),
                        $acsPayload->getContextId(),
                        $acsPayload->getTenantId(),
                    ),
                );
            }

            return $acsPayload;
        }

        $assessment->actualizeLaunchData($acsPayload);
        $this->save($assessment);

        return $assessment;
    }

    private function save(AcsPayload $acsPayload): void
    {
        try {
            $this->repository->save($acsPayload);
        } catch (Throwable $e) {
            $this->logger->error(
                'Start Proctoring message payload was not stored',
                ['trace' => $e->getTraceAsString()],
            );
            throw $e;
        }
    }
}
