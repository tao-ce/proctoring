<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Validator\LTI;

use App\Validator\AbstractLtiRequestValidator;
use App\Validator\Constraint\ArrayKeyExists;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints\Collection;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Optional;
use Symfony\Component\Validator\Constraints\Positive;
use Symfony\Component\Validator\Constraints\Type;
use Symfony\Component\Validator\Constraints\Url;

class LTIMembershipRequestValidator extends AbstractLtiRequestValidator
{
    public const URL_REPLACEMENT_PATTERN = '{context-id}';

    protected function getRequestData(): array
    {
        return array_merge(
            [
                'custom_context' => $this->request->query->get('custom_context'),
                'role' => $this->request->query->get('role'),
                'limit' => $this->request->query->getInt('limit') ?: null,
            ],
            $this->getLtiMessagePayloadData(),
        );
    }

    protected function getLtiMessagePayloadData(): array
    {
        $ltiMessagePayload = $this->getLtiMessagePayload();

        if (null === $ltiMessagePayload) {
            return [];
        }

        /** @var string $membershipUrl */
        $membershipUrl = $ltiMessagePayload->getNrps()->getContextMembershipsUrl() ?? '';

        if (null !== $this->request->query->get('custom_context')) {
            /** @var string $membershipUrl */
            $membershipUrl = $ltiMessagePayload->getCustom()['groups.nrpsUrlPattern'] ?? '';
            $groupId = $this->request->query->get('custom_context', '');
            $membershipUrl = str_replace(self::URL_REPLACEMENT_PATTERN, $groupId, $membershipUrl);
        }

        return [
            'membership_url' => $membershipUrl,
        ];
    }

    protected function getRequestValidationConstraint(): Constraint
    {
        $tokenValidationRules = $this->getLtiMessagePayload() ? $this->getLtiMessagePayloadValidationRules() : [];

        return new Collection(
            array_merge(
                [
                    'custom_context' => [
                        new Optional(
                            [
                                new Type(['type' => 'string']),
                                new ArrayKeyExists(
                                    [
                                        'keysArray' => $this->getValidGroupIds(),
                                        'message' => 'Selected custom_context is not allowed.',
                                    ],
                                ),
                            ],
                        ),
                    ],
                    'role' => [new Optional([new Type(['type' => 'string'])])],
                    'limit' => [new Optional([new Type(['type' => 'int']), new Positive()])],
                ],
                $tokenValidationRules,
            ),
        );
    }

    protected function getLtiMessagePayloadValidationRules(): array
    {
        return [
            'membership_url' => [new NotBlank(['message' => 'NRPS url is missing or empty.']), new Url()],
        ];
    }

    private function getValidGroupIds(): array
    {
        $ltiMessagePayload = $this->getLtiMessagePayload();

        if (null === $ltiMessagePayload) {
            return [];
        }

        $customClaim = $ltiMessagePayload->getCustom();

        if (
            !is_array($customClaim)
            || !array_key_exists('groups.allContexts', $customClaim)
            || !is_array($customClaim['groups.allContexts'])
        ) {
            return [];
        }

        $groupsArray = $customClaim['groups.allContexts'];

        return array_column($groupsArray, 'id', 'id');
    }
}
