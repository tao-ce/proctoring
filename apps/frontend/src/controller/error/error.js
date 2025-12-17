// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import pageController from '@/core/page/page';
import ErrorScreen from '@/component/error/errorScreen/ErrorScreen.svelte';
import { __ } from '@oat-sa-private/ui-core';

export default () =>
    // eslint-disable-next-line implicit-arrow-linebreak
    pageController({
        name: 'error',

        /**
         * Error controller
         *
         * It can be called in 2 ways, either internally with a JavaScript Error (internalError)
         * or using LTI parameters
         *
         * @param {Object} params - parameters from the dispatched URL
         * @param {string} [params.lti_errormsg] - Error message to display
         * @param {string} [params.lti_errorlog] - Error message to log
         * @param {string} [params.lti_errortitle] - Title to display on the error page
         */
        start({ lti_errormsg, lti_errorlog, lti_errortitle }) {
            if (lti_errorlog) {
                /*eslint-disable no-console*/
                console.log(lti_errorlog);
            }
            this.component = new ErrorScreen({
                target: this.container,
                props: {
                    title: lti_errortitle || __('Internal server error'),
                    info: lti_errormsg || __('Your session ID has expired. Try to refresh the page or contact the system administrator.')
                }
            });
        }
    });
