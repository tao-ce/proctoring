// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023-2026 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

/**
 * These mocks allow rollup to fully exclude @shopify/draggable
 * from the bundle without runtime errors.
 */
// eslint-disable-next-line es/no-classes
class TouchSensorMock {}

export const Draggable = {
    Sensors: {
        TouchSensor: TouchSensorMock
    },
    Plugins: {}
};

export default Draggable;
