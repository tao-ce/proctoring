<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository\Trait;

use App\Entity\Acs\AcsPayload;
use App\Repository\Exception\AcsRepositoryException;
use Psr\Log\LoggerInterface;
use Storer\Payload;
use Storer\StorePayloadRequest;
use Storer\StorePayloadsRequest;
use Storer\StorerServiceClient;

use const Grpc\STATUS_OK;

trait AcsPayloadWriteTrait
{
    protected readonly StorerServiceClient $storerServiceClient;
    protected readonly LoggerInterface $logger;

    public function save(AcsPayload $payload): void
    {
        $request = new StorePayloadRequest(['payload' => $this->acsToProtoPayload($payload)]);
        $this->logger->debug(
            'Calling storer service to store ACS payload.',
            ['payload_id' => $payload->getId()],
        );

        [, $status] = $this->storerServiceClient->StorePayload($request)->wait();
        $this->handleGrpcResponseStatus($status, $request::class);
    }

    /**
     * @inheritdoc
     * @throws AcsRepositoryException
     */
    public function saveBulk(array $payloads): void
    {
        $request = new StorePayloadsRequest(['payloads' => array_map([$this, 'acsToProtoPayload'], $payloads)]);
        $this->logger->debug('Calling storer service to store ACS payloads.');

        [, $status] = $this->storerServiceClient->StorePayloads($request)->wait();
        $this->handleGrpcResponseStatus($status, $request::class);
    }

    private function acsToProtoPayload(AcsPayload $payload): Payload
    {
        $grpcPayload = new Payload();
        $grpcPayload->setId($payload->getId());
        $grpcPayload->setContextID($payload->getContextId());
        $grpcPayload->setUserID($payload->getUserId());
        $grpcPayload->setResourceLink($payload->getResourceLink());
        $grpcPayload->setStartAssessmentURL($payload->getStartAssessmentUrl());
        $grpcPayload->setAssessmentControlURL($payload->getAssessmentControlUrl());
        $grpcPayload->setActions($payload->getActions());
        $grpcPayload->setSessionData($payload->getSessionData());
        $grpcPayload->setAttemptNumber($payload->getAttemptNumber());
        $grpcPayload->setTenantID($payload->getTenantId());
        $grpcPayload->setAssessmentStatus($payload->getAssessmentStatus()->value);

        return $grpcPayload;
    }

    /**
     * @throws AcsRepositoryException
     */
    private function handleGrpcResponseStatus($status, string $requestFqn): void
    {
        if ($status->code !== STATUS_OK) {
            $this->logger->error(
                sprintf('gRPC call %s failed.', $requestFqn),
                [
                    'code' => $status->code,
                    'message' => $status->details,
                ],
            );

            throw new AcsRepositoryException("Cannot store ACS payload.");
        }
    }
}
