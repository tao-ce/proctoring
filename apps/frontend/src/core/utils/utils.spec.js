// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { sortInteractionsBy, parsePositionLabel } from './parseInteractionsArray';
import { locale } from './locale';
import { __ } from '@oat-sa-private/ui-core';
import getInteractionUserName from './getInteractionUserName';

describe('test locale', () => {
    beforeEach(() => {
        __.setLocale = jest.fn();
        // next 2 lines just silence library warnings about unset loaders
        __.setDictionaryLoader(() => Promise.resolve({}));
        __.setP11nRulesLoader(() => Promise.resolve({}));
        locale.setApplicationLocale('en-US');
    });

    it('Sets application locale to valid language', async () => {
        locale.setApplicationLocale('ru-RU');
        expect(__.setLocale).toHaveBeenCalledWith('ru-RU');
    });

    it('gets application locale', () => {
        locale.setApplicationLocale('ru-RU');
        expect(locale.getApplicationLocale()).toBe('ru-RU');
    });

    it('sets document lang attribute', () => {
        document.documentElement.setAttribute = jest.fn();
        locale.setLangAttribute('ru-RU');
        expect(document.documentElement.setAttribute).toHaveBeenCalledWith('lang', 'ru-RU');
    });
});

describe('parses position label', () => {
    it('Correctly formats simple position', () => {
        const interaction = {
            userId: 0,
            position: {
                item: 1,
                total: 10
            },
            positionLabel: 'when no position object, positionLabel is used'
        };
        parsePositionLabel(interaction);
        expect(interaction.positionLabel).toBe('1/10');
    });
    it('Correctly formats position with part', () => {
        const interaction = {
            userId: 0,
            position: {
                part: 5,
                item: 1,
                total: 10
            },
            positionLabel: 'now this is not used'
        };
        parsePositionLabel(interaction);
        expect(interaction.positionLabel).toBe('part 5 - 1/10');
    });
    it('Correctly formats position with informational', () => {
        const interaction = {
            userId: 0,
            position: {
                informationalIndex: 7,
                item: 1,
                total: 10
            },
            positionLabel: 'now this is not used'
        };
        parsePositionLabel(interaction);
        expect(interaction.positionLabel).toBe('𝒊.7');
    });
    it('Correctly formats position with informational item and part', () => {
        const interaction = {
            userId: 0,
            position: {
                informationalIndex: 7,
                part: 5,
                item: 1,
                total: 10
            },
            positionLabel: 'now this is not used'
        };
        parsePositionLabel(interaction);
        expect(interaction.positionLabel).toBe('part 5 - 𝒊.7');
    });
});

describe('getInteractionUserName', () => {
    it('Correctly takes user.name when exists', () => {
        const user = { name: 'Adrian', id: 1234567890 };
        expect(getInteractionUserName(user)).toEqual('Adrian');
    });
    it('Correctly sets Anonymous label when name does not exists', () => {
        const user = { id: '1234567890' };
        expect(getInteractionUserName(user)).toEqual('Anonymous (567890)');
    });
});

describe('Sorts interactions', () => {
    let interactions = [];
    beforeEach(() => {
        interactions = [
            {
                deliveryExecution: {
                    startTs: '2021-03-12T10:27:14Z',
                    endTs: '2021-03-12T16:27:14Z'
                },
                positionLabel: 'Part #1 - i.3/7',
                progressPercentage: 54,
                user: {
                    name: 'BBB'
                }
            },
            {
                deliveryExecution: {
                    startTs: '2021-03-12T12:27:14Z',
                    endTs: '2021-03-12T14:27:14Z'
                },
                positionLabel: 'Part #1 - i.1/7',
                progressPercentage: 14,
                user: {
                    name: 'AAA'
                }
            }
        ];
    });

    it('sorts by user name', () => {
        // push new interaction to cover userNameA > userNameB
        interactions.push({
            deliveryExecution: {
                startTs: '2021-03-12T12:27:14Z',
                endTs: '2021-03-12T14:27:14Z'
            },
            positionLabel: 'Part #1 - i.1/7',
            progressPercentage: 24,
            user: {
                name: 'ZZZ'
            }
        });
        // default order
        expect(interactions[0].user.name).toBe('BBB');
        expect(interactions[1].user.name).toBe('AAA');
        expect(interactions[2].user.name).toBe('ZZZ');

        // sort by name
        sortInteractionsBy(interactions, 'user.name');

        // new order
        expect(interactions[0].user.name).toBe('AAA');
        expect(interactions[1].user.name).toBe('BBB');
        expect(interactions[2].user.name).toBe('ZZZ');
    });

    it('no sort if sorting by name with equal name', () => {
        // set same name on both interactions
        interactions.forEach(interaction => (interaction.user.name = 'default'));
        // default order (as name is the same, we identify each interaction by progressPercentage)
        expect(interactions[0].progressPercentage).toBe(54);
        expect(interactions[1].progressPercentage).toBe(14);

        // sort by name
        sortInteractionsBy(interactions, 'user.name');

        // new order
        expect(interactions[0].progressPercentage).toBe(54);
        expect(interactions[1].progressPercentage).toBe(14);
    });

    it('sorts by position label', () => {
        // default order
        expect(interactions[0].positionLabel).toBe('Part #1 - i.3/7');
        expect(interactions[1].positionLabel).toBe('Part #1 - i.1/7');

        // sort by positionLabel
        sortInteractionsBy(interactions, 'positionLabel');

        // new order
        expect(interactions[0].positionLabel).toBe('Part #1 - i.1/7');
        expect(interactions[1].positionLabel).toBe('Part #1 - i.3/7');
    });

    it('sorts by position label, undefined positionLabels go last', () => {
        // remove positionLabel from first interaction
        interactions[2] = interactions[0];
        delete interactions[0].positionLabel;
        // default order
        expect(interactions[0].positionLabel).toBeUndefined();
        expect(interactions[1].positionLabel).toBe('Part #1 - i.1/7');
        expect(interactions[2].positionLabel).toBeUndefined();

        // sort by positionLabel
        sortInteractionsBy(interactions, 'positionLabel');

        // new order
        expect(interactions[0].positionLabel).toBe('Part #1 - i.1/7');
        expect(interactions[1].positionLabel).toBeUndefined();
        expect(interactions[2].positionLabel).toBeUndefined();
    });

    it('sorts by progress percentage', () => {
        // default order
        expect(interactions[0].progressPercentage).toBe(54);
        expect(interactions[1].progressPercentage).toBe(14);

        // sort by progressPercentage
        sortInteractionsBy(interactions, 'progressPercentage');

        // new order
        expect(interactions[0].progressPercentage).toBe(14);
        expect(interactions[1].progressPercentage).toBe(54);
    });

    it('sorts by progress percentage, undefined progress percentage go last', () => {
        // remove progressPercentage from first interaction
        interactions[2] = interactions[0];
        delete interactions[0].progressPercentage;
        // default order
        expect(interactions[0].progressPercentage).toBeUndefined();
        expect(interactions[1].progressPercentage).toBe(14);
        expect(interactions[2].progressPercentage).toBeUndefined();

        // sort by progressPercentage
        sortInteractionsBy(interactions, 'progressPercentage');

        // new order
        expect(interactions[0].progressPercentage).toBe(14);
        expect(interactions[1].progressPercentage).toBeUndefined();
        expect(interactions[2].progressPercentage).toBeUndefined();
    });

    it('sorts by progress percentage and then by name', () => {
        // set same progress percentage on both interactions
        interactions.forEach(interaction => (interaction.progressPercentage = 10));

        // default order
        expect(interactions[0].user.name).toBe('BBB');
        expect(interactions[1].user.name).toBe('AAA');

        // sort by progressPercentage
        sortInteractionsBy(interactions, 'progressPercentage');

        // new order
        expect(interactions[0].user.name).toBe('AAA');
        expect(interactions[1].user.name).toBe('BBB');
    });

    it('sorts by endTs (time of submit, ealier is first)', () => {
        // default order
        expect(interactions[0].deliveryExecution.endTs).toBe('2021-03-12T16:27:14Z');
        expect(interactions[1].deliveryExecution.endTs).toBe('2021-03-12T14:27:14Z');

        // sort by endTs
        sortInteractionsBy(interactions, 'endTs');

        // new order
        expect(interactions[0].deliveryExecution.endTs).toBe('2021-03-12T14:27:14Z');
        expect(interactions[1].deliveryExecution.endTs).toBe('2021-03-12T16:27:14Z');
    });

    it('sorts by startTs (time spent, less is first)', () => {
        // default order
        expect(interactions[0].deliveryExecution.startTs).toBe('2021-03-12T10:27:14Z');
        expect(interactions[1].deliveryExecution.startTs).toBe('2021-03-12T12:27:14Z');

        // sort by startTs
        sortInteractionsBy(interactions, 'startTs');

        // new order
        expect(interactions[0].deliveryExecution.startTs).toBe('2021-03-12T12:27:14Z');
        expect(interactions[1].deliveryExecution.startTs).toBe('2021-03-12T10:27:14Z');
    });
});
