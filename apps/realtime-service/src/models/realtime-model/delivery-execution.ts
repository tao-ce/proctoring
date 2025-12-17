// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { Delivery } from './delivery';

export interface DeliveryExecution {
    id: string;
    delivery: Delivery;
    startTs: string;
    status: string;
    endTs: string;
}
