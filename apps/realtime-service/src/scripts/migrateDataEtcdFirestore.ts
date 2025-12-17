// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

/*
Short Script ussage information
This script uses environment variables for connection to etcd and firestore services
    etcd:
    ETCD_HOST - host with port to etcd service (example: localhost:2379)

    firestore:
    FIRESTORE_PROJECT_ID - gcloud project Id
    FIRESTORE_NAMESPACE - starting firestore collection name

While firestore emulator host and project Id are optional (mainly used on local environments), etcd host and namespace are required

Example cmd to run this script:
ETCD_HOST=localhost:2379 FIRESTORE_NAMESPACE=tao-dev node migrateDataEtcdFirestore.js
*/
import { Etcd3 } from 'etcd3';
import _ from 'lodash';
import { Firestore } from '@google-cloud/firestore';
import { log } from '../service/logger.service';

const FIRESTORE_DATABASE_ID = process.env.FIRESTORE_DATABASE_ID;
const FIRESTORE_PROJECT_ID = process.env.FIRESTORE_PROJECT_ID;
const FIRESTORE_NAMESPACE = process.env.FIRESTORE_NAMESPACE || '';
const ETCD_HOST = process.env.ETCD_HOST || '';
const exectoctxmappingPrefix = '/proctoring-tool/assessments';
const assessmentsPrefix = '—proctoring-tool';

const etcdClient = new Etcd3({ hosts: ETCD_HOST });
const firestore = new Firestore(getFirestoreConfig());

async function migrateProctoringData() {
    checkRequiredVariables();
    log.info('Starting data migration from Etcd to Firestore');
    log.info('----------');
    log.info(`From Etcd: host ${ETCD_HOST}`);
    log.info(`To Firestore: ${JSON.stringify(firestore)}`);
    log.info(`Firestore starting collection name: ${FIRESTORE_NAMESPACE}`);
    log.info(`Migrate from Prefix: ${exectoctxmappingPrefix}`);
    let result = await etcdClient.getAll().prefix(exectoctxmappingPrefix);

    _.forOwn(result, async (value, key) => {
        log.info('----------');
        log.info(`ETCD Key: ${key}`);
        const firestoreKey = key.replace('/proctoring-tool/assessments/', '').replace('/', '_');
        const firestoreValue = { ContextID: value };
        log.info(firestoreKey);

        await insertToFirestore(firestoreKey, firestoreValue);
    });

    log.info(`Migrate from Prefix: ${assessmentsPrefix}`);
    result = await etcdClient.getAll().prefix(assessmentsPrefix);

    _.forOwn(result, async (value, key) => {
        log.info('----------');
        log.info(`ETCD Key: ${key}`);
        const firestoreKey = key.replace('/', '_');
        const firestoreValue = JSON.parse(value);

        await insertToFirestore(firestoreKey, firestoreValue);
    });
}

function checkRequiredVariables() {
    if (!ETCD_HOST) {
        log.error('Env. variable ETCD_HOST not defined');
        process.exit(0);
    }
    if (!FIRESTORE_NAMESPACE) {
        log.error('Env. variable FIRESTORE_NAMESPACE not defined');
        process.exit(0);
    }
}

function getFirestoreConfig() {
    const config: FirebaseFirestore.Settings = { ignoreUndefinedProperties: true };

    if (FIRESTORE_DATABASE_ID) {
        config.databaseId = FIRESTORE_DATABASE_ID;
        log.info('Firestore databaseId: %s', FIRESTORE_DATABASE_ID);
    } else {
        log.info('Firestore databaseId is not set, connecting to default database');
    }
    if (FIRESTORE_PROJECT_ID) {
        config.projectId = FIRESTORE_PROJECT_ID;
    }

    return config;
}

async function insertToFirestore(key: string, value: object) {
    try {
        await firestore.collection(FIRESTORE_NAMESPACE).doc('stores').collection('proctoring').doc(key).set(value);
        log.info(`Record inserted`);
    } catch (err: unknown) {
        if (err instanceof Error) {
            log.error(`Error ocured while inserting data to firestore: ${err.message}`);
        } else {
            log.error(`Error ocured while inserting data to firestore`);
        }
    }
}

migrateProctoringData();
