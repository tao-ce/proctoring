// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { cookiePolicyConfig } from '@/component/CookiePolicyWrapper/cookiePolicyConfig';

jest.mock('@oat-sa-private/ui-core', () => ({
    __: jest.fn(str => `[translated] ${str}`)
}));

describe('cookiePolicyConfig', () => {
    it('should return an object with correct keys and translated values', () => {
        const config = cookiePolicyConfig();

        expect(config).toHaveProperty('title');
        expect(config).toHaveProperty('message');
        expect(config).toHaveProperty('options');
        expect(config).toHaveProperty('privacyPolicyLink');
        expect(config).toHaveProperty('cookiePolicyLink');

        expect(config.title).toMatch(/^\[translated\]/);
        expect(config.message).toMatch(/^\[translated\]/);

        expect(Array.isArray(config.options)).toBe(true);
        expect(config.options).toHaveLength(2);

        for (const option of config.options) {
            expect(option.label).toMatch(/^\[translated\]/);
            expect(option.description).toMatch(/^\[translated\]/);
            expect(typeof option.value).toBe('string');
            expect(typeof option.required).toBe('boolean');
        }

        expect(config.privacyPolicyLink.label).toMatch(/^\[translated\]/);
        expect(config.cookiePolicyLink.label).toMatch(/^\[translated\]/);
        expect(config.privacyPolicyLink.url).toBe('https://www.taotesting.com/about/privacy/');
        expect(config.cookiePolicyLink.url).toBe('https://www.taotesting.com/about/privacy/');
    });

    it('should call the translation function for all labels and messages', () => {
        const { __ } = require('@oat-sa-private/ui-core');
        __.mockClear();

        cookiePolicyConfig();

        // title, message, 2 labels, 2 descriptions, 2 links = 8 total
        expect(__).toHaveBeenCalledTimes(8);
        expect(__).toHaveBeenCalledWith('Cookie Policy');
        expect(__).toHaveBeenCalledWith('Privacy Policy');
        expect(__).toHaveBeenCalledWith('Essential Cookies');
        expect(__).toHaveBeenCalledWith('Analytics Cookies');
    });
});
