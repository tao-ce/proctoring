<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\SessionControl\Assessment;

use App\Entity\Acs\AcsPayload;
use App\Repository\Contract\AcsReadRepositoryInterface;
use App\Service\RegistrationProvider;
use App\Service\SessionControl\Assessment\Exception\AssessmentNotAuthorized;
use App\Service\SessionControl\Assessment\Exception\AuthorizedAssessmentNotFound;
use App\Service\SessionControl\Assessment\StartAuthorizedAssessmentService;
use OAT\Library\Lti1p3Core\Message\LtiMessageInterface;
use OAT\Library\Lti1p3Core\Registration\RegistrationInterface;
use OAT\Library\Lti1p3Proctoring\Message\Launch\Builder\StartAssessmentLaunchRequestBuilder;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class StartAuthorizedAssessmentServiceTest extends TestCase
{
    private const EXPECTED_ASSESSMENT_ID = 'assessmentId';
    private const EXPECTED_TENANT_ID = 'tenantId';
    private const START_ASSESSMENT_URL = 'StartAssessmentUrl';
    private const SESSION_DATA = 'SessionData';
    private const ATTEMPT_NUMBER = 1;

    private StartAuthorizedAssessmentService $subject;

    private AcsReadRepositoryInterface|MockObject $acsReadRepositoryMock;
    private RegistrationProvider|MockObject $registrationProviderMock;
    private StartAssessmentLaunchRequestBuilder|MockObject $startAssessmentLaunchRequestBuilderMock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->acsReadRepositoryMock = $this->createMock(AcsReadRepositoryInterface::class);
        $this->registrationProviderMock = $this->createMock(RegistrationProvider::class);
        $this->startAssessmentLaunchRequestBuilderMock = $this->createMock(StartAssessmentLaunchRequestBuilder::class);

        $this->subject = new StartAuthorizedAssessmentService(
            $this->acsReadRepositoryMock,
            $this->registrationProviderMock,
            $this->startAssessmentLaunchRequestBuilderMock,
        );
    }

    public function testSuccessfulStartWithAuthorizedAssessment(): void
    {
        $acsPayloadMock = $this->createMock(AcsPayload::class);
        $acsPayloadMock
            ->expects(self::once())
            ->method('isAuthorized')
            ->willReturn(true);
        $acsPayloadMock
            ->expects(self::once())
            ->method('getTenantId')
            ->willReturn(self::EXPECTED_TENANT_ID);
        $acsPayloadMock
            ->expects(self::once())
            ->method('getStartAssessmentUrl')
            ->willReturn(self::START_ASSESSMENT_URL);
        $acsPayloadMock
            ->expects(self::once())
            ->method('getSessionData')
            ->willReturn(self::SESSION_DATA);
        $acsPayloadMock
            ->expects(self::once())
            ->method('getAttemptNumber')
            ->willReturn(self::ATTEMPT_NUMBER);

        $this->acsReadRepositoryMock
            ->expects(self::once())
            ->method('find')
            ->with(self::EXPECTED_ASSESSMENT_ID)
            ->willReturn($acsPayloadMock);

        $registrationMock = $this->createMock(RegistrationInterface::class);

        $this->registrationProviderMock
            ->expects(self::once())
            ->method('provideByTenantId')
            ->with(self::EXPECTED_TENANT_ID)
            ->willReturn($registrationMock);

        $resultLtiMessageMock = $this->createMock(LtiMessageInterface::class);

        $this->startAssessmentLaunchRequestBuilderMock
            ->expects(self::once())
            ->method('buildStartAssessmentLaunchRequest')
            ->willReturn($resultLtiMessageMock);

        self::assertSame($resultLtiMessageMock, $this->subject->start(self::EXPECTED_ASSESSMENT_ID));
    }

    public function testFailedStartWithNotFoundAuthorizedAssessment(): void
    {
        $acsPayloadMock = $this->createMock(AcsPayload::class);
        $acsPayloadMock
            ->expects(self::never())
            ->method('isAuthorized')
            ->willReturn(true);
        $acsPayloadMock
            ->expects(self::never())
            ->method('getTenantId')
            ->willReturn(self::EXPECTED_TENANT_ID);
        $acsPayloadMock
            ->expects(self::never())
            ->method('getStartAssessmentUrl')
            ->willReturn(self::START_ASSESSMENT_URL);
        $acsPayloadMock
            ->expects(self::never())
            ->method('getSessionData')
            ->willReturn(self::SESSION_DATA);
        $acsPayloadMock
            ->expects(self::never())
            ->method('getAttemptNumber')
            ->willReturn(self::ATTEMPT_NUMBER);

        $this->acsReadRepositoryMock
            ->expects(self::once())
            ->method('find')
            ->with(self::EXPECTED_ASSESSMENT_ID)
            ->willReturn(null);

        $registrationMock = $this->createMock(RegistrationInterface::class);

        $this->registrationProviderMock
            ->expects(self::never())
            ->method('provideByTenantId')
            ->with(self::EXPECTED_TENANT_ID)
            ->willReturn($registrationMock);

        $resultLtiMessageMock = $this->createMock(LtiMessageInterface::class);

        $this->startAssessmentLaunchRequestBuilderMock
            ->expects(self::never())
            ->method('buildStartAssessmentLaunchRequest')
            ->willReturn($resultLtiMessageMock);

        $this->expectException(AuthorizedAssessmentNotFound::class);
        self::assertSame($resultLtiMessageMock, $this->subject->start(self::EXPECTED_ASSESSMENT_ID));
    }

    public function testFailedStartWithNotAuthorizedAssessment(): void
    {
        $acsPayloadMock = $this->createMock(AcsPayload::class);
        $acsPayloadMock
            ->expects(self::once())
            ->method('isAuthorized')
            ->willReturn(false);
        $acsPayloadMock
            ->expects(self::never())
            ->method('getTenantId')
            ->willReturn(self::EXPECTED_TENANT_ID);
        $acsPayloadMock
            ->expects(self::never())
            ->method('getStartAssessmentUrl')
            ->willReturn(self::START_ASSESSMENT_URL);
        $acsPayloadMock
            ->expects(self::never())
            ->method('getSessionData')
            ->willReturn(self::SESSION_DATA);
        $acsPayloadMock
            ->expects(self::never())
            ->method('getAttemptNumber')
            ->willReturn(self::ATTEMPT_NUMBER);

        $this->acsReadRepositoryMock
            ->expects(self::once())
            ->method('find')
            ->with(self::EXPECTED_ASSESSMENT_ID)
            ->willReturn($acsPayloadMock);

        $registrationMock = $this->createMock(RegistrationInterface::class);

        $this->registrationProviderMock
            ->expects(self::never())
            ->method('provideByTenantId')
            ->with(self::EXPECTED_TENANT_ID)
            ->willReturn($registrationMock);

        $resultLtiMessageMock = $this->createMock(LtiMessageInterface::class);

        $this->startAssessmentLaunchRequestBuilderMock
            ->expects(self::never())
            ->method('buildStartAssessmentLaunchRequest')
            ->willReturn($resultLtiMessageMock);

        $this->expectException(AssessmentNotAuthorized::class);
        self::assertSame($resultLtiMessageMock, $this->subject->start(self::EXPECTED_ASSESSMENT_ID));
    }
}
