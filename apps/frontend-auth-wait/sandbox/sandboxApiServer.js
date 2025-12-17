// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License
const http = require('http');

let attemptsCount;
const unsuccessfulAttemptsCount = 1;

const app = http.createServer((request, response) => {
    // console.log(request.method, request.url);
    // console.log(request.headers);

    //cors
    response.setHeader('Access-Control-Allow-Origin', request.headers.origin || '*');
    response.setHeader('Access-Control-Allow-Headers', 'Origin, X-Requested-With, Content-Type, Accept, Location');
    response.setHeader('Access-Control-Allow-Credentials', 'true');
    if (request.method === 'OPTIONS') {
        response.writeHead(200).end();
        return;
    }

    //polling request response
    if (request.url.includes('starttest')) {
        //response.writeHead(500).end();

        attemptsCount++;
        if (attemptsCount <= unsuccessfulAttemptsCount) {
            response.writeHead(404).end();
        } else {
            attemptsCount = 0;
            response.writeHead(200, { 'Content-Type': 'text/html' }).end(`
            <form action="http://${request.headers.host}/submitredirect" method="post">
            <input type="text" name="field1" value="ABC">
            <input type="text" name="field2" value="123">
            <input type="submit" value="Do submit">
          </form>
        `);
        }
        return;
    }

    //submit of form returned by polling request
    if (request.url.includes('submitredirect')) {
        response
            .writeHead(302, {
                Location: `http://${request.headers.host}/redirectedtopage`
            })
            .end();
        return;
    }

    response.writeHead(404).end();
});

app.listen(process.env.PORT || 8032);

process.on('SIGINT', app.close);
process.on('SIGTERM', app.close);

module.exports = {
    app
};
