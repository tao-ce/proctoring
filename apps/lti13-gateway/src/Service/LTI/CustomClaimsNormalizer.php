<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\LTI;

use App\Contracts\Service\LTI\CustomClaimsNormalizerInterface;
use App\Service\SessionControl\AcsActionMapperInterface;
use OAT\Library\Lti1p3Proctoring\Model\AcsControlInterface;
use Psr\Log\LoggerInterface;

class CustomClaimsNormalizer implements CustomClaimsNormalizerInterface
{
    private LoggerInterface $logger;
    private AcsActionMapperInterface $acsActionMapper;

    public function __construct(LoggerInterface $logger, AcsActionMapperInterface $acsActionMapper)
    {
        $this->logger = $logger;
        $this->acsActionMapper = $acsActionMapper;
    }

    public function normalize(array $customClaim): array
    {
        if (isset($customClaim[self::GROUPS_ALL_CONTEXTS])) {
            $customClaim = $this->normalizeAllContextsClaim($customClaim);
        }
        if (isset($customClaim[self::PROCTOR_ACTIONS])) {
            $customClaim = $this->normalizeProctorActionsClaim($customClaim);
        }
        if (isset($customClaim[self::USER_ID_FILTER])) {
            $customClaim = $this->normalizeUserIdFilterClaim($customClaim);
        }

        return $customClaim;
    }

    private function normalizeAllContextsClaim(array $customClaim): array
    {
        $contextsStr = $customClaim[self::GROUPS_ALL_CONTEXTS];
        unset($customClaim[self::GROUPS_ALL_CONTEXTS]);

        if (!is_string($contextsStr)) {
            $this->logger->notice(
                sprintf('%s claim value must be a string', self::GROUPS_ALL_CONTEXTS),
                [self::GROUPS_ALL_CONTEXTS => $contextsStr],
            );

            return $customClaim;
        }

        $contexts = $this->decodeClaimValueToArray($contextsStr, self::GROUPS_ALL_CONTEXTS);
        $contexts = $this->deleteInvalidGroupsContexts($contexts);

        if (count($contexts) > 0) {
            $customClaim[self::GROUPS_ALL_CONTEXTS] = $contexts;
        }

        return $customClaim;
    }

    private function normalizeProctorActionsClaim(array $customClaim): array
    {
        $actionsString = $customClaim[self::PROCTOR_ACTIONS];
        unset($customClaim[self::PROCTOR_ACTIONS]);

        if (!is_string($actionsString)) {
            $this->logger->notice(
                sprintf('%s claim value must be a string', self::PROCTOR_ACTIONS),
                [self::PROCTOR_ACTIONS => $actionsString],
            );

            return $customClaim;
        }

        $actions = $this->decodeClaimValueToArray($actionsString, self::PROCTOR_ACTIONS);
        $actions = $this->deleteUnsupportedProctorActions($actions);

        if (count($actions) > 0) {
            $customClaim[self::PROCTOR_ACTIONS] = $actions;
        }

        return $customClaim;
    }

    private function normalizeUserIdFilterClaim(array $customClaim): array
    {
        $userIdString = $customClaim[self::USER_ID_FILTER];
        unset($customClaim[self::USER_ID_FILTER]);

        if (!is_string($userIdString) || empty($userIdString)) {
            $this->logger->notice(
                sprintf('%s claim value must be a non empty string', self::USER_ID_FILTER),
                [self::USER_ID_FILTER => $userIdString],
            );

            return $customClaim;
        }

        $customClaim[self::USER_ID_FILTER] = $userIdString;

        return $customClaim;
    }

    private function decodeClaimValueToArray(string $value, string $name = ''): array
    {
        /** @var string|array|object|bool|int $decodedValue */
        $decodedValue = json_decode($value, true);

        if (JSON_ERROR_NONE !== json_last_error() || !is_array($decodedValue)) {
            $this->logger->notice(
                sprintf('%s claim value must be a valid JSON encoded array', $name),
                [$name => $decodedValue],
            );

            return [];
        }

        return $decodedValue;
    }

    private function deleteInvalidGroupsContexts(array $contexts): array
    {
        $validatedContexts = [];
        foreach ($contexts as $context) {
            if (!is_array($context) || !$this->isValidContext($context)) {
                $this->logger->notice('Invalid group context provided.', ['context' => $context]);
                continue;
            }
            $validatedContexts[] = $context;
        }

        if (0 === count($validatedContexts)) {
            $this->logger->notice('No valid group contexts provided.', ['groups.allContexts' => $contexts]);
        }

        return $validatedContexts;
    }

    private function deleteUnsupportedProctorActions(array $actions): array
    {
        $validActions = [];
        $supportedActions = array_merge(AcsControlInterface::SUPPORTED_ACTIONS, AcsActionMapperInterface::SUPPORTED_ACTIONS);

        /** @var string $action */
        foreach ($actions as $action) {
            if (!in_array($action, $supportedActions)) {
                continue;
            }
            $validActions[] = $this->acsActionMapper->toProctoringAction($action);
        }

        return $validActions;
    }

    private function isValidContext(array $context): bool
    {
        return !empty($context['id']);
    }
}
