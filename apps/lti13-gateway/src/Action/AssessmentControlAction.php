<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action;

use App\Exception\DisabledFeatureFlagException;
use App\FeatureFlag\FeatureFlagServiceInterface;
use App\Model\ProctorUser;
use App\Service\SessionControl\SessionControlServiceInterface;
use App\Validator\LTI\AccessControlRequestValidator;
use OAT\Library\EnvironmentManagementClient\Repository\ConfigurationRepositoryInterface;
use OAT\Library\Lti1p3Core\Exception\LtiException;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use OAT\Library\Lti1p3Core\Message\Payload\MessagePayloadInterface;
use OAT\Library\Lti1p3Core\Registration\RegistrationRepositoryInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Translation\TranslatorInterface;

class AssessmentControlAction
{
    use LtiActionTrait;

    public function __construct(
        private readonly AccessControlRequestValidator $validator,
        private readonly SessionControlServiceInterface $sessionControlService,
        private readonly TranslatorInterface $translator,
        private readonly FeatureFlagServiceInterface $featuresFlagService,
        private readonly RegistrationRepositoryInterface $registrationRepository,
        private readonly ConfigurationRepositoryInterface $configurationRepository,
    ) {
    }

    /**
     * @throws DisabledFeatureFlagException
     * @throws LtiException
     */
    public function __invoke(
        Request $request,
        LtiMessagePayloadInterface $ltiMessagePayload,
        string $tenantId,
    ): Response {
        if (!$this->featuresFlagService->isEnabled($tenantId, SessionControlServiceInterface::ACS_FEATURE_NAME)) {
            throw new DisabledFeatureFlagException();
        }

        /** @var array $launchPresentationClaim */
        $launchPresentationClaim = $ltiMessagePayload->getClaim(LtiMessagePayloadInterface::CLAIM_LTI_LAUNCH_PRESENTATION, []);
        /** @var string $locale */
        $locale = $launchPresentationClaim['locale'] ?? 'en';
        $validatedData = $this->validator->getValidatedRequestParameters();
        /** @var array $proctorContext */
        $proctorContext = $ltiMessagePayload->getClaim(LtiMessagePayloadInterface::CLAIM_LTI_CONTEXT, []);
        /** @var string $proctorContextId */
        $proctorContextId = $proctorContext['id'] ?? '';
        $proctorUser = $this->extractProctorUser($ltiMessagePayload);

        $registration = $this->getRegistration($tenantId);

        $responseData = $this->sessionControlService->executeActions(
            $registration,
            $proctorContextId,
            $validatedData,
            $proctorUser,
        );

        $responseDataTranslated = [];
        /** @var array $responseItem */
        foreach ($responseData as $key => $responseItem) {
            $item = $responseItem;
            /** @var string|null $message */
            $message = $item['message'] ?? null;
            if (null !== $message) {
                $item['message'] = $this->translator->trans($message, [], null, $locale);
            }
            $responseDataTranslated[$key] = $item;
        }

        return new JsonResponse($responseDataTranslated);
    }

    private function extractProctorUser(LtiMessagePayloadInterface $ltiMessagePayload): ProctorUser
    {
        $proctorUser = new ProctorUser();
        $ltiClaims = $ltiMessagePayload->getClaim('ltiClaims');

        if (!$ltiClaims || !is_array($ltiClaims)) {
            return $proctorUser;
        }

        return (new ProctorUser())
            ->setId($ltiClaims[MessagePayloadInterface::CLAIM_SUB] ?? null)
            ->setName($ltiClaims[MessagePayloadInterface::CLAIM_USER_NAME] ?? null)
            ->setGivenName($ltiClaims[MessagePayloadInterface::CLAIM_USER_GIVEN_NAME] ?? null)
            ->setFamilyName($ltiClaims[MessagePayloadInterface::CLAIM_USER_FAMILY_NAME] ?? null)
            ->setMiddleName($ltiClaims[MessagePayloadInterface::CLAIM_USER_MIDDLE_NAME] ?? null)
            ->setEmail($ltiClaims[MessagePayloadInterface::CLAIM_USER_EMAIL] ?? null)
            ->setPicture($ltiClaims[MessagePayloadInterface::CLAIM_USER_PICTURE] ?? null)
            ->setLocale($ltiClaims[MessagePayloadInterface::CLAIM_USER_LOCALE] ?? null);
    }
}
