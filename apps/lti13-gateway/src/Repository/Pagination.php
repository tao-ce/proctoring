<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository;

use App\Repository\Contract\PaginationInterface;

class Pagination implements PaginationInterface
{
    public function __construct(
        private readonly int $pageSize,
        private readonly int $pageNumber,
        private readonly string $sortOrder = 'ASC',
    ) {
    }

    public function getPageSize(): int
    {
        return $this->pageSize;
    }

    public function getPageNumber(): int
    {
        return $this->pageNumber;
    }

    public function getSortOrder(): string
    {
        return $this->sortOrder;
    }
}
