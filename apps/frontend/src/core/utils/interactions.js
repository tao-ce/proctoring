// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023-2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import dynamicKeys from '@/locale/dynamicKeys.js';
import * as Types from '../../core/model/types.js'; // eslint-disable-line no-unused-vars
import { __ } from '@oat-sa-private/ui-core';

/**
 * Get the translated UI label for a status
 * @param {Types.DeliveryExecution} deliveryExecution
 * @returns {String}
 */
export function getDxStatusLabel(deliveryExecution = {}) {
    const status = deliveryExecution.status || 'unknown';
    return dynamicKeys()[`status-${status}-label`].toLocaleUpperCase(__.getLocale() || void 0);
}

/**
 * Convert interactions type to ACS interactions
 * @param {Types.Interaction[]} interactions
 * @param {String} action - from actionsList
 * @returns {Types.ACSInteraction[]}
 */
export function interactionsToAcs(interactions, action) {
    if (!interactions || !action) {
        throw new TypeError('interactionsToAcs requires "interactions" and "action" to be defined');
    }

    const now = new Date().toISOString();

    return interactions.map(interaction => ({
        resource_link_id: interaction.resourceLinkId || '',
        delivery_execution_id: interaction.deliveryExecution.id,
        userName: interaction.user.name,
        sub: interaction.user.id,
        action,
        incident_time: now
    }));
}
