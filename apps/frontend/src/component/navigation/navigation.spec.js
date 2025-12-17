// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import Navigation from './Navigation.svelte';
import { render, fireEvent } from '@testing-library/svelte';
import router from '@/core/router/router';
import { routes, tabKeys } from '@/core/utils/consts';
import { selectedInteractions as selectedInteractionsStore } from '@/store/interactions';
import { activeTab, resetActiveTab } from '@/store/navigation';

const interaction = {
    user: {
        name: 'Zelda'
    },
    deliveryExecution: {
        startTs: '2020-11-26T10:10:17',
        id: 'inProgress-id'
    },
    positionLabel: 'Part 2',
    progressPercentage: 99
};

beforeAll(() => {
    // set selected interaction as is used on navigation component to build some labels
    selectedInteractionsStore.set([interaction]);
    resetActiveTab();
});

describe('Navigation rendering', () => {
    test.each([
        ['monitoring/details', [routes.home, routes.details]],
        ['monitoring/details/report', [routes.home, routes.details, routes.report]],
        ['monitoring/details/reopen', [routes.home, routes.details, routes.reopen]],
        ['monitoring/details/pause', [routes.home, routes.details, routes.pause]],
        ['monitoring/details/terminate', [routes.home, routes.details, routes.terminate]],
        ['monitoring/details/retryAuthorize', [routes.home, routes.details, routes.retryAuthorize]],
        ['monitoring/details/extendTime', [routes.home, routes.details, routes.pause, routes.extendTime]],
        ['monitoring/details/retryReport', [routes.home, routes.details, routes.retryReport]],
        ['monitoring/details/retryReopen', [routes.home, routes.details, routes.retryReopen]],
        ['monitoring/details/retryPause', [routes.home, routes.details, routes.retryPause]],
        ['monitoring/details/retryResume', [routes.home, routes.details, routes.retryResume]],
        ['monitoring/details/retryTerminate', [routes.home, routes.details, routes.retryTerminate]],
        ['monitoring/details/retryExtendTime', [routes.home, routes.details, routes.retryExtendTime]]
    ])('Renders correct breadcrumb for %s', (description, breadcrumbs) => {
        const { container } = render(Navigation, {
            breadcrumbs
        });
        expect(container.querySelectorAll('ul.breadcrumb:not(.resize-helper) li')).toHaveLength(breadcrumbs.length);
        expect(container).toMatchSnapshot();
    });

    it('Correctly sets breadcrumbs label and href', () => {
        render(Navigation, {
            breadcrumbs: [routes.home, routes.details, routes.report]
        });
        // check bc labels
        const breadcrumbLabels = document.querySelectorAll('ul.breadcrumb:not(.resize-helper) li span.content');
        expect(breadcrumbLabels).toHaveLength(3);
        expect(breadcrumbLabels[0]).toHaveTextContent('Monitoring - in progress');
        expect(breadcrumbLabels[1]).toHaveTextContent('Test taker: Zelda');
        expect(breadcrumbLabels[2]).toHaveTextContent('Report');

        // check bc hrefs
        const breadCrumbLinks = document.querySelectorAll('ul.breadcrumb:not(.resize-helper) a');
        expect(breadCrumbLinks).toHaveLength(2);
        expect(breadCrumbLinks[0]).toHaveAttribute('href', routes.home);
        expect(breadCrumbLinks[1]).toHaveAttribute('href', routes.details);
    });

    it('Go back icon redirects to the previous position', async () => {
        router.redirect = jest.fn();

        render(Navigation, {
            breadcrumbs: [routes.home, routes.details, routes.report]
        });
        const returnButton = document.querySelector('button[title="Return"]');
        // click on return button and check redirectgion to details
        await fireEvent.click(returnButton);
        expect(router.redirect).toHaveBeenCalledWith(routes.details);
    });

    it('breadcrumb redirections redirects to expected href', async () => {
        router.redirect = jest.fn();

        render(Navigation, {
            breadcrumbs: [routes.home, routes.details, routes.report]
        });
        const breadCrumbLinks = document.querySelectorAll('ul.breadcrumb:not(.resize-helper) a');
        expect(breadCrumbLinks[1]).toHaveAttribute('href', routes.details);
        // click on return button and check redirectgion to details
        await fireEvent.click(breadCrumbLinks[1]);
        expect(router.redirect).toHaveBeenCalledWith(routes.details);
    });

    it('sets correct label if current tab is "finished"', () => {
        activeTab.set(tabKeys.finished);
        render(Navigation, {
            breadcrumbs: [routes.home, routes.details, routes.report]
        });
        const breadcrumbLabels = document.querySelectorAll('ul.breadcrumb:not(.resize-helper) li span.content');
        expect(breadcrumbLabels[0]).toHaveTextContent('Monitoring - finished');
    });
});
