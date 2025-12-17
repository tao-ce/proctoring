// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License
import { tick } from 'svelte';
import { render } from '@testing-library/svelte';
import ErrorPage from '../ErrorPage.svelte';

describe('ErrorPage component', () => {
    const { location } = window;

    beforeAll(() => {
        delete window.location;
    });

    afterAll(() => {
        window.location = location;
    });

    it('renders title, cause, remediation', () => {
        const { container } = render(ErrorPage, {
            title: 'Ouch',
            cause: 'Something went wrong',
            remediation: 'Please do something else',
            retry: false
        });
        return tick().then(() => {
            expect(container).toMatchSnapshot();
            expect(document.activeElement && document.activeElement.textContent).toBe('Ouch');
        });
    });

    it('renders retry button which reloads the page', () => {
        expect.assertions(2);
        const { container } = render(ErrorPage, {
            title: 'Error',
            retry: true
        });
        expect(container).toMatchSnapshot();

        const button = container.querySelector('button');
        const reload = jest.fn();
        window.location = {
            reload
        };
        button.click();

        expect(reload).toHaveBeenCalled();
    });
});
