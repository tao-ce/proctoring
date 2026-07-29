<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Validator\Constraint;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

class ArrayKeyExistsValidator extends ConstraintValidator
{
    /**
     * @psalm-suppress MissingReturnType
     */
    public function validate($value, Constraint $constraint): void
    {
        if (!$constraint instanceof ArrayKeyExists) {
            throw new UnexpectedTypeException($constraint, ArrayKeyExists::class);
        }

        if (null === $value) {
            return;
        }

        /** @var string|int $value */
        if (!array_key_exists($value, $constraint->keysArray) || $value !== $constraint->keysArray[$value]) {
            $this->context->buildViolation($constraint->message)
                ->setParameter('{{ value }}', $this->formatValue($value))
                ->addViolation();
        }
    }
}
