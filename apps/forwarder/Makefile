# SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
#
# SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

build:
	go build -o forwarder ./cmd/main.go

docker:
	docker build --network=host -f Dockerfile ..
