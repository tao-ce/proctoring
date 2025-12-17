// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { ConfigurationRealtimeService } from './models/configuration.model';
import * as pino from 'pino';

export const config: ConfigurationRealtimeService = {
    JWKS_URL: process.env.JWKS_URL || 'http://nextgen_em_auth_server:8080/.well-known/jwks.json',
    PORT: Number(process.env.PORT || 8081),
    SOCKET_PORT: Number(process.env.SOCKET_PORT || 3000),
    SOCKET_NAMESPACE: (process.env.SOCKET_NAMESPACE || '/') as string,
    LOG_LEVEL: (process.env.LOG_LEVEL || 'info') as pino.Level,
    FIRESTORE_DATABASE_ID: process.env.FIRESTORE_DATABASE_ID as string,
    FIRESTORE_PROJECT_ID: process.env.FIRESTORE_PROJECT_ID as string
};
