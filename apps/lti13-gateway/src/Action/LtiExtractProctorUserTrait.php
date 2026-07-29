<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action;

use App\Model\ProctorUser;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use OAT\Library\Lti1p3Core\Message\Payload\MessagePayloadInterface;

trait LtiExtractProctorUserTrait
{
    private function extractProctorUser(LtiMessagePayloadInterface $ltiMessagePayload): ProctorUser
    {
        $proctorUser = new ProctorUser();
        $ltiClaims = $ltiMessagePayload->getClaim('ltiClaims');

        if (!$ltiClaims || !is_array($ltiClaims)) {
            return $proctorUser;
        }

        return (new ProctorUser())
            ->setId($ltiClaims[MessagePayloadInterface::CLAIM_SUB] ?? null)
            ->setName($ltiClaims[MessagePayloadInterface::CLAIM_USER_NAME] ?? null)
            ->setGivenName($ltiClaims[MessagePayloadInterface::CLAIM_USER_GIVEN_NAME] ?? null)
            ->setFamilyName($ltiClaims[MessagePayloadInterface::CLAIM_USER_FAMILY_NAME] ?? null)
            ->setMiddleName($ltiClaims[MessagePayloadInterface::CLAIM_USER_MIDDLE_NAME] ?? null)
            ->setEmail($ltiClaims[MessagePayloadInterface::CLAIM_USER_EMAIL] ?? null)
            ->setPicture($ltiClaims[MessagePayloadInterface::CLAIM_USER_PICTURE] ?? null)
            ->setLocale($ltiClaims[MessagePayloadInterface::CLAIM_USER_LOCALE] ?? null);
    }
}
