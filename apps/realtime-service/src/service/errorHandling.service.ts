// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023-2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { Server } from 'http';
import { log } from './logger.service';
import { config } from '../config/otel';
import { shutdownOtel } from '../instrumentation/otel';
import { ProctoringSocket } from "../models/realtime-model";

export const handleSignal = (signal: NodeJS.Signals | string, server: Server, activeSessions: Set<ProctoringSocket>) => () => {
    log.info(`signal [${signal}] received on process [${process.pid}], closing server.`);
    for (const socket of activeSessions) {
        socket.disconnect();
    }
    server.close(() => {
        const otelTimeout = new Promise((_, reject) =>
            setTimeout(() => reject(new Error('OTel shutdown timeout')), config.SHUTDOWN_TIMEOUT)
        );
        Promise.race([shutdownOtel(), otelTimeout])
            .catch(err => log.error({ err }, 'Error during OTel shutdown'))
            .finally(() => process.exit(0));
    });
    setTimeout(() => {
        process.exit(0);
    }, config.SHUTDOWN_TIMEOUT + 1000).unref();
};

export function handleUncaughtException(err: Error, origin: NodeJS.UncaughtExceptionOrigin) {
    log.fatal(`Uncaught exception: [${err.message}] at: [${origin}] stack: [${err.stack}]`);
    process.exit(1);
}

export function handleUnhandledRejection(reason: unknown, promise: Promise<unknown>) {
    log.fatal(
        `Unhandled rejection: [${(reason as Error).message}] at: [${promise}] stack: [${(reason as Error).stack}]`
    );
    process.exit(1);
}
