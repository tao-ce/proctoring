<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\SessionControl\Assessment;

use App\Entity\Acs\AcsPayload;
use App\Entity\AssessmentStatus;
use App\Event\ProctorActionEvent;
use App\Model\ProctorActionMetadata;
use App\Repository\Contract\AssessmentRepositoryInterface;
use App\Service\SessionControl\Assessment\AuthorizeAssessmentService;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use stdClass;

class AuthorizeAssessmentServiceTest extends TestCase
{
    private const EXPECTED_NOT_FOUND_ASSESSMENTS_ID = 'notFoundAssessmentId';
    private const EXPECTED_AUTHORIZED_ASSESSMENT_ID = 'authorizedAssessmentId';
    private const EXPECTED_MULTIPLE_ASSESSMENTS_ID = [
        'assessment1',
        'assessment2',
    ];

    private AuthorizeAssessmentService $subject;

    private EventDispatcherInterface|MockObject $eventDispatcherMock;
    private AssessmentRepositoryInterface|MockObject $assessmentRepositoryMock;
    private MessageBusInterface|MockObject $messageBusMock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->eventDispatcherMock = $this->createMock(EventDispatcherInterface::class);
        $this->assessmentRepositoryMock = $this->createMock(AssessmentRepositoryInterface::class);
        $this->messageBusMock = $this->createMock(MessageBusInterface::class);

        $this->subject = new AuthorizeAssessmentService(
            $this->eventDispatcherMock,
            $this->assessmentRepositoryMock,
            $this->messageBusMock,
        );
    }

    public function testSuccessMultipleAssessmentAuthorization(): void
    {
        $metadata = new ProctorActionMetadata();
        $metadata
            ->setProctorId('proctorId')
            ->setProctorName('proctorName')
            ->setIp('127.0.0.1')
            ->setUserAgent('Symfony BrowserKit');

        $this->messageBusMock
            ->expects(self::exactly(count(self::EXPECTED_MULTIPLE_ASSESSMENTS_ID)))
            ->method('dispatch')
            ->willReturn(new Envelope(new stdClass()));
        $assessments = [];
        foreach (self::EXPECTED_MULTIPLE_ASSESSMENTS_ID as $assessmentId) {
            $acsPayloadMock = $this->createMock(AcsPayload::class);
            $acsPayloadMock->expects(self::once())->method('isAuthorized')->willReturn(false);
            $acsPayloadMock->expects(self::once())->method('authorize');
            $acsPayloadMock->expects(self::atLeast(2))->method('getId')->willReturn($assessmentId);
            $acsPayloadMock->method('getUserId')->willReturn('testTakerId');
            $acsPayloadMock->method('getTenantId')->willReturn('tenantId');
            $acsPayloadMock
                ->expects(self::once())
                ->method('getAssessmentStatus')
                ->willReturn(AssessmentStatus::AUTHORIZED);
            $assessments[] = $acsPayloadMock;
        }

        $this->assessmentRepositoryMock
            ->expects(self::once())
            ->method('findAll')
            ->with(self::EXPECTED_MULTIPLE_ASSESSMENTS_ID)
            ->willReturn($assessments);
        $this->assessmentRepositoryMock
            ->expects(self::once())
            ->method('saveBulk')
            ->with($assessments);

        $matcher = $this->exactly(count(self::EXPECTED_MULTIPLE_ASSESSMENTS_ID));
        $this->eventDispatcherMock
            ->expects($matcher)
            ->method('dispatch')
            ->willReturnCallback(function (ProctorActionEvent $event) use ($matcher) {
                switch ($matcher->getInvocationCount()) {
                    case 1:
                        $this->assertInstanceOf(ProctorActionEvent::class, $event);
                        $this->assertSame('proctorId', $event->getProctorActionMetadata()->getProctorId());
                        $this->assertSame('proctorName', $event->getProctorActionMetadata()->getProctorName());
                        $this->assertSame('127.0.0.1', $event->getProctorActionMetadata()->getIp());
                        $this->assertSame('Symfony BrowserKit', $event->getProctorActionMetadata()->getUserAgent());
                        $this->assertSame(ProctorActionEvent::ACTION_AUTHORIZE, $event->getProctorAction());
                        $this->assertSame('testTakerId', $event->getTestTakerId());
                        $this->assertSame('assessment1', $event->getDeliveryExecutionId());
                        $this->assertSame('tenantId', $event->getTenantId());

                        return $event;

                    case 2:
                        $this->assertInstanceOf(ProctorActionEvent::class, $event);
                        $this->assertSame('proctorId', $event->getProctorActionMetadata()->getProctorId());
                        $this->assertSame('proctorName', $event->getProctorActionMetadata()->getProctorName());
                        $this->assertSame('127.0.0.1', $event->getProctorActionMetadata()->getIp());
                        $this->assertSame('Symfony BrowserKit', $event->getProctorActionMetadata()->getUserAgent());
                        $this->assertSame(ProctorActionEvent::ACTION_AUTHORIZE, $event->getProctorAction());
                        $this->assertSame('testTakerId', $event->getTestTakerId());
                        $this->assertSame('assessment2', $event->getDeliveryExecutionId());
                        $this->assertSame('tenantId', $event->getTenantId());

                        return $event;

                    default:
                        self::fail('Unexpected event type');
                }
            });

        $notFound = $this->subject->authorizeBulk(self::EXPECTED_MULTIPLE_ASSESSMENTS_ID, $metadata);

        self::assertEmpty($notFound);
    }

    public function testSuccessMultipleAssessmentAuthorizationIgnoringAuthorized(): void
    {
        $this->messageBusMock
            ->expects(self::exactly(count(self::EXPECTED_MULTIPLE_ASSESSMENTS_ID)))
            ->method('dispatch')
            ->willReturn(new Envelope(new stdClass()));

        $authorizedPayloadMock = $this->createMock(AcsPayload::class);
        $authorizedPayloadMock->expects(self::once())->method('isAuthorized')->willReturn(true);
        $authorizedPayloadMock->expects(self::never())->method('authorize');
        $authorizedPayloadMock
            ->expects(self::once())
            ->method('getId')
            ->willReturn(self::EXPECTED_AUTHORIZED_ASSESSMENT_ID);

        $assessments = [$authorizedPayloadMock];
        foreach (self::EXPECTED_MULTIPLE_ASSESSMENTS_ID as $assessmentId) {
            $acsPayloadMock = $this->createMock(AcsPayload::class);
            $acsPayloadMock->expects(self::once())->method('isAuthorized')->willReturn(false);
            $acsPayloadMock->expects(self::once())->method('authorize');
            $acsPayloadMock->expects(self::atLeast(2))->method('getId')->willReturn($assessmentId);
            $acsPayloadMock
                ->expects(self::once())
                ->method('getAssessmentStatus')
                ->willReturn(AssessmentStatus::AUTHORIZED);
            $assessments[] = $acsPayloadMock;
        }

        $argumentIdSet = [
            self::EXPECTED_AUTHORIZED_ASSESSMENT_ID,
            ...self::EXPECTED_MULTIPLE_ASSESSMENTS_ID,
        ];

        $this->assessmentRepositoryMock
            ->expects(self::once())
            ->method('findAll')
            ->with($argumentIdSet)
            ->willReturn($assessments);
        $this->assessmentRepositoryMock
            ->expects(self::once())
            ->method('saveBulk')
            ->with($assessments);

        $notFound = $this->subject->authorizeBulk($argumentIdSet, new ProctorActionMetadata());

        self::assertEmpty($notFound);
    }

    public function testSuccessMultipleAssessmentAuthorizationWithNotFoundAssessment(): void
    {
        $this->messageBusMock
            ->expects(self::exactly(count(self::EXPECTED_MULTIPLE_ASSESSMENTS_ID)))
            ->method('dispatch')
            ->willReturn(new Envelope(new stdClass()));

        $assessments = [];
        foreach (self::EXPECTED_MULTIPLE_ASSESSMENTS_ID as $assessmentId) {
            $acsPayloadMock = $this->createMock(AcsPayload::class);
            $acsPayloadMock->expects(self::once())->method('isAuthorized')->willReturn(false);
            $acsPayloadMock->expects(self::once())->method('authorize');
            $acsPayloadMock->expects(self::atLeast(2))->method('getId')->willReturn($assessmentId);
            $acsPayloadMock
                ->expects(self::once())
                ->method('getAssessmentStatus')
                ->willReturn(AssessmentStatus::AUTHORIZED);
            $assessments[] = $acsPayloadMock;
        }

        $argumentIdSet = [
            self::EXPECTED_NOT_FOUND_ASSESSMENTS_ID,
            ...self::EXPECTED_MULTIPLE_ASSESSMENTS_ID,
        ];

        $this->assessmentRepositoryMock
            ->expects(self::once())
            ->method('findAll')
            ->with($argumentIdSet)
            ->willReturn($assessments);
        $this->assessmentRepositoryMock
            ->expects(self::once())
            ->method('saveBulk')
            ->with($assessments);

        $notFound = $this->subject->authorizeBulk($argumentIdSet, new ProctorActionMetadata());

        self::assertCount(1, $notFound);
        self::assertContains(self::EXPECTED_NOT_FOUND_ASSESSMENTS_ID, $notFound);
    }
}
