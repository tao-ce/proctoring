// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import * as pino from 'pino';

export interface ConfigurationRealtimeService {
    PORT: number;
    SOCKET_PORT: number;
    SOCKET_NAMESPACE: string;
    JWKS_URL: string;
    LOG_LEVEL: pino.Level;
    FIRESTORE_DATABASE_ID: string;
    FIRESTORE_PROJECT_ID: string;
}
