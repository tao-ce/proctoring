<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory\Assessment;

use App\Entity\Acs\AcsPayload;
use App\Factory\Assessment\Contract\AssessmentAwaitingAuthorizationResponseFactoryInterface;
use App\Service\AssessmentIdCookie\Contract\AssessmentIdResponseEnricherInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

class AssessmentAwaitingAuthorizationResponseFactory implements AssessmentAwaitingAuthorizationResponseFactoryInterface
{
    private const LOCALE_PARAM_NAME = 'locale';

    public function __construct(
        private readonly string $proctoringAwaitAuthorizationUrl,
        private readonly AssessmentIdResponseEnricherInterface $assessmentIdCookieEnricher,
    ) {
    }

    public function create(AcsPayload $assessment, ?string $locale = null): Response
    {
        return $this->assessmentIdCookieEnricher->enrichResponseByAssessmentId(
            new RedirectResponse($this->buildRedirectUrlWithLocale($locale)),
            $assessment,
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
