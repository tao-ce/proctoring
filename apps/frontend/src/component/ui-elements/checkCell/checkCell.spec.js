// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { render, fireEvent } from '@testing-library/svelte';
import CheckCell from './CheckCell.svelte';

describe('CheckCell', () => {
    it('Checkcell should be rendered', () => {
        render(CheckCell, {
            props: {
                data: {
                    spinner: false
                }
            }
        });

        const input = document.querySelector('input[type="checkbox"]');
        const spinner = document.querySelector('.custom.wrapper.loading');

        expect(input).toBeInTheDocument();
        expect(spinner).not.toBeInTheDocument();
    });

    it('spinner should be rendered', () => {
        render(CheckCell, {
            props: {
                data: {
                    spinner: true
                }
            }
        });

        const input = document.querySelector('input[type="checkbox"]');
        const spinner = document.querySelector('.custom.wrapper.loading');

        expect(input).not.toBeInTheDocument();
        expect(spinner).toBeInTheDocument();
    });

    it('click event on spinner does not propagate', async () => {
        render(CheckCell, {
            props: {
                data: {
                    spinner: true
                }
            }
        });

        const spinner = document.querySelector('.custom.wrapper.loading');
        const clickEvent = new MouseEvent('click', {
            bubbles: true,
            cancelable: true
        });
        clickEvent.stopPropagation = jest.fn();
        await fireEvent(spinner, clickEvent);

        expect(clickEvent.stopPropagation).toHaveBeenCalled();
    });
});
