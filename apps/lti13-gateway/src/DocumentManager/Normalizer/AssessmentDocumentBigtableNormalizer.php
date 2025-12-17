<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\DocumentManager\Normalizer;

use App\DocumentManager\Document\AssessmentDocument;
use App\Entity\Acs\AcsPayload;
use App\Entity\AssessmentStatus;
use OAT\Bundle\BigtableDocumentManagerBundle\Driver\BigtableDocumentDriver;
use OAT\Bundle\DocumentManagerBundle\Document\DocumentInterface;
use OAT\Bundle\DocumentManagerBundle\Driver\Data\DocumentDriverData;
use OAT\Bundle\DocumentManagerBundle\Driver\Data\DocumentDriverDataInterface;
use OAT\Bundle\DocumentManagerBundle\Driver\DocumentDriverInterface;
use OAT\Bundle\DocumentManagerBundle\Exception\DocumentNormalizerException;
use OAT\Bundle\DocumentManagerBundle\Normalizer\AbstractDocumentNormalizer;
use Throwable;

class AssessmentDocumentBigtableNormalizer extends AbstractDocumentNormalizer
{
    public function __construct(
        private readonly string $bigtableColumn,
        private readonly string $bigtableFamily,
    ) {
    }

    public function denormalizeDocument(
        DocumentDriverDataInterface $documentData,
        string $documentClass,
    ): DocumentInterface {
        try {
            $data = json_decode(
                $documentData->getData()[$this->bigtableFamily][$this->bigtableColumn][0]['value'],
                true,
            );
            $assessment = new AcsPayload(
                $data['id'],
                $data['resource_link'],
                $data['context_id'],
                $data['user_id'],
                $data['tenant_id'],
                (int)$data['attempt_number'],
                $data['start_assessment_url'],
                $data['session_data'],
                $data['assessment_control_url'],
                $data['actions'],
                AssessmentStatus::tryFrom((int)$data['assessment_status']),
            );

            return new AssessmentDocument($assessment, $documentData->getId());
        } catch (Throwable $exception) {
            throw new DocumentNormalizerException(sprintf('Cannot denormalize assessment with id: "%s" with errorMessage: %s', $documentData->getId(), $exception->getMessage()), $exception->getCode(), $exception);
        }
    }

    /**
     * @param DocumentInterface&AssessmentDocument $document
     *
     * @throws DocumentNormalizerException
     */
    public function normalizeDocument(DocumentInterface $document): DocumentDriverDataInterface
    {
        try {
            return new DocumentDriverData(
                $document->getId(),
                [
                    $this->bigtableFamily => [
                        $this->bigtableColumn => json_encode([
                            'id' => $document->assessment->getId(),
                            'context_id' => $document->assessment->getContextId(),
                            'user_id' => $document->assessment->getUserId(),
                            'resource_link' => $document->assessment->getResourceLink(),
                            'tenant_id' => $document->assessment->getTenantId(),
                            'start_assessment_url' => $document->assessment->getStartAssessmentUrl(),
                            'assessment_control_url' => $document->assessment->getAssessmentControlUrl(),
                            'session_data' => $document->assessment->getSessionData(),
                            'attempt_number' => $document->assessment->getAttemptNumber(),
                            'actions' => $document->assessment->getActions(),
                            'assessment_status' => $document->assessment->getAssessmentStatus()->value,
                        ]),
                    ],
                ],
                [$this->bigtableColumn],
            );
        } catch (Throwable $exception) {
            throw new DocumentNormalizerException(sprintf('Cannot normalize assessment: %s', $exception->getMessage()), $exception->getCode(), $exception);
        }
    }

    public function supports(DocumentDriverInterface $documentDriver, string $documentClass): bool
    {
        return $documentDriver instanceof BigtableDocumentDriver
            && is_a($documentClass, AssessmentDocument::class, true);
    }

    public static function getPriority(): int
    {
        return 1;
    }
}
