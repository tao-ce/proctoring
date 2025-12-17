// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License
import axios from 'axios';
import { log } from './logger.service';
import { ProctoringConfig } from '../models/realtime-model/proctoring-config';

const SIDECAR_API_URL = process.env.AUTH_GRPC_GATEWAY_API;
//default cache time is 4 hours
const PROCTORING_CONFIG_CACHE_TIME: number =
    Number.parseInt(process.env.PROCTORING_CONFIG_CACHE_TIME as string) || 14400000;
const PROCTORING_CONFIG_EXPIRATION_TTL: string =
    process.env.PROCTORING_CONFIG_EXPIRATION_TTL || 'proctoring.expiration.ttl';
const PROCTORING_CONFIG_ALL_RECORDS_MAX: string =
    process.env.PROCTORING_CONFIG_ALL_RECORDS_MAX || 'proctoring.all.records.max';
const DEFAULT_MAX_RECORDS_LIMIT = 1000;

const proctoringConfigMap = new Map<string, ProctoringConfig>();

/**
 * Clear proctoring config map. Used only for testing purposes.
 */
export function clearProctoringConfigMap() {
    if (process.env.NODE_ENV === 'test') {
        proctoringConfigMap.clear();
    }
}

export async function refreshProctoringConfig(tenantId: string) {
    const currentTime: number = Date.now();
    const proctoringConfig: ProctoringConfig | undefined = proctoringConfigMap.get(tenantId);

    if (!proctoringConfig || proctoringConfig.exipireTime < currentTime) {
        const monitoringExpireTime: string = (await getProctoringConfig(
            tenantId,
            PROCTORING_CONFIG_EXPIRATION_TTL
        )) as string;
        const ttlInMilis = monitoringExpireTime ? Number.parseInt(monitoringExpireTime) * 3600000 : null;
        const maxRecordsConfig: number = (await getProctoringConfig(
            tenantId,
            PROCTORING_CONFIG_ALL_RECORDS_MAX
        )) as number;
        const maxRecordsLimit: number = maxRecordsConfig || DEFAULT_MAX_RECORDS_LIMIT;
        proctoringConfigMap.set(tenantId, {
            exipireTime: currentTime + PROCTORING_CONFIG_CACHE_TIME,
            monitoringExpireTime: ttlInMilis,
            maxRecordsLimit
        });
    }
}

async function getProctoringConfig(tenantId: string, endpoint: string): Promise<string | number> {
    try {
        const response = await axios.get(`${SIDECAR_API_URL}/api/v1/tenants/${tenantId}/configurations/${endpoint}`);
        log.debug(`getConfigurationString response.data.value: [${response.data.value}]`);
        return response.data.value;
    } catch (err) {
        log.error(
            `Error when GET [${SIDECAR_API_URL}/api/v1/tenants/${tenantId}/configurations/${endpoint}]: [${err}]`
        );
        return ''; // Empty configuration provided in case of error
    }
}

export function getMonitoringExpireTime(tenantId: string): number {
    const proctoringConfig: ProctoringConfig | undefined = proctoringConfigMap.get(tenantId);
    return proctoringConfig?.monitoringExpireTime || 0;
}

export function getMaxRecordsLimit(tenantId: string): number {
    const proctoringConfig: ProctoringConfig | undefined = proctoringConfigMap.get(tenantId);
    return proctoringConfig?.maxRecordsLimit || DEFAULT_MAX_RECORDS_LIMIT;
}
