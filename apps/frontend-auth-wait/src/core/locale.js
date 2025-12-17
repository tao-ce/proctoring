// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License
import { __ } from './ui.js';

const localeFallback = 'en-US';

/**
 * Dynamically import a dictionary from a locale
 * @param {string} locale - the locale to load
 * @returns {Promise<Object>} resolves with the dictionary
 */
function loadDictionary(locale) {
    //if the locale use the underscore separator, replace it
    if (locale && /^[a-z]{2}_[A-Z]{2}/.test(locale)) {
        locale = locale.replace(/_/g, '-');
    }
    return import(`../locale/${locale}/messages.po`);
}

/**
 * Load locale module, initialize ui-core locale functionality, set document lang
 * @param {String} requestedLocale
 * @returns {Promise}
 */
export function setLocale(requestedLocale) {
    //register the dictionary loader
    __.setDictionaryLoader(locale =>
        loadDictionary(locale)
            .catch(() => loadDictionary(localeFallback))
            .then(dictionaryModule => dictionaryModule.default)
    );
    return __.setLocale(requestedLocale || localeFallback).then(() => {
        document.documentElement.lang = __.getLocale();
    });
}
