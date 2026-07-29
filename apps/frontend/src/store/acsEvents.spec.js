// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { acsEventsStore } from './acsEvents';
import { getAcsEvents } from '@/services/acsEventsService';

jest.mock('@/services/acsEventsService', () => ({
    getAcsEvents: jest.fn()
}));

describe('acsEventsStore', () => {
    beforeEach(() => {
        jest.clearAllMocks();
        acsEventsStore.reset();
    });

    it('loads ACS events into the store', async () => {
        getAcsEvents.mockResolvedValue({
            data: [{ incidentTime: 1691059249, action: 'flag' }],
            totalResults: 1,
            lastId: ['cursor']
        });

        await acsEventsStore.loadAcsEvents('dx-1', {
            pageSize: 20,
            pageNum: 1,
            sortOrder: 'DESC'
        });

        expect(getAcsEvents).toHaveBeenCalledWith('dx-1', {
            pageSize: 20,
            pageNum: 1,
            sortOrder: 'DESC'
        });
        expect(acsEventsStore.get()).toEqual({
            items: [{ incidentTime: 1691059249, action: 'flag' }],
            totalResults: 1,
            lastId: ['cursor'],
            pageSize: 20,
            pageNum: 1,
            sortOrder: 'DESC',
            isLoading: false,
            error: null,
            hasLoaded: true
        });
    });

    it('stores the loading error state when the request fails', async () => {
        const error = new Error('request failed');
        getAcsEvents.mockRejectedValue(error);

        await acsEventsStore.loadAcsEvents('dx-2', {
            pageSize: 20,
            pageNum: 0,
            sortOrder: 'ASC'
        });

        expect(acsEventsStore.get()).toEqual({
            items: [],
            totalResults: 0,
            lastId: [],
            pageSize: 20,
            pageNum: 0,
            sortOrder: 'ASC',
            isLoading: false,
            error,
            hasLoaded: true
        });
    });
});
