<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Factory\Acs;

use App\Factory\Acs\AcsPayloadFactory;
use App\Validator\LTI\AcsLtiMessagePayloadValidatorInterface;
use OAT\Library\Lti1p3Core\Message\Payload\Claim\AcsClaim;
use OAT\Library\Lti1p3Core\Message\Payload\Claim\ContextClaim;
use OAT\Library\Lti1p3Core\Message\Payload\Claim\ResourceLinkClaim;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayload;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use OAT\Library\Lti1p3Core\Tests\Traits\SecurityTestingTrait;
use OAT\Library\Lti1p3Core\User\UserIdentityInterface;
use PHPUnit\Framework\TestCase;
use InvalidArgumentException;

class AcsPayloadFactoryTest extends TestCase
{
    use SecurityTestingTrait;

    private const EXPECTED_TENANT_ID = 'tenantId';

    private AcsLtiMessagePayloadValidatorInterface $validator;

    private AcsPayloadFactory $subject;

    protected function setUp(): void
    {
        $this->validator = $this->createMock(AcsLtiMessagePayloadValidatorInterface::class);

        $this->subject = new AcsPayloadFactory($this->validator);
    }

    public function testInvalidLtiMessagePayload(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->validator->method('validateMessagePayload')->willThrowException(new InvalidArgumentException());
        $this->subject->createFromLtiMessagePayload(
            new LtiMessagePayload($this->buildJwt()),
            self::EXPECTED_TENANT_ID,
        );
    }

    public function testAcsPayloadCanBeBuild(): void
    {
        $this->validator->expects($this->once())->method('validateMessagePayload');

        $acsPayload = $this->subject->createFromLtiMessagePayload(
            $this->getLtiMessagePayload(),
            self::EXPECTED_TENANT_ID,
        );

        $this->assertEquals('control-it', $acsPayload->getId());
        $this->assertEquals('resourceLinkIdentifier', $acsPayload->getResourceLink());
        $this->assertEquals('contextIdentifier', $acsPayload->getContextId());
        $this->assertEquals('userIdentifier', $acsPayload->getUserId());
        $this->assertEquals('1', $acsPayload->getAttemptNumber());
        $this->assertEquals('https://fixture.it/start-it', $acsPayload->getStartAssessmentUrl());
        $this->assertEquals('proctoringSessionData', $acsPayload->getSessionData());
        $this->assertEquals(['flag'], $acsPayload->getActions());
        $this->assertEquals('https://fixture.it/control-it', $acsPayload->getAssessmentControlUrl());
    }

    /**
     * @dataProvider dataProviderTestAcsPayloadCanParseIdentifier
     */
    public function testAcsPayloadCanParseIdentifier(string $fixtureId, string $acsControlUrl): void
    {
        $this->validator->expects($this->once())->method('validateMessagePayload');

        $actions = ['flag', 'non-lti-action', 'resume'];
        $expectedActions = ['flag', 'non-lti-action', 'resume'];

        $acsPayload = $this->subject->createFromLtiMessagePayload(
            $this->getLtiMessagePayload($actions, $acsControlUrl),
            self::EXPECTED_TENANT_ID,
        );

        $this->assertEquals($fixtureId, $acsPayload->getId());
        $this->assertEquals($acsControlUrl, $acsPayload->getAssessmentControlUrl());
        $this->assertEquals($expectedActions, $acsPayload->getActions());
    }

    public function dataProviderTestAcsPayloadCanParseIdentifier(): array
    {
        $data = [];
        $ids = [
            'nah#d8341be00a89#0a92fab3230134cca6eadd9898325b9b2ae67998#1' => 'https://fixture.it/control-it/%s',
            'test-it' => 'https://fixture.it/control-it/%s?id=thisisnotanid',
            '" 	% 	- 	. 	< 	> 	\ 	^ 	_ 	` 	{ 	| 	} 	~ 	£ 	円' => 'fixture.it/control-it/%s?doesitwork',
        ];
        foreach ($ids as $id => $pattern) {
            $data[] = [$id, sprintf($pattern, urlencode($id))];
        }

        return $data;
    }

    private function getLtiMessagePayload(
        array $acsActions = ['flag'],
        string $acsControlUrl = 'https://fixture.it/control-it',
    ): LtiMessagePayloadInterface {
        $resourceLinkId = 'resourceLinkIdentifier';
        $ltiContextId = 'contextIdentifier';
        $userIdentifier = 'userIdentifier';
        $attemptNumber = 1;
        $startAssessmentUrl = 'https://fixture.it/start-it';
        $sessionData = 'proctoringSessionData';

        $ltiMessagePayloadMock = $this->createMock(LtiMessagePayloadInterface::class);

        $acsMock = $this->createMock(AcsClaim::class);
        $acsMock->method('getAssessmentControlUrl')->willReturn($acsControlUrl);
        $acsMock->method('getActions')->willReturn($acsActions);
        $ltiMessagePayloadMock->method('getAcs')->willReturn($acsMock);

        $resourceLinkMock = $this->createMock(ResourceLinkClaim::class);
        $resourceLinkMock->method('getIdentifier')->willReturn($resourceLinkId);
        $ltiMessagePayloadMock->method('getResourceLink')->willReturn($resourceLinkMock);

        $contextMock = $this->createMock(ContextClaim::class);
        $contextMock->method('getIdentifier')->willReturn($ltiContextId);
        $ltiMessagePayloadMock->method('getContext')->willReturn($contextMock);

        $ltiUserMock = $this->createMock(UserIdentityInterface::class);
        $ltiUserMock->method('getIdentifier')->willReturn($userIdentifier);
        $ltiMessagePayloadMock->method('getUserIdentity')->willReturn($ltiUserMock);

        $ltiMessagePayloadMock->method('getProctoringAttemptNumber')->willReturn($attemptNumber);
        $ltiMessagePayloadMock->method('getProctoringStartAssessmentUrl')->willReturn($startAssessmentUrl);
        $ltiMessagePayloadMock->method('getProctoringSessionData')->willReturn($sessionData);

        return $ltiMessagePayloadMock;
    }
}
