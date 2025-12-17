<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory\Acs;

use Carbon\Carbon;
use OAT\Library\Lti1p3Core\Resource\LtiResourceLink\LtiResourceLink;
use OAT\Library\Lti1p3Proctoring\Model\AcsControl;
use OAT\Library\Lti1p3Proctoring\Model\AcsControlInterface;

class AcsControlFactory implements AcsControlFactoryInterface
{
    public function create(
        string $resourceLinkId,
        string $issuerIdentifier,
        string $userIdentifier,
        string $action,
        int $attemptNumber = 1,
        array $optionalData = [],
    ): AcsControlInterface {
        $resourceLink = new LtiResourceLink($resourceLinkId);
        /** @var string|null $dateTimeString */
        $dateTimeString = $optionalData['incident_time'] ?? null;
        $incidentTime = $dateTimeString ? new Carbon($dateTimeString) : new Carbon();
        /** @var int|null $extraTime */
        $extraTime = $optionalData['extra_time'] ?? null;
        /** @var float|null $incidentSeverity */
        $incidentSeverity = $optionalData['incident_severity'] ?? null;
        /** @var string|null $reasonCode */
        $reasonCode = $optionalData['reason_code'] ?? null;
        /** @var string|null $reasonMessage */
        $reasonMessage = $optionalData['reason_msg'] ?? null;

        return new AcsControl(
            $resourceLink,
            $userIdentifier,
            $action,
            $incidentTime,
            $attemptNumber,
            $issuerIdentifier,
            $extraTime,
            $incidentSeverity,
            $reasonCode,
            $reasonMessage,
        );
    }
}
