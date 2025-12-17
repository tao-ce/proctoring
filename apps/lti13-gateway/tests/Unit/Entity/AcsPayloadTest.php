<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\Acs\AcsPayload;
use PHPUnit\Framework\TestCase;

class AcsPayloadTest extends TestCase
{
    /**
     * @dataProvider dataProviderTestCreateFromArray
     */
    public function testCreateFromArray(array $data): void
    {
        $subject = new AcsPayload(
            $data['id'],
            $data['resourceLink'],
            $data['contextId'],
            $data['sub'],
            $data['tenantId'],
            $data['attemptNumber'],
            $data['startAssessmentUrl'],
            $data['sessionData'],
            $data['assessmentControlUrl'],
            $data['actions'],
        );
        $this->assertSame($data['resourceLink'], $subject->getResourceLink());
        $this->assertSame($data['attemptNumber'], $subject->getAttemptNumber());
        $this->assertSame($data['assessmentControlUrl'], $subject->getAssessmentControlUrl());
        $this->assertSame($data['actions'], $subject->getActions());
        $this->assertSame($data['startAssessmentUrl'], $subject->getStartAssessmentUrl());
        $this->assertSame($data['sessionData'], $subject->getSessionData());
        $this->assertSame($data['contextId'], $subject->getContextId());
        $this->assertSame($data['id'], $subject->getId());
        $this->assertSame($data['sub'], $subject->getUserId());
    }

    public function dataProviderTestCreateFromArray(): array
    {
        return [
            'Data object created from array' => [
                'data' => [
                    'id' => 'test-id',
                    'resourceLink' => 'http://resoure-link-address.com',
                    'attemptNumber' => 1,
                    'tenantId' => 'tenantId',
                    'assessmentControlUrl' => 'http://assessment-control-link-address.com',
                    'actions' => [
                        'terminate',
                        'update',
                        'pause',
                        'resume',
                        'flag',
                    ],
                    'startAssessmentUrl' => 'http://start-asssessment-link-address.com',
                    'sessionData' => 'somelongstringhash',
                    'contextId' => 'UnitContext1',
                    'sub' => 'c3po',
                ],
            ],
        ];
    }
}
