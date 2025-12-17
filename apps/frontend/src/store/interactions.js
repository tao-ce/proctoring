// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

import { writable, get } from 'svelte/store';
import { parsePositionLabel, parseCurrentTimerLevel } from '@/core/utils/parseInteractionsArray';

// stores interactions array
export const interactions = writable([]);

// stores selected interactions, if any
export const selectedInteractions = writable([]);

/**
 * Updates interactions store with received newInteraction.
 * If newInteraction dxId already exists, outdated itneraction is overwritten with received interaction
 * If newInteraction dxId does not exist, we push newInteraction, but first we check if newInteraction
 * and any not started interaction share same tt id, and remove stored interaction in case
 * it is (it means is a NRPS user moving from not started into in progress)
 * @param {Object} newInteraction - received interaction from WS
 */
export function update(newInteraction) {
    parsePositionLabel(newInteraction);
    parseCurrentTimerLevel(newInteraction);

    interactions.update(storeValue => {
        if (newInteraction.deliveryExecution?.id) {
            // get array of dxIds
            const dxIds = storeValue
                .filter(interaction => interaction.deliveryExecution && interaction.deliveryExecution.id)
                .map(interaction => interaction.deliveryExecution.id);

            // If newInteraction dxId already exists, outdated itneraction is overwritten with received interaction
            if (dxIds.includes(newInteraction.deliveryExecution.id)) {
                storeValue = storeValue.map(interaction => {
                    if (interaction.deliveryExecution?.id === newInteraction.deliveryExecution.id) {
                        // preserve TT data
                        newInteraction.user = interaction.user;
                        // if newInteraction is one of the selected interactions (same dxId), we update it
                        const newSelectedInteractions = get(selectedInteractions).map(selectedInteraction => {
                            if (
                                selectedInteraction.deliveryExecution &&
                                selectedInteraction.deliveryExecution.id === newInteraction.deliveryExecution.id
                            ) {
                                return newInteraction;
                            }
                            return selectedInteraction;
                        });
                        selectedInteractions.set(newSelectedInteractions);
                        return newInteraction;
                    } else {
                        return interaction;
                    }
                });
            } else {
                // if newInteraction dxId is new, we check if newInteraction user id already existed (NRPS users or same user taking multiple deliveries)
                const interactionIndex = storeValue.findIndex(
                    interaction => interaction.user.id === newInteraction.user.id
                );

                if (interactionIndex !== -1) {
                    // preserve TT data
                    newInteraction.user = storeValue[interactionIndex].user;
                    // If interaction does not have delivery execution it is a NRPS user, so we remove it before pushing new interaction
                    // to avoid have it duplicated on not started and in progress tabs
                    if (!storeValue[interactionIndex].deliveryExecution) {
                        storeValue.splice(interactionIndex, 1);
                    }
                }
                // push new interaction
                storeValue = [...storeValue, newInteraction];
            }
        }

        return storeValue;
    });
}

/**
 * When internet connection is lost and recovered, we need to update interactions store
 * but also selected interactions, because could be the case that they have updated
 * info. This is not necessary on initial bootstrap (no interactions selected),
 * group change (same dxId can not be on multiple contexts) or
 * returning to Monitoring (WS is handling it)
 * @param {Array} newInteractions - Array of updated interactions
 */
export function recoverInteractionsState(newInteractions) {
    const deprecatedSelectedInteractions = get(selectedInteractions);
    if (deprecatedSelectedInteractions.length > 0) {
        let newInteraction = null;
        const updatedSelectedInteractions = deprecatedSelectedInteractions.map(deprecatedInteraction => {
            if (
                deprecatedInteraction.deliveryExecution &&
                deprecatedInteraction.deliveryExecution.id &&
                (newInteraction = newInteractions.find(
                    interaction =>
                        interaction.deliveryExecution &&
                        interaction.deliveryExecution.id &&
                        interaction.deliveryExecution.id === deprecatedInteraction.deliveryExecution.id
                ))
            ) {
                return newInteraction;
            }
            return deprecatedInteraction;
        });
        selectedInteractions.set(updatedSelectedInteractions);
    }
    interactions.set(newInteractions);
}
