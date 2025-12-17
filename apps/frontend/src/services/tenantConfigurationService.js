// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import request, { getEndpointUrl } from '@/core/api/apiRequest';

/**
 * Returns tenant configuration
 * @returns {Promise<Response>}
 */
export const getTenantConfiguration = async () => {
    const url = getEndpointUrl({ domain: 'LTI_BACKEND_SERVICE', endpoint: 'tenantConfiguration' });

    return request(url, { method: 'GET' });
};
