// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { TimerRuntimeDetail } from './definition-detail';

export interface RealTimeTimer {
    test?: TimerRuntimeDetail;
    extra?: TimerRuntimeDetail;
    part?: TimerRuntimeDetail;
    section?: TimerRuntimeDetail;
    item?: TimerRuntimeDetail;
}
