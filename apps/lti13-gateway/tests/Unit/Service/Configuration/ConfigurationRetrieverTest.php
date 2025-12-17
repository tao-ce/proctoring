<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\Configuration;

use App\Service\Configuration\ConfigurationRetriever;
use OAT\Library\EnvironmentManagementClient\Model\ConfigurationInterface;
use OAT\Library\EnvironmentManagementClient\Repository\ConfigurationRepositoryInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class ConfigurationRetrieverTest extends TestCase
{
    private ConfigurationRepositoryInterface $configurationRepository;
    private LoggerInterface $logger;
    private ConfigurationRetriever $configurationRetriever;

    protected function setUp(): void
    {
        $this->configurationRepository = $this->createMock(ConfigurationRepositoryInterface::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->configurationRetriever = new ConfigurationRetriever($this->configurationRepository, $this->logger);
    }

    public function testGetReturnsArray(): void
    {
        $tenantId = 'tenant1';
        $configKey = 'configKey';
        $configValue = ['key' => 'value'];

        $this->configurationRepository
            ->method('find')
            ->with($tenantId, $configKey)
            ->willReturn($this->createConfigurationMock($configValue));

        $result = $this->configurationRetriever->get($tenantId, $configKey);

        $this->assertSame($configValue, $result);
    }

    public function testGetReturnsEmptyArrayWhenConfigNotFound(): void
    {
        $tenantId = 'tenant1';
        $configKey = 'configKey';

        $this->configurationRepository
            ->method('find')
            ->with($tenantId, $configKey)
            ->willReturn(null);

        $result = $this->configurationRetriever->get($tenantId, $configKey);

        $this->assertSame([], $result);
    }

    public function testGetAllReturnsArray(): void
    {
        $tenantId = 'tenant1';

        $thirdPartyConfig = ['userpilot' => ['key' => 'value']];
        $cookiePolicyConfig = ['privacyPolicyLink' => 'https://example.com/privacy'];

        $this->configurationRetriever = $this->getMockBuilder(ConfigurationRetriever::class)
            ->setConstructorArgs([$this->configurationRepository, $this->logger])
            ->onlyMethods(['get'])
            ->getMock();

        // Set expectations for both config keys
        $this->configurationRetriever
            ->method('get')
            ->willReturnMap([
                [$tenantId, 'thirdParty', $thirdPartyConfig],
                [$tenantId, 'cookiePolicy', $cookiePolicyConfig],
            ]);

        $result = $this->configurationRetriever->getAll($tenantId);

        $expected = [
            'userpilot' => ['key' => 'value'],
            'cookiePolicy' => ['privacyPolicyLink' => 'https://example.com/privacy'],
        ];

        $this->assertSame($expected, $result);
    }

    private function createConfigurationMock(array $config): object
    {
        $configuration = $this->createMock(ConfigurationInterface::class);
        $configuration->method('getArrayValue')->willReturn($config);

        return $configuration;
    }
}
