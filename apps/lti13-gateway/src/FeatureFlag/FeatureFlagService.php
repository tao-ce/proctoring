<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\FeatureFlag;

use OAT\Library\EnvironmentManagementClient\Repository\FeatureFlagRepositoryInterface;
use Throwable;

class FeatureFlagService implements FeatureFlagServiceInterface
{
    private FeatureFlagRepositoryInterface $featureFlagRepository;

    public function __construct(FeatureFlagRepositoryInterface $featureFlagRepository)
    {
        $this->featureFlagRepository = $featureFlagRepository;
    }

    public function isEnabled(string $tenantId, string $flag): bool
    {
        try {
            $featureFlag = $this->featureFlagRepository->find($tenantId, $flag);

            return filter_var($featureFlag->getValue(), FILTER_VALIDATE_BOOLEAN);
        } catch (Throwable $exception) {
            return false;
        }
    }
}
