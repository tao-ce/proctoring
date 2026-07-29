<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Configuration;

use OAT\Library\EnvironmentManagementClient\Exception\ConfigurationNotFoundException;
use OAT\Library\EnvironmentManagementClient\Exception\EnvironmentManagementClientException;
use OAT\Library\EnvironmentManagementClient\Repository\ConfigurationRepositoryInterface;
use Psr\Log\LoggerInterface;
use InvalidArgumentException;

class ConfigurationRetriever
{
    public function __construct(
        private readonly ConfigurationRepositoryInterface $configurationRepository,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function get(string $tenantId, string $configKey): array
    {
        try {
            $config = $this->configurationRepository->find($tenantId, $configKey);
        } catch (ConfigurationNotFoundException) {
        } catch (InvalidArgumentException | EnvironmentManagementClientException $exception) {
            if (!$exception->getPrevious() instanceof InvalidArgumentException) {
                $this->logger->critical(
                    'Failed to retrieve configuration for tenant',
                    ['tenantId' => $tenantId, 'configKey' => $configKey, 'exception' => $exception],
                );
            }
        }

        return isset($config) ? $config->getArrayValue() : [];
    }

    public function getAll(string $tenantId): array
    {
        $thirdPartyConfiguration = $this->get($tenantId, 'thirdParty');

        return [
            'userpilot' => $thirdPartyConfiguration['userpilot'] ?? [],
            'cookiePolicy' => $this->get($tenantId, 'cookiePolicy'),
            'acsLogColumns' => $this->getAcsLogColumns($tenantId),
        ];
    }

    private function getAcsLogColumns(string $tenantId): array
    {
        return $this->get($tenantId, 'proctoring.acs.logColumns') ?: [
            ['id' => 'incidentTime', 'visible' => true],
            ['id' => 'action', 'visible' => true],
            ['id' => 'actionStatus', 'visible' => true],
            ['id' => 'actor', 'visible' => true],
            ['id' => 'login', 'visible' => true],
            ['id' => 'itemId', 'visible' => true],
            ['id' => 'status', 'visible' =>  true],
            ['id' => 'reasonMessage', 'visible' => true],
        ];
    }
}
