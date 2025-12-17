<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Validator\Acs;

use App\Validator\Acs\ResumeActionStatusValidator;
use OAT\Library\Lti1p3Core\Exception\LtiException;
use PHPUnit\Framework\TestCase;

class ReopenActionStatusValidatorTest extends TestCase
{
    private ResumeActionStatusValidator $subject;

    protected function setUp(): void
    {
        $this->subject = new ResumeActionStatusValidator();
    }

    public function testAssertExpectedStatus(): void
    {
        $this->subject->assertExpectedStatus('running');
        $this->assertTrue(true);
    }

    /**
     * @dataProvider assertExpectedStatusWithUnexpectedStatusProvider
     */
    public function testAssertExpectedStatusWithUnexpectedStatus(string $status): void
    {
        $this->expectException(LtiException::class);
        $this->expectExceptionMessage(
            sprintf('Expected status for `resume` action is `running`, got `%s`', $status),
        );
        $this->subject->assertExpectedStatus($status);
    }

    public function assertExpectedStatusWithUnexpectedStatusProvider(): iterable
    {
        return [
            ['none'],
            ['terminated'],
            ['complete'],
            ['paused'],
            ['not-started'],
            ['toto'],
        ];
    }
}
