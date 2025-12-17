<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Factory\Acs;

use App\Factory\Acs\AcsControlFactory;
use OAT\Library\Lti1p3Core\Tests\Traits\DomainTestingTrait;
use OAT\Library\Lti1p3Proctoring\Model\AcsControl;
use PHPUnit\Framework\TestCase;

class AcsControlFactoryTest extends TestCase
{
    use DomainTestingTrait;

    private AcsControlFactory $subject;

    protected function setUp(): void
    {
        $this->subject = new AcsControlFactory();
    }

    /**
     * @dataProvider dataProviderTestCreateFromArray
     */
    public function testCreateFromArray(array $data): void
    {
        $registration = $this->createTestRegistration();
        $result = $this->subject->create(
            $data['resourceLink'],
            $registration->getPlatform()->getIdentifier(),
            $data['sub'],
            $data['action'],
            $data['attemptNumber'],
        );

        $this->assertInstanceOf(AcsControl::class, $result);
        $this->assertSame($data['resourceLink'], $result->getResourceLink()->getIdentifier());
        $this->assertSame($data['attemptNumber'], $result->getAttemptNumber());
        $this->assertSame($data['sub'], $result->getUserIdentifier());
        $this->assertSame($data['action'], $result->getAction());
    }

    public function dataProviderTestCreateFromArray(): array
    {
        return [
            'Data object created from array' => [
                'data' => [
                    'resourceLink' => 'http://resoure-link-address.com',
                    'attemptNumber' => 2,
                    'action' => 'terminate',
                    'sub' => 'c3po',
                ],
            ],
        ];
    }
}
