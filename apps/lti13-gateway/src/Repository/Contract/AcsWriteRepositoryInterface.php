<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository\Contract;

use App\Entity\Acs\AcsPayload;
use App\Repository\Exception\AcsRepositoryException;

interface AcsWriteRepositoryInterface
{
    /**
     * @throws AcsRepositoryException
     */
    public function save(AcsPayload $payload): void;

    /**
     * @param array<AcsPayload> $payloads
     * @throws AcsRepositoryException
     */
    public function saveBulk(array $payloads): void;
}
