// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { ConfigService } from './config.service';
import { HttpClientService } from './http.client.service';
import { Identifiable, RealTimeTimer, TimerApiResponse, TimerEnrichable, TimerPosition } from '../models/timer';
import { log } from './logger.service';

interface TimerApiResponseList {
    [key: string]: TimerApiResponse;
}
export class TimerService {
    constructor(
        private config: ConfigService,
        private httpClient: HttpClientService
    ) {}

    async enrichWithTimer(interactions: Map<string, TimerEnrichable>): Promise<Map<string, TimerEnrichable>> {
        if (!this.config.getTimerServiceActiveListUrl().length) {
            return interactions;
        }

        const deliveryExecutionIds: string[] = [...interactions]
            .filter(([_, interaction]) => false !== interaction.data.isTimerExists)
            .map(([_, interaction]) => interaction.deliveryExecutionId);

        log.info(`Get timers for delivery execution Ids: ${deliveryExecutionIds}`);

        const timerData: TimerApiResponseList = deliveryExecutionIds.length
            ? await this.getTimerData(deliveryExecutionIds)
            : {};
        interactions.forEach((interaction: TimerEnrichable) => {
            const timer = timerData[interaction.deliveryExecutionId];
            const isTimerAvailable = !!(timer && Object.keys(timer).length);
            interaction.data.isTimerExists ??= isTimerAvailable;
            if (interaction.data.positionDetails) {
                interaction.data.timers = isTimerAvailable ? this.getActiveTimerDetails(interaction, timer) : null;
            }
        });

        return interactions;
    }

    private async getTimerData(deliveryExecutionIds: string[]): Promise<TimerApiResponseList> {
        try {
            return JSON.parse(
                await this.httpClient.postJson(this.config.getTimerServiceActiveListUrl(), {
                    executionId: deliveryExecutionIds
                })
            ) as TimerApiResponseList;
        } catch (e) {
            return {} as TimerApiResponseList;
        }
    }

    private getActiveTimerDetails(interaction: TimerEnrichable, timer: TimerApiResponse): RealTimeTimer {
        const position: TimerPosition = interaction.data.positionDetails;
        return {
            test: timer.test,
            extra: timer.extra,
            part: this.filterById(position.part.id, timer.testParts),
            section: this.filterById(position.section.id, timer.sections),
            item: this.filterById(position.item.id, timer.items)
        } as RealTimeTimer;
    }

    private filterById(id: string, list: Identifiable[]): Identifiable | null {
        return list?.find(item => item.id === id) || null;
    }
}
