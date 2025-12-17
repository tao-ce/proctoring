<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Gateway;

use App\Gateway\DeliverGateway;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use ReflectionMethod;

final class DeliverGatewayTest extends TestCase
{
    private HttpClientInterface $httpClientMock;

    public function setUp(): void
    {
        $this->httpClientMock = $this->createMock(HttpClientInterface::class);
    }

    /**
     * @dataProvider getData
     */
    public function testCleanUrlEncode(
        string $val,
        string $expected,
    ): void {
        $stub = new DeliverGateway($this->httpClientMock, 'http://example.com');
        $method = new ReflectionMethod(DeliverGateway::class, 'cleanUrlEncode');
        $method->setAccessible(true);
        $response = $method->invoke($stub, $val);

        $this->assertSame($expected, $response, 'The value must be encoded once');
    }

    public function getData(): array
    {
        return [
            'doubleEncode' => [
                'val' => 'foo%2523bar%2523baz',
                'expected' => 'foo%23bar%23baz',
            ],
            'noEncode' => [
                'val' => 'foo#bar#baz',
                'expected' => 'foo%23bar%23baz',
            ],
            'simpleEncode' => [
                'val' => 'foo%23bar%23baz',
                'expected' => 'foo%23bar%23baz',
            ],
        ];
    }
}
