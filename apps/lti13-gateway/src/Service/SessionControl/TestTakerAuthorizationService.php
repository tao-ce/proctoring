<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\SessionControl;

use App\Contracts\Service\LTI\ProctoringSettingsClaimNormalizerInterface;
use App\Contracts\Service\SessionControl\TestTakerConfigurableAuthorizationServiceInterface;
use OAT\Library\Lti1p3Core\Message\Payload\Claim\ProctoringSettingsClaim;

class TestTakerAuthorizationService implements TestTakerConfigurableAuthorizationServiceInterface
{
    private bool $automaticAuth = true;
    private ?ProctoringSettingsClaim $proctoringSettingsClaim = null;
    private ProctoringSettingsClaimNormalizerInterface $proctoringSettingsClaimConverter;

    public function __construct(
        ?bool $automaticAuth,
        ProctoringSettingsClaimNormalizerInterface $proctoringSettingsClaimConverter,
    ) {
        if (null !== $automaticAuth) {
            $this->automaticAuth = $automaticAuth;
        }

        $this->proctoringSettingsClaimConverter = $proctoringSettingsClaimConverter;
    }

    public function authorizationRequired(): bool
    {
        if (null === $this->proctoringSettingsClaim) {
            return false === $this->automaticAuth;
        }

        return $this->getAuthorizationSettingValueFromTheProctorSettings();
    }

    public function authorize(): void
    {
        // TODO: Implement authorize() method.
    }

    public function abort(): void
    {
        // TODO: Implement abort() method.
    }

    public function setProctorSettings(ProctoringSettingsClaim $proctoringSettingsClaim): void
    {
        $this->proctoringSettingsClaim = $proctoringSettingsClaim;
    }

    public function getAuthorizationSettingValueFromTheProctorSettings(): bool
    {
        if (null === $this->proctoringSettingsClaim) {
            return true;
        }

        return (bool)(
            $this->getNormalizedProctoringCustomSettings()[ProctoringSettingsClaimNormalizerInterface::REQUIRE_AUTHORIZATION]
            ?? !$this->automaticAuth
        );
    }

    public function authorizationForced(): bool
    {
        if (null === $this->proctoringSettingsClaim || !$this->getAuthorizationSettingValueFromTheProctorSettings()) {
            return false;
        }

        return (bool)(
            $this->getNormalizedProctoringCustomSettings()[ProctoringSettingsClaimNormalizerInterface::FORCE_AUTHORIZATION]
            ?? false
        );
    }

    private function getNormalizedProctoringCustomSettings(): array
    {
        return $this->proctoringSettingsClaimConverter->normalize($this->proctoringSettingsClaim);
    }
}
