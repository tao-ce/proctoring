<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action;

use App\Exception\DisabledFeatureFlagException;
use App\FeatureFlag\FeatureFlagServiceInterface;
use App\Messenger\Message\ActivityLogMessage;
use App\Model\ProctorUser;
use App\Service\ActivityLog\ActivityLogPublisher;
use App\Service\SessionControl\SessionControlServiceInterface;
use App\Validator\LTI\AccessControlRequestValidator;
use Psr\Log\LoggerInterface;
use OAT\Library\EnvironmentManagementClient\Repository\ConfigurationRepositoryInterface;
use OAT\Library\Lti1p3Core\Exception\LtiException;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use OAT\Library\Lti1p3Core\Message\Payload\MessagePayloadInterface;
use OAT\Library\Lti1p3Core\Registration\RegistrationRepositoryInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Translation\TranslatorInterface;
use Exception;

use function array_filter;
use function array_key_exists;
use function explode;

class AssessmentControlAction
{
    use LtiActionTrait;
    use LtiExtractProctorUserTrait;

    public function __construct(
        private readonly AccessControlRequestValidator $validator,
        private readonly SessionControlServiceInterface $sessionControlService,
        private readonly TranslatorInterface $translator,
        private readonly FeatureFlagServiceInterface $featuresFlagService,
        private readonly RegistrationRepositoryInterface $registrationRepository,
        private readonly ConfigurationRepositoryInterface $configurationRepository,
        private readonly ActivityLogPublisher $activityLogPublisher,
        private readonly LoggerInterface $logger,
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

        try {
            $this->publishActivityLogs($validatedData, $responseData, $proctorUser, $tenantId);
        } catch (Exception $exception) {
            $this->logger->error('Failed to publish activity logs', [
                'exception' => $exception,
                'tenantId' => $tenantId,
            ]);
        }

        return new JsonResponse($responseDataTranslated);
    }

    private function publishActivityLogs(
        array $validatedData,
        array $responseData,
        ProctorUser $proctorUser,
        string $tenantId,
    ): void {
        foreach ($validatedData as $item) {
            $deliveryExecutionId = (string)($item['delivery_execution_id'] ?? '');
            if ($deliveryExecutionId === '' || !array_key_exists($deliveryExecutionId, $responseData)) {
                continue;
            }

            $result = $responseData[$deliveryExecutionId] ?? [];
            $success = !!($result['success'] ?? false);
            $errorDetails = $success ? null : ($result['message'] ?? 'unknown_error');
            $status = $result['status'] ?? null;
            $extraTime = $result['extra_time'] ?? null;

            $this->activityLogPublisher->publishProctoringSession(
                userId: $proctorUser->getId(),
                userName: $proctorUser->getName(),
                action: $item['action'],
                entityId: $deliveryExecutionId,
                success: $success,
                tenantId: $tenantId,
                errorDetails: $errorDetails,
                data: json_encode([
                    'status' => $status,
                    'extra_time' => $extraTime,
                    'reason' => $item['reason_msg'] ?? null,
                ]),
            );
        }
    }
}
