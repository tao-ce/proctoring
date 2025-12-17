// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA ;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License
import '@testing-library/jest-dom/extend-expect';

global.fetch = require('jest-fetch-mock');
global.URL.createObjectURL = jest.fn();
