<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action\Configuration;

use App\Service\Configuration\ConfigurationRetriever;
use Symfony\Component\HttpFoundation\JsonResponse;

class GetConfigurationAction
{
    public function __construct(
        private readonly ConfigurationRetriever $configurationRetriever,
    ) {
    }

    public function __invoke(string $tenantId): JsonResponse
    {
        return new JsonResponse(['configuration' => $this->configurationRetriever->getAll($tenantId)]);
    }
}
