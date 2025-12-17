// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

package log

import (
	"os"

	"github.com/rs/zerolog"
)

func Init(level int) *zerolog.Logger {
	zerolog.SetGlobalLevel(zerolog.Level(level))
	zerolog.LevelFieldName = "severity"
	lg := zerolog.New(os.Stdout).With().Timestamp().Logger()
	return &lg
}
