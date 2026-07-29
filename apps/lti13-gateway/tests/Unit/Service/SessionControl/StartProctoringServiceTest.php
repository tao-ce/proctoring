<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\SessionControl;

use App\Entity\Acs\AcsPayload;
use App\Factory\Acs\AcsPayloadFactoryInterface;
use App\Factory\Assessment\Contract\AssessmentAwaitingAuthorizationResponseFactoryInterface;
use App\Repository\Contract\AssessmentRepositoryInterface;
use App\Service\RegistrationProvider;
use App\Service\SessionControl\StartProctoringService;
use App\Service\SessionControl\TestTakerAuthorizationService;
use OAT\Library\Lti1p3Core\Message\LtiMessageInterface;
use OAT\Library\Lti1p3Core\Message\Payload\Claim\LaunchPresentationClaim;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use OAT\Library\Lti1p3Core\Registration\RegistrationInterface;
use OAT\Library\Lti1p3Proctoring\Message\Launch\Builder\StartAssessmentLaunchRequestBuilder;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;

class StartProctoringServiceTest extends TestCase
{
    private const EXPECTED_TENANT_ID = 'tenantId';
    private const EXPECTED_ASSESSMENT_ID = 'assessmentId';
    private const EXPECTED_REDIRECT_FORM = 'redirectForm';
    private const EXPECTED_LOCALE = 'en-US';

    private StartProctoringService $subject;

    private TestTakerAuthorizationService|MockObject $testTakerAuthorizationService;
    private AcsPayloadFactoryInterface|MockObject $acsPayloadFactoryMock;
    private AssessmentRepositoryInterface|MockObject $assessmentRepositoryMock;
    private LoggerInterface|MockObject $loggerMock;
    private RegistrationProvider|MockObject $registrationProviderMock;
    private StartAssessmentLaunchRequestBuilder|MockObject $startAssessmentLaunchRequestBuilderMock;
    private AssessmentAwaitingAuthorizationResponseFactoryInterface|MockObject $assessmentAwaitingAuthorizationResponseFactoryMock;

    protected function setUp(): void
    {
        parent::setUp();
        $this->testTakerAuthorizationService = $this->createMock(
            TestTakerAuthorizationService::class,
        );
        $this->acsPayloadFactoryMock = $this->createMock(AcsPayloadFactoryInterface::class);
        $this->assessmentRepositoryMock = $this->createMock(AssessmentRepositoryInterface::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);
        $this->registrationProviderMock = $this->createMock(RegistrationProvider::class);
        $this->startAssessmentLaunchRequestBuilderMock = $this->createMock(StartAssessmentLaunchRequestBuilder::class);
        $this->assessmentAwaitingAuthorizationResponseFactoryMock = $this->createMock(AssessmentAwaitingAuthorizationResponseFactoryInterface::class);

        $this->subject = new StartProctoringService(
            $this->testTakerAuthorizationService,
            $this->acsPayloadFactoryMock,
            $this->assessmentRepositoryMock,
            $this->loggerMock,
            $this->registrationProviderMock,
            $this->createMock(MessageBusInterface::class),
            $this->assessmentAwaitingAuthorizationResponseFactoryMock,
            $this->startAssessmentLaunchRequestBuilderMock,
        );
    }

    public function testSuccessfulMonitoredAssessmentStartWithFreshAssessment()
    {
        $ltiMessagePayloadMock = $this->createMock(LtiMessagePayloadInterface::class);
        $assessmentFromMessage = $this->createMock(AcsPayload::class);
        $assessmentFromMessage
            ->expects(self::exactly(1))
            ->method('getId')
            ->willReturn(self::EXPECTED_ASSESSMENT_ID);
        $assessmentFromMessage
            ->expects(self::never())
            ->method('isAuthorized');
        $assessmentFromMessage
            ->expects(self::once())
            ->method('getTenantId')
            ->willReturn(self::EXPECTED_TENANT_ID);

        $this->assessmentRepositoryMock
            ->expects(self::once())
            ->method('find')
            ->with(self::EXPECTED_ASSESSMENT_ID)
            ->willReturn(null);
        $this->assessmentRepositoryMock
            ->expects(self::once())
            ->method('save')
            ->with($assessmentFromMessage);

        $this->acsPayloadFactoryMock
            ->expects(self::once())
            ->method('createFromLtiMessagePayload')
            ->with($ltiMessagePayloadMock, self::EXPECTED_TENANT_ID)
            ->willReturn($assessmentFromMessage);

        $this->testTakerAuthorizationService
            ->expects(self::once())
            ->method('authorizationRequired')
            ->willReturn(false);

        $registrationMock = $this->createMock(RegistrationInterface::class);
        $this->registrationProviderMock
            ->expects(self::once())
            ->method('provideByTenantId')
            ->with(self::EXPECTED_TENANT_ID)
            ->willReturn($registrationMock);

        $startAssessmentLaunchLtiMessageMock = $this->createMock(LtiMessageInterface::class);
        $startAssessmentLaunchLtiMessageMock
            ->expects(self::once())
            ->method('toHtmlRedirectForm')
            ->willReturn(self::EXPECTED_REDIRECT_FORM);

        $this->startAssessmentLaunchRequestBuilderMock
            ->expects(self::once())
            ->method('buildStartAssessmentLaunchRequestFromPayload')
            ->with($ltiMessagePayloadMock, $registrationMock)
            ->willReturn($startAssessmentLaunchLtiMessageMock);

        $this->assessmentAwaitingAuthorizationResponseFactoryMock
            ->expects(self::never())
            ->method('create');

        $response = $this->subject->start($ltiMessagePayloadMock, self::EXPECTED_TENANT_ID);
        self::assertInstanceOf(Response::class, $response);
        self::assertNotInstanceOf(RedirectResponse::class, $response);
        self::assertEquals(self::EXPECTED_REDIRECT_FORM, $response->getContent());
    }

    public function testSuccessfulMonitoredAssessmentStartWithRelaunchedAssessment()
    {
        $ltiMessagePayloadMock = $this->createMock(LtiMessagePayloadInterface::class);
        $assessmentFromMessage = $this->createMock(AcsPayload::class);
        $assessmentFromMessage
            ->expects(self::exactly(1))
            ->method('getId')
            ->willReturn(self::EXPECTED_ASSESSMENT_ID);
        $assessmentFromMessage
            ->expects(self::never())
            ->method('isAuthorized');

        $storedAssessment = $this->createMock(AcsPayload::class);
        $storedAssessment
            ->expects(self::once())
            ->method('getTenantId')
            ->willReturn(self::EXPECTED_TENANT_ID);
        $storedAssessment
            ->expects(self::once())
            ->method('actualizeLaunchData')
            ->with($assessmentFromMessage);

        $this->assessmentRepositoryMock
            ->expects(self::once())
            ->method('find')
            ->with(self::EXPECTED_ASSESSMENT_ID)
            ->willReturn($storedAssessment);
        $this->assessmentRepositoryMock
            ->expects(self::once())
            ->method('save')
            ->with($storedAssessment);

        $this->acsPayloadFactoryMock
            ->expects(self::once())
            ->method('createFromLtiMessagePayload')
            ->with($ltiMessagePayloadMock, self::EXPECTED_TENANT_ID)
            ->willReturn($assessmentFromMessage);

        $this->testTakerAuthorizationService
            ->expects(self::once())
            ->method('authorizationRequired')
            ->willReturn(false);

        $registrationMock = $this->createMock(RegistrationInterface::class);
        $this->registrationProviderMock
            ->expects(self::once())
            ->method('provideByTenantId')
            ->with(self::EXPECTED_TENANT_ID)
            ->willReturn($registrationMock);

        $startAssessmentLaunchLtiMessageMock = $this->createMock(LtiMessageInterface::class);
        $startAssessmentLaunchLtiMessageMock
            ->expects(self::once())
            ->method('toHtmlRedirectForm')
            ->willReturn(self::EXPECTED_REDIRECT_FORM);

        $this->startAssessmentLaunchRequestBuilderMock
            ->expects(self::once())
            ->method('buildStartAssessmentLaunchRequestFromPayload')
            ->with($ltiMessagePayloadMock, $registrationMock)
            ->willReturn($startAssessmentLaunchLtiMessageMock);

        $this->assessmentAwaitingAuthorizationResponseFactoryMock
            ->expects(self::never())
            ->method('create');

        $response = $this->subject->start($ltiMessagePayloadMock, self::EXPECTED_TENANT_ID);
        self::assertInstanceOf(Response::class, $response);
        self::assertNotInstanceOf(RedirectResponse::class, $response);
        self::assertEquals(self::EXPECTED_REDIRECT_FORM, $response->getContent());
    }

    public function testSuccessfulRequiredAuthorizationMonitoredAssessmentStartWithFreshNotAuthorizedAssessment()
    {
        $ltiMessagePayloadMock = $this->createMock(LtiMessagePayloadInterface::class);
        $assessmentFromMessage = $this->createMock(AcsPayload::class);
        $assessmentFromMessage
            ->expects(self::once())
            ->method('getId')
            ->willReturn(self::EXPECTED_ASSESSMENT_ID);
        $assessmentFromMessage
            ->expects(self::once())
            ->method('isAuthorized')
            ->willReturn(false);

        $this->assessmentRepositoryMock
            ->expects(self::once())
            ->method('find')
            ->with(self::EXPECTED_ASSESSMENT_ID)
            ->willReturn(null);
        $this->assessmentRepositoryMock
            ->expects(self::once())
            ->method('save')
            ->with($assessmentFromMessage);

        $this->acsPayloadFactoryMock
            ->expects(self::once())
            ->method('createFromLtiMessagePayload')
            ->with($ltiMessagePayloadMock, self::EXPECTED_TENANT_ID)
            ->willReturn($assessmentFromMessage);

        $this->testTakerAuthorizationService
            ->expects(self::once())
            ->method('authorizationRequired')
            ->willReturn(true);

        $this->registrationProviderMock
            ->expects(self::never())
            ->method('provideByTenantId');

        $startAssessmentLaunchLtiMessageMock = $this->createMock(LtiMessageInterface::class);
        $startAssessmentLaunchLtiMessageMock
            ->expects(self::never())
            ->method('toHtmlRedirectForm');

        $this->startAssessmentLaunchRequestBuilderMock
            ->expects(self::never())
            ->method('buildStartAssessmentLaunchRequestFromPayload');

        $this->assessmentAwaitingAuthorizationResponseFactoryMock
            ->expects(self::once())
            ->method('create')
            ->with($assessmentFromMessage, null)
            ->willReturn($this->createMock(RedirectResponse::class));

        $response = $this->subject->start($ltiMessagePayloadMock, self::EXPECTED_TENANT_ID);

        self::assertInstanceOf(RedirectResponse::class, $response);
    }

    public function testSuccessfulRequiredAuthorizationMonitoredAssessmentStartWithRelaunchedNotAuthorizedAssessment()
    {
        $ltiMessagePayloadMock = $this->createMock(LtiMessagePayloadInterface::class);
        $assessmentFromMessage = $this->createMock(AcsPayload::class);
        $assessmentFromMessage
            ->expects(self::exactly(1))
            ->method('getId')
            ->willReturn(self::EXPECTED_ASSESSMENT_ID);
        $assessmentFromMessage
            ->expects(self::never())
            ->method('isAuthorized');

        $storedAssessment = $this->createMock(AcsPayload::class);
        $storedAssessment
            ->expects(self::once())
            ->method('isAuthorized')
            ->willReturn(false);
        $storedAssessment
            ->expects(self::once())
            ->method('actualizeLaunchData')
            ->with($assessmentFromMessage);

        $this->assessmentRepositoryMock
            ->expects(self::once())
            ->method('find')
            ->with(self::EXPECTED_ASSESSMENT_ID)
            ->willReturn($storedAssessment);
        $this->assessmentRepositoryMock
            ->expects(self::once())
            ->method('save')
            ->with($storedAssessment);

        $this->acsPayloadFactoryMock
            ->expects(self::once())
            ->method('createFromLtiMessagePayload')
            ->with($ltiMessagePayloadMock, self::EXPECTED_TENANT_ID)
            ->willReturn($assessmentFromMessage);

        $this->testTakerAuthorizationService
            ->expects(self::once())
            ->method('authorizationRequired')
            ->willReturn(true);

        $this->registrationProviderMock
            ->expects(self::never())
            ->method('provideByTenantId');

        $startAssessmentLaunchLtiMessageMock = $this->createMock(LtiMessageInterface::class);
        $startAssessmentLaunchLtiMessageMock
            ->expects(self::never())
            ->method('toHtmlRedirectForm');

        $this->startAssessmentLaunchRequestBuilderMock
            ->expects(self::never())
            ->method('buildStartAssessmentLaunchRequestFromPayload');

        $this->assessmentAwaitingAuthorizationResponseFactoryMock
            ->expects(self::once())
            ->method('create')
            ->with($storedAssessment, null)
            ->willReturn($this->createMock(RedirectResponse::class));

        $response = $this->subject->start($ltiMessagePayloadMock, self::EXPECTED_TENANT_ID);

        self::assertTrue(is_subclass_of($response, RedirectResponse::class));
    }

    public function testSuccessfulRequiredAuthorizationMonitoredAssessmentStartWithRelaunchedAuthorizedAssessment()
    {
        $ltiMessagePayloadMock = $this->createMock(LtiMessagePayloadInterface::class);
        $assessmentFromMessage = $this->createMock(AcsPayload::class);
        $assessmentFromMessage
            ->expects(self::exactly(1))
            ->method('getId')
            ->willReturn(self::EXPECTED_ASSESSMENT_ID);
        $assessmentFromMessage
            ->expects(self::never())
            ->method('isAuthorized');

        $storedAssessment = $this->createMock(AcsPayload::class);
        $storedAssessment
            ->expects(self::never())
            ->method('getId');
        $storedAssessment
            ->expects(self::once())
            ->method('isAuthorized')
            ->willReturn(true);
        $storedAssessment
            ->expects(self::once())
            ->method('getTenantId')
            ->willReturn(self::EXPECTED_TENANT_ID);
        $storedAssessment
            ->expects(self::once())
            ->method('actualizeLaunchData')
            ->with($assessmentFromMessage);

        $this->assessmentRepositoryMock
            ->expects(self::once())
            ->method('find')
            ->with(self::EXPECTED_ASSESSMENT_ID)
            ->willReturn($storedAssessment);
        $this->assessmentRepositoryMock
            ->expects(self::once())
            ->method('save')
            ->with($storedAssessment);

        $this->acsPayloadFactoryMock
            ->expects(self::once())
            ->method('createFromLtiMessagePayload')
            ->with($ltiMessagePayloadMock, self::EXPECTED_TENANT_ID)
            ->willReturn($assessmentFromMessage);

        $this->testTakerAuthorizationService
            ->expects(self::once())
            ->method('authorizationRequired')
            ->willReturn(true);

        $registrationMock = $this->createMock(RegistrationInterface::class);
        $this->registrationProviderMock
            ->expects(self::once())
            ->method('provideByTenantId')
            ->with(self::EXPECTED_TENANT_ID)
            ->willReturn($registrationMock);

        $startAssessmentLaunchLtiMessageMock = $this->createMock(LtiMessageInterface::class);
        $startAssessmentLaunchLtiMessageMock
            ->expects(self::once())
            ->method('toHtmlRedirectForm')
            ->willReturn(self::EXPECTED_REDIRECT_FORM);

        $this->startAssessmentLaunchRequestBuilderMock
            ->expects(self::once())
            ->method('buildStartAssessmentLaunchRequestFromPayload')
            ->with($ltiMessagePayloadMock, $registrationMock)
            ->willReturn($startAssessmentLaunchLtiMessageMock);

        $response = $this->subject->start($ltiMessagePayloadMock, self::EXPECTED_TENANT_ID);

        self::assertInstanceOf(Response::class, $response);
        self::assertNotInstanceOf(RedirectResponse::class, $response);
        self::assertEquals(self::EXPECTED_REDIRECT_FORM, $response->getContent());
    }

    public function testSuccessAuthorizationRedirectionWithLaunchPresentationWithoutLocale(): void
    {
        $launchPresentationClaimMock = $this->createMock(LaunchPresentationClaim::class);
        $launchPresentationClaimMock
            ->expects(self::once())
            ->method('getLocale')
            ->willReturn(null);
        $ltiMessagePayloadMock = $this->createMock(LtiMessagePayloadInterface::class);
        $ltiMessagePayloadMock
            ->expects(self::once())
            ->method('getLaunchPresentation')
            ->willReturn($launchPresentationClaimMock);

        $assessmentFromMessage = $this->createMock(AcsPayload::class);
        $assessmentFromMessage
            ->expects(self::once())
            ->method('getId')
            ->willReturn(self::EXPECTED_ASSESSMENT_ID);
        $assessmentFromMessage
            ->expects(self::once())
            ->method('isAuthorized')
            ->willReturn(false);

        $this->assessmentRepositoryMock
            ->expects(self::once())
            ->method('find')
            ->with(self::EXPECTED_ASSESSMENT_ID)
            ->willReturn(null);
        $this->assessmentRepositoryMock
            ->expects(self::once())
            ->method('save')
            ->with($assessmentFromMessage);

        $this->acsPayloadFactoryMock
            ->expects(self::once())
            ->method('createFromLtiMessagePayload')
            ->with($ltiMessagePayloadMock, self::EXPECTED_TENANT_ID)
            ->willReturn($assessmentFromMessage);

        $this->testTakerAuthorizationService
            ->expects(self::once())
            ->method('authorizationRequired')
            ->willReturn(true);

        $this->registrationProviderMock
            ->expects(self::never())
            ->method('provideByTenantId');

        $startAssessmentLaunchLtiMessageMock = $this->createMock(LtiMessageInterface::class);
        $startAssessmentLaunchLtiMessageMock
            ->expects(self::never())
            ->method('toHtmlRedirectForm');

        $this->startAssessmentLaunchRequestBuilderMock
            ->expects(self::never())
            ->method('buildStartAssessmentLaunchRequestFromPayload');

        $this->assessmentAwaitingAuthorizationResponseFactoryMock
            ->expects(self::once())
            ->method('create')
            ->with($assessmentFromMessage, null)
            ->willReturn($this->createMock(RedirectResponse::class));

        $response = $this->subject->start($ltiMessagePayloadMock, self::EXPECTED_TENANT_ID);

        self::assertTrue(is_subclass_of($response, RedirectResponse::class));
    }

    public function testSuccessAuthorizationRedirectionWithLaunchPresentationWithLocale(): void
    {
        $launchPresentationClaimMock = $this->createMock(LaunchPresentationClaim::class);
        $launchPresentationClaimMock
            ->expects(self::once())
            ->method('getLocale')
            ->willReturn(self::EXPECTED_LOCALE);
        $ltiMessagePayloadMock = $this->createMock(LtiMessagePayloadInterface::class);
        $ltiMessagePayloadMock
            ->expects(self::once())
            ->method('getLaunchPresentation')
            ->willReturn($launchPresentationClaimMock);

        $assessmentFromMessage = $this->createMock(AcsPayload::class);
        $assessmentFromMessage
            ->expects(self::once())
            ->method('getId')
            ->willReturn(self::EXPECTED_ASSESSMENT_ID);
        $assessmentFromMessage
            ->expects(self::once())
            ->method('isAuthorized')
            ->willReturn(false);

        $this->assessmentRepositoryMock
            ->expects(self::once())
            ->method('find')
            ->with(self::EXPECTED_ASSESSMENT_ID)
            ->willReturn(null);
        $this->assessmentRepositoryMock
            ->expects(self::once())
            ->method('save')
            ->with($assessmentFromMessage);

        $this->acsPayloadFactoryMock
            ->expects(self::once())
            ->method('createFromLtiMessagePayload')
            ->with($ltiMessagePayloadMock, self::EXPECTED_TENANT_ID)
            ->willReturn($assessmentFromMessage);

        $this->testTakerAuthorizationService
            ->expects(self::once())
            ->method('authorizationRequired')
            ->willReturn(true);

        $this->registrationProviderMock
            ->expects(self::never())
            ->method('provideByTenantId');

        $startAssessmentLaunchLtiMessageMock = $this->createMock(LtiMessageInterface::class);
        $startAssessmentLaunchLtiMessageMock
            ->expects(self::never())
            ->method('toHtmlRedirectForm');

        $this->startAssessmentLaunchRequestBuilderMock
            ->expects(self::never())
            ->method('buildStartAssessmentLaunchRequestFromPayload');

        $this->assessmentAwaitingAuthorizationResponseFactoryMock
            ->expects(self::once())
            ->method('create')
            ->with($assessmentFromMessage, self::EXPECTED_LOCALE)
            ->willReturn($this->createMock(RedirectResponse::class));

        $response = $this->subject->start($ltiMessagePayloadMock, self::EXPECTED_TENANT_ID);

        self::assertInstanceOf(RedirectResponse::class, $response);
    }

    private function createAssessment(): AcsPayload
    {
        return new AcsPayload(
            self::EXPECTED_ASSESSMENT_ID,
            '',
            '',
            '',
            '',
            1,
            '',
            '',
        );
    }
}
