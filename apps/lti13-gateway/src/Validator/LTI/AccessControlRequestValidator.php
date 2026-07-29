<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Validator\LTI;

use App\Service\SessionControl\AcsActionMapperInterface;
use App\Validator\AbstractRequestValidator;
use OAT\Library\Lti1p3Proctoring\Model\AcsControlInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints\All;
use Symfony\Component\Validator\Constraints\Choice;
use Symfony\Component\Validator\Constraints\Collection;
use Symfony\Component\Validator\Constraints\DateTime;
use Symfony\Component\Validator\Constraints\Optional;
use Symfony\Component\Validator\Constraints\Range;
use Symfony\Component\Validator\Constraints\Required;
use Symfony\Component\Validator\Constraints\Type;

class AccessControlRequestValidator extends AbstractRequestValidator
{
    protected function getRequestData(): array
    {
        $requestData = $this->request->request->all();
        $data = [];

        /** @var array $item */
        foreach ($requestData as $item) {
            $formattedItem = array_filter(
                [
                    'resource_link_id' => $item['resource_link_id'] ?? '',
                    'delivery_execution_id' => $item['delivery_execution_id'] ?? '',
                    'sub' => $item['sub'] ?? '',
                    'action' => $item['action'] ?? '',
                    'incident_time' => $item['incident_time'] ?? '',
                    'incident_severity' => (float)($item['incident_severity'] ?? 0.0),
                    'reason_code' => $item['reason_code'] ?? '',
                    'reason_msg' => $item['reason_msg'] ?? '',
                ],
            );

            if (isset($item['extra_time'])) {
                $formattedItem['extra_time'] = (int)$item['extra_time'];
            }

            if (count($formattedItem) > 0) {
                $data[] = $formattedItem;
            }
        }

        return $data;
    }

    protected function getRequestValidationConstraint(): Constraint
    {
        return new All(
            [
                'constraints' => new Collection(
                    [
                        'resource_link_id' => [new Optional([new Type(['type' => 'string'])])],
                        'delivery_execution_id' => [new Required([new Type(['type' => 'string'])])],
                        'sub' => [new Required([new Type(['type' => 'string'])])],
                        'action' => [
                            new Required(
                                [
                                    new Choice(
                                        [
                                            'choices' => array_merge(
                                                AcsControlInterface::SUPPORTED_ACTIONS,
                                                AcsActionMapperInterface::SUPPORTED_ACTIONS,
                                            ),
                                            'message' => 'This action is not valid.',
                                        ],
                                    ),
                                ],
                            ),
                        ],
                        'incident_time' => [new Optional([new DateTime('Y-m-d\TH:i:s.uP')])],
                        'extra_time' => [new Optional([new Type(['type' => 'int'])])],
                        'incident_severity' => [
                            new Optional(
                                [new Type(['type' => 'float']), new Range(['min' => 0, 'max' => '1'])],
                            ),
                        ],
                        'reason_code' => [new Optional([new Type(['type' => 'string'])])],
                        'reason_msg' => [new Optional([new Type(['type' => 'string'])])],
                    ],
                ),
            ],
        );
    }
}
