// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

require('jest-fetch-mock').enableMocks();

jest.mock('../locale.js', () => ({
    __esModule: true,
    setLocale: jest.fn().mockResolvedValue()
}));

import { app } from '../app.js';
import { setLocale } from '../locale.js';

describe('app', () => {
    const sampleFormHtml =
        '<form action="http://xx.yy" method="post"><input type="text" name="abc" value="ABC"><input type="submit"></form>';

    const windowEnv = window.env;
    const protoSubmit = HTMLFormElement.prototype.submit;
    const { location } = window;

    //or setTimeout(..,0), but if we use fake timers, setTimeout is not an option
    const untilNextStage = () =>
        Array.from('a'.repeat(3)).reduce(acc => acc.then(() => Promise.resolve()), Promise.resolve());

    beforeEach(() => {
        window.env = {};
        document.body.innerHTML = '<div id="page"></div>';
        HTMLFormElement.prototype.submit = jest.fn();
        fetch.mockResponse([sampleFormHtml, { status: 200 }]);
    });
    afterEach(() => {
        window.env = windowEnv;
        document.body.innerHTML = '';
        HTMLFormElement.prototype.submit = protoSubmit;
        window.location = location;
        setLocale.mockClear();
        fetch.resetMocks();
        jest.useRealTimers();
        jest.spyOn(console, 'error').mockClear();
    });

    describe('locale', () => {
        it('from url param', done => {
            delete window.location;
            window.location = {};
            Object.defineProperty(window.location, 'href', {
                get: jest.fn().mockReturnValue('http://ww.qq/?delivery=123&locale=ru-RU'),
                set: jest.fn()
            });
            app();
            untilNextStage().then(() => {
                expect(setLocale).toHaveBeenCalledWith('ru-RU');
                done();
            });
        });

        it('empty url param', done => {
            app();
            untilNextStage().then(() => {
                expect(setLocale).toHaveBeenCalledWith(null);
                done();
            });
        });
    });

    describe('polling', () => {
        it('polls until success then renders start button', done => {
            jest.useFakeTimers();
            fetch.mockResponses([null, { status: 404 }], [sampleFormHtml, { status: 200 }]);
            const expectedFetchArgs = [
                '/api/v1/assessments/start',
                expect.objectContaining({ method: 'POST', credentials: 'include' })
            ];

            const a = app();
            //empty
            expect(document.body).toMatchSnapshot();

            untilNextStage()
                .then(() => {
                    //wait screen
                    expect(document.body).toMatchSnapshot();

                    expect(fetch).toHaveBeenCalledTimes(1);
                    expect(fetch).toHaveBeenLastCalledWith(...expectedFetchArgs);
                })
                .then(untilNextStage)
                .then(() => {
                    jest.advanceTimersByTime(1200);
                    expect(fetch).toHaveBeenCalledTimes(1); //period didn't pass yet
                })
                .then(() => {
                    jest.advanceTimersByTime(1000);
                    expect(fetch).toHaveBeenCalledTimes(2);
                    expect(fetch).toHaveBeenLastCalledWith(...expectedFetchArgs);
                })
                .then(untilNextStage)
                .then(() => {
                    //start screen
                    expect(document.body).toMatchSnapshot();
                    const startBtn = document.body.querySelector('button[ name="start-test"]');
                    expect(startBtn).toBeTruthy();

                    expect(HTMLFormElement.prototype.submit).not.toHaveBeenCalledWith();
                    startBtn.click();

                    a.then(() => {
                        const form = document.body.querySelector('form');
                        expect(form).toBeTruthy();
                        expect(form.outerHTML).toBe(sampleFormHtml);
                        expect(HTMLFormElement.prototype.submit).toHaveBeenCalled();
                        expect(form.submit).toHaveBeenCalled();
                        done();
                    });
                });
        });

        it('polls considering env options', done => {
            jest.useFakeTimers();
            fetch.mockResponses(
                [null, { status: 204 }],
                [null, { status: 204 }],
                [null, { status: 204 }],
                [sampleFormHtml, { status: 200 }]
            );
            const expectedFetchArgs = [
                'http://poll-url:1234',
                expect.objectContaining({ method: 'GET', credentials: 'include' })
            ];

            window.env = {
                POLL_STARTTEST_URL: 'http://poll-url:1234',
                POLL_STARTTEST_METHOD: 'GET',
                POLL_STARTTEST_PERIOD: '8000',
                POLL_STARTTEST_TIMEOUT: '2000',
                POLL_STARTTEST_RETRIES_ON_ERROR: '0'
            };

            const a = app();
            //empty
            expect(document.body).toMatchSnapshot();

            untilNextStage()
                .then(() => {
                    //wait screen
                    expect(document.body.textContent.includes('wait')).toBeTruthy();
                    expect(document.body).toMatchSnapshot();

                    expect(fetch).toHaveBeenCalledTimes(1);
                    expect(fetch).toHaveBeenLastCalledWith(...expectedFetchArgs);
                })
                .then(untilNextStage)
                .then(() => {
                    jest.advanceTimersByTime(7200);
                    expect(fetch).toHaveBeenCalledTimes(1); //period didn't pass yet
                })
                .then(() => {
                    jest.advanceTimersByTime(1000);
                    expect(fetch).toHaveBeenCalledTimes(2);
                    expect(fetch).toHaveBeenLastCalledWith(...expectedFetchArgs);
                })
                .then(untilNextStage)
                .then(() => {
                    jest.advanceTimersByTime(7200);
                    expect(fetch).toHaveBeenCalledTimes(2); //period didn't pass yet
                })
                .then(() => {
                    jest.advanceTimersByTime(1000);
                    expect(fetch).toHaveBeenCalledTimes(3);
                    expect(fetch).toHaveBeenLastCalledWith(...expectedFetchArgs);
                })
                .then(untilNextStage)
                .then(() => {
                    jest.advanceTimersByTime(7200);
                    expect(fetch).toHaveBeenCalledTimes(3); //period didn't pass yet
                })
                .then(() => {
                    jest.advanceTimersByTime(1000);
                    expect(fetch).toHaveBeenCalledTimes(4);
                    expect(fetch).toHaveBeenLastCalledWith(...expectedFetchArgs);
                })
                .then(untilNextStage)
                .then(() => {
                    //start button screen
                    const startBtn = document.body.querySelector('button[ name="start-test"]');
                    expect(startBtn).toBeTruthy();
                    expect(document.body).toMatchSnapshot();

                    expect(HTMLFormElement.prototype.submit).not.toHaveBeenCalledWith();
                    startBtn.click();

                    a.then(() => {
                        const form = document.body.querySelector('form');
                        expect(form).toBeTruthy();
                        expect(form.outerHTML).toBe(sampleFormHtml);
                        expect(HTMLFormElement.prototype.submit).toHaveBeenCalled();
                        expect(form.submit).toHaveBeenCalled();
                        done();
                    });
                });
        });

        it('if first request already succeeds', done => {
            jest.useFakeTimers();
            fetch.mockResponse([sampleFormHtml, { status: 200 }]);

            const a = app();
            untilNextStage()
                .then(untilNextStage)
                .then(() => {
                    //start button screen
                    const startBtn = document.body.querySelector('button[ name="start-test"]');
                    expect(startBtn).toBeTruthy();
                    startBtn.click();
                    a.then(() => {
                        done();
                    });
                });
        });

        it('error component on error: 500 response', done => {
            jest.spyOn(console, 'error').mockImplementationOnce(() => {});
            window.env = {
                POLL_STARTTEST_PERIOD: '1000',
                POLL_STARTTEST_RETRIES_ON_ERROR: '0'
            };
            fetch.mockResponse(null, { status: 500 });

            const a = app();

            untilNextStage()
                .then(untilNextStage)
                .then(() => {
                    a.then(() => {
                        //error screen
                        expect(document.body.textContent.includes('error')).toBeTruthy();
                        expect(document.body).toMatchSnapshot();
                        done();
                    });
                });
        });

        it('error component on error: retires', done => {
            jest.spyOn(console, 'error').mockImplementationOnce(() => {});
            jest.useFakeTimers();
            window.env = {
                POLL_STARTTEST_PERIOD: '1000',
                POLL_STARTTEST_RETRIES_ON_ERROR: '3'
            };

            fetch.mockResponse(null, { status: 500 });

            const a = app();

            untilNextStage()
                .then(() => {
                    expect(fetch).toHaveBeenCalledTimes(1);
                    jest.advanceTimersByTime(1100);
                })
                .then(untilNextStage)
                .then(() => {
                    expect(fetch).toHaveBeenCalledTimes(2);
                    jest.advanceTimersByTime(1100); //not yet, waits 2*1000 for the second time
                })
                .then(untilNextStage)
                .then(() => {
                    expect(fetch).toHaveBeenCalledTimes(2);
                    jest.advanceTimersByTime(1100);
                })
                .then(untilNextStage)
                .then(() => {
                    expect(fetch).toHaveBeenCalledTimes(3);
                    jest.advanceTimersByTime(3100);
                })
                .then(() => {
                    expect(fetch).toHaveBeenCalledTimes(4);
                })
                .then(untilNextStage)
                .then(() => {
                    a.then(() => {
                        //error screen
                        expect(document.body.textContent.includes('error')).toBeTruthy();
                        expect(document.body).toMatchSnapshot();
                        done();
                    });
                });
        });

        it('error component on error: timeout', done => {
            jest.spyOn(console, 'error').mockImplementationOnce(() => {});
            jest.useFakeTimers();
            window.env = {
                POLL_STARTTEST_RETRIES_ON_ERROR: '0',
                POLL_STARTTEST_PERIOD: '3000',
                POLL_STARTTEST_TIMEOUT: '8000'
            };
            fetch.mockResponses(
                () =>
                    new Promise(r =>
                        setTimeout(() => {
                            r({});
                        }, 10000)
                    )
            );

            app();

            let signal;
            untilNextStage()
                .then(() => {
                    expect(fetch).toHaveBeenCalledTimes(1); //but not resolve yet
                    expect(typeof (fetch.mock.calls[0][1] && fetch.mock.calls[0][1].signal)).toBe('object');
                    signal = fetch.mock.calls[0][1].signal;
                    expect(signal.aborted).toBeFalsy();

                    expect(document.body.innerHTML.includes('wait')).toBeTruthy();
                    expect(document.body).toMatchSnapshot(); //wait screen should be shown if first fetch didn't resolve yet

                    jest.advanceTimersByTime(7000);
                })
                .then(untilNextStage)
                .then(() => {
                    expect(fetch).toHaveBeenCalledTimes(1); //still not resolve yet
                    jest.advanceTimersByTime(2000);

                    expect(signal.aborted).toBeTruthy();
                    done();
                });
        });
    });
});
