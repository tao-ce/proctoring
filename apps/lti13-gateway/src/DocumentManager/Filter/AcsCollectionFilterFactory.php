<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\DocumentManager\Filter;

use InvalidArgumentException;
use OAT\Bundle\BigtableDocumentManagerBundle\Driver\BigtableDocumentDriver;
use OAT\Bundle\DocumentManagerBundle\Driver\DocumentDriverInterface;
use OAT\Bundle\DocumentManagerBundle\Filter\DocumentCollectionFilter;
use OAT\Bundle\DocumentManagerBundle\Filter\DocumentCollectionFilterInterface;
use OAT\Bundle\ElasticsearchDocumentManagerBundle\Driver\ElasticsearchDocumentDriver;

class AcsCollectionFilterFactory
{
    public function createForFindById(DocumentDriverInterface $driver, array $acsIds): DocumentCollectionFilterInterface
    {
        $filter = match (true) {
            $driver instanceof BigtableDocumentDriver => [
                'rowKeys' => $acsIds,
            ],
            $driver instanceof ElasticsearchDocumentDriver => [
                'query' => [
                    'terms' => [
                        '_id' => $acsIds,
                    ],
                ],
            ],
            default => throw new InvalidArgumentException(
                sprintf(
                    'Driver %s is not supported by method %s of filter %s',
                    $driver::class,
                    __FUNCTION__,
                    __CLASS__,
                ),
            ),
        };

        return new DocumentCollectionFilter($filter);
    }
}
