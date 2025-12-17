// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License
import { __ } from '@oat-sa-private/ui-core';
import { tabKeys } from '@/core/utils/consts';

/**
 * Get the translated UI label for a tab
 * (based on deliveryExecution.status, but tab can hold several different statuses)
 * @param {String} tabKey
 * @returns {String}
 */
export function getTabLabel(tabKey) {
    const parentTabLabels = {
        [tabKeys.notStarted]: __('Not started'),
        [tabKeys.inProgress]: __('In progress'),
        [tabKeys.paused]: __('Paused'),
        [tabKeys.finished]: __('Finished')
    };
    return parentTabLabels[tabKey] || '';
}