// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { TimerRuntimeDetail } from './definition-detail';

export interface TimerApiResponse {
    extra?: TimerRuntimeDetail;
    items: TimerRuntimeDetail[];
    sections: TimerRuntimeDetail[];
    test?: TimerRuntimeDetail;
    testParts: TimerRuntimeDetail[];
}
