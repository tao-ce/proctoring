<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action\DeliveryExecution;

use App\Gateway\DeliverGateway;
use Lcobucci\JWT\Token;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Exception;
use JsonException;
use Throwable;

class DeleteDeliveryExecutionAction
{
    public function __construct(
        private readonly DeliverGateway $deliverGateway,
    ) {
    }

    /**
     * @throws Exception
     */
    public function __invoke(string $id, Request $request, Token $accessToken): Response
    {
        try {
            $extra = json_decode($request->getContent() ?? '', true);
            $extra = $extra['extra'] ?? [];

            $this->deliverGateway->deleteDeliveryExecution($id, $accessToken->toString(), $extra);
        } catch (Exception $exception) {
            throw new HttpException(Response::HTTP_INTERNAL_SERVER_ERROR, $exception->getMessage(), $exception);
        }

        return new Response(null, Response::HTTP_NO_CONTENT);
    }
}
