// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2022 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import NotificationManager from './NotificationManager.svelte';
import {
    showNotification,
    clearNotifications
} from '@oat-sa-private/ui-components';
import { render } from '@testing-library/svelte';
import { tick } from 'svelte';

describe('NotificationManager', () => {
    beforeEach(() => {
        clearNotifications();
    });

    it('Notifications are removed on close event', () => {
        showNotification({
            message: 'notification 0'
        });
        const { container } = render(NotificationManager);
        let notificationElements = container.querySelectorAll('.notification-wrapper');
        expect(notificationElements).toHaveLength(1);
        notificationElements[0].querySelector('.notification-close button').click();
        return tick().then(() => {
            notificationElements = container.querySelectorAll('.notification-wrapper');
            expect(notificationElements).toHaveLength(0);
        });
    });

    it('Close callback is called if present on notification data', () => {
        const closeCallback = jest.fn();
        showNotification({
            message: 'notification 0',
            data: { closeCallback }
        });
        const { container } = render(NotificationManager);
        let notificationElements = container.querySelectorAll('.notification-wrapper');
        expect(notificationElements).toHaveLength(1);
        notificationElements[0].querySelector('.notification-close button').click();
        return tick().then(() => {
            expect(closeCallback).toHaveBeenCalled();
        });
    });
});
