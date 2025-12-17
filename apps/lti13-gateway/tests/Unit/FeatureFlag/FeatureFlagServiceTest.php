<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\FeatureFlag;

use App\FeatureFlag\FeatureFlagService;
use OAT\Library\EnvironmentManagementClient\Model\FeatureFlag;
use OAT\Library\EnvironmentManagementClient\Repository\FeatureFlagRepositoryInterface;
use PHPUnit\Framework\TestCase;
use Exception;

class FeatureFlagServiceTest extends TestCase
{
    private FeatureFlagService $subject;
    private FeatureFlagRepositoryInterface $featureFlagRepositoryMock;

    protected function setUp(): void
    {
        $this->featureFlagRepositoryMock = $this->createMock(FeatureFlagRepositoryInterface::class);
        $this->subject = new FeatureFlagService($this->featureFlagRepositoryMock);
    }

    public function testFeatureFlagIsEnabled(): void
    {
        $this->featureFlagRepositoryMock
            ->expects($this->once())
            ->method('find')
            ->willReturn(new FeatureFlag('test', 'true'));

        $this->assertTrue($this->subject->isEnabled('tenantId', 'test'));
    }

    public function testFeatureFlagIsDisabledWhenNotExist(): void
    {
        $this->featureFlagRepositoryMock
            ->expects($this->once())
            ->method('find')
            ->willThrowException(new Exception('reason'));

        $this->assertFalse($this->subject->isEnabled('tenantId', 'test'));
    }

    public function testFeatureFlagIsDisabledSetToFalse(): void
    {
        $this->featureFlagRepositoryMock
            ->expects($this->once())
            ->method('find')
            ->willReturn(new FeatureFlag('test', 'false'));

        $this->assertFalse($this->subject->isEnabled('tenantId', 'test'));
    }
}
