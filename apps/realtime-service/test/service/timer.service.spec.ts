// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

/**
 * this program is free software; you can redistribute it and/or
 * modify it under the terms of the gnu general public license
 * as published by the free software foundation; under version 2
 * of the license (non-upgradable).
 *
 * this program is distributed in the hope that it will be useful,
 * but without any warranty; without even the implied warranty of
 * merchantability or fitness for a particular purpose.  see the
 * gnu general public license for more details.
 *
 * you should have received a copy of the gnu general public license
 * along with this program; if not, write to the free software
 * foundation, inc., 51 franklin street, fifth floor, boston, ma  02110-1301, usa.
 *
 * copyright (c) 2025 (original work) open assessment technologies sa ;
 */
import { TimerService } from '../../src/service/timer.service';
import { ConfigService } from '../../src/service/config.service';
import { HttpClientService } from '../../src/service/http.client.service';
import { TimerEnrichable } from '../../src/models/timer';
import { Readable } from 'stream';

jest.mock('../../src/service/config.service');
jest.mock('../../src/service/http.client.service');

describe('TimerService', () => {
    let config: jest.Mocked<ConfigService>;
    let httpClient: jest.Mocked<HttpClientService>;
    let service: TimerService;

    beforeEach(() => {
        config = new ConfigService() as jest.Mocked<ConfigService>;
        httpClient = new HttpClientService() as jest.Mocked<HttpClientService>;
        service = new TimerService(config, httpClient);
    });

    it('should return original interactions if timer URL is empty', async () => {
        config.getTimerServiceActiveListUrl.mockReturnValue('');
        const interactions = new Map<string, TimerEnrichable>();
        const result = await service.enrichWithTimer(interactions);
        expect(result).toBe(interactions);
    });

    it('should enrich interactions with timer data', async () => {
        config.getTimerServiceActiveListUrl.mockReturnValue('https://timers.example.com');

        const interactions = new Map<string, TimerEnrichable>();
        interactions.set('i1', {
            deliveryExecutionId: 'd1',
            data: {
                isTimerExists: true,
                positionDetails: {
                    part: { id: 'p1' },
                    section: { id: 's1' },
                    item: { id: 'i1' }
                }
            }
        });

        const ndjson = [
            JSON.stringify({
                id: 'd1',
                test: { id: 't1' },
                extra: { info: 'x' },
                testParts: [{ id: 'p1' }],
                sections: [{ id: 's1' }],
                items: [{ id: 'i1' }]
            }) + '\n'
        ];

        const stream = Readable.from(ndjson.map(str => Buffer.from(str)));
        httpClient.postJsonChunk.mockResolvedValue(stream as never);

        const result = await service.enrichWithTimer(interactions);
        const enriched = result.get('i1')!.data;

        expect(enriched.isTimerExists).toBe(true);
        expect(enriched.timers).toEqual({
            test: { id: 't1' },
            extra: { info: 'x' },
            part: { id: 'p1' },
            section: { id: 's1' },
            item: { id: 'i1' }
        });
    });

    it('should handle empty timer response', async () => {
        config.getTimerServiceActiveListUrl.mockReturnValue('https://timers.example.com');

        const interactions = new Map<string, TimerEnrichable>();
        interactions.set('i2', {
            deliveryExecutionId: 'd2',
            data: {
                isTimerExists: true,
                positionDetails: {
                    part: { id: 'p2' },
                    section: { id: 's2' },
                    item: { id: 'i2' }
                }
            }
        });

        const stream = Readable.from([]);
        httpClient.postJsonChunk.mockResolvedValue(stream as never);

        const result = await service.enrichWithTimer(interactions);
        const enriched = result.get('i2')!.data;

        expect(enriched.isTimerExists).toBe(true);
        expect(enriched.timers).toBeNull();
    });

    it('should handle error in getTimerData gracefully', async () => {
        config.getTimerServiceActiveListUrl.mockReturnValue('https://timers.example.com');

        const interactions = new Map<string, TimerEnrichable>();
        interactions.set('i3', {
            deliveryExecutionId: 'd3',
            data: {
                isTimerExists: true,
                positionDetails: {
                    part: { id: 'p3' },
                    section: { id: 's3' },
                    item: { id: 'i3' }
                }
            }
        });

        httpClient.postJsonChunk.mockRejectedValue(new Error('Network error') as never);

        const result = await service.enrichWithTimer(interactions);
        const enriched = result.get('i3')!.data;

        expect(enriched.isTimerExists).toBe(true);
        expect(enriched.timers).toBeNull();
    });
});
