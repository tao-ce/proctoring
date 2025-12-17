// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License
import {parseJwtPayload} from '@/core/accessToken/accessToken';

/**
 * Returns authorized user
 * @returns {Promise<User|null>}
 */
export const getUser = () => {
    const jwtToken = parseJwtPayload(sessionStorage.getItem('accessToken'));
    const { hierarchy, tenant_id, email } = jwtToken;
    let { roles } = jwtToken;
    let ltiRoles = jwtToken["https://purl.imsglobal.org/spec/lti/claim/roles"];
    ltiRoles = ltiRoles.map(role => role.split('#').pop());
    roles = (roles || []).concat(ltiRoles);
    return {
        userId: jwtToken.ltiClaims.sub,
        name: jwtToken.name,
        roles: roles,
        email: email,
        tenantId: tenant_id,
        hierarchy
    };
};