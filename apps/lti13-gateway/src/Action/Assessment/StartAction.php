<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action\Assessment;

use App\Service\AssessmentIdCookie\Contract\AssessmentIdRequestExtractorInterface;
use App\Service\AssessmentIdCookie\Exception\AssessmentIdCookieNotProvided;
use App\Service\SessionControl\Assessment\Contract\StartAuthorizedAssessmentServiceInterface;
use App\Service\SessionControl\Assessment\Exception\AssessmentNotAuthorized;
use App\Service\SessionControl\Assessment\Exception\AuthorizedAssessmentNotFound;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class StartAction
{
    public function __construct(
        private readonly StartAuthorizedAssessmentServiceInterface $startAuthorizedAssessmentService,
        private readonly LoggerInterface $logger,
        private readonly AssessmentIdRequestExtractorInterface $assessmentIdCookieExtractor,
    ) {
    }

    public function __invoke(Request $request): Response
    {
        try {
            $assessmentId = $this->assessmentIdCookieExtractor->extractAssessmentId($request);
            $startMessage = $this->startAuthorizedAssessmentService->start($assessmentId);

            return new Response($startMessage->toHtmlRedirectForm(false));
        } catch (AssessmentNotAuthorized | AuthorizedAssessmentNotFound $e) {
            return new Response(null, Response::HTTP_NO_CONTENT);
        } catch (AssessmentIdCookieNotProvided $e) {
            $this->logger->error('Required cookie with assessment id not provided');
            throw new AccessDeniedHttpException('Access denied', $e);
        }
    }
}
