// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { __ } from '@oat-sa-private/ui-core';

let storedLangCode;

// values must be paths in app's locale folder
const localeFallbacks = {
    'ca': 'val-ES',
    'de': 'de-DE',
    'en': 'en-US',
    'es': 'es-ES',
    'fr': 'fr-FR',
    'nl': 'nl-NL',
    'pt': 'pt-BR',
    'val': 'es-ES',
};

export const appLocaleFallback = 'en-US';

/**
 * Encapsulates functions to set the locale
 */
export const locale = {
    /**
     *
     * @param {String} requestedLocale
     * @returns {Promise<module>}
     */
    loadDictionary(requestedLocale) {
        return import(`../../locale/${requestedLocale}/messages.po`);
    },

    /**
     * Get a fallback locale for a given locale
     * Useful for filling missing or partial locale dictionaries in i18n module
     * @example getLocaleFallback('es-MX') // => 'es-ES'
     *
     * @param {string} langCode in BCP47 format
     * @returns {string} another locale
     */
    getLocaleFallback(langCode = 'en-US') {
        const localePrefix = langCode.split('-')[0];
        return localeFallbacks[localePrefix] || 'en-US';
    },

    /**
     * Set the application locale.
     * @async
     * @param {String} langCode - unified language key.
     * @returns {void}
     */
    async setApplicationLocale(langCode) {
        storedLangCode = langCode;
        await __.setLocale(langCode);
        await __.setP11nRules(langCode);

        const fallbackLangCode = this.getLocaleFallback(langCode);
        await __.setFallbackLocale(fallbackLangCode);
    },

    /**
     * Get the application locale.
     *
     * @returns {String} locale - previously set locale.
     */
    getApplicationLocale() {
        return storedLangCode;
    },

    /**
     * Sets the lang attribute on html tag
     *
     * @param {String} langCode - unified language key.
     */
    setLangAttribute(langCode) {
        document.documentElement.setAttribute('lang', langCode);
    }
};
