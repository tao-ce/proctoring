<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\SessionControl;

use OAT\Library\Lti1p3Proctoring\Model\AcsControlInterface;

class AcsActionMapper implements AcsActionMapperInterface
{
    private const PR_TO_LTI_ACTIONS_MAP = [
        self::ACTION_REOPEN => AcsControlInterface::ACTION_RESUME,
        self::ACTION_REPORT => AcsControlInterface::ACTION_FLAG,
    ];

    private const LTI_TO_PR_ACTIONS_MAP = [
        AcsControlInterface::ACTION_RESUME => self::ACTION_REOPEN,
        AcsControlInterface::ACTION_FLAG => self::ACTION_REPORT,
    ];

    public function toLtiAction(string $action): string
    {
        return self::PR_TO_LTI_ACTIONS_MAP[$action] ?? $action;
    }

    public function toProctoringAction(string $action): string
    {
        return self::LTI_TO_PR_ACTIONS_MAP[$action] ?? $action;
    }
}
