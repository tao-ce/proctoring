// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

export function getValidAcsForm(deliveryExecutionId, subId) {
    return {
        "0[delivery_execution_id]": deliveryExecutionId,
        "0[sub]": subId,
        "0[action]": 'flag',
        "0[incident_time]": '2021-06-18T08:00:00.000Z',
        "0[reason_code]": 10020,
        "0[reason_msg]": 'reasonMsg'
    };
}