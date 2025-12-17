<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Event;

use App\Event\ProctorActionEvent;
use App\Model\ProctorActionMetadata;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class ProctorActionEventTest extends TestCase
{
    private ProctorActionEvent $subject;

    protected function setUp(): void
    {
        $date = Carbon::create();
        Carbon::setTestNow($date);

        $metadata = new ProctorActionMetadata();
        $metadata
            ->setProctorId('proctorId')
            ->setProctorName('proctorName')
            ->setIp('127.0.0.1')
            ->setUserAgent('Symfony BrowserKit');

        $this->subject = new ProctorActionEvent(
            'proctorAction',
            $metadata,
            'testTakerId',
            'deliveryExecutionId',
            'tenantId',
            Carbon::getTestNow(),
        );
    }

    public function testGetProctorAction(): void
    {
        $this->assertEquals('proctorAction', $this->subject->getProctorAction());
    }

    public function testGetProctorActionMetadata(): void
    {
        $this->assertInstanceOf(ProctorActionMetadata::class, $this->subject->getProctorActionMetadata());
        $this->assertSame('proctorId', $this->subject->getProctorActionMetadata()->getProctorId());
        $this->assertSame('proctorName', $this->subject->getProctorActionMetadata()->getProctorName());
        $this->assertSame('127.0.0.1', $this->subject->getProctorActionMetadata()->getIp());
        $this->assertSame('Symfony BrowserKit', $this->subject->getProctorActionMetadata()->getUserAgent());
    }

    public function testGetTestTakerId(): void
    {
        $this->assertEquals('testTakerId', $this->subject->getTestTakerId());
    }

    public function testGetDeliveryExecutionId(): void
    {
        $this->assertEquals('deliveryExecutionId', $this->subject->getDeliveryExecutionId());
    }

    public function testGetTenantId(): void
    {
        $this->assertEquals('tenantId', $this->subject->getTenantId());
    }

    public function testGetTriggeredAt(): void
    {
        $this->assertEquals(Carbon::getTestNow(), $this->subject->getTriggeredAt());
    }

    public function testNormalize(): void
    {
        $this->assertEquals(
            [
                'proctor_action' => 'proctorAction',
                'proctor_action_metadata' => [
                    'proctor_id' => 'proctorId',
                    'proctor_name' => 'proctorName',
                    'ip' => '127.0.0.1',
                    'user_agent' => 'Symfony BrowserKit',
                ],
                'test_taker_id' => 'testTakerId',
                'delivery_execution_id' => 'deliveryExecutionId',
                'tenant_id' => 'tenantId',
                'triggered_at' => Carbon::getTestNow()->format('Y-m-d H:i:s'),
            ],
            $this->subject->normalize(),
        );
    }
}
