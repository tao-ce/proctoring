// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2023 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

/**
 * Convert an action to routeKey
 * @param {string} action - action
 * @returns {string} - converted action to route key
 */
export default function (action) {
    let routeKey = '';
    switch (action) {
        case 'extend_time':
            routeKey = 'extendTime';
            break;
        case 'reset_extra_time':
            routeKey = 'resetExtraTime';
            break;
        case 'update':
            routeKey = 'extend_time';
            break;
        default:
            routeKey = action;
            break;
    }
    return routeKey;
}
