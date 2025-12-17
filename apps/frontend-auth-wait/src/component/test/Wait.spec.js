// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { tick } from 'svelte';
import { render } from '@testing-library/svelte';
import Wait from '../Wait.svelte';

describe('Wait component', () => {
    it('renders waiting state, then ready state and fires `start-test` on button click', () => {
        const { component, container } = render(Wait, {
            props: {}
        });
        const btnClickSpy = jest.fn();
        component.$on('start-test', btnClickSpy);

        return tick()
            .then(() => {
                expect(container).toMatchSnapshot();
                expect(document.activeElement && document.activeElement.textContent).toBe('Please wait');

                component.$set({ isReady: true });
                return tick();
            })
            .then(() => {
                expect(container).toMatchSnapshot();
                expect(document.activeElement && document.activeElement.textContent).toBe('Your test is ready');

                expect(btnClickSpy).not.toHaveBeenCalled();
                const btn = container.querySelector('button[name="start-test"]');
                expect(btn).toBeTruthy();
                btn.click();
                expect(btnClickSpy).toHaveBeenCalled();

                return tick();
            })
            .then(() => {
                const btn = container.querySelector('button[name="start-test"]');
                expect(btn.disabled).toBe(true);
            });
    });
});
