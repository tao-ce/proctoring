<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action\Assessment;

use App\Model\ProctorActionMetadata;
use App\Service\SessionControl\Assessment\Contract\AuthorizeAssessmentServiceInterface;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class AuthorizeAction
{
    private const ASSESSMENT_IDENTIFIERS_KEY = 'assessmentIds';

    public function __construct(
        private readonly AuthorizeAssessmentServiceInterface $authorizeAssessmentService,
    ) {
    }

    public function __invoke(Request $request, LtiMessagePayloadInterface $ltiMessagePayload): JsonResponse
    {
        $metadata = $this->getProctorActionMeta($request, $ltiMessagePayload);

        $assessmentIds = $request->toArray()[self::ASSESSMENT_IDENTIFIERS_KEY]
            ?? throw new BadRequestException('Assessment identifiers for authorization not provided');
        $notFound = $this->authorizeAssessmentService->authorizeBulk($assessmentIds, $metadata);

        return new JsonResponse(['success' => true, 'notFound' => $notFound]);
    }

    private function getProctorActionMeta(Request $request, LtiMessagePayloadInterface $ltiMessagePayload): ProctorActionMetadata
    {
        $metadata = new ProctorActionMetadata();

        $userIdentity = $ltiMessagePayload->getUserIdentity();
        if ($userIdentity) {
            $metadata->setProctorName($userIdentity->getGivenName() ?? '');
        }

        // `sub` claim is an empty string in the UserIdentity for some reason, so we need to get it from the ltiClaims
        $ltiClaims = $ltiMessagePayload->getClaim('ltiClaims');
        if ($ltiClaims) {
            $metadata->setProctorId($ltiClaims['sub'] ?? '');
        }

        $ip = $request->getClientIp();
        if ($ip) {
            $metadata->setIp($ip);
        }

        $metadata->setUserAgent($request->headers->get('User-Agent', ''));

        return $metadata;
    }
}
