// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import pageController from '@/core/page/page';
import { selectedInteractions as selectedInteractionsStore } from '@/store/interactions';
import { get } from 'svelte/store';
import { actionsList, routes } from '@/core/utils/consts';
import { postBulkAcs } from '@/core/acs/acs.js';

export default () =>
    // eslint-disable-next-line implicit-arrow-linebreak
    pageController({
        name: 'resume',
        /**
         * Checks if selectedInteractionsStore contains a valid interaction,
         * or redirects to home page if that is not the case
         */
        start() {
            const selected = get(selectedInteractionsStore);
            if (selected.length) {
                // Resume is different from other actions; it has no visual component.
                // It just posts and redirects
                postBulkAcs(actionsList.resume, selected);
            }
            this.router.redirect(routes.home);
        }
    });
