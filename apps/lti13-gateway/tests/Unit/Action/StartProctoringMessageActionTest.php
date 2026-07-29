<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Action;

use App\Action\StartProctoringMessageAction;
use App\Exception\DisabledFeatureFlagException;
use App\FeatureFlag\FeatureFlagService;
use App\Service\SessionControl\SessionControlServiceInterface;
use App\Service\SessionControl\StartProctoringService;
use OAT\Library\Lti1p3Core\Exception\LtiException;
use OAT\Library\Lti1p3Core\Message\Payload\Claim\ContextClaim;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use OAT\Library\Lti1p3Core\Role\Collection\RoleCollection;
use OAT\Library\Lti1p3Core\Role\Type\ContextRole;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class StartProctoringMessageActionTest extends TestCase
{
    private const EXPECTED_TENANT_ID = 'tenantId';

    private StartProctoringMessageAction $subject;

    private StartProctoringService|MockObject $startProctoringServiceMock;
    private FeatureFlagService|MockObject $featureFlagServiceMock;
    private LoggerInterface|MockObject $loggerMock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->startProctoringServiceMock = $this->createMock(StartProctoringService::class);
        $this->featureFlagServiceMock = $this->createMock(FeatureFlagService::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->subject = new StartProctoringMessageAction(
            $this->startProctoringServiceMock,
            $this->featureFlagServiceMock,
            $this->loggerMock,
        );
    }

    public function testSuccessExecution(): void
    {
        $ltiMessagePayloadMock = $this->createMock(LtiMessagePayloadInterface::class);
        $ltiMessagePayloadMock
            ->expects($this->once())
            ->method('getContext')
            ->willReturn(new ContextClaim('contextId'));
        $ltiMessagePayloadMock
            ->expects($this->once())
            ->method('getValidatedRoleCollection')
            ->willReturn(new RoleCollection([new ContextRole(ContextRole::NAMESPACE_CONTEXT . '#Learner')]));

        $expectedResponse = $this->createMock(Response::class);
        $this->startProctoringServiceMock
            ->expects($this->once())
            ->method('start')
            ->with($ltiMessagePayloadMock, self::EXPECTED_TENANT_ID)
            ->willReturn($expectedResponse);

        $this->featureFlagServiceMock
            ->expects(self::once())
            ->method('isEnabled')
            ->with(self::EXPECTED_TENANT_ID, SessionControlServiceInterface::ACS_FEATURE_NAME)
            ->willReturn(true);

        $request = new Request();

        $response = $this->subject->__invoke($request, $ltiMessagePayloadMock, self::EXPECTED_TENANT_ID);
        self::assertSame($expectedResponse, $response);
    }

    public function testSuccessExecutionWithSubRole(): void
    {
        $ltiMessagePayloadMock = $this->createMock(LtiMessagePayloadInterface::class);
        $ltiMessagePayloadMock
            ->expects($this->once())
            ->method('getContext')
            ->willReturn(new ContextClaim('contextId'));
        $ltiMessagePayloadMock
            ->expects($this->once())
            ->method('getValidatedRoleCollection')
            ->willReturn(
                new RoleCollection([new ContextRole(ContextRole::NAMESPACE_CONTEXT . '/Learner#ExternalLearner')]),
            );

        $expectedResponse = $this->createMock(Response::class);
        $this->startProctoringServiceMock
            ->expects($this->once())
            ->method('start')
            ->with($ltiMessagePayloadMock, self::EXPECTED_TENANT_ID)
            ->willReturn($expectedResponse);

        $this->featureFlagServiceMock
            ->expects(self::once())
            ->method('isEnabled')
            ->with(self::EXPECTED_TENANT_ID, SessionControlServiceInterface::ACS_FEATURE_NAME)
            ->willReturn(true);

        $request = new Request();

        $response = $this->subject->__invoke($request, $ltiMessagePayloadMock, self::EXPECTED_TENANT_ID);
        self::assertSame($expectedResponse, $response);
    }

    public function testSuccessExecutionWithShortRole(): void
    {
        $ltiMessagePayloadMock = $this->createMock(LtiMessagePayloadInterface::class);
        $ltiMessagePayloadMock
            ->expects($this->once())
            ->method('getContext')
            ->willReturn(new ContextClaim('contextId'));
        $ltiMessagePayloadMock
            ->expects($this->once())
            ->method('getValidatedRoleCollection')
            ->willReturn(new RoleCollection([new ContextRole('Learner')]));

        $expectedResponse = $this->createMock(Response::class);
        $this->startProctoringServiceMock
            ->expects($this->once())
            ->method('start')
            ->with($ltiMessagePayloadMock, self::EXPECTED_TENANT_ID)
            ->willReturn($expectedResponse);

        $this->featureFlagServiceMock
            ->expects(self::once())
            ->method('isEnabled')
            ->with(self::EXPECTED_TENANT_ID, SessionControlServiceInterface::ACS_FEATURE_NAME)
            ->willReturn(true);

        $request = new Request();

        $response = $this->subject->__invoke($request, $ltiMessagePayloadMock, self::EXPECTED_TENANT_ID);
        self::assertSame($expectedResponse, $response);
    }

    public function testFailedExecutionOnRoleExpectationsMismatch(): void
    {
        $ltiMessagePayloadMock = $this->createMock(LtiMessagePayloadInterface::class);
        $ltiMessagePayloadMock
            ->expects($this->once())
            ->method('getContext')
            ->willReturn(new ContextClaim('contextId'));
        $ltiMessagePayloadMock
            ->expects($this->once())
            ->method('getValidatedRoleCollection')
            ->willReturn(new RoleCollection([new ContextRole(ContextRole::NAMESPACE_CONTEXT . '#Instructor')]));

        $expectedResponse = $this->createMock(Response::class);
        $this->startProctoringServiceMock
            ->expects($this->never())
            ->method('start');

        $this->featureFlagServiceMock
            ->expects(self::once())
            ->method('isEnabled')
            ->with(self::EXPECTED_TENANT_ID, SessionControlServiceInterface::ACS_FEATURE_NAME)
            ->willReturn(true);

        $request = new Request();

        $this->expectException(LtiException::class);
        $this->subject->__invoke($request, $ltiMessagePayloadMock, self::EXPECTED_TENANT_ID);
    }

    public function testFailureActionExecutionWithDisabledFeatureFlag(): void
    {
        $ltiMessagePayloadMock = $this->createMock(LtiMessagePayloadInterface::class);
        $ltiMessagePayloadMock
            ->expects($this->never())
            ->method('getContext');

        $this->startProctoringServiceMock
            ->expects($this->never())
            ->method('start');

        $this->featureFlagServiceMock
            ->expects(self::once())
            ->method('isEnabled')
            ->with(self::EXPECTED_TENANT_ID, SessionControlServiceInterface::ACS_FEATURE_NAME)
            ->willReturn(false);

        $request = new Request();

        $this->loggerMock
            ->expects(self::once())
            ->method('error')
            ->with(sprintf('ACS feature is disabled for tenant: %s', self::EXPECTED_TENANT_ID));

        $this->expectException(DisabledFeatureFlagException::class);
        $this->subject->__invoke($request, $ltiMessagePayloadMock, self::EXPECTED_TENANT_ID);
    }

    public function testFailureActionExecutionWithNotProvidedContext(): void
    {
        $ltiMessagePayloadMock = $this->createMock(LtiMessagePayloadInterface::class);
        $ltiMessagePayloadMock
            ->expects($this->once())
            ->method('getContext')
            ->willReturn(null);

        $this->startProctoringServiceMock
            ->expects($this->never())
            ->method('start');

        $this->featureFlagServiceMock
            ->expects(self::once())
            ->method('isEnabled')
            ->with(self::EXPECTED_TENANT_ID, SessionControlServiceInterface::ACS_FEATURE_NAME)
            ->willReturn(true);

        $request = new Request();

        $this->loggerMock
            ->expects(self::once())
            ->method('error')
            ->with(sprintf('This tool requires the context claim, tenant: %s', self::EXPECTED_TENANT_ID));

        $this->expectException(LtiException::class);
        $this->subject->__invoke($request, $ltiMessagePayloadMock, self::EXPECTED_TENANT_ID);
    }

    public function testFailureActionExecutionWithEmptyContextProvided(): void
    {
        $ltiMessagePayloadMock = $this->createMock(LtiMessagePayloadInterface::class);
        $ltiMessagePayloadMock
            ->expects($this->once())
            ->method('getContext')
            ->willReturn(new ContextClaim(''));

        $this->startProctoringServiceMock
            ->expects($this->never())
            ->method('start');

        $this->featureFlagServiceMock
            ->expects(self::once())
            ->method('isEnabled')
            ->with(self::EXPECTED_TENANT_ID, SessionControlServiceInterface::ACS_FEATURE_NAME)
            ->willReturn(true);

        $request = new Request();

        $this->loggerMock
            ->expects(self::once())
            ->method('error')
            ->with(sprintf('This tool requires the context claim, tenant: %s', self::EXPECTED_TENANT_ID));

        $this->expectException(LtiException::class);
        $this->subject->__invoke($request, $ltiMessagePayloadMock, self::EXPECTED_TENANT_ID);
    }
}
