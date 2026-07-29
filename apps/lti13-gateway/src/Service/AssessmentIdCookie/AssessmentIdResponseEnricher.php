<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\AssessmentIdCookie;

use App\Entity\Acs\AcsPayload;
use App\FeatureFlag\AuthModeResolverService;
use App\Service\AssessmentIdCookie\Contract\AssessmentIdResponseEnricherInterface;
use App\Service\AssessmentIdCookie\Contract\AssessmentIdRequestExtractorInterface;
use App\Service\AssessmentIdCookie\Exception\AssessmentIdCookieNotProvided;
use OAT\Library\EnvironmentManagementClient\Http\AuthorizationDetailsMarkerInterface;
use OAT\Library\Lti1p3Core\Message\LtiMessage;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

readonly class AssessmentIdResponseEnricher implements AssessmentIdResponseEnricherInterface, AssessmentIdRequestExtractorInterface
{
    private const ASSESSMENT_ID_PARAMETER = 'assessment-id';

    public function __construct(private AuthModeResolverService $authModeResolverService)
    {
    }

    public function enrichResponseByAssessmentId(RedirectResponse $response, AcsPayload $assessment): Response
    {
        if (
            $this->authModeResolverService->resolve($assessment->getTenantId())
            === AuthorizationDetailsMarkerInterface::MODE_SESSION_STORAGE
        ) {
            return $this->createAutoSubmitForm($response, $assessment);
        }

        $response->headers->setCookie(
            new Cookie(
                self::ASSESSMENT_ID_PARAMETER,
                $assessment->getId(),
                secure: true,
                sameSite: Cookie::SAMESITE_NONE,
                partitioned: true,
            ),
        );
        return $response;
    }

    public function extractAssessmentId(Request $request): string
    {
        return $request->headers->get(self::ASSESSMENT_ID_PARAMETER)
            ?: (string)$request->cookies->get(self::ASSESSMENT_ID_PARAMETER)
            ?: throw new AssessmentIdCookieNotProvided();
    }

    private function createAutoSubmitForm(RedirectResponse $response, AcsPayload $assessment): Response
    {
        @[$uri, $queryString] = explode('?', $response->getTargetUrl(), 2);
        parse_str((string)$queryString, $queryParameters);
        $assessmentIdHash = sha1($assessment->getId());
        $queryParameters[self::ASSESSMENT_ID_PARAMETER] = $assessmentIdHash;
        $inputs = [];
        foreach ($queryParameters as $parameter => $value) {
            $inputs[] = sprintf('<input type="hidden" name="%s" value="%s"/>', $parameter, $value);
        }

        return new Response(
            sprintf(
                <<<'HTML'
                <form id="auth-wait" action="%s" method="GET">%s</form>
                <script>
                    window.onload=function() {
                        sessionStorage.setItem("%s", "%s");
                        document.getElementById("auth-wait").submit();
                    }
                </script>
                HTML,
                $uri,
                implode('', $inputs),
                $assessmentIdHash,
                $assessment->getId(),
            ),
        );
    }
}
