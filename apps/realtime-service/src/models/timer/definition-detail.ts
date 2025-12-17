// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { Identifiable } from './identifiable';

export interface TimerRuntimeDetail extends Identifiable {
    started: boolean;
    maxTime: number;
    maxTimeRemaining: number;
    initialValue: number | undefined | null;
}
