// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { get, writable } from 'svelte/store';
import { getTenantConfiguration } from '@/services/tenantConfigurationService';

export const currentTenantStore = writable(null);

/**
 * Factory to create configuration store and forward the get, set, subscribe methods to svelte store,
 * adding convenience methods as well
 * @returns {object}
 */
function createConfigurationStore() {
    const configurationStore = writable(null);

    return {
        get() {
            return get(configurationStore);
        },
        set: configurationStore.set,
        subscribe: configurationStore.subscribe,
        clear: () => configurationStore.set(null),
        setCurrentTenant(tenant) {
            currentTenantStore.set(tenant);
        },
        getCurrentTenant() {
            return get(currentTenantStore);
        },
        async updateConfigurationData() {
            const { configuration = {} } = await getTenantConfiguration();
            configurationStore.set(configuration);
        },
        getUserpilotToken() {
            const configuration = get(configurationStore);
            return configuration?.userpilot?.token;
        }
    };
}

export const configurationStore = createConfigurationStore();
