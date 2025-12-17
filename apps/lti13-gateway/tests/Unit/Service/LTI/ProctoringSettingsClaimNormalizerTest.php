<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\LTI;

use App\Service\LTI\ProctoringSettingsClaimNormalizer;
use ColinODell\PsrTestLogger\TestLogger;
use OAT\Library\Lti1p3Core\Message\Payload\Claim\ProctoringSettingsClaim;
use PHPUnit\Framework\TestCase;

class ProctoringSettingsClaimNormalizerTest extends TestCase
{
    private ProctoringSettingsClaimNormalizer $subject;

    protected function setUp(): void
    {
        parent::setUp();
        $logger = new TestLogger();
        $this->subject = new ProctoringSettingsClaimNormalizer($logger);
    }

    /**
     * @dataProvider dataProviderTestNormalize
     */
    public function testNormalize(?string $claim, array $expectedResult): void
    {
        $proctoringSettingsClaim = new ProctoringSettingsClaim($claim);
        $result = $this->subject->normalize($proctoringSettingsClaim);
        $this->assertEquals($expectedResult, $result);
    }

    public function dataProviderTestNormalize(): array
    {
        return [
            'Array with true' => [
                'claim' => '{"requireAuthorization" : true }',
                'expectedResult' => ['requireAuthorization' => true],
            ],
            'Array with multiple settings' => [
                'claim' => '{"requireAuthorization" : false, "testKey" : "testValue"}',
                'expectedResult' => ['requireAuthorization' => false, 'testKey' => 'testValue'],
            ],
            'Array with false' => [
                'claim' => '{"requireAuthorization" : false }',
                'expectedResult' => ['requireAuthorization' => false],
            ],
            'Empty value' => [
                'claim' => null,
                'expectedResult' => [],
            ],
            'Invalid json' => [
                'claim' => 'asgaasg',
                'expectedResult' => [],
            ],
        ];
    }
}
