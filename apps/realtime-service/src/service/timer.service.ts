// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

/**
 * This program is free software; you can redistribute it and/or
 * modify it under the terms of the GNU General Public License
 * as published by the Free Software Foundation; under version 2
 * of the License (non-upgradable).
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston, MA  02110-1301, USA.
 *
 * copyright (c) 2023-2025 (original work) open assessment technologies sa ;
 */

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
        log.debug(`Fetching timer data for execution IDs: ${deliveryExecutionIds}`);
        const result: TimerApiResponseList = {};
        try {
            const response = await this.httpClient.postJsonChunk(this.config.getTimerServiceActiveListUrl(), {
                executionId: deliveryExecutionIds
            });

            for await (const timerChunk of response) {
                log.debug(`Received timer data chunk: ${timerChunk}`);
                const { id, ...timer } = JSON.parse(timerChunk);
                result[id] = timer as TimerApiResponse;
            }

            return result;
        } catch (e) {
            log.debug(`Received error from timer service: ${e}`);
            return result;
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
