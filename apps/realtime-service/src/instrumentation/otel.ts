// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { getNodeAutoInstrumentations } from '@opentelemetry/auto-instrumentations-node';
import { PinoInstrumentation } from '@opentelemetry/instrumentation-pino';
import { NodeSDK } from '@opentelemetry/sdk-node';
import { config } from '../config/otel';

let sdk: NodeSDK | null = null;

/**
 * Initialize and start the OpenTelemetry SDK.
 * Idempotent - safe to call multiple times.
 * @returns {void}
 */
function startOtel() {
    if (!config.IS_ENABLED || sdk) return;

    sdk = new NodeSDK({
        instrumentations: [
            ...getNodeAutoInstrumentations({
                '@opentelemetry/instrumentation-net': { enabled: false },
                '@opentelemetry/instrumentation-dns': { enabled: false },
                '@opentelemetry/instrumentation-pino': { enabled: false }
            }),
            new PinoInstrumentation({
                disableLogSending: true
            }),
        ]
    });

    sdk.start();
}

/**
 * Shutdown the SDK gracefully and flush pending spans.
 * Call on process exit (e.g. SIGTERM) to avoid losing traces.
 * @returns {Promise<void>}
 */
export async function shutdownOtel() {
    if (sdk) {
        await sdk.shutdown();
        sdk = null;
    }
}

startOtel();
