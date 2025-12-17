// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

package middleware

import (
	"context"
	"errors"
	"fmt"
	"net/http"
	"strings"
	"time"

	"github.com/google/uuid"
	"github.com/labstack/echo/v4"
	"github.com/oat-sa/proctoring/apps/go-shared/pkg/models"
	"github.com/reciprocity/go-jwks"
	"github.com/rs/zerolog"
	"gopkg.in/square/go-jose.v2/jwt"
)

var (
	errIncorrectAlgorithm = errors.New("incorrect algorithm")
)

func LogMiddleware(lg *zerolog.Logger) func(next echo.HandlerFunc) echo.HandlerFunc {
	return func(next echo.HandlerFunc) echo.HandlerFunc {
		return func(c echo.Context) error {
			l := lg.With().Logger()
			ctxLog := l.WithContext(c.Request().Context())
			c.SetRequest(c.Request().WithContext(ctxLog))

			return next(c)
		}
	}
}

func CorrelationIDMiddleware(correlationIDTag string) func(next echo.HandlerFunc) echo.HandlerFunc {
	return func(next echo.HandlerFunc) echo.HandlerFunc {
		return func(c echo.Context) error {
			id := c.Request().Header.Get(echo.HeaderXRequestID)
			if id == "" {
				id = uuid.New().String()
				c.Request().Header.Set(echo.HeaderXRequestID, id)
			}
			newCtx := context.WithValue(c.Request().Context(), models.ContextType(correlationIDTag), id)
			zerolog.Ctx(newCtx).UpdateContext(func(c zerolog.Context) zerolog.Context {
				return c.Str(correlationIDTag, id)
			})

			c.SetRequest(c.Request().WithContext(newCtx))
			c.Response().Header().Set(echo.HeaderXRequestID, id)

			return next(c)
		}
	}
}

func AuthMiddleware(jwksClient jwks.JWKSClient) func(next echo.HandlerFunc) echo.HandlerFunc {
	return func(next echo.HandlerFunc) echo.HandlerFunc {
		return func(c echo.Context) error {
			lg := zerolog.Ctx(c.Request().Context())

			var token string

			if tok := c.QueryParam("accessToken"); tok != "" {
				token = tok
			} else if tok = c.Request().Header.Get(echo.HeaderAuthorization); tok != "" {
				if strings.HasPrefix(tok, "Bearer ") && len(tok) > 7 {
					token = tok[7:]
				}
			} else {
				lg.Error().Str("token", tok).Msg("Incorrect authorization header")
				return &models.HTTPError{
					HTTPCode: http.StatusUnauthorized,
					ErrorKey: "authorization.error.failed",
				}
			}

			claims, err := parseJwtClaims(lg, token, jwksClient)
			if err != nil {
				lg.Error().Err(err).Msg("Unable to parse JWT claims")
				if errors.Is(err, jwt.ErrExpired) {
					return &models.HTTPError{
						HTTPCode: http.StatusForbidden,
						ErrorKey: "authorization.error.expired",
					}
				}
				return &models.HTTPError{
					HTTPCode: http.StatusForbidden,
					ErrorKey: "authorization.error.failed",
				}
			}
			c.Set("claims", claims)
			return next(c)
		}
	}
}

func parseJwtClaims(lg *zerolog.Logger, raw string, jwksCl jwks.JWKSClient) (*models.Claims, error) {
	lg.Debug().Msgf("Received JWT token: %s", raw)

	token, err := jwt.ParseSigned(raw)
	if err != nil {
		return nil, err
	}
	if token.Headers[0].Algorithm != "RS256" {
		return nil, fmt.Errorf("%w: %s", errIncorrectAlgorithm, token.Headers[0].Algorithm)
	}

	jwk, err := jwksCl.GetSignatureKey(token.Headers[0].KeyID)
	if err != nil {
		return nil, err
	}

	lg.Debug().Msgf("key: %v, alg: %v, use: %v", jwk.KeyID, jwk.Algorithm, jwk.Use)

	claims := models.Claims{}
	if err := token.Claims(jwk, &claims); err != nil {
		return nil, err
	}

	if float64(time.Now().Unix()) >= claims.ExpiredAt {
		lg.Debug().Msg("JWT token expired")
		return nil, jwt.ErrExpired
	}

	return &claims, nil
}

func InitClient(jwksURL string, refresh, ttl time.Duration) jwks.JWKSClient {
	jwksSource := jwks.NewWebSource(jwksURL)
	return jwks.NewDefaultClient(jwksSource, refresh, ttl)
}

func JwtClaimsValidationMiddleware(next echo.HandlerFunc) echo.HandlerFunc {
	return func(c echo.Context) error {
		lg := zerolog.Ctx(c.Request().Context())
		claims, ok := c.Get("claims").(*models.Claims)
		if !ok {
			lg.Error().Msg("No claims found in request")
			return &models.HTTPError{
				HTTPCode: http.StatusBadRequest,
				ErrorKey: "jwt.error.missing_claim",
				Params:   []interface{}{"all_claims"},
			}
		}

		if claims.Context.ID == "" {
			lg.Error().Interface("claims", claims).Msg("Missing contextID claim")
			return &models.HTTPError{
				HTTPCode: http.StatusBadRequest,
				ErrorKey: "jwt.error.missing_claim",
				Params:   []interface{}{"ContextId"},
			}
		}

		if claims.ProctorSessionID == "" {
			lg.Error().Interface("claims", claims).Msg("Missing proctorSessionId claim")
			return &models.HTTPError{
				HTTPCode: http.StatusBadRequest,
				ErrorKey: "jwt.error.missing_claim",
				Params:   []interface{}{"ProctorSessionId"},
			}
		}

		return next(c)
	}
}

func LtiContextMiddleware(next echo.HandlerFunc) echo.HandlerFunc {
	return func(c echo.Context) error {
		lg := zerolog.Ctx(c.Request().Context())

		claim, ok := c.Get("claims").(*models.Claims)
		if !ok {
			lg.Error().Msg("No claims found in request")
			return &models.HTTPError{
				HTTPCode: http.StatusBadRequest,
				ErrorKey: "jwt.error.missing_claim",
				Params:   []interface{}{"all_claims"},
			}
		}

		queryLtiCtx := c.QueryParam("context_id")
		if queryLtiCtx != "" {
			ltiCtx, err := claim.GetContext(queryLtiCtx)
			if err != nil {
				lg.Error().Err(err).Send()
				return &models.HTTPError{
					HTTPCode: http.StatusBadRequest,
					ErrorKey: "jwt.error.missing_claim",
					Params:   []interface{}{"LtiContextID"},
				}
			}
			c.Set("ltiContext", ltiCtx)
		} else {
			c.Set("ltiContext", &claim.Context)
		}

		return next(c)
	}
}
