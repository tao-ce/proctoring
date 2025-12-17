<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Validator\Constraint;

use App\Validator\Constraint\ArrayKeyExists;
use App\Validator\Constraint\ArrayKeyExistsValidator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Constraints\Date;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

class ArrayKeyExistsValidatorTest extends TestCase
{
    private ArrayKeyExistsValidator $subject;

    public function testValidatorThrowsException()
    {
        $testValue = [];
        $constraint = new Date();

        $this->expectException(UnexpectedTypeException::class);
        $this->expectExceptionMessage(
            sprintf(
                'Expected argument of type "%s", "%s" given',
                ArrayKeyExists::class,
                get_debug_type($constraint),
            ),
        );

        $this->subject->validate($testValue, $constraint);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->subject = new ArrayKeyExistsValidator();
    }
}
