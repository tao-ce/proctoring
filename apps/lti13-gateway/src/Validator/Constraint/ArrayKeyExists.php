<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Validator\Constraint;

use Symfony\Component\Validator\Constraint;

class ArrayKeyExists extends Constraint
{
    public array $keysArray;

    public string $message = 'The value you selected is not a valid choice.';

    /**
     * @param array<array-key, string>|null $groups
     */
    public function __construct(mixed $options = null, ?array $groups = null, mixed $payload = null)
    {
        $this->keysArray = [];

        parent::__construct($options, $groups, $payload);
    }

    public function getDefaultOption(): string
    {
        return 'keysArray';
    }
}
