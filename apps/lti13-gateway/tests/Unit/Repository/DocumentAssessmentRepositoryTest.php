<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Repository;

use App\DocumentManager\Document\AssessmentDocument;
use App\DocumentManager\Repository\DocumentDrivenAssessmentRepository;
use App\Entity\Acs\AcsPayload;
use App\Repository\DocumentAssessmentRepository;
use App\Repository\Exception\AcsRepositoryException;
use Exception;
use OAT\Bundle\DocumentManagerBundle\Document\DocumentInterface;
use OAT\Bundle\DocumentManagerBundle\Exception\DocumentNotFoundException;
use OAT\Bundle\DocumentManagerBundle\Filter\DocumentCollectionFilter;
use OAT\Bundle\DocumentManagerBundle\Manager\DocumentManagerInterface;
use App\DocumentManager\Filter\AcsCollectionFilterFactory;
use OAT\Bundle\DocumentManagerBundle\Handler\DocumentHandlerInterface;
use OAT\Bundle\DocumentManagerBundle\Connection\DocumentConnectionInterface;
use OAT\Bundle\BigtableDocumentManagerBundle\Driver\BigtableDocumentDriver;
use PHPUnit\Framework\TestCase;

class DocumentAssessmentRepositoryTest extends TestCase
{
    private DocumentDrivenAssessmentRepository $documentDrivenAssessmentRepositoryMock;
    private DocumentAssessmentRepository $subject;

    private const TENANT_ID_PREFIX = 'test-tenant';
    private const PAYLOAD_ID = '12345';

    protected function setUp(): void
    {
        parent::setUp();

        // Create a mock of the DocumentDrivenAssessmentRepository
        $this->documentDrivenAssessmentRepositoryMock = $this->createMock(DocumentDrivenAssessmentRepository::class);

        // Create an instance of the DocumentAssessmentRepository, passing in the mock repository and the tenant ID prefix
        $manager = $this->createMock(DocumentManagerInterface::class);
        $driverMock = $this->createMock(BigtableDocumentDriver::class);
        $handlerMock = $this->createMock(DocumentHandlerInterface::class);
        $connectionMock = $this->createMock(DocumentConnectionInterface::class);
        $connectionMock->method('getDriver')->willReturn($driverMock);
        $handlerMock->method('getConnection')->willReturn($connectionMock);
        $manager->method('getHandlerForClass')->willReturn($handlerMock);

        $this->subject = new DocumentAssessmentRepository(
            $this->documentDrivenAssessmentRepositoryMock,
            self::TENANT_ID_PREFIX,
            $manager,
            new AcsCollectionFilterFactory(),
        );
    }

    public function testFindReturnsNullWhenDocumentNotFoundExceptionIsThrown()
    {
        $this->documentDrivenAssessmentRepositoryMock
            ->expects($this->once())
            ->method('find')
            ->with(self::TENANT_ID_PREFIX . ':' . self::PAYLOAD_ID)
            ->willThrowException(new DocumentNotFoundException());

        // Act
        $result = $this->subject->find(self::PAYLOAD_ID);

        // Assert
        $this->assertNull($result);
    }

    public function testFindReturnsNullWhenDocumentIsNotAssessmentDocument()
    {
        $documentMock = $this->createMock(DocumentInterface::class);
        $this->documentDrivenAssessmentRepositoryMock
            ->expects($this->once())
            ->method('find')
            ->with(self::TENANT_ID_PREFIX . ':' . self::PAYLOAD_ID)
            ->willReturn($documentMock);

        // Act
        $result = $this->subject->find(self::PAYLOAD_ID);

        // Assert
        $this->assertNull($result);
    }

    public function testFindReturnsAssessmentWhenDocumentIsAssessmentDocument()
    {
        $assessmentPayloadMock = $this->createMock(AcsPayload::class);
        $document = new AssessmentDocument(
            $assessmentPayloadMock,
            self::TENANT_ID_PREFIX . ':' . self::PAYLOAD_ID,
        );
        $this->documentDrivenAssessmentRepositoryMock
            ->expects($this->once())
            ->method('find')
            ->with(self::TENANT_ID_PREFIX . ':' . self::PAYLOAD_ID)
            ->willReturn($document);

        // Act
        $result = $this->subject->find(self::PAYLOAD_ID);

        // Assert
        $this->assertSame($assessmentPayloadMock, $result);
    }

    public function testFindAllThrowsExceptionOnFailure(): void
    {
        $this->documentDrivenAssessmentRepositoryMock
            ->expects(self::once())
            ->method('findCollection')
            ->with(
                new DocumentCollectionFilter([
                    'rowKeys' => [
                        self::TENANT_ID_PREFIX . ':key1',
                        self::TENANT_ID_PREFIX . ':key2',
                        self::TENANT_ID_PREFIX . ':key3',
                    ],
                ]),
            )
            ->willThrowException(new Exception());
        $this->expectException(AcsRepositoryException::class);

        // Call findAll method with invalid keys that will trigger an exception
        $this->subject->findAll(['key1', 'key2', 'key3']);
    }

    public function testSaveThrowsAcsRepositoryExceptionOnFailure(): void
    {
        $acsPayloadMock = $this->createMock(AcsPayload::class);
        $acsPayloadMock->method('getId')->willReturn('1');

        $exceptionMessage = 'Failed to store the document';
        $exception = new Exception($exceptionMessage);

        $this->documentDrivenAssessmentRepositoryMock
            ->expects(self::once())
            ->method('save')
            ->willThrowException($exception);

        $this->expectException(AcsRepositoryException::class);
        $this->expectExceptionMessage("Cannot store ACS payload: $exceptionMessage");

        $this->subject->save($acsPayloadMock);
    }
}
