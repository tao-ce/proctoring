<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Messenger\Message;

use App\Messenger\Message\AcsPayloadMessage;
use PHPUnit\Framework\TestCase;

class AcsPayloadMessageTest extends TestCase
{
    public function testCreateObjectWithAllParameters(): void
    {
        $data = $this->getMessageData();
        $subject = new AcsPayloadMessage(
            $data['id'],
            $data['resourceLink'],
            $data['contextId'],
            $data['userId'],
            $data['attemptNumber'],
            $data['startAssessmentUrl'],
            $data['sessionData'],
            $data['assessmentControlUrl'],
            $data['actions'],
        );

        $this->assertSame($data['id'], $subject->getId());
        $this->assertSame($data['resourceLink'], $subject->getResourceLink());
        $this->assertSame($data['contextId'], $subject->getContextId());
        $this->assertSame($data['userId'], $subject->getUserId());
        $this->assertSame($data['attemptNumber'], $subject->getAttemptNumber());
        $this->assertSame($data['startAssessmentUrl'], $subject->getStartAssessmentUrl());
        $this->assertSame($data['sessionData'], $subject->getSessionData());
        $this->assertSame($data['actions'], $subject->getActions());
        $this->assertSame($data['assessmentControlUrl'], $subject->getAssessmentControlUrl());
    }

    public function testCreateObjectWithoutOptionalParameters(): void
    {
        $data = $this->getMessageData();
        $subject = new AcsPayloadMessage(
            $data['id'],
            $data['resourceLink'],
            $data['contextId'],
            $data['userId'],
            $data['attemptNumber'],
            $data['startAssessmentUrl'],
            $data['sessionData'],
        );

        $this->assertNull($subject->getActions());
        $this->assertNull($subject->getAssessmentControlUrl());
    }

    private function getMessageData(): array
    {
        return [
            'id' => 'test-id',
            'resourceLink' => 'http://resoure-link-address.com',
            'contextId' => 'UnitContext1',
            'userId' => 'c3po',
            'attemptNumber' => 1,
            'startAssessmentUrl' => 'http://start-asssessment-link-address.com',
            'sessionData' => 'somelongstringhash',
            'assessmentControlUrl' => 'http://assessment-control-link-address.com',
            'actions' => [
                'terminate',
                'update',
                'pause',
                'resume',
                'flag',
            ],
        ];
    }
}
