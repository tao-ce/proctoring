<!--
SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.

SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License
-->

<script>
    // Licensed under Gnu Public Licence version 2
    // Copyright (c) 2023 (original work) Open Assessment Technologies SA ;

    import { __, Icon, Button } from '../core/ui.js';

    export let title;
    export let cause = false;
    export let remediation = false;
    export let retry = false;

    let focusableHeader;

    $: if (focusableHeader) {
        focusableHeader.focus();
    }

    /**
     * Handle action
     */
    function handleClick() {
        window.location.reload();
    }
</script>

<style>
    .error-page {
        width: 100vw;
        height: 100vh;

        @add-mixin flex-center-center;
        padding: 0 6rem;
    }

    .container {
        display: flex;
        justify-content: center;
        align-items: flex-start;
    }

    .icon-container {
        width: 10rem;
        height: 10rem;
        margin: 0 4rem 0 0;

        & :global(.icon) {
            transform: translateX(4rem) translateY(3.5rem) scale(5);
        }
    }

    .info {
        max-width: 55rem;
        & > h1 {
            outline: none;
            margin: 0 var(--space-half) var(--space-2x) var(--space-half);
        }
        & > p {
            margin: 0 var(--space-half);
        }
        & > p:not(:last-child) {
            margin-bottom: 0;
        }
    }

    .button-container {
        margin-top: 2rem;
    }

    @media screen and (--mq-maxwidth-small) {
        .error-page {
            padding: 0 2rem;
        }
        .container {
            @add-mixin flex-center-center;
            flex-direction: column;
        }
        .icon-container {
            margin: 0 0 4rem 0;
        }
    }
</style>

<div class="error-page">
    <div class="container">
        <div class="icon-container">
            <Icon name='lightning-16' />
        </div>
        <div class="info">
            <h1 class="ui-heading-xl" tabindex="-1" bind:this={focusableHeader}>{title}</h1>
            {#if cause}
                <p>{cause}</p>
            {/if}
            {#if remediation}
                <p>{remediation}</p>
            {/if}
            {#if retry}
                <div class="button-container">
                    <Button
                        shape="pill"
                        size="small"
                        skin="secondary"
                        label={__('Reload the page')}
                        on:click={handleClick}  />
                </div>
            {/if}
        </div>
    </div>
</div>
