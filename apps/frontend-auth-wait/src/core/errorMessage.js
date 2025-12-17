// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { __ } from './ui.js';

/**
 * List of error message targetting the end user
 */
const errorMessages = Object.freeze({
    timeout: {
        get title() {
            return __('Timeout');
        },
        get cause() {
            return __('This page cannot be reached.');
        },
        get remediation() {
            return __('Please reload the page or contact your administrator.');
        }
    },

    noConnection: {
        get title() {
            return __('No connection to the service.');
        },
        get remediation() {
            return __('Please reload the page or contact your administrator.');
        }
    },

    noInternet: {
        get title() {
            return __('No internet connection.');
        },
        get remediation() {
            return __('Please check your internet connection or contact your test administrator.');
        }
    },

    busy: {
        get title() {
            return __('Service busy.');
        },
        get cause() {
            return __('The service is temporarily unavailable due to high traffic load.');
        },
        get remediation() {
            return __('Please wait for a few minutes and try again.');
        }
    },

    unexpected: {
        get title() {
            return __('Unexpected error.');
        },
        get cause() {
            return __('Sorry, an unexpected error happened.');
        },
        get remediation() {
            return __('Please reload the page or contact your administrator.');
        }
    },

    multipleSession: {
        get title() {
            return __('Unexpected error.');
        },
        get cause() {
            return __('The system identified multiple active sessions.');
        },
        get remediation() {
            return __('In order to continue where you left off, please click on the Reload button.');
        }
    }
});

/**
 * Get error messages from an Error
 * @param {Error} err - the original error
 * @returns {Object}
 */
export function getErrorMessage(err) {
    const isFromHTTP = err && typeof err.fetchStatus !== 'undefined';
    if (isFromHTTP) {
        if (err.fetchStatus === 408) {
            return errorMessages.timeout;
        }
        if (err.fetchStatus === 0 && navigator.onLine === false) {
            return errorMessages.noInternet;
        }
        if ([0, 503].includes(err.fetchStatus) && navigator.onLine === true) {
            return errorMessages.noConnection;
        }
        if ([401, 403, 404].includes(err.fetchStatus)) {
            return errorMessages.notAvailable;
        }
        if ([429, 504].includes(err.fetchStatus)) {
            return errorMessages.busy;
        }
        if (err.fetchStatus === 409) {
            return errorMessages.multipleSession;
        }
    }
    return errorMessages.unexpected;
}
