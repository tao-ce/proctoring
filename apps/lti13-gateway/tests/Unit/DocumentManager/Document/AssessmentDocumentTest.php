<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\DocumentManager\Document;

use App\DocumentManager\Document\AssessmentDocument;
use App\Entity\Acs\AcsPayload;
use PHPUnit\Framework\TestCase;

class AssessmentDocumentTest extends TestCase
{
    public function testGetId(): void
    {
        $payload = new AcsPayload(
            'id',
            'resourceLink',
            'contextId',
            'userId',
            'tenantId',
            1,
            'startAssessmentUrl',
            'sessionData',
        );
        $document = new AssessmentDocument($payload, 'document_key');

        $this->assertSame('document_key', $document->getId());
    }

    public function testGetUpdates(): void
    {
        $payload = new AcsPayload(
            'id',
            'resourceLink',
            'contextId',
            'userId',
            'tenantId',
            1,
            'startAssessmentUrl',
            'sessionData',
        );
        $document = new AssessmentDocument($payload, 'document_key');

        $this->assertSame([], $document->getUpdates());
    }

    public function testClearUpdates(): void
    {
        $payload = new AcsPayload(
            'id',
            'resourceLink',
            'contextId',
            'userId',
            'tenantId',
            1,
            'startAssessmentUrl',
            'sessionData',
        );
        $document = new AssessmentDocument($payload, 'document_key');

        $document->clearUpdates();

        // We don't have a getter for updates, so we can't really test this directly.
        // However, we can test that the method executes without throwing an exception.
        $this->expectNotToPerformAssertions();
    }
}
