<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository\Trait;

use App\Entity\Acs\AcsPayload;
use App\Entity\AssessmentStatus;
use App\Repository\Exception\AcsRepositoryException;
use Psr\Log\LoggerInterface;
use Storer\GetPayloadRequest;
use Storer\GetPayloadsRequest;
use Storer\Payload;
use Storer\StorerServiceClient;

use const Grpc\STATUS_NOT_FOUND;
use const Grpc\STATUS_OK;

trait AcsPayloadReadTrait
{
    protected readonly StorerServiceClient $storerServiceClient;
    protected readonly LoggerInterface $logger;

    public function find(string $key): ?AcsPayload
    {
        $request = new GetPayloadRequest(['payloadID' => $key]);
        $this->logger->debug('Calling storer service to fetch ACS payload.', ['payload_id' => $key]);
        $this->logger->debug('REQUEST', [
            'key' => $key,
            'request' => $request,
            'payloadId' => $request->getPayloadID(),
        ]);

        [$response, $status] = $this->storerServiceClient->GetPayload($request)->wait();
        $this->logger->debug('RESPONSE', ['response' => $response]);

        return $this->handleGrpcResponse(
            $status,
            $request::class,
            fn() => $this->protoToAcsPayload($response->getPayload()),
        );
    }

    public function findAll(array $keys): array
    {
        $request = new GetPayloadsRequest(['payloadsID' => $keys]);
        $this->logger->debug('Calling storer service to fetch ACS payloads.');

        [$response, $status] = $this->storerServiceClient->GetPayloads($request)->wait();
        $this->logger->debug('RESPONSE', ['response' => $response]);

        return $this->handleGrpcResponse(
            $status,
            $request::class,
            fn() => array_map([$this, 'protoToAcsPayload'], iterator_to_array($response->getPayloads())),
            fn() => [],
        );
    }

    private function protoToAcsPayload(Payload $payload): AcsPayload
    {
        $actions = [];
        foreach ($payload->getActions() as $action) {
            $actions[] = $action;
        }

        return new AcsPayload(
            $payload->getId(),
            $payload->getResourceLink(),
            $payload->getContextID(),
            $payload->getUserID(),
            $payload->getTenantID(),
            $payload->getAttemptNumber(),
            $payload->getStartAssessmentURL(),
            $payload->getSessionData(),
            $payload->getAssessmentControlURL(),
            $actions,
            AssessmentStatus::tryFrom($payload->getAssessmentStatus()) ?? AssessmentStatus::INITIAL,
        );
    }

    protected function handleGrpcResponse(
        $status,
        string $requestFqn,
        callable $successHandler,
        ?callable $notFoundHandler = null,
    ) {
        switch ($status->code) {
            case STATUS_OK:
                return $successHandler();
            case STATUS_NOT_FOUND:
                return $notFoundHandler !== null ? $notFoundHandler() : null;
            default:
                $this->logger->error(
                    sprintf('gRPC call %s failed.', $requestFqn),
                    [
                        'code' => $status->code,
                        'message' => $status->details,
                    ],
                );
                throw new AcsRepositoryException('Cannot access ACS payload.');
        }
    }
}
