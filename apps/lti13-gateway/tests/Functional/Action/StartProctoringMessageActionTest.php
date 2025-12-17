<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Functional\Action;

use App\Entity\Acs\AcsPayload;
use App\FeatureFlag\FeatureFlagServiceInterface;
use App\Repository\Contract\AssessmentRepositoryInterface;
use App\Service\RegistrationProvider;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use OAT\Library\Lti1p3Core\Registration\RegistrationRepositoryInterface;
use OAT\Library\Lti1p3Core\Resource\LtiResourceLink\LtiResourceLink;
use OAT\Library\Lti1p3Core\Tests\Traits\DomainTestingTrait;
use OAT\Library\Lti1p3Core\Tests\Traits\NetworkTestingTrait;
use OAT\Library\Lti1p3Core\Tests\Traits\OidcTestingTrait;
use OAT\Library\Lti1p3Proctoring\Message\Launch\Builder\StartProctoringLaunchRequestBuilder;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\RedirectResponse;

class StartProctoringMessageActionTest extends WebTestCase
{
    use DomainTestingTrait;
    use NetworkTestingTrait;
    use OidcTestingTrait;

    private const START_PROCTORING_MESSAGE_ACTION = 'api/v1/actions/proctoring/start';

    private ?KernelBrowser $client;
    private RegistrationRepositoryInterface|MockObject $registrationRepositoryMock;
    private AssessmentRepositoryInterface|MockObject $assessmentRepositoryInterface;
    private FeatureFlagServiceInterface|MockObject $featureFlagServiceMock;
    private string $authorizationAwaitingPage;

    public function setUp(): void
    {
        $this->client = static::$booted ? static::$kernel->getContainer()->get('test.client') : static::createClient();

        $this->registrationRepositoryMock = $this->createMock(RegistrationRepositoryInterface::class);
        $this->getContainer()->set(RegistrationRepositoryInterface::class, $this->registrationRepositoryMock);

        $this->assessmentRepositoryInterface = $this->createMock(AssessmentRepositoryInterface::class);
        $this->getContainer()->set(AssessmentRepositoryInterface::class, $this->assessmentRepositoryInterface);

        $this->featureFlagServiceMock = $this->createMock(FeatureFlagServiceInterface::class);
        $this->getContainer()->set(FeatureFlagServiceInterface::class, $this->featureFlagServiceMock);
        $this->authorizationAwaitingPage = self::getContainer()->getParameter('proctoring.authorizationAwaiting.url');

        $registrationProvider = $this->createMock(RegistrationProvider::class);
        $registrationProvider->method('provideByTenantId')->willReturn($this->createTestRegistration());
        $this->getContainer()->set(RegistrationProvider::class, $registrationProvider);
    }

    public function testNoProctoringSettingsClaim(): void
    {
        $startAssessmentUrl = 'http://platform.com/start-assessment-url?fixture-id';
        $registration = $this->createTestRegistration();

        $this->featureFlagServiceMock->method('isEnabled')->willReturn(true);

        $resourceLink = new LtiResourceLink('resourceLinkIdentifier');
        $platformRequestMessage = (new StartProctoringLaunchRequestBuilder())->buildStartProctoringLaunchRequest(
            $resourceLink,
            $registration,
            $startAssessmentUrl,
            'loginHint',
            1,
            null,
            ['http://purl.imsglobal.org/vocab/lis/v2/membership#Learner'],
            [
                LtiMessagePayloadInterface::CLAIM_LTI_ACS => [
                    'actions' => [
                        'terminate',
                        'flag',
                        'update',
                    ],
                    'assessment_control_url' => 'https://assessment.org/acs/testDX',
                ],
                LtiMessagePayloadInterface::CLAIM_LTI_CONTEXT => [
                    'id' => 'testContext',
                ],
                'tenant_id' => 'tenantId',
            ],
        );

        $oidcAuthPlatformMessage = $this->performOidcFlow(
            $platformRequestMessage,
        );

        $this->client->request(
            'POST',
            self::START_PROCTORING_MESSAGE_ACTION,
            $oidcAuthPlatformMessage->getParameters()->all(),
            [],
            [
                'HTTP_AUTHORIZATION' => sprintf('Bearer %s', $oidcAuthPlatformMessage->getParameters()->get('id_token')),
            ],
        );

        /** @var RedirectResponse $response */
        $response = $this->client->getResponse();

        $this->assertResponseStatusCodeSame(200);
        $this->assertNotEmpty(
            $response->getContent(),
        );
    }

    public function testNoProctoringContextClaim(): void
    {
        $startAssessmentUrl = 'http://platform.com/start-assessment-url?fixture-id';
        $registration = $this->createTestRegistration();

        $this->featureFlagServiceMock->method('isEnabled')->willReturn(true);

        $resourceLink = new LtiResourceLink('resourceLinkIdentifier');
        $platformRequestMessage = (new StartProctoringLaunchRequestBuilder())->buildStartProctoringLaunchRequest(
            $resourceLink,
            $registration,
            $startAssessmentUrl,
            'loginHint',
            1,
            null,
            ['http://purl.imsglobal.org/vocab/lis/v2/membership#Learner'],
            [
                LtiMessagePayloadInterface::CLAIM_LTI_ACS => [
                    'actions' => [
                        'terminate',
                        'flag',
                        'update',
                    ],
                    'assessment_control_url' => 'https://assessment.org/acs/testDX',
                ],
                LtiMessagePayloadInterface::CLAIM_LTI_PROCTORING_SETTINGS => [
                    'data' => '{"requireAuthorization": false}',
                ],
                'tenant_id' => 'tenantId',
            ],
        );

        $oidcAuthPlatformMessage = $this->performOidcFlow(
            $platformRequestMessage,
        );

        $this->client->request(
            'POST',
            self::START_PROCTORING_MESSAGE_ACTION,
            $oidcAuthPlatformMessage->getParameters()->all(),
            [],
            [
                'HTTP_AUTHORIZATION' => sprintf('Bearer %s', $oidcAuthPlatformMessage->getParameters()->get('id_token')),
            ],
        );

        /** @var RedirectResponse $response */
        $response = $this->client->getResponse();

        $this->assertResponseStatusCodeSame(302);
        $this->assertStringContainsString(
            '?lti_errormsg=Proctoring+tool+not+available.',
            $response->getTargetUrl(),
        );
        $this->assertStringContainsString(
            urlencode('This tool requires the context claim.'),
            $response->getTargetUrl(),
        );
    }

    public function testForceAuthorizationEnabled(): void
    {
        $startAssessmentUrl = 'http://platform.com/start-assessment-url';
        $registration = $this->createTestRegistration();

        $this->featureFlagServiceMock->method('isEnabled')->willReturn(true);

        $id = 'nah#d8341be00a89#0a92fab';

        $this->assessmentRepositoryInterface->method('save')
            ->with($this->callback(function (AcsPayload $acsPayload) use ($id) {
                return $id == $acsPayload->getId();
            }));

        $resourceLink = new LtiResourceLink('resourceLinkIdentifier');
        $platformRequestMessage = (new StartProctoringLaunchRequestBuilder())->buildStartProctoringLaunchRequest(
            $resourceLink,
            $registration,
            $startAssessmentUrl,
            'loginHint',
            1,
            null,
            ['http://purl.imsglobal.org/vocab/lis/v2/membership#Learner'],
            [
                LtiMessagePayloadInterface::CLAIM_LTI_ACS => [
                    'actions' => [
                        'terminate',
                        'flag',
                        'update',
                    ],
                    'assessment_control_url' => sprintf('https://assessment.org/acs/%s', urlencode($id)),
                ],
                LtiMessagePayloadInterface::CLAIM_LTI_PROCTORING_SETTINGS => [
                    'data' => '{"requireAuthorization": true, "forceAuthorization": true}',
                ],
                LtiMessagePayloadInterface::CLAIM_LTI_CONTEXT => [
                    'id' => 'testContext',
                ],
                'tenant_id' => 'tenantId',
            ],
        );

        $oidcAuthPlatformMessage = $this->performOidcFlow($platformRequestMessage);

        $this->client->request(
            'POST',
            self::START_PROCTORING_MESSAGE_ACTION,
            $oidcAuthPlatformMessage->getParameters()->all(),
            [],
            [
                'HTTP_AUTHORIZATION' => sprintf('Bearer %s', $oidcAuthPlatformMessage->getParameters()->get('id_token')),
            ],
        );

        /** @var RedirectResponse $response */
        $response = $this->client->getResponse();

        $this->assertResponseStatusCodeSame(302);
    }

    public function testForceAuthorizationEnabledButAuthorizationNo(): void
    {
        $startAssessmentUrl = 'http://platform.com/start-assessment-url';
        $registration = $this->createTestRegistration();

        $this->featureFlagServiceMock->method('isEnabled')->willReturn(true);

        $id = 'nah#d8341be00a89#0a92fab';

        $this->assessmentRepositoryInterface->method('save')
            ->with($this->callback(function (AcsPayload $acsPayload) use ($id) {
                return $id == $acsPayload->getId();
            }));

        $resourceLink = new LtiResourceLink('resourceLinkIdentifier');
        $platformRequestMessage = (new StartProctoringLaunchRequestBuilder())->buildStartProctoringLaunchRequest(
            $resourceLink,
            $registration,
            $startAssessmentUrl,
            'loginHint',
            1,
            null,
            ['http://purl.imsglobal.org/vocab/lis/v2/membership#Learner'],
            [
                LtiMessagePayloadInterface::CLAIM_LTI_ACS => [
                    'actions' => [
                        'terminate',
                        'flag',
                        'update',
                    ],
                    'assessment_control_url' => sprintf('https://assessment.org/acs/%s', urlencode($id)),
                ],
                LtiMessagePayloadInterface::CLAIM_LTI_PROCTORING_SETTINGS => [
                    'data' => '{"requireAuthorization": false, "forceAuthorization": true}',
                ],
                LtiMessagePayloadInterface::CLAIM_LTI_CONTEXT => [
                    'id' => 'testContext',
                ],
                'tenant_id' => 'tenantId',
            ],
        );

        $oidcAuthPlatformMessage = $this->performOidcFlow($platformRequestMessage);

        $this->client->request(
            'POST',
            self::START_PROCTORING_MESSAGE_ACTION,
            $oidcAuthPlatformMessage->getParameters()->all(),
            [],
            [
                'HTTP_AUTHORIZATION' => sprintf('Bearer %s', $oidcAuthPlatformMessage->getParameters()->get('id_token')),
            ],
        );

        /** @var RedirectResponse $response */
        $response = $this->client->getResponse();

        $this->assertResponseStatusCodeSame($response->getStatusCode());
    }

    public function testSuccessfulCall(): void
    {
        $startAssessmentUrl = 'http://platform.com/start-assessment-url';
        $registration = $this->createTestRegistration();

        $this->featureFlagServiceMock->method('isEnabled')->willReturn(true);

        $id = 'nah#d8341be00a89#0a92fab';

        $this->assessmentRepositoryInterface->method('save')
            ->with($this->callback(function (AcsPayload $acsPayload) use ($id) {
                return $id == $acsPayload->getId();
            }));

        $resourceLink = new LtiResourceLink('resourceLinkIdentifier');
        $platformRequestMessage = (new StartProctoringLaunchRequestBuilder())->buildStartProctoringLaunchRequest(
            $resourceLink,
            $registration,
            $startAssessmentUrl,
            'loginHint',
            1,
            null,
            ['http://purl.imsglobal.org/vocab/lis/v2/membership#Learner'],
            [
                LtiMessagePayloadInterface::CLAIM_LTI_ACS => [
                    'actions' => [
                        'terminate',
                        'flag',
                        'update',
                    ],
                    'assessment_control_url' => sprintf('https://assessment.org/acs/%s', urlencode($id)),
                ],
                LtiMessagePayloadInterface::CLAIM_LTI_PROCTORING_SETTINGS => [
                    'data' => '{"requireAuthorization": false}',
                ],
                LtiMessagePayloadInterface::CLAIM_LTI_CONTEXT => [
                    'id' => 'testContext',
                ],
                'tenant_id' => 'tenantId',
            ],
        );

        $oidcAuthPlatformMessage = $this->performOidcFlow($platformRequestMessage);

        $this->client->request(
            'POST',
            self::START_PROCTORING_MESSAGE_ACTION,
            $oidcAuthPlatformMessage->getParameters()->all(),
            [],
            [
                'HTTP_AUTHORIZATION' => sprintf('Bearer %s', $oidcAuthPlatformMessage->getParameters()->get('id_token')),
            ],
        );

        /** @var RedirectResponse $response */
        $response = $this->client->getResponse();

        $this->assertResponseStatusCodeSame(200);
        $this->assertStringStartsWith(
            '<form id="',
            $response->getContent(),
        );
        $this->assertStringContainsString(
            $startAssessmentUrl,
            $response->getContent(),
        );
        $this->assertStringContainsString(
            'method="POST"',
            $response->getContent(),
        );
        $this->assertStringContainsString(
            '<input type="hidden" name="JWT" value="',
            $response->getContent(),
        );
    }

    public function testNotFoundCallIfFeatureFlagIsDisabled(): void
    {
        $startAssessmentUrl = 'http://platform.com/start-assessment-url';
        $registration = $this->createTestRegistration();

        $this->featureFlagServiceMock->method('isEnabled')->willReturn(false);

        $resourceLink = new LtiResourceLink('resourceLinkIdentifier');
        $platformRequestMessage = (new StartProctoringLaunchRequestBuilder())->buildStartProctoringLaunchRequest(
            $resourceLink,
            $registration,
            $startAssessmentUrl,
            'loginHint',
            1,
            null,
            ['http://purl.imsglobal.org/vocab/lis/v2/membership#Learner'],
            [
                LtiMessagePayloadInterface::CLAIM_LTI_ACS => [
                    'actions' => [
                        'terminate',
                        'flag',
                        'update',
                    ],
                    'assessment_control_url' => 'https://assessment.org/acs/testDX?q=1',
                ],
                LtiMessagePayloadInterface::CLAIM_LTI_PROCTORING_SETTINGS => [
                    'data' => '{"requireAuthorization": false}',
                ],
                LtiMessagePayloadInterface::CLAIM_LTI_CONTEXT => [
                    'id' => 'testContext',
                ],
                'tenant_id' => 'tenantId',
            ],
        );

        $oidcAuthPlatformMessage = $this->performOidcFlow($platformRequestMessage);

        $this->client->request(
            'POST',
            self::START_PROCTORING_MESSAGE_ACTION,
            $oidcAuthPlatformMessage->getParameters()->all(),
            [],
            [
                'HTTP_AUTHORIZATION' => sprintf('Bearer %s', $oidcAuthPlatformMessage->getParameters()->get('id_token')),
            ],
        );

        $this->assertResponseStatusCodeSame(404);
    }
}
