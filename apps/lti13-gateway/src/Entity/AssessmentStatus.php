<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Entity;

enum AssessmentStatus: int
{
    case INITIAL = 0;
    case AUTHORIZED = 1;

    public function label(): string
    {
        return match ($this) {
            self::AUTHORIZED => 'authorized',
            self::INITIAL => 'initial',
        };
    }
}
