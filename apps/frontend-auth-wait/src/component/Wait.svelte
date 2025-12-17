<!--
SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.

SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License
-->

<script>
    // Licensed under Gnu Public Licence version 2
    // Copyright (c) 2023 (original work) Open Assessment Technologies SA ;
    import { createEventDispatcher } from 'svelte';
    import { __, Loading, Button } from '../core/ui.js';

    const dispatch = createEventDispatcher();

    export let isReady = false;

    let focusableReadyHeader;
    let focusableWaitHeader;
    let wasStartClicked = false;

    //to notify user that test can be resumed, focus h2 text once it appears
    //relies on the fact that elements will be recreated on condition change
    $: if (focusableReadyHeader) {
        focusableReadyHeader.focus();
    }
    $: if (focusableWaitHeader) {
        focusableWaitHeader.focus();
    }

    function handleStartButtonClick() {
        wasStartClicked = true;
        dispatch('start-test');
    }
</script>

<style>
    .wait-page {
        width: 100vw;
        height: 100vh;

        @add-mixin flex-center-center;
        flex-direction: column;
        padding: 0 2rem;
        background: var(--color-bg-default);
        color: var(--color-text-default);
    }
    h2 {
        margin-bottom: 1rem;
        outline: none;
    }
    .btn-container {
        padding-top: 4rem;
        width: min(45rem, 100%);
    }
</style>

<main class="wait-page">
    {#if isReady}
        <h2 tabindex="-1" bind:this={focusableReadyHeader}>{__('Your test is ready')}</h2>
        <div class="btn-container">
            <Button
                name="start-test"
                label={__('Start test')}
                shape="pill"
                size="small"
                skin="primary"
                fullwidth={true}
                disabled={wasStartClicked}
                on:click={handleStartButtonClick} />
        </div>
    {:else}
        <h2 tabindex="-1" bind:this={focusableWaitHeader}>{__('Please wait')}</h2>
        <Loading text={__('Authorization in progress...')} lite={false} />
    {/if}
</main>