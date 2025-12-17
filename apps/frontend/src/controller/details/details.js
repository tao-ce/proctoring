// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import pageController from '@/core/page/page';
import Details from '@/component/details/Details.svelte';
import { selectedInteractions as selectedInteractionsStore } from '@/store/interactions';
import { get } from 'svelte/store';
import { routes } from '@/core/utils/consts';

export default () =>
    // eslint-disable-next-line implicit-arrow-linebreak
    pageController({
        name: 'details',
        /**
         * Checks if selectedInteractionsStore contains a valid interaction and renders it,
         * or redirects to home page if that is not the case
         */
        start() {
            if (get(selectedInteractionsStore).length === 1) {
                this.component = new Details({
                    target: this.container
                });
            } else {
                this.router.redirect(routes.home);
            }
        }
    });
