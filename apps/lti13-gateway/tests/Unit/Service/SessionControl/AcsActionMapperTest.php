<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\SessionControl;

use App\Service\SessionControl\AcsActionMapper;
use PHPUnit\Framework\TestCase;

class AcsActionMapperTest extends TestCase
{
    private AcsActionMapper $subject;

    protected function setUp(): void
    {
        parent::setUp();
        $this->subject = new AcsActionMapper();
    }

    /**
     * @dataProvider dataProviderTestToLtiAction
     */
    public function testToLtiAction(string $action, string $expectedAction): void
    {
        $result = $this->subject->toLtiAction($action);

        $this->assertSame($expectedAction, $result, 'Mapped LTI action value must be as expected.');
    }

    public function dataProviderTestToLtiAction(): array
    {
        return [
            'Map `report` to LTI' => [
                'action' => 'report',
                'expectedAction' => 'flag',
            ],
            'Map `reopen` to LTI' => [
                'action' => 'reopen',
                'expectedAction' => 'resume',
            ],
            'Return unmapped actions as is' => [
                'action' => 'unmapped_action',
                'expectedAction' => 'unmapped_action',
            ],
        ];
    }
}
