// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { Server } from 'http';
import { log } from './logger.service';

export const handleSignal = (signal: NodeJS.Signals | string, server: Server) => () => {
    log.info(`signal [${signal}] received on process [${process.pid}], closing server.`);
    server.close(() => process.exit(0));
    setTimeout(() => {
        process.exit(0);
    }, 1000).unref();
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
