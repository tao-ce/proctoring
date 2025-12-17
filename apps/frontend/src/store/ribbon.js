// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License
import { writable } from 'svelte/store';

// stores current ribbon preset. Its value must be a valid key from component/ui-elements/ribbonContainer/ribbonPresets
export const activeRibbon = writable('');
