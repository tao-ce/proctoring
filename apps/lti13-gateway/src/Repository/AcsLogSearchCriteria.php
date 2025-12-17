<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository;

use App\Repository\Contract\AcsLogSearchCriteriaInterface;
use App\Repository\Contract\PaginationInterface;

class AcsLogSearchCriteria implements AcsLogSearchCriteriaInterface
{
    public function __construct(
        private readonly string $assessmentId,
        private readonly string $jwt,
        private readonly PaginationInterface $pagination,
    ) {
    }

    public function getAssessmentId(): string
    {
        return $this->assessmentId;
    }

    public function getPagination(): PaginationInterface
    {
        return $this->pagination;
    }

    public function getJwt(): string
    {
        return $this->jwt;
    }
}
