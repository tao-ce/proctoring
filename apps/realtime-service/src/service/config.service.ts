// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

const REAL_TIME_SERVICE_HOST = process.env.REAL_TIME_SERVICE_HOST;
const INTERACTION_STORAGE_PREFIX = process.env.INTERACTION_STORAGE_PREFIX || 'prefix';
const PREFIX_SEPARATOR = process.env.PREFIX_SEPARATOR || '\u2014';
const NAMESPACE = process.env.NAMESPACE;

export class ConfigService {
    getTimerServiceActiveListUrl(): string {
        return `${REAL_TIME_SERVICE_HOST}/timers/active/list`;
    }

    getInteractionStoragePrefix(): string {
        return `${PREFIX_SEPARATOR}${INTERACTION_STORAGE_PREFIX}${PREFIX_SEPARATOR}`;
    }

    getPrefixSeparator(): string {
        return `${PREFIX_SEPARATOR}`;
    }

    getNamespace(): string {
        return `${NAMESPACE}`;
    }
}
