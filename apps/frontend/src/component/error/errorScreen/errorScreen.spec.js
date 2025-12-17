// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import ErrorScreen from './ErrorScreen.svelte';
import { render } from '@testing-library/svelte';

describe('ErrorScreen component', () => {
    it('renders', () => {
        const { container } = render(ErrorScreen, {
            title: 'testing error title',
            info: 'testing error info'
        });

        expect(container).toMatchSnapshot();
    });

    it('renders ErrorScreen with expected params', () => {
        render(ErrorScreen, {
            title: 'testing error title',
            info: 'testing error info'
        });

        // check that errorScreen contains the expected title, message and default icon
        expect(document.querySelector('h5').innerHTML).toBe('testing error title');
        expect(document.querySelector('p').innerHTML).toBe('testing error info');
        expect(document.querySelector('svg > title').innerHTML).toBe('Lightning bolt icon');
    });
});
