<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\EventSubscriber;

use App\Contracts\LogIdentifierAwareInterface;
use App\Contracts\LtiToolTranslatableMessageExceptionHandlerInterface;
use App\Exception\DisabledFeatureFlagException;
use App\Security\Exception\LtiExceptionHandler;
use Psr\Log\LoggerInterface;
use Ramsey\Uuid\Uuid;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\KernelEvents;
use Exception;

class ErrorHandlerSubscriber implements EventSubscriberInterface
{
    private LoggerInterface $logger;

    private LtiToolTranslatableMessageExceptionHandlerInterface $exceptionHandler;

    public function __construct(
        LoggerInterface $logger,
        LtiToolTranslatableMessageExceptionHandlerInterface $exceptionHandler,
    ) {
        $this->logger = $logger;
        /* @var LtiExceptionHandler $exceptionHandler */
        $this->exceptionHandler = $exceptionHandler;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::EXCEPTION => 'onKernelException',
        ];
    }

    /**
     * @throws Exception
     */
    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        $logIdentifier = $event->getRequest()->headers->get('X-Request-Id') ?? Uuid::uuid4()->toString();

        if ($exception instanceof HttpException) {
            return;
        }

        if ($exception instanceof DisabledFeatureFlagException) {
            $event->setResponse(new Response(null, Response::HTTP_NOT_FOUND));

            return;
        }

        if ($this->exceptionHandler instanceof LogIdentifierAwareInterface) {
            $this->exceptionHandler->setLogIdentifier($logIdentifier);
        }

        do {
            $this->logger->error(
                '[' . $logIdentifier . '] ' . $this->exceptionHandler->getTranslatedText($exception->getMessage()),
                ['previousException' => $exception->getTrace()],
            );
        } while ($exception = $exception->getPrevious());

        if (!$event->isMainRequest()) {
            return;
        }

        $event->setResponse($this->exceptionHandler->handle($event->getThrowable(), $event->getRequest()));
    }
}
