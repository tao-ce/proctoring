<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Logger;

use Monolog\LogRecord;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\RequestStack;
use Exception;

class CorrelationIdProcessor
{
    private RequestStack $requestStack;

    public function __construct(RequestStack $requestStack)
    {
        $this->requestStack = $requestStack;
    }

    public function __invoke(LogRecord $record): LogRecord
    {
        try {
            $request = $this->requestStack->getCurrentRequest();

            if (null !== $request) {
                $record['correlation_id'] = $request->headers->get('X-Request-Id') ?? Uuid::uuid4()->toString();
            }
        } catch (Exception) {
            // keep it silent
        }

        return $record;
    }
}
