// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import uuid from 'uuid-random';
import JWT from "jsrsasign";

export function getJwt(contextId, targetLink, iss, privateKey, privateKeyID) {
    return JWT.jws.JWS.sign(
        'RS256',
        JSON.stringify({ typ: "JWT", alg: "RS256", kid: privateKeyID }),
        JSON.stringify(getJwtClaims(contextId, targetLink, iss)),
        privateKey
    );
}

function getJwtClaims(contextId, targetLink, iss) {
    const now = Date.now();

    let claims = {
        "https://purl.imsglobal.org/spec/lti/claim/resource_link": {
            "id": "94509931-8fbe-4595-a51a-210b3ea7fa96"
        },
        "https://purl.imsglobal.org/spec/lti/claim/version": "1.3.0",
        "https://purl.imsglobal.org/spec/lti/claim/message_type": "LtiResourceLinkRequest",
        "https://purl.imsglobal.org/spec/lti/claim/deployment_id": "1",
        "https://purl.imsglobal.org/spec/lti/claim/target_link_uri": targetLink,
        "https://purl.imsglobal.org/spec/lti/claim/roles": [],
        "https://purl.imsglobal.org/spec/lti/claim/custom": {
            "availableActions": [
                "flag"
            ]
        },

        "https://purl.imsglobal.org/spec/lti/claim/context": {
            id: contextId
        },
        "registration_id": "pgProctoringProctoringRegistration",
        "registrationId": "proctoringRegistration",
        "proctorSessionId": uuid(),
        "platformTenantId": "2",
        "aud": "proctoring_client_id",

        "iss": iss
    };

    return claims;
}