// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { Socket } from 'socket.io';

export interface ProctoringSocket extends Socket {
    contextId: string;
    interval: ReturnType<typeof setInterval>;
    handshake: any;
}
