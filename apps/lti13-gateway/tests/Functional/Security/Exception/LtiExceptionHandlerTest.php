<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Functional\Security\Exception;

use App\Security\Exception\LtiExceptionHandler;
use OAT\Library\Lti1p3Core\Message\Launch\Builder\LtiResourceLinkLaunchRequestBuilder;
use OAT\Library\Lti1p3Core\Message\LtiMessageInterface;
use OAT\Library\Lti1p3Core\Message\Payload\Claim\ContextClaim;
use OAT\Library\Lti1p3Core\Message\Payload\Claim\LaunchPresentationClaim;
use OAT\Library\Lti1p3Core\Message\Payload\Claim\NrpsClaim;
use OAT\Library\Lti1p3Core\Registration\RegistrationRepositoryInterface;
use OAT\Library\Lti1p3Core\Resource\LtiResourceLink\LtiResourceLink;
use OAT\Library\Lti1p3Core\Security\Jwt\Parser\ParserInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\Translation\TranslatorInterface;
use Exception;

class LtiExceptionHandlerTest extends WebTestCase
{
    private string $frontendUrl;
    private LtiExceptionHandler $subject;

    public function setUp(): void
    {
        static::$booted ? static::$kernel->getContainer()->get('test.client') : static::createClient();
        $parameterBag = $this->getContainer()->get(ParameterBagInterface::class);
        $frontendUrl = $parameterBag->get('proctoring.frontend.url');

        $this->frontendUrl = $frontendUrl;

        $this->subject = new LtiExceptionHandler(
            $frontendUrl,
            $this->getContainer()->get(TranslatorInterface::class),
            $this->getContainer()->get(ParserInterface::class),
        );
    }

    public function testHandleWithReturnUrl(): void
    {
        $message = $this->buildTestLaunchUrl(
            [
                new LaunchPresentationClaim(null, null, null, 'returnUrl'),
            ],
        );
        $request = new Request(
            [],
            [],
            ['id_token' => $message->getParameters()->get('lti_message_hint')],
        );
        $response = $this->subject->handle(new Exception('LTI authentication error'), $request);
        $this->assertEquals(
            "$this->frontendUrl/error?lti_errormsg=Proctoring+tool+not+available.+Sorry%2C+we+cannot+start+the+proctoring+tool.+Please+try+again+or+contact+your+administrator.&lti_errorlog=%5BUNKNOWN%5D+Log+ID%3A++%7C+Error+Message%3A+LTI+authentication+error+%7C++Context+ID%3A+contextId+%7C++User+ID%3A+undefined",
            $response->getTargetUrl(),
        );
    }

    public function testHandleWithoutReturnUrl(): void
    {
        $message = $this->buildTestLaunchUrl(
            [
                new LaunchPresentationClaim(null, null, null),
            ],
        );
        $request = new Request(
            [],
            [],
            ['id_token' => $message->getParameters()->get('lti_message_hint')],
        );
        $response = $this->subject->handle(new Exception('LTI authentication error'), $request);
        $this->assertEquals(
            "$this->frontendUrl/error?lti_errormsg=Proctoring+tool+not+available.+Sorry%2C+we+cannot+start+the+proctoring+tool.+Please+try+again+or+contact+your+administrator.&lti_errorlog=%5BUNKNOWN%5D+Log+ID%3A++%7C+Error+Message%3A+LTI+authentication+error+%7C++Context+ID%3A+contextId+%7C++User+ID%3A+undefined",
            $response->getTargetUrl(),
        );
    }

    public function testHandleWithReturnUrlAndLocale(): void
    {
        $locale = 'nb_NO';
        $message = $this->buildTestLaunchUrl(
            [
                new LaunchPresentationClaim(null, null, null, 'returnUrl', $locale),
            ],
        );
        $request = new Request(
            [],
            [],
            ['id_token' => $message->getParameters()->get('lti_message_hint')],
        );
        $response = $this->subject->handle(new Exception('No matching registration found platform side'), $request);

        $defaultLtiMessage = self::$kernel->getContainer()->get('translator')->trans('lti.error.default', [], null, $locale);

        $this->assertStringStartsWith(
            sprintf('%s/error?lti_errormsg=%s&lti_errorlog=%s', $this->frontendUrl, urlencode($defaultLtiMessage), '%5BUNKNOWN%5D+Log+ID'),
            $response->getTargetUrl(),
        );
    }

    private function buildTestLaunchUrl(array $customClaims): LtiMessageInterface
    {
        /** @var LtiResourceLinkLaunchRequestBuilder $builder */
        $builder = $this->getContainer()->get(LtiResourceLinkLaunchRequestBuilder::class);

        /** @var RegistrationRepositoryInterface $repository */
        $repository = $this->getContainer()->get(RegistrationRepositoryInterface::class);

        $registration = $repository->find('proctoring');

        $claims = array_merge(
            [
                new ContextClaim('contextId'),
                new NrpsClaim('http://url.to/membership'),
            ],
            $customClaims,
        );

        return $builder->buildLtiResourceLinkLaunchRequest(
            new LtiResourceLink('testResource'),
            $registration,
            'anonymous',
            null,
            ['Learner'],
            $claims,
        );
    }
}
