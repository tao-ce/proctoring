<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Repository;

use App\Entity\Acs\AcsPayload;
use App\Repository\AssessmentRepository;
use App\Repository\Contract\AcsWriteRepositoryInterface;
use App\Repository\Exception\AcsRepositoryException;
use Grpc\UnaryCall;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Storer\StorerServiceClient;
use stdClass;

class AcsPayloadWriteRepositoryTest extends TestCase
{
    private AcsWriteRepositoryInterface $subject;

    private bool $storePayloadResponseMock = true;
    private stdClass $grpcStatusMock;

    protected function setUp(): void
    {
        parent::setUp();
        $storerServiceClientMock = $this->getStorerServiceClientMock();
        $loggerMock = $this->createMock(LoggerInterface::class);

        $this->subject = new AssessmentRepository($storerServiceClientMock, $loggerMock);
    }

    public function testSave(): void
    {
        $acsPayload = $this->getAcsPayloadDTO();

        // mock gRPC response code
        $this->grpcStatusMock->code = 0;

        $this->subject->save($acsPayload);
        $this->assertTrue(true, 'No return value in tested method. Added to avoid warning');
    }

    public function testSaveWhenPayloadNotStoredWillThrowException(): void
    {
        $acsPayload = $this->getAcsPayloadDTO();

        // mock gRPC response code
        $this->grpcStatusMock->code = 'RANDOM_UNSUCCESSFUL_CODE';
        $this->grpcStatusMock->details = 'DUMMY_ERROR_MESSAGE';

        $this->expectException(AcsRepositoryException::class);
        $this->subject->save($acsPayload);
    }

    private function getStorerServiceClientMock(): StorerServiceClient|MockObject
    {
        $this->grpcStatusMock = new stdClass();

        $grpcUnaryCallMock = $this->createMock(UnaryCall::class);
        $grpcUnaryCallMock->method('wait')
            ->willReturn([$this->storePayloadResponseMock, $this->grpcStatusMock]);
        $storerServiceClientMock = $this->createMock(StorerServiceClient::class);
        $storerServiceClientMock
            ->method('StorePayload')
            ->willReturn($grpcUnaryCallMock);

        return $storerServiceClientMock;
    }

    private function getAcsPayloadDTO(): AcsPayload
    {
        $payloadId = 'PAYLOAD_ID';
        $payloadContextId = 'DUMMY_CONTEXT_ID';
        $payloadUserId = 'DUMMY_USER_ID';
        $payloadTenantId = 'DUMMYY_TENANT_ID';
        $payloadResourceLink = 'DUMMY_RESOURCE_LINK';
        $payloadStartAssessmentUrl = 'DUMMY_START_ASSESSMENT_URL';
        $payloadAssessmentControlUrl = 'DUMMY_ASSESSMENT_CONTROL_URL';
        $payloadSessionData = 'DUMMY_SESSION_DATA';
        $payloadAttemptNumber = 222;
        $payloadActions = ['DUMMY_ACTION_1', 'DUMMY_ACTION_2'];

        $acsPayload = new AcsPayload(
            $payloadId,
            $payloadResourceLink,
            $payloadContextId,
            $payloadUserId,
            $payloadTenantId,
            $payloadAttemptNumber,
            $payloadStartAssessmentUrl,
            $payloadSessionData,
            $payloadAssessmentControlUrl,
            $payloadActions,
        );

        return $acsPayload;
    }
}
