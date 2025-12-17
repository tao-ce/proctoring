<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\EventSubscriber;

use App\EventSubscriber\ErrorHandlerSubscriber;
use App\Exception\DisabledFeatureFlagException;
use App\Security\Exception\LtiExceptionHandler;
use ColinODell\PsrTestLogger\TestLogger;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\Translation\Translator;
use Exception;

class ErrorHandlerSubscriberTest extends WebTestCase
{
    private ErrorHandlerSubscriber $subject;

    protected function setUp(): void
    {
        parent::setUp();
        static::bootKernel();
        $logger = new TestLogger();
        $translator = new Translator('en');
        $exceptionHandler = new LtiExceptionHandler(
            'http://test-url',
            $translator,
        );

        $this->subject = new ErrorHandlerSubscriber($logger, $exceptionHandler);
    }

    public function testNotMasterRequest()
    {
        $errorPrev = new Exception();
        $error = new Exception('test message', 500, $errorPrev);
        $request = new Request();
        $event = new ExceptionEvent(static::$kernel, $request, 2, $error);
        try {
            $this->subject->onKernelException($event);
        } catch (Exception $exception) {
            $this->fail($exception->getMessage());
        }
        $this->assertTrue(true);
    }

    public function testDisabledFeatureFlagExceptionIsRendering404code()
    {
        $error = new DisabledFeatureFlagException();
        $request = new Request();
        $event = new ExceptionEvent(static::$kernel, $request, 2, $error);

        try {
            $this->subject->onKernelException($event);
        } catch (Exception $exception) {
            $this->fail($exception->getMessage());
        }

        $this->assertSame(Response::HTTP_NOT_FOUND, $event->getResponse()->getStatusCode());
    }
}
