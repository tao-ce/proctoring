// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { render, fireEvent } from '@testing-library/svelte';
import IconButtonCell from './IconButtonCell.svelte';

describe('IconButtonCell', () => {
    it('IconButtonCell should be rendered', () => {
        const { container } = render(IconButtonCell, {
            props: {
                data: {
                    icon: 'cogwheel-16'
                }
            }
        });
        expect(container).toMatchSnapshot();
    });

    it('IconButtonCell is not rendered if hidden=true', () => {
        const { container } = render(IconButtonCell, {
            props: {
                data: {
                    icon: 'cogwheel-16',
                    hidden: true
                }
            }
        });
        expect(container).toMatchSnapshot();
    });

    it('click event propagates', async () => {
        const { component } = render(IconButtonCell, {
            props: {
                data: {
                    icon: 'cogwheel-16',
                    actionType: 'foo'
                }
            }
        });
        const actionSpy = jest.fn();
        component.$on('action', actionSpy);

        const iconButton = document.querySelector('.icon');
        const clickEvent = new MouseEvent('click', {
            bubbles: true,
            cancelable: true
        });
        clickEvent.stopPropagation = jest.fn();

        await fireEvent(iconButton, clickEvent);

        expect(clickEvent.stopPropagation).toHaveBeenCalled();
        expect(actionSpy).toHaveBeenCalled();
        expect(actionSpy.mock.calls[0][0].detail).toEqual({ type: 'foo' });
    });
});
