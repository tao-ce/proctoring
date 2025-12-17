<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\SessionControl;

use App\Service\LTI\ProctoringSettingsClaimNormalizer;
use App\Service\SessionControl\TestTakerAuthorizationService;
use ColinODell\PsrTestLogger\TestLogger;
use OAT\Library\Lti1p3Core\Message\Payload\Claim\ProctoringSettingsClaim;
use PHPUnit\Framework\TestCase;
use Throwable;

class TestTakerAuthorizationServiceTest extends TestCase
{
    private TestTakerAuthorizationService $subject;

    public function testGetProctoringSettingsValueFromTheProctorSettings(): void
    {
        $this->assertEquals(true, $this->subject->getAuthorizationSettingValueFromTheProctorSettings());
        $proctoringSettings = new ProctoringSettingsClaim('{"requireAuthorization" : false }');
        $this->subject->setProctorSettings($proctoringSettings);
        $this->assertEquals(false, $this->subject->getAuthorizationSettingValueFromTheProctorSettings());
        $proctoringSettings = new ProctoringSettingsClaim('{"requireAuthorization" : true }');
        $this->subject->setProctorSettings($proctoringSettings);
        $this->assertEquals(true, $this->subject->getAuthorizationSettingValueFromTheProctorSettings());
    }

    public function testAuthorize()
    {
        try {
            $this->subject->authorize();
        } catch (Throwable $exception) {
            $this->fail('Got exception.');
        }

        $this->assertTrue(true);
    }

    public function testAbort()
    {
        try {
            $this->subject->abort();
        } catch (Throwable $exception) {
            $this->fail('Got exception.');
        }

        $this->assertTrue(true);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $logger = new TestLogger();
        $proctoringSettingsNormalizer = new ProctoringSettingsClaimNormalizer($logger);
        $this->subject = new TestTakerAuthorizationService(true, $proctoringSettingsNormalizer);
    }
}
