<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Contracts\Service\SessionControl;

use Throwable;

interface TestTakerAuthorizationServiceInterface
{
    /**
     * Defines whether TestTaker should be automatically authorized or not.
     */
    public function authorizationRequired(): bool;

    /**
     * Defines whether TestTaker should be automatically authorized.
     */
    public function authorizationForced(): bool;

    /**
     * @throws Throwable
     */
    public function authorize(): void;

    /**
     * @throws Throwable
     */
    public function abort(): void;
}
