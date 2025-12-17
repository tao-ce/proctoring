// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import moment from 'moment';
import { setMomentLocale } from './setMomentLocale';

describe('setMomentLocale', () => {
    it('should load and set the locale to af (Afrikaans)', async () => {
        await setMomentLocale('af');
        expect(moment.locale()).toBe('af');
    });

    it('should load and set the locale to ar (Arabic)', async () => {
        await setMomentLocale('ar');
        expect(moment.locale()).toBe('ar');
    });

    it('should load and set the locale to zh-cn (Chinese Simplified)', async () => {
        await setMomentLocale('zh-cn');
        expect(moment.locale()).toBe('zh-cn');
    });

    it('should load and set the locale to fr (French)', async () => {
        await setMomentLocale('fr');
        expect(moment.locale()).toBe('fr');
        await setMomentLocale('fr-fr');
        expect(moment.locale()).toBe('fr');
    });

    it('should load and set the locale to de (German)', async () => {
        await setMomentLocale('de');
        expect(moment.locale()).toBe('de');
    });

    it('should load and set the locale to es (Spanish)', async () => {
        await setMomentLocale('es');
        expect(moment.locale()).toBe('es');
        await setMomentLocale('es-es');
        expect(moment.locale()).toBe('es');
    });

    it('should fallback to en (English) if locale is not found', async () => {
        await setMomentLocale('non-existent-locale');
        expect(moment.locale()).toBe('en');
    });

    it('should load and set the locale to ja (Japanese)', async () => {
        await setMomentLocale('ja');
        expect(moment.locale()).toBe('ja');
        await setMomentLocale('ja-jp');
        expect(moment.locale()).toBe('ja');
    });

    it('should load and set the locale to pt-br (Portuguese Brazil)', async () => {
        await setMomentLocale('pt-br');
        expect(moment.locale()).toBe('pt-br');
    });

    it('should load and set the locale to ru (Russian)', async () => {
        await setMomentLocale('ru');
        expect(moment.locale()).toBe('ru');
    });
});
