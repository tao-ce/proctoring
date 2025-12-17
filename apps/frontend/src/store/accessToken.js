// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { writable, derived } from 'svelte/store';
import jwt_decode from 'jwt-decode';

// stores accessToken
export const accessToken = writable(null);

// stores decoded accessToken
export const decodedAccessToken = derived(accessToken, $accessToken => {
    try {
        return jwt_decode($accessToken);
    } catch {
        return {};
    }
});
