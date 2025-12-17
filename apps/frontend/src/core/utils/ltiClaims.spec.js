// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License
import { accessToken as accessTokenStore } from '@/store/accessToken';
import { getShowIPAddress, getHideHeader } from './ltiClaims.js';
import { getJwtWithClaims } from './jwt.js';

describe('getShowIPAddress', () => {
    const getJwt = customClaim => getJwtWithClaims(null, null, customClaim);

    it('returns true for claim with ip extraColumn', () => {
        accessTokenStore.set(getJwt({ extraColumns: ['ip'] }));
        expect(getShowIPAddress()).toBe(true);

        accessTokenStore.set(getJwt({ extraColumns: ['abc', 'ip'] }));
        expect(getShowIPAddress()).toBe(true);
    });

    it('returns false for claim without ip extraColumn', () => {
        accessTokenStore.set(getJwt({ extraColumns: ['abc'] }));
        expect(getShowIPAddress()).toBe(false);

        accessTokenStore.set(getJwt({ extraColumns: [] }));
        expect(getShowIPAddress()).toBe(false);

        accessTokenStore.set(getJwt({}));
        expect(getShowIPAddress()).toBe(false);

        accessTokenStore.set(getJwt(null));
        expect(getShowIPAddress()).toBe(false);
    });
});

describe('getHideHeader', () => {
    const getJwt = customClaim => getJwtWithClaims(null, null, customClaim);

    it('returns true for claim with hideHeader', () => {
        accessTokenStore.set(getJwt({ hideHeader: true }));
        expect(getHideHeader()).toBe(true);

        accessTokenStore.set(getJwt({ hideHeader: 'true' }));
        expect(getHideHeader()).toBe(true);
    });

    it('returns false for claim without hideHeader', () => {
        accessTokenStore.set(getJwt({ hideHeader: false }));
        expect(getHideHeader()).toBe(false);

        accessTokenStore.set(getJwt({ hideHeader: 'false' }));
        expect(getHideHeader()).toBe(false);

        accessTokenStore.set(getJwt({}));
        expect(getHideHeader()).toBe(false);

        accessTokenStore.set(getJwt(null));
        expect(getHideHeader()).toBe(false);
    });
});
