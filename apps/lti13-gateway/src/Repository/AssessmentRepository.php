<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository;

use App\Repository\Contract\AssessmentRepositoryInterface;
use App\Repository\Trait\AcsPayloadReadTrait;
use App\Repository\Trait\AcsPayloadWriteTrait;
use Psr\Log\LoggerInterface;
use Storer\StorerServiceClient;

class AssessmentRepository implements AssessmentRepositoryInterface
{
    use AcsPayloadReadTrait;
    use AcsPayloadWriteTrait;

    public function __construct(
        protected readonly StorerServiceClient $storerServiceClient,
        protected readonly LoggerInterface $logger,
    ) {
    }
}
