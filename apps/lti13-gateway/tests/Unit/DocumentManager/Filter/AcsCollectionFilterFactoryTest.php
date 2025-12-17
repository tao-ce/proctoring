<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\DocumentManager\Filter\AcsCollectionFilterFactory;

use App\DocumentManager\Filter\AcsCollectionFilterFactory;
use InvalidArgumentException;
use OAT\Bundle\BigtableDocumentManagerBundle\Driver\BigtableDocumentDriver;
use OAT\Bundle\DocumentManagerBundle\Driver\DocumentDriverInterface;
use OAT\Bundle\DocumentManagerBundle\Filter\DocumentCollectionFilterInterface;
use OAT\Bundle\ElasticsearchDocumentManagerBundle\Driver\ElasticsearchDocumentDriver;
use PHPUnit\Framework\TestCase;

class AcsCollectionFilterFactoryTest extends TestCase
{
    private AcsCollectionFilterFactory $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subject = new AcsCollectionFilterFactory();
    }

    public function testCreateForFindByDeliveryIdForElasticsearchDriver(): void
    {
        $filter = $this->subject->createForFindById(
            $this->createMock(ElasticsearchDocumentDriver::class),
            ['acsId'],
        );

        $this->assertInstanceOf(DocumentCollectionFilterInterface::class, $filter);
        $this->assertEquals(
            [
                'query' => [
                    'terms' => [
                        '_id' => ['acsId'],
                    ],
                ],
            ],
            $filter->getFilter(),
        );
    }

    public function testCreateForFindByDeliveryIdForBigtableDriver(): void
    {
        $filter = $this->subject->createForFindById(
            $this->createMock(BigtableDocumentDriver::class),
            ['acsId'],
        );

        $this->assertEquals(['rowKeys' => ['acsId']], $filter->getFilter());
    }

    public function testCreateForFindByDeliveryIdFailsForUnsupportedDriver(): void
    {
        $driver = $this->createMock(DocumentDriverInterface::class);
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(sprintf(
            'Driver %s is not supported by method %s of filter %s',
            $driver::class,
            'createForFindById',
            AcsCollectionFilterFactory::class,
        ));

        $this->subject->createForFindById(
            $driver,
            ['acsId'],
        );
    }
}
