// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

/**
 * This middleware is only use on json-server and for development purposes.
 * json-server overrides data to be return on POST requests with the body
 * of the POST request itself. To avoid it, we overide its method to GET
 * @param {object} req - http request to intercept
 * @param {object} res - response to http request
 * @param {function} next - @next callback
 */
module.exports = (req, res, next) => {
    if (req.method === 'POST') {
        req.method = 'GET';
    }
    next();
};
