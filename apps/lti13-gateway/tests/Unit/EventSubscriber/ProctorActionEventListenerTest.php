<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\EventSubscriber;

use App\Event\ProctorActionEvent;
use App\EventSubscriber\ProctorActionEventListener;
use App\Model\ProctorActionMetadata;
use Carbon\Carbon;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use stdClass;

class ProctorActionEventListenerTest extends TestCase
{
    private ProctorActionEventListener $subject;
    private LoggerInterface|MockObject $loggerMock;
    private MessageBusInterface|MockObject $messageBusMock;

    protected function setUp(): void
    {
        $this->loggerMock = $this->createMock(LoggerInterface::class);
        $this->messageBusMock = $this->createMock(MessageBusInterface::class);

        $this->subject = new ProctorActionEventListener(
            $this->loggerMock,
            $this->messageBusMock,
        );
    }

    public function testInvoke(): void
    {
        $date = Carbon::create();
        Carbon::setTestNow($date);

        $metadata = new ProctorActionMetadata();
        $metadata
            ->setProctorId('proctorId')
            ->setProctorName('proctorName')
            ->setIp('127.0.0.1')
            ->setUserAgent('Symfony BrowserKit');

        $event = new ProctorActionEvent(
            'proctorAction',
            $metadata,
            'testTakerId',
            'deliveryExecutionId',
            'tenantId',
            Carbon::getTestNow(),
        );

        $this->loggerMock->expects($this->exactly(2))
            ->method('info')
            ->withConsecutive(
                ['Proctor action event received', $event->normalize()],
                ['Proctor action message dispatched'],
            );

        $this->messageBusMock
            ->expects($this->once())
            ->method('dispatch')
            ->with(
                $this->callback(
                    function ($message) use ($event) {
                        return $message->getProctorId() === $event->getProctorActionMetadata()->getProctorId()
                        && $message->getProctorName() === $event->getProctorActionMetadata()->getProctorName()
                        && $message->getIp() === $event->getProctorActionMetadata()->getIp()
                        && $message->getUserAgent() === $event->getProctorActionMetadata()->getUserAgent()
                        && $message->getProctorAction() === $event->getProctorAction()
                        && $message->getTestTakerId() === $event->getTestTakerId()
                        && $message->getDeliveryExecutionId() === $event->getDeliveryExecutionId()
                        && $message->getTenantId() === $event->getTenantId()
                        && $message->getTriggeredAt() === $event->getTriggeredAt();
                    },
                ),
            )
            ->willReturn(new Envelope(new stdClass()));

        $this->subject->__invoke($event);
    }
}
