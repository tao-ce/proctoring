<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

namespace App\Tests\Stubs;

use OAT\Library\EnvironmentManagementClient\Model\Configuration;
use OAT\Library\EnvironmentManagementClient\Model\ConfigurationInterface;
use OAT\Library\EnvironmentManagementClient\Repository\ConfigurationRepositoryInterface;

class ConfigurationRepositoryStub implements ConfigurationRepositoryInterface
{
    public function __construct()
    {
    }

    public function find(string $tenantId, string $configId): ?ConfigurationInterface
    {
        return new Configuration('test', 'test');
    }
}
