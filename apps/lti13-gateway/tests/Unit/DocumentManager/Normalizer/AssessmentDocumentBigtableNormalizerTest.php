<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\DocumentManager\Normalizer;

use App\DocumentManager\Document\AssessmentDocument;
use App\DocumentManager\Normalizer\AssessmentDocumentBigtableNormalizer;
use App\Entity\Acs\AcsPayload;
use App\Entity\AssessmentStatus;
use OAT\Bundle\BigtableDocumentManagerBundle\Driver\BigtableDocumentDriver;
use OAT\Bundle\DocumentManagerBundle\Driver\Data\DocumentDriverData;
use OAT\Bundle\DocumentManagerBundle\Driver\Data\DocumentDriverDataInterface;
use PHPUnit\Framework\TestCase;

class AssessmentDocumentBigtableNormalizerTest extends TestCase
{
    private const EXPECTED_BIGTABLE_COLUMN = 'assessment';
    private const EXPECTED_BIGTABLE_FAMILY = 'assessmentFamily';

    private AssessmentDocumentBigtableNormalizer $subject;

    protected function setUp(): void
    {
        $this->subject = new AssessmentDocumentBigtableNormalizer(
            self::EXPECTED_BIGTABLE_COLUMN,
            self::EXPECTED_BIGTABLE_FAMILY,
        );
    }

    public function testNormalizeDocument(): void
    {
        $assessment = new AcsPayload(
            'test-id',
            'test-resource-link',
            'test-context-id',
            'test-user-id',
            'test-tenant-id',
            1,
            'test-start-assessment-url',
            'test-session-data',
            'test-assessment-control-url',
            ['action1', 'action2'],
            AssessmentStatus::INITIAL,
        );
        $document = new AssessmentDocument($assessment, 'test-document-id');

        $documentData = $this->subject->normalizeDocument($document);
        $this->assertInstanceOf(DocumentDriverDataInterface::class, $documentData);
    }

    public function testDenormalizeDocument(): void
    {
        $expectedDocumentId = 'document_id';
        $data = [
            'id' => 'id',
            'context_id' => 'context_id',
            'user_id' => 'user_id',
            'resource_link' => 'resource_link',
            'tenant_id' => 'tenant_id',
            'start_assessment_url' => 'start_assessment_url',
            'assessment_control_url' => 'assessment_control_url',
            'session_data' => 'session_data',
            'attempt_number' => 0,
            'actions' => ['action1'],
            'assessment_status' => AssessmentStatus::INITIAL->value,
        ];

        $documentData = new DocumentDriverData($expectedDocumentId, [
            self::EXPECTED_BIGTABLE_FAMILY => [
                self::EXPECTED_BIGTABLE_COLUMN => [['value' => json_encode($data)]],
            ],
        ]);
        $denormalizedDocument = $this->subject->denormalizeDocument(
            $documentData,
            AssessmentDocument::class,
        );
        $this->assertInstanceOf(AssessmentDocument::class, $denormalizedDocument);
        $this->assertInstanceOf(AcsPayload::class, $denormalizedDocument->assessment);

        $this->assertEquals($expectedDocumentId, $denormalizedDocument->getId());
        $this->assertEquals($data['id'], $denormalizedDocument->assessment->getId());
        $this->assertEquals($data['context_id'], $denormalizedDocument->assessment->getContextId());
        $this->assertEquals($data['user_id'], $denormalizedDocument->assessment->getUserId());
        $this->assertEquals(
            $data['resource_link'],
            $denormalizedDocument->assessment->getResourceLink(),
        );
        $this->assertEquals($data['tenant_id'], $denormalizedDocument->assessment->getTenantId());
        $this->assertEquals(
            $data['start_assessment_url'],
            $denormalizedDocument->assessment->getStartAssessmentUrl(),
        );
        $this->assertEquals(
            $data['assessment_control_url'],
            $denormalizedDocument->assessment->getAssessmentControlUrl(),
        );
        $this->assertEquals(
            $data['session_data'],
            $denormalizedDocument->assessment->getSessionData(),
        );
        $this->assertEquals(
            $data['attempt_number'],
            $denormalizedDocument->assessment->getAttemptNumber(),
        );
        $this->assertEquals($data['actions'], $denormalizedDocument->assessment->getActions());
        $this->assertEquals(
            AssessmentStatus::INITIAL,
            $denormalizedDocument->assessment->getAssessmentStatus(),
        );
    }

    public function testSupportsReturnsTrueForAssessmentDocument(): void
    {
        $driverMock = $this->createMock(BigtableDocumentDriver::class);
        $this->assertTrue($this->subject->supports($driverMock, AssessmentDocument::class));
    }

    public function testSupportsReturnsFalseForNonAssessmentDocument(): void
    {
        $driverMock = $this->createMock(BigtableDocumentDriver::class);
        $this->assertFalse($this->subject->supports($driverMock, 'NonExistentClass'));
    }
}
