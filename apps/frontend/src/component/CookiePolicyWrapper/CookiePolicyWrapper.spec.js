// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { render } from '@testing-library/svelte';
import { tick } from 'svelte';
import CookiePolicyWrapper from '@/component/CookiePolicyWrapper/CookiePolicyWrapper.svelte';
import { configurationStore } from '@/store/tenantConfiguration';

jest.mock('@/store/auth', () => {
    const { writable } = require('svelte/store');
    return { user: writable({ userId: 'test-user', tenantId: 'test-tenant' }) };
});

jest.mock('@/store/accessToken', () => {
    const { writable } = require('svelte/store');
    return {
        decodedAccessToken: writable({
            'https://purl.imsglobal.org/spec/lti/claim/custom': {
                portalLaunch: false
            }
        })
    };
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
    beforeEach(() => {
        // Reset to default configuration before each test
        configurationStore.set({
            cookiePolicy: {
                privacyPolicyLink: 'https://privacy.example.com',
                cookiePolicyLink: 'https://cookie.example.com'
            }
        });
    });

    it('renders title, message, and links using imported stub', async () => {
        const { container } = render(CookiePolicyWrapper);
        await tick();
        expect(container).toMatchSnapshot();
    });

    it('renders when display is true', async () => {
        configurationStore.set({
            cookiePolicy: {
                privacyPolicyLink: 'https://privacy.example.com',
                cookiePolicyLink: 'https://cookie.example.com',
                display: true
            }
        });
        const { container } = render(CookiePolicyWrapper);
        await tick();
        // Component should render cookie-policy-content when display is true
        const cookiePolicyContent = container.querySelector('.cookie-policy-content');
        expect(cookiePolicyContent).toBeTruthy();
    });

    it('does not render when display is false', async () => {
        configurationStore.set({
            cookiePolicy: {
                privacyPolicyLink: 'https://privacy.example.com',
                cookiePolicyLink: 'https://cookie.example.com',
                display: false
            }
        });
        const { container } = render(CookiePolicyWrapper);
        await tick();
        // Component should not render when display is false
        expect(container.innerHTML).toBe('<div></div>');
    });
});
