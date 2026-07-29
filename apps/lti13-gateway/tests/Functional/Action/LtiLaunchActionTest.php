<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Functional\Action;

use Carbon\Carbon;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use OAT\Library\Lti1p3Core\Security\Jwt\TokenInterface;
use OAT\Library\Lti1p3Core\Tests\Traits\DomainTestingTrait;
use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidFactory;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class LtiLaunchActionTest extends WebTestCase
{
    use DomainTestingTrait;

    private const LAUNCH_ACTION_URL = '/api/v1/lti1p3/launch';

    private ?KernelBrowser $client;

    public function setUp(): void
    {
        Carbon::setTestNow();

        $this->client = static::$booted ? static::$kernel->getContainer()->get('test.client') : static::createClient();
    }

    public function testItCanRedirectToFrontendWithToken(): void
    {
        $registration = $this->createTestRegistration('toto');
        $parameterBag = $this->getContainer()->get(ParameterBagInterface::class);

        $tokenTokenToBeRefreshed = $this->createToken(
            $registration,
            [
                'tenant_id' => 'tenantId',
                'aud' => 'aud',
                'iss' => 'iss',
                LtiMessagePayloadInterface::CLAIM_LTI_CONTEXT => [
                    'id' => 'testContext',
                ],
            ],
        );

        $authorization = sprintf('Bearer %s', $tokenTokenToBeRefreshed->toString());

        $this->client->request(
            Request::METHOD_GET,
            self::LAUNCH_ACTION_URL,
            ['custom_context' => '456'],
            [],
            [
                'HTTP_authorization' => $authorization,
            ],
        );

        /** @var RedirectResponse $response */
        $response = $this->client->getResponse();

        $this->assertEquals(Response::HTTP_FOUND, $response->getStatusCode());

        $this->assertNotEmpty($response->headers->get('x-oat-with-auth-details'));
        $frontendUrl = $this->getContainer()->get(ParameterBagInterface::class)->get('proctoring.frontend.url');
        $this->assertEquals($response->headers->get('location'), sprintf('%s?tenantId=%s&context=%s', $frontendUrl, 'tenantId', 'testContext'));
    }

    public function testInvalidContextClaim(): void
    {
        $parameterBag = $this->getContainer()->get(ParameterBagInterface::class);
        $registration = $this->createTestRegistration('toto');

        $tokenTokenToBeRefreshed = $this->createToken(
            $registration,
            [
                'tenant_id' => 'tenantId',
                'aud' => 'aud',
                'iss' => 'iss',
            ],
        );
        $authorization = sprintf('Bearer %s', $tokenTokenToBeRefreshed->toString());
        $this->client->request(
            Request::METHOD_GET,
            self::LAUNCH_ACTION_URL,
            ['custom_context' => '456'],
            [],
            [
                'HTTP_authorization' => $authorization,
            ],
        );

        /** @var RedirectResponse $response */
        $response = $this->client->getResponse();

        $this->assertEquals(Response::HTTP_FOUND, $response->getStatusCode());

        $frontendUrl = $parameterBag->get('proctoring.frontend.url');

        $this->assertStringContainsString($frontendUrl, $response->getTargetUrl());
        $this->assertStringContainsString(
            '?lti_errormsg=Cannot+load+the+Test-taker+list.',
            $response->getTargetUrl(),
        );
        $this->assertStringContainsString(
            urlencode(
                'Sorry, we cannot start the proctoring tool. Please contact your administrator.',
            ),
            $response->getTargetUrl(),
        );
    }

    public function testWithCustomClaim(): void
    {
        $registration = $this->createTestRegistration('toto');

        $tokenTokenToBeRefreshed = $this->createToken(
            $registration,
            [
                'tenant_id' => 'tenantId',
                'aud' => 'aud',
                'iss' => 'iss',
                LtiMessagePayloadInterface::CLAIM_LTI_CONTEXT => [
                    'id' => 'testContext',
                ],
                LtiMessagePayloadInterface::CLAIM_LTI_CUSTOM => [
                    'groups.allowDisplayAll' => true,
                    'groups.allContexts' => [
                        [
                            'id' => 'foo',
                            'label' => 'bar',
                        ],
                    ],
                    'filter.byUserId' => 'userId',
                ],
            ],
        );
        $authorization = sprintf('Bearer %s', $tokenTokenToBeRefreshed->toString());
        $this->client->request(
            Request::METHOD_GET,
            self::LAUNCH_ACTION_URL,
            ['custom_context' => '456'],
            [],
            [
                'HTTP_authorization' => $authorization,
            ],
        );

        /** @var RedirectResponse $response */
        $response = $this->client->getResponse();

        $this->assertEquals(Response::HTTP_FOUND, $response->getStatusCode());

        $this->assertNotEmpty($response->headers->get('x-oat-with-auth-details'));
        $frontendUrl = $this->getContainer()->get(ParameterBagInterface::class)->get('proctoring.frontend.url');
        $this->assertEquals($response->headers->get('location'), sprintf('%s?tenantId=%s&context=%s', $frontendUrl, 'tenantId', 'testContext'));
    }

    /**
     * @dataProvider invalidCustomClaimProvider
     */
    public function testInvalidCustomClaim(array $invalidCustomClaim, string $expectedErrorMessage): void
    {
        $registration = $this->createTestRegistration('toto');

        $tokenTokenToBeRefreshed = $this->createToken(
            $registration,
            [
                'tenant_id' => 'tenantId',
                'aud' => 'aud',
                'iss' => 'iss',
                LtiMessagePayloadInterface::CLAIM_LTI_CONTEXT => [
                    'id' => 'testContext',
                ],
                LtiMessagePayloadInterface::CLAIM_LTI_CUSTOM => $invalidCustomClaim,
            ],
        );
        $authorization = sprintf('Bearer %s', $tokenTokenToBeRefreshed->toString());
        $this->client->request(
            Request::METHOD_GET,
            self::LAUNCH_ACTION_URL,
            ['custom_context' => '456'],
            [],
            [
                'HTTP_authorization' => $authorization,
            ],
        );

        /** @var RedirectResponse $response */
        $response = $this->client->getResponse();

        $this->assertEquals(Response::HTTP_FOUND, $response->getStatusCode());

        $this->assertStringContainsString($expectedErrorMessage, $response->headers->get('location'));
    }

    public function invalidCustomClaimProvider(): array
    {
        return [
            [['groups.allowDisplayAll' => 'foo'], urlencode('groups.allowDisplayAll must be a boolean')],
            [['groups.allowDisplayAll' => 1], urlencode('groups.allowDisplayAll must be a boolean')],
            [['groups.allowDisplayAll' => null], urlencode('groups.allowDisplayAll must be a boolean')],
            [['groups.allowDisplayAll' => true, 'groups.allContexts' => []], urlencode('groups.allContexts must have at least one element')],
            [['groups.allowDisplayAll' => true, 'groups.allContexts' => null], urlencode('groups.allContexts must be an array of objects with id and label')],
            [['groups.allowDisplayAll' => true, 'groups.allContexts' => 1], urlencode('groups.allContexts must be an array of objects with id and label')],
            [['groups.allowDisplayAll' => true, 'groups.allContexts' => 'foo'], urlencode('groups.allContexts must be an array of objects with id and label')],
            [['groups.allowDisplayAll' => true, 'groups.allContexts' => [1]], urlencode('groups.allContexts must be an array of objects with id and label')],
            [['groups.allowDisplayAll' => true, 'groups.allContexts' => ['foo']], urlencode('groups.allContexts must be an array of objects with id and label')],
            [['groups.allowDisplayAll' => true, 'groups.allContexts' => [[]]], urlencode('groups.allContexts must be an array of objects with id and label')],
            [['groups.allowDisplayAll' => true, 'groups.allContexts' => [['id' => 'foo']]], urlencode('groups.allContexts must be an array of objects with id and label')],
            [['groups.allowDisplayAll' => true, 'groups.allContexts' => [['label' => 'foo']]], urlencode('groups.allContexts must be an array of objects with id and label')],
        ];
    }

    public function tearDown(): void
    {
        parent::tearDown();
        Uuid::setFactory(new UuidFactory());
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
