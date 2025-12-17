<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory\Acs;

use OAT\Library\Lti1p3Proctoring\Model\AcsControlInterface;

interface AcsControlFactoryInterface
{
    /**
     * @param string $resourceLinkId   Resource_link claim identifier
     * @param string $issuerIdentifier The issuer identifier
     * @param string $userIdentifier   The subject identifier
     * @param string $action           Name of the ACS action
     * @param int    $attemptNumber    Candidates attempt number
     * @param array  $optionalData     [
     *                                 'incident_time' => null, // DateTime string (current DateTime will be applied if none provided.
     *                                 'extra_time' => null, // Minutes to be added to the current candidates attempt. (Must be int)
     *                                 'incident_severity' => null, // Numeric parameter indicating the severity of the incident that
     *                                 triggered the request. The value MUST be in the range 0 to 1 (float).
     *                                 'reason_code' => null, // The reason for the request. (string)
     *                                 'reason_msg' => null, // The reason for the request in a human-readable form. (string)
     *                                 ]
     */
    public function create(
        string $resourceLinkId,
        string $issuerIdentifier,
        string $userIdentifier,
        string $action,
        int $attemptNumber = 1,
        array $optionalData = [],
    ): AcsControlInterface;
}
