// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { User } from './user';
import { DeliveryExecution } from './delivery-execution';
import { Position } from './position';
import { RealTimeTimer } from '../timer';
import { PositionDetails } from './position-details';

export interface Data {
    answered: number;
    deliveryExecution: DeliveryExecution;
    flagged: number;
    ipAddress: string;
    position: Position;
    positionDetails: PositionDetails;
    progressPercentage: number;
    questions: number;
    questionsViewed: number;
    tenantId: string;
    timers: RealTimeTimer;
    title: string;
    total: number;
    user: User;
    viewed: number;
    locale: string | null;
}
