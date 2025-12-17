<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Validator\LTI;

use App\Validator\LTI\AcsLtiMessagePayloadValidator;
use OAT\Library\Lti1p3Core\Message\Payload\Claim\ContextClaim;
use OAT\Library\Lti1p3Core\Message\Payload\Claim\ResourceLinkClaim;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use OAT\Library\Lti1p3Core\User\UserIdentityInterface;
use PHPUnit\Framework\TestCase;
use InvalidArgumentException;

class AcsLtiMessagePayloadValidatorTest extends TestCase
{
    /** AcsLtiMessagePayloadValidator */
    private $subject;

    protected function setUp(): void
    {
        parent::setUp();
        $this->subject = new AcsLtiMessagePayloadValidator();
    }

    /**
     * @dataProvider dataProviderTestValidateMessagePayloadWhenInvalidThrowsException
     */
    public function testValidateMessagePayloadWhenMessageInvalidThrowsException(string $methodName): void
    {
        $this->expectException(InvalidArgumentException::class);
        $ltiMessagePayloadMock = $this->getLtiMessagePayloadExceptMethod($methodName);

        $this->subject->validateMessagePayload($ltiMessagePayloadMock);
    }

    public function dataProviderTestValidateMessagePayloadWhenInvalidThrowsException(): array
    {
        return [
            'Empty resource link claim' => [
                'methodName' => 'getResourceLink',
            ],
            'Empty context claim' => [
                'methodName' => 'getContext',
            ],
            'Empty user identity claim' => [
                'methodName' => 'getUserIdentity',
            ],
            'Empty proctoring attempt number claim' => [
                'methodName' => 'getProctoringAttemptNumber',
            ],
            'Empty proctoring start assessment URL claim' => [
                'methodName' => 'getProctoringStartAssessmentUrl',
            ],
            'Empty proctoring session data claim' => [
                'methodName' => 'getProctoringSessionData',
            ],
        ];
    }

    private function getLtiMessagePayloadExceptMethod(string $methodNameToSkip): LtiMessagePayloadInterface
    {
        $ltiMessagePayloadMock = $this->createMock(LtiMessagePayloadInterface::class);

        if ('getResourceLink' !== $methodNameToSkip) {
            $ltiMessagePayloadMock
                ->method('getResourceLink')
                ->willReturn($this->createMock(ResourceLinkClaim::class));
        }

        if ('getContext' !== $methodNameToSkip) {
            $ltiMessagePayloadMock
                ->method('getContext')
                ->willReturn($this->createMock(ContextClaim::class));
        }

        if ('getUserIdentity' !== $methodNameToSkip) {
            $ltiMessagePayloadMock
                ->method('getUserIdentity')
                ->willReturn($this->createMock(UserIdentityInterface::class));
        }

        if ('getProctoringAttemptNumber' !== $methodNameToSkip) {
            $ltiMessagePayloadMock
                ->method('getProctoringAttemptNumber')
                ->willReturn(2);
        }

        if ('getProctoringStartAssessmentUrl' !== $methodNameToSkip) {
            $ltiMessagePayloadMock
                ->method('getProctoringStartAssessmentUrl')
                ->willReturn('START_ASSESSMENT_URL');
        }

        if ('getProctoringSessionData' !== $methodNameToSkip) {
            $ltiMessagePayloadMock
                ->method('getProctoringSessionData')
                ->willReturn('SESSION_DATA');
        }

        return $ltiMessagePayloadMock;
    }
}
