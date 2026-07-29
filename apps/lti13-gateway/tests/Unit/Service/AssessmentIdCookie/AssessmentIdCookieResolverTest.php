<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\AssessmentIdCookie;

use App\Entity\Acs\AcsPayload;
use App\FeatureFlag\AuthModeResolverService;
use App\Service\AssessmentIdCookie\AssessmentIdResponseEnricher;
use App\Service\AssessmentIdCookie\Exception\AssessmentIdCookieNotProvided;
use OAT\Library\EnvironmentManagementClient\Http\AuthorizationDetailsMarkerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;

class AssessmentIdCookieResolverTest extends TestCase
{
    private const EXPECTED_ASSESSMENT_ID = 'assessmentId';
    private const EXPECTED_ASSESSMENT_ID_PARAMETER = 'assessment-id';

    private AuthModeResolverService $authModeResolverService;
    private AssessmentIdResponseEnricher $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subject = new AssessmentIdResponseEnricher(
            $this->authModeResolverService = $this->createMock(AuthModeResolverService::class),
        );
        $this->authModeResolverService->method('resolve')->willReturn(AuthorizationDetailsMarkerInterface::MODE_COOKIE);
    }

    public function testsSuccessResponseEnrichment(): void
    {
        $argumentResponse = new RedirectResponse('https://taotesting.com/');
        $response = $this->subject->enrichResponseByAssessmentId($argumentResponse, $this->createAssessment());

        self::assertSame($argumentResponse, $response);
        $response->headers->getCookies();
        self::assertNotEmpty(
            array_filter(
                $response->headers->getCookies(),
                fn(Cookie $cookie) => self::EXPECTED_ASSESSMENT_ID_PARAMETER === $cookie->getName()
                    && self::EXPECTED_ASSESSMENT_ID === $cookie->getValue()
                    && Cookie::SAMESITE_NONE === $cookie->getSameSite(),
            ),
        );
    }

    public function testSuccessfulExtractionWithAssessmentId(): void
    {
        $request = new Request(cookies: [
            self::EXPECTED_ASSESSMENT_ID_PARAMETER => self::EXPECTED_ASSESSMENT_ID,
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

    private function createAssessment(): AcsPayload
    {
        return new AcsPayload(
            self::EXPECTED_ASSESSMENT_ID,
            '',
            '',
            '',
            '',
            1,
            '',
            '',
        );
    }
}
