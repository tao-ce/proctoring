// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

export class HttpClientService {
    async postJson(url: string, body: object): Promise<string> {
        const response = await fetch(url, {
            method: 'post',
            body: JSON.stringify(body),
            headers: { 'Content-Type': 'application/json' }
        });

        return await response.text();
    }

    async *postJsonChunk(url: string, body: object): AsyncIterable<string> {
        const response = await fetch(url, {
            method: 'post',
            body: JSON.stringify(body),
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/x-ndjson'
            }
        });

        if (!response.body) {
            throw new Error('Response body is null.');
        }

        const reader = response.body.getReader();
        const decoder = new TextDecoder('utf-8');

        while (true) {
            const { done, value } = await reader.read();
            if (done) {
                break;
            }

            yield decoder.decode(value, { stream: true }).trim();
        }
    }
}
