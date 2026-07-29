// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import request, { getEndpointUrl } from '@/core/api/apiRequest';

/**
 * Returns ACS events for a specific assessment/session identifier.
 * For the current backend contract, the gateway route is `/api/v1/acs/{assessmentId}/log`
 * and forwards the value as a `deliveryExecutionId` filter.
 * @param {string} assessmentId
 * @param {Object} options
 * @param {number} [options.pageSize]
 * @param {number} [options.pageNum]
 * @param {string} [options.sortOrder]
 * @returns {Promise<Response>}
 */
export const getAcsEvents = async (assessmentId, options = {}) => {
    const url = getEndpointUrl(
        { domain: 'LTI_BACKEND_SERVICE', endpoint: 'acsEvents' },
        { id: encodeURIComponent(assessmentId) },
        options
    );

    return request(url, { method: 'GET' });
};
