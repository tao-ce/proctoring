<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\DocumentManager\Document;

use App\Entity\Acs\AcsPayload;
use OAT\Bundle\DocumentManagerBundle\Document\DocumentInterface;

class AssessmentDocument implements DocumentInterface
{
    public function __construct(
        public readonly AcsPayload $assessment,
        private readonly string $documentKey,
    ) {
    }

    public function getId(): string
    {
        return $this->documentKey;
    }

    public function getUpdates(): array
    {
        return [];
    }

    public function clearUpdates(): void
    {
    }
}
