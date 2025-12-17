<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Acs;

use App\Repository\Contract\AcsLogRepositoryInterface;
use App\Repository\Contract\AcsLogSearchCriteriaInterface;

class AcsLogService
{
    public function __construct(
        private readonly AcsLogRepositoryInterface $logRepository,
    ) {
    }

    public function getAcsLog(AcsLogSearchCriteriaInterface $searchCriteria): array
    {
        return $this->logRepository->find($searchCriteria);
    }
}
