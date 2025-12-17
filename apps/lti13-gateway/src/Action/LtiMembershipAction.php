<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action;

use App\Exception\InvalidNrpsCallException;
use App\Validator\LTI\LTIMembershipRequestValidator;
use OAT\Library\EnvironmentManagementClient\Repository\ConfigurationRepositoryInterface;
use OAT\Library\EnvironmentManagementLtiClient\Client\LtiNrpsClientInterface;
use OAT\Library\EnvironmentManagementLtiClient\Exception\LtiNrpsClientException;
use OAT\Library\Lti1p3Core\Exception\LtiException;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use OAT\Library\Lti1p3Core\Registration\RegistrationRepositoryInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Class LtiMembershipAction
 * Returns cached memberships from the remote platform.
 */
class LtiMembershipAction
{
    use LtiActionTrait;

    public function __construct(
        private readonly LtiNrpsClientInterface $ltiNrpsClient,
        private readonly ParameterBagInterface $parameterBag,
        private readonly LTIMembershipRequestValidator $validator,
        private readonly RegistrationRepositoryInterface $registrationRepository,
        private readonly ConfigurationRepositoryInterface $configurationRepository,
    ) {
    }

    /**
     * @throws InvalidNrpsCallException
     * @throws LtiException
     */
    public function __invoke(
        Request $request,
        LtiMessagePayloadInterface $ltiMessagePayload,
        string $tenantId,
    ): Response {
        $this->validator->setLtiMessagePayload($ltiMessagePayload);

        $this->validator->validate();

        $registration = $this->getRegistration($tenantId);

        try {
            $membership = $this->ltiNrpsClient->getContextMembership(
                $registration->getIdentifier(),
                (string)$this->validator->getValidatedRequestParameter('membership_url', ''),
                (string)$this->validator->getValidatedRequestParameter('role', ''),
                (int)$this->validator->getValidatedRequestParameter('limit', 0),
            );
        } catch (LtiNrpsClientException $exception) {
            throw new InvalidNrpsCallException('nrps.error.default', (int)$exception->getCode(), $exception);
        }

        $jsonResponse = new JsonResponse(
            $membership,
            Response::HTTP_OK,
            $membership->getRelationLinkUrl() ? ['Link' => $membership->getRelationLinkUrl()] : [],
        );

        $ttl = (int)$this->parameterBag->get('memberships.ttl');
        $jsonResponse->setSharedMaxAge($ttl);

        return $jsonResponse;
    }
}
