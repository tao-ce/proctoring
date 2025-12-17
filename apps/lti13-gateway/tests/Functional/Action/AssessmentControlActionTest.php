<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Functional\Action;

use App\FeatureFlag\FeatureFlagServiceInterface;
use App\Service\SessionControl\SessionControlServiceInterface;
use OAT\Library\EnvironmentManagementClient\Repository\ConfigurationRepositoryInterface;
use OAT\Library\EnvironmentManagementClient\Trait\EnvironmentManagementTokenTestingTrait;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use OAT\Library\Lti1p3Core\Registration\RegistrationRepositoryInterface;
use OAT\Library\Lti1p3Core\Security\Jwt\TokenInterface;
use OAT\Library\Lti1p3Core\Tests\Traits\DomainTestingTrait;
use OAT\Library\Lti1p3Core\Tests\Traits\NetworkTestingTrait;
use OAT\Library\Lti1p3Core\Tests\Traits\OidcTestingTrait;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DependencyInjection\ParameterBag\ContainerBagInterface;
use Symfony\Component\HttpFoundation\JsonResponse;

class AssessmentControlActionTest extends WebTestCase
{
    use DomainTestingTrait;
    use NetworkTestingTrait;
    use OidcTestingTrait;
    use EnvironmentManagementTokenTestingTrait;

    private const ACCESS_CONTROL_ACTION = 'api/v1/actions/acs';

    private ?KernelBrowser $client;
    private RegistrationRepositoryInterface|MockObject $registrationRepositoryMock;
    private ConfigurationRepositoryInterface|MockObject $configurationRepositoryMock;
    private SessionControlServiceInterface|MockObject $acsStorageServiceMock;
    private FeatureFlagServiceInterface|MockObject $featureFlagServiceMock;
    private ContainerBagInterface|MockObject $containerBag;

    public function setUp(): void
    {
        $this->client = static::$booted ? static::$kernel->getContainer()->get('test.client') : static::createClient();

        $this->registrationRepositoryMock = $this->createMock(RegistrationRepositoryInterface::class);
        $this->getContainer()->set(RegistrationRepositoryInterface::class, $this->registrationRepositoryMock);

        $this->acsStorageServiceMock = $this->createMock(SessionControlServiceInterface::class);
        $this->getContainer()->set(SessionControlServiceInterface::class, $this->acsStorageServiceMock);

        $this->featureFlagServiceMock = $this->createMock(FeatureFlagServiceInterface::class);
        $this->getContainer()->set(FeatureFlagServiceInterface::class, $this->featureFlagServiceMock);
    }

    public function testActionCallSuccess(): void
    {
        $registration = $this->createTestRegistration('test');

        $this->registrationRepositoryMock
            ->method('find')
            ->willReturn($registration);

        $this->featureFlagServiceMock->method('isEnabled')->willReturn(true);

        $accessToken = $this->createToken(
            $registration,
            [
                LtiMessagePayloadInterface::CLAIM_LTI_CONTEXT => [
                    'id' => 'testContext',
                ],
                'tenant_id' => 'tenantId',
                'aud' => 'aud',
                'iss' => 'iss',
            ],
        );

        $authorization = sprintf('Bearer %s', $accessToken->toString());

        $this->acsStorageServiceMock->expects($this->exactly(1))->method('executeActions')
            ->willReturn(
                [
                    'testDX' => [
                        'success' => true,
                        'status' => 'terminated',
                        'extra_time' => 10,
                    ],
                    'testDX2' => [
                        'success' => true,
                        'status' => 'running',
                    ],
                ],
            );

        $this->client->request(
            'POST',
            self::ACCESS_CONTROL_ACTION,
            [
                [
                    'delivery_execution_id' => 'testDX',
                    'action' => 'terminate',
                    'sub' => 'c3po',
                    'extra_time' => 10,
                ],
                [
                    'delivery_execution_id' => 'testDX2',
                    'action' => 'flag',
                    'sub' => 'r2d2',
                ],
            ],
            [],
            [
                'HTTP_authorization' => $authorization,
            ],
        );

        /** @var JsonResponse $response */
        $response = $this->client->getResponse();
        $this->assertResponseStatusCodeSame(200);
        $responseBody = $response->getContent();
        $this->assertJson($responseBody);
        $this->assertSame(
            json_encode(
                [
                    'testDX' => [
                        'success' => true,
                        'status' => 'terminated',
                        'extra_time' => 10,
                    ],
                    'testDX2' => [
                        'success' => true,
                        'status' => 'running',
                    ],
                ],
            ),
            $responseBody,
        );
    }

    public function testActionCallSendControlFailure(): void
    {
        $registration = $this->createTestRegistration('test');

        $this->registrationRepositoryMock
            ->method('find')
            ->willReturn($registration);

        $this->featureFlagServiceMock->method('isEnabled')->willReturn(true);

        $accessToken = $this->createToken(
            $registration,
            [
                LtiMessagePayloadInterface::CLAIM_LTI_CONTEXT => [
                    'id' => 'testContext',
                ],
                'tenant_id' => 'tenantId',
                'aud' => 'aud',
                'iss' => 'iss',
            ],
        );

        $authorization = sprintf('Bearer %s', $accessToken->toString());

        $this->acsStorageServiceMock->expects($this->exactly(1))->method('executeActions')
            ->willReturn(
                [
                    'testDX' => [
                        'success' => false,
                        'message' => 'Test message',
                    ],
                    'testDX2' => [
                        'success' => true,
                        'status' => 'running',
                    ],
                ],
            );

        $this->client->request(
            'POST',
            self::ACCESS_CONTROL_ACTION,
            [
                [
                    'delivery_execution_id' => 'testDX',
                    'action' => 'terminate',
                    'sub' => 'c3po',
                    'extra_time' => 10,
                ],
                [
                    'delivery_execution_id' => 'testDX2',
                    'action' => 'flag',
                    'sub' => 'r2d2',
                ],
            ],
            [],
            [
                'HTTP_authorization' => $authorization,
            ],
        );

        /** @var JsonResponse $response */
        $response = $this->client->getResponse();
        $this->assertResponseStatusCodeSame(200);
        $responseBody = $response->getContent();
        $this->assertJson($responseBody);
        $this->assertSame(
            json_encode(
                [
                    'testDX' => [
                        'success' => false,
                        'message' => 'Test message',
                    ],
                    'testDX2' => [
                        'success' => true,
                        'status' => 'running',
                    ],
                ],
            ),
            $responseBody,
        );
    }

    public function testActionCallSendControlNotFoundIfFeaturFlagIsDisabled(): void
    {
        $registration = $this->createTestRegistration('test');

        $this->featureFlagServiceMock->method('isEnabled')->willReturn(false);

        $accessToken = $this->createToken(
            $registration,
            [
                LtiMessagePayloadInterface::CLAIM_LTI_CONTEXT => [
                    'id' => 'testContext',
                ],
                'tenant_id' => 'tenantId',
                'aud' => 'aud',
                'iss' => 'iss',
            ],
        );

        $authorization = sprintf('Bearer %s', $accessToken->toString());

        $this->client->request(
            'POST',
            self::ACCESS_CONTROL_ACTION,
            [
                [
                    'delivery_execution_id' => 'testDX',
                    'action' => 'terminate',
                    'sub' => 'c3po',
                    'extra_time' => 10,
                ],
                [
                    'delivery_execution_id' => 'testDX2',
                    'action' => 'flag',
                    'sub' => 'r2d2',
                ],
            ],
            [],
            [
                'HTTP_authorization' => $authorization,
            ],
        );

        $this->assertResponseStatusCodeSame(404);
    }

    private function createToken($registration = null, array $claims = []): TokenInterface
    {
        $registration = $registration ?? $this->createTestRegistration();

        return $this->buildJwt(
            [],
            $claims,
            $registration->getToolKeyChain()->getPrivateKey(),
        );
    }
}
