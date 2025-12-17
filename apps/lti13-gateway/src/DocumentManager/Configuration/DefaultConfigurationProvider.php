<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\DocumentManager\Configuration;

use OAT\Bundle\BigtableDocumentManagerBundle\Configuration\ConfigurationProviderInterface as BigtableConfigurationProvider;
use OAT\Bundle\ElasticsearchDocumentManagerBundle\Configuration\ConfigurationProviderInterface as ElasticsearchConfigurationProvider;
use RuntimeException;

class DefaultConfigurationProvider implements BigtableConfigurationProvider, ElasticsearchConfigurationProvider
{
    public function provideConfiguration(): array
    {
        throw  new RuntimeException('Not implemented for environment');
    }

    public function provideQuiet(): bool
    {
        return true;
    }
}
