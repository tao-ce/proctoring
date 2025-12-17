// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { render } from '@testing-library/svelte';
import { tick } from 'svelte';
import CookiePolicyWrapper from '@/component/CookiePolicyWrapper/CookiePolicyWrapper.svelte';

jest.mock('@/store/auth', () => {
    const { writable } = require('svelte/store');
    return { user: writable({ userId: 'test-user', tenantId: 'test-tenant' }) };
});

jest.mock('@/store/tenantConfiguration', () => {
    const { writable } = require('svelte/store');
    return {
        configurationStore: writable({
            cookiePolicy: {
                privacyPolicyLink: 'https://privacy.example.com',
                cookiePolicyLink: 'https://cookie.example.com'
            }
        })
    };
});

jest.mock('@oat-sa-private/ui-core/encrypting/sha256.js', () => ({
    stringToSha256: str => Promise.resolve(str)
}));

describe('CookiePolicyWrapper', () => {
    it('renders title, message, and links using imported stub', async () => {
        const { container } = render(CookiePolicyWrapper);
        await tick();
        expect(container).toMatchSnapshot();
    });
});
