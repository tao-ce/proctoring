<!--
SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.

SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License
-->

# Environment variables

`tao-lti13-proctoring-be` is using [Symfony Dotenv](https://symfony.com/doc/current/components/dotenv.html) component which helps
to work with environment variables regardless of the system.

If the required environment variable doesn't exist in the given system, the application will try to find it in the given
`.env` files.

## Files

- `.env` - get loaded for all environments
- `.env.dev` - get loaded only for `dev` environment
- `.env.prod` - get loaded only for `prod` environment
- `.env.test` - get loaded only for `test` environment
- `.env.local` - it can be used to override the default values

## Available environment variables

| Name                                   | Environment | Values              | Description                                                                                 |
|----------------------------------------|-------------|---------------------|---------------------------------------------------------------------------------------------|
| `APP_ENV`                              | all         | `dev`/`test`/`prod` | The environment of the application                                                          |
| `APP_DEBUG`                            | all         | `<bool>`            | Enable/disable the debug mode                                                               |
| `APP_SECRET`                           | all         | `<string>`          | [More info](https://symfony.com/doc/current/reference/configuration/framework.html#secret)  |
| `OAUTH2_PUBLIC_KEY_PATH`               | all         | `<string>`          | Path for OAuth2 public key                                                                  |
| `OAUTH2_PRIVATE_KEY_PATH`              | all         | `<string>`          | Path for OAuth2 private key                                                                 |
| `OAUTH2_PRIVATE_KEY_PASS_PHRASE`       | all         | `<string>`/`null`   | Passphrase for OAuth2 private key                                                           |
| `LTI1P3_SERVICE_ENCRYPTION_KEY`        | all         | `<string>`          | Key to encrypt LTI communication                                                            |
| `PROCTORING_FRONTEND_URL`              | all         | `<string>`          | Will be used to redirect proctor after LTI launch                                           |
| `TENANT_MANAGEMENT_URL`                | all         | `<string>`          | Tenant management API url to retrieve tenant ID for registration                            |
| `ACS_STORER_GRPC_URL`                  | all         | `<string>`          | ACS Storer sidecar service URL in format `host:port`. Default value: `localhost:50052`      |
