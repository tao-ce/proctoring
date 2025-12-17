<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action;

use OAT\Library\EnvironmentManagementClient\Repository\ConfigurationRepositoryInterface;
use OAT\Library\Lti1p3Core\Registration\RegistrationInterface;
use OAT\Library\Lti1p3Core\Registration\RegistrationRepositoryInterface;

trait LtiActionTrait
{
    private readonly RegistrationRepositoryInterface $registrationRepository;
    private readonly ConfigurationRepositoryInterface $configurationRepository;

    private function getRegistration(string $tenantId): RegistrationInterface
    {
        $registrationId = $this->configurationRepository->find($tenantId, 'proctoring.registration_id');

        return $this->registrationRepository->find($registrationId->getStringValue());
    }
}
