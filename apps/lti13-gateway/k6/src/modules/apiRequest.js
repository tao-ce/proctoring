// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { getValidAcsForm } from './request.js';

import http from 'k6/http';
import { check } from 'k6';

export function checkCorrectACSRequest(url, acsData, jwt) {
    let res = http.post(
        url,
        getValidAcsForm(acsData.deliveryExecutionId, acsData.sub),
        generateParameters(jwt)
    );

    check(res, {
        'status is 200': r => r.status === 200,
        'response body is success': r => r.body && r.json()[acsData.deliveryExecutionId].success === true
    });
}

function generateParameters(jwt) {
    return {
        headers: {
            'Authorization': "Bearer " + jwt,
        },
    }
}