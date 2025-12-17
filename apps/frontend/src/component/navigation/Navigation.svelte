<!--
SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.

SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License
-->

<script>
    // Licensed under Gnu Public Licence version 2
    // Copyright (c) 2021-2023 (original work) Open Assessment Technologies SA
    import { IconBarButton } from '@oat-sa-private/ui-elements';
    import { Breadcrumb } from '@oat-sa-private/ui-components';
    import { onMount } from 'svelte';
    import { __ } from '@oat-sa-private/ui-core';
    import { activeTab } from '@/store/navigation';
    import { routes } from '@/core/utils/consts';
    import getInteractionUserName from '@/core/utils/getInteractionUserName';
    import { getTabLabel } from '@/core/utils/navigation';
    import { selectedInteractions } from '@/store/interactions';
    import { retryingAcs } from '@/store/retryingAcs';
    import router from '@/core/router/router';
    import { recoverableErrors } from '@/store/recoverableErrors';

    /*
     * Array of strings. Values must be a valid route from routes
     * consts as it will be used as link href
     */
    export let breadcrumbs = [];

    let items = [];
    let arrowBackHref;

    $: navigationDisabled = $recoverableErrors.internetConnection.status;

    /**
     * Sets Breadcrumb items and arrowback href
     */
    onMount(() => {
        buildItems();
        getArrowBackHref();
    });

    /**
     * Builds breadcrumb items. To do so received breadcrumbs
     * are mapped into an array building a specific label
     * for each proctoring route. Href will be present
     * on every link except last one, and its value
     * will be breadcrumb value itself
     */
    function buildItems() {
        items = breadcrumbs.map((bc, i, array) => {
            const href = i !== array.length - 1 ? bc : null;
            const status = getTabLabel($activeTab);
            let res = null;
            switch (bc) {
                case routes.home:
                    res = {
                        label: `${__('Monitoring')} - ${status.toLocaleLowerCase()}`,
                        href
                    };
                    break;
                case routes.details:
                    if ($selectedInteractions.length === 1) {
                        res = {
                            label: `${__('Test taker')}: ${getInteractionUserName($selectedInteractions[0].user)}`,
                            href
                        };
                    }
                    break;
                case routes.report:
                    res = {
                        label: __('Report'),
                        href
                    };
                    break;
                case routes.pause:
                    res = {
                        label: __('Pause'),
                        href
                    };
                    break;
                case routes.resume:
                    res = {
                        label: __('Resume'),
                        href
                    };
                    break;
                case routes.terminate:
                    res = {
                        label: __('Terminate'),
                        href
                    };
                    break;
                case routes.reopen:
                    res = {
                        label: __('Reopen'),
                        href
                    };
                    break;
                case routes.retryAuthorize:
                    res = {
                        label: Object.keys($retryingAcs).length === 1 ? __('Failed authorization') : __('Failed authorizations'),
                        href
                    };
                    break;
                case routes.extendTime:
                    res = {
                        //always extend time it has no plurals
                        label: __('Additional time'),
                        href
                    };
                    break;
                case routes.retryReport:
                    res = {
                        label: Object.keys($retryingAcs).length === 1 ? __('Failed report') : __('Failed reports'),
                        href
                    };
                    break;
                case routes.retryPause:
                    res = {
                        label: Object.keys($retryingAcs).length === 1 ? __('Failed pause') : __('Failed pauses'),
                        href
                    };
                    break;
                case routes.retryResume:
                    res = {
                        label: Object.keys($retryingAcs).length === 1 ? __('Failed resume') : __('Failed resumes'),
                        href
                    };
                    break;
                case routes.retryTerminate:
                    res = {
                        label:
                            Object.keys($retryingAcs).length === 1 ? __('Failed termination') : __('Failed terminations'),
                        href
                    };
                    break;
                case routes.retryReopen:
                    res = {
                        label: Object.keys($retryingAcs).length === 1 ? __('Failed reopening') : __('Failed reopenings'),
                        href
                    };
                    break;
                case routes.retryExtendTime:
                    res = {
                        //always extend time it has no plurals
                        label: __('Failed extend time'),
                        href
                    };
                    break;
            }
            return res;
        });

        // if there are multiple interactions selected we need to remove nulls item
        items = items.filter(item => item !== null);
    }

    /**
     * Calculates href of arrow back href. Its value always will be
     * last element with an href
     */
    function getArrowBackHref() {
        arrowBackHref = [...items].reverse().find(item => item.href !== null).href;
    }
    /**
     * Redirects to clicked route
     * @param {Event} e - click event, used to prevent default redirection
     * @param {String} href - breadcrumb redirection target
     */
    function redirect(e, href) {
        e.preventDefault();
        router.redirect(href);
    }
</script>

<style>
    .wrapper {
        display: flex;
        align-items: center;
    }
    a {
        color: black;
    }

    .navigationDisabled {
        color: var(--color-text-disabled);
        cursor: not-allowed;
    }
</style>

<div class="wrapper">
    <IconBarButton
        disabled={navigationDisabled}
        label="Return"
        size="base-24"
        icon="arrow-left-16"
        on:click={e => redirect(e, arrowBackHref)} />
    <Breadcrumb {items} let:item>
        {#if item.href && navigationDisabled === false}
            <a href={item.href} on:click={e => redirect(e, item.href)}>{item.label}</a>
        {:else}<span class:navigationDisabled>{item.label}</span>{/if}
    </Breadcrumb>
</div>
