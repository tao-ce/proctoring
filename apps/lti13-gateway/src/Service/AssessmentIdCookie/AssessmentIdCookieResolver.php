<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\AssessmentIdCookie;

use App\Service\AssessmentIdCookie\Contract\AssessmentIdCookieEnricherInterface;
use App\Service\AssessmentIdCookie\Contract\AssessmentIdCookieExtractorInterface;
use App\Service\AssessmentIdCookie\Exception\AssessmentIdCookieNotProvided;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class AssessmentIdCookieResolver implements AssessmentIdCookieEnricherInterface, AssessmentIdCookieExtractorInterface
{
    private const ASSESSMENT_ID_COOKIE_NAME = 'assessment-id';

    public function enrichResponseByAssessmentId(Response $response, string $id): Response
    {
        $response->headers->setCookie(
            new Cookie(
                self::ASSESSMENT_ID_COOKIE_NAME,
                $id,
                secure: true,
                sameSite: Cookie::SAMESITE_NONE,
            ),
        );

        return $response;
    }

    public function extractAssessmentId(Request $request): string
    {
        return (string)($request->cookies->get(self::ASSESSMENT_ID_COOKIE_NAME)
            ?? throw new AssessmentIdCookieNotProvided());
    }
}
