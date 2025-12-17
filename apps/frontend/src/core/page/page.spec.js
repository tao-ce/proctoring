// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import page from './page';
import router from '@/core/router/router';
import error from '@/controller/error/error';

describe('page definition', () => {
    it('page extends the received controller with the required properties', () => {
        const myController = {
            name: 'example of controller',
            start: () => {}
        };
        page(myController);
        expect(myController).toMatchObject({
            name: 'example of controller',
            start: expect.any(Function),
            destroyed: false,
            router: expect.objectContaining({ ...router }),
            prepare: expect.any(Function),
            clean: expect.any(Function),
            destroy: expect.any(Function)
        });
    });
});

describe('Page methods', () => {
    it('gets container ', () => {
        /*
         * As JSDOM has an empty document.body on this suite, we must mock it so it contains the
         * requested node on page get@container, to be used as target to mount our component
         */
        document.body.innerHTML = '<div id="page"></div>';

        // extend error controller with page methods, required by router
        const module = error();

        expect(module.container.getAttribute('id')).toBe('page');
    });

    it('gets router', () => {
        /*
         * As JSDOM has an empty document.body on this suite, we must mock it so it contains the
         * requested node on page get@container, to be used as target to mount our component
         */
        document.body.innerHTML = '<div id="page"></div>';

        // extend error controller with page methods, required by router
        const module = error();

        expect(module.router).toBeDefined();
    });

    it('destroys component', () => {
        /*
         * As JSDOM has an empty document.body on this suite, we must mock it so it contains the
         * requested node on page get@container, to be used as target to mount our component
         */
        document.body.innerHTML = '<div id="page"></div>';

        // extend error controller with page methods, required by router
        const module = error();

        module.start({lti_errormsg: '', lti_errorlog: '', lti_errortitle: ''});
        module.destroy();
        expect(module.destroyed).toBeTrue();
        expect(module.container.innerHTML).toBe('');
    });

    it('cleans component', () => {
        /*
         * As JSDOM has an empty document.body on this suite, we must mock it so it contains the
         * requested node on page get@container, to be used as target to mount our component
         */
        document.body.innerHTML = '<div id="page"></div>';

        // extend error controller with page methods, required by router
        const module = error();

        module.start({lti_errormsg: '', lti_errorlog: '', lti_errortitle: ''});
        module.clean();
        expect(module.container.classList.contains('error')).toBeFalse();
    });
});
