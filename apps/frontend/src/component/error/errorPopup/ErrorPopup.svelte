<!--
SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.

SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License
-->

<script>
    // Licensed under Gnu Public Licence version 2
    // Copyright (c) 2021 (original work) Open Assessment Technologies SA
    import { onMount } from 'svelte';
    import { ModalDialog } from '@oat-sa-private/ui-components';
    import { __ } from '@oat-sa-private/ui-core';

    // {string} - message to display on ModalDialog
    export let message = '';
    export let error = null;

    const buttons = [
        {
            label: __('OK'),
            skin: 'primary'
        }
    ];

    onMount(() => {
        if (error !== null) {
            // eslint-disable-next-line no-console
            console.error(error);
        }
    });
</script>

<ModalDialog open heading={__('Error')} {message} {buttons} />
