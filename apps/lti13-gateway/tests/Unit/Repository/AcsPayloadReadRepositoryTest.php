<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Repository;

use App\Entity\AssessmentStatus;
use App\Repository\AssessmentRepository;
use App\Repository\Contract\AcsReadRepositoryInterface;
use App\Repository\Exception\AcsRepositoryException;
use Grpc\UnaryCall;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Storer\GetPayloadResponse;
use Storer\Payload;
use Storer\StorerServiceClient;
use stdClass;

class AcsPayloadReadRepositoryTest extends TestCase
{
    private AcsReadRepositoryInterface $subject;

    private GetPayloadResponse $getPayloadResponseMock;
    private stdClass $grpcStatusMock;

    protected function setUp(): void
    {
        parent::setUp();
        $storerServiceClientMock = $this->getStorerServiceClientMock();
        $loggerMock = $this->createMock(LoggerInterface::class);

        $this->subject = new AssessmentRepository($storerServiceClientMock, $loggerMock);
    }

    public function testFindPayloadExistsWillReturnPayload(): void
    {
        $payloadId = 'PAYLOAD_ID';
        $payloadContextId = 'DUMMY_CONTEXT_ID';
        $payloadUserId = 'DUMMY_USER_ID';
        $payloadResourceLink = 'DUMMY_RESOURCE_LINK';
        $payloadStartAssessmentUrl = 'DUMMY_START_ASSESSMENT_URL';
        $payloadAssessmentControlUrl = 'DUMMY_ASSESSMENT_CONTROL_URL';
        $payloadSessionData = 'DUMMY_SESSION_DATA';
        $payloadAttemptNumber = 222;
        $payloadActions = ['DUMMY_ACTION_1', 'DUMMY_ACTION_2'];
        $payloadTenantId = 'DUMMY_TENANT';
        $payloadAssessmentStatus = AssessmentStatus::INITIAL;

        $grpcPayload = new Payload(
            [
                'id' => $payloadId,
                'contextID' => $payloadContextId,
                'userID' => $payloadUserId,
                'tenantID' => $payloadTenantId,
                'resourceLink' => $payloadResourceLink,
                'startAssessmentURL' => $payloadStartAssessmentUrl,
                'assessmentControlURL' => $payloadAssessmentControlUrl,
                'sessionData' => $payloadSessionData,
                'attemptNumber' => $payloadAttemptNumber,
                'actions' => $payloadActions,
                'assessmentStatus' => $payloadAssessmentStatus->value,
            ],
        );

        // Mock gRPC call response
        $this->getPayloadResponseMock->setPayload($grpcPayload);
        $this->grpcStatusMock->code = 0;

        $result = $this->subject->find($payloadId);
        $this->assertSame($payloadId, $result->getId(), 'Returned payload must have correct ID');
        $this->assertSame($payloadContextId, $result->getContextId(), 'Returned payload must have correct context ID');
        $this->assertSame($payloadUserId, $result->getUserId(), 'Returned payload must have correct user ID');
        $this->assertSame($payloadResourceLink, $result->getResourceLink(), 'Returned payload must have correct resource link ID');
        $this->assertSame($payloadStartAssessmentUrl, $result->getStartAssessmentUrl(), 'Returned payload must have correct start assessment URL');
        $this->assertSame($payloadAssessmentControlUrl, $result->getAssessmentControlUrl(), 'Returned payload must have correct assessment control URL');
        $this->assertSame($payloadSessionData, $result->getSessionData(), 'Returned payload must have correct session data value');
        $this->assertSame($payloadAttemptNumber, $result->getAttemptNumber(), 'Returned payload must have correct attempt number value');
        $this->assertSame($payloadActions, $result->getActions(), 'Returned payload must have correct list of actions');
        $this->assertSame($payloadTenantId, $result->getTenantId(), 'Returned payload must have correct tenant id');
        $this->assertSame($payloadAssessmentStatus, $result->getAssessmentStatus(), 'Returned payload must have correct assessment status');
    }

    public function testFindPayloadDoesNotExistWillReturnNull(): void
    {
        $payloadId = 'PAYLOAD_ID';
        $this->grpcStatusMock->code = 5;

        $result = $this->subject->find($payloadId);
        $this->assertNull($result, 'Method must return NULL if payload not found.');
    }

    public function testFindWhenErrorHappensWillThowException(): void
    {
        $payloadId = 'PAYLOAD_ID';
        $this->grpcStatusMock->code = 'RANDOM_CODE';
        $this->grpcStatusMock->details = 'DUMMY_ERROR_MESSAGE';

        $this->expectException(AcsRepositoryException::class);
        $this->subject->find($payloadId);
    }

    private function getStorerServiceClientMock(): StorerServiceClient|MockObject
    {
        $this->getPayloadResponseMock = new GetPayloadResponse();
        $this->grpcStatusMock = new stdClass();

        $grpcUnaryCallMock = $this->createMock(UnaryCall::class);
        $grpcUnaryCallMock->method('wait')
            ->willReturn([$this->getPayloadResponseMock, $this->grpcStatusMock]);
        $storerServiceClientMock = $this->createMock(StorerServiceClient::class);
        $storerServiceClientMock
            ->method('GetPayload')
            ->willReturn($grpcUnaryCallMock);

        return $storerServiceClientMock;
    }
}
