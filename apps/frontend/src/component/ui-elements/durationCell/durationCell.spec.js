// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { render } from '@testing-library/svelte';
import DurationCell from './DurationCell.svelte';

jest.mock('moment', () => {
    const moment = jest.requireActual('moment');

    return { default: moment, __esModule: true };
});

describe('DurationCell', () => {
    let dateNow;
    beforeAll(() => {
        dateNow = Date.now;
        Date.now = jest.fn(() => new Date('2023-01-02T11:00:00'));
    });

    afterAll(() => {
        Date.now = dateNow;
    });

    it('renders duration from string', () => {
        const { container } = render(DurationCell, {
            props: {
                data: {
                    startTs: '2023-01-01T11:00:00',
                    endTs: '2023-01-01T15:00:00'
                }
            }
        });
        expect(container).toMatchSnapshot();
    });

    it('renders duration from milliseconds', () => {
        const { container } = render(DurationCell, {
            props: {
                data: {
                    startTs: 0,
                    endTs: 26 * 60000
                }
            }
        });
        expect(container).toMatchSnapshot();
    });

    it('renders empty value', () => {
        const { container } = render(DurationCell, {
            props: {
                data: {}
            }
        });
        expect(container).toMatchSnapshot();
    });

    it('renders duration till current timestamp', () => {
        const { container } = render(DurationCell, {
            props: {
                data: {
                    startTs: '2023-01-01T11:00:00'
                }
            }
        });
        expect(container).toMatchSnapshot();
    });

    it('renders with timer level', () => {
        const { container } = render(DurationCell, {
            props: {
                data: {
                    startTs: 4 * 60000,
                    endTs: 26 * 60000,
                    timerLevel: 'section',
                    extra: null
                }
            }
        });
        expect(container).toMatchSnapshot();
    });

    it('renders with inline timer level', () => {
        const { container } = render(DurationCell, {
            props: {
                data: {
                    startTs: 0,
                    endTs: 0,
                    timerLevel: 'test',
                    extra: null
                }
            }
        });
        expect(container).toMatchSnapshot();
    });

    it('renders with extra', () => {
        const { container } = render(DurationCell, {
            props: {
                data: {
                    startTs: 0,
                    endTs: 0,
                    timerLevel: 'test',
                    extra: 45000
                }
            }
        });
        expect(container).toMatchSnapshot();
    });

    it('renders with extra 0', () => {
        const { container } = render(DurationCell, {
            props: {
                data: {
                    startTs: 4 * 60000,
                    endTs: 26 * 60000,
                    timerLevel: 'section',
                    extra: 0
                }
            }
        });
        expect(container).toMatchSnapshot();
    });
});
