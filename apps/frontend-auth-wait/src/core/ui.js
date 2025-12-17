// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License
import __ from '@oat-sa-private/ui-core/i18n/index.js';
import Loading from '@oat-sa-private/ui-components/loading/Loading.svelte';
import Icon from '@oat-sa-private/ui-elements/icon/Icon.svelte';
import Button from '@oat-sa-private/ui-elements/button/Button.svelte';

//to tree-shake live-design-system to reduce bundle size,
//  direct file import instead of `import { __ } from '@oat-sa-private/ui-core'`
export { __, Icon, Button, Loading };
