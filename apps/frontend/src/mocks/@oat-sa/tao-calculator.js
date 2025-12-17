// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

/**
 * These mocks allow rollup to fully exclude @oat-sa/tao-calculator
 * from the bundle without runtime errors.
 */
export default {};
// plugins/index.js
export const historyPlugin = {};
// core/index.js
export const engineFactory = () => {};
export const mathsEvaluatorFactory = () => {};
export const tokenizerFactory = () => {};
export const expressionHelper = {};
export const defaultDecimalDigits = {};
export const tokensHelper = {};
// core/terms.js
export const isFunctionOperator = () => {};
export const exponent = () => {};
export const exponentLeft = () => {};
export const exponentRight = () => {};
export const subscript = () => {};
export const subscriptRight = () => {};
export const symbols = {};
export const types = {};
export const terms = {};
