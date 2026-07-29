<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025-2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Gateway;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Exception;

class DeliverGateway
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $deliverUrl,
    ) {
    }

    /**
     * Deletes a delivery execution.
     *
     * @param string $deliveryExecutionId the ID of the delivery execution to delete
     * @param string $token               the authorization token for the request
     * @param array  $extra               additional data to include in the request body
     *
     * @throws Exception
     * @throws TransportExceptionInterface
     */
    public function deleteDeliveryExecution(string $deliveryExecutionId, string $token, array $extra = []): void
    {
        $response = $this->httpClient->request(
            Request::METHOD_DELETE,
            sprintf('%s/api/v1/delivery-executions/%s', $this->deliverUrl, $this->cleanUrlEncode($deliveryExecutionId)),
            [
                'headers' => [
                    'Authorization' => sprintf('Bearer %s', $token),
                    'Content-Type' => 'application/json',
                ],
                'body' => json_encode($extra),
            ],
        );

        if (Response::HTTP_ACCEPTED !== $response->getStatusCode()) {
            throw new Exception(sprintf('Failed to delete delivery execution. Status code: %s. Content: %s', $response->getStatusCode(), $response->getContent()));
        }
    }

    public function createAcsUrl(string $deliveryExecutionId): string
    {
        return sprintf(
            '%s/api/v1/proctoring/assessment-control/%s',
            $this->deliverUrl,
            $this->cleanUrlEncode($deliveryExecutionId),
        );
    }

    private function cleanUrlEncode(string $deliveryExecutionId): string
    {
        $deliveryExecutionIdDoubleDecode = urldecode(urldecode($deliveryExecutionId));

        return urlencode($deliveryExecutionIdDoubleDecode);
    }
}
