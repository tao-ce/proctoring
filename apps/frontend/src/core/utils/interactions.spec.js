// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023-2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License
import { getDxStatusLabel, interactionsToAcs } from './interactions.js';

describe('getDxStatusLabel', () => {
    test.each([
        ['"initial"', { status: 'initial' }, 'AWAITING AUTHORIZATION'],
        ['"authorized"', { status: 'authorized' }, 'AUTHORIZED'],
        ['"interacting"', { status: 'interacting' }, 'INTERACTING'],
        ['"suspended"', { status: 'suspended' }, 'PAUSED'],
        ['"terminated"', { status: 'terminated' }, 'TERMINATED BY PROCTOR'],
        ['"closed"', { status: 'closed' }, 'EXAMINEE SUBMISSION'],
        ['"canceled"', { status: 'canceled' }, 'CANCELED'],
        ['not defined', void 0, 'UNKNOWN']
    ])('returns correct status label for status %s', (description, dx, expected) => {
        expect(getDxStatusLabel(dx)).toBe(expected);
    });
});

describe('interactionsToAcs', () => {
    test.each([
        [[], void 0],
        [void 0, 'authorize']
    ])('throws', (interactions, action) => {
        expect(() => {
            interactionsToAcs(interactions, action);
        }).toThrow();
    });

    it('converts 2 interactions', () => {
        // mock the date
        jest.useFakeTimers('modern');
        jest.setSystemTime(new Date('2023-02-23T10:59:52.413Z'));

        const interactions = [
            {
                user: {
                    id: 0,
                    name: 'user0'
                },
                deliveryExecution: {
                    id: '0'
                },
                resourceLinkId: 'resourceLinkId0'
            },
            {
                user: {
                    id: 1,
                    name: 'user1'
                },
                deliveryExecution: {
                    id: '1'
                }
            }
        ];

        expect(interactionsToAcs(interactions, 'pause')).toEqual([
            {
                delivery_execution_id: '0',
                userName: 'user0',
                sub: 0,
                action: 'pause',
                incident_time: '2023-02-23T10:59:52.413Z',
                resource_link_id: 'resourceLinkId0'
            },
            {
                delivery_execution_id: '1',
                userName: 'user1',
                sub: 1,
                action: 'pause',
                incident_time: '2023-02-23T10:59:52.413Z',
                resource_link_id: ''
            }
        ]);

        jest.useRealTimers();
    });
});
