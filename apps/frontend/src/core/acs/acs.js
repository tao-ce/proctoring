// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License
import * as Types from '../../core/model/types.js'; // eslint-disable-line no-unused-vars
import { actionsList } from '@/core/utils/consts';
import { postAcs } from '@/core/api/api';

/**
 * Makes an ACS request with the given interactions
 * @param {String} action
 * @param {Types.Interaction[]} interactions
 * @returns {Promise} - Request promise
 */
export function postBulkAcs(action, interactions = []) {
    if (!action || !actionsList[action] || !interactions.length) {
        return Promise.reject();
    }
    /** @type {Types.ACSInteraction[]} */
    const actions = interactions.map(interaction => ({
        delivery_execution_id: interaction.deliveryExecution.id,
        userName: interaction.user.name,
        sub: interaction.user.id,
        action,
        incident_time: new Date().toISOString()
    }));

    return postAcs(actions);
}
