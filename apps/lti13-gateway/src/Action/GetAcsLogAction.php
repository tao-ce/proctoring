<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Action;

use App\Repository\AcsLogSearchCriteria;
use App\Repository\Pagination;
use App\Service\Acs\AcsLogService;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class GetAcsLogAction
{
    private const DEFAULT_PAGE_SIZE = 10;
    private const DEFAULT_SORT_ORDER = 'DESC';

    public function __construct(private readonly AcsLogService $acsLogService)
    {
    }

    public function __invoke(string $assessmentId, Request $request): Response
    {
        $pagination = new Pagination(
            (int)$request->get('pageSize', self::DEFAULT_PAGE_SIZE),
            (int)$request->get('pageNum', 0),
            $this->getSortOrder($request),
        );
        $searchCriteria = new AcsLogSearchCriteria(
            urldecode(urldecode($assessmentId)),
            $request->headers->get('Authorization'),
            $pagination,
        );

        return new JsonResponse($this->acsLogService->getAcsLog($searchCriteria), Response::HTTP_OK);
    }

    private function getSortOrder(Request $request): string
    {
        $sortOrder = $request->get('sortOrder', self::DEFAULT_SORT_ORDER);

        if (!is_string($sortOrder)) {
            throw new BadRequestException('Sort order must be a string', 400);
        }

        $sortOrder = strtoupper($sortOrder);

        if (!in_array($sortOrder, ['ASC', 'DESC'], true)) {
            throw new BadRequestException('Sort order must be a valid ASC or DESC', 400);
        }

        return $sortOrder;
    }
}
