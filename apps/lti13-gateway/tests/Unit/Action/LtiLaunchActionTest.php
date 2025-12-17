<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Action;

use App\Action\LtiLaunchAction;
use OAT\Bundle\EnvironmentManagementClientBundle\Http\ResponseHelper;
use OAT\Library\EnvironmentManagementClient\Http\AuthorizationDetailsMarkerInterface;
use OAT\Library\EnvironmentManagementClient\Repository\ConfigurationRepositoryInterface;
use OAT\Library\Lti1p3Core\Message\Payload\Claim\ContextClaim;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use OAT\Library\Lti1p3Core\Message\Payload\MessagePayloadInterface;
use OAT\Library\Lti1p3Core\Registration\RegistrationRepositoryInterface;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Symfony\Bridge\PsrHttpMessage\HttpFoundationFactoryInterface;
use Symfony\Bridge\PsrHttpMessage\HttpMessageFactoryInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class LtiLaunchActionTest extends TestCase
{
    private HttpMessageFactoryInterface $messageFactoryMock;
    private HttpFoundationFactoryInterface $foundationFactoryMock;
    private AuthorizationDetailsMarkerInterface $authMarkerFactoryMock;

    protected function setUp(): void
    {
        $this->messageFactoryMock = $this->createMock(HttpMessageFactoryInterface::class);
        $this->foundationFactoryMock = $this->createMock(HttpFoundationFactoryInterface::class);
        $this->authMarkerFactoryMock = $this->createMock(AuthorizationDetailsMarkerInterface::class);

        $response = new Response();
        $response->headers->set('X-OAT-WITH-AUTH-DETAILS', json_encode([
            'clientId' => ['clientId'],
            'refreshTokenId' => 'refreshTokenId',
            'userIdentifier' => null,
            'userRole' => null,
            'mode' => AuthorizationDetailsMarkerInterface::MODE_COOKIE,
        ]));
        $psrResponse = $this->createMock(ResponseInterface::class);

        $this->messageFactoryMock->expects($this->once())
            ->method('createResponse')
            ->willReturn($psrResponse);

        $this->authMarkerFactoryMock->expects($this->once())
            ->method('withAuthDetails')
            ->willReturn($psrResponse);

        $this->foundationFactoryMock->expects($this->once())
            ->method('createResponse')
            ->willReturn($response);
    }

    public function testInvoke()
    {
        $ltiMessagePayloadMock = $this->createMock(LtiMessagePayloadInterface::class);
        $ltiMessagePayloadMock
            ->expects($this->exactly(2))
            ->method('getContext')
            ->willReturn(new ContextClaim('contextId'));

        $ltiMessagePayloadMock
            ->method('getMandatoryClaim')
            ->withConsecutive([MessagePayloadInterface::CLAIM_AUD], [MessagePayloadInterface::CLAIM_ISS])
            ->willReturnOnConsecutiveCalls('aud', 'iss');

        $parameterBagMock = $this->createMock(ParameterBagInterface::class);
        $registrationRepositoryMock = $this->createMock(RegistrationRepositoryInterface::class);
        $configurationRepositoryMock = $this->createMock(ConfigurationRepositoryInterface::class);

        $responseHelper = new ResponseHelper(
            $this->messageFactoryMock,
            $this->foundationFactoryMock,
            $this->authMarkerFactoryMock,
        );

        $request = new Request();
        $subject = new LtiLaunchAction(
            $parameterBagMock,
            $registrationRepositoryMock,
            $configurationRepositoryMock,
            $responseHelper,
        );
        $subject->__invoke($request, $ltiMessagePayloadMock, 'tenantId');
    }
}
