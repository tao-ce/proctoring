<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Factory\Acs;

use App\Factory\Acs\AcsActionStatusValidatorFactory;
use App\Validator\Acs\NoCheckActionStatusValidator;
use App\Validator\Acs\ResumeActionStatusValidator;
use App\Validator\Acs\TerminateActionStatusValidator;
use PHPUnit\Framework\TestCase;

class AcsActionStatusValidatorFactoryTest extends TestCase
{
    private AcsActionStatusValidatorFactory $subject;

    protected function setUp(): void
    {
        $this->subject = new AcsActionStatusValidatorFactory();
    }

    /**
     * @dataProvider createActionStatusValidatorProvider
     */
    public function testCreateActionStatusValidator(string $action, string $expectedValidatorClass): void
    {
        $this->assertInstanceOf(
            $expectedValidatorClass,
            $this->subject->createActionStatusValidator($action),
        );
    }

    public function createActionStatusValidatorProvider(): iterable
    {
        return [
            ['fixture', NoCheckActionStatusValidator::class],
            ['flag', NoCheckActionStatusValidator::class],
            ['pause', NoCheckActionStatusValidator::class],
            ['terminate', TerminateActionStatusValidator::class],
            ['resume', ResumeActionStatusValidator::class],
        ];
    }
}
