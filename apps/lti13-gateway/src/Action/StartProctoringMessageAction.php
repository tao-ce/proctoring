<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action;

use App\Exception\DisabledFeatureFlagException;
use App\FeatureFlag\FeatureFlagServiceInterface;
use App\Service\SessionControl\SessionControlServiceInterface;
use App\Service\SessionControl\StartProctoringServiceInterface;
use OAT\Library\Lti1p3Core\Exception\LtiException;
use OAT\Library\Lti1p3Core\Exception\LtiExceptionInterface;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use OAT\Library\Lti1p3Core\Role\RoleInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class StartProctoringMessageAction
{
    public function __construct(
        private readonly StartProctoringServiceInterface $startProctoringService,
        private readonly FeatureFlagServiceInterface $featuresFlagService,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * @throws LtiExceptionInterface
     * @throws Throwable
     */
    public function __invoke(
        Request $request,
        LtiMessagePayloadInterface $ltiMessagePayload,
        string $tenantId,
    ): Response {
        if (!$this->featuresFlagService->isEnabled($tenantId, SessionControlServiceInterface::ACS_FEATURE_NAME)) {
            $this->logger->error(sprintf('ACS feature is disabled for tenant: %s', $tenantId));
            throw new DisabledFeatureFlagException();
        }

        $context = $ltiMessagePayload->getContext();
        if (null === $context || '' === trim($context->getIdentifier())) {
            $this->logger->error(sprintf('This tool requires the context claim, tenant: %s', $tenantId));
            throw new LtiException('This tool requires the context claim.');
        }
        /** @var RoleInterface $role */
        foreach ($ltiMessagePayload->getValidatedRoleCollection()->all() as $role) {
            if (preg_match(
                sprintf('/^(?:%s)?[\/#]?Learner/', preg_quote(RoleInterface::NAMESPACE_CONTEXT, '/')),
                $role->getName(),
            )) {
                return $this->startProctoringService->start(
                    $ltiMessagePayload,
                    $tenantId,
                );
            }
        }
        throw new LtiException(
            'This tool requires the `http://purl.imsglobal.org/vocab/lis/v2/membership#Learner` role.',
        );
    }
}
