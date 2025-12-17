// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import axios from 'axios';
import {
    refreshProctoringConfig,
    getMonitoringExpireTime,
    getMaxRecordsLimit,
    clearProctoringConfigMap
} from '../../src/service/proctoring.config.service';

jest.mock('axios');
const mockedAxios = axios as jest.Mocked<typeof axios>;

describe('Proctoring config service', () => {
    beforeEach(() => {
        jest.clearAllMocks();
        clearProctoringConfigMap();
    });

    it('Will cache and get monitoring expire time', async () => {
        const tenantId = '1';

        mockedAxios.get.mockResolvedValue({
            data: {
                value: 1000
            }
        });

        let expireTime = await getMonitoringExpireTime(tenantId);
        expect(expireTime).toBe(0);

        await refreshProctoringConfig(tenantId);
        expireTime = await getMonitoringExpireTime(tenantId);
        expect(expireTime).toBe(3600000000);

        //check cashing
        mockedAxios.get.mockResolvedValue({
            data: {
                value: 2000
            }
        });

        await refreshProctoringConfig(tenantId);
        expireTime = await getMonitoringExpireTime(tenantId);
        expect(expireTime).toBe(3600000000);
    });

    it('Will get and cahce max records limit', async () => {
        const tenantId = '1';

        //chcek default value
        let maxRecordsLimit = await getMaxRecordsLimit(tenantId);
        expect(maxRecordsLimit).toBe(1000);

        mockedAxios.get.mockResolvedValue({
            data: {
                value: 2000
            }
        });

        await refreshProctoringConfig(tenantId);
        maxRecordsLimit = await getMaxRecordsLimit(tenantId);
        expect(maxRecordsLimit).toBe(2000);

        //check cashing
        mockedAxios.get.mockResolvedValue({
            data: {
                value: 4000
            }
        });

        await refreshProctoringConfig(tenantId);
        maxRecordsLimit = await getMaxRecordsLimit(tenantId);
        expect(maxRecordsLimit).toBe(2000);
    });
});
