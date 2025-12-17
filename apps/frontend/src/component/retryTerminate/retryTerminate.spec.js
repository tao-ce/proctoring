// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import RetryTerminate from './RetryTerminate.svelte';
import { retryingAcs as retryingAcsStore } from '@/store/retryingAcs';
import { render } from '@testing-library/svelte';
import { actionsList } from '@/core/utils/consts';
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
        action: actionsList.terminate,
        incident_time: '2021-01-01 13:00:00',
        reason_code: Object.keys(getSubcategories().environment)[0],
        reason_msg: 'Comment A'
    },
    {
        delivery_execution_id: 2,
        userName: 'User B',
        sub: 2,
        action: actionsList.terminate,
        incident_time: '2021-01-01 13:00:00',
        reason_code: Object.keys(getSubcategories().environment)[0],
        reason_msg: 'Comment B'
    }
];

describe('RetryTerminate component rendering', () => {
    it('renders correctly', () => {
        retryingAcsStore.set([mockedRetryingAcsA, mockedRetryingAcsB]);
        const { container } = render(RetryTerminate);
        expect(container).toMatchSnapshot();
    });
});
