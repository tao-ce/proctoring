<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\SessionControl;

use App\Entity\Acs\AcsPayload;
use App\Factory\Acs\AcsActionStatusValidatorFactoryInterface;
use App\Factory\Acs\AcsControlFactoryInterface;
use App\Gateway\DeliverGateway;
use App\Model\ProctorUser;
use App\Repository\Contract\AcsReadRepositoryInterface;
use App\Service\SessionControl\AcsActionMapper;
use App\Service\SessionControl\SessionControlService;
use OAT\Library\EnvironmentManagementLtiClient\Client\LtiProctoringClientInterface;
use OAT\Library\EnvironmentManagementLtiClient\Exception\LtiProctoringClientException;
use OAT\Library\Lti1p3Core\Tests\Traits\DomainTestingTrait;
use OAT\Library\Lti1p3Proctoring\Model\AcsControl;
use OAT\Library\Lti1p3Proctoring\Model\AcsControlResult;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class SessionControlServiceTest extends TestCase
{
    use DomainTestingTrait;

    private const DELIVER_URI = 'https://deliver.test';

    private SessionControlService $subject;
    private AcsReadRepositoryInterface $repositoryMock;
    private LtiProctoringClientInterface $ltiProctoringClient;
    private AcsControlFactoryInterface $acsControlFactoryMock;
    private AcsActionStatusValidatorFactoryInterface $acsActionStatusValidatorFactory;
    private DeliverGateway $deliverGateway;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repositoryMock = $this->createMock(AcsReadRepositoryInterface::class);
        $loggerMock = $this->createMock(LoggerInterface::class);
        $this->acsControlFactoryMock = $this->createMock(AcsControlFactoryInterface::class);
        $this->acsActionStatusValidatorFactory = $this->createMock(AcsActionStatusValidatorFactoryInterface::class);
        $this->ltiProctoringClient = $this->getMockBuilder(LtiProctoringClientInterface::class)
            ->disableOriginalConstructor()->getMock();
        $this->deliverGateway = new DeliverGateway($this->createMock(HttpClientInterface::class), self::DELIVER_URI);


        $this->subject = new SessionControlService(
            $this->repositoryMock,
            $loggerMock,
            $this->acsControlFactoryMock,
            new AcsActionMapper(),
            $this->acsActionStatusValidatorFactory,
            $this->ltiProctoringClient,
            $this->deliverGateway,
        );
    }

    public function testExecuteActions(): void
    {
        $proctorUser = $this->createProctorUser();
        $registration = $this->createTestRegistration('test');
        $data = [
            [
                'delivery_execution_id' => 'testDX1',
                'action' => 'terminate',
                'sub' => 'c3po',
            ],
            [
                'delivery_execution_id' => 'testDX2',
                'action' => 'resume',
                'sub' => 'r2d2',
            ],
        ];
        $acsPayloadMock = $this->createMock(AcsPayload::class);
        $acsPayloadMock->expects($this->exactly(4))->method('getActions')->willReturn(
            ['terminate', 'resume'],
        );
        $acsPayloadMock->expects($this->exactly(4))->method('getContextId')->willReturn('testContext');
        $acsPayloadMock->expects($this->exactly(2))->method('getResourceLink')->willReturn('http://link');
        $acsPayloadMock->expects($this->exactly(2))->method('getAttemptNumber')->willReturn(1);
        $acsPayloadMock->expects($this->exactly(2))->method('getAssessmentControlUrl')->willReturn('http://acs-link');

        $this->repositoryMock->expects($this->exactly(2))
            ->method('find')
            ->withConsecutive(['testDX1'], ['testDX2'])
            ->willReturnOnConsecutiveCalls($acsPayloadMock, $acsPayloadMock);
        $acsControlMock = $this->createMock(AcsControl::class);
        $this->acsControlFactoryMock->expects($this->exactly(2))->method('create')
            ->withConsecutive(
                [
                    'http://link',
                    'platformIdentifier',
                    'c3po',
                    'terminate',
                    1,
                    [
                        'delivery_execution_id' => 'testDX1',
                        'action' => 'terminate',
                        'sub' => 'c3po',
                        'reason_msg' => json_encode($proctorUser) . SessionControlService::REASON_MSG_PROCTOR_USER_DATA_SEPARATOR,
                    ],
                ],
                [
                    'http://link',
                    'platformIdentifier',
                    'r2d2',
                    'resume',
                    1,
                    [
                        'delivery_execution_id' => 'testDX2',
                        'action' => 'resume',
                        'sub' => 'r2d2',
                        'reason_msg' => json_encode($proctorUser) . SessionControlService::REASON_MSG_PROCTOR_USER_DATA_SEPARATOR,
                    ],
                ],
            )->willReturnOnConsecutiveCalls($acsControlMock, $acsControlMock);
        $acsResultMockFirst = $this->createMock(AcsControlResult::class);
        $acsResultMockSecond = $this->createMock(AcsControlResult::class);
        $acsResultMockFirst->expects($this->exactly(2))->method('getStatus')->willReturn(
            'terminated',
        );
        $acsResultMockFirst->expects($this->exactly(2))->method('getExtraTime')->willReturn(
            10,
        );
        $acsResultMockSecond->expects($this->exactly(2))->method('getStatus')->willReturn('running');
        $this->ltiProctoringClient->expects($this->exactly(2))->method('sendControl')
            ->with('test', $acsControlMock, 'http://acs-link')->willReturnOnConsecutiveCalls(
                $acsResultMockFirst,
                $acsResultMockSecond,
            );

        $result = $this->subject->executeActions($registration, 'testContext', $data, $proctorUser);
        $this->assertIsArray($result);
        $this->assertSame(
            [
                'testDX1' => [
                    'success' => true,
                    'status' => 'terminated',
                    'extra_time' => 10,
                ],
                'testDX2' => [
                    'success' => true,
                    'status' => 'running',
                ],
            ],
            $result,
        );
    }

    public function testExecuteActionsWithFallbackToDeliverAcs(): void
    {
        $proctorUser = $this->createProctorUser();
        $registration = $this->createTestRegistration('test');
        $data = [
            [
                'delivery_execution_id' => 'testDX1',
                'action' => 'terminate',
                'sub' => 'c3po',
            ],
            [
                'resource_link_id' => 'resourceLinkId2',
                'delivery_execution_id' => 'testDX2',
                'action' => 'resume',
                'sub' => 'r2d2',
            ],
        ];
        $acsPayloadMock = $this->createMock(AcsPayload::class);
        $acsPayloadMock->expects($this->exactly(2))->method('getActions')->willReturn(
            ['terminate', 'resume'],
        );
        $acsPayloadMock->expects($this->exactly(2))->method('getContextId')->willReturn('testContext');
        $acsPayloadMock->expects($this->exactly(1))->method('getResourceLink')->willReturn('http://link');
        $acsPayloadMock->expects($this->exactly(1))->method('getAttemptNumber')->willReturn(1);
        $acsPayloadMock->expects($this->exactly(1))->method('getAssessmentControlUrl')->willReturn('http://acs-link');

        $this->repositoryMock->expects($this->once())
            ->method('find')
            ->with('testDX1')
            ->willReturn($acsPayloadMock);
        $acsControlMock = $this->createMock(AcsControl::class);
        $this->acsControlFactoryMock->expects($this->exactly(2))->method('create')
            ->withConsecutive(
                [
                    'http://link',
                    'platformIdentifier',
                    'c3po',
                    'terminate',
                    1,
                    [
                        'delivery_execution_id' => 'testDX1',
                        'action' => 'terminate',
                        'sub' => 'c3po',
                        'reason_msg' => json_encode($proctorUser) . SessionControlService::REASON_MSG_PROCTOR_USER_DATA_SEPARATOR,
                    ],
                ],
                [
                    'resourceLinkId2',
                    'platformIdentifier',
                    'r2d2',
                    'resume',
                    1,
                    [
                        'resource_link_id' => 'resourceLinkId2',
                        'delivery_execution_id' => 'testDX2',
                        'action' => 'resume',
                        'sub' => 'r2d2',
                        'reason_msg' => json_encode($proctorUser) . SessionControlService::REASON_MSG_PROCTOR_USER_DATA_SEPARATOR,
                    ],
                ],
            )->willReturnOnConsecutiveCalls($acsControlMock, $acsControlMock);
        $acsResultMockFirst = $this->createMock(AcsControlResult::class);
        $acsResultMockSecond = $this->createMock(AcsControlResult::class);
        $acsResultMockFirst->expects($this->exactly(2))->method('getStatus')->willReturn(
            'terminated',
        );
        $acsResultMockFirst->expects($this->exactly(2))->method('getExtraTime')->willReturn(
            10,
        );
        $acsResultMockSecond->expects($this->exactly(2))->method('getStatus')->willReturn('running');
        $this->ltiProctoringClient->expects($this->exactly(2))->method('sendControl')
            ->withConsecutive(['test', $acsControlMock, 'http://acs-link'], ['test', $acsControlMock, sprintf('%s/api/v1/proctoring/assessment-control/testDX2', self::DELIVER_URI)])->willReturnOnConsecutiveCalls(
                $acsResultMockFirst,
                $acsResultMockSecond,
            );

        $result = $this->subject->executeActions($registration, 'testContext', $data, $proctorUser);
        $this->assertIsArray($result);
        $this->assertSame(
            [
                'testDX1' => [
                    'success' => true,
                    'status' => 'terminated',
                    'extra_time' => 10,
                ],
                'testDX2' => [
                    'success' => true,
                    'status' => 'running',
                ],
            ],
            $result,
        );
    }

    public function testExecuteActionsWithUserIdContext(): void
    {
        $proctorUser = $this->createProctorUser();
        $registration = $this->createTestRegistration('test');
        $data = [
            [
                'delivery_execution_id' => 'testDX1',
                'action' => 'terminate',
                'sub' => 'c3po',
            ],
            [
                'delivery_execution_id' => 'testDX2',
                'action' => 'resume',
                'sub' => 'r2d2',
            ],
        ];
        $acsPayloadMock = $this->createMock(AcsPayload::class);
        $acsPayloadMock->expects($this->exactly(4))->method('getActions')->willReturn(
            ['terminate', 'resume'],
        );
        $acsPayloadMock->expects($this->exactly(4))->method('getContextId')->willReturn('testContext');
        $acsPayloadMock->expects($this->exactly(2))->method('getUserId')->willReturn('userId');
        $acsPayloadMock->expects($this->exactly(2))->method('getResourceLink')->willReturn('http://link');
        $acsPayloadMock->expects($this->exactly(2))->method('getAttemptNumber')->willReturn(1);
        $acsPayloadMock->expects($this->exactly(2))->method('getAssessmentControlUrl')->willReturn('http://acs-link');

        $this->repositoryMock->expects($this->exactly(2))
            ->method('find')
            ->withConsecutive(['testDX1'], ['testDX2'])
            ->willReturnOnConsecutiveCalls($acsPayloadMock, $acsPayloadMock);
        $acsControlMock = $this->createMock(AcsControl::class);
        $this->acsControlFactoryMock->expects($this->exactly(2))->method('create')
            ->withConsecutive(
                [
                    'http://link',
                    'platformIdentifier',
                    'c3po',
                    'terminate',
                    1,
                    [
                        'delivery_execution_id' => 'testDX1',
                        'action' => 'terminate',
                        'sub' => 'c3po',
                        'reason_msg' => json_encode($proctorUser) . SessionControlService::REASON_MSG_PROCTOR_USER_DATA_SEPARATOR,
                    ],
                ],
                [
                    'http://link',
                    'platformIdentifier',
                    'r2d2',
                    'resume',
                    1,
                    [
                        'delivery_execution_id' => 'testDX2',
                        'action' => 'resume',
                        'sub' => 'r2d2',
                        'reason_msg' => json_encode($proctorUser) . SessionControlService::REASON_MSG_PROCTOR_USER_DATA_SEPARATOR,
                    ],
                ],
            )->willReturnOnConsecutiveCalls($acsControlMock, $acsControlMock);
        $acsResultMockFirst = $this->createMock(AcsControlResult::class);
        $acsResultMockSecond = $this->createMock(AcsControlResult::class);
        $acsResultMockFirst->expects($this->exactly(2))->method('getStatus')->willReturn(
            'terminated',
        );
        $acsResultMockFirst->expects($this->exactly(2))->method('getExtraTime')->willReturn(
            10,
        );
        $acsResultMockSecond->expects($this->exactly(2))->method('getStatus')->willReturn('running');
        $this->ltiProctoringClient->expects($this->exactly(2))->method('sendControl')
            ->with('test', $acsControlMock, 'http://acs-link')->willReturnOnConsecutiveCalls(
                $acsResultMockFirst,
                $acsResultMockSecond,
            );

        $result = $this->subject->executeActions($registration, 'userId', $data, $proctorUser);
        $this->assertIsArray($result);
        $this->assertSame(
            [
                'testDX1' => [
                    'success' => true,
                    'status' => 'terminated',
                    'extra_time' => 10,
                ],
                'testDX2' => [
                    'success' => true,
                    'status' => 'running',
                ],
            ],
            $result,
        );
    }

    public function testExecuteActionsAndValidateProctorUserData(): void
    {
        $proctorUser = $this->createProctorUser(
            'proctor_id',
            'proctor_name',
            'proctor_given_name',
            'proctor_family_name',
            'proctor_middle_name',
            'proctor_email',
            'proctor_picture',
            'proctor_locale',
        );
        $registration = $this->createTestRegistration('test');
        $data = [
            [
                'delivery_execution_id' => 'testDX1',
                'action' => 'terminate',
                'sub' => 'c3po',
                'reason_msg' => 'custom_reason_msg',
            ],
            [
                'delivery_execution_id' => 'testDX2',
                'action' => 'resume',
                'sub' => 'r2d2',
                'reason_msg' => 'custom_reason_msg',
            ],
        ];
        $acsPayloadMock = $this->createMock(AcsPayload::class);
        $acsPayloadMock->expects($this->exactly(4))->method('getActions')->willReturn(
            ['terminate', 'resume'],
        );
        $acsPayloadMock->expects($this->exactly(4))->method('getContextId')->willReturn('testContext');
        $acsPayloadMock->expects($this->exactly(2))->method('getResourceLink')->willReturn('http://link');
        $acsPayloadMock->expects($this->exactly(2))->method('getAttemptNumber')->willReturn(1);
        $acsPayloadMock->expects($this->exactly(2))->method('getAssessmentControlUrl')->willReturn('http://acs-link');

        $this->repositoryMock->expects($this->exactly(2))
            ->method('find')
            ->withConsecutive(['testDX1'], ['testDX2'])
            ->willReturnOnConsecutiveCalls($acsPayloadMock, $acsPayloadMock);
        $acsControlMock = $this->createMock(AcsControl::class);
        $this->acsControlFactoryMock->expects($this->exactly(2))->method('create')
            ->withConsecutive(
                [
                    'http://link',
                    'platformIdentifier',
                    'c3po',
                    'terminate',
                    1,
                    [
                        'delivery_execution_id' => 'testDX1',
                        'action' => 'terminate',
                        'sub' => 'c3po',
                        'reason_msg' => json_encode($proctorUser) . SessionControlService::REASON_MSG_PROCTOR_USER_DATA_SEPARATOR . 'custom_reason_msg',
                    ],
                ],
                [
                    'http://link',
                    'platformIdentifier',
                    'r2d2',
                    'resume',
                    1,
                    [
                        'delivery_execution_id' => 'testDX2',
                        'action' => 'resume',
                        'sub' => 'r2d2',
                        'reason_msg' => json_encode($proctorUser) . SessionControlService::REASON_MSG_PROCTOR_USER_DATA_SEPARATOR . 'custom_reason_msg',
                    ],
                ],
            )->willReturnOnConsecutiveCalls($acsControlMock, $acsControlMock);
        $acsResultMockFirst = $this->createMock(AcsControlResult::class);
        $acsResultMockSecond = $this->createMock(AcsControlResult::class);
        $acsResultMockFirst->expects($this->exactly(2))->method('getStatus')->willReturn(
            'terminated',
        );
        $acsResultMockFirst->expects($this->exactly(2))->method('getExtraTime')->willReturn(
            10,
        );
        $acsResultMockSecond->expects($this->exactly(2))->method('getStatus')->willReturn('running');
        $this->ltiProctoringClient->expects($this->exactly(2))->method('sendControl')
            ->with('test', $acsControlMock, 'http://acs-link')->willReturnOnConsecutiveCalls(
                $acsResultMockFirst,
                $acsResultMockSecond,
            );

        $result = $this->subject->executeActions($registration, 'testContext', $data, $proctorUser);
        $this->assertIsArray($result);
        $this->assertSame(
            [
                'testDX1' => [
                    'success' => true,
                    'status' => 'terminated',
                    'extra_time' => 10,
                ],
                'testDX2' => [
                    'success' => true,
                    'status' => 'running',
                ],
            ],
            $result,
        );
    }

    public function testExecuteActionsWillReturnAcsErrorAction(): void
    {
        $proctorUser = $this->createProctorUser();
        $registration = $this->createTestRegistration('test');
        $data = [
            [
                'delivery_execution_id' => 'testDX1',
                'action' => 'terminate',
                'sub' => 'c3po',
            ],
        ];
        $acsPayloadMock = $this->createMock(AcsPayload::class);
        $acsPayloadMock->expects($this->exactly(2))->method('getActions')->willReturn([]);
        $this->repositoryMock->expects($this->once())
            ->method('find')
            ->willReturn($acsPayloadMock);

        $result = $this->subject->executeActions($registration, 'testContext', $data, $proctorUser);
        $this->assertIsArray($result);
        $this->assertSame(
            [
                'testDX1' => [
                    'success' => false,
                    'message' => 'acs.error.action',
                ],
            ],
            $result,
        );
    }

    public function testExecuteActionsWillReturnAcsErrorSearch(): void
    {
        $proctorUser = $this->createProctorUser();
        $registration = $this->createTestRegistration('test');
        $data = [
            [
                'delivery_execution_id' => 'testDX1',
                'action' => 'terminate',
                'sub' => 'c3po',
            ],
        ];
        $this->repositoryMock->expects($this->once())
            ->method('find')
            ->willReturn(null);

        $result = $this->subject->executeActions($registration, 'testContext', $data, $proctorUser);
        $this->assertIsArray($result);
        $this->assertSame(
            [
                'testDX1' => [
                    'success' => false,
                    'message' => 'acs.error.search',
                ],
            ],
            $result,
        );
    }

    public function testExecuteActionsWillReturnAcsErrorInvalidContextId(): void
    {
        $proctorUser = $this->createProctorUser();
        $registration = $this->createTestRegistration('test');
        $data = [
            [
                'delivery_execution_id' => 'testDX1',
                'action' => 'terminate',
                'sub' => 'c3po',
            ],
        ];
        $acsPayloadMock = $this->createMock(AcsPayload::class);
        $acsPayloadMock->expects($this->exactly(2))->method('getActions')->willReturn(['terminate']);
        $acsPayloadMock->expects($this->exactly(2))->method('getContextId')->willReturn('testContext1');
        $this->repositoryMock->expects($this->once())
            ->method('find')
            ->willReturn($acsPayloadMock);

        $result = $this->subject->executeActions($registration, 'testContext2', $data, $proctorUser);
        $this->assertIsArray($result);
        $this->assertSame(
            [
                'testDX1' => [
                    'success' => false,
                    'message' => 'acs.error.invalid_context_id',
                ],
            ],
            $result,
        );
    }

    public function testExecuteActionWillReturnAcsErrorFailedRequest(): void
    {
        $proctorUser = $this->createProctorUser();
        $data = [
            [
                'delivery_execution_id' => 'testDX1',
                'action' => 'terminate',
                'sub' => 'c3po',
            ],
        ];

        $acsPayloadMock = $this->createConfiguredMock(
            AcsPayload::class,
            [
                'getActions' => ['terminate', 'resume'],
                'getContextId' => 'testContext',
                'getResourceLink' => 'http://link',
                'getAttemptNumber' => 1,
                'getAssessmentControlUrl' => 'http://acs-link',
            ],
        );

        $this->repositoryMock->expects($this->once())
            ->method('find')
            ->withConsecutive(['testDX1'], ['testDX2'])
            ->willReturnOnConsecutiveCalls($acsPayloadMock, $acsPayloadMock);

        $acsControlMock = $this->createMock(AcsControl::class);
        $this->acsControlFactoryMock->expects($this->once())->method('create')
            ->with(
                'http://link',
                'platformIdentifier',
                'c3po',
                'terminate',
                1,
                [
                    'delivery_execution_id' => 'testDX1',
                    'action' => 'terminate',
                    'sub' => 'c3po',
                    'reason_msg' => json_encode($proctorUser) . SessionControlService::REASON_MSG_PROCTOR_USER_DATA_SEPARATOR,
                ],
            )->willReturn($acsControlMock, $acsControlMock);

        $registration = $this->createTestRegistration('test');

        $this->ltiProctoringClient->expects($this->once())
            ->method('sendControl')
            ->with('test', $acsControlMock, 'http://acs-link')
            ->willThrowException(new LtiProctoringClientException());

        $result = $this->subject->executeActions($registration, 'testContext', $data, $proctorUser);
        $this->assertIsArray($result);

        $this->assertEquals(
            [
                'testDX1' => [
                    'success' => false,
                    'message' => 'acs.error.failed_request',
                ],
            ],
            $result,
        );
    }

    private function createProctorUser(
        ?string $id = null,
        ?string $name = null,
        ?string $givenName = null,
        ?string $familyName = null,
        ?string $middleName = null,
        ?string $email = null,
        ?string $picture = null,
        ?string $locale = null,
    ): ProctorUser {
        return (new ProctorUser())
            ->setId($id)
            ->setName($name)
            ->setGivenName($givenName)
            ->setFamilyName($familyName)
            ->setMiddleName($middleName)
            ->setEmail($email)
            ->setPicture($picture)
            ->setLocale($locale);
    }
}
