// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { context, trace, SpanStatusCode } from '@opentelemetry/api';
const tracer = trace.getTracer('socket.io-session');
import { log } from '../service/logger.service';
import { Jwt, ProctoringSocket } from '../models/realtime-model';
import { Server } from 'http';
import cors from 'cors';
import express, { Express } from 'express';
import { ConfigurationRealtimeService } from '../models/configuration.model';
import { ConfigService, HttpClientService, InteractionStateService, TimerService } from '../service';
import { debounce, interval } from 'rxjs';
import { decode, verify } from 'jsonwebtoken';

export const activeSessions = new Set<ProctoringSocket>();

export function createSocketServer(
    socketApp: Express,
    socketServer: Server,
    io: any,
    firebase: FirebaseFirestore.Firestore,
    jwksClient: any,
    config: ConfigurationRealtimeService
) {
    socketApp.use(cors());
    socketApp.use(express.json());

    const httpClient = new HttpClientService();
    const appConfig = new ConfigService();
    const timerService = new TimerService(appConfig, httpClient);
    const interactionStateService = new InteractionStateService(firebase, timerService, appConfig);

    io.use(function (socket: ProctoringSocket, next: any) {
        if (socket.handshake.auth && socket.handshake.auth.token) {
            const token = socket.handshake.auth.token;
            const decodedToken = decode(token, { complete: true });
            const kid = decodedToken?.header.kid;

            jwksClient.getSigningKey(kid, (error: any, key: any) => {
                if (error) throw error;
                const signingKey = key.publicKey || key.rsaPublicKey;
                try {
                    log.debug('validating with signing key');
                    const valid = verify(token, signingKey, { algorithms: ['RS256'], clockTolerance: 30 });
                    if (valid) {
                        log.debug('token is valid');
                        next();
                    }
                } catch (err) {
                    const message = (<Error>err).message;
                    log.error(`Authentication error when validating token: ${message}`);
                    next(new Error(`Authentication error when validating token: ${message}`));
                }
            });
        } else {
            const err = new Error('Authentication error');
            log.error(err);
            next(err);
        }
    });

    io.on('connection', (socket: ProctoringSocket) => {
        const token = socket.handshake?.auth?.token;
        const decodedToken = decode(token);
        const tenantId: string | undefined = (decodedToken as Jwt)?.tenant_id as string;
        const contextId: string | undefined = socket?.handshake?.query?.contextId as string;
        const isFilterByUserId: boolean = (socket?.handshake?.query?.filterByUserId as string) === 'true';
        let contextIds: string[] = [];

        if (contextId === 'all_contexts') {
            contextIds = (decodedToken as any)['https://purl.imsglobal.org/spec/lti/claim/custom'][
                'groups.allContexts'
            ];
            contextIds = contextIds?.map((ctx: any) => ctx.id);
        } else if (contextId) {
            contextIds.push(contextId);
        }

        const root = tracer.startSpan('TAO Proctoring Live Monitoring Session', {
            attributes: {
                'socket.io.id': socket.id,
                'socket.io.namespace': socket.nsp.name,
                contextIds
            },
        });
        const ctx = trace.setSpan(context.active(), root);
        activeSessions.add(socket);

        context.with(ctx, () => {
            socket.on('disconnect', reason => {
                context.with(ctx, () => {
                    try {
                        log.info(`${socket.id} user disconnected`);
                        interactionStateService.destructor({ contextIds, tenantId });
                        log.info('proctoring session has been stopped contextIds[%o] and tenantId[%s]', contextIds, tenantId);
                    } finally {
                        root.setAttribute('socket.io.disconnect.reason', reason);
                        activeSessions.delete(socket);
                        root.end();
                    }
                });
            });
            socket.on('error', (err) => {
                root.recordException(err);
                root.setStatus({ code: SpanStatusCode.ERROR });
            });

            log.info(`establishing connection for contexts[${contextIds}] and tenantId[${tenantId}]`);
            if (tenantId && contextIds?.length > 0) {
                interactionStateService
                    .getState({ contextIds, tenantId, isFilterByUserId })
                    .then(observable =>
                        observable
                            ?.pipe(debounce(() => interval(1000)))
                            .subscribe(list => socket.emit('status-updates', Array.from(list.values())))
                    )
                    .catch(e => {
                        log.error(`Unexpected error: ${(<Error>e).message}`);
                    });
            }
        });
    });

    socketServer.listen(config.SOCKET_PORT, () => {
        log.info(`Socket server listening on ${config.SOCKET_PORT}`);
        log.info(`Connecting to Firestore on: ${config.FIRESTORE_PROJECT_ID}`);
    });
}
