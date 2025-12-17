<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository;

use App\DocumentManager\Document\AssessmentDocument;
use App\DocumentManager\Repository\DocumentDrivenAssessmentRepository;
use App\Entity\Acs\AcsPayload;
use App\Repository\Contract\AssessmentRepositoryInterface;
use App\Repository\Exception\AcsRepositoryException;
use OAT\Bundle\DocumentManagerBundle\Document\Collection\DocumentCollection;
use OAT\Bundle\DocumentManagerBundle\Exception\DocumentNotFoundException;
use App\DocumentManager\Filter\AcsCollectionFilterFactory;
use OAT\Bundle\DocumentManagerBundle\Manager\DocumentManagerInterface;
use Throwable;

class DocumentAssessmentRepository implements AssessmentRepositoryInterface
{
    public function __construct(
        private readonly DocumentDrivenAssessmentRepository $documentDrivenAssessmentRepository,
        private readonly string $tenantIdPrefix,
        private readonly DocumentManagerInterface $manager,
        private readonly AcsCollectionFilterFactory $acsFilterFactory,
    ) {
    }

    public function find(string $key): ?AcsPayload
    {
        try {
            $document = $this->documentDrivenAssessmentRepository->find($this->buildKey($key));
            if ($document instanceof AssessmentDocument) {
                return $document->assessment;
            }

            return null;
        } catch (DocumentNotFoundException) {
            return null;
        } catch (Throwable $e) {
            throw new AcsRepositoryException(sprintf('Cannot access ACS payload: %s', $e->getMessage()), $e->getCode(), $e);
        }
    }

    public function findAll(array $keys): array
    {
        try {
            $filter = $this->acsFilterFactory->createForFindById(
                $this->manager->getHandlerForClass(AssessmentDocument::class)->getConnection()->getDriver(),
                array_map([$this, 'buildKey'], $keys),
            );

            $documentsCollection = $this->documentDrivenAssessmentRepository
                ->findCollection($filter);

            return array_map(
                static fn(AssessmentDocument $document) => $document->assessment,
                $documentsCollection->all(),
            );
        } catch (Throwable $e) {
            throw new AcsRepositoryException(sprintf('Cannot access ACS payload: %s', $e->getMessage()), $e->getCode(), $e);
        }
    }

    public function save(AcsPayload $payload): void
    {
        try {
            $this->documentDrivenAssessmentRepository->save(
                new AssessmentDocument($payload, $this->buildKey($payload->getId())),
            );
        } catch (Throwable $e) {
            throw new AcsRepositoryException(sprintf('Cannot store ACS payload: %s', $e->getMessage()), $e->getCode(), $e);
        }
    }

    public function saveBulk(array $payloads): void
    {
        try {
            $this->documentDrivenAssessmentRepository->saveCollection(
                new DocumentCollection(
                    array_map(
                        fn(AcsPayload $payload) => new AssessmentDocument(
                            $payload,
                            $this->buildKey($payload->getId()),
                        ),
                        $payloads,
                    ),
                ),
            );
        } catch (Throwable $e) {
            throw new AcsRepositoryException(sprintf('Cannot store ACS payload: %s', $e->getMessage()), $e->getCode(), $e);
        }
    }

    private function buildKey(string $id): string
    {
        return sprintf('%s:%s', $this->tenantIdPrefix, $id);
    }
}
