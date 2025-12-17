// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { activeTab, resetActiveTab, activeGroup } from './navigation';
import { get } from 'svelte/store';
import { tabKeys } from '@/core/utils/consts';

beforeEach(() => {
    resetActiveTab();
});

describe('navigation store', () => {
    it('activeTab is a writtable store', () => {
        expect.hasAssertions();

        activeTab.set(['foo']);

        expect(get(activeTab)).toEqual(['foo']);
    });

    it('activeGroup is a writtable store', () => {
        expect.hasAssertions();

        activeGroup.set(['foo']);

        expect(get(activeGroup)).toEqual(['foo']);
    });

    it('resetActiveTab sets active tab to default value', () => {
        expect(get(activeTab)).toBe(tabKeys.inProgress);
        activeTab.set(tabKeys.finished);
        expect(get(activeTab)).toBe(tabKeys.finished);
        resetActiveTab();
        expect(get(activeTab)).toBe(tabKeys.inProgress);
    });
});
