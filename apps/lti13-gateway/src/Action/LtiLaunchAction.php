<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action;

use App\Exception\InvalidContextIdException;
use App\Exception\InvalidCustomClaimException;
use OAT\Bundle\EnvironmentManagementClientBundle\Http\ResponseHelper;
use OAT\Library\EnvironmentManagementClient\Repository\ConfigurationRepositoryInterface;
use OAT\Library\Lti1p3Core\Exception\LtiException;
use OAT\Library\Lti1p3Core\Message\Payload\LtiMessagePayloadInterface;
use OAT\Library\Lti1p3Core\Message\Payload\MessagePayloadInterface;
use OAT\Library\Lti1p3Core\Registration\RegistrationRepositoryInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class LtiLaunchAction
{
    use LtiActionTrait;

    public function __construct(
        private readonly ParameterBagInterface $parameterBag,
        private readonly RegistrationRepositoryInterface $registrationRepository,
        private readonly ConfigurationRepositoryInterface $configurationRepository,
        private readonly ResponseHelper $responseHelper,
    ) {
    }

    /**
     * @throws InvalidContextIdException
     * @throws InvalidCustomClaimException
     * @throws LtiException
     */
    public function __invoke(
        Request $request,
        LtiMessagePayloadInterface $ltiMessagePayload,
        string $tenantId,
    ): RedirectResponse {
        $this->verifyCustomClaim($ltiMessagePayload);
        $this->verifyProctoringLaunchMandatoryClaims($ltiMessagePayload);

        $context = $ltiMessagePayload->getContext()->getIdentifier();
        $proctoringFrontendUrl = (string)$this->parameterBag->get('proctoring.frontend.url');
        $clientId = $ltiMessagePayload->getMandatoryClaim(MessagePayloadInterface::CLAIM_AUD);
        $refreshTokenId = $tenantId . '_' . $context;
        $redirectResponse = new RedirectResponse(
            sprintf(
                '%s?%s',
                $proctoringFrontendUrl,
                http_build_query(['tenantId' => rawurlencode($tenantId), 'context' => rawurlencode($context)]),
            ),
        );


        $path = parse_url($proctoringFrontendUrl, PHP_URL_PATH);
        $cookieDomain = !empty($path)
            ? parse_url($proctoringFrontendUrl, PHP_URL_HOST)
            : substr($proctoringFrontendUrl, strpos($proctoringFrontendUrl, '.') + 1);

        $response = $this->responseHelper->withAuthorizationDetailsMarker(
            new Response(),
            $clientId[0],
            $refreshTokenId,
            null,
            null,
            $cookieDomain,
            $request->request->get('id_token'),
        );

        $redirectResponse->headers->add(
            $response->headers->allPreserveCase(),
        );

        return $redirectResponse;
    }

    /**
     * @throws InvalidContextIdException
     */
    private function verifyProctoringLaunchMandatoryClaims(LtiMessagePayloadInterface $payload): void
    {
        $context = $payload->getContext();
        if (null === $context || '' === trim($context->getIdentifier())) {
            throw new InvalidContextIdException('lti.error.no_context_id');
        }
    }

    /**
     * @throws InvalidCustomClaimException
     */
    private function verifyCustomClaim(LtiMessagePayloadInterface $payload): void
    {
        $customClaim = $payload->getClaim(LtiMessagePayloadInterface::CLAIM_LTI_CUSTOM);

        if (null == $customClaim) {
            return;
        }

        if (array_key_exists('groups.allowDisplayAll', $customClaim) && !is_bool($customClaim['groups.allowDisplayAll'])) {
            throw new InvalidCustomClaimException('lti.error.invalid_allow_display_all_type');
        }

        if (
            array_key_exists('groups.allowDisplayAll', $customClaim)
            && $customClaim['groups.allowDisplayAll']
            && array_key_exists('groups.allContexts', $customClaim)
            && is_array($customClaim['groups.allContexts'])
            && 0 === count($customClaim['groups.allContexts'])
        ) {
            throw new InvalidCustomClaimException('lti.error.no_all_contexts_elements');
        }

        if (
            array_key_exists('groups.allContexts', $customClaim)
            && !is_array($customClaim['groups.allContexts'])
        ) {
            throw new InvalidCustomClaimException('lti.error.invalid_all_contexts');
        }

        if (
            array_key_exists('groups.allContexts', $customClaim)
            && is_array($customClaim['groups.allContexts'])
            && array_key_exists('groups.allContexts', $customClaim)
        ) {
            foreach ($customClaim['groups.allContexts'] as $context) {
                if (
                    !is_array($context)
                    || !array_key_exists('id', $context)
                    || !$context['id']
                    || !array_key_exists('label', $context)
                    || !$context['label']
                    || !is_string($context['id'])
                    || !is_string($context['label'])
                ) {
                    throw new InvalidCustomClaimException('lti.error.invalid_all_contexts');
                }
            }
        }

        if (
            array_key_exists('filter.byUserId', $customClaim)
            && (!is_string($customClaim['filter.byUserId']) || empty($customClaim['filter.byUserId']))
        ) {
            throw new InvalidCustomClaimException('lti.error.invalid_filter_byUserId');
        }
    }
}
