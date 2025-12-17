// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { render } from '@testing-library/svelte';
import PlaceholderProgressBarCell from './PlaceholderProgressBarCell.svelte';

describe('PlaceholderProgressBarCell', () => {
    test('renders TextCell if data.placeholder is not empty', () => {
        const data = { placeholder: 'Test text' };
        const { container } = render(PlaceholderProgressBarCell, { props: { data } });

        const progressBar = document.querySelector('[role="progressbar"]');
        const span = document.querySelector('.reset-placeholder');

        expect(span).toBeInTheDocument();
        expect(progressBar).not.toBeInTheDocument();

        expect(container).toMatchSnapshot();
    });

    test('renders ProgressBarCell if data.placeholder is empty', () => {
        const data = { placeholder: '', data: { value: 50 } };
        const { container } = render(PlaceholderProgressBarCell, { props: { data } });

        const progressBar = document.querySelector('[role="progressbar"]');
        const span = document.querySelector('.reset-placeholder');

        expect(span).not.toBeInTheDocument();
        expect(progressBar).toBeInTheDocument();
        expect(container).toMatchSnapshot();
    });
});
