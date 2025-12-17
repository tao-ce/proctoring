<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Messenger\Message;

use App\Messenger\Message\ProctorActionMessage;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class ProctorActionMessageTest extends TestCase
{
    private ProctorActionMessage $subject;

    protected function setUp(): void
    {
        $date = Carbon::create();

        Carbon::setTestNow($date);

        $this->subject = new ProctorActionMessage(
            'proctorId',
            'proctorName',
            'proctorAction',
            'testTakerId',
            'deliveryExecutionId',
            'tenantId',
            'ip',
            'userAgent',
            Carbon::getTestNow(),
        );
    }

    public function testGetProctorId(): void
    {
        $this->assertEquals('proctorId', $this->subject->getProctorId());
    }

    public function testGetProctorName(): void
    {
        $this->assertEquals('proctorName', $this->subject->getProctorName());
    }

    public function testGetProctorAction(): void
    {
        $this->assertEquals('proctorAction', $this->subject->getProctorAction());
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

    public function testGetIp(): void
    {
        $this->assertEquals('ip', $this->subject->getIp());
    }

    public function testGetUserAgent(): void
    {
        $this->assertEquals('userAgent', $this->subject->getUserAgent());
    }

    public function testGetTriggeredAt(): void
    {
        $this->assertEquals(Carbon::getTestNow(), $this->subject->getTriggeredAt());
    }
}
