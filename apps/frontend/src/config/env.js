// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

/**
 * Gets requested environment variable
 * @param {string} variableName - key of the environment variable to retrieve from window.env object
 * @returns {string} - requested environment variable value
 */
export default variableName => (window.env || {})[variableName];
