// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { Firestore, Settings } from '@google-cloud/firestore';
import { ConfigurationRealtimeService } from '../../models/configuration.model';
import { log } from '../../service/logger.service';

export function createFirestoreClient(config: ConfigurationRealtimeService) {
    const settings: Settings = { ignoreUndefinedProperties: true };
    if (config.FIRESTORE_DATABASE_ID) {
        settings.databaseId = config.FIRESTORE_DATABASE_ID;
        log.info('Firestore databaseId: %s', config.FIRESTORE_DATABASE_ID);
    } else {
        log.info('Firestore databaseId is not set, connecting to default database');
    }
    if (config.FIRESTORE_PROJECT_ID) {
        settings.projectId = config.FIRESTORE_PROJECT_ID;
    }

    return new Firestore(settings);
}
