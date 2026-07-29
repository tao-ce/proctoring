// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import request, { getEndpointUrl } from '@/core/api/apiRequest';
import { getAcsEvents } from './acsEventsService';

jest.mock('@/core/api/apiRequest', () => ({
    __esModule: true,
    default: jest.fn(),
    getEndpointUrl: jest.fn()
}));

describe('acsEventsService', () => {
    beforeEach(() => {
        jest.clearAllMocks();
        getEndpointUrl.mockReturnValue('https://backend.test/api/v1/acs/dx-1/log');
    });

    it('requests ACS events for a delivery execution', async () => {
        request.mockResolvedValue({ events: [] });

        await getAcsEvents('dx-1', { pageSize: 10, pageNum: 2, sortOrder: 'DESC' });

        expect(getEndpointUrl).toHaveBeenCalledWith(
            { domain: 'LTI_BACKEND_SERVICE', endpoint: 'acsEvents' },
            { id: 'dx-1' },
            { pageSize: 10, pageNum: 2, sortOrder: 'DESC' }
        );
        expect(request).toHaveBeenCalledWith('https://backend.test/api/v1/acs/dx-1/log', {
            method: 'GET'
        });
    });
});
