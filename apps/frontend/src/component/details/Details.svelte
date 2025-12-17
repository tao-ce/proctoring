<!--
SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.

SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License
-->

<script>
    // Licensed under Gnu Public Licence version 2
    // Copyright (c) 2021-2023 (original work) Open Assessment Technologies SA
    import { onMount, onDestroy } from 'svelte';
    import { selectedInteractions } from '@/store/interactions';
    import { OverlayBox } from '@oat-sa-private/ui-components';
    import { Button, ScrollableWrapper } from '@oat-sa-private/ui-elements';
    import { __, remToPx, getActualKey, getLanguageName } from '@oat-sa-private/ui-core';
    import router from '@/core/router/router';
    import { actionsIcons, routes, tabKeys, timerLevels } from '@/core/utils/consts';
    import getInteractionUserName from '@/core/utils/getInteractionUserName';
    import { getTabLabel } from '@/core/utils/navigation';
    import RibbonContainer from '@/component/ui-elements/ribbonContainer/RibbonContainer.svelte';
    import NotificationManager from '@/component/ui-elements/notificationManager/NotificationManager.svelte';
    import { recoverableErrors } from '@/store/recoverableErrors';
    import getAvailableActions from '@/core/utils/getAvailableActions';
    import dynamicKeys from '@/locale/dynamicKeys.js';
    import { activeTab } from '@/store/navigation.js';
    import DurationCell from '@/component/ui-elements/durationCell/DurationCell.svelte';
    import { timestampToFinishTime } from '@/core/utils/parseInteractionsArray';
    import { getDxStatusLabel } from '@/core/utils/interactions.js';
    import { decodedAccessToken } from '@/store/accessToken';
    import actionToRouteKey from '@/core/utils/actionToRouteKey';
    import { getShowIPAddress } from '@/core/utils/ltiClaims';

    const showIPAddress = getShowIPAddress($decodedAccessToken);

    $: interaction = $selectedInteractions[0];

    $: availableActions = getAvailableActions($activeTab, [interaction]).map(acs => ({
        key: acs,
        label: dynamicKeys()[`acs-${acs}-label-singular`],
        icon: `${actionsIcons[acs]}-16`
    }));

    $: navigationDisabled = $recoverableErrors.internetConnection.status;

    /**
     * Handles click on any action. At the moment it
     * just needs to redirect to the correct route,
     * if exists.
     * @param {string} action - name of the clicked action
     */
    function handleActionClicked(action) {
        action = actionToRouteKey(action);
        if (routes[action]) {
            router.redirect(routes[action]);
        }
    }

    /**
     * Handle OverlayBox event
     * @param {CustomEvent} e
     */
    function handleOverlayBoxAction(e) {
        if (e.detail.key === 'close') {
            closeOverlayBox();
        }
    }

    function closeOverlayBox() {
        // On closing /details we can only go to /
        router.redirect(routes.home);
    }

    /**
     * Handle key presses
     * @param {KeyboardEvent} event
     */
    function handleKeydown(event) {
        const keyname = getActualKey(event);
        if (keyname === 'esc') {
            event.stopPropagation();
            closeOverlayBox();
        }
    }

    // Calculations to provide correct height to ScrollableWrapper
    let windowHeight = 0;
    let detailsHeaderHeight = 0;
    const overlayBoxHeaderHeight = remToPx(5.5);
    const paddingsHeight = remToPx(3 + 3 + 1.75);
    $: nonScrollingHeight = detailsHeaderHeight + overlayBoxHeaderHeight + paddingsHeight;
    $: scrollableWrapperCssHeight = `${windowHeight - nonScrollingHeight}px`;

    /**
     * Set up observer for dynamically measuring details-header height
     */
    const detailsHeaderObserver = new ResizeObserver(([entry]) => {
        const { height: currentHeight } = entry.target.getBoundingClientRect();
        if (currentHeight) {
            detailsHeaderHeight = currentHeight;
        }
    });

    let wrapperElement;
    let detailsHeaderElement;

    onMount(() => {
        wrapperElement.querySelector('.overlay-box')?.focus();

        detailsHeaderObserver.observe(detailsHeaderElement);
    });

    onDestroy(() => {
        detailsHeaderObserver.disconnect();
    });
</script>

<style>
    .wrapper {
        height: 100%;
        padding: 3rem 4rem;

        & :global(.overlay-box) {
            height: 100%;
        }
        & .info-container {
            padding: 1rem 0 0;
            height: 100%;

            & .details-header {
                display: flex;
                justify-content: space-between;
                align-items: baseline;
                margin: 0 2rem;

                & .info-title {
                    font-size: var(--fontsize-heading-l);
                    font-weight: bold;
                    margin-bottom: 3.375rem;
                }
            }
        }
        & :global(.overlay-box-content) {
            padding: 0;
        }
        & :global(.scrollable-wrapper) {
            padding: 2rem;
        }
        & .details-container {
            background-color: var(--color-bg-info);
            padding: 3rem;
            margin-bottom: 2rem;
            display: flex;
            flex-wrap: wrap;
            gap: 0 6rem;
        }
    }
</style>

<svelte:window bind:innerHeight={windowHeight} on:keydown={handleKeydown} />

<div class="wrapper" bind:this={wrapperElement}>
    <OverlayBox on:action={handleOverlayBoxAction}>
        {#if interaction}
            <div class="info-container">
                <div class="details-header" bind:this={detailsHeaderElement}>
                    <p class="info-title">
                        {__('Test taker')}:
                        {getInteractionUserName(interaction.user)}
                        {interaction.user?.sourcedId ? `(${interaction.user?.sourcedId})` : ''}
                    </p>
                    <div class="actions-container">
                        {#each availableActions as action}
                            <Button
                                label={action.label.toUpperCase()}
                                ariaLabel={action.label.toUpperCase()}
                                ariaHasPopup="dialog"
                                skin="secondary"
                                shape="pill"
                                size="small"
                                icon={action.icon}
                                disabled={navigationDisabled}
                                on:click={() => handleActionClicked(action.key)} />
                        {/each}
                    </div>
                </div>
                <ScrollableWrapper height={scrollableWrapperCssHeight}>
                    <div class="details-container">
                        <p><strong>{__('Status')}: </strong>{getTabLabel($activeTab)}</p>
                        <p><strong>{__('Test title')}: </strong> {interaction.title || ''}</p>
                        {#if interaction.locale}
                            <p>
                                <strong>{__('Language')}: </strong>
                                {getLanguageName(interaction.locale) || interaction.locale}
                            </p>
                        {/if}
                        {#if showIPAddress}
                            <p><strong>{__('IP address')}: </strong>{interaction.ipAddress || ''}</p>
                        {/if}

                        {#if $activeTab === tabKeys.inProgress && interaction.isTimerExists}
                            <p>
                                <strong>{__('Time remaining')}: </strong>
                                <DurationCell
                                    data={interaction.currentTimerLevel
                                        ? {
                                              startTs: 0,
                                              endTs: interaction.timers[interaction.currentTimerLevel].maxTimeRemaining,
                                              extra:
                                                  interaction.timers[timerLevels.extra]?.maxTime > 0
                                                      ? interaction.timers[timerLevels.extra]?.maxTimeRemaining
                                                      : null,
                                              timerLevel: interaction.currentTimerLevel,
                                              singleLine: true
                                          }
                                        : {}} />
                            </p>
                        {/if}

                        {#if ($activeTab === tabKeys.inProgress || $activeTab === tabKeys.paused) && interaction.isTimerExists}
                            <p>
                                <strong>{__('Additional time')}: </strong>
                                <DurationCell
                                    data={interaction.timers && interaction.timers[timerLevels.extra]?.maxTime > 0
                                        ? { startTs: 0, endTs: interaction.timers[timerLevels.extra].maxTime }
                                        : {}} />
                            </p>
                        {/if}

                        {#if $activeTab === tabKeys.finished}
                            <p><strong>{__('Cause')}: </strong> {getDxStatusLabel(interaction.deliveryExecution)}</p>
                            <p>
                                <strong>{__('Finish time')}: </strong>
                                {timestampToFinishTime(interaction.deliveryExecution.endTs) || ''}
                            </p>
                        {/if}

                        {#if $activeTab === tabKeys.inProgress || $activeTab === tabKeys.finished}
                            <p>
                                <strong>{__('Time spent')}: </strong><DurationCell
                                    data={{
                                        startTs: interaction.deliveryExecution.startTs,
                                        endTs: interaction.deliveryExecution.endTs
                                    }} />
                            </p>
                        {/if}

                        {#if $activeTab === tabKeys.inProgress || $activeTab === tabKeys.paused}
                            <p><strong>{__('Completion')}: </strong>{Math.round(interaction.progressPercentage)}%</p>
                            <p><strong>{__('Position')}: </strong>{interaction.positionLabel}</p>
                        {/if}
                    </div>
                </ScrollableWrapper>
            </div>
        {/if}
    </OverlayBox>
</div>

<RibbonContainer />
<NotificationManager />
