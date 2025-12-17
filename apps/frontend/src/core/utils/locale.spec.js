// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License
import { __ } from '@oat-sa-private/ui-core';
import { locale } from './locale.js';

describe('Locale', () => {
    beforeEach(() => {
        jest.clearAllMocks();
    });

    it('should load dictionary for requested locale', async () => {
        const dictionary = { default: 'test' };
        jest.spyOn(locale, 'loadDictionary').mockResolvedValue(dictionary);

        const result = await locale.loadDictionary('en-US');
        expect(result).toBe(dictionary);
        expect(locale.loadDictionary).toHaveBeenCalledWith('en-US');
    });

    it('should set and get application locale', async () => {
        jest.spyOn(__, 'setLocale').mockResolvedValue();
        jest.spyOn(__, 'setP11nRules').mockResolvedValue();
        jest.spyOn(__, 'setFallbackLocale').mockResolvedValue();

        const langCode = 'fr-BE';
        await locale.setApplicationLocale(langCode);
        expect(locale.getApplicationLocale()).toBe(langCode);
        expect(__.setLocale).toHaveBeenCalledWith(langCode);
        expect(__.setP11nRules).toHaveBeenCalledWith(langCode);
        expect(__.setFallbackLocale).toHaveBeenCalledWith('fr-FR');
    });

    it('should set lang attribute on html tag', () => {
        const langCode = 'es-ES';
        locale.setLangAttribute(langCode);
        expect(document.documentElement.getAttribute('lang')).toBe(langCode);
    });

    describe('getLocaleFallback', () => {
        test.each([
            ['ca-ES', 'val-ES'],
            ['de-AT', 'de-DE'],
            ['en-GB', 'en-US'],
            ['es-AR', 'es-ES'],
            ['fr-BE', 'fr-FR'],
            ['nl-BE', 'nl-NL'],
            ['pt-PT', 'pt-BR'],
            ['val-ES', 'es-ES'],
            [void 0, 'en-US'],
        ])('returns correct fallback locale for %s', (inputLocale, expectedFallbackLocale) => {
            expect(locale.getLocaleFallback(inputLocale)).toBe(expectedFallbackLocale);
        });
    });
});
