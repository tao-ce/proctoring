// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

package models

import "fmt"

type HTTPError struct {
	HTTPCode int
	ErrorKey string
	Params   []interface{}
}

func (he *HTTPError) Error() string {
	return fmt.Sprintf("Key: %s; Params: %q", he.ErrorKey, he.Params)
}
