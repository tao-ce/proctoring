<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\SessionControl\Assessment;

use App\Entity\Acs\AcsPayload;
use App\Event\ProctorActionEvent;
use App\Messenger\Message\ProctoringAssessmentInteraction;
use App\Model\ProctorActionMetadata;
use App\Repository\Contract\AssessmentRepositoryInterface;
use App\Repository\Exception\AcsRepositoryException;
use App\Service\SessionControl\Assessment\Contract\AuthorizeAssessmentServiceInterface;
use Carbon\Carbon;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Messenger\MessageBusInterface;

class AuthorizeAssessmentService implements AuthorizeAssessmentServiceInterface
{
    /** @var array<ProctoringAssessmentInteraction> */
    private array $authorizedAssessmentMessages = [];

    public function __construct(
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly AssessmentRepositoryInterface $assessmentRepository,
        private readonly MessageBusInterface $messageBus,
    ) {
    }

    /**
     * @throws AcsRepositoryException
     */
    public function authorizeBulk(array $ids, ?ProctorActionMetadata $metadata = null): array
    {
        $assessments = $this->assessmentRepository->findAll($ids);
        $idsAsKeys = array_flip($ids);

        /** @var AcsPayload $assessment */
        foreach ($assessments as $assessment) {
            if (!$assessment->isAuthorized()) {
                $assessment->authorize();
                $this->authorizedAssessmentMessages[] = new ProctoringAssessmentInteraction(
                    $assessment->getId(),
                    $assessment->getAssessmentStatus()->label(),
                    $assessment->getContextId(),
                    $assessment->getTenantId(),
                );

                $this->eventDispatcher->dispatch(new ProctorActionEvent(
                    ProctorActionEvent::ACTION_AUTHORIZE,
                    $metadata,
                    $assessment->getUserId(),
                    $assessment->getId(),
                    $assessment->getTenantId(),
                    Carbon::now()->toDateTimeImmutable(),
                ));
            }

            unset($idsAsKeys[$assessment->getId()]);
        }
        $this->assessmentRepository->saveBulk($assessments);
        $this->releaseAuthorizationMessages();

        return array_keys($idsAsKeys);
    }

    private function releaseAuthorizationMessages(): void
    {
        foreach ($this->authorizedAssessmentMessages as $authorizedAssessmentMessage) {
            $this->messageBus->dispatch($authorizedAssessmentMessage);
        }
    }
}
