<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Functional\Action\Assessment;

use App\Model\ProctorActionMetadata;
use App\Service\SessionControl\Assessment\Contract\AuthorizeAssessmentServiceInterface;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class AuthorizeActionTest extends WebTestCase
{
    private KernelBrowser $client;
    private AuthorizeAssessmentServiceInterface|MockObject $authorizeAssessmentServiceMock;

    protected function setUp(): void
    {
        $this->client = static::$booted ? static::$kernel->getContainer()->get('test.client') : static::createClient();

        $this->authorizeAssessmentServiceMock = $this->createMock(AuthorizeAssessmentServiceInterface::class);
        static::getContainer()->set(AuthorizeAssessmentServiceInterface::class, $this->authorizeAssessmentServiceMock);
    }

    public function testAuthorizeAction(): void
    {
        $this->authorizeAssessmentServiceMock
            ->expects($this->once())
            ->method('authorizeBulk')
            ->with(
                [
                    'aaa',
                    'bbb',
                ],
                $this->callback(
                    function ($metadata) {
                        $this->assertInstanceOf(ProctorActionMetadata::class, $metadata);
                        $this->assertSame('base name', $metadata->getProctorName());
                        $this->assertSame('foo', $metadata->getProctorId());
                        $this->assertSame('127.0.0.1', $metadata->getIp());
                        $this->assertSame('Symfony BrowserKit', $metadata->getUserAgent());

                        return true;
                    },
                ),
            )
            ->willReturn([]);

        $this->client->request(
            'POST',
            '/api/v1/assessments/authorize',
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_AUTHORIZATION' => sprintf('Bearer %s', $this->createJwt()),
            ],
            json_encode(['assessmentIds' => ['aaa', 'bbb']]),
        );
        $this->assertResponseIsSuccessful();
    }

    private function createJwt(): string
    {
        $claims = [
            'sub' => '',
            'given_name' => 'bar',
            'name' => 'base name',
            'ltiClaims' => ['sub' => 'foo'],
        ];

        $header = json_encode(['alg' => 'HS256', 'typ' => 'JWT']);
        $payload = json_encode($claims);
        $signature = hash_hmac('sha256', sprintf('%s.%s', $header, $payload), 'secret', true);

        return sprintf(
            '%s.%s.%s',
            $this->base64UrlEncode($header),
            $this->base64UrlEncode($payload),
            $this->base64UrlEncode($signature),
        );
    }

    private function base64UrlEncode(string $data): string
    {
        return str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($data));
    }
}
