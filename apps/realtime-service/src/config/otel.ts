// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { TelemetryConfiguration } from '../models/telemetry.model';
export const config: TelemetryConfiguration = {
    IS_ENABLED: process.env.OTEL_SDK_ENABLED === 'true',
    SHUTDOWN_TIMEOUT: parseInt(process.env.OTEL_SHUTDOWN_TIMEOUT_MS || '5000')
};
