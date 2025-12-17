// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License
const handler = require('serve-handler');
const http = require('http');

const app = http.createServer((request, response) => {
    // console.log(request.method, request.url);

    //cors
    response.setHeader('Access-Control-Allow-Origin', request.headers.origin || '*');
    response.setHeader('Access-Control-Allow-Headers', 'Origin, X-Requested-With, Content-Type, Accept, Location');
    response.setHeader('Access-Control-Allow-Credentials', 'true');
    if (request.method === 'OPTIONS') {
        response.writeHead(200).end();
        return;
    }

    //static files
    return handler(request, response, {
        public: 'dist'
    });
});

app.listen(process.env.PORT || 8031);

process.on('SIGINT', app.close);
process.on('SIGTERM', app.close);

module.exports = {
    app
};
