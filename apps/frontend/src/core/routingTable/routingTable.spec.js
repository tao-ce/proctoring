// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import routingTable from './routingTable';
import * as page from '@/core/page/page';

describe('routingTable', () => {
    it("imports monitoring controller on route '\\'", async () => {
        const spy = jest.spyOn(page, 'default').mockImplementation(() => {});
        const resolvedController = await routingTable('/');

        resolvedController.default();
        expect(spy).toHaveBeenCalledWith(
            expect.objectContaining({
                name: 'monitoring'
            })
        );
    });

    it("imports details controller on route '\\details'", async () => {
        const spy = jest.spyOn(page, 'default').mockImplementation(() => {});
        const resolvedController = await routingTable('/details');

        resolvedController.default();
        expect(spy).toHaveBeenCalledWith(
            expect.objectContaining({
                name: 'details'
            })
        );
    });

    it("imports report controller on route '\\report'", async () => {
        const spy = jest.spyOn(page, 'default').mockImplementation(() => {});
        const resolvedController = await routingTable('/report');

        resolvedController.default();
        expect(spy).toHaveBeenCalledWith(
            expect.objectContaining({
                name: 'report'
            })
        );
    });

    it("imports pause controller on route '\\pause'", async () => {
        const spy = jest.spyOn(page, 'default').mockImplementation(() => {});
        const resolvedController = await routingTable('/pause');

        resolvedController.default();
        expect(spy).toHaveBeenCalledWith(
            expect.objectContaining({
                name: 'pause'
            })
        );
    });

    it("imports resume controller on route '\\resume'", async () => {
        const spy = jest.spyOn(page, 'default').mockImplementation(() => {});
        const resolvedController = await routingTable('/resume');

        resolvedController.default();
        expect(spy).toHaveBeenCalledWith(
            expect.objectContaining({
                name: 'resume'
            })
        );
    });

    it("imports terminate controller on route '\\terminate'", async () => {
        const spy = jest.spyOn(page, 'default').mockImplementation(() => {});
        const resolvedController = await routingTable('/terminate');

        resolvedController.default();
        expect(spy).toHaveBeenCalledWith(
            expect.objectContaining({
                name: 'terminate'
            })
        );
    });

    it("imports reopen controller on route '\\reopen'", async () => {
        const spy = jest.spyOn(page, 'default').mockImplementation(() => {});
        const resolvedController = await routingTable('/reopen');

        resolvedController.default();
        expect(spy).toHaveBeenCalledWith(
            expect.objectContaining({
                name: 'reopen'
            })
        );
    });

    it("imports retryReport controller on route '\\retry-report'", async () => {
        const spy = jest.spyOn(page, 'default').mockImplementation(() => {});
        const resolvedController = await routingTable('/retry-report');

        resolvedController.default();
        expect(spy).toHaveBeenCalledWith(
            expect.objectContaining({
                name: 'retryReport'
            })
        );
    });

    it("imports retryPause controller on route '\\retry-pause'", async () => {
        const spy = jest.spyOn(page, 'default').mockImplementation(() => {});
        const resolvedController = await routingTable('/retry-pause');

        resolvedController.default();
        expect(spy).toHaveBeenCalledWith(
            expect.objectContaining({
                name: 'retryPause'
            })
        );
    });

    it("imports retryResume controller on route '\\retry-resume'", async () => {
        const spy = jest.spyOn(page, 'default').mockImplementation(() => {});
        const resolvedController = await routingTable('/retry-resume');

        resolvedController.default();
        expect(spy).toHaveBeenCalledWith(
            expect.objectContaining({
                name: 'retryResume'
            })
        );
    });

    it("imports retryTerminate controller on route '\\retry-terminate'", async () => {
        const spy = jest.spyOn(page, 'default').mockImplementation(() => {});
        const resolvedController = await routingTable('/retry-terminate');

        resolvedController.default();
        expect(spy).toHaveBeenCalledWith(
            expect.objectContaining({
                name: 'retryTerminate'
            })
        );
    });

    it("imports retryReopen controller on route '\\retry-reopen'", async () => {
        const spy = jest.spyOn(page, 'default').mockImplementation(() => {});
        const resolvedController = await routingTable('/retry-reopen');

        resolvedController.default();
        expect(spy).toHaveBeenCalledWith(
            expect.objectContaining({
                name: 'retryReopen'
            })
        );
    });

    it("imports error controller on any route different than '\\'", async () => {
        const spy = jest.spyOn(page, 'default').mockImplementation(() => {});
        const resolvedController = await routingTable('/whatever');

        resolvedController.default();
        expect(spy).toHaveBeenCalledWith(
            expect.objectContaining({
                name: 'error'
            })
        );
    });
});
