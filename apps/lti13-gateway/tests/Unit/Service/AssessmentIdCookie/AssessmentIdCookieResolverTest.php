<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\AssessmentIdCookie;

use App\Service\AssessmentIdCookie\AssessmentIdCookieResolver;
use App\Service\AssessmentIdCookie\Exception\AssessmentIdCookieNotProvided;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class AssessmentIdCookieResolverTest extends TestCase
{
    private const EXPECTED_ASSESSMENT_ID = 'assessmentId';
    private const EXPECTED_ASSESSMENT_ID_COOKIE_NAME = 'assessment-id';

    private AssessmentIdCookieResolver $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subject = new AssessmentIdCookieResolver();
    }

    public function testsSuccessResponseEnrichment(): void
    {
        $argumentResponse = new Response();
        $response = $this->subject->enrichResponseByAssessmentId($argumentResponse, self::EXPECTED_ASSESSMENT_ID);

        self::assertSame($argumentResponse, $response);
        $response->headers->getCookies();
        self::assertNotEmpty(
            array_filter(
                $response->headers->getCookies(),
                fn(Cookie $cookie) => self::EXPECTED_ASSESSMENT_ID_COOKIE_NAME === $cookie->getName()
                    && self::EXPECTED_ASSESSMENT_ID === $cookie->getValue()
                    && Cookie::SAMESITE_NONE === $cookie->getSameSite(),
            ),
        );
    }

    public function testSuccessfulExtractionWithAssessmentId(): void
    {
        $request = new Request(cookies: [
            self::EXPECTED_ASSESSMENT_ID_COOKIE_NAME => self::EXPECTED_ASSESSMENT_ID,
        ]);
        $id = $this->subject->extractAssessmentId($request);

        self::assertEquals(self::EXPECTED_ASSESSMENT_ID, $id);
    }

    public function testFailedExtractionWithNotProvided(): void
    {
        $request = new Request();
        $this->expectException(AssessmentIdCookieNotProvided::class);
        $this->subject->extractAssessmentId($request);
    }
}
