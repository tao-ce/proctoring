<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\SessionControl;

interface AcsActionMapperInterface
{
    public const ACTION_REPORT = 'report';
    public const ACTION_REOPEN = 'reopen';

    public const SUPPORTED_ACTIONS = [
        self::ACTION_REPORT,
        self::ACTION_REOPEN,
    ];

    /**
     * Converts custom proctoring action to LTI standard action.
     */
    public function toLtiAction(string $action): string;

    /**
     * Converts LTI standard action to custom proctoring action.
     */
    public function toProctoringAction(string $action): string;
}
