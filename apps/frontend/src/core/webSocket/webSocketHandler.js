// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2025 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

/* eslint-disable no-console */

import { update as updateInteractions } from '@/store/interactions';
import { get } from 'svelte/store';
import recoverableErrorsManager from '@/core/recoverableErrorsManager/recoverableErrorsManager';
import { io } from 'socket.io-client';
import { decodedAccessToken as decodedAccessTokenStore } from '@/store/accessToken';
import { ltiClaims } from '@/core/utils/consts';

let socket = null;

/**
 * Inits webSocket connection and sets logic to manage incoming messages. If
 * WS connection was already set, it is closed before starting a new one
 * @param {string} webSocketUrl - webSocket url
 * @param {string} contextId - context Id
 */
export function initWebSocket(webSocketUrl, contextId) {
    if (!webSocketUrl) {
        console.error('invalid socket url', webSocketUrl);
        return;
    }

    console.log('on initWebSocket', webSocketUrl);
    closeWebSocket();

    const jwtToken = get(decodedAccessTokenStore);
    const context = contextId
        ? contextId
        : (jwtToken && jwtToken[ltiClaims.context] && jwtToken[ltiClaims.context]['id']) || 'default_local';
    const isFilterByUserId = jwtToken?.[ltiClaims.custom]?.['filter.byUserId'] === 'true';
    const accessToken = sessionStorage.getItem('accessToken');

    console.log('setting access token to the socket: ', accessToken);

    const socketClientOptions = {
        reconnectionAttempts: 8,
        transports: ['websocket', 'polling'], // dev only! - would prefer default: ['polling', 'websocket']
        auth: {
            token: accessToken
        },
        query: {
            contextId: context
        }
    };

    try {
        const parsedWebSocketUrl = new URL(webSocketUrl);
        if (parsedWebSocketUrl.pathname !== '' && parsedWebSocketUrl.pathname !== '/') {
            socketClientOptions.path = `${parsedWebSocketUrl.pathname}/socket.io`;
        }
    } catch {
        // do nothing if url is simple
    }

    if (isFilterByUserId) {
        socketClientOptions.query.filterByUserId = 'true';
    }
    socket = io(webSocketUrl, socketClientOptions);
    socket.on('status-updates', events => {
        // console.log('message have been sent', JSON.stringify(events));

        Object.entries(events).forEach(event => {
            updateInteractions(event[1].data);
        });
    });

    socket.on('connect_error', () => {
        // eslint-disable-next-line no-console
        console.error('connect_error');
    });
    socket.on('disconnect', () => {
        // eslint-disable-next-line no-console
        console.log('disconnected', socket.id);
    });
    socket.on('unexpected-error', d => {
        // eslint-disable-next-line no-console
        console.error('unexpected-error', d);
    });

    socket.onclose = function (closeEvent) {
        if (closeEvent.code === 1001) {
            recoverableErrorsManager.setOffline();
        }
    };
}

/**
 * Closes websocket connection, in case it is open
 */
export function closeWebSocket() {
    if (socket) {
        socket.disconnect();
    }
}
