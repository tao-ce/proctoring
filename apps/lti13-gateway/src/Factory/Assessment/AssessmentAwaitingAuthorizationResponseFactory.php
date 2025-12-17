<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory\Assessment;

use App\Factory\Assessment\Contract\AssessmentAwaitingAuthorizationResponseFactoryInterface;
use App\Service\AssessmentIdCookie\Contract\AssessmentIdCookieEnricherInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

class AssessmentAwaitingAuthorizationResponseFactory implements AssessmentAwaitingAuthorizationResponseFactoryInterface
{
    private const LOCALE_PARAM_NAME = 'locale';

    public function __construct(
        private readonly string $proctoringAwaitAuthorizationUrl,
        private readonly AssessmentIdCookieEnricherInterface $assessmentIdCookieEnricher,
    ) {
    }

    public function create(string $assessmentId, ?string $locale = null): Response
    {
        return $this->assessmentIdCookieEnricher->enrichResponseByAssessmentId(
            new RedirectResponse($this->buildRedirectUrlWithLocale($locale)),
            $assessmentId,
        );
    }

    private function buildRedirectUrlWithLocale(?string $locale): string
    {
        if (null === $locale) {
            return $this->proctoringAwaitAuthorizationUrl;
        }

        return sprintf(
            '%s%s%s=%s',
            $this->proctoringAwaitAuthorizationUrl,
            str_contains($this->proctoringAwaitAuthorizationUrl, '?') ? '&' : '?',
            self::LOCALE_PARAM_NAME,
            $locale,
        );
    }
}
