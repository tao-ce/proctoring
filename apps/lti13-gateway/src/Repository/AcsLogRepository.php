<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023-2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository;

use App\Repository\Contract\AcsLogRepositoryInterface;
use App\Repository\Contract\AcsLogSearchCriteriaInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class AcsLogRepository implements AcsLogRepositoryInterface
{
    private const DEFAULT_TIMEOUT = 7200;
    private const SEARCH_URI = '/api/v1/search/proctoringAcsLog';

    public function __construct(
        private readonly HttpClientInterface $client,
        private readonly string $dynamicApiUrl,
    ) {
    }

    public function find(AcsLogSearchCriteriaInterface $searchCriteria): array
    {
        $response = $this->client->request('POST', $this->dynamicApiUrl . self::SEARCH_URI, [
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'Authorization' => $searchCriteria->getJwt(),
            ],
            'timeout' => self::DEFAULT_TIMEOUT,
            'body' => json_encode(
                [
                    'pageSize' => $searchCriteria->getPagination()->getPageSize(),
                    'pageNumber' => $searchCriteria->getPagination()->getPageNumber(),
                    'sort' => [
                        [
                            'type' => $searchCriteria->getPagination()->getSortOrder(),
                            'field' => 'incidentTime',
                        ],
                    ],
                    'response' => [
                        'fields' => [
                            'actor',
                            'userAgent',
                            'ip',
                            'login',
                            'name',
                            'deliveryExecutionId',
                            'itemId',
                            'testTaker',
                            'deliveryId',
                            'status',
                            'action',
                            'actionStatus',
                            'incidentTime',
                            'attemptNumber',
                            'issuerIdentifier',
                            'extraTime',
                            'incidentSeverity',
                            'reasonCode',
                            'reasonMessage',
                            'resourceLink',
                        ],
                        'flatResponse' => true,
                    ],
                    'filters' => [
                        [
                            'type' => 'terms',
                            'values' => [$searchCriteria->getAssessmentId()],
                            'field' => 'deliveryExecutionId',
                        ],
                    ],
                ],
            ),
        ]);

        return json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR);
    }
}
