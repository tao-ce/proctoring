// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import error from './error';
import ErrorScreen from '@/component/error/errorScreen/ErrorScreen.svelte';

// mock component to avoid tested to controller actuallly mount them
jest.mock('@/component/error/errorScreen/ErrorScreen.svelte');

describe('error', () => {
    it('error component is mounted on start method', () => {
        /*eslint-disable no-console*/
        // mock console.log so we can check if its called
        console.log = jest.fn();
        /*
         * As JSDOM has an empty document.body on this suite, we must mock it so it contains the
         * requested node on page get@container, to be used as target to mount our component
         */
        document.body.innerHTML = '<div id="page"></div>';

        // extend error controller with page methods, required by router
        const module = error();

        // mount error componente
        module.start({ lti_errormsg: '', lti_errorlog: 'print this', lti_errortitle: '' });

        // check that module.component constains an errorScreen component instance
        expect(module.component.constructor.name).toBe('ErrorScreen');
        expect(ErrorScreen).toHaveBeenCalled();
        expect(console.log).toHaveBeenCalledWith('print this');
    });
});
