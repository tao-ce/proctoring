// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { accessToken as accessTokenStore, decodedAccessToken as decodedAccessTokenStore } from './accessToken';
import { get } from 'svelte/store';

beforeEach(() => {
    accessTokenStore.set(null);
});

describe('accessToken stores', () => {
    it('accessToken is a writtable store', () => {
        accessTokenStore.set('foo');

        expect(get(accessTokenStore)).toEqual('foo');
    });
    it('decodedAccessToken is a derived store', () => {
        accessTokenStore.set('foo');

        expect(get(decodedAccessTokenStore)).toEqual({});
    });
    it('decodedAccessToken constains decoded accessTokenStore value', () => {
        accessTokenStore.set(
            'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJmb28iOiJmb28ifQ.oT4w1OEuf0R0aOVC2Reetth9XDvwyyjg6aFL6pcxyFg'
        );

        expect(get(decodedAccessTokenStore)).toEqual({ foo: 'foo' });
    });
});
