// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import cors from 'cors';
import http from 'http';
import express, { Express, Request, Response } from 'express';
import { createSocketServer } from './server/socket';
import { createRestServer } from './server/rest';
import { config } from './config';
import { handleSignal, handleUncaughtException, handleUnhandledRejection } from './service/errorHandling.service';
import jwks from 'jwks-rsa';
import { Server } from 'socket.io';
import { createFirestoreClient } from './service/storage/firestore.client';

const app: Express = express();
const socketApp: Express = express();
const socketServer = http.createServer(socketApp);

const io = new Server(socketServer, {
    cors: {
        origin: '*',
        credentials: true,
        methods: ['GET', 'POST', 'OPTIONS']
    },
    transports: ['websocket']
});
io.of(config.SOCKET_NAMESPACE);

const jwksClient = jwks({
    jwksUri: config.JWKS_URL, //this is the API endpoint; responds with a json key
    cache: true
});

const firestore = createFirestoreClient(config);

app.use(cors());
app.use(express.json());
// Health check endpoint
app.get('/health', (req: Request, res: Response) => {
    res.status(200).json({ status: 'OK', message: 'Service is healthy' });
});

socketApp.use(cors());
socketApp.use(express.json());

const restServer = createRestServer(app, config);
createSocketServer(socketApp, socketServer, io.of(config.SOCKET_NAMESPACE), firestore, jwksClient, config);

['SIGINT', 'SIGTERM', 'SIGQUIT'].forEach(signal => process.on(signal, handleSignal(signal, restServer)));

process.on('uncaughtException', handleUncaughtException);
process.on('unhandledRejection', handleUnhandledRejection);
