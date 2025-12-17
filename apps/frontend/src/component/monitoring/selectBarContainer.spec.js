// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2023 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import SelectBarContainer from './SelectBarContainer.svelte';
import { tick } from 'svelte';
import { render, fireEvent } from '@testing-library/svelte';
import { activeTab } from '@/store/navigation';
import { accessToken as accessTokenStore } from '@/store/accessToken';
import { tabKeys } from '@/core/utils/consts';
import { getJwtWithActions } from '@/core/utils/jwt';

// mock env function to return 1, required for feature flag checks
jest.mock('@/config/env', () => ({
    __esModule: true,
    default: jest.fn(() => 1)
}));

let rows = [];
let interactions = [];
const jwtWithReportAndTerminate = getJwtWithActions(['report', 'terminate', 'extend_time']);
beforeEach(() => {
    rows = [[{ checked: false, key: 'dx1' }], [{ checked: false, key: 'dx2' }]];
    interactions = [{ deliveryExecution: { id: 'dx1' } }, { deliveryExecution: { id: 'dx2' } }];
    accessTokenStore.set(jwtWithReportAndTerminate);
    activeTab.set(tabKeys.inProgress);
});

describe('visual test', () => {
    it('renders', () => {
        const { container } = render(SelectBarContainer, { rows });

        expect(container).toMatchSnapshot();
    });
});

describe('SelectBarContainer logic', () => {
    it('clicking on checkbox updates rows and counter', async () => {
        rows = [[{ checked: true, key: 'dx1' }], [{ checked: false, key: 'dx2' }]];

        render(SelectBarContainer, { rows, interactions });

        // all rows unchecked by default
        let checkboxButton = document.querySelector('button');
        let counterSpan = document.querySelector('span[tabindex="0"] span:nth-child(2)');
        expect(checkboxButton).toHaveTextContent('minus');
        expect(counterSpan).toHaveTextContent('1 SELECTED');

        // all rows checked
        await fireEvent.click(checkboxButton);
        checkboxButton = document.querySelector('button');
        counterSpan = document.querySelector('span[tabindex="0"] span:nth-child(2)');
        expect(rows.filter(row => row[0].checked).length).toBe(rows.length);
        expect(checkboxButton).toHaveTextContent('check');
        expect(counterSpan).toHaveTextContent('ALL SELECTED');

        // All rows unchecked
        await fireEvent.click(checkboxButton);
        checkboxButton = document.querySelector('button');
        counterSpan = document.querySelector('span[tabindex="0"] span:nth-child(2)');
        expect(rows.filter(row => row[0].checked).length).toBe(0);
        expect(checkboxButton).toHaveTextContent('unchecked');
        expect(counterSpan).toHaveTextContent('0 SELECTED');
    });

    it('clicking on buttons dispatch expected events', async () => {
        const onBulkAcs = jest.fn();
        const onUpdateRows = jest.fn();
        const { component } = render(SelectBarContainer, { rows, interactions });

        component.$on('bulkAcs', onBulkAcs);
        component.$on('updateRows', onUpdateRows);

        const checkboxButton = document.querySelector('button');
        const reportButton = document.querySelector('button[aria-label="Report"]');

        await fireEvent.click(checkboxButton);
        await fireEvent.click(reportButton);
        expect(onUpdateRows).toBeCalledTimes(1);
        expect(onBulkAcs).toHaveBeenCalled();
    });

    it('available actions can change based on checked interactions', async () => {
        const { component } = render(SelectBarContainer, {
            rows: [[{ checked: true, key: 'dx1' }], [{ checked: true, key: 'dx2' }]],
            interactions: [
                { deliveryExecution: { id: 'dx1' }, isTimerExists: true },
                { deliveryExecution: { id: 'dx2' } }
            ]
        });

        await tick();

        const getExtendTimeButton = () => document.querySelector('button[aria-label^="Extend time"]');
        expect(getExtendTimeButton()).toBeTruthy();

        component.$set({ rows: [[{ checked: false, key: 'dx1' }], [{ checked: true, key: 'dx2' }]] });
        await tick();
        expect(getExtendTimeButton()).toBeFalsy();

        component.$set({ rows: [[{ checked: true, key: 'dx1' }], [{ checked: false, key: 'dx2' }]] });
        await tick();
        expect(getExtendTimeButton()).toBeTruthy();

        component.$set({
            interactions: [
                { deliveryExecution: { id: 'dx1' } },
                { deliveryExecution: { id: 'dx2' }, isTimerExists: true }
            ]
        });
        await tick();
        expect(getExtendTimeButton()).toBeFalsy();
    });
});
