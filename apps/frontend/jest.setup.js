// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2023 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License
import '@testing-library/jest-dom/extend-expect';

global.ResizeObserver = require('resize-observer-polyfill');
global.fetch = require('jest-fetch-mock');
global.URL.createObjectURL = jest.fn();

/**
 * Svelte preprocessor imports flatpickr default function as expected but
 * unexpectedly Jest imports undefined from flatpickr dependency,
 * so we need to mock the imported modules and use them for testing.
 */
jest.mock('@oat-sa-private/ui-components/dateTimePicker/l10n.js', () => ({
    default: jest.fn().mockResolvedValue({})
}));
jest.mock('flatpickr', () => {
    const flatpickr = jest.requireActual('flatpickr');
    return { default: flatpickr };
});
