// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

jest.mock('@/services/tenantConfigurationService', () => ({
    getTenantConfiguration: jest
        .fn()
        .mockImplementation(() => Promise.resolve({ configuration: { userpilot: { token: 'foo' } } }))
}));
import { configurationStore } from './tenantConfiguration';

describe('configurationStore stores', () => {
    const tenantConfiguration = { userpilot: { token: 'foo' } };
    it('configurationStore is a writtable store', () => {
        configurationStore.set('foo');
        expect(configurationStore.get()).toEqual('foo');
    });

    it('request service for data', async () => {
        await configurationStore.updateConfigurationData();
        expect(configurationStore.get()).toEqual(tenantConfiguration);
    });

    it('provides userpilot token through utility method', async () => {
        await configurationStore.updateConfigurationData();
        expect(configurationStore.getUserpilotToken()).toEqual(tenantConfiguration.userpilot.token);
    });
});
