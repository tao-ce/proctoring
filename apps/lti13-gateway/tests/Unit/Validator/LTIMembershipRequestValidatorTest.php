<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Validator;

use App\Validator\LTI\LTIMembershipRequestValidator;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\PropertyAccess\Exception\RuntimeException;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class LTIMembershipRequestValidatorTest extends TestCase
{
    public function testRequestValidatorThrowsException(): void
    {
        $validatorMock = $this->createMock(ValidatorInterface::class);
        $requestStackMock = $this->createMock(RequestStack::class);
        $requestStackMock->expects($this->once())->method('getCurrentRequest')->willReturn(null);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Could not get the request.');
        new LTIMembershipRequestValidator($validatorMock, $requestStackMock);
    }

    public function testRequestValidatorMethodGetTokenData(): void
    {
        $tokenMock = $this->createMock(LtiMessagePayloadInterface::class);

        $validatorMock = $this->createMock(ValidatorInterface::class);
        $violationsMock = $this->createMock(ConstraintViolationListInterface::class);
        $violationsMock->expects($this->once())->method('count')->willReturn(0);
        $validatorMock->expects($this->once())->method('validate')->willReturn($violationsMock);
        $requestStackMock = $this->createMock(RequestStack::class);
        $request = new Request();
        $request->initialize();
        $requestStackMock->expects($this->atLeastOnce())->method('getCurrentRequest')->willReturn($request);
        $validator = $this->getMockBuilder(
            LTIMembershipRequestValidator::class,
        )->setConstructorArgs([$validatorMock, $requestStackMock])->onlyMethods(
            ['getLtiMessagePayload'],
        )->enableProxyingToOriginalMethods()->getMock();
        $validator->expects($this->atLeast(2))->method('getLtiMessagePayload')->willReturn($tokenMock);

        $validator->validate();
    }

    protected function setUp(): void
    {
        parent::setUp();
    }
}
