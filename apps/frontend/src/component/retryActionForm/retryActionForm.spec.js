// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import RetryActionForm from './RetryActionForm.svelte';
import { render, fireEvent } from '@testing-library/svelte';
import { retryingAcs as retryingAcsStore } from '@/store/retryingAcs';
import { rejectedAcs as rejectedAcsStore } from '@/store/acs';
import { get } from 'svelte/store';
import { actionsList, routes } from '@/core/utils/consts';
import router from '@/core/router/router';
import { getSubcategories } from '@/component/report/dropdownOptions';

jest.mock('@/core/api/api', () => ({
    default: jest.fn(() => Promise.resolve()),
    postAcs: jest.fn(() => Promise.resolve())
}));

jest.mock('moment', () => {
    const moment = jest.requireActual('moment');

    return { default: moment, __esModule: true };
});

jest.mock('moment/locale/ru', () => ({
    defineLocale: jest.fn(() => {})
}));

const [mockedRetryingAcsA, mockedRetryingAcsB] = [
    {
        delivery_execution_id: 1,
        userName: 'User A',
        sub: 1,
        action: actionsList.report,
        incident_time: '2021-01-01 13:00:00',
        reason_code: Object.keys(getSubcategories().environment)[0],
        reason_msg: 'Comment A'
    },
    {
        delivery_execution_id: 2,
        userName: 'User B',
        sub: 2,
        action: actionsList.report,
        incident_time: '2021-01-01 13:00:00',
        reason_code: Object.keys(getSubcategories().environment)[0],
        reason_msg: 'Comment B'
    }
];

describe('RetryActionForm component rendering', () => {
    it('renders correctly', () => {
        retryingAcsStore.set([mockedRetryingAcsA, mockedRetryingAcsB]);
        const { container } = render(RetryActionForm);
        expect(container).toMatchSnapshot();
    });

    it('outputs correct messages for single failed report', () => {
        retryingAcsStore.set([mockedRetryingAcsA]);
        const { container } = render(RetryActionForm);

        expect(container.querySelector('form .error-block')).toHaveTextContent(
            `Something went wrong and the task couldn't be performed. Please retry or cancel the report process for ${mockedRetryingAcsA.userName}`
        );
        expect(container.querySelector('form .form-header p')).toHaveTextContent(
            `Failed report: ${mockedRetryingAcsA.userName}`
        );
    });

    it('outputs correct messages for multiple failed reports', () => {
        const mocks = [mockedRetryingAcsA, mockedRetryingAcsB];
        retryingAcsStore.set(mocks);
        const { container } = render(RetryActionForm);

        expect(container.querySelector('form .error-block')).toHaveTextContent(
            "Something went wrong and the task couldn't be performed. Please retry or cancel the report process for these test takers"
        );
        expect(container.querySelector('form .form-header p')).toHaveTextContent(`Failed reports (${mocks.length})`);
    });
});

describe('RetryActionForm behaviour', () => {
    it('clears rejectedAcs store and redirects to home page on abort button click', async () => {
        router.goBack = jest.fn();
        retryingAcsStore.set([mockedRetryingAcsA]);
        rejectedAcsStore.set([mockedRetryingAcsA]);
        const { container } = render(RetryActionForm);

        const abortButton = container.querySelector('form button.secondary');
        await fireEvent.click(abortButton);
        expect(get(rejectedAcsStore)).toHaveLength(0);
        expect(router.goBack).toHaveBeenCalled();
    });

    it('clears rejectedAcs store and redirects to home page on submit button click', async () => {
        router.redirect = jest.fn();
        retryingAcsStore.set([mockedRetryingAcsA]);
        rejectedAcsStore.set([mockedRetryingAcsA]);
        const { container } = render(RetryActionForm);

        const retryButton = container.querySelector('form button[type="submit"]');
        await fireEvent.click(retryButton);
        expect(get(rejectedAcsStore)).toHaveLength(0);
        expect(router.redirect).toHaveBeenCalledWith(routes.home);
    });
});
