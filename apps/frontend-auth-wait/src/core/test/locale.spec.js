// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

jest.mock('../../locale/en-US/messages.po', () => ({ 'a b c': 'aa bb cc' }));
jest.mock('../../locale/ru-RU/messages.po', () => ({ 'a b c': '1 2 3' }));

import { setLocale } from '../locale.js';
import { __ } from '../ui.js';

describe('setLocale', () => {
    it('initializes i18n, sets lang on document, returns promise', () => {
        const promise = setLocale('ru-RU');
        expect(typeof promise.then).toBe('function');
        return promise.then(() => {
            expect(document.documentElement.lang).toBe('ru-RU');
            expect(__('a b c')).toBe('1 2 3');
        });
    });

    it('fallback locale is en-US', () => {
        const promise = setLocale();
        expect(typeof promise.then).toBe('function');
        return promise.then(() => {
            expect(document.documentElement.lang).toBe('en-US');
            expect(__('a b c')).toBe('aa bb cc');
        });
    });
});
