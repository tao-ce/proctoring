// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License
import { writable, get } from 'svelte/store';
import { getUser as getUserTokenData } from '@/services/authService';
import _ from 'lodash';

export const user = createAuthStore();

function createAuthStore() {
    const userStore = writable({});
    const { subscribe, set, update } = userStore;

    return {
        get() {
            return get(user);
        },
        subscribe,
        set,
        update,
        updateInfo() {
            this.updateTokenData();
        },
        updateTokenData() {
            try {
                const { userId, name, roles, email, tenantId, hierarchy } = getUserTokenData();
                update(s => ({
                    ...s,
                    userId,
                    name,
                    roles: _.uniq(roles.filter(role => role !== '')),
                    email,
                    tenantId,
                    hierarchy
                }));
            } catch (err) {
                set(null);
            }
        }
    };
}
