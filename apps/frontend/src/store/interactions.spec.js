// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import {
    interactions as interactionsStore,
    update as updateInteractionsStore,
    selectedInteractions as selectedInteractionsStore,
    recoverInteractionsState
} from './interactions';
import { get } from 'svelte/store';

beforeEach(() => {
    interactionsStore.set([]);
    selectedInteractionsStore.set([]);
});

describe('Interactions stores', () => {
    it('interactions is a writtable store', () => {
        interactionsStore.set(['foo']);

        expect(get(interactionsStore)).toEqual(['foo']);
    });

    it('updateInteractionsStore does nothing when new interaction do not have a deliveryExecution', () => {
        const newInteraction = {
            user: {
                id: 0,
                name: 'user0'
            }
        };

        updateInteractionsStore(newInteraction);

        expect(get(interactionsStore)).toEqual([]);
    });

    it('updateInteractionsStore does nothing when new interaction do not have a deliveryExecution.id', () => {
        const newInteraction = {
            user: {
                id: 0,
                name: 'user0'
            },
            deliveryExecution: null
        };

        updateInteractionsStore(newInteraction);

        expect(get(interactionsStore)).toEqual([]);
    });

    it('updateInteractionsStore push a new interaction when it has a non already existing deliveryExecution.id', () => {
        const interactions = [
            {
                user: {
                    id: 0,
                    name: 'user0'
                },
                deliveryExecution: {
                    id: '0'
                }
            }
        ];
        const newInteraction = {
            user: {
                id: 1,
                name: 'user1'
            },
            deliveryExecution: {
                id: '1'
            }
        };

        interactionsStore.set(interactions);
        updateInteractionsStore(newInteraction);

        expect(get(interactionsStore)).toEqual([...interactions, newInteraction]);
    });

    it('updateInteractionsStore updates existing interaction when new interaction has an already stored deliveryExecution.id', () => {
        const interactions = [
            {
                user: {
                    id: 0,
                    name: 'user0'
                },
                deliveryExecution: {
                    id: '0'
                },
                progressPercentage: 0
            },
            {
                user: {
                    id: 1,
                    name: 'user1'
                },
                deliveryExecution: {
                    id: '1'
                },
                progressPercentage: 0
            }
        ];
        const newInteraction = {
            user: {
                id: 0,
                name: 'user0'
            },
            deliveryExecution: {
                id: '0'
            },
            progressPercentage: 33
        };
        const expectedResult = [
            {
                user: {
                    id: 0,
                    name: 'user0'
                },
                deliveryExecution: {
                    id: '0'
                },
                progressPercentage: 33,
                currentTimerLevel: null
            },
            {
                user: {
                    id: 1,
                    name: 'user1'
                },
                deliveryExecution: {
                    id: '1'
                },
                progressPercentage: 0
            }
        ];

        interactionsStore.set(interactions);
        updateInteractionsStore(newInteraction);

        expect(get(interactionsStore)).toEqual(expectedResult);
    });

    it('updateInteractionsStore sets positionLabel/positionLabelStr/currentTimerLevel', () => {
        const interactions = [
            {
                user: {
                    id: 0,
                    name: 'user0'
                },
                deliveryExecution: {
                    id: '0'
                },
                progressPercentage: 0
            }
        ];
        const newInteraction = {
            user: {
                id: 0,
                name: 'user0'
            },
            deliveryExecution: {
                id: '0',
                status: 'closed'
            },
            progressPercentage: 33,
            position: {
                item: 2,
                total: 7
            },
            isTimerExists: true,
            timers: {
                section: {
                    maxTime: 5000,
                    maxTimeRemaining: 2500
                }
            }
        };
        const expectedResult = [
            {
                user: {
                    id: 0,
                    name: 'user0'
                },
                deliveryExecution: {
                    id: '0',
                    status: 'closed'
                },
                progressPercentage: 33,
                position: {
                    item: 2,
                    total: 7
                },
                isTimerExists: true,
                timers: {
                    section: {
                        maxTime: 5000,
                        maxTimeRemaining: 2500
                    }
                },
                positionLabel: '2/7',
                positionLabelSr: 'item 2 of 7',
                currentTimerLevel: 'section'
            }
        ];

        interactionsStore.set(interactions);
        updateInteractionsStore(newInteraction);

        expect(get(interactionsStore)).toEqual(expectedResult);
    });

    it('updateInteractionsStore preserves original interaction TT new if new interaction has a modified name', () => {
        const interactions = [
            {
                user: {
                    id: 0,
                    name: 'user0'
                },
                deliveryExecution: {
                    id: '0'
                }
            }
        ];
        const newInteraction = {
            user: {
                id: 0,
                name: 'false-name'
            },
            deliveryExecution: {
                id: '0'
            }
        };

        interactionsStore.set(interactions);
        updateInteractionsStore(newInteraction);

        expect(get(interactionsStore)[0].user.name).toEqual('user0');
    });

    it('removes not started interaction when it starts', () => {
        const interactions = [
            {
                user: {
                    id: 0,
                    name: 'user0'
                }
            }
        ];
        const newInteraction = {
            user: {
                id: 0,
                name: 'user0'
            },
            deliveryExecution: {
                id: '0'
            }
        };

        interactionsStore.set(interactions);
        updateInteractionsStore(newInteraction);

        expect(get(interactionsStore)).toEqual([newInteraction]);
    });

    it('same TT can have multiple deliveries', () => {
        const interactions = [
            {
                user: {
                    id: 0,
                    name: 'user0'
                },
                deliveryExecution: {
                    id: '0'
                }
            }
        ];
        const newInteraction = {
            user: {
                id: 0,
                name: 'user0'
            },
            deliveryExecution: {
                id: '1'
            }
        };

        interactionsStore.set(interactions);
        updateInteractionsStore(newInteraction);

        expect(get(interactionsStore)).toHaveLength(2);
    });

    it('updateInteractionsStore updates selectedInteractionStore when new interaction and selectedInteraction share dxId', () => {
        const interactions = [
            {
                user: {
                    id: 0,
                    name: 'user0'
                },
                deliveryExecution: {
                    id: '0'
                },
                label: 'initial'
            }
        ];
        const newInteraction = {
            user: {
                id: 0,
                name: 'user0'
            },
            deliveryExecution: {
                id: '0'
            },
            label: 'updated'
        };

        // set stores
        interactionsStore.set(interactions);
        selectedInteractionsStore.set([interactions[0]]);

        // update interactions store
        updateInteractionsStore(newInteraction);

        // check selectedInteraction store was updated too
        expect(get(selectedInteractionsStore)).toEqual([newInteraction]);
    });

    it('recoverInteractionsState updates selectedInteractionsStore when recovered interactions and selectedInteractions share dxId', () => {
        const interactions = [
            {
                user: {
                    id: 0,
                    name: 'user0'
                },
                deliveryExecution: {
                    id: '0'
                },
                label: 'initial'
            },
            {
                user: {
                    id: 1,
                    name: 'user1'
                },
                deliveryExecution: {
                    id: '1'
                },
                label: 'initial'
            }
        ];
        const updatedInteractions = [
            {
                user: {
                    id: 0,
                    name: 'user0'
                },
                deliveryExecution: {
                    id: '0'
                },
                label: 'updated'
            }
        ];

        // set stores
        interactionsStore.set(interactions);
        selectedInteractionsStore.set(interactions);

        // update interactions store
        recoverInteractionsState(updatedInteractions);

        // check selectedInteraction store was updated too
        expect(get(selectedInteractionsStore)).toEqual([updatedInteractions[0], interactions[1]]);
    });
});
