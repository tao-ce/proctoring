// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { Jwt as JwtCore } from 'jsonwebtoken';

export interface Jwt extends JwtCore {
    tenant_id?: string;
    payload: {
        tenant_id: string;
    };
}
