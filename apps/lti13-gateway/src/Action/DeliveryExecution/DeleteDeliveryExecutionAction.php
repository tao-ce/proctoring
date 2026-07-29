<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action\DeliveryExecution;

use App\Action\LtiExtractProctorUserTrait;
use App\Gateway\DeliverGateway;
use App\Model\ProctorUser;
use App\Service\ActivityLog\ActivityLogPublisher;
use Lcobucci\JWT\Token;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Exception;
use JsonException;
use Throwable;

class DeleteDeliveryExecutionAction
{
    use LtiExtractProctorUserTrait;

    public function __construct(
        private readonly DeliverGateway $deliverGateway,
        private readonly ActivityLogPublisher $activityLogPublisher,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * @throws Exception
     */
    public function __invoke(
        string $id,
        Request $request,
        Token $accessToken,
        LtiMessagePayloadInterface $ltiMessagePayload,
        string $tenantId,
    ): Response {
        $deleteException = null;
        $extra = [];
        try {
            $extra = json_decode($request->getContent() ?? '', true);
            $extra = $extra['extra'] ?? [];

            $this->deliverGateway->deleteDeliveryExecution($id, $accessToken->toString(), $extra);
        } catch (Exception $exception) {
            $deleteException = new HttpException(
                Response::HTTP_INTERNAL_SERVER_ERROR,
                $exception->getMessage(),
                $exception,
            );
        }

        try {
            $errorMessage = $deleteException?->getMessage();
            $this->publishActivityLog(
                $id,
                $extra,
                $errorMessage,
                $this->extractProctorUser($ltiMessagePayload),
                $tenantId,
            );
        } catch (Exception $exception) {
            $this->logger->error('Failed to publish activity logs', [
                'exception' => $exception,
                'tenantId' => $tenantId,
            ]);
        }

        if ($deleteException) {
            throw $deleteException;
        }

        return new Response(null, Response::HTTP_NO_CONTENT);
    }

    private function publishActivityLog(
        string $deliveryExecutionId,
        array $actionData,
        ?string $errorMessage,
        ProctorUser $proctorUser,
        string $tenantId,
    ): void {
        $this->activityLogPublisher->publishProctoringSession(
            userId: $proctorUser->getId(),
            userName: $proctorUser->getName(),
            action: 'reset',
            entityId: $deliveryExecutionId,
            success: !$errorMessage,
            tenantId: $tenantId,
            errorDetails: $errorMessage,
            data: isset($actionData['acsLog']) ? json_encode($actionData['acsLog']) : null,
        );
    }
}
