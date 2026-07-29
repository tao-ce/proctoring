// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

jest.mock('../../core/acs/acs.js', () => ({
    postBulkAcs: jest.fn()
}));
import { postBulkAcs } from '../../core/acs/acs.js';
import { timestampToFinishTime } from '@/core/utils/parseInteractionsArray.js';
import Monitoring from './Monitoring.svelte';
import { render, fireEvent, cleanup } from '@testing-library/svelte';
import { accessToken as accessTokenStore } from '@/store/accessToken';

import {
    interactions as interactionsStore,
    update as updateInteractionsStore,
    selectedInteractions as selectedInteractionsStore
} from '@/store/interactions';
import { activeTab as activeTabStore, resetActiveTab, activeGroup as activeGroupStore } from '@/store/navigation';
import { tick } from 'svelte';
import router from '@/core/router/router';
import { get } from 'svelte/store';
import { tabKeys, tabKeysEnableToHide } from '@/core/utils/consts';
import { getJwtWithClaims } from '@/core/utils/jwt.js';

const nrpsClaim = 'mock-nrps-value';
const contextClaim = {
    id: 1337
};
const contextClaim2 = {
    id: '123',
    label: 'Classroom A'
};
const customClaimGroups = {
    'groups.allContexts': [
        {
            id: '123',
            label: 'Classroom A'
        },
        {
            id: '456',
            label: 'Classroom B'
        },
        {
            id: '789',
            label: 'Classroom C'
        },
        {
            id: 'id-used-as-label'
        }
    ]
};

const jwtWithNrpsClaim = getJwtWithClaims(nrpsClaim, contextClaim, {
    availableActions: ['report'],
    extraColumns: ['ip']
});
const jwtWithNrpsNoIP = getJwtWithClaims(nrpsClaim, contextClaim, {
    availableActions: ['report']
});
// const jwtWithoutNrpsClaim = getJwtWithClaims(null, contextClaim, {
//     availableActions: ['report']
// });
const jwtWithExtraGroups = getJwtWithClaims('mock-nrps-value', contextClaim2, {
    availableActions: ['report'],
    portalLaunch: true,
    ...customClaimGroups
});
const jwtWithNrpsAllActions = getJwtWithClaims(nrpsClaim, contextClaim, {
    availableActions: ['report', 'pause', 'resume', 'terminate', 'reopen', 'extend_time']
});
const jwtWithNrpsHideHeader = getJwtWithClaims(nrpsClaim, contextClaim, {
    hideHeader: true
});

let interactions = [];

let dateNow;
/**
 * Svelte preprocessor imports jwt-decode/moment default functions as expected but
 * unexpectedly Jest imports undefined from jwt-decode/moment dependency,
 * so we need to mock the imported modules and use them for testing.
 * Other solutions involve fixes on component itself to make
 * test work, which is not best approach
 */
jest.mock('jwt-decode', () => {
    const jwtDecode = jest.requireActual('jwt-decode');
    return { default: jwtDecode, __esModule: true };
});

jest.mock('moment', () => {
    const moment = jest.requireActual('moment');

    return { default: moment, __esModule: true };
});

jest.mock('moment/locale/ru', () => ({
    defineLocale: jest.fn(() => {})
}));

const envMockFn = env_name => {
    if (env_name === 'WS_URL') {
        return 'test.io';
    } else {
        return 1;
    }
};
// mock env function to return socket url or 1, required for feature flag checks and socket connection
jest.mock('@/config/env', () => ({
    __esModule: true,
    default: jest.fn(envMockFn)
}));

// eslint-disable-next-line no-unused-vars
const envModule = require('@/config/env');

// mock requests
jest.mock('@/core/api/api', () => ({
    default: jest.fn(() => Promise.resolve()),
    getContextData: jest.fn(() => Promise.resolve())
}));

beforeEach(() => {
    cleanup();

    dateNow = Date.now;
    Date.now = jest.fn(() => new Date('2020-11-28T00:00:00'));

    interactions = [
        {
            user: {
                name: 'NOT_STARTED 1'
            }
        },
        {
            user: {
                name: ' 3'
            },
            deliveryExecution: {
                id: '000000',
                status: 'initial'
            },
            title: 'gaming'
        },
        {
            user: {
                name: '4'
            },
            deliveryExecution: {
                id: '000000',
                status: 'authorized'
            },
            title: 'gaming',
            locale: 'nb-NO'
        },
        {
            user: {
                name: 'in progress 1'
            },
            deliveryExecution: {
                id: '000001',
                startTs: '2020-11-26T10:10:17',
                status: 'interacting'
            },
            title: 'gaming',
            ipAddress: '90.164.131.227',
            positionLabel: 'Part 1',
            progressPercentage: 10,
            locale: null
        },
        {
            user: {
                name: 'in progress 2'
            },
            deliveryExecution: {
                id: '000002',
                startTs: '2020-11-26T10:10:17',
                status: 'interacting'
            },
            title: 'history',
            ipAddress: '80.164.131.227',
            positionLabel: 'Part 2',
            progressPercentage: 20,
            locale: 'nb-NO'
        },
        {
            user: {
                name: 'finished 1'
            },
            deliveryExecution: {
                id: '000003',
                startTs: '2020-11-26T10:10:17',
                endTs: '2020-11-26T11:27:53',
                status: 'closed'
            },
            title: 'sports',
            ipAddress: '40.164.131.227',
            positionLabel: 'Part 1',
            progressPercentage: 90
        },
        {
            user: {
                name: 'finished 2'
            },
            deliveryExecution: {
                id: '000004',
                startTs: '2020-11-26T10:10:17',
                endTs: '2020-11-26T11:27:53',
                status: 'closed'
            },
            title: 'art',
            ipAddress: '30.164.131.227',
            positionLabel: 'Part 2',
            progressPercentage: 100,
            locale: 'nb-NO'
        },
        {
            user: {
                name: 'finished 3'
            },
            deliveryExecution: {
                id: '000005',
                startTs: '2020-11-26T10:10:17',
                endTs: '2020-11-26T11:27:53',
                status: 'terminated'
            },
            title: 'teaching',
            ipAddress: '20.164.131.227',
            positionLabel: 'Part 3',
            progressPercentage: 66
        },
        {
            user: {
                name: 'finished 4'
            },
            deliveryExecution: {
                id: '000006',
                startTs: '2020-11-26T10:10:17',
                endTs: '2020-11-26T11:27:53',
                status: 'terminated'
            },
            title: 'computers',
            ipAddress: '60.164.131.227',
            positionLabel: 'Part 4',
            progressPercentage: 45,
            locale: ''
        }
    ];
    interactionsStore.set([]);
    resetActiveTab();
    accessTokenStore.set(jwtWithNrpsClaim);
});

afterEach(() => {
    Date.now = dateNow;
});

describe('Monitoring component rendering', () => {
    it('Renders headings', () => {
        accessTokenStore.set(jwtWithExtraGroups);

        render(Monitoring);

        const h1s = document.querySelectorAll('h1');
        const h2s = document.querySelectorAll('h2');

        expect(h1s.length).toBe(1);
        expect(h1s[0]).toHaveTextContent('Proctoring Screen Classroom A');

        expect(h2s.length).toBe(1);
        expect(h2s[0]).toHaveTextContent('Proctoring Table');
    });

    it('Renders no top-area or h1 if hideHeader claim is present on JWT', () => {
        accessTokenStore.set(jwtWithNrpsHideHeader);

        render(Monitoring);

        expect(document.querySelector('.top-area')).toBeNull();
        expect(document.querySelector('h1')).toBeNull();
        expect(document.querySelector('main')).toBeInTheDocument();
    });

    it('Renders awaiting authorization, in progress, paused and finished tabs when NRPS claim is present on JWT', () => {
        render(Monitoring);
        const tabs = document.querySelectorAll('ul[role=tablist] button');

        expect(tabs.length).toBe(4);
        expect(tabs[0]).toHaveTextContent('Awaiting Authorization (0)');
        expect(tabs[1]).toHaveTextContent('In progress (0)');
        expect(tabs[2]).toHaveTextContent('Paused (0)');
        expect(tabs[3]).toHaveTextContent('Finished (0)');
    });

    it('Renders correct amount of awaiting authorization, in progress, paused and finished rows', async () => {
        render(Monitoring);
        interactionsStore.set(interactions);
        await tick();
        const tabs = document.querySelectorAll('ul[role=tablist] button');
        expect(tabs.length).toBe(4);
        expect(tabs[0]).toHaveTextContent('Awaiting Authorization (3)');
        expect(tabs[1]).toHaveTextContent('In progress (2)');
        expect(tabs[2]).toHaveTextContent('Paused (0)');
        expect(tabs[3]).toHaveTextContent('Finished (4)');
    });

    test.each([
        ['undefined', 0, [1, 0, 0, 0]],
        ['initial', 1, [1, 0, 0, 0]],
        ['authorized', 2, [1, 0, 0, 0]],
        ['interacting', 3, [0, 1, 0, 0]],
        ['closed', 5, [0, 0, 0, 1]],
        ['terminated', 7, [0, 0, 0, 1]]
    ])('Renders correct tab counts for %s status', async (status, index, expected) => {
        render(Monitoring);
        interactionsStore.set([interactions[index]]);
        await tick();
        const tabs = document.querySelectorAll('ul[role=tablist] button');
        expect(tabs.length).toBe(4);
        expect(tabs[0]).toHaveTextContent(`Awaiting Authorization (${expected[0]})`);
        expect(tabs[1]).toHaveTextContent(`In progress (${expected[1]})`);
        expect(tabs[2]).toHaveTextContent(`Paused (${expected[2]})`);
        expect(tabs[3]).toHaveTextContent(`Finished (${expected[3]})`);
    });

    it('Renders correct cells for in progress tab rows, no extraColumns ip, no timers', async () => {
        interactions = [
            {
                user: {
                    name: 'in progress 1'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                title: 'gaming',
                positionLabel: 'Part 1',
                progressPercentage: 55
            }
        ];
        // Set JWT without IP
        accessTokenStore.set(jwtWithNrpsNoIP);

        render(Monitoring);
        interactionsStore.set(interactions);
        await tick();
        const firstRowCells = document.querySelectorAll('tbody>tr td');

        expect(firstRowCells.length).toBe(6);
        expect(firstRowCells[0].querySelectorAll('input[type="checkbox"]')).toHaveLength(1);
        expect(firstRowCells[1]).toHaveTextContent('in progress 1');
        expect(firstRowCells[2]).toHaveTextContent('gaming');
        expect(firstRowCells[3]).toHaveTextContent('55%');
        expect(firstRowCells[4]).toHaveTextContent('part 1');
        expect(firstRowCells[5]).toHaveTextContent('1d 13h 49min');
    });

    it('Renders correct cells for in progress tab rows, with extraColumns ip, with timers', async () => {
        interactions = [
            {
                user: {
                    name: 'in progress 1'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                title: 'gaming',
                ipAddress: '90.164.131.227',
                positionLabel: 'Part 1',
                progressPercentage: 55,
                isTimerExists: true,
                currentTimerLevel: 'test',
                timers: {
                    test: {
                        maxTime: 120 * 60000,
                        maxTimeRemaining: 80 * 60000
                    },
                    extra: {
                        maxTime: 5 * 60000,
                        maxTimeRemaining: 4 * 60000
                    }
                },
                locale: null
            },
            {
                user: {
                    name: 'in progress 2'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                title: 'gaming',
                ipAddress: '90.164.131.227',
                positionLabel: 'Part 1',
                progressPercentage: 55,
                isTimerExists: true,
                currentTimerLevel: 'item',
                timers: {
                    test: {
                        maxTime: 120 * 60000,
                        maxTimeRemaining: 80 * 60000
                    },
                    item: {
                        maxTime: 60 * 60000,
                        maxTimeRemaining: 0
                    }
                },
                locale: ''
            },
            {
                user: {
                    name: 'in progress 3'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                title: 'gaming',
                ipAddress: '90.164.131.227',
                positionLabel: 'Part 1',
                progressPercentage: 55,
                isTimerExists: true,
                currentTimerLevel: null,
                timers: {
                    section: null,
                    extra: {
                        maxTime: 5 * 60000,
                        maxTimeRemaining: 0
                    }
                },
                locale: 'xx-YY'
            },
            {
                user: {
                    name: 'in progress 4'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                title: 'gaming',
                ipAddress: '90.164.131.227',
                positionLabel: 'Part 1',
                progressPercentage: 55,
                isTimerExists: true,
                currentTimerLevel: null,
                timers: {
                    section: null
                },
                locale: 'nb-NO'
            }
        ];
        render(Monitoring);
        interactionsStore.set(interactions);
        await tick();
        const firstRowCells = document.querySelectorAll('tbody>tr:nth-child(1) td');

        expect(firstRowCells.length).toBe(8);
        expect(firstRowCells[0].querySelectorAll('input[type="checkbox"]')).toHaveLength(1);
        expect(firstRowCells[1]).toHaveTextContent('in progress 1');
        expect(firstRowCells[2]).toHaveTextContent('gaming');
        expect(firstRowCells[3]).toHaveTextContent('90.164.131.227');
        expect(firstRowCells[4]).toHaveTextContent('55%');
        expect(firstRowCells[5]).toHaveTextContent('part 1');
        expect(firstRowCells[6]).toHaveTextContent('1h 20min (+ 4min)');
        expect(firstRowCells[7]).toHaveTextContent('5min');

        const secondRowCells = document.querySelectorAll('tbody>tr:nth-child(2) td');
        expect(secondRowCells[1]).toHaveTextContent('in progress 2');
        expect(secondRowCells[6]).toHaveTextContent('0s');
        expect(secondRowCells[7]).toHaveTextContent('-');

        const thirdRowCells = document.querySelectorAll('tbody>tr:nth-child(3) td');
        expect(thirdRowCells[1]).toHaveTextContent('in progress 3');
        expect(thirdRowCells[2]).toHaveTextContent('gaming');
        expect(thirdRowCells[2]).toHaveTextContent('xx-YY');
        expect(thirdRowCells[6]).toHaveTextContent('-');
        expect(thirdRowCells[7]).toHaveTextContent('5min');

        const fourthRowCells = document.querySelectorAll('tbody>tr:nth-child(4) td');
        expect(fourthRowCells[1]).toHaveTextContent('in progress 4');
        expect(fourthRowCells[2]).toHaveTextContent('gaming');
        expect(fourthRowCells[2]).toHaveTextContent('Norwegian Bokmål (Norway)');
        expect(fourthRowCells[6]).toHaveTextContent('-');
        expect(fourthRowCells[7]).toHaveTextContent('-');
    });

    it('Renders correct cells for not started tab rows', async () => {
        interactions = [
            {
                user: {
                    name: 'Not started 1'
                }
            },
            {
                user: {
                    name: 'Not started 2'
                },
                locale: 'nb-NO'
            }
        ];
        render(Monitoring);
        interactionsStore.set(interactions);
        await tick();
        // click on not started tab and check it becomes active
        const tabs = document.querySelectorAll('ul[role=tablist] button');
        expect(tabs[0]).not.toHaveAttribute('aria-selected', 'true');
        await fireEvent.click(tabs[0]);
        expect(tabs[0]).toHaveAttribute('aria-selected', 'true');

        // check first row cells of not started tab
        const firstRowCells = document.querySelectorAll('tbody>tr:nth-child(1) td');
        expect(firstRowCells.length).toBe(6);
        expect(firstRowCells[1]).toHaveTextContent('Not started 1');

        const secondRowCells = document.querySelectorAll('tbody>tr:nth-child(2) td');
        expect(secondRowCells.length).toBe(6);
        expect(secondRowCells[1]).toHaveTextContent('Not started 2');
        expect(secondRowCells[2]).toHaveTextContent('Norwegian Bokmål (Norway)');
    });

    it('Renders correct cells for paused tab rows, no extraColumns ip, no timers', async () => {
        interactions = [
            {
                user: {
                    name: 'paused 1'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'suspended'
                },
                title: 'gaming',
                ipAddress: '90.164.131.227',
                positionLabel: 'Part 1',
                progressPercentage: 55
            }
        ];
        // Set JWT without IP
        accessTokenStore.set(jwtWithNrpsNoIP);

        render(Monitoring);
        interactionsStore.set(interactions);
        await tick();
        // click on not started tab and check it becomes active
        const tabs = document.querySelectorAll('ul[role=tablist] button');
        expect(tabs[2]).toHaveTextContent('Paused (1)');
        expect(tabs[2]).not.toHaveAttribute('aria-selected', 'true');
        await fireEvent.click(tabs[2]);
        expect(tabs[2]).toHaveAttribute('aria-selected', 'true');

        // check first row cells of paused tab
        const firstRowCells = document.querySelectorAll('tbody>tr td');
        expect(firstRowCells.length).toBe(3);
        expect(firstRowCells[1]).toHaveTextContent('paused 1');
        expect(firstRowCells[2]).toHaveTextContent('gaming');
    });

    it('Renders correct cells for paused tab rows, with extraColumns ip, with timers', async () => {
        interactions = [
            {
                user: {
                    name: 'paused 1'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'suspended'
                },
                title: 'gaming',
                ipAddress: '90.164.131.227',
                positionLabel: 'Part 1',
                progressPercentage: 55,
                isTimerExists: true,
                currentTimerLevel: 'test',
                timers: {
                    test: {
                        maxTime: 8 * 60000,
                        maxTimeRemaining: 7 * 60000
                    },
                    extra: {
                        maxTime: 123 * 60000,
                        maxTimeRemaining: 4 * 60000
                    }
                }
            },
            {
                user: {
                    name: 'paused 2'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'suspended'
                },
                title: 'gaming',
                ipAddress: '90.164.131.227',
                positionLabel: 'Part 1',
                progressPercentage: 55,
                isTimerExists: true,
                currentTimerLevel: 'test',
                timers: {
                    test: {
                        maxTime: 8 * 60000,
                        maxTimeRemaining: 7 * 60000
                    },
                    extra: {
                        maxTime: 0,
                        maxTimeRemaining: 0
                    }
                },
                locale: 'nb-NO'
            }
        ];
        render(Monitoring);
        interactionsStore.set(interactions);
        await tick();
        // click on not started tab and check it becomes active
        const tabs = document.querySelectorAll('ul[role=tablist] button');
        expect(tabs[2]).toHaveTextContent('Paused (2)');
        expect(tabs[2]).not.toHaveAttribute('aria-selected', 'true');
        await fireEvent.click(tabs[2]);
        expect(tabs[2]).toHaveAttribute('aria-selected', 'true');

        // check first row cells of paused tab
        const firstRowCells = document.querySelectorAll('tbody>tr:nth-child(1) td');
        expect(firstRowCells.length).toBe(5);
        expect(firstRowCells[1]).toHaveTextContent('paused 1');
        expect(firstRowCells[2]).toHaveTextContent('gaming');
        expect(firstRowCells[3]).toHaveTextContent('90.164.131.227');
        expect(firstRowCells[4]).toHaveTextContent('2h 3min');

        const secondRowCells = document.querySelectorAll('tbody>tr:nth-child(2) td');
        expect(secondRowCells[1]).toHaveTextContent('paused 2');
        expect(secondRowCells[2]).toHaveTextContent('gaming');
        expect(secondRowCells[2]).toHaveTextContent('Norwegian Bokmål (Norway)');
        expect(secondRowCells[4]).toHaveTextContent('-');
    });

    it('Renders correct cells for finished tab rows when proctor launch doesnt contain extraColumns ip', async () => {
        interactions = [
            {
                user: {
                    name: 'finished 1'
                },
                title: 'gaming',
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:09',
                    endTs: '2020-11-26T12:23:11',
                    status: 'terminated'
                },
                progressPercentage: 99
            }
        ];
        // Set JWT without IP
        accessTokenStore.set(jwtWithNrpsNoIP);

        render(Monitoring);
        interactionsStore.set(interactions);
        await tick();
        // click on finished tab
        const tabs = document.querySelectorAll('ul[role=tablist] button');
        expect(tabs[3]).not.toHaveAttribute('aria-selected', 'true');
        await fireEvent.click(tabs[3]);
        expect(tabs[3]).toHaveAttribute('aria-selected', 'true');

        // check first row cells of finished tab tab
        const firstRowCells = document.querySelectorAll('tbody>tr td');
        expect(firstRowCells.length).toBe(6);
        expect(firstRowCells[0].querySelectorAll('input[type="checkbox"]')).toHaveLength(1);
        expect(firstRowCells[1]).toHaveTextContent('finished 1');
        expect(firstRowCells[2]).toHaveTextContent('gaming');
        expect(firstRowCells[3]).toHaveTextContent('TERMINATED BY PROCTOR');
        expect(firstRowCells[4]).toHaveTextContent('Nov 26, 2020 at 12:23 pm');
        expect(firstRowCells[5]).toHaveTextContent('2h 13min');
    });

    it('Renders correct cells for finished tab rows', async () => {
        interactions = [
            {
                user: {
                    name: 'finished 1'
                },
                title: 'gaming',
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:09',
                    endTs: '2020-11-26T12:23:11',
                    status: 'closed'
                },
                ipAddress: '90.164.131.227',
                progressPercentage: 99,
                locale: 'nb-NO'
            }
        ];
        render(Monitoring);
        interactionsStore.set(interactions);
        await tick();
        // click on finished tab
        const tabs = document.querySelectorAll('ul[role=tablist] button');
        expect(tabs[3]).not.toHaveAttribute('aria-selected', 'true');
        await fireEvent.click(tabs[3]);
        expect(tabs[3]).toHaveAttribute('aria-selected', 'true');

        // check first row cells of finished tab tab
        const firstRowCells = document.querySelectorAll('tbody>tr td');
        expect(firstRowCells.length).toBe(7);
        expect(firstRowCells[0].querySelectorAll('input[type="checkbox"]')).toHaveLength(1);
        expect(firstRowCells[1]).toHaveTextContent('finished 1');
        expect(firstRowCells[2]).toHaveTextContent('gaming');
        expect(firstRowCells[2]).toHaveTextContent('Norwegian Bokmål (Norway)');
        expect(firstRowCells[3]).toHaveTextContent('90.164.131.227');
        expect(firstRowCells[4]).toHaveTextContent('EXAMINEE SUBMISSION');
        expect(firstRowCells[5]).toHaveTextContent('Nov 26, 2020 at 12:23 pm');
        expect(firstRowCells[6]).toHaveTextContent('2h 13min');
    });

    it('Renders TTs in provided order if no initialSortBy property is provided', async () => {
        interactions = [
            {
                user: {
                    name: 'Zelda'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 2',
                progressPercentage: 99
            },
            {
                user: {
                    name: 'Adrian'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 3',
                progressPercentage: 15
            },
            {
                user: {
                    name: 'Oleg'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 1',
                progressPercentage: 33
            }
        ];

        render(Monitoring);
        interactionsStore.set(interactions);
        await tick();
        // checks rows were rendered with provided order
        let nameCells = document.querySelectorAll('tbody>tr td:nth-child(5)');
        expect(nameCells[0]).toHaveTextContent('99%');
        expect(nameCells[1]).toHaveTextContent('15%');
        expect(nameCells[2]).toHaveTextContent('33%');
    });

    it('Orders TTs if initialSortBy property is provided', async () => {
        interactions = [
            {
                user: {
                    name: 'Zelda'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 2',
                progressPercentage: 99
            },
            {
                user: {
                    name: 'Adrian'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 3',
                progressPercentage: 15
            },
            {
                user: {
                    name: 'Oleg'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 1',
                progressPercentage: 33
            }
        ];

        const { container } = render(Monitoring, {
            props: {
                initialSortBy: 'progressPercentage'
            }
        });
        interactionsStore.set(interactions);
        await tick();
        // checks rows were sort by provided criterion
        const nameCells = container.querySelectorAll('tbody>tr td:nth-child(5)');
        expect(nameCells[0]).toHaveTextContent('15%');
        expect(nameCells[1]).toHaveTextContent('33%');
        expect(nameCells[2]).toHaveTextContent('99%');
    });
});

describe('Monitoring sorting behaviour', () => {
    it('Sorts rows by position cell', async () => {
        interactions = [
            {
                user: {
                    name: 'Zelda'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 2',
                progressPercentage: 99
            },
            {
                user: {
                    name: 'Adrian'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 3',
                progressPercentage: 15
            },
            {
                user: {
                    name: 'Oleg'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 1',
                progressPercentage: 33
            }
        ];

        render(Monitoring);
        interactionsStore.set(interactions);
        await tick();

        // get header cells that triggers sorting on click
        // Use fresh querySelector in each round, because component inside {#key} is remounted
        let positionHeaderCell = document.querySelector('th:nth-child(6)');
        expect(positionHeaderCell).not.toBeNull();

        // checks original position has no default order
        let positionCells = document.querySelectorAll('tbody>tr td:nth-child(6)');
        expect(positionCells[0]).toHaveTextContent('part 2');
        expect(positionCells[1]).toHaveTextContent('part 3');
        expect(positionCells[2]).toHaveTextContent('part 1');

        // checks asc order on click
        positionHeaderCell = document.querySelector('th:nth-child(6)');
        await fireEvent.click(positionHeaderCell);
        positionCells = document.querySelectorAll('tbody>tr td:nth-child(6)');
        expect(positionCells[0]).toHaveTextContent('part 1');
        expect(positionCells[1]).toHaveTextContent('part 2');
        expect(positionCells[2]).toHaveTextContent('part 3');

        // checks desc order on new click
        positionHeaderCell = document.querySelector('th:nth-child(6)');
        await fireEvent.click(positionHeaderCell);
        positionCells = document.querySelectorAll('tbody>tr td:nth-child(6)');
        expect(positionCells[0]).toHaveTextContent('part 3');
        expect(positionCells[1]).toHaveTextContent('part 2');
        expect(positionCells[2]).toHaveTextContent('part 1');
    });

    it('Sorts rows by name', async () => {
        interactions = [
            {
                user: {
                    id: '000000',
                    name: 'пользователь'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 2',
                progressPercentage: 99
            },
            {
                user: {
                    id: '000001',
                    name: 'Adrian'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 3',
                progressPercentage: 15
            },
            {
                user: {
                    id: '000002',
                    name: '11'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 1',
                progressPercentage: 33
            },
            {
                user: {
                    id: '000003',
                    name: '2'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 1',
                progressPercentage: 33
            },
            {
                user: {
                    id: '000004',
                    name: '(symbols)'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 1',
                progressPercentage: 33
            },
            {
                user: {
                    id: '000006'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 1',
                progressPercentage: 33
            },
            {
                user: {
                    id: '000005'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 1',
                progressPercentage: 33
            }
        ];

        render(Monitoring);
        interactionsStore.set(interactions);
        await tick();

        // get header cells that triggers sorting on click
        // Use fresh querySelector in each round, because component inside {#key} is remounted
        let nameHeaderCell = document.querySelector('th:nth-child(2)');
        expect(nameHeaderCell).not.toBeNull();

        // checks original position has no default order
        let nameCells = document.querySelectorAll('tbody>tr td:nth-child(2)');
        expect(nameCells[0]).toHaveTextContent('пользователь');
        expect(nameCells[1]).toHaveTextContent('Adrian');
        expect(nameCells[2]).toHaveTextContent('11');
        expect(nameCells[3]).toHaveTextContent('2');
        expect(nameCells[4]).toHaveTextContent('(symbols)');
        expect(nameCells[5]).toHaveTextContent('Anonymous (000006)');
        expect(nameCells[6]).toHaveTextContent('Anonymous (000005)');

        // checks asc order on click
        nameHeaderCell = document.querySelector('th:nth-child(2)');
        await fireEvent.click(nameHeaderCell);
        nameCells = document.querySelectorAll('tbody>tr td:nth-child(2)');
        expect(nameCells[0]).toHaveTextContent('(symbols)');
        expect(nameCells[1]).toHaveTextContent('11');
        expect(nameCells[2]).toHaveTextContent('2');
        expect(nameCells[3]).toHaveTextContent('Adrian');
        expect(nameCells[4]).toHaveTextContent('Anonymous (000005)');
        expect(nameCells[5]).toHaveTextContent('Anonymous (000006)');
        expect(nameCells[6]).toHaveTextContent('пользователь');

        // checks desc order on click
        nameHeaderCell = document.querySelector('th:nth-child(2)');
        await fireEvent.click(nameHeaderCell);
        nameCells = document.querySelectorAll('tbody>tr td:nth-child(2)');
        expect(nameCells[0]).toHaveTextContent('пользователь');
        expect(nameCells[1]).toHaveTextContent('Anonymous (000006)');
        expect(nameCells[2]).toHaveTextContent('Anonymous (000005)');
        expect(nameCells[3]).toHaveTextContent('Adrian');
        expect(nameCells[4]).toHaveTextContent('2');
        expect(nameCells[5]).toHaveTextContent('11');
        expect(nameCells[6]).toHaveTextContent('(symbols)');
    });

    it('Sorts rows by completion', async () => {
        interactions = [
            {
                user: {
                    name: 'Zelda'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 2',
                progressPercentage: 99
            },
            {
                user: {
                    name: 'Adrian'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 3',
                progressPercentage: 15
            },
            {
                user: {
                    name: 'Oleg'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 1',
                progressPercentage: 33
            }
        ];

        render(Monitoring);
        interactionsStore.set(interactions);
        await tick();

        // get header cell that triggers sorting on click
        // Use fresh querySelector in each round, because component inside {#key} is remounted
        let completionHeaderCell = document.querySelector('th:nth-child(5)');
        expect(completionHeaderCell).not.toBeNull();

        // checks original position has no default order
        let progressCells = document.querySelectorAll('tbody>tr td:nth-child(5)');
        expect(progressCells[0]).toHaveTextContent('99%');
        expect(progressCells[1]).toHaveTextContent('15%');
        expect(progressCells[2]).toHaveTextContent('33%');

        // checks asc order on click
        completionHeaderCell = document.querySelector('th:nth-child(5)');
        await fireEvent.click(completionHeaderCell);
        progressCells = document.querySelectorAll('tbody>tr td:nth-child(5)');
        expect(progressCells[0]).toHaveTextContent('15%');
        expect(progressCells[1]).toHaveTextContent('33%');
        expect(progressCells[2]).toHaveTextContent('99%');

        // checks desc order on click
        completionHeaderCell = document.querySelector('th:nth-child(5)');
        await fireEvent.click(completionHeaderCell);
        progressCells = document.querySelectorAll('tbody>tr td:nth-child(5)');
        expect(progressCells[0]).toHaveTextContent('99%');
        expect(progressCells[1]).toHaveTextContent('33%');
        expect(progressCells[2]).toHaveTextContent('15%');
    });

    it('Sorts rows by title', async () => {
        interactions = [
            {
                user: {
                    name: 'Zelda'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                ipAddress: '90.164.131.227',
                title: 'World history',
                positionLabel: 'Part 2',
                progressPercentage: 99
            },
            {
                user: {
                    name: 'Adrian'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                ipAddress: '80.164.131.227',
                title: 'Chemistry',
                positionLabel: 'Part 3',
                progressPercentage: 15
            },
            {
                user: {
                    name: 'Oleg'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                ipAddress: '80.164.131.227',
                title: 'Europe history',
                positionLabel: 'Part 1',
                progressPercentage: 33
            }
        ];

        render(Monitoring);
        interactionsStore.set(interactions);
        await tick();

        // get header cell that triggers sorting on click
        // Use fresh querySelector in each round, because component inside {#key} is remounted
        let titleHeaderCell = document.querySelector('th:nth-child(3)');
        expect(titleHeaderCell).not.toBeNull();

        // checks original position has no default order
        let progressCells = document.querySelectorAll('tbody>tr td:nth-child(3)');
        expect(progressCells[0]).toHaveTextContent('World history');
        expect(progressCells[1]).toHaveTextContent('Chemistry');
        expect(progressCells[2]).toHaveTextContent('Europe history');

        // checks asc order on click
        titleHeaderCell = document.querySelector('th:nth-child(3)');
        await fireEvent.click(titleHeaderCell);
        progressCells = document.querySelectorAll('tbody>tr td:nth-child(3)');
        expect(progressCells[0]).toHaveTextContent('Chemistry');
        expect(progressCells[1]).toHaveTextContent('Europe history');
        expect(progressCells[2]).toHaveTextContent('World history');

        // checks desc order on click
        titleHeaderCell = document.querySelector('th:nth-child(3)');
        await fireEvent.click(titleHeaderCell);
        progressCells = document.querySelectorAll('tbody>tr td:nth-child(3)');
        expect(progressCells[0]).toHaveTextContent('World history');
        expect(progressCells[1]).toHaveTextContent('Europe history');
        expect(progressCells[2]).toHaveTextContent('Chemistry');
    });

    it('Sorts rows by ip address', async () => {
        interactions = [
            {
                user: {
                    name: 'Zelda'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                ipAddress: '90.164.131.227',
                title: 'World history',
                positionLabel: 'Part 2',
                progressPercentage: 99
            },
            {
                user: {
                    name: 'Adrian'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                ipAddress: '80.164.131.227',
                title: 'Chemistry',
                positionLabel: 'Part 3',
                progressPercentage: 15
            },
            {
                user: {
                    name: 'Oleg'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                ipAddress: '70.164.131.227',
                title: 'Europe history',
                positionLabel: 'Part 1',
                progressPercentage: 33
            }
        ];

        render(Monitoring);
        interactionsStore.set(interactions);
        await tick();

        // get header cell that triggers sorting on click
        // Use fresh querySelector in each round, because component inside {#key} is remounted
        let titleHeaderCell = document.querySelector('th:nth-child(4)');
        expect(titleHeaderCell).not.toBeNull();

        // checks original position has no default order
        let progressCells = document.querySelectorAll('tbody>tr td:nth-child(4)');
        expect(progressCells[0]).toHaveTextContent('90.164.131.227');
        expect(progressCells[1]).toHaveTextContent('80.164.131.227');
        expect(progressCells[2]).toHaveTextContent('70.164.131.227');

        // checks asc order on click
        titleHeaderCell = document.querySelector('th:nth-child(4)');
        await fireEvent.click(titleHeaderCell);
        progressCells = document.querySelectorAll('tbody>tr td:nth-child(4)');
        expect(progressCells[0]).toHaveTextContent('70.164.131.227');
        expect(progressCells[1]).toHaveTextContent('80.164.131.227');
        expect(progressCells[2]).toHaveTextContent('90.164.131.227');

        // checks desc order on click
        titleHeaderCell = document.querySelector('th:nth-child(4)');
        await fireEvent.click(titleHeaderCell);
        progressCells = document.querySelectorAll('tbody>tr td:nth-child(4)');
        expect(progressCells[0]).toHaveTextContent('90.164.131.227');
        expect(progressCells[1]).toHaveTextContent('80.164.131.227');
        expect(progressCells[2]).toHaveTextContent('70.164.131.227');
    });

    it('Sorts rows by completion and then by name on equal completion values', async () => {
        interactions = [
            {
                user: {
                    name: 'Zelda'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 2',
                progressPercentage: 99
            },
            {
                user: {
                    name: 'Adrian'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 3',
                progressPercentage: 99
            },
            {
                user: {
                    name: 'Oleg'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 1',
                progressPercentage: 99
            }
        ];

        render(Monitoring);
        interactionsStore.set(interactions);
        await tick();

        // get header cell that triggers sorting on click
        // Use fresh querySelector in each round, because component inside {#key} is remounted
        let completionHeaderCell = document.querySelector('th:nth-child(2)');
        expect(completionHeaderCell).not.toBeNull();

        // checks original position has no default order
        let progressCells = document.querySelectorAll('tbody>tr td:nth-child(2)');
        expect(progressCells[0]).toHaveTextContent('Zelda');
        expect(progressCells[1]).toHaveTextContent('Adrian');
        expect(progressCells[2]).toHaveTextContent('Oleg');

        // checks asc order on click
        completionHeaderCell = document.querySelector('th:nth-child(2)');
        await fireEvent.click(completionHeaderCell);
        progressCells = document.querySelectorAll('tbody>tr td:nth-child(2)');
        expect(progressCells[0]).toHaveTextContent('Adrian');
        expect(progressCells[1]).toHaveTextContent('Oleg');
        expect(progressCells[2]).toHaveTextContent('Zelda');

        // checks desc order on click
        completionHeaderCell = document.querySelector('th:nth-child(2)');
        await fireEvent.click(completionHeaderCell);
        progressCells = document.querySelectorAll('tbody>tr td:nth-child(2)');
        expect(progressCells[0]).toHaveTextContent('Zelda');
        expect(progressCells[1]).toHaveTextContent('Oleg');
        expect(progressCells[2]).toHaveTextContent('Adrian');
    });

    it('Sorts rows by time of submit', async () => {
        interactions = [
            {
                user: {
                    name: 'Zelda'
                },
                deliveryExecution: {
                    id: '1',
                    startTs: '2020-11-26T10:10:17',
                    endTs: '2020-11-26T18:23:11', // submited at 6:23:11 pm time spent 8h 12m
                    status: 'closed'
                },
                positionLabel: 'Part 2',
                progressPercentage: 99
            },
            {
                user: {
                    name: 'Adrian'
                },
                deliveryExecution: {
                    id: '2',
                    startTs: '2020-11-26T10:10:17',
                    endTs: '2020-11-26T10:50:17', // submited at 10:50:17 am time spent 40m
                    status: 'closed'
                },
                positionLabel: 'Part 3',
                progressPercentage: 15
            },
            {
                user: {
                    name: 'Oleg'
                },
                deliveryExecution: {
                    id: '3',
                    startTs: '2020-11-26T10:10:17',
                    endTs: '2020-11-26T16:23:11', // submited at 4:23:11 pm, time spent 6h 12m
                    status: 'closed'
                },
                positionLabel: 'Part 1',
                progressPercentage: 33
            }
        ];

        render(Monitoring);
        interactionsStore.set(interactions);
        await tick();

        // click on finished tab
        const tabs = document.querySelectorAll('ul[role=tablist] button');
        expect(tabs[3]).toHaveTextContent('Finished (3)');
        await fireEvent.click(tabs[3]);
        expect(tabs[3]).toHaveAttribute('aria-selected', 'true');

        // get the header cell that triggers sorting on click
        // Use fresh querySelector in each round, because component inside {#key} is remounted
        let timeOfSubmitHeaderCell = document.querySelector('th:nth-child(6)');
        expect(timeOfSubmitHeaderCell).not.toBeNull();
        expect(timeOfSubmitHeaderCell.textContent).toMatch(/Finish time/);

        // check that rows are sorted by user name by default
        let usernameCells = document.querySelectorAll('tbody>tr td:nth-child(2)');
        expect(usernameCells[0]).toHaveTextContent('Adrian');
        expect(usernameCells[1]).toHaveTextContent('Oleg');
        expect(usernameCells[2]).toHaveTextContent('Zelda');

        // checks asc order on click (the oldest dates appear at the top of the list)
        await fireEvent.click(timeOfSubmitHeaderCell);
        let timeOfSubmitCells = document.querySelectorAll('tbody>tr td:nth-child(6)');
        expect(timeOfSubmitCells[0]).toHaveTextContent('Nov 26, 2020 at 10:50 am');
        expect(timeOfSubmitCells[1]).toHaveTextContent('Nov 26, 2020 at 4:23 pm');
        expect(timeOfSubmitCells[2]).toHaveTextContent('Nov 26, 2020 at 6:23 pm');

        // checks desc order on click (the oldest dates appear at the bottom of the list)
        timeOfSubmitHeaderCell = document.querySelector('th:nth-child(6)');
        await fireEvent.click(timeOfSubmitHeaderCell);
        timeOfSubmitCells = document.querySelectorAll('tbody>tr td:nth-child(6)');
        expect(timeOfSubmitCells[0]).toHaveTextContent('Nov 26, 2020 at 6:23 pm');
        expect(timeOfSubmitCells[1]).toHaveTextContent('Nov 26, 2020 at 4:23 pm');
        expect(timeOfSubmitCells[2]).toHaveTextContent('Nov 26, 2020 at 10:50 am');
    });

    it('Sorts rows by time spent', async () => {
        interactions = [
            {
                user: {
                    name: 'Zelda'
                },
                deliveryExecution: {
                    id: '1',
                    startTs: '2020-11-26T10:10:17',
                    endTs: '2020-11-26T18:23:11', // submited at 6:23:11 pm time spent 8h 12m
                    status: 'closed'
                },
                positionLabel: 'Part 2',
                progressPercentage: 99
            },
            {
                user: {
                    name: 'Adrian'
                },
                deliveryExecution: {
                    id: '2',
                    startTs: '2020-11-26T10:10:17',
                    endTs: '2020-11-26T10:50:17', // submited at 10:50:17 am time spent 40m
                    status: 'closed'
                },
                positionLabel: 'Part 3',
                progressPercentage: 15
            },
            {
                user: {
                    name: 'Oleg'
                },
                deliveryExecution: {
                    id: '3',
                    startTs: '2020-11-26T10:10:17',
                    endTs: '2020-11-26T16:23:11', // submited at 4:23:11 pm, time spent 6h 12m
                    status: 'closed'
                },
                positionLabel: 'Part 1',
                progressPercentage: 33
            }
        ];

        render(Monitoring);
        interactionsStore.set(interactions);
        await tick();

        // click on finished tab
        const tabs = document.querySelectorAll('ul[role=tablist] button');
        expect(tabs[3]).toHaveTextContent('Finished (3)');
        await fireEvent.click(tabs[3]);
        expect(tabs[3]).toHaveAttribute('aria-selected', 'true');

        // get header cells that triggers sorting on click
        // Use fresh querySelector in each round, because component inside {#key} is remounted
        let timeSpentHeaderCell = document.querySelector('th:nth-child(7)');
        expect(timeSpentHeaderCell).not.toBeNull();
        expect(timeSpentHeaderCell.textContent).toMatch(/Time spent/);

        // check that rows are sorted by user name by default
        let usernameCells = document.querySelectorAll('tbody>tr td:nth-child(2)');
        expect(usernameCells[0]).toHaveTextContent('Adrian');
        expect(usernameCells[1]).toHaveTextContent('Oleg');
        expect(usernameCells[2]).toHaveTextContent('Zelda');

        // checks asc order on click
        timeSpentHeaderCell = document.querySelector('th:nth-child(7)');
        await fireEvent.click(timeSpentHeaderCell);
        let timeSpentCells = document.querySelectorAll('tbody>tr td:nth-child(7)');
        expect(timeSpentCells[0]).toHaveTextContent('40min');
        expect(timeSpentCells[1]).toHaveTextContent('6h 12min');
        expect(timeSpentCells[2]).toHaveTextContent('8h 12min');

        // checks desc order on click
        timeSpentHeaderCell = document.querySelector('th:nth-child(7)');
        await fireEvent.click(timeSpentHeaderCell);
        timeSpentCells = document.querySelectorAll('tbody>tr td:nth-child(7)');
        expect(timeSpentCells[0]).toHaveTextContent('8h 12min');
        expect(timeSpentCells[1]).toHaveTextContent('6h 12min');
        expect(timeSpentCells[2]).toHaveTextContent('40min');
    });

    it('Sort direction is reset on tab change', async () => {
        interactions = [
            {
                user: {
                    id: '000000',
                    name: 'Zelda in progress'
                },
                deliveryExecution: {
                    id: '1',
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 2',
                progressPercentage: 99
            },
            {
                user: {
                    id: '000001',
                    name: 'Adrian in progress'
                },
                deliveryExecution: {
                    id: '2',
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 3',
                progressPercentage: 15
            },
            {
                user: {
                    id: '000002',
                    name: 'Oleg in progress'
                },
                deliveryExecution: {
                    id: '3',
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 1',
                progressPercentage: 33
            },
            {
                user: {
                    id: '000003',
                    name: 'Zelda finished'
                },
                deliveryExecution: {
                    id: '1',
                    startTs: '2020-11-26T10:10:17',
                    endTs: '2020-11-26T18:23:11',
                    status: 'closed'
                },
                positionLabel: 'Part 2',
                progressPercentage: 99
            },
            {
                user: {
                    id: '000004',
                    name: 'Adrian finished'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    endTs: '2020-11-26T10:50:17',
                    status: 'closed'
                },
                positionLabel: 'Part 3',
                progressPercentage: 15
            },
            {
                user: {
                    id: '000005',
                    name: 'Oleg finished'
                },
                deliveryExecution: {
                    id: '3',
                    startTs: '2020-11-26T10:10:17',
                    endTs: '2020-11-26T16:23:11',
                    status: 'closed'
                },
                positionLabel: 'Part 1',
                progressPercentage: 33
            }
        ];

        render(Monitoring);
        interactionsStore.set(interactions);
        await tick();

        // get header cells that triggers sorting on click
        // Use fresh querySelector in each round, because component inside {#key} is remounted
        let nameHeaderCell = document.querySelector('th:nth-child(2)');
        expect(nameHeaderCell).not.toBeNull();
        expect(nameHeaderCell.textContent).toMatch(/Name/);

        // checks original position has no default order (in progress tab)
        let nameCells = document.querySelectorAll('tbody>tr td:nth-child(2)');
        expect(nameCells[0]).toHaveTextContent('Zelda in progress');
        expect(nameCells[1]).toHaveTextContent('Adrian in progress');
        expect(nameCells[2]).toHaveTextContent('Oleg in progress');

        // checks asc order on click
        nameHeaderCell = document.querySelector('th:nth-child(2)');
        await fireEvent.click(nameHeaderCell);
        nameCells = document.querySelectorAll('tbody>tr td:nth-child(2)');
        expect(nameCells[0]).toHaveTextContent('Adrian in progress');
        expect(nameCells[1]).toHaveTextContent('Oleg in progress');
        expect(nameCells[2]).toHaveTextContent('Zelda in progress');

        // click on finished tab
        const tabs = document.querySelectorAll('ul[role=tablist] button');
        expect(tabs[3]).toHaveTextContent('Finished (3)');
        await fireEvent.click(tabs[3]);
        expect(tabs[3]).toHaveAttribute('aria-selected', 'true');

        // check that finished rows have been order asc by user name
        let usernameCells = document.querySelectorAll('tbody>tr td:nth-child(2)');
        expect(usernameCells[0]).toHaveTextContent('Adrian');
        expect(usernameCells[1]).toHaveTextContent('Oleg');
        expect(usernameCells[2]).toHaveTextContent('Zelda');

        // checks automatic sorting on previous tab changes does not modify sorting direction handler
        const usernameHeaderCell = document.querySelector('th:nth-child(2)');
        await fireEvent.click(usernameHeaderCell);
        usernameCells = document.querySelectorAll('tbody>tr td:nth-child(2)');
        expect(usernameCells[0]).toHaveTextContent('Zelda');
        expect(usernameCells[1]).toHaveTextContent('Oleg');
        expect(usernameCells[2]).toHaveTextContent('Adrian');
    });

    it('sorts test takers alphabetically asc when switching to the not started tab', async () => {
        interactions = [
            {
                user: {
                    name: 'Zelda'
                }
            },
            {
                user: {
                    name: 'Adrian'
                }
            },
            {
                user: {
                    name: 'Oleg'
                }
            }
        ];
        render(Monitoring);
        interactionsStore.set(interactions);
        await tick();

        // click on the awaiting authorization tab
        const tabs = document.querySelectorAll('ul[role=tablist] button');
        expect(tabs[0]).toHaveTextContent('Awaiting Authorization (3)');
        await fireEvent.click(tabs[0]);
        expect(tabs[0]).toHaveAttribute('aria-selected', 'true');

        // checks asc order by name
        let nameCells = document.querySelectorAll('tbody>tr td:nth-child(2)');
        expect(nameCells[0]).toHaveTextContent('Adrian');
        expect(nameCells[1]).toHaveTextContent('Oleg');
        expect(nameCells[2]).toHaveTextContent('Zelda');
    });

    it('Sorts rows by additional time', async () => {
        interactions = [
            {
                user: {
                    id: '0',
                    name: 'Aaa'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 3',
                progressPercentage: 15,
                isTimerExists: true,
                timers: {
                    test: {
                        maxTime: 9000,
                        maxTimeRemaining: 7000
                    },
                    extra: {
                        maxTime: 8000,
                        maxTimeRemaining: 6000
                    }
                },
                currentTimerLevel: 'test'
            },
            {
                user: {
                    id: '3',
                    name: 'Ddd'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 3',
                progressPercentage: 16,
                isTimerExists: true,
                timers: {
                    test: {
                        maxTime: 9000,
                        maxTimeRemaining: 7000
                    }
                },
                currentTimerLevel: 'test'
            },
            {
                user: {
                    id: '1',
                    name: 'Bbb'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 3',
                progressPercentage: 17,
                isTimerExists: true,
                timers: {
                    test: {
                        maxTime: 9000,
                        maxTimeRemaining: 7000
                    },
                    extra: {
                        maxTime: 60000,
                        maxTimeRemaining: 0
                    }
                },
                currentTimerLevel: 'test'
            },
            {
                user: {
                    id: '2',
                    name: 'Ccc'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 3',
                progressPercentage: 18,
                isTimerExists: true,
                timers: {
                    test: {
                        maxTime: 9000,
                        maxTimeRemaining: 7000
                    },
                    extra: {
                        maxTime: 7000,
                        maxTimeRemaining: 7000
                    }
                },
                currentTimerLevel: 'test'
            },
            {
                user: {
                    id: '4',
                    name: 'Eee'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 3',
                progressPercentage: 19,
                isTimerExists: true,
                timers: {
                    test: {
                        maxTime: 9000,
                        maxTimeRemaining: 7000
                    },
                    extra: {
                        maxTime: 0,
                        maxTimeRemaining: 0
                    }
                },
                currentTimerLevel: 'test'
            }
        ];

        render(Monitoring);
        interactionsStore.set(interactions);
        await tick();

        // ensure in progress tab is opened
        const tabs = document.querySelectorAll('ul[role=tablist] button');
        expect(tabs[1]).toHaveTextContent('In progress (5)');
        await fireEvent.click(tabs[1]);
        expect(tabs[1]).toHaveAttribute('aria-selected', 'true');

        // get header cells that triggers sorting on click
        // Use fresh querySelector in each round, because component inside {#key} is remounted
        let headerCell = document.querySelector('th:nth-child(8)');
        expect(headerCell).not.toBeNull();

        // checks original positions are sorted by progressPercentage ASC
        let cells = document.querySelectorAll('tbody>tr td:nth-child(8)');
        expect(cells[0]).toHaveTextContent('8s');
        expect(cells[1]).toHaveTextContent('-');
        expect(cells[2]).toHaveTextContent('1min');
        expect(cells[3]).toHaveTextContent('7s');
        expect(cells[4]).toHaveTextContent('-');

        // checks asc order on click
        headerCell = document.querySelector('th:nth-child(8)');
        await fireEvent.click(headerCell);
        cells = document.querySelectorAll('tbody>tr td:nth-child(8)');
        expect(cells[0]).toHaveTextContent('-');
        expect(cells[1]).toHaveTextContent('-');
        expect(cells[2]).toHaveTextContent('7s');
        expect(cells[3]).toHaveTextContent('8s');
        expect(cells[4]).toHaveTextContent('1min');

        // checks desc order on click
        headerCell = document.querySelector('th:nth-child(8)');
        await fireEvent.click(headerCell);
        cells = document.querySelectorAll('tbody>tr td:nth-child(8)');
        expect(cells[0]).toHaveTextContent('1min');
        expect(cells[1]).toHaveTextContent('8s');
        expect(cells[2]).toHaveTextContent('7s');
        expect(cells[3]).toHaveTextContent('-');
        expect(cells[4]).toHaveTextContent('-');
    });

    it('Sorts rows by status', async () => {
        interactions = [
            {
                user: {
                    id: '0',
                    name: 'Aaa'
                },
                deliveryExecution: {
                    id: '1',
                    startTs: '2020-11-26T10:10:17',
                    endTs: '2020-11-26T11:10:17',
                    status: 'closed'
                },
                positionLabel: 'Part 3',
                progressPercentage: 15
            },
            {
                user: {
                    id: '1',
                    name: 'Bbb'
                },
                deliveryExecution: {
                    id: '2',
                    startTs: '2020-11-26T10:10:17',
                    endTs: '2020-11-26T11:10:17',
                    status: 'terminated'
                },
                positionLabel: 'Part 3',
                progressPercentage: 15
            },
            {
                user: {
                    id: '2',
                    name: 'Ccc'
                },
                deliveryExecution: {
                    id: '3',
                    startTs: '2020-11-26T10:10:17',
                    endTs: '2020-11-26T11:10:17',
                    status: 'closed'
                },
                positionLabel: 'Part 3',
                progressPercentage: 15
            }
        ];

        render(Monitoring);
        interactionsStore.set(interactions);
        await tick();

        // ensure finished tab is opened
        const tabs = document.querySelectorAll('ul[role=tablist] button');
        expect(tabs[3]).toHaveTextContent('Finished (3)');
        await fireEvent.click(tabs[3]);
        expect(tabs[3]).toHaveAttribute('aria-selected', 'true');

        // get header cells that triggers sorting on click
        // Use fresh querySelector in each round, because component inside {#key} is remounted
        let headerCell = document.querySelector('th:nth-child(5)');
        expect(headerCell).not.toBeNull();

        // checks original position has no default order
        let cells = document.querySelectorAll('tbody>tr td:nth-child(5)');
        expect(cells[0]).toHaveTextContent('EXAMINEE SUBMISSION');
        expect(cells[1]).toHaveTextContent('TERMINATED BY PROCTOR');
        expect(cells[2]).toHaveTextContent('EXAMINEE SUBMISSION');

        // checks asc order on click
        headerCell = document.querySelector('th:nth-child(5)');
        await fireEvent.click(headerCell);
        cells = document.querySelectorAll('tbody>tr td:nth-child(5)');
        expect(cells[0]).toHaveTextContent('EXAMINEE SUBMISSION');
        expect(cells[1]).toHaveTextContent('EXAMINEE SUBMISSION');
        expect(cells[2]).toHaveTextContent('TERMINATED BY PROCTOR');

        // checks desc order on click
        headerCell = document.querySelector('th:nth-child(5)');
        await fireEvent.click(headerCell);
        cells = document.querySelectorAll('tbody>tr td:nth-child(5)');
        expect(cells[0]).toHaveTextContent('TERMINATED BY PROCTOR');
        expect(cells[1]).toHaveTextContent('EXAMINEE SUBMISSION');
        expect(cells[2]).toHaveTextContent('EXAMINEE SUBMISSION');
    });
});

describe('Monitoring group switcher', () => {
    beforeEach(() => {
        activeGroupStore.set();
    });

    it('Default group is set to activeGroupStore value when exists', async () => {
        // set a JWT without NRPS
        accessTokenStore.set(jwtWithExtraGroups);
        render(Monitoring);

        const notStartedTab = document.querySelector('ul[role=tablist] button');
        expect(notStartedTab).toHaveTextContent('Not started');
        const groups = document.querySelectorAll('.top-area aside .select .option');
        // the group switcher exists and offers all available classrooms as options
        expect(groups).toHaveLength(customClaimGroups['groups.allContexts'].length);
        let i = 0;
        for (const context of customClaimGroups['groups.allContexts']) {
            await fireEvent.click(notStartedTab);
            await fireEvent.mouseUp(groups[i++]);
            expect(document.querySelector('.top-area aside .select .option.selected')).toHaveTextContent(
                context.label || context.id
            );
        }
    });

    it('Does not render group switcher when no extra claims present on JWT', async () => {
        render(Monitoring);

        const groupsSwitcher = document.querySelectorAll('.top-area aside span.select');

        // group switcher exists and default value is correct
        expect(groupsSwitcher.length).toBe(0);
    });
});

describe('Remaining Monitoring logic', () => {
    it('updating interactions store renders a new row', async () => {
        const newInteraction = {
            user: {
                name: 'I am new',
                id: 321
            },
            deliveryExecution: {
                startTs: '2020-11-26T10:10:17',
                status: 'interacting',
                id: 123
            },
            positionLabel: 'Part 3',
            progressPercentage: 66
        };

        render(Monitoring);

        // Monitoring is rendered with no tts
        const tabs = document.querySelectorAll('ul[role=tablist] button');
        expect(tabs[1]).toHaveTextContent('In progress (0)');

        // updates interactions store and checks that a new row is displayed
        updateInteractionsStore(newInteraction);
        await tick();
        expect(tabs[1]).toHaveTextContent('In progress (1)');
    });

    it('Displays time spent on test with expected format', async () => {
        interactions = [
            {
                user: {
                    name: 'Zelda'
                },
                deliveryExecution: {
                    id: '1',
                    startTs: '2020-11-26T10:10:17',
                    endTs: '2020-11-26T18:23:11', // time spent 8h 12m
                    status: 'closed'
                },
                positionLabel: 'Part 2',
                progressPercentage: 99
            },
            {
                user: {
                    name: 'Adrian'
                },
                deliveryExecution: {
                    id: '2',
                    startTs: '2020-11-26T10:10:17',
                    endTs: '2020-11-26T10:50:17', // time spent 40m
                    status: 'closed'
                },
                positionLabel: 'Part 3',
                progressPercentage: 15
            },
            {
                user: {
                    name: 'Oleg'
                },
                deliveryExecution: {
                    id: '3',
                    startTs: '2020-11-25T10:10:17',
                    endTs: '2020-11-26T16:23:11', // time spent 1d 6h 12m
                    status: 'closed'
                },
                positionLabel: 'Part 1',
                progressPercentage: 33
            },
            {
                user: {
                    name: 'Adrian'
                },
                deliveryExecution: {
                    id: '4',
                    startTs: '2020-11-25T10:10:17',
                    endTs: '2020-11-26T10:50:17', // time spent 1d 0h 40m
                    status: 'closed'
                },
                positionLabel: 'Part 3',
                progressPercentage: 15
            }
        ];

        render(Monitoring);
        interactionsStore.set(interactions);
        await tick();

        // click on finished tab
        const tabs = document.querySelectorAll('ul[role=tablist] button');
        await fireEvent.click(tabs[3]);

        // checks that every time spent format is the expected one
        let timeSpentCells = document.querySelectorAll('tbody>tr td:nth-child(7)');
        expect(timeSpentCells[0]).toHaveTextContent('40min');
        expect(timeSpentCells[1]).toHaveTextContent('1d 40min');
        expect(timeSpentCells[2]).toHaveTextContent('1d 6h 12min');
        expect(timeSpentCells[3]).toHaveTextContent('8h 12min');
    });

    it('Formats anonymous user to the correct format', async () => {
        interactions = [
            {
                user: {
                    id: 'anonymous-93fea117-5a30-43a3-83f2-f4d688505325',
                    name: ''
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 2',
                progressPercentage: 99
            },
            {
                user: {
                    id: 'anonymous-93fea117-5a30-43a3-83f2-f4d688505326',
                    name: 'adrian'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                positionLabel: 'Part 3',
                progressPercentage: 15
            }
        ];

        render(Monitoring);
        interactionsStore.set(interactions);
        await tick();

        const nameCells = document.querySelectorAll('tbody>tr td:nth-child(2)');
        expect(nameCells[0]).toHaveTextContent('Anonymous (505325)');
        expect(nameCells[1]).toHaveTextContent('adrian');
    });

    it('Paused row has a resume button which posts ACS', async () => {
        interactions = [
            {
                user: {
                    name: 'paused 1'
                },
                deliveryExecution: {
                    id: 'paused-id',
                    startTs: '2020-11-26T10:10:17',
                    status: 'suspended'
                },
                title: 'gaming',
                ipAddress: '90.164.131.227',
                positionLabel: 'Part 1',
                progressPercentage: 55
            }
        ];
        // enable resume action
        accessTokenStore.set(jwtWithNrpsAllActions);

        render(Monitoring);
        interactionsStore.set(interactions);
        await tick();

        // click on not started tab and check it becomes active
        const tabs = document.querySelectorAll('ul[role=tablist] button');
        expect(tabs[2]).toHaveTextContent('Paused (1)');
        expect(tabs[2]).not.toHaveAttribute('aria-selected', 'true');
        await fireEvent.click(tabs[2]);
        expect(tabs[2]).toHaveAttribute('aria-selected', 'true');

        const firstRowResumeIcon = document.querySelector('tbody>tr .icon');
        expect(firstRowResumeIcon).toBeInTheDocument();
        await fireEvent.click(firstRowResumeIcon);

        expect(postBulkAcs).toHaveBeenCalledWith('resume', interactions);
    });
});

describe('redirection to details component', () => {
    beforeEach(() => {
        selectedInteractionsStore.set([]);
    });
    afterEach(() => {
        selectedInteractionsStore.set([]);
    });

    it('Redirects to details view when clicked on in progress row', async () => {
        router.redirect = jest.fn();

        interactions = [
            {
                user: {
                    name: 'Zelda'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting',
                    id: 'inProgress-id'
                },
                positionLabel: 'Part 2',
                progressPercentage: 99
            }
        ];

        render(Monitoring);
        interactionsStore.set(interactions);
        await tick();

        // get in progress rows and click on first row
        const inProgressRows = document.querySelectorAll('tbody>tr');
        await fireEvent.click(inProgressRows[0]);

        // check activeTabStore is set to finished
        expect(get(activeTabStore)).toBe(tabKeys.inProgress);

        // check router redirected to details view
        expect(router.redirect).toHaveBeenCalledWith('/details');

        // check selectedInteraction store was correctly set to clicked interaction
        expect(get(selectedInteractionsStore)).toEqual([interactions[0]]);
    });

    it('Redirects to details view when clicked on finished row', async () => {
        router.redirect = jest.fn();

        interactions = [
            {
                user: {
                    name: 'Zelda'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    endTs: '2020-11-26T18:23:11', // time spent 8h 12m
                    status: 'terminated',
                    id: 'finished-id'
                },
                positionLabel: 'Part 2',
                progressPercentage: 99
            }
        ];

        render(Monitoring);
        interactionsStore.set(interactions);
        await tick();

        // click on finished tab
        const tabs = document.querySelectorAll('ul[role=tablist] button');
        await fireEvent.click(tabs[3]);

        // get finished rows and click on first row
        const finishedRows = document.querySelectorAll('tbody>tr');
        await fireEvent.click(finishedRows[0]);

        // check activeTabStore is set to finished
        expect(get(activeTabStore)).toBe(tabKeys.finished);

        // check router redirected to details view
        expect(router.redirect).toHaveBeenCalledWith('/details');
        // check selectedInteraction store was correctly set to clicked interaction
        expect(get(selectedInteractionsStore)).toEqual([interactions[0]]);
    });
});

describe('ACS disponibility', () => {
    beforeEach(() => {
        selectedInteractionsStore.set([]);
    });
    afterEach(() => {
        selectedInteractionsStore.set([]);
    });

    const jwtWithTerminate = getJwtWithClaims(nrpsClaim, contextClaim, {
        availableActions: ['terminate']
    });
    const jwtWithExtendTime = getJwtWithClaims(nrpsClaim, contextClaim, {
        availableActions: ['extend_time']
    });

    it('ACS enabled on inProgress tab if report or terminate are supported', async () => {
        // set JWT with Terminate ACS supported
        accessTokenStore.set(jwtWithTerminate);

        interactions = [
            {
                user: {
                    name: 'Zelda'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting',
                    id: 'inProgress-id'
                },
                positionLabel: 'Part 2',
                progressPercentage: 99
            }
        ];

        // init component and interactions
        render(Monitoring);
        interactionsStore.set(interactions);
        await tick();

        // check that first header cell has no content (checkbox header cell)
        const firstHeaderCell = document.querySelector('thead th');
        expect(firstHeaderCell).toHaveTextContent('');

        // check that first cell on row has no content (checkbox header cell)
        const firstRow = document.querySelector('tbody > tr');
        expect(firstRow.querySelector('td')).toHaveTextContent('');

        // check that clicking on rows redirects to details
        router.redirect = jest.fn();

        await fireEvent.click(firstRow);
        /*
         * until handleRowClick and handleCheck are better implemented (on Datatable component)
         * we need to wait here until timeouts are resolved and redirection actually happens
         */
        await new Promise(resolve => setTimeout(resolve, 0));
        expect(router.redirect).toHaveBeenCalledWith('/details');
    });

    it('ACS depends on interactions for extend_time', async () => {
        accessTokenStore.set(jwtWithExtendTime);

        render(Monitoring);

        const getCheckboxForRow = idx =>
            document.querySelector(`tbody > tr:nth-child(${idx + 1}) td:nth-child(1) input[type="checkbox"]`);
        const getExtendTimeBtn = () => document.querySelector('button[aria-label^="Extend time"]');

        //no timers -> no checkbox column
        interactions = [
            {
                user: {
                    name: 'no-timers'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting',
                    id: 'inProgress-no-timers'
                },
                positionLabel: 'Part 2',
                progressPercentage: 99
            }
        ];
        interactionsStore.set(interactions);
        await tick();
        expect(getCheckboxForRow(0)).toBeFalsy();

        //timer delivery appears -> checkbox column appears
        interactions = [
            ...interactions,
            {
                isTimerExists: true,
                timers: null,
                currentTimerLevel: null,
                user: {
                    name: 'timers'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting',
                    id: 'inProgress-timers'
                },
                positionLabel: 'Part 2',
                progressPercentage: 99
            }
        ];
        interactionsStore.set(interactions);
        await tick();
        expect(getCheckboxForRow(0)).toBeTruthy();

        //select interaction without timers -> no extend_time button
        router.redirect = jest.fn();
        expect(getCheckboxForRow(0)).not.toBeChecked();
        expect(getCheckboxForRow(1)).not.toBeChecked();
        await fireEvent.click(getCheckboxForRow(0));
        await tick();
        expect(getCheckboxForRow(0)).toBeChecked();
        expect(getExtendTimeBtn()).toBeFalsy();

        //select all interactions -> button appears; acs is performed only for only timer deliveries
        await fireEvent.click(getCheckboxForRow(1));
        await tick();
        expect(getCheckboxForRow(0)).toBeChecked();
        expect(getCheckboxForRow(1)).toBeChecked();
        expect(getExtendTimeBtn()).toBeTruthy();
        await fireEvent.click(getExtendTimeBtn());
        await tick();
        expect(get(selectedInteractionsStore)).toEqual([interactions[1]]);
        await new Promise(resolve => setTimeout(resolve, 0));
        expect(router.redirect).toHaveBeenCalledWith('/extend-time');
    });
});

// block skipped until NRPS behaviour is more clearly known,
// now that notStarted tab is present for all users
describe.skip('Not started tab visibility', () => {
    const nrpsOnMainAndExtra = getJwtWithClaims(nrpsClaim, contextClaim2, {
        availableActions: ['reopen', 'report'],
        'groups.nrpsUrlPattern': '',
        ...customClaimGroups
    });
    const noNrps = getJwtWithClaims(null, contextClaim2, {
        availableActions: ['reopen', 'report'],
        ...customClaimGroups
    });

    beforeEach(() => {
        activeGroupStore.set();
    });

    it('displays awaiting authorization tab if NRPS is present on main and custom groups', async () => {
        accessTokenStore.set(nrpsOnMainAndExtra);
        render(Monitoring);

        // check main context tabs
        let tabs = document.querySelectorAll('ul[role=tablist] button');
        expect(tabs[0]).toHaveTextContent('AWAITING_AUTHORIZATION (0)');

        // check extra groups tabs
        const groupsSwitcher = document.querySelectorAll('.top-area aside span.select');
        const availableGroups = groupsSwitcher[0].querySelectorAll('.listbox span');

        await fireEvent.click(availableGroups[1]);

        tabs = document.querySelectorAll('ul[role=tablist] button');
        expect(tabs[0]).toHaveTextContent('AWAITING_AUTHORIZATION (0)');
    });

    it('hides not started tab if NRPS is not present either for main nor custom groups', async () => {
        accessTokenStore.set(noNrps);
        render(Monitoring);

        // check main context tabs
        let tabs = document.querySelectorAll('ul[role=tablist] button');
        expect(tabs[0]).toHaveTextContent('In progress (0)');

        // check extra groups tabs
        const groupsSwitcher = document.querySelectorAll('.top-area aside span.select');
        const availableGroups = groupsSwitcher[0].querySelectorAll('.listbox span');

        await fireEvent.click(availableGroups[1]);

        tabs = document.querySelectorAll('ul[role=tablist] button');
        expect(tabs[0]).toHaveTextContent('In progress (0)');
    });
});

describe('select mode', () => {
    it('selects row on long row press', async () => {
        interactions = [
            {
                user: {
                    name: 'in progress 1'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                title: 'gaming',
                positionLabel: 'Part 1',
                progressPercentage: 55
            }
        ];
        render(Monitoring);
        // Set JWT without IP
        accessTokenStore.set(jwtWithNrpsNoIP);
        interactionsStore.set(interactions);
        await tick();
        const firstRow = document.querySelector('tbody > tr');

        await fireEvent.mouseDown(firstRow);
        await new Promise(res => setTimeout(res, 600));
        await fireEvent.click(firstRow);

        // Use fresh querySelector, because component inside {#key} is remounted
        expect(document.querySelector('tbody > tr input[type="checkbox"]')).toBeChecked();
    });

    it('while in select mode row click acts like check action', async () => {
        interactions = [
            {
                user: {
                    name: 'in progress 1'
                },
                deliveryExecution: {
                    id: '1',
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                title: 'gaming',
                positionLabel: 'Part 1',
                progressPercentage: 55
            },
            {
                user: {
                    name: 'in progress 2'
                },
                deliveryExecution: {
                    id: '2',
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                title: 'gaming',
                positionLabel: 'Part 1',
                progressPercentage: 56
            }
        ];
        render(Monitoring);
        // Set JWT without IP
        accessTokenStore.set(jwtWithNrpsNoIP);
        interactionsStore.set(interactions);
        await tick();
        expect(document.querySelector('tbody :checked')).toBeNull();

        const [firstRow] = document.querySelectorAll('tbody > tr');

        await fireEvent.click(firstRow.querySelector('input[type="checkbox"]'));
        // Use fresh querySelector, because component inside {#key} is remounted
        let checkboxes = document.querySelectorAll('tbody > tr input[type="checkbox"]');
        expect(checkboxes[0]).toBeChecked();
        expect(checkboxes[1]).not.toBeChecked();

        const [, secondRow] = document.querySelectorAll('tbody > tr');
        await fireEvent.click(secondRow);
        checkboxes = document.querySelectorAll('tbody > tr input[type="checkbox"]');
        expect(checkboxes[0]).toBeChecked();
        expect(checkboxes[1]).toBeChecked();
    });

    it('Bulk actions redirects to ACS', async () => {
        // check that clicking on rows redirects to details
        router.redirect = jest.fn();

        interactions = [
            {
                user: {
                    name: 'in progress 1'
                },
                deliveryExecution: {
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                title: 'gaming',
                positionLabel: 'Part 1',
                progressPercentage: 55
            }
        ];
        render(Monitoring);
        // Set JWT without IP
        accessTokenStore.set(jwtWithNrpsNoIP);
        interactionsStore.set(interactions);
        await tick();
        const firstRow = document.querySelector('tbody > tr');

        await fireEvent.mouseDown(firstRow);
        await new Promise(res => setTimeout(res, 600));
        await fireEvent.click(firstRow);
        // Use fresh querySelector, because component inside {#key} is remounted
        expect(document.querySelector('tbody > tr input[type="checkbox"]')).toBeChecked();

        const reportAcs = document.querySelector('button[aria-label="Report"]');
        await fireEvent.click(reportAcs);

        expect(router.redirect).toHaveBeenCalledWith('/report');
    });

    it('does not allow selection of disabled checkboxes', async () => {
        interactions = [
            {
                user: {
                    id: 'user1',
                    name: 'user 1',
                    sourcedId: 'source1'
                },
                deliveryExecution: {
                    id: '1',
                    startTs: '2020-11-26T10:10:17',
                    status: 'authorized' // This status makes checkbox disabled in awaitingAuthorization tab
                },
                title: 'test 1',
                positionLabel: 'Part 1',
                progressPercentage: 0,
                ipAddress: '127.0.0.1',
                locale: 'en-US'
            },
            {
                user: {
                    id: 'user2',
                    name: 'user 2',
                    sourcedId: 'source2'
                },
                deliveryExecution: {
                    id: '2',
                    startTs: '2020-11-26T10:10:17',
                    status: 'initial' // This status keeps checkbox enabled
                },
                title: 'test 2',
                positionLabel: 'Part 1',
                progressPercentage: 0,
                ipAddress: '127.0.0.2',
                locale: 'en-US'
            },
            {
                user: {
                    id: 'user3',
                    name: 'user 3',
                    sourcedId: 'source3'
                },
                deliveryExecution: {
                    id: '3',
                    startTs: '2020-11-26T10:10:17',
                    status: 'deleted' // This status makes checkbox disabled in inProgress tab
                },
                title: 'test 3',
                positionLabel: 'Part 2',
                progressPercentage: 50,
                ipAddress: '127.0.0.3',
                locale: 'en-US'
            },
            {
                user: {
                    id: 'user4',
                    name: 'user 4',
                    sourcedId: 'source4'
                },
                deliveryExecution: {
                    id: '4',
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting' // This status keeps checkbox enabled in inProgress tab
                },
                title: 'test 4',
                positionLabel: 'Part 2',
                progressPercentage: 60,
                ipAddress: '127.0.0.4',
                locale: 'en-US'
            }
        ];
        render(Monitoring);
        accessTokenStore.set(jwtWithNrpsNoIP);
        interactionsStore.set(interactions);

        // Test awaitingAuthorization tab
        activeTabStore.set('awaitingAuthorization');
        await tick();

        // Check initial state
        let checkboxes = document.querySelectorAll('tbody > tr input[type="checkbox"]');
        expect(checkboxes.length).toBe(2);
        expect(checkboxes[0]).not.toBeChecked();
        expect(checkboxes[1]).not.toBeChecked();

        // First checkbox should be disabled (authorized status)
        expect(checkboxes[0]).toBeDisabled();
        // Second checkbox should be enabled (initial status)
        expect(checkboxes[1]).not.toBeDisabled();

        // Click the second checkbox to enable select mode
        await fireEvent.click(checkboxes[1]);
        await tick();

        checkboxes = document.querySelectorAll('tbody > tr input[type="checkbox"]');
        expect(checkboxes[1]).toBeChecked();
        expect(checkboxes[0]).not.toBeChecked();

        // Now try to click the first row (with disabled checkbox) in select mode
        let rows = document.querySelectorAll('tbody > tr');
        await fireEvent.click(rows[0]);
        await tick();

        checkboxes = document.querySelectorAll('tbody > tr input[type="checkbox"]');
        expect(checkboxes[0]).not.toBeChecked(); // Should remain unchecked because it's disabled
        expect(checkboxes[1]).toBeChecked(); // Should remain checked

        // Test inProgress tab with deleted status
        activeTabStore.set('inProgress');
        await tick();

        checkboxes = document.querySelectorAll('tbody > tr input[type="checkbox"]');
        expect(checkboxes.length).toBe(2);
        expect(checkboxes[0]).not.toBeChecked();
        expect(checkboxes[1]).not.toBeChecked();

        // First checkbox should be disabled (deleted status)
        expect(checkboxes[0]).toBeDisabled();
        // Second checkbox should be enabled (interacting status)
        expect(checkboxes[1]).not.toBeDisabled();

        // Click the second checkbox to enable select mode
        await fireEvent.click(checkboxes[1]);
        await tick();

        checkboxes = document.querySelectorAll('tbody > tr input[type="checkbox"]');
        expect(checkboxes[1]).toBeChecked();
        expect(checkboxes[0]).not.toBeChecked();

        // Try to click the first row (with disabled checkbox due to deleted status)
        rows = document.querySelectorAll('tbody > tr');
        await fireEvent.click(rows[0]);
        await tick();

        checkboxes = document.querySelectorAll('tbody > tr input[type="checkbox"]');
        expect(checkboxes[0]).not.toBeChecked(); // Should remain unchecked because it's disabled (deleted)
        expect(checkboxes[1]).toBeChecked(); // Should remain checked
    });
});

describe('Monitoring Tabs Visibility based on hideTabs claims', () => {
    test('All tabs are visible when hideTabs is empty', async () => {
        const hideTabs = getJwtWithClaims(nrpsClaim, contextClaim, {
            hideTabs: []
        });
        accessTokenStore.set(hideTabs);
        render(Monitoring);
        await tick();
        const tabs = document.querySelectorAll('ul[role=tablist] button');
        expect(tabs.length).toBe(4);
        expect(tabs[0]).toHaveTextContent('Awaiting Authorization (0)');
        expect(tabs[1]).toHaveTextContent('In progress (0)');
        expect(tabs[2]).toHaveTextContent('Paused (0)');
        expect(tabs[3]).toHaveTextContent('Finished (0)');
    });

    test('Hides only the awaiting-authorization tab when specified', async () => {
        const hideTabs = getJwtWithClaims(nrpsClaim, contextClaim, {
            hideTabs: [tabKeysEnableToHide.awaitingAuthorization]
        });
        accessTokenStore.set(hideTabs);
        render(Monitoring);
        await tick();
        const tabs = document.querySelectorAll('ul[role=tablist] button');
        expect(tabs.length).toBe(3);
        expect(tabs[0]).toHaveTextContent('In progress (0)');
        expect(tabs[1]).toHaveTextContent('Paused (0)');
        expect(tabs[2]).toHaveTextContent('Finished (0)');
    });

    test('Hides only the paused tab when specified', async () => {
        const hideTabs = getJwtWithClaims(nrpsClaim, contextClaim, {
            hideTabs: [tabKeysEnableToHide.paused]
        });
        accessTokenStore.set(hideTabs);
        render(Monitoring);
        await tick();
        const tabs = document.querySelectorAll('ul[role=tablist] button');
        expect(tabs.length).toBe(3);
        expect(tabs[0]).toHaveTextContent('Awaiting Authorization (0)');
        expect(tabs[1]).toHaveTextContent('In progress (0)');
        expect(tabs[2]).toHaveTextContent('Finished (0)');
    });

    test('Hides both awaiting-authorization and paused tabs when both are specified', async () => {
        const hideTabs = getJwtWithClaims(nrpsClaim, contextClaim, {
            hideTabs: [tabKeysEnableToHide.awaitingAuthorization, tabKeysEnableToHide.paused]
        });
        accessTokenStore.set(hideTabs);
        render(Monitoring);
        await tick();
        const tabs = document.querySelectorAll('ul[role=tablist] button');
        expect(tabs.length).toBe(2);
        expect(tabs[0]).toHaveTextContent('In progress (0)');
        expect(tabs[1]).toHaveTextContent('Finished (0)');
    });
});

describe('Monitoring with batteries', () => {
    beforeEach(() => {
        selectedInteractionsStore.set([]);
    });
    afterEach(() => {
        selectedInteractionsStore.set([]);
    });

    it('Renders correct amount of in progress and finished rows with battery in progress', async () => {
        interactions = [
            {
                user: {
                    name: 'in progress 1',
                    id: '1'
                },
                battery: {
                    name: 'battery1',
                    id: '100000'
                },
                deliveryExecution: {
                    id: '000001',
                    startTs: '2020-11-26T10:10:17',
                    status: 'initial'
                },
                title: 'gaming',
                ipAddress: '90.164.131.227',
                positionLabel: 'Part 1',
                progressPercentage: 10
            },
            {
                user: {
                    name: 'in progress 1',
                    id: '2'
                },
                battery: {
                    name: 'battery1',
                    id: '100000'
                },
                deliveryExecution: {
                    id: '000002',
                    startTs: '2020-11-26T10:10:17',
                    status: 'interacting'
                },
                title: 'gaming',
                ipAddress: '90.164.131.227',
                positionLabel: 'Part 2',
                progressPercentage: 10
            },
            {
                user: {
                    name: 'in progress 1',
                    id: '2'
                },
                battery: {
                    name: 'battery1',
                    id: '100000'
                },
                deliveryExecution: {
                    id: '000003',
                    startTs: '2020-11-26T10:10:17',
                    endTs: '2020-11-26T11:27:53',
                    status: 'closed'
                },
                title: 'gaming',
                ipAddress: '90.164.131.227',
                positionLabel: 'Part 1',
                progressPercentage: 10
            }
        ];
        // Set JWT without IP
        accessTokenStore.set(jwtWithNrpsNoIP);

        render(Monitoring);
        interactionsStore.set(interactions);
        await tick();
        const tabs = document.querySelectorAll('ul[role=tablist] button');
        expect(tabs.length).toBe(4);
        expect(tabs[0]).toHaveTextContent('Awaiting Authorization (1)');
        expect(tabs[1]).toHaveTextContent('In progress (1)');
        expect(tabs[2]).toHaveTextContent('Paused (0)');
        expect(tabs[3]).toHaveTextContent('Finished (0)');
    });

    it('Renders correct amount of in progress and finished rows with battery finished', async () => {
        interactions = [
            {
                user: {
                    name: 'in progress 1',
                    id: '1'
                },
                battery: {
                    name: 'battery1',
                    id: '100000'
                },
                deliveryExecution: {
                    id: '000001',
                    startTs: '2020-11-26T10:10:17',
                    status: 'initial'
                },
                title: 'gaming',
                ipAddress: '90.164.131.227',
                positionLabel: 'Part 1',
                progressPercentage: 10
            },
            {
                user: {
                    name: 'in progress 1',
                    id: '2'
                },
                battery: {
                    name: 'battery1',
                    id: '100000'
                },
                deliveryExecution: {
                    id: '000002',
                    startTs: '2020-11-26T10:10:17',
                    status: 'closed'
                },
                title: 'gaming',
                ipAddress: '90.164.131.227',
                positionLabel: 'Part 2',
                progressPercentage: 10
            },
            {
                user: {
                    name: 'in progress 1',
                    id: '2'
                },
                battery: {
                    name: 'battery1',
                    id: '100000'
                },
                deliveryExecution: {
                    id: '000003',
                    startTs: '2020-11-26T10:10:17',
                    endTs: '2020-11-26T11:27:53',
                    status: 'closed'
                },
                title: 'gaming',
                ipAddress: '90.164.131.227',
                positionLabel: 'Part 1',
                progressPercentage: 10
            }
        ];
        // Set JWT without IP
        accessTokenStore.set(jwtWithNrpsNoIP);

        render(Monitoring);
        interactionsStore.set(interactions);
        await tick();
        const tabs = document.querySelectorAll('ul[role=tablist] button');
        expect(tabs.length).toBe(4);
        expect(tabs[0]).toHaveTextContent('Awaiting Authorization (1)');
        expect(tabs[1]).toHaveTextContent('In progress (0)');
        expect(tabs[2]).toHaveTextContent('Paused (0)');
        expect(tabs[3]).toHaveTextContent('Finished (1)');
    });

    it('display correct TT on Battery in sequence and several TTs', async () => {
        router.redirect = jest.fn();
        interactions = [
            {
                user: {
                    name: 'TT2',
                    id: '2'
                },
                battery: {
                    name: 'battery1',
                    id: '100000'
                },
                deliveryExecution: {
                    startTs: '2025-04-23T13:54:56+00:00',
                    endTs: '2025-04-23T13:56:07+00:00',
                    status: 'closed',
                    delivery: {
                        id: '000002'
                    },
                    id: '000002'
                },
                title: 'test 2',
                ipAddress: '90.164.131.227',
                positionLabel: 'Part 1',
                progressPercentage: 10
            },
            {
                user: {
                    name: 'TT2',
                    id: '2'
                },
                battery: {
                    name: 'battery1',
                    id: '100000'
                },
                deliveryExecution: {
                    delivery: {
                        id: '000003'
                    },
                    id: '000003',
                    startTs: '2025-04-23T13:54:56+00:00',
                    endTs: '2025-04-23T13:55:00+00:00',
                    status: 'closed'
                },
                title: 'test 1',
                ipAddress: '90.164.131.227',
                positionLabel: 'Part 1',
                progressPercentage: 10
            },
            {
                user: {
                    name: 'TT3',
                    id: '3'
                },
                battery: {
                    name: 'battery1',
                    id: '100000'
                },
                deliveryExecution: {
                    delivery: {
                        id: '000003'
                    },
                    id: '000003',
                    startTs: '2020-11-26T10:10:17',
                    endTs: '2020-11-26T10:10:17',
                    status: 'closed'
                },
                title: 'test 1',
                ipAddress: '90.164.131.227',
                positionLabel: 'Part 1',
                progressPercentage: 10
            },
            {
                user: {
                    name: 'TT3',
                    id: '3'
                },
                battery: {
                    name: 'battery1',
                    id: '100000'
                },
                deliveryExecution: {
                    delivery: {
                        id: '000002'
                    },
                    startTs: '2020-11-26T10:10:17',
                    endTs: '2020-11-26T12:27:53',
                    status: 'closed',
                    id: '000002'
                },
                title: 'test 2',
                ipAddress: '90.164.131.227',
                positionLabel: 'Part 1',
                progressPercentage: 10
            }
        ];
        // Set JWT without IP
        accessTokenStore.set(jwtWithNrpsNoIP);

        render(Monitoring);
        interactionsStore.set(interactions);
        await tick();
        const tabs = document.querySelectorAll('ul[role=tablist] button');
        expect(tabs.length).toBe(4);
        expect(tabs[3]).toHaveTextContent('Finished (2)');

        // click on finished tab
        expect(tabs[3]).not.toHaveAttribute('aria-selected', 'true');
        await fireEvent.click(tabs[3]);
        expect(tabs[3]).toHaveAttribute('aria-selected', 'true');

        const table = document.querySelectorAll('tbody tr');
        expect(table.length).toBe(2);
        const firstRowCells = table[0].querySelectorAll('td');
        const secondRowCells = table[1].querySelectorAll('td');
        expect(firstRowCells[1]).toHaveTextContent('TT2');
        expect(firstRowCells[4]).toHaveTextContent(timestampToFinishTime('2025-04-23T13:56:07+00:00'));
        expect(secondRowCells[1]).toHaveTextContent('TT3');
        expect(secondRowCells[4]).toHaveTextContent(timestampToFinishTime('2020-11-26T12:27:53'));

        await fireEvent.click(table[0]);
        // check router redirected to details view
        expect(router.redirect).toHaveBeenCalledWith('/details');
        // check selectedInteraction store was correctly set to clicked interaction
        expect(get(selectedInteractionsStore)).toEqual([
            { ...interactions[0], batteryName: interactions[0].battery.name }
        ]);

        await fireEvent.click(table[1]);
        // check router redirected to details view
        expect(router.redirect).toHaveBeenCalledWith('/details');
        // check selectedInteraction store was correctly set to clicked interaction
        expect(get(selectedInteractionsStore)).toEqual([
            { ...interactions[3], batteryName: interactions[3].battery.name }
        ]);
    });
});
