<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Logger;

use App\Logger\CorrelationIdProcessor;
use Monolog\Level;
use Monolog\LogRecord;
use PHPUnit\Framework\TestCase;
use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidFactory;
use Symfony\Component\HttpFoundation\HeaderBag;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use DateTimeImmutable;
use Exception;

class CorrelationIdProcessorTest extends TestCase
{
    private CorrelationIdProcessor $subject;

    private Request $requestMock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->requestMock = $this->createMock(Request::class);
        $requestStackMock = $this->createMock(RequestStack::class);
        $requestStackMock->method('getCurrentRequest')
            ->willReturn($this->requestMock);

        $this->subject = new CorrelationIdProcessor($requestStackMock);
    }

    public function testInvokeWithHeader()
    {
        $requestIdHeader = 'REQUEST_ID_HEADER';
        $this->requestMock->headers = new HeaderBag(['X-Request-Id' => $requestIdHeader]);

        $logRecord = new LogRecord(
            datetime: new DateTimeImmutable(),
            channel: 'app',
            level: Level::Info,
            message: 'log message',
        );
        $result = $this->subject->__invoke($logRecord);

        $this->assertSame(
            'log message',
            $result['message'],
            'Processed log message must remain the same.',
        );
    }

    public function testInvokeWithoutHeader()
    {
        $uuidString = 'RANDOM_UUID';
        $uuidMock = $this->createMock(Uuid::class);
        $uuidMock->method('toString')->willReturn($uuidString);
        $uuidFactory = $this->createMock(UuidFactory::class);
        $uuidFactory->method('uuid4')->willReturn($uuidMock);
        Uuid::setFactory($uuidFactory);

        $this->requestMock->headers = new HeaderBag([]);
        $logRecord = new LogRecord(
            datetime: new DateTimeImmutable(),
            channel: 'app',
            level: Level::Info,
            message: 'log message',
        );
        $result = $this->subject->__invoke($logRecord);

        $this->assertSame(
            'log message',
            $result['message'],
            'Processed log message must remain the same.',
        );
    }

    public function testInvokeUuidThrowsException()
    {
        $uuidFactory = $this->createMock(UuidFactory::class);
        $uuidFactory->method('uuid4')->willThrowException(new Exception('UUID generation failed'));
        Uuid::setFactory($uuidFactory);

        $this->requestMock->headers = new HeaderBag([]);
        $logRecord = new LogRecord(
            datetime: new DateTimeImmutable(),
            channel: 'app',
            level: Level::Info,
            message: 'log message',
        );
        $result = $this->subject->__invoke($logRecord);

        $this->assertSame(
            $logRecord,
            $result,
            'Processed record must remain the same.',
        );
    }
}
