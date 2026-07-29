<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\OpenTelemetry\EventSubscriber;

use OpenTelemetry\API\Globals;
use OpenTelemetry\SDK\Trace\TracerProviderInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\Event\WorkerStoppedEvent;
use Throwable;

#[AsEventListener(event: WorkerStoppedEvent::class)]
readonly class ShutdownListener
{
    public function __construct(private LoggerInterface $logger)
    {
    }

    public function __invoke(): void
    {
        $provider = Globals::tracerProvider();
        if (!$provider instanceof TracerProviderInterface) {
            return;
        }
        try {
            $provider->shutdown();
        } catch (Throwable $exception) {
            $this->logger->error($exception->getMessage(), compact('exception'));
        }
    }
}
