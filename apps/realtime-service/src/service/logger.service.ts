// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023-2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { IncomingMessage, ServerResponse } from 'http';
import pino from 'pino';
import pinoHttp from 'pino-http';
import { config } from '../config/app';

// minimim log level in hierarchy: trace (10), debug (20), info (30), warn (40), error (50), fatal (60)
export const logLevel = process.env.DEBUG === 'true' ? 'trace' : config.LOG_LEVEL;

export const log = pino({
    level: logLevel
});

const requestLoggerOptions = (enabled = true) => ({
    // reuse existing logger instance
    logger: pino(),
    level: logLevel,
    customLogLevel: function (req: IncomingMessage, res: ServerResponse, err: Error | undefined) {
        if (!enabled) {
            return 'silent';
        } else if (res.statusCode >= 400 && res.statusCode < 500) {
            return 'warn';
        } else if (res.statusCode >= 500 || err) {
            return 'error';
        } else if (res.statusCode >= 300 && res.statusCode < 400) {
            return 'silent';
        }
        return 'info';
    },
    // customize request an output (discard headers etc.)
    serializers: {
        req: pino.stdSerializers.wrapRequestSerializer(req => {
            return {
                id: req.raw.id,
                method: req.raw.method,
                path: req.raw.url,
                headers: {
                    host: req.raw.headers.host,
                    'user-agent': req.raw.headers['user-agent'],
                    referer: req.raw.headers.referer
                }
            };
        }),
        res: pino.stdSerializers.wrapResponseSerializer(res => {
            return {
                statusCode: res.raw.statusCode,
                headers: {
                    'content-type': (res.raw as any).headers['content-type'],
                    'content-length': (res.raw as any).headers['content-length']
                }
            };
        })
    }
});

export const requestLogger = (enabled?: boolean) => {
    if (process.env.DEBUG === 'true') {
        log.info(`DEBUG mode`);
        return pinoHttp();
    }
    return pinoHttp(requestLoggerOptions(enabled));
};
