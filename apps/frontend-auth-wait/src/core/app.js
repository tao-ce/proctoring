// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import Wait from '../component/Wait.svelte';
import ErrorPage from '../component/ErrorPage.svelte';
import { getErrorMessage } from './errorMessage.js';
import { setLocale } from './locale.js';

let container;
let config;
let waitComponent;

export const app = () =>
    Promise.resolve()
        .then(() => {
            //config
            const envRetries = parseInt(window.env.POLL_STARTTEST_RETRIES_ON_ERROR);
            config = {
                startTest: {
                    url: window.env.POLL_STARTTEST_URL || `/api/v1/assessments/start`,
                    method: window.env.POLL_STARTTEST_METHOD || 'POST',
                    pollingPeriodMs: parseInt(window.env.POLL_STARTTEST_PERIOD) || 2000,
                    timeoutMs: parseInt(window.env.POLL_STARTTEST_TIMEOUT) || 30000,
                    retriesOnError: envRetries >= 0 ? envRetries : 2
                }
            };
            container = document.querySelector('#page');
        })
        .then(() => {
            //locale
            const requestedLocale = new URL(window.location.href).searchParams.get('locale');
            return setLocale(requestedLocale);
        })
        .then(() => {
            //polling
            waitComponent = new Wait({
                target: container
            });

            return new Promise((resolve, reject) => {
                let retries = 0;
                let abortTimeoutId;
                const abortController = new AbortController();

                function doPoll() {
                    abortTimeoutId = setTimeout(() => {
                        abortController.abort();
                    }, config.startTest.timeoutMs);
                    const headers = {
                        'Content-Type': 'text/html; charset=utf-8'
                    };
                    const urlParams = new URLSearchParams(window.location.search);
                    if (urlParams.get('assessment-id')) {
                        headers['Assessment-Id'] = sessionStorage.getItem(urlParams.get('assessment-id'));
                    }
                    fetch(config.startTest.url, {
                        method: config.startTest.method,
                        credentials: 'include',
                        headers,
                        signal: abortController.signal
                    })
                        .then(response => {
                            if (response.status === 200) {
                                retries = 0;
                                response.text().then(text => {
                                    resolve(text);
                                });
                            } else if (response.status === 204) {
                                retries = 0;
                                setTimeout(() => {
                                    doPoll();
                                }, config.startTest.pollingPeriodMs);
                            } else {
                                const error = new Error(`starttest poll request error, status ${response.status}`);
                                error.fetchStatus = response.status;
                                throw error;
                            }
                        })
                        .catch(error => {
                            if (config.startTest.retriesOnError > 0 && retries < config.startTest.retriesOnError) {
                                retries++;
                                setTimeout(() => {
                                    doPoll();
                                }, config.startTest.pollingPeriodMs * retries);
                            } else {
                                if (navigator.onLine === false) {
                                    error.fetchStatus = 0;
                                } else if (abortController.signal.aborted) {
                                    error.fetchStatus = 408;
                                }
                                reject(error);
                            }
                        })
                        .finally(() => {
                            if (abortTimeoutId) {
                                clearTimeout(abortTimeoutId);
                            }
                        });
                }

                doPoll();
            });
        })
        .then(startFormHtml => {
            //ready to redirect
            waitComponent.$set({ isReady: true });

            return new Promise((resolve, reject) => {
                waitComponent.$on('start-test', () => {
                    const formContainer = document.createElement('div');
                    formContainer.style.display = 'none';
                    formContainer.innerHTML = startFormHtml;
                    container.appendChild(formContainer);

                    const startForm = formContainer.querySelector('form');
                    if (startForm) {
                        startForm.submit();
                        resolve();
                    } else {
                        reject(new Error('starttest poll response does not contain form element'));
                    }
                });
            });
        })
        .catch(error => {
            // eslint-disable-next-line no-console
            console.error(error);

            if (container) {
                if (waitComponent) {
                    waitComponent.$destroy();
                }
                const errorDisplay = getErrorMessage(error);
                new ErrorPage({
                    target: container,
                    props: {
                        retry: true,
                        title: errorDisplay.title,
                        cause: errorDisplay.cause,
                        remediation: errorDisplay.remediation
                    }
                });
            }
        });
