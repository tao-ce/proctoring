// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import ErrorPopup from './ErrorPopup.svelte';
import { render } from '@testing-library/svelte';

// mock generateElementId function for snapshot
jest.mock('@oat-sa-private/ui-core', () => ({
    __esModule: true,
    generateElementId: jest.fn(nodeName => `tao-${nodeName}-123`),
    __: str => str
}));

describe('ErrorPopup component', () => {
    it('renders', () => {
        const { container } = render(ErrorPopup, {
            message: 'popup for test'
        });

        expect(container).toMatchSnapshot();
    });

    it('renders ErrorPopup component with expected params', () => {
        render(ErrorPopup, {
            message: 'popup for test'
        });

        // check that errorPopup buttons and message are present on generated component
        expect(document.querySelector('button').innerHTML.trim()).toBe('OK');
        expect(document.querySelector('p').innerHTML).toBe('popup for test');
        expect(document.querySelector('h2').innerHTML).toBe('Error');
    });

    it('if error prop is provided - outputs it via console.error', () => {
        const err = new Error('Error message');
        const errorSpy = jest.spyOn(console, 'error').mockImplementation(() => {});

        const { container } = render(ErrorPopup, {
            message: err.message,
            error: err
        });

        expect(container).toMatchSnapshot();
        expect(errorSpy).toBeCalledWith(err);
    });
});
