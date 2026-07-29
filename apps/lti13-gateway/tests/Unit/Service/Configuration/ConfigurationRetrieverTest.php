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
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class ConfigurationRetrieverTest extends TestCase
{
    private ConfigurationRepositoryInterface|MockObject $configurationRepository;
    private ConfigurationRetriever $configurationRetriever;

    protected function setUp(): void
    {
        $this->configurationRepository = $this->createMock(ConfigurationRepositoryInterface::class);
        $logger = $this->createMock(LoggerInterface::class);
        $this->configurationRetriever = new ConfigurationRetriever($this->configurationRepository, $logger);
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

    /**
     * @dataProvider getAllAcsLogColumnsProvider
     */
    public function testGetAllReturnsArray(?array $acsLogColumnsConfig, array $expectedAcsLogColumns): void
    {
        $tenantId = 'tenant1';

        $thirdPartyConfig = ['userpilot' => ['key' => 'value']];
        $cookiePolicyConfig = ['privacyPolicyLink' => 'https://example.com/privacy'];
        $acsLogColumnsRepositoryValue = $acsLogColumnsConfig !== null
            ? $this->createConfigurationMock($acsLogColumnsConfig)
            : null;

        $this->configurationRepository
            ->expects($this->exactly(3))
            ->method('find')
            ->willReturnMap([
                [$tenantId, 'thirdParty', $this->createConfigurationMock($thirdPartyConfig)],
                [$tenantId, 'cookiePolicy', $this->createConfigurationMock($cookiePolicyConfig)],
                [$tenantId, 'proctoring.acs.logColumns', $acsLogColumnsRepositoryValue],
            ]);

        $result = $this->configurationRetriever->getAll($tenantId);

        $expected = [
            'userpilot' => ['key' => 'value'],
            'cookiePolicy' => ['privacyPolicyLink' => 'https://example.com/privacy'],
            'acsLogColumns' => $expectedAcsLogColumns,
        ];

        $this->assertSame($expected, $result);
    }

    public static function getAllAcsLogColumnsProvider(): array
    {
        $defaultAcsLogColumns = [
            ['id' => 'incidentTime', 'visible' => true],
            ['id' => 'action', 'visible' => true],
            ['id' => 'actionStatus', 'visible' => true],
            ['id' => 'actor', 'visible' => true],
            ['id' => 'login', 'visible' => true],
            ['id' => 'itemId', 'visible' => true],
            ['id' => 'status', 'visible' =>  true],
            ['id' => 'reasonMessage', 'visible' => true],
        ];
        $customAcsLogColumns = [
            ['id' => 'customColumn', 'visible' => false],
        ];

        return [
            'uses defaults when acs columns config is missing' => [null, $defaultAcsLogColumns],
            'uses repository value when acs columns config exists' => [$customAcsLogColumns, $customAcsLogColumns],
        ];
    }

    private function createConfigurationMock(array $config): object
    {
        $configuration = $this->createMock(ConfigurationInterface::class);
        $configuration->method('getArrayValue')->willReturn($config);

        return $configuration;
    }
}
