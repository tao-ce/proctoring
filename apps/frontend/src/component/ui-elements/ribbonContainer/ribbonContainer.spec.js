// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import RibbonContainer from './RibbonContainer.svelte';
import { activeRibbon } from '@/store/ribbon';
import { activeTab } from '@/store/navigation';
import { render } from '@testing-library/svelte';
import { tabKeys } from '@/core/utils/consts';

describe('visual test', () => {
    it('renders', () => {
        activeRibbon.set('internetConnection.detected');
        activeTab.set(tabKeys.inProgress);

        const { container } = render(RibbonContainer);

        expect(container).toMatchSnapshot();
    });
});
