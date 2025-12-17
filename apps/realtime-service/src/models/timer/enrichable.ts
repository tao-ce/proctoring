// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { RealTimeTimer } from './definition';
import { TimerPosition } from './timer-position';

export interface TimerEnrichable {
    deliveryExecutionId: string;

    data: {
        timers?: RealTimeTimer | null;
        isTimerExists?: boolean;
        positionDetails: TimerPosition;
    };
}
