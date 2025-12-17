// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License
import { timestampToFinishTime, parseCurrentTimerLevel } from './parseInteractionsArray.js';

jest.mock('moment', () => {
    const moment = jest.requireActual('moment');

    return { default: moment, __esModule: true };
});

jest.mock('moment/locale/ru', () => ({
    defineLocale: jest.fn(() => {})
}));

const getInteraction = () => ({
    answered: 2,
    deliveryExecution: {
        delivery: {
            id: 'd456'
        },
        endTs: null,
        id: 'd123',
        startTs: '2023-02-22T09:49:19',
        status: 'interacting'
    },
    flagged: 0,
    ipAddress: '111.11.1.1',
    position: {
        item: 1,
        part: 1,
        total: 7
    },
    progressPercentage: 0,
    questions: 7,
    questionsViewed: 1,
    title: 'What is this?',
    user: {
        id: 'u123',
        name: 'Who is this?'
    },
    viewed: 3
});

describe('timestampToFinishTime', () => {
    it('returns string from timestamp', () => {
        expect(timestampToFinishTime(getInteraction().deliveryExecution.startTs)).toBe('Feb 22, 2023 at 9:49 am');
        expect(timestampToFinishTime(null)).toBe('Invalid date');
    });
});

describe('parseCurrentTimerLevel', () => {
    it('sets currentTimerLevel to level of normal timer with smallest remaining time', () => {
        let interaction = {
            isTimerExists: true,
            timers: {
                test: null,
                part: null,
                section: {
                    maxTime: 5000,
                    maxTimeRemaining: 3000
                },
                item: {
                    maxTime: 4000,
                    maxTimeRemaining: 2000
                }
            }
        };
        parseCurrentTimerLevel(interaction);
        expect(interaction.currentTimerLevel).toBe('item');

        interaction = {
            isTimerExists: true,
            timers: {
                test: null,
                part: null,
                section: {
                    maxTime: 5000,
                    maxTimeRemaining: 3000
                },
                item: {
                    maxTime: 4000,
                    maxTimeRemaining: 0
                },
                extra: {
                    maxTime: 0,
                    maxTimeRemaining: 0
                }
            }
        };
        parseCurrentTimerLevel(interaction);
        expect(interaction.currentTimerLevel).toBe('item');

        interaction = {
            isTimerExists: true,
            timers: {
                test: {
                    maxTime: 9000,
                    maxTimeRemaining: 2000
                },
                part: {
                    maxTime: 8000,
                    maxTimeRemaining: 3000
                },
                section: {
                    maxTime: 7000,
                    maxTimeRemaining: 4000
                },
                item: {
                    maxTime: 6000,
                    maxTimeRemaining: 5000
                },
                extra: {
                    maxTime: 5000,
                    maxTimeRemaining: 1000
                }
            }
        };
        parseCurrentTimerLevel(interaction);
        expect(interaction.currentTimerLevel).toBe('test');
    });

    it('sets currentTimerLevel to null if no normal timers', () => {
        let interaction = {};
        parseCurrentTimerLevel(interaction);
        expect(interaction.currentTimerLevel).toBe(null);

        interaction = {
            isTimerExists: true,
            timers: {
                test: null,
                part: null,
                section: null,
                item: null,
                extra: {
                    maxTime: 5000,
                    maxTimeRemaining: 4000
                }
            }
        };
        parseCurrentTimerLevel(interaction);
        expect(interaction.currentTimerLevel).toBe(null);
    });
});
