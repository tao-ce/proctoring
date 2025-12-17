// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { getErrorMessage } from '../errorMessage.js';

describe('getErrorMessage', () => {
    const getFetchError = status => {
        const err = new Error('oops');
        err.fetchStatus = status;
    };

    it('returns unexpected error message by default', () => {
        expect(getErrorMessage(null)).toMatchSnapshot();
        expect(getErrorMessage('Oops')).toMatchSnapshot();
        expect(getErrorMessage(new TypeError('oops'))).toMatchSnapshot();
    });

    it('returns offline message if offline', () => {
        jest.spyOn(navigator, 'onLine', 'get').mockReturnValueOnce(false);
        expect(getErrorMessage(getFetchError(0))).toMatchSnapshot();

        jest.spyOn(navigator, 'onLine', 'get').mockReturnValueOnce(true);
        expect(getErrorMessage(getFetchError(0))).toMatchSnapshot();
    });

    test.each([[500], [408], [503], [401], [403], [404], [429], [504], [409]])(
        'returns mesage for http status %s',
        status => {
            expect(getErrorMessage(getFetchError(status))).toMatchSnapshot();
        }
    );
});
