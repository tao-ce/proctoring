// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License
import { ltiClaims } from '@/core/utils/consts';
import { get } from 'svelte/store';
import { decodedAccessToken } from '@/store/accessToken';

/**
 * Tells if should show 'IP address' column in the current session
 * @returns {Boolean}
 */
export function getShowIPAddress() {
    const accessToken = get(decodedAccessToken);
    return Boolean(
        accessToken[ltiClaims.custom] &&
            accessToken[ltiClaims.custom].extraColumns &&
            Array.isArray(accessToken[ltiClaims.custom].extraColumns) &&
            accessToken[ltiClaims.custom].extraColumns.includes('ip')
    );
}

/**
 * Tells if should hide header (of Monitoring view)
 * @returns {Boolean}
 */
export function getHideHeader() {
    const accessToken = get(decodedAccessToken);
    return Boolean(
        accessToken[ltiClaims.custom]
            && accessToken[ltiClaims.custom].hideHeader
            && accessToken[ltiClaims.custom].hideHeader !== 'false'
    );
}
