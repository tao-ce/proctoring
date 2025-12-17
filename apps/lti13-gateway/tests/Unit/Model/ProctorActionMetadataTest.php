<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Model;

use App\Model\ProctorActionMetadata;
use PHPUnit\Framework\TestCase;

class ProctorActionMetadataTest extends TestCase
{
    public function testDefaultValues(): void
    {
        $metadata = new ProctorActionMetadata();

        $this->assertEquals('', $metadata->getProctorId());
        $this->assertEquals('', $metadata->getProctorName());
        $this->assertEquals('0.0.0.0', $metadata->getIp());
        $this->assertEquals('', $metadata->getUserAgent());
    }

    public function testSetProctorId(): void
    {
        $metadata = new ProctorActionMetadata();
        $metadata->setProctorId('proctorId');

        $this->assertEquals('proctorId', $metadata->getProctorId());
    }

    public function testSetProctorName(): void
    {
        $metadata = new ProctorActionMetadata();
        $metadata->setProctorName('proctorName');

        $this->assertEquals('proctorName', $metadata->getProctorName());
    }

    public function testSetIp(): void
    {
        $metadata = new ProctorActionMetadata();
        $metadata->setIp('127.0.0.1');

        $this->assertEquals('127.0.0.1', $metadata->getIp());
    }

    public function testSetUserAgent(): void
    {
        $metadata = new ProctorActionMetadata();
        $metadata->setUserAgent('Symfony BrowserKit');

        $this->assertEquals('Symfony BrowserKit', $metadata->getUserAgent());
    }
}
