// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { get, writable } from 'svelte/store';
import { getAcsEvents } from '@/services/acsEventsService';

const DEFAULT_PAGE_SIZE = 20;

const initialState = {
    items: [],
    totalResults: 0,
    lastId: [],
    pageSize: DEFAULT_PAGE_SIZE,
    pageNum: 0,
    sortOrder: 'DESC',
    isLoading: false,
    error: null,
    hasLoaded: false
};

function createAcsEventsStore() {
    const acsEventsStore = writable(initialState);

    return {
        get() {
            return get(acsEventsStore);
        },
        set: acsEventsStore.set,
        subscribe: acsEventsStore.subscribe,
        reset() {
            acsEventsStore.set(initialState);
        },
        async loadAcsEvents(assessmentId, options = {}) {
            const currentState = get(acsEventsStore);
            const pageSize = currentState.pageSize || DEFAULT_PAGE_SIZE;
            const pageNum = options.pageNum ?? currentState.pageNum;
            const sortOrder = options.sortOrder ?? currentState.sortOrder;

            acsEventsStore.set({
                items: [],
                totalResults: 0,
                lastId: [],
                pageSize,
                pageNum,
                sortOrder,
                isLoading: true,
                error: null,
                hasLoaded: false
            });

            try {
                const {
                    data = [],
                    totalResults = 0,
                    lastId = []
                } = await getAcsEvents(assessmentId, {
                    pageSize,
                    pageNum,
                    sortOrder
                });

                acsEventsStore.set({
                    items: data,
                    totalResults,
                    lastId,
                    pageSize,
                    pageNum,
                    sortOrder,
                    isLoading: false,
                    error: null,
                    hasLoaded: true
                });
            } catch (error) {
                acsEventsStore.set({
                    items: [],
                    totalResults: 0,
                    lastId: [],
                    pageSize,
                    pageNum,
                    sortOrder,
                    isLoading: false,
                    error,
                    hasLoaded: true
                });
            }
        }
    };
}

export const acsEventsStore = createAcsEventsStore();
