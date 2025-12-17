// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import dynamicKeys, { setLdsTranslations } from './dynamicKeys.js';

jest.mock('@oat-sa-private/ui-core', () => ({
    __: jest.fn(() => 'it works')
}));

describe('dynamic keys', () => {
    it('returns translated keys', () => {
        const res = dynamicKeys();
        expect(res['nrps-error-solved']).toBe('it works');
    });

    it('returns translated keys for LDS keys', () => {
        const res = setLdsTranslations();
        expect(res['ALL']).toBe('it works');
    });
});
