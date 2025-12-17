<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Functional\Action;

use OAT\Library\EnvironmentManagementLtiClient\Client\LtiNrpsClientInterface;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use OAT\Library\Lti1p3Core\Registration\RegistrationRepositoryInterface;
use OAT\Library\Lti1p3Core\Security\Jwt\TokenInterface;
use OAT\Library\Lti1p3Core\Tests\Traits\DomainTestingTrait;
use OAT\Library\Lti1p3Nrps\Model\Membership\MembershipInterface;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;

class LTIMembershipActionTest extends WebTestCase
{
    use DomainTestingTrait;

    private const MEMBERSHIP_ACTION_URL = 'api/v1/lti1p3/memberships';

    private ?KernelBrowser $client;

    /**
     * @var RegistrationRepositoryInterface|MockObject
     */
    private $registrationRepositoryMock;

    public function setUp(): void
    {
        $this->client = static::$booted ? static::$kernel->getContainer()->get('test.client') : static::createClient();

        $this->registrationRepositoryMock = $this->createMock(RegistrationRepositoryInterface::class);

        $this->getContainer()->set(
            RegistrationRepositoryInterface::class,
            $this->registrationRepositoryMock,
        );
    }

    public function testSuccessfulNRPSCall(): void
    {
        $registration = $this->createTestRegistration('toto');
        $testUrl = 'http://test-url';

        $this->registrationRepositoryMock
            ->expects($this->exactly(1))
            ->method('find')
            ->willReturn($registration);

        $membershipMock = $this->createMock(MembershipInterface::class);
        $ltiNrpsClientMock = $this->createMock(LtiNrpsClientInterface::class);
        $ltiNrpsClientMock
            ->method('getContextMembership')
            ->with($registration->getIdentifier(), $testUrl, null, null)
            ->willReturn($membershipMock);

        $this->getContainer()->set(
            LtiNrpsClientInterface::class,
            $ltiNrpsClientMock,
        );

        $tokenTokenToBeRefreshed = $this->createToken(
            $registration,
            [
                'tenant_id' => 'tenantId',
                'aud' => 'aud',
                'iss' => 'iss',
                LtiMessagePayloadInterface::CLAIM_LTI_NRPS => [
                    'context_memberships_url' => 'http://test-url',
                ],
            ],
        );

        $authorization = sprintf('Bearer %s', $tokenTokenToBeRefreshed->toString());

        $this->client->request(
            Request::METHOD_GET,
            self::MEMBERSHIP_ACTION_URL,
            [],
            [],
            [
                'HTTP_authorization' => $authorization,
            ],
        );

        /** @var RedirectResponse $response */
        $response = $this->client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
    }

    public function testInvalidNRPSCall(): void
    {
        $registration = $this->createTestRegistration('toto');

        $this->registrationRepositoryMock
            ->expects($this->exactly(1))
            ->method('find')
            ->willReturn($registration);

        $tokenTokenToBeRefreshed = $this->createToken(
            $registration,
            [
                'tenant_id' => 'tenantId',
                'aud' => 'aud',
                'iss' => 'iss',
                LtiMessagePayloadInterface::CLAIM_LTI_NRPS => [
                    'context_memberships_url' => 'http://test-url',
                ],
            ],
        );

        $authorization = sprintf('Bearer %s', $tokenTokenToBeRefreshed->toString());

        $this->client->request(
            Request::METHOD_GET,
            self::MEMBERSHIP_ACTION_URL,
            [],
            [],
            [
                'HTTP_authorization' => $authorization,
            ],
        );

        /** @var RedirectResponse $response */
        $response = $this->client->getResponse();

        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringContainsString(
            'lti_errormsg=' . urlencode('Cannot load the attendance list'),
            $response->getTargetUrl(),
        );
    }

    public function testGroupContextInvalidRequestParametersNotListedGroupId(): void
    {
        $registration = $this->createTestRegistration('toto');

        $tokenTokenToBeRefreshed = $this->createToken(
            $registration,
            [
                'tenant_id' => 'tenantId',
                'aud' => 'aud',
                'iss' => 'iss',
                LtiMessagePayloadInterface::CLAIM_LTI_NRPS => [
                    'context_memberships_url' => 'http://foo.bar',
                ],
                LtiMessagePayloadInterface::CLAIM_LTI_CUSTOM => [
                    'groups.allContexts' => [
                        [
                            'id' => '456',
                            'label' => 'Classroom B',
                        ],
                        [
                            'id' => '789',
                            'label' => 'Classroom C',
                        ],
                    ],
                    'groups.nrpsUrlPattern' => 'http://test-url',
                ],
            ],
        );

        $authorization = sprintf('Bearer %s', $tokenTokenToBeRefreshed->toString());

        $this->client->request(
            Request::METHOD_GET,
            self::MEMBERSHIP_ACTION_URL,
            ['custom_context' => '123'],
            [],
            [
                'HTTP_authorization' => $authorization,
            ],
        );

        /** @var RedirectResponse $response */
        $response = $this->client->getResponse();

        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringContainsString(
            urlencode('[custom_context]: Selected custom_context is not allowed.'),
            $response->getTargetUrl(),
        );
    }

    public function testGroupContextInvalidRequestParametersNoUrl(): void
    {
        $registration = $this->createTestRegistration('toto');

        $tokenTokenToBeRefreshed = $this->createToken(
            $registration,
            [
                'tenant_id' => 'tenantId',
                'aud' => 'aud',
                'iss' => 'iss',
                LtiMessagePayloadInterface::CLAIM_LTI_NRPS => [
                    'context_memberships_url' => 'http://foo.bar',
                ],
                LtiMessagePayloadInterface::CLAIM_LTI_CUSTOM => [
                    'groups.allContexts' => [
                        [
                            'id' => '456',
                            'label' => 'Classroom B',
                        ],
                        [
                            'id' => '789',
                            'label' => 'Classroom C',
                        ],
                    ],
                    'groups.nrpsUrlPattern' => '',
                ],
            ],
        );

        $authorization = sprintf('Bearer %s', $tokenTokenToBeRefreshed->toString());

        $this->client->request(
            Request::METHOD_GET,
            self::MEMBERSHIP_ACTION_URL,
            ['custom_context' => '456'],
            [],
            [
                'HTTP_authorization' => $authorization,
            ],
        );

        /** @var RedirectResponse $response */
        $response = $this->client->getResponse();

        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringContainsString(
            urlencode('[membership_url]: NRPS url is missing or empty.'),
            $response->getTargetUrl(),
        );
    }

    public function testGroupContextSuccessfulNRPSCall(): void
    {
        $registration = $this->createTestRegistration('toto');
        $testUrl = 'http://test-url/456';

        $this->registrationRepositoryMock
            ->expects($this->exactly(1))
            ->method('find')
            ->willReturn($registration);

        $membershipMock = $this->createMock(MembershipInterface::class);
        $ltiNrpsClientMock = $this->createMock(LtiNrpsClientInterface::class);
        $ltiNrpsClientMock
            ->method('getContextMembership')
            ->with($registration->getIdentifier(), $testUrl, null, null)
            ->willReturn($membershipMock);

        $this->getContainer()->set(
            LtiNrpsClientInterface::class,
            $ltiNrpsClientMock,
        );

        $tokenTokenToBeRefreshed = $this->createToken(
            $registration,
            [
                'tenant_id' => 'tenantId',
                'aud' => 'aud',
                'iss' => 'iss',
                LtiMessagePayloadInterface::CLAIM_LTI_NRPS => [
                    'context_memberships_url' => 'http://foo.bar',
                ],
                LtiMessagePayloadInterface::CLAIM_LTI_CUSTOM => [
                    'groups.allContexts' => [
                        [
                            'id' => '456',
                            'label' => 'Classroom B',
                        ],
                        [
                            'id' => '789',
                            'label' => 'Classroom C',
                        ],
                    ],
                    'groups.nrpsUrlPattern' => 'http://test-url/{context-id}',
                ],
            ],
        );

        $authorization = sprintf('Bearer %s', $tokenTokenToBeRefreshed->toString());

        $this->client->request(
            Request::METHOD_GET,
            self::MEMBERSHIP_ACTION_URL,
            ['custom_context' => '456'],
            [],
            [
                'HTTP_authorization' => $authorization,
            ],
        );

        /** @var RedirectResponse $response */
        $response = $this->client->getResponse();

        $this->assertSame(200, $response->getStatusCode());
    }

    public function testGroupContextInvalidNRPSCall(): void
    {
        $registration = $this->createTestRegistration('toto');

        $this->registrationRepositoryMock
            ->expects($this->exactly(1))
            ->method('find')
            ->willReturn($registration);

        $tokenTokenToBeRefreshed = $this->createToken(
            $registration,
            [
                'tenant_id' => 'tenantId',
                'aud' => 'aud',
                'iss' => 'iss',
                LtiMessagePayloadInterface::CLAIM_LTI_NRPS => [
                    'context_memberships_url' => 'http://foo.bar',
                ],
                LtiMessagePayloadInterface::CLAIM_LTI_CUSTOM => [
                    'groups.allContexts' => [
                        [
                            'id' => '456',
                            'label' => 'Classroom B',
                        ],
                        [
                            'id' => '789',
                            'label' => 'Classroom C',
                        ],
                    ],
                    'groups.nrpsUrlPattern' => 'http://test-url/{context-id}',
                ],
            ],
        );

        $authorization = sprintf('Bearer %s', $tokenTokenToBeRefreshed->toString());

        $this->client->request(
            Request::METHOD_GET,
            self::MEMBERSHIP_ACTION_URL,
            ['custom_context' => '456'],
            [],
            [
                'HTTP_authorization' => $authorization,
            ],
        );

        /** @var RedirectResponse $response */
        $response = $this->client->getResponse();

        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringContainsString(
            'lti_errormsg=' . urlencode('Cannot load the attendance list'),
            $response->getTargetUrl(),
        );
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
