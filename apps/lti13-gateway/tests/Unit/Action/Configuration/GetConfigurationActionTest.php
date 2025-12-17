<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Action\Configuration;

use App\Action\Configuration\GetConfigurationAction;
use App\Service\Configuration\ConfigurationRetriever;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\JsonResponse;

class GetConfigurationActionTest extends TestCase
{
    private ConfigurationRetriever $configurationRetriever;
    private GetConfigurationAction $action;

    protected function setUp(): void
    {
        $this->configurationRetriever = $this->createMock(ConfigurationRetriever::class);
        $this->action = new GetConfigurationAction($this->configurationRetriever);
    }

    public function testInvokeReturnsJsonResponse(): void
    {
        $tenantId = 'testTenant';
        $expectedConfiguration = ['userpilot' => ['key' => 'value']];

        $this->configurationRetriever
            ->method('getAll')
            ->with($tenantId)
            ->willReturn($expectedConfiguration);

        $response = ($this->action)($tenantId);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(['configuration' => $expectedConfiguration], json_decode($response->getContent(), true));
    }

    public function testInvokeWithEmptyResponseReturnsJsonResponse(): void
    {
        $tenantId = 'testTenant';
        $expectedConfiguration = ['userpilot' => ['key' => 'value']];

        $this->configurationRetriever
            ->method('getAll')
            ->with($tenantId)
            ->willReturn([]);

        $response = ($this->action)($tenantId);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(['configuration' => []], json_decode($response->getContent(), true));
    }
}
