<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Validator\Acs;

use OAT\Library\Lti1p3Core\Exception\LtiException;
use OAT\Library\Lti1p3Core\Exception\LtiExceptionInterface;

class TerminateActionStatusValidator implements AcsActionStatusValidatorInterface
{
    public const TERMINATE_ACTION = 'terminate';
    private const EXPECTED_TERMINATE_STATUSES = ['terminated', 'complete'];

    /**
     * @throws LtiExceptionInterface
     */
    public function assertExpectedStatus(string $status): void
    {
        if (!in_array($status, self::EXPECTED_TERMINATE_STATUSES)) {
            throw new LtiException(sprintf('Expected status for `terminate` action is `terminated` or `complete`, got `%s`', $status));
        }
    }
}
