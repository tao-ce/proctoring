// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License
import { accessToken as accessTokenStore } from '@/store/accessToken';
import getAvailableActions, { getIsResumeEnabled, isResetExtraTimeAvailable } from './getAvailableActions.js';
import { getJwtWithActions } from './jwt.js';

const tokenWithoutActions = getJwtWithActions();
const tokenWithActionReopen = getJwtWithActions(['reopen']);
const tokenWithActionReport = getJwtWithActions(['report']);
const tokenWithActionTerminate = getJwtWithActions(['terminate']);
const tokenWithActionPause = getJwtWithActions(['pause']);
const tokenWithActionResume = getJwtWithActions(['resume']);
const tokenWithActionExtendTime = getJwtWithActions(['extend_time']);
const tokenWithAllActions = getJwtWithActions(['reopen', 'report', 'terminate', 'pause', 'resume', 'extend_time']);

describe('getAvailableActions', () => {
    describe('status: awaitingAuthorization', () => {
        const status = 'awaitingAuthorization';

        test.each([
            ['none', tokenWithoutActions, ['authorize']],
            ['"reopen"', tokenWithActionReopen, ['authorize']],
            ['"pause"', tokenWithActionPause, ['authorize']],
            ['"resume"', tokenWithActionResume, ['authorize']],
            ['"report"', tokenWithActionReport, ['authorize']],
            ['"terminate"', tokenWithActionTerminate, ['authorize']],
            ['"extend_time"', tokenWithActionExtendTime, ['authorize']],
            ['all', tokenWithAllActions, ['authorize']]
        ])('gets expected actions when %s defined as available', (description, token, expected) => {
            accessTokenStore.set(token);
            const result = getAvailableActions(status);
            expect(result).toEqual(expected);
        });
    });

    describe('status: inProgress', () => {
        const status = 'inProgress';

        test.each([
            ['none', tokenWithoutActions, []],
            ['"reopen"', tokenWithActionReopen, []],
            ['"pause"', tokenWithActionPause, ['pause']],
            ['"resume"', tokenWithActionResume, []],
            ['"report"', tokenWithActionReport, ['report']],
            ['"terminate"', tokenWithActionTerminate, ['terminate']],
            ['"extend_time"', tokenWithActionExtendTime, ['extend_time', 'reset_extra_time']],
            ['all', tokenWithAllActions, ['terminate', 'extend_time', 'reset_extra_time', 'pause', 'report']]
        ])('gets expected actions when %s defined as available', (description, token, expected) => {
            accessTokenStore.set(token);
            const result = getAvailableActions(status);
            expect(result).toEqual(expected);
        });

        it('extend_time availablility depends on interactions', () => {
            accessTokenStore.set(tokenWithActionExtendTime);
            expect(getAvailableActions(status, [{ isTimerExists: true }])).toEqual(['extend_time']);

            accessTokenStore.set(tokenWithActionExtendTime);
            expect(getAvailableActions(status, [{}])).toEqual([]);

            accessTokenStore.set(tokenWithActionExtendTime);
            expect(getAvailableActions(status, [{ isTimerExists: true }, {}])).toEqual(['extend_time']);

            accessTokenStore.set(tokenWithActionExtendTime);
            expect(getAvailableActions(status, [])).toEqual([]);

            accessTokenStore.set(tokenWithAllActions);
            expect(getAvailableActions(status, [{}, {}])).toEqual(['terminate', 'pause', 'report']);
        });
    });

    describe('status: paused', () => {
        const status = 'paused';

        test.each([
            ['none', tokenWithoutActions, []],
            ['"reopen"', tokenWithActionReopen, []],
            ['"pause"', tokenWithActionPause, []],
            ['"resume"', tokenWithActionResume, ['resume']],
            ['"report"', tokenWithActionReport, ['report']],
            ['"terminate"', tokenWithActionTerminate, ['terminate']],
            ['"extend_time"', tokenWithActionExtendTime, ['extend_time', 'reset_extra_time']],
            ['all', tokenWithAllActions, ['terminate', 'extend_time', 'reset_extra_time', 'resume', 'report']]
        ])('gets expected actions when %s defined as available', (description, token, expected) => {
            accessTokenStore.set(token);
            const result = getAvailableActions(status);
            expect(result).toEqual(expected);
        });

        it('extend_time availablility depends on interactions', () => {
            accessTokenStore.set(tokenWithActionExtendTime);
            expect(getAvailableActions(status, [{ isTimerExists: true }])).toEqual(['extend_time']);

            accessTokenStore.set(tokenWithActionExtendTime);
            expect(getAvailableActions(status, [{}])).toEqual([]);

            accessTokenStore.set(tokenWithActionExtendTime);
            expect(getAvailableActions(status, [{ isTimerExists: true }, {}])).toEqual(['extend_time']);

            accessTokenStore.set(tokenWithActionExtendTime);
            expect(getAvailableActions(status, [])).toEqual([]);

            accessTokenStore.set(tokenWithAllActions);
            expect(getAvailableActions(status, [{}, {}])).toEqual(['terminate', 'resume', 'report']);
        });
    });

    describe('status: finished', () => {
        const status = 'finished';

        test.each([
            ['none', tokenWithoutActions, []],
            ['"reopen"', tokenWithActionReopen, ['reopen']],
            ['"pause"', tokenWithActionPause, []],
            ['"resume"', tokenWithActionResume, []],
            ['"report"', tokenWithActionReport, ['report']],
            ['"terminate"', tokenWithActionTerminate, []],
            ['"extend_time"', tokenWithActionExtendTime, []],
            ['all', tokenWithAllActions, ['reopen', 'report']]
        ])('gets expected actions when %s defined as available', (description, token, expected) => {
            accessTokenStore.set(token);
            const result = getAvailableActions(status);
            expect(result).toEqual(expected);
        });
    });
});

describe('getIsResumeEnabled', () => {
    test.each([
        ['none', tokenWithoutActions, false],
        ['"resume"', tokenWithActionResume, true],
        ['all', tokenWithAllActions, true]
    ])('returns correct value for claim with %s', (description, token, expected) => {
        accessTokenStore.set(token);
        const result = getIsResumeEnabled();
        expect(result).toBe(expected);
    });
});

describe('isResetExtraTimeAvailable', () => {
    it('returns false if extraTimer is not present', () => {
        const interaction = {};
        const result = isResetExtraTimeAvailable(interaction);
        expect(result).toBe(false);
    });

    it('returns false if maxTime is not present', () => {
        const interaction = { timers: { extra: { initialValue: 10, maxTimeRemaining: 20 } } };
        const result = isResetExtraTimeAvailable(interaction);
        expect(result).toBe(false);
    });

    it('returns false if initialValue equals maxTime', () => {
        const interaction = { timers: { extra: { maxTime: 30, initialValue: 30, maxTimeRemaining: 40 } } };
        const result = isResetExtraTimeAvailable(interaction);
        expect(result).toBe(false);
    });

    it('returns false if maxTimeRemaining is less than or equal to initialValue', () => {
        const interaction = { timers: { extra: { maxTime: 30, initialValue: 10, maxTimeRemaining: 10 } } };
        const result = isResetExtraTimeAvailable(interaction);
        expect(result).toBe(false);
    });

    it('returns true if maxTime is present, initialValue is not equal to maxTime, and maxTimeRemaining is greater than initialValue', () => {
        const interaction = { timers: { extra: { maxTime: 30, initialValue: 10, maxTimeRemaining: 20 } } };
        const result = isResetExtraTimeAvailable(interaction);
        expect(result).toBe(true);
    });
});
