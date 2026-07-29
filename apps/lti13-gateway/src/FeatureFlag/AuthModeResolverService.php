<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\FeatureFlag;

use OAT\Library\EnvironmentManagementClient\Exception\ConfigurationNotFoundException;
use OAT\Library\EnvironmentManagementClient\Http\AuthorizationDetailsMarkerInterface;
use OAT\Library\EnvironmentManagementClient\Repository\ConfigurationRepositoryInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\RequestStack;

class AuthModeResolverService
{
    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly ParameterBagInterface $parameterBag,
        private readonly ConfigurationRepositoryInterface $configurationRepository,
    ) {
    }

    public function resolve(string $tenantId): string
    {
        // Required for backwards compatibility with infrastructure, which hosts back-end and front-end services on separate domains
        if (
            $this->requestStack->getMainRequest()?->getHost()
            !== parse_url((string)$this->parameterBag->get('proctoring.frontend.url'), PHP_URL_HOST)
        ) {
            return AuthorizationDetailsMarkerInterface::MODE_COOKIE;
        }
        $mode = null;
        try {
            $mode = $this->configurationRepository
                ->find($tenantId, 'AUTH_MODE')?->getStringValue();
        } catch (ConfigurationNotFoundException) {
        }
        return $mode ?: AuthorizationDetailsMarkerInterface::MODE_COOKIE;
    }
}
