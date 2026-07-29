<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\SessionControl;

use App\Entity\Acs\AcsPayloadInterface;
use App\Entity\Acs\StaticAcsPayload;
use App\Factory\Acs\AcsActionStatusValidatorFactoryInterface;
use App\Factory\Acs\AcsControlFactoryInterface;
use App\Gateway\DeliverGateway;
use App\Model\ProctorUser;
use App\Repository\Contract\AcsReadRepositoryInterface;
use App\Repository\Exception\AcsRepositoryException;
use OAT\Library\EnvironmentManagementLtiClient\Client\LtiProctoringClientInterface;
use OAT\Library\EnvironmentManagementLtiClient\Exception\LtiProctoringClientException;
use OAT\Library\Lti1p3Core\Registration\RegistrationInterface;
use Psr\Log\LoggerInterface;

readonly class SessionControlService implements SessionControlServiceInterface
{
    public const REASON_MSG_PROCTOR_USER_DATA_SEPARATOR = '|||';

    public function __construct(
        private AcsReadRepositoryInterface $repository,
        private LoggerInterface $logger,
        private AcsControlFactoryInterface $acsControlFactory,
        private AcsActionMapperInterface $acsActionMapper,
        private AcsActionStatusValidatorFactoryInterface $acsActionStatusValidatorFactory,
        private LtiProctoringClientInterface $ltiProctoringClient,
        private DeliverGateway $deliverGateway,
    ) {
    }

    public function executeActions(
        RegistrationInterface $registration,
        string $proctorContextId,
        array $data,
        ProctorUser $proctorUser,
    ): array {
        $result = [];
        $data = $this->updateDataWithProctorUserData($data, $proctorUser);

        $this->logger->info('Executing ACS actions', [
            'registration' => $registration->getIdentifier(),
            'proctorContextId' => $proctorContextId,
            'data' => $data,
        ]);

        /** @var array $item */
        foreach ($data as $item) {
            /** @var string $deliveryExecutionId */
            $deliveryExecutionId = $item['delivery_execution_id'];
            $this->logger->debug(sprintf('Performing ACS action on dxId: %s', $deliveryExecutionId));

            try {
                $acsPayload = $this->find(
                    $proctorContextId,
                    $deliveryExecutionId,
                    $item['sub'],
                    $item['resource_link_id'] ?? '',
                );
                $this->logger->debug('found ACS payload', [
                    'acsPayload' => $acsPayload,
                    'context' => $acsPayload->getContextId(),
                    'actions' => $acsPayload->getActions(),
                ]);
            } catch (AcsPayloadNotFoundException) {
                $result[$deliveryExecutionId] = [
                    'success' => false,
                    'message' => 'acs.error.search',
                ];

                continue;
            }

            /* @var string $action */
            $item['action'] = $this->acsActionMapper->toLtiAction($item['action']);

            if (!in_array($item['action'], $acsPayload->getActions(), true)) {
                $this->logger->debug(
                    sprintf(
                        'Action declined for dxId %s because the requested action in unsupported.',
                        $deliveryExecutionId,
                    ),
                );

                $result[$deliveryExecutionId] = [
                    'success' => false,
                    'message' => 'acs.error.action',
                ];

                continue;
            }

            $acsPayloadContextId = $acsPayload->getContextId();
            if ($acsPayloadContextId !== $proctorContextId && $acsPayload->getUserId() !== $proctorContextId) {
                $this->logger->debug(
                    sprintf('Action declined for dxId %s because of the context mismatch. AcsPayloadContextId: %s - ProctorContextId: %s', $deliveryExecutionId, $acsPayloadContextId, $proctorContextId),
                );

                $result[$deliveryExecutionId] = [
                    'success' => false,
                    'message' => 'acs.error.invalid_context_id',
                ];

                continue;
            }

            $result[$deliveryExecutionId] = $this->executeAction($registration, $acsPayload, $item);
        }

        return $result;
    }

    /**
     * @throws AcsPayloadNotFoundException
     */
    private function find(
        string $proctorContextId,
        string $key,
        string $sub,
        string $resourceLinkId = '',
    ): AcsPayloadInterface {
        if ($resourceLinkId) {
            return new StaticAcsPayload(
                $resourceLinkId,
                $proctorContextId,
                $sub,
                $this->deliverGateway->createAcsUrl($key),
            );
        }
        try {
            $acsPayload = $this->repository->find($key);

            if (null === $acsPayload) {
                $this->logger->error("Cannot find ACS payload for key: $key");
                throw new AcsPayloadNotFoundException("ACS payload not found for key: $key");
            }
        } catch (AcsRepositoryException $e) {
            $this->logger->error(
                'Error while fetching ACS payload.',
                [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ],
            );
            throw new AcsPayloadNotFoundException("Cannot fetch ACS payload: $key");
        }

        return $acsPayload;
    }

    /**
     * @throws LtiProctoringClientException
     */
    private function executeAction(
        RegistrationInterface $registration,
        AcsPayloadInterface $acsPayload,
        array $data,
    ): array {
        /** @var string $action */
        $action = $data['action'];
        /** @var string $sub */
        $sub = $data['sub'];

        $acsControl = $this->acsControlFactory->create(
            $acsPayload->getResourceLink(),
            $registration->getPlatform()->getIdentifier(),
            $sub,
            $action,
            $acsPayload->getAttemptNumber(),
            $data,
        );

        try {
            $controlResult = $this->ltiProctoringClient->sendControl(
                $registration->getIdentifier(),
                $acsControl,
                $acsPayload->getAssessmentControlUrl(),
            );

            $this->acsActionStatusValidatorFactory->createActionStatusValidator($action)->assertExpectedStatus(
                $controlResult->getStatus(),
            );
        } catch (LtiProctoringClientException $exception) {
            $this->logger->error(
                sprintf('Call to ACS service produced the exception. Reason msg: %s', $exception->getMessage()),
            );

            return [
                'success' => false,
                'message' => 'acs.error.failed_request',
            ];
        }

        $result = [
            'success' => true,
            'status' => $controlResult->getStatus(),
        ];

        if (null !== $controlResult->getExtraTime()) {
            $result['extra_time'] = $controlResult->getExtraTime();
        }

        return $result;
    }

    /**
     * Extends the reason message with proctor user data as serialized JSON, separated with the defined separator.
     *
     * @see https://oat-sa.atlassian.net/browse/FUN-1776
     */
    private function updateDataWithProctorUserData(array $data, ProctorUser $proctorUser): array
    {
        return array_map(
            static fn($item) => array_merge($item, [
                'reason_msg' => json_encode($proctorUser) . self::REASON_MSG_PROCTOR_USER_DATA_SEPARATOR . ($item['reason_msg'] ?? ''),
            ]),
            $data,
        );
    }
}
