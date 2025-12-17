// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import jwtEncode from 'jwt-encode';
import { ltiClaims } from './consts.js';

/**
 * Helper function, for use in unit tests
 * @param {*} nrpsClaim
 * @param {*} contextClaim
 * @param {*} customClaim
 * @returns {String} encoded JWT
 */
export function getJwtWithClaims(nrpsClaim, contextClaim, customClaim) {
    const data = {};
    if (nrpsClaim) {
        data[[ltiClaims.nrps]] = nrpsClaim;
    }
    if (contextClaim) {
        data[[ltiClaims.context]] = contextClaim;
    }
    if (customClaim) {
        data[[ltiClaims.custom]] = customClaim;
    }
    return jwtEncode(data, 'secret');
}

/**
 * Helper function, for use in unit tests
 * @param {String[]} availableActions
 * @returns {String} encoded JWT
 */
export function getJwtWithActions(availableActions = []) {
    return getJwtWithClaims(null, null, {
        availableActions
    });
}
