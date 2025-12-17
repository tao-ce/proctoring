// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2025 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import router from './router.js';

const prepareMock = jest.fn();
const startMock = jest.fn();
const destroyMock = jest.fn();
const cleanMock = jest.fn();
const mountMock = jest.fn();
const destroyAdditionalComponentsMock = jest.fn();
const routingTable = () =>
    Promise.resolve({
        default: () => ({
            prepare: prepareMock,
            start: startMock,
            destroy: destroyMock,
            clean: cleanMock,
            mount: mountMock,
            destroyAdditionalComponents: destroyAdditionalComponentsMock
        })
    });

beforeEach(() => {
    jest.restoreAllMocks();
});
describe('Router initialization', () => {
    /* eslint-disable arrow-body-style */
    it('Initializes default controller', () => {
        return router.start(routingTable).then(() => {
            expect(prepareMock).toHaveBeenCalled();
            expect(startMock).toHaveBeenCalled();
        });
    });

    it('Sets popstate event handler to dispatch new url', () => {
        jest.spyOn(router, 'dispatchURL').mockImplementation(() => {
            return Promise.resolve();
        });
        return router.start(routingTable).then(() => {
            // called once to dispatch initial route
            expect(router.dispatchURL).toHaveBeenCalledTimes(1);
            window.dispatchEvent(new Event('popstate'));
            // called second time due to popstate event
            expect(router.dispatchURL).toHaveBeenCalledTimes(2);
        });
    });

    it('Turns off routing system', () => {
        jest.spyOn(router, 'dispatchURL').mockImplementation(() => {
            return Promise.resolve();
        });
        return router.start(routingTable).then(() => {
            // called once to dispatch initial route
            expect(router.dispatchURL).toHaveBeenCalledTimes(1);
            window.dispatchEvent(new Event('popstate'));
            // called second time due to popstate event
            expect(router.dispatchURL).toHaveBeenCalledTimes(2);
            // Prevent router to listen popstate events
            router.stop();
            window.dispatchEvent(new Event('popstate'));
            // a new popstate event does not dispatches a new url
            expect(router.dispatchURL).toHaveBeenCalledTimes(2);
        });
    });
});

describe('Router methods', () => {
    it('Redirects to a new route', () => {
        window.history.pushState = jest.fn();
        return router.start(routingTable).then(() => {
            return router.redirect('/foo').then(() => {
                // calls to previous route controller cleanup methods
                expect(destroyMock).toHaveBeenCalled();
                expect(cleanMock).toHaveBeenCalled();
                // pushes new history entry
                expect(window.history.pushState.mock.calls[0][2]).toBe('http://localhost/foo');
            });
        });
    });

    it('Requests replacement of a history entry', () => {
        window.history.replaceState = jest.fn();
        jest.spyOn(router, 'dispatchURL').mockImplementation(() => {});
        router.replace('/foo');
        expect(window.history.replaceState.mock.calls[0][2]).toBe('http://localhost/foo');
    });
});

describe('Error handling', () => {
    it('DispatchURL captures exception and throws typeError', () => {
        router.routingTable = null;
        expect(() => {
            router.dispatchURL('foo');
        }).toThrow(TypeError);
    });

    it('Logs error on exception on controller.start', () => {
        /* eslint-disable no-console */
        console.error = jest.fn();
        const errorToThrow = new Error('some error on controller initialization');
        return router
            .startController({
                prepare: prepareMock,
                mount: mountMock,
                start: () => {
                    throw errorToThrow;
                }
            })
            .then(() => {
                expect(console.error).toHaveBeenCalledWith(errorToThrow);
            });
    });
});
