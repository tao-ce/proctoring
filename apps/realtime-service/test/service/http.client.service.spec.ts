// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { HttpClientService } from '../../src/service/http.client.service';
import { Readable } from 'stream';
import fetchMock from 'jest-fetch-mock';

fetchMock.enableMocks();

describe('HttpClientService', () => {
    const service = new HttpClientService();

    beforeEach(() => {
        jest.clearAllMocks();
    });

    describe('postJson', () => {
        it('should send JSON and return response text', async () => {
            fetchMock.mockResolvedValueOnce({
                ok: true,
                text: async () => 'Success'
            } as any);

            const result = await service.postJson('https://example.com', { key: 'value' });
            expect(result).toBe('Success');
            expect(fetchMock).toHaveBeenCalledWith(
                'https://example.com',
                expect.objectContaining({
                    method: 'post',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ key: 'value' })
                })
            );
        });
    });

    describe('postJsonChunk', () => {
        it('should yield each NDJSON line as a chunk', async () => {
            const ndjson = [
                '{"id":"1","name":"Alice"}\n',
                '{"id":"2","name":"Bob"}\n',
                '{"id":"3","name":"Charlie"}\n'
            ];

            const mockStream = new ReadableStream({
                start(controller) {
                    for (const chunk of ndjson) {
                        controller.enqueue(new TextEncoder().encode(chunk));
                    }
                    controller.close();
                }
            });

            fetchMock.mockResolvedValueOnce({
                ok: true,
                body: mockStream
            } as any);

            const chunks: string[] = [];
            for await (const chunk of service.postJsonChunk('https://example.com', { test: true })) {
                chunks.push(chunk);
            }

            expect(chunks).toEqual([
                '{"id":"1","name":"Alice"}',
                '{"id":"2","name":"Bob"}',
                '{"id":"3","name":"Charlie"}'
            ]);
        });

        it('should throw error if response is not ok', async () => {
            fetchMock.mockResolvedValueOnce({
                ok: false,
                status: 500,
                body: null
            } as any);

            await expect(async () => {
                for await (const _ of service.postJsonChunk('https://example.com', {})) {
                    // no-op
                }
            }).rejects.toThrow('Response body is null.');
        });
    });
});
