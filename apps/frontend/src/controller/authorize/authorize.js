// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import pageController from '@/core/page/page.js';
import { selectedInteractions as selectedInteractionsStore } from '@/store/interactions.js';
import { get } from 'svelte/store';
import { routes, actionsList } from '@/core/utils/consts.js';
import { postAuthorize } from '@/core/api/api.js';
import { interactionsToAcs } from '@/core/utils/interactions.js';

export default () =>
    // eslint-disable-next-line implicit-arrow-linebreak
    pageController({
        name: 'authorize',
        /**
         * Checks if selectedInteractionsStore contains a valid interaction,
         * or redirects to home page if that is not the case
         */
        start() {
            // Authorize is different from other actions; it has no visual component.
            // It just posts and redirects
            const selected = get(selectedInteractionsStore);
            if (selected.length) {
                const selectedAsAcs = interactionsToAcs(selected, actionsList.authorize);
                postAuthorize(selectedAsAcs);
            }
            this.router.redirect(routes.home);
        }
    });
