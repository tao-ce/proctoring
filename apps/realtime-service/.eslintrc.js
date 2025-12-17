// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

module.exports = {
    extends: ['@oat-sa/eslint-config-tao', 'plugin:@typescript-eslint/recommended'],
    root: true,
    plugins: ['jest', '@typescript-eslint'],
    env: {
        'jest/globals': true
    },
    parserOptions: {
        ecmaVersion: 2018
    },
    rules: {
        'no-shadow': 'off',
        'no-undefined': 'off',
        '@typescript-eslint/no-shadow': 'error',
        '@typescript-eslint/no-explicit-any': 'off',
        '@typescript-eslint/ban-types': [
            'warn',
            {
                types: {},
                extendDefaults: true
            }
        ],
        'no-unused-vars': 'off',
        '@typescript-eslint/no-unused-vars': [
            'warn',
            {
                argsIgnorePattern: '^_'
            }
        ]
    }
};
