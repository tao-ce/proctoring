<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Factory\Assessment;

use App\Factory\Assessment\AssessmentAwaitingAuthorizationResponseFactory;
use App\Factory\Assessment\Contract\AssessmentAwaitingAuthorizationResponseFactoryInterface;
use App\Service\AssessmentIdCookie\AssessmentIdCookieResolver;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\RedirectResponse;

class AssessmentAwaitingAuthorizationResponseFactoryTest extends TestCase
{
    private const EXPECTED_AWAITING_AUTHORIZATION_URL = 'https://proctoring/awaiting-authorization';
    private const EXPECTED_AWAITING_AUTHORIZATION_URL_WITH_QUERY_PARAM = 'https://proctoring/awaiting-authorization?param=value';
    private const EXPECTED_ASSESSMENT_ID = 'assessmentId';
    private const EXPECTED_LOCALE = 'en-US';
    private const EXPECTED_LOCALE_PARAM_NAME = 'locale';

    public function testSuccessResponseCreationWithLocaleWithoutExtraQueryParams(): void
    {
        $subject = $this->createSubject();
        $response = $subject->create(self::EXPECTED_ASSESSMENT_ID, self::EXPECTED_LOCALE);
        $params = [];
        parse_str(parse_url($response->getTargetUrl(), PHP_URL_QUERY), $params);

        self::assertInstanceOf(RedirectResponse::class, $response);
        self::assertCount(1, $params);
        self::assertEquals(self::EXPECTED_LOCALE, $params[self::EXPECTED_LOCALE_PARAM_NAME]);
    }

    public function testSuccessResponseCreationWithLocaleWithExtraQueryParams(): void
    {
        $subject = $this->createSubject(true);
        $response = $subject->create(self::EXPECTED_ASSESSMENT_ID, self::EXPECTED_LOCALE);
        $params = [];
        parse_str(parse_url($response->getTargetUrl(), PHP_URL_QUERY), $params);

        self::assertInstanceOf(RedirectResponse::class, $response);
        self::assertNotEmpty($params);
        self::assertEquals(self::EXPECTED_LOCALE, $params[self::EXPECTED_LOCALE_PARAM_NAME]);
    }

    public function testSuccessResponseCreationWithoutLocaleWithoutExtraQueryParams(): void
    {
        $subject = $this->createSubject();
        $response = $subject->create(self::EXPECTED_ASSESSMENT_ID);
        $params = [];

        parse_str(parse_url($response->getTargetUrl(), PHP_URL_QUERY) ?? '', $params);
        self::assertInstanceOf(RedirectResponse::class, $response);
        self::assertEmpty($params);
    }

    public function testSuccessResponseCreationWithoutLocaleWithExtraQueryParams(): void
    {
        $subject = $this->createSubject(true);
        $response = $subject->create(self::EXPECTED_ASSESSMENT_ID);
        $params = [];
        parse_str(parse_url($response->getTargetUrl(), PHP_URL_QUERY), $params);

        self::assertInstanceOf(RedirectResponse::class, $response);
        self::assertNotEmpty($params);
        self::assertArrayNotHasKey(self::EXPECTED_LOCALE_PARAM_NAME, $params);
    }

    private function createSubject(
        bool $withAdditionalQueryParams = false,
    ): AssessmentAwaitingAuthorizationResponseFactoryInterface {
        return new AssessmentAwaitingAuthorizationResponseFactory(
            $withAdditionalQueryParams
                ? self::EXPECTED_AWAITING_AUTHORIZATION_URL_WITH_QUERY_PARAM
                : self::EXPECTED_AWAITING_AUTHORIZATION_URL,
            new AssessmentIdCookieResolver(),
        );
    }
}
