<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Responder;

use App\Responder\SerializerResponder;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Serializer\Encoder\JsonEncode;
use Symfony\Component\Serializer\Serializer;
use Exception;

class SerializerResponderTest extends TestCase
{
    /** CustomClaimsNormalizer */
    private SerializerResponder $subject;

    protected function setUp(): void
    {
        parent::setUp();
        $jsonSerializer = new JsonEncode();
        $serializer = new Serializer([], [$jsonSerializer]);

        $this->subject = new SerializerResponder($serializer, true);
    }

    public function testCreateJsonResponse()
    {
        $testData = ['testKey' => 'testValue'];
        $response = $this->subject->createJsonResponse($testData);
        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertJsonStringEqualsJsonString(json_encode($testData), $response->getContent());
    }

    public function testCreateErrorJsonResponse()
    {
        $errorPrev = new Exception();
        $error = new Exception('test message', 500, $errorPrev);
        $response = $this->subject->createErrorJsonResponse($error);
        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertEquals(500, $response->getStatusCode());
        $this->assertJson($response->getContent());
        $this->assertStringContainsString($error->getMessage(), $response->getContent());
    }
}
