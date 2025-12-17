<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Validator\Acs;

use App\Validator\Acs\TerminateActionStatusValidator;
use OAT\Library\Lti1p3Core\Exception\LtiException;
use PHPUnit\Framework\TestCase;

class TerminateActionStatusValidatorTest extends TestCase
{
    private TerminateActionStatusValidator $subject;

    protected function setUp(): void
    {
        $this->subject = new TerminateActionStatusValidator();
    }

    /**
     * @dataProvider assertExpectedStatusProvider
     */
    public function testAssertExpectedStatus(string $status): void
    {
        $this->subject->assertExpectedStatus($status);
        $this->assertTrue(true);
    }

    public function assertExpectedStatusProvider(): iterable
    {
        return [
            ['terminated'],
            ['complete'],
        ];
    }

    /**
     * @dataProvider assertExpectedStatusWithUnexpectedStatusProvider
     */
    public function testAssertExpectedStatusWithUnexpectedStatus(string $status): void
    {
        $this->expectException(LtiException::class);
        $this->expectExceptionMessage(
            sprintf('Expected status for `terminate` action is `terminated` or `complete`, got `%s`', $status),
        );
        $this->subject->assertExpectedStatus($status);
    }

    public function assertExpectedStatusWithUnexpectedStatusProvider(): iterable
    {
        return [
            ['running'],
            ['not-started'],
            ['toto'],
        ];
    }
}
