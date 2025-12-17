// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import Details from './Details.svelte';
import { render } from '@testing-library/svelte';
import {
    interactions as interactionsStore,
    selectedInteractions as selectedInteractionsStore
} from '@/store/interactions';
import { activeTab } from '@/store/navigation';
import { tabKeys, deliveryExecutionStatuses } from '@/core/utils/consts';
import { accessToken as accessTokenStore } from '@/store/accessToken';
import { getJwtWithActions, getJwtWithClaims } from '@/core/utils/jwt';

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
    viewed: 3,
    positionLabel: 'part 1 - 1/7',
    positionLabelSr: 'part 1 - item 1 of 7',
    locale: ''
});

const jwtWithAllActions = getJwtWithActions(['report', 'terminate', 'extend_time', 'pause', 'resume', 'reopen']);
const jwtWithNoActions = getJwtWithActions(null);
const jwtWithIpExtraColumn = getJwtWithClaims(null, null, { extraColumns: ['ip'] });

describe('Details component', () => {
    let dateNow;
    beforeEach(() => {
        dateNow = Date.now;
        Date.now = jest.fn(() => new Date('2023-02-22T11:59:20'));
        accessTokenStore.set(jwtWithAllActions);
    });

    afterEach(() => {
        Date.now = dateNow;
    });

    describe('InProgress tab', () => {
        beforeEach(() => {
            activeTab.set(tabKeys.inProgress);
        });

        it('no timers', async () => {
            const interaction = getInteraction();
            interactionsStore.set([interaction]);
            selectedInteractionsStore.set([interaction]);

            const { container } = render(Details);
            expect(container).toMatchSnapshot();
        });

        it('with timers and with extra-time', async () => {
            const interaction = getInteraction();
            interaction.isTimerExists = true;
            interaction.currentTimerLevel = 'item';
            interaction.timers = {
                section: {
                    maxTime: 6000,
                    maxTimeRemaining: 3000
                },
                item: {
                    maxTime: 5000,
                    maxTimeRemaining: 2000
                },
                extra: {
                    maxTime: 4000,
                    maxTimeRemaining: 1000
                }
            };
            interactionsStore.set([interaction]);
            selectedInteractionsStore.set([interaction]);

            const { container } = render(Details);
            expect(container).toMatchSnapshot();
        });

        it('with timers and extra-time timed-out', async () => {
            const interaction = getInteraction();
            interaction.isTimerExists = true;
            interaction.currentTimerLevel = 'section';
            interaction.timers = {
                section: {
                    maxTime: 6000,
                    maxTimeRemaining: 0
                },
                item: {
                    maxTime: 5000,
                    maxTimeRemaining: 2000
                },
                extra: {
                    maxTime: 4000,
                    maxTimeRemaining: 0
                }
            };
            interactionsStore.set([interaction]);
            selectedInteractionsStore.set([interaction]);

            const { container } = render(Details);
            expect(container).toMatchSnapshot();
        });

        it('with timers and extra-time removed', async () => {
            const interaction = getInteraction();
            interaction.isTimerExists = true;
            interaction.currentTimerLevel = 'section';
            interaction.timers = {
                section: {
                    maxTime: 6000,
                    maxTimeRemaining: 0
                },
                item: {
                    maxTime: 5000,
                    maxTimeRemaining: 2000
                },
                extra: {
                    maxTime: 0,
                    maxTimeRemaining: 0
                }
            };
            interactionsStore.set([interaction]);
            selectedInteractionsStore.set([interaction]);

            const { container } = render(Details);
            expect(container).toMatchSnapshot();
        });

        it('with no current timers and no extra-time', async () => {
            const interaction = getInteraction();
            interaction.isTimerExists = true;
            interaction.currentTimerLevel = null;
            interaction.timers = {
                section: null,
                item: null
            };
            interactionsStore.set([interaction]);
            selectedInteractionsStore.set([interaction]);

            const { container } = render(Details);
            expect(container).toMatchSnapshot();
        });

        it('with no actions', async () => {
            accessTokenStore.set(jwtWithNoActions);

            const interaction = getInteraction();
            interactionsStore.set([interaction]);
            selectedInteractionsStore.set([interaction]);

            const { container } = render(Details);
            expect(container).toMatchSnapshot();
        });

        it('with IP address extraColumn and with locale', async () => {
            accessTokenStore.set(jwtWithIpExtraColumn);

            const interaction = getInteraction();
            interaction.locale = 'nb-NO';
            interactionsStore.set([interaction]);
            selectedInteractionsStore.set([interaction]);

            const { container } = render(Details);
            expect(container).toMatchSnapshot();
        });
    });

    describe('Paused tab', () => {
        beforeEach(() => {
            activeTab.set(tabKeys.paused);
        });

        it('no timers', async () => {
            const interaction = getInteraction();
            interaction.deliveryExecution.status = deliveryExecutionStatuses.paused;
            interactionsStore.set([interaction]);
            selectedInteractionsStore.set([interaction]);

            const { container } = render(Details);
            expect(container).toMatchSnapshot();
        });

        it('with timers and extra-time', async () => {
            const interaction = getInteraction();
            interaction.deliveryExecution.status = deliveryExecutionStatuses.paused;
            interaction.isTimerExists = true;
            interaction.currentTimerLevel = 'item';
            interaction.timers = {
                section: {
                    maxTime: 6000,
                    maxTimeRemaining: 3000
                },
                item: {
                    maxTime: 5000,
                    maxTimeRemaining: 2000
                },
                extra: {
                    maxTime: 4000,
                    maxTimeRemaining: 1000
                }
            };
            interactionsStore.set([interaction]);
            selectedInteractionsStore.set([interaction]);

            const { container } = render(Details);
            expect(container).toMatchSnapshot();
        });

        it('with timers and no extra-time', async () => {
            const interaction = getInteraction();
            interaction.deliveryExecution.status = deliveryExecutionStatuses.paused;
            interaction.isTimerExists = true;
            interaction.currentTimerLevel = 'item';
            interaction.timers = {
                section: {
                    maxTime: 6000,
                    maxTimeRemaining: 3000
                },
                item: {
                    maxTime: 5000,
                    maxTimeRemaining: 0
                }
            };
            interactionsStore.set([interaction]);
            selectedInteractionsStore.set([interaction]);

            const { container } = render(Details);
            expect(container).toMatchSnapshot();
        });
    });

    it('Finished tab', async () => {
        activeTab.set(tabKeys.finished);

        const interaction = getInteraction();
        interaction.deliveryExecution.status = deliveryExecutionStatuses.closed;
        interaction.deliveryExecution.endTs = '2023-02-22T09:59:48';
        interactionsStore.set([interaction]);
        selectedInteractionsStore.set([interaction]);

        const { container } = render(Details);
        expect(container).toMatchSnapshot();
    });
});
