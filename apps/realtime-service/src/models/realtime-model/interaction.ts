// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { Data } from './data';
import { TimerEnrichable } from '../timer/enrichable';

export interface Interaction extends TimerEnrichable {
    data: Data;
    contextId: string;
    tenantId: string;
    userId: string;
    deliveryExecutionId: string;
}
