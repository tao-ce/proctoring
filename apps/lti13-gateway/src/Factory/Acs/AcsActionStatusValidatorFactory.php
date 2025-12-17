<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory\Acs;

use App\Validator\Acs\AcsActionStatusValidatorInterface;
use App\Validator\Acs\NoCheckActionStatusValidator;
use App\Validator\Acs\ResumeActionStatusValidator;
use App\Validator\Acs\TerminateActionStatusValidator;

class AcsActionStatusValidatorFactory implements AcsActionStatusValidatorFactoryInterface
{
    /** @var AcsActionStatusValidatorInterface[] */
    private iterable $validators;

    public function __construct()
    {
        $this->validators = [
            TerminateActionStatusValidator::TERMINATE_ACTION => new TerminateActionStatusValidator(),
            ResumeActionStatusValidator::RESUME_ACTION => new ResumeActionStatusValidator(),
        ];
    }

    public function createActionStatusValidator(string $action): AcsActionStatusValidatorInterface
    {
        return $this->validators[$action] ?? new NoCheckActionStatusValidator();
    }
}
