// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

export function buildUrl(host, endpoint) {
    if(host.substr(-1) === '/') {
        host = host.substr(0, host.length - 1);
    }

    if(endpoint.substr(0, 1) === '/') {
        endpoint = endpoint.substr(1, endpoint.length);
    }

    return host + '/' + endpoint;
}