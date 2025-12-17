// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import pageController from '@/core/page/page';
import Monitoring from '@/component/monitoring/Monitoring.svelte';

export default () =>
    // eslint-disable-next-line implicit-arrow-linebreak
    pageController({
        name: 'monitoring',
        /**
         * Renders monitoring page on success.
         * On error, either redirects to return_url if provided on JWT or to proctoring error page.
         * If error is not handled, displays error popup.
         */
        start() {
            // init Monitoring component
            this.component = new Monitoring({
                target: this.container,
                props: {
                    initialSortBy: 'progressPercentage'
                }
            });
        }
    });
