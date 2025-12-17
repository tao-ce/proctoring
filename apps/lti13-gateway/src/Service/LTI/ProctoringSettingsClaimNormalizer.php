<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\LTI;

use App\Contracts\Service\LTI\ProctoringSettingsClaimNormalizerInterface;
use OAT\Library\Lti1p3Core\Message\Payload\Claim\ProctoringSettingsClaim;
use Psr\Log\LoggerInterface;

class ProctoringSettingsClaimNormalizer implements ProctoringSettingsClaimNormalizerInterface
{
    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    public function normalize(ProctoringSettingsClaim $proctoringSettingsClaim): array
    {
        $data = $proctoringSettingsClaim->getData();

        if (null === $data) {
            return [];
        }

        return $this->convertDataToArray($data);
    }

    private function convertDataToArray(string $data): array
    {
        /** @var string|array|object|bool|int $decodedContexts */
        $decodedData = json_decode($data, true);
        if (JSON_ERROR_NONE !== json_last_error() || !is_array($decodedData)) {
            $this->logger->error(
                sprintf('%s claim value must be a valid JSON encoded array', 'Proctoring_settings'),
                ['Proctoring_settings' => $data],
            );

            return [];
        }

        return $decodedData;
    }
}
