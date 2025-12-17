// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { checkCorrectACSRequest } from '../modules/apiRequest.js';
import { getJwt } from '../modules/jwt.js';
import { buildUrl } from '../modules/url.js';

import { configLoader } from 'tao-k6-core';
import { group, sleep } from 'k6';
import { Counter } from 'k6/metrics';

export const requests = new Counter('http_reqs');

let config = configLoader.loadEnvironmentConfig();
// eslint-disable-next-line no-undef
config.custom = configLoader.loadFileConfig(__ENV.CUSTOM_FILE);

const privateKey = open(config.application.jwt.privateKeyPath);

export function setup() {
    return {
        config: config
    };
}

export const options = {
    //stages: config.options.stages,
    thresholds: config.options.thresholds,
    vus: config.options.scenarios.scenario1.vus,
    iterations: config.options.scenarios.scenario1.iterations,
    //duration: config.options.scenarios.scenario1.maxDuration
};

export default function (setupData) {
    group(`Testing: ${setupData.config.application.url}`, function () {
        group('ACS request is working', function () {
            let acsUrl = buildUrl(setupData.config.application.url, setupData.config.application.acs.endpoint);
            let targetLinkUrl = buildUrl(setupData.config.application.url, setupData.config.application.jwt.targetLinkEndpoint);
            let jwt = getJwt(setupData.config.application.contextId, targetLinkUrl, setupData.config.application.jwt.issuer, privateKey, setupData.config.application.jwt.privateKeyID);

            checkCorrectACSRequest(acsUrl, setupData.config.application.acs, jwt);
            sleep(setupData.config.custom.intervalBetweenActions);
        });
    });
}
