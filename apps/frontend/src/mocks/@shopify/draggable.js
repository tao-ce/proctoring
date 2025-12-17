// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

/**
 * These mocks allow rollup to fully exclude @shopify/draggable
 * from the bundle without runtime errors.
 */
export const Draggable = {
    Sensors: {
        TouchSensor: {}
    }
};
