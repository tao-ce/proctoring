<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository\Contract;

use App\Entity\Acs\AcsPayload;
use App\Repository\Exception\AcsRepositoryException;

interface AcsReadRepositoryInterface
{
    /**
     * @param string $key
     * @return AcsPayload|null
     * @throws AcsRepositoryException
     */
    public function find(string $key): ?AcsPayload;

    /**
     * @param array<string> $keys
     * @return array<AcsPayload>
     * @throws AcsRepositoryException
     */
    public function findAll(array $keys): array;
}
