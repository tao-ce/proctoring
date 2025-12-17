<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\LTI;

use App\Service\LTI\CustomClaimsNormalizer;
use App\Service\SessionControl\AcsActionMapperInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class CustomClaimsNormalizerTest extends TestCase
{
    /** CustomClaimsNormalizer */
    private CustomClaimsNormalizer $subject;

    protected function setUp(): void
    {
        parent::setUp();
        $loggerMock = $this->createMock(LoggerInterface::class);
        $acsActionMapper = $this->createMock(AcsActionMapperInterface::class);
        $acsActionMapper->method('toProctoringAction')
            ->will($this->returnCallback(function ($arg) {
                return $arg;
            }));

        $this->subject = new CustomClaimsNormalizer($loggerMock, $acsActionMapper);
    }

    /**
     * @dataProvider dataProviderTestNormalize
     */
    public function testNormalize(array $claims, array $expectedResult): void
    {
        $result = $this->subject->normalize($claims);
        $this->assertEquals($expectedResult, $result);
    }

    public function dataProviderTestNormalize(): array
    {
        return [
            'No groups.allContexts claim' => [
                'claims' => ['SOME CLAIM' => 'SOME VALUE'],
                'expectedResult' => ['SOME CLAIM' => 'SOME VALUE'],
            ],
            'Empty custom claims' => [
                'claims' => [
                    'SOME CLAIM' => 'SOME VALUE',
                    'groups.allContexts' => '',
                    'availableActions' => '',
                    'filter.byUserId' => '',
                ],
                'expectedResult' => ['SOME CLAIM' => 'SOME VALUE'],
            ],
            'Not a string custom claims value' => [
                'claims' => [
                    'SOME CLAIM' => 'SOME VALUE',
                    'groups.allContexts' => [
                        [
                            'id' => 'subContext1',
                            'label' => 'Group 1',
                        ],
                    ],
                    'availableActions' => [
                        'terminate',
                        'update',
                        'flag',
                    ],
                    'filter.byUserId' => ['something'],
                ],
                'expectedResult' => ['SOME CLAIM' => 'SOME VALUE'],
            ],
            'Invalid JSON string in custom claims value' => [
                'claims' => [
                    'SOME CLAIM' => 'SOME VALUE',
                    'groups.allContexts' => '[{"id": "subContext1}]',
                    'availableActions' => '[{"terminate", "update", "flag"}]',
                ],
                'expectedResult' => ['SOME CLAIM' => 'SOME VALUE'],
            ],
            'Not an encoded array groups.allContexts value' => [
                'claims' => [
                    'SOME CLAIM' => 'SOME VALUE',
                    'groups.allContexts' => '{"id": "subContext1"}',
                ],
                'expectedResult' => ['SOME CLAIM' => 'SOME VALUE'],
            ],
            'No valid contexts in groups.allContexts value' => [
                'claims' => [
                    'SOME CLAIM' => 'SOME VALUE',
                    'groups.allContexts' => '[{"label":"Group 1"},{"label":"Group 2"}]',
                    'availableActions' => '["report", "help", "reopen"]',
                ],
                'expectedResult' => [
                    'SOME CLAIM' => 'SOME VALUE',
                    'availableActions' => [
                        'report',
                        'reopen',
                    ],
                ],
            ],
            'Context without ID in groups.allContexts value' => [
                'claims' => [
                    'SOME CLAIM' => 'SOME VALUE',
                    'groups.allContexts' => '[{"id":"subContext1","label":"Group 1"},{"label":"Group 2"}]',
                    'availableActions' => '["terminate", "update", "pause", "resume", "flag"]',
                ],
                'expectedResult' => [
                    'SOME CLAIM' => 'SOME VALUE',
                    'groups.allContexts' => [
                        [
                            'id' => 'subContext1',
                            'label' => 'Group 1',
                        ],
                    ],
                    'availableActions' => [
                        'terminate',
                        'update',
                        'pause',
                        'resume',
                        'flag',
                    ],
                ],
            ],
            'Custom proctor actions in the availableActions list' => [
                'claims' => [
                    'availableActions' => '["report", "terminate", "reopen", "update", "pause", "resume", "flag", "UNSUPPORTED"]',
                ],
                'expectedResult' => [
                    'availableActions' => [
                        'report',
                        'terminate',
                        'reopen',
                        'update',
                        'pause',
                        'resume',
                        'flag',
                    ],
                ],
            ],
        ];
    }
}
