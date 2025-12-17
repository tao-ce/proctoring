// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import cors from 'cors';
import express, { Express } from 'express';
import { log, logLevel, requestLogger } from '../service/logger.service';
import { ConfigurationRealtimeService } from '../models/configuration.model';

export function createRestServer(app: Express, config: ConfigurationRealtimeService) {
    app.use(cors());
    app.use(express.json());
    app.use(requestLogger);

    return app.listen(config.PORT, () => {
        log.info(`Rest server listening on: ${config.PORT}`);
        log.info(`logLevel: ${logLevel}`);
    });
}
