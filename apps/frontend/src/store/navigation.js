// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License
import { writable } from 'svelte/store';
import { tabKeys } from '@/core/utils/consts';

const defaultTab = tabKeys.inProgress;

export const activeTab = writable(defaultTab);

export const activeGroup = writable();

export function resetActiveTab() {
    activeTab.set(defaultTab);
}
