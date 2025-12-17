<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action;

use App\Exception\InvalidContextIdException;
use App\Repository\AcsLogSearchCriteria;
use App\Repository\Pagination;
use App\Service\Acs\AcsLogService;
use OAT\Library\Lti1p3Core\Exception\LtiException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class GetAcsLogAction
{
    private const DEFAULT_PAGE_SIZE = 10;

    public function __construct(
        private readonly AcsLogService $acsLogService,
    ) {
    }

    /**
     * @return RedirectResponse
     *
     * @throws InvalidContextIdException
     * @throws LtiException
     */
    public function __invoke(
        string $assessmentId,
        Request $request,
    ): Response {
        $pagination = new Pagination(
            (int)$request->get('pageSize', self::DEFAULT_PAGE_SIZE),
            (int)$request->get('pageNum', 0),
        );
        $searchCriteria = new AcsLogSearchCriteria(
            urldecode(urldecode($assessmentId)),
            $request->headers->get('Authorization'),
            $pagination,
        );

        return new JsonResponse($this->acsLogService->getAcsLog($searchCriteria), Response::HTTP_OK);
    }
}
