// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023-2024 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { BehaviorSubject } from 'rxjs';
import { Interaction } from '../models/realtime-model';
import { TimerService } from './timer.service';
import { ConfigService } from './config.service';
import { TimerEnrichable } from '../models/timer';
import { log } from './logger.service';
import { getMonitoringExpireTime, refreshProctoringConfig, getMaxRecordsLimit } from './proctoring.config.service';
import { Firestore } from '@google-cloud/firestore';

interface InteractionStateParams {
    contextIds: string[];
    tenantId: string;
    isFilterByUserId?: boolean;
}

interface ItemStateParams extends InteractionStateParams {
    itemContextId: string;
}

export class InteractionStateService {
    private watcherValidationDelay = 5 * 60 * 1000;
    private watcherValidatorEvent?: NodeJS.Timeout;
    private watchers = new Map<string, Set<() => void>>();
    private stateSubject = new Map<string, BehaviorSubject<Map<string, Interaction>>>();

    constructor(
        private firestore: Firestore,
        private timerService: TimerService,
        private config: ConfigService
    ) {}

    destructor(params: InteractionStateParams) {
        const itemContextId = this.createItemContextId(params);
        const watchers = this.watchers.get(itemContextId);
        watchers?.forEach(unsub => unsub && unsub());
        this.watchers.delete(itemContextId);
        if (this.watcherValidatorEvent) {
            clearTimeout(this.watcherValidatorEvent);
            this.watcherValidatorEvent = undefined;
        }
        this.stateSubject.delete(itemContextId);
    }

    public async getState(params: InteractionStateParams) {
        const itemContextId = this.createItemContextId(params);
        await this.createWatcher({ ...params, itemContextId });
        await refreshProctoringConfig(params.tenantId);
        return this.getSubject({ ...params, itemContextId });
    }

    private async getSubject(params: ItemStateParams) {
        const { itemContextId } = params;
        if (!this.stateSubject.has(itemContextId)) {
            this.stateSubject.set(itemContextId, new BehaviorSubject(new Map<string, Interaction>()));
            await this.retrieveInteractionFromStorage(params);
        }
        return this.stateSubject.get(itemContextId);
    }

    private createItemContextId({ contextIds, tenantId }: InteractionStateParams): string {
        const sep = this.config.getPrefixSeparator();
        const prefix = this.config.getInteractionStoragePrefix();
        const contextPart = contextIds.length > 1 ? 'all' : contextIds[0];
        return `${prefix}${tenantId}${sep}${contextPart}${sep}`;
    }

    private isShowingAllContexts(contextIds: string[]): boolean {
        return contextIds.length > 1;
    }

    private async getQueryRefs(params: InteractionStateParams) {
        const expireTime = getMonitoringExpireTime(params.tenantId);
        const showFromTimeStr = expireTime ? new Date(Date.now() - expireTime).toISOString() : undefined;
        const queryRefs = [];
        if (params.isFilterByUserId) {
            let queryRef = this.getBaseQuery(params.tenantId).where('data.user.id', '==', params.contextIds[0]);
            if (showFromTimeStr) {
                queryRef = queryRef.where('data.deliveryExecution.startTs', '>', showFromTimeStr);
            }
            queryRef = queryRef.orderBy('data.deliveryExecution.startTs', 'desc');
            queryRefs.push(queryRef);
            return queryRefs;
        }
        const batchSize = 10;
        const showAllContexts = this.isShowingAllContexts(params.contextIds);
        const contextLimit = Math.round(getMaxRecordsLimit(params.tenantId) / params.contextIds.length);
        for (let startIndex = 0; startIndex < params.contextIds.length; startIndex += batchSize) {
            const batch = params.contextIds.slice(startIndex, startIndex + batchSize);
            let queryRef = this.getBaseQuery(params.tenantId).where('contextId', 'in', batch);
            if (showFromTimeStr) {
                queryRef = queryRef.where('data.deliveryExecution.startTs', '>', showFromTimeStr);
            }
            queryRef = queryRef.orderBy('data.deliveryExecution.startTs', 'desc');
            if (showAllContexts) {
                queryRef = queryRef.limit(contextLimit * batch.length);
            }
            queryRefs.push(queryRef);
        }

        return queryRefs;
    }

    private getBaseQuery(tenantId: string) {
        return this.firestore
            .collection(this.config.getNamespace())
            .doc('stores')
            .collection('proctoring')
            .where('tenantId', '==', tenantId);
    }

    private async retrieveInteractionFromStorage(params: ItemStateParams) {
        const interactions = new Map<string, Interaction>();
        log.debug('fetching proctoring sessions for: %s', params.itemContextId);
        try {
            const queryRefs = await this.getQueryRefs(params);
            for (const queryRef of queryRefs) {
                const snapshot = await queryRef.get();
                snapshot?.forEach(doc => {
                    const interaction = doc.data() as Interaction;
                    if (interaction) {
                        log.debug('Updating interaction for key: %s, value: %o', doc.id, interaction);
                        interactions.set(interaction.deliveryExecutionId, interaction);
                    } else {
                        log.error('Unable to find proctoring session: %s', doc.id);
                    }
                });
            }
        } catch (e: any) {
            log.error(e, 'Cannot fetch proctoring sessions for: %s, error: %s', params.itemContextId, e.message);
        }

        if (interactions.size > 0) {
            const interactionsWithTimers = (await this.timerService.enrichWithTimer(interactions)) as Map<
                string,
                Interaction
            >;
            const subject = await this.getSubject(params);
            subject?.next(interactionsWithTimers);
        }
    }

    private validateWatcher(params: ItemStateParams) {
        if (this.watcherValidatorEvent) {
            clearTimeout(this.watcherValidatorEvent);
        }

        if (!this.watchers.has(params.itemContextId)) {
            this.watchers.delete(params.itemContextId);
            this.createWatcher(params);
            return;
        }

        this.watcherValidatorEvent = setTimeout(() => this.validateWatcher(params), this.watcherValidationDelay);
    }

    private async createWatcher(params: ItemStateParams) {
        const { itemContextId } = params;
        if (this.watchers.has(itemContextId)) {
            log.info('Watcher still present, no recreation need itemContext[%s]', itemContextId);
            return;
        }

        try {
            const queryRefs = await this.getQueryRefs(params);
            for (const queryRef of queryRefs) {
                const observer = queryRef.onSnapshot(
                    querySnapshot => {
                        querySnapshot.docChanges().forEach(change => {
                            if (change.type === 'modified' || change.type === 'added') {
                                try {
                                    const updated = change.doc.data() as Interaction;
                                    log.debug('update::: %o', updated);
                                    this.updateInteraction(params, updated);
                                } catch (e: any) {
                                    log.error(
                                        e,
                                        'Error updating interaction in context: %s. Error: %s',
                                        itemContextId,
                                        e.message
                                    );
                                }
                            }
                            if (change.type === 'removed') {
                                try {
                                    const updated = change.doc.data() as Interaction;
                                    this.getSubject(params).then(subject =>
                                        subject?.getValue().delete(updated.deliveryExecutionId)
                                    );
                                } catch (e: any) {
                                    log.error(
                                        e,
                                        'Error deleting interaction in context: %s. Error: %s',
                                        itemContextId,
                                        e.message
                                    );
                                }
                            }
                        });
                    },
                    err => {
                        log.error(err, 'Watcher error on context: %s, error: %s', itemContextId, err.message);
                    }
                );

                if (!this.watchers.has(itemContextId)) {
                    this.watchers.set(itemContextId, new Set());
                }
                this.watchers.get(itemContextId)?.add(observer);

                this.validateWatcher(params);
            }
        } catch (e: any) {
            log.error(e, 'Error creating watcher observer: %s', e.message);
        }
    }

    private async updateInteraction(params: ItemStateParams, currState: TimerEnrichable) {
        const subject = await this.getSubject(params);
        const interactions = subject?.getValue();
        const { deliveryExecutionId } = currState;
        const prevState = interactions?.get(deliveryExecutionId);
        if (currState.data.isTimerExists === undefined) {
            currState.data.isTimerExists = (prevState as TimerEnrichable)?.data.isTimerExists;
        }
        const enrichedInteractions = await this.timerService.enrichWithTimer(
            new Map([[deliveryExecutionId, currState]])
        );
        currState = enrichedInteractions.get(deliveryExecutionId) as Interaction;
        interactions?.set(deliveryExecutionId, currState as Interaction);
        subject?.next(interactions as Map<string, Interaction>);
        log.debug('got interaction in context: %s, state: %o', params.itemContextId, currState);
    }
}
