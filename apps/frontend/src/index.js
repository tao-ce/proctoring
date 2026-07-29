// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import router from '@/core/router/router';
import routingTable from '@/core/routingTable/routingTable';
import { __ } from '@oat-sa-private/ui-core';
import { appLocaleFallback, locale } from '@/core/utils/locale';
import { ltiClaims } from '@/core/utils/consts';
import { accessToken as accessTokenStore, decodedAccessToken as decodedAccessTokenStore } from '@/store/accessToken';
import { configurationStore } from '@/store/tenantConfiguration';
import { get } from 'svelte/store';
import { initWebSocket } from '@/core/webSocket/webSocketHandler';
import env from '@/config/env';
import { user } from '@/store/auth';
import { setMomentLocale } from './core/utils/setMomentLocale';
import { refreshAccessToken } from './core/accessToken/accessToken';

//register the dictionary loaders with dictionary content for the requested locale
__.setDictionaryLoader(requestedLocale =>
    locale
        .loadDictionary(requestedLocale)
        .catch(() => locale.loadDictionary(appLocaleFallback))
        .then(dictionaryModule => dictionaryModule.default)
);
__.setP11nRulesLoader(requestedLocale =>
    locale
        .loadDictionary(requestedLocale)
        .catch(() => locale.loadDictionary(appLocaleFallback))
        .then(dictionaryModule => dictionaryModule.p11nRules)
);
Promise.resolve()
    .then(async () => {
        try {
            await refreshAccessToken();
        } catch {
            // the routes like /error are not always supposed to contain the token, as they can be formed by backend
        }
        if (get(accessTokenStore)) {
            const jwtToken = get(decodedAccessTokenStore);
            const code =
                (jwtToken[ltiClaims.launch_presentation] && jwtToken[ltiClaims.launch_presentation]['locale']) ||
                appLocaleFallback;
            const localeCode = code.toLowerCase();
            await locale.setApplicationLocale(code);
            locale.setLangAttribute(code);

            await setMomentLocale(localeCode);

            await configurationStore.updateConfigurationData();
        }
    })
    .then(() => {
        user.updateInfo();
        router.start(routingTable);

        initWebSocket(env('WS_URL'));
    })
    // eslint-disable-next-line no-console
    .catch(console.error);
