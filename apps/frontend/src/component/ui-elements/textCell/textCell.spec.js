// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { render } from '@testing-library/svelte';
import TextCell from './TextCell.svelte';

describe('TextCell', () => {
    it('TextCell should be rendered with just div', () => {
        const { container } = render(TextCell, {
            props: {
                data: {
                    data: 'some text'
                }
            }
        });
        const span = document.querySelector('span');
        const label = document.querySelector('.visually-hidden');

        expect(span).not.toBeInTheDocument();
        expect(label).not.toBeInTheDocument();

        expect(container).toMatchSnapshot();
    });

    it('TextCell should be rendered with span', () => {
        const { container } = render(TextCell, {
            props: {
                data: {
                    data: 'some text',
                    span: 'some span'
                }
            }
        });
        const span = document.querySelector('span');
        expect(span).toBeInTheDocument();
        expect(container).toMatchSnapshot();
    });

    it('TextCell should be rendered with label', () => {
        const { container } = render(TextCell, {
            props: {
                data: {
                    data: 'some text',
                    label: 'some label'
                }
            }
        });
        const label = document.querySelector('.visually-hidden');
        expect(label).toBeInTheDocument();
        expect(container).toMatchSnapshot();
    });
});
