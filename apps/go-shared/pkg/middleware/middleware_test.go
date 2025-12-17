// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

package middleware

import (
	"crypto/ecdsa"
	"crypto/elliptic"
	"crypto/rand"
	"crypto/rsa"
	"errors"
	"net/http"
	"net/http/httptest"
	"net/url"
	"testing"
	"time"

	"github.com/dgrijalva/jwt-go"
	"github.com/labstack/echo/v4"
	"github.com/oat-sa/proctoring/apps/go-shared/pkg/models"
	"github.com/reciprocity/go-jwks"
	"github.com/rs/zerolog"
	"gopkg.in/square/go-jose.v2"
)

func TestLogMiddleware_Succeeds_Always(t *testing.T) {
	e := echo.New()
	req := httptest.NewRequest(http.MethodHead, "/init", nil)
	rec := httptest.NewRecorder()
	c := e.NewContext(req, rec)

	testLevel := zerolog.Disabled
	lg := zerolog.Logger{}.Level(testLevel)
	handlerFunc := LogMiddleware(&lg)(func(c echo.Context) error { return nil })
	handlerFunc(c)

	newLg := zerolog.Ctx(c.Request().Context())
	if newLg.GetLevel() != testLevel {
		t.Fatal("expected a different log level")
	}
}

func TestCorrelationIDMiddleware_Succeeds_OnNoIdHeader(t *testing.T) {
	e := echo.New()
	req := httptest.NewRequest(http.MethodHead, "/init", nil)
	rec := httptest.NewRecorder()
	c := e.NewContext(req, rec)

	tag := "test_correlation_id_tag"
	handlerFunc := CorrelationIDMiddleware(tag)(func(c echo.Context) error { return nil })
	handlerFunc(c)

	newTag := c.Request().Context().Value(models.ContextType(tag)).(string)
	if newTag == "" {
		t.Fatal("expected a valid correlation id")
	}
}

func TestCorrelationIDMiddleware_Succeeds_OnPresentIdHeader(t *testing.T) {
	e := echo.New()
	testID := "testID"
	req := httptest.NewRequest(http.MethodHead, "/init", nil)
	req.Header.Add(echo.HeaderXRequestID, testID)
	rec := httptest.NewRecorder()
	c := e.NewContext(req, rec)

	tag := "test_correlation_id_tag"
	handlerFunc := CorrelationIDMiddleware(tag)(func(c echo.Context) error { return nil })
	handlerFunc(c)

	newTag := c.Request().Context().Value(models.ContextType(tag)).(string)
	if newTag != testID {
		t.Fatalf("expected a different correlation id: %s", newTag)
	}
	if c.Response().Header().Get(echo.HeaderXRequestID) != testID {
		t.Fatalf("expected to see correlation id in response header")
	}
}

func TestJwtClaimsValidationMiddleware_Succeeds_OnPresentClaims(t *testing.T) {
	e := echo.New()
	req := httptest.NewRequest(http.MethodHead, "/init", nil)
	rec := httptest.NewRecorder()
	c := e.NewContext(req, rec)

	ctxID := "testCtxID"
	sessionID := "testSessionID"
	claims := &models.Claims{
		Context:          models.LtiContext{ID: ctxID},
		ProctorSessionID: sessionID,
	}
	c.Set("claims", claims)

	handlerFunc := JwtClaimsValidationMiddleware(func(c echo.Context) error { return nil })
	err := handlerFunc(c)
	if err != nil {
		t.Fatalf("didn't expect an error here: %v", err)
	}
}

func TestJwtClaimsValidationMiddleware_Fails_OnNoClaimsInContext(t *testing.T) {
	e := echo.New()
	req := httptest.NewRequest(http.MethodHead, "/init", nil)
	rec := httptest.NewRecorder()
	c := e.NewContext(req, rec)

	handlerFunc := JwtClaimsValidationMiddleware(func(c echo.Context) error { return nil })
	err := handlerFunc(c)
	if err == nil {
		t.Fatalf("expected a no claims found error here")
	}
	tlErr, ok := err.(*models.HTTPError)
	if !ok {
		t.Fatalf("expected a HTTPError error here: %#v", err)
	}
	if tlErr.ErrorKey != "jwt.error.missing_claim" {
		t.Fatalf("expected a different error key: %s", tlErr.ErrorKey)
	}
}

func TestJwtClaimsValidationMiddleware_Fails_OnNoCtxIDClaim(t *testing.T) {
	e := echo.New()
	req := httptest.NewRequest(http.MethodHead, "/init", nil)
	rec := httptest.NewRecorder()
	c := e.NewContext(req, rec)

	sessionID := "testSessionID"
	claims := &models.Claims{
		ProctorSessionID: sessionID,
	}
	c.Set("claims", claims)

	handlerFunc := JwtClaimsValidationMiddleware(func(c echo.Context) error { return nil })
	err := handlerFunc(c)
	if err == nil {
		t.Fatalf("expected a no claims found error here")
	}
	tlErr, ok := err.(*models.HTTPError)
	if !ok {
		t.Fatalf("expected a HTTPError error here: %#v", err)
	}
	if tlErr.ErrorKey != "jwt.error.missing_claim" {
		t.Fatalf("expected a different error key: %s", tlErr.ErrorKey)
	}
}

func TestJwtClaimsValidationMiddleware_Fails_OnNoSessionIDClaim(t *testing.T) {
	e := echo.New()
	req := httptest.NewRequest(http.MethodHead, "/init", nil)
	rec := httptest.NewRecorder()
	c := e.NewContext(req, rec)

	ctxID := "testCtxID"
	claims := &models.Claims{
		Context: models.LtiContext{ID: ctxID},
	}
	c.Set("claims", claims)

	handlerFunc := JwtClaimsValidationMiddleware(func(c echo.Context) error { return nil })
	err := handlerFunc(c)
	if err == nil {
		t.Fatalf("expected a no claims found error here")
	}
	tlErr, ok := err.(*models.HTTPError)
	if !ok {
		t.Fatalf("expected a HTTPError error here: %#v", err)
	}
	if tlErr.ErrorKey != "jwt.error.missing_claim" {
		t.Fatalf("expected a different error key: %s", tlErr.ErrorKey)
	}
}

func TestAuthMiddleware_Succeeds_OnCorrectParamsInHeader(t *testing.T) {
	keyID := "kid1"
	key, err := rsa.GenerateKey(rand.Reader, 2048)
	if err != nil {
		t.Fatalf("didn't expect an error here: %v", err)
	}
	sourceMock := jwks.NewDummySource(&jose.JSONWebKeySet{Keys: []jose.JSONWebKey{{
		KeyID:     keyID,
		Key:       &key.PublicKey,
		Algorithm: "RS256",
		Use:       "sig",
	}}})
	cacheMock := jwks.NewMockCache()
	client := jwks.NewClient(sourceMock, cacheMock, time.Minute)

	token := jwt.NewWithClaims(jwt.SigningMethodRS256, jwt.MapClaims{"exp": time.Now().Add(time.Hour).UnixNano()})
	token.Header["kid"] = keyID
	tok, err := token.SignedString(key)
	if err != nil {
		t.Fatalf("didn't expect an error here: %v", err)
	}

	e := echo.New()
	req := httptest.NewRequest(http.MethodHead, "/init", nil)
	req.Header.Set("Authorization", "Bearer "+tok)
	rec := httptest.NewRecorder()
	c := e.NewContext(req, rec)

	handlerFunc := AuthMiddleware(client)(func(c echo.Context) error { return nil })
	err = handlerFunc(c)
	if err != nil {
		t.Fatalf("didn't expect an error here: %v", err)
	}
}

func TestAuthMiddleware_Succeeds_OnCorrectParamsInQuery(t *testing.T) {
	keyID := "kid1"
	key, err := rsa.GenerateKey(rand.Reader, 2048)
	if err != nil {
		t.Fatalf("didn't expect an error here: %v", err)
	}
	sourceMock := jwks.NewDummySource(&jose.JSONWebKeySet{Keys: []jose.JSONWebKey{{
		KeyID:     keyID,
		Key:       &key.PublicKey,
		Algorithm: "RS256",
		Use:       "sig",
	}}})
	cacheMock := jwks.NewMockCache()
	client := jwks.NewClient(sourceMock, cacheMock, time.Minute)

	token := jwt.NewWithClaims(jwt.SigningMethodRS256, jwt.MapClaims{"exp": time.Now().Add(time.Hour).UnixNano()})
	token.Header["kid"] = keyID
	tok, err := token.SignedString(key)
	if err != nil {
		t.Fatalf("didn't expect an error here: %v", err)
	}

	e := echo.New()
	req := httptest.NewRequest(http.MethodHead, "/init", nil)
	query := url.Values{}
	query.Add("accessToken", tok)
	req.URL.RawQuery = query.Encode()
	rec := httptest.NewRecorder()
	c := e.NewContext(req, rec)

	handlerFunc := AuthMiddleware(client)(func(c echo.Context) error { return nil })
	err = handlerFunc(c)
	if err != nil {
		t.Fatalf("didn't expect an error here: %v", err)
	}
}

func TestAuthMiddleware_Fails_OnNoAuthHeader(t *testing.T) {
	e := echo.New()
	req := httptest.NewRequest(http.MethodHead, "/init", nil)
	rec := httptest.NewRecorder()
	c := e.NewContext(req, rec)

	handlerFunc := AuthMiddleware(jwks.NewMockClient("test"))(func(c echo.Context) error { return nil })
	err := handlerFunc(c)
	if err == nil {
		t.Fatalf("expected an auth header error here")
	}
	tlErr, ok := err.(*models.HTTPError)
	if !ok {
		t.Fatalf("expected a HTTPError error here: %#v", err)
	}
	if tlErr.ErrorKey != "authorization.error.failed" {
		t.Fatalf("expected a different error key: %s", tlErr.ErrorKey)
	}
}

func TestAuthMiddleware_Fails_OnNonRSAAlgorithm(t *testing.T) {
	keyID := "kid1"
	key, err := ecdsa.GenerateKey(elliptic.P521(), rand.Reader)
	if err != nil {
		t.Fatalf("didn't expect an error here: %v", err)
	}

	token := jwt.NewWithClaims(jwt.SigningMethodES512, nil)
	token.Header["kid"] = keyID
	tok, err := token.SignedString(key)
	if err != nil {
		t.Fatalf("didn't expect an error here: %v", err)
	}

	e := echo.New()
	req := httptest.NewRequest(http.MethodHead, "/init", nil)
	req.Header.Set("Authorization", "Bearer "+tok)
	rec := httptest.NewRecorder()
	c := e.NewContext(req, rec)

	handlerFunc := AuthMiddleware(jwks.NewMockClient("test"))(func(c echo.Context) error { return nil })
	err = handlerFunc(c)
	if err == nil {
		t.Fatalf("expected an auth error here")
	}
	tlErr, ok := err.(*models.HTTPError)
	if !ok {
		t.Fatalf("expected a HTTPError error here: %#v", err)
	}
	if tlErr.ErrorKey != "authorization.error.failed" {
		t.Fatalf("expected a different error key: %s", tlErr.ErrorKey)
	}
}

func TestAuthMiddleware_Fails_OnBrokenToken(t *testing.T) {
	e := echo.New()
	req := httptest.NewRequest(http.MethodHead, "/init", nil)
	req.Header.Set("Authorization", "Bearer "+"test broken token")
	rec := httptest.NewRecorder()
	c := e.NewContext(req, rec)

	handlerFunc := AuthMiddleware(jwks.NewMockClient("test"))(func(c echo.Context) error { return nil })
	err := handlerFunc(c)
	if err == nil {
		t.Fatalf("expected an auth error here")
	}
	tlErr, ok := err.(*models.HTTPError)
	if !ok {
		t.Fatalf("expected a HTTPError error here: %#v", err)
	}
	if tlErr.ErrorKey != "authorization.error.failed" {
		t.Fatalf("expected a different error key: %s", tlErr.ErrorKey)
	}
}

func TestAuthMiddleware_Fails_OnNoSignatureKey(t *testing.T) {
	keyID := "kid1"
	key, err := rsa.GenerateKey(rand.Reader, 2048)
	if err != nil {
		t.Fatalf("didn't expect an error here: %v", err)
	}
	sourceMock := jwks.NewDummySource(&jose.JSONWebKeySet{})
	cacheMock := jwks.NewMockCache()
	client := jwks.NewClient(sourceMock, cacheMock, time.Minute)

	token := jwt.NewWithClaims(jwt.SigningMethodRS256, jwt.MapClaims{"exp": time.Now().Add(time.Hour).UnixNano()})
	token.Header["kid"] = keyID
	tok, err := token.SignedString(key)
	if err != nil {
		t.Fatalf("didn't expect an error here: %v", err)
	}

	e := echo.New()
	req := httptest.NewRequest(http.MethodHead, "/init", nil)
	req.Header.Set("Authorization", "Bearer "+tok)
	rec := httptest.NewRecorder()
	c := e.NewContext(req, rec)

	handlerFunc := AuthMiddleware(client)(func(c echo.Context) error { return nil })
	err = handlerFunc(c)
	if err == nil {
		t.Fatalf("expected an auth error here")
	}
	tlErr, ok := err.(*models.HTTPError)
	if !ok {
		t.Fatalf("expected a HTTPError error here: %#v", err)
	}
	if tlErr.ErrorKey != "authorization.error.failed" {
		t.Fatalf("expected a different error key: %s", tlErr.ErrorKey)
	}
}

func TestAuthMiddleware_Fails_OnBrokenClaims(t *testing.T) {
	keyID := "kid1"
	key, err := rsa.GenerateKey(rand.Reader, 2048)
	if err != nil {
		t.Fatalf("didn't expect an error here: %v", err)
	}
	sourceMock := jwks.NewDummySource(&jose.JSONWebKeySet{Keys: []jose.JSONWebKey{{
		KeyID:     keyID,
		Key:       &key.PublicKey,
		Algorithm: "RS256",
		Use:       "sig",
	}}})
	cacheMock := jwks.NewMockCache()
	client := jwks.NewClient(sourceMock, cacheMock, time.Minute)

	token := jwt.NewWithClaims(jwt.SigningMethodRS256, jwt.MapClaims{"exp": time.Now().Add(time.Hour)}) // no .UnixNano()
	token.Header["kid"] = keyID
	tok, err := token.SignedString(key)
	if err != nil {
		t.Fatalf("didn't expect an error here: %v", err)
	}

	e := echo.New()
	req := httptest.NewRequest(http.MethodHead, "/init", nil)
	req.Header.Set("Authorization", "Bearer "+tok)
	rec := httptest.NewRecorder()
	c := e.NewContext(req, rec)

	handlerFunc := AuthMiddleware(client)(func(c echo.Context) error { return nil })
	err = handlerFunc(c)
	if err == nil {
		t.Fatalf("expected an auth error here")
	}
	tlErr, ok := err.(*models.HTTPError)
	if !ok {
		t.Fatalf("expected a HTTPError error here: %#v", err)
	}
	if tlErr.ErrorKey != "authorization.error.failed" {
		t.Fatalf("expected a different error key: %s", tlErr.ErrorKey)
	}
}

func TestAuthMiddleware_Fails_OnExpiredToken(t *testing.T) {
	keyID := "kid1"
	key, err := rsa.GenerateKey(rand.Reader, 2048)
	if err != nil {
		t.Fatalf("didn't expect an error here: %v", err)
	}
	sourceMock := jwks.NewDummySource(&jose.JSONWebKeySet{Keys: []jose.JSONWebKey{{
		KeyID:     keyID,
		Key:       &key.PublicKey,
		Algorithm: "RS256",
		Use:       "sig",
	}}})
	cacheMock := jwks.NewMockCache()
	client := jwks.NewClient(sourceMock, cacheMock, time.Minute)

	token := jwt.NewWithClaims(jwt.SigningMethodRS256, jwt.MapClaims{}) // no exp claim triggers the error
	token.Header["kid"] = keyID
	tok, err := token.SignedString(key)
	if err != nil {
		t.Fatalf("didn't expect an error here: %v", err)
	}

	e := echo.New()
	req := httptest.NewRequest(http.MethodHead, "/init", nil)
	req.Header.Set("Authorization", "Bearer "+tok)
	rec := httptest.NewRecorder()
	c := e.NewContext(req, rec)

	handlerFunc := AuthMiddleware(client)(func(c echo.Context) error { return nil })
	err = handlerFunc(c)
	if err == nil {
		t.Fatalf("expected an auth error here")
	}
	tlErr, ok := err.(*models.HTTPError)
	if !ok {
		t.Fatalf("expected a HTTPError error here: %#v", err)
	}
	if tlErr.ErrorKey != "authorization.error.expired" {
		t.Fatalf("expected a different error key: %s", tlErr.ErrorKey)
	}
}

func TestLtiContextValidationMiddleware_Succeeds_OnCorrectParams(t *testing.T) {
	testCtxID := "testCtxID"

	e := echo.New()
	req := httptest.NewRequest(http.MethodHead, "/init", nil)
	query := url.Values{}
	query.Add("context_id", testCtxID)
	req.URL.RawQuery = query.Encode()
	rec := httptest.NewRecorder()
	c := e.NewContext(req, rec)

	ctxID := "testCtxID"
	sessionID := "testSessionID"
	claims := &models.Claims{
		Context:          models.LtiContext{ID: ctxID},
		ProctorSessionID: sessionID,
	}
	c.Set("claims", claims)

	handlerFunc := LtiContextMiddleware(func(c echo.Context) error {
		ctx := c.Get("ltiContext")
		castCtx, ok := ctx.(*models.LtiContext)
		if !ok || castCtx.ID != ctxID {
			return errors.New("ltiContext not found")
		}
		return nil
	})
	err := handlerFunc(c)
	if err != nil {
		t.Fatal(err)
	}
}

func TestLtiContextValidationMiddleware_Succeeds_OnNoContextID(t *testing.T) {
	e := echo.New()
	req := httptest.NewRequest(http.MethodHead, "/init", nil)
	rec := httptest.NewRecorder()
	c := e.NewContext(req, rec)

	ctxID := "testCtxID"
	claims := &models.Claims{Context: models.LtiContext{ID: ctxID}}
	c.Set("claims", claims)

	handlerFunc := LtiContextMiddleware(func(c echo.Context) error {
		ctx := c.Get("ltiContext")
		castCtx, ok := ctx.(*models.LtiContext)
		if !ok || castCtx.ID != ctxID {
			return errors.New("ltiContext not found")
		}
		return nil
	})
	err := handlerFunc(c)
	if err != nil {
		t.Fatal(err)
	}
}

func TestLtiContextValidationMiddleware_Fails_OnNoClaims(t *testing.T) {
	testCtxID := "testCtxID"

	e := echo.New()
	req := httptest.NewRequest(http.MethodHead, "/init", nil)
	query := url.Values{}
	query.Add("context_id", testCtxID)
	rec := httptest.NewRecorder()
	c := e.NewContext(req, rec)

	handlerFunc := LtiContextMiddleware(func(c echo.Context) error { return nil })
	err := handlerFunc(c)
	if err == nil {
		t.Fatal("expected an error here")
	}

	castErr, ok := err.(*models.HTTPError)
	if !ok || castErr.HTTPCode != http.StatusBadRequest {
		t.Fatal("expected a HTTPError error with 400 status")
	}
}

func TestLtiContextValidationMiddleware_Fails_OnBadClaims(t *testing.T) {
	testCtxID := "testCtxID"

	e := echo.New()
	req := httptest.NewRequest(http.MethodHead, "/init", nil)
	query := url.Values{}
	query.Add("context_id", testCtxID)
	req.URL.RawQuery = query.Encode()
	rec := httptest.NewRecorder()
	c := e.NewContext(req, rec)

	claims := &models.Claims{}
	c.Set("claims", claims)

	handlerFunc := LtiContextMiddleware(func(c echo.Context) error { return nil })
	err := handlerFunc(c)
	if err == nil {
		t.Fatal("expected an error here")
	}

	castErr, ok := err.(*models.HTTPError)
	if !ok || castErr.HTTPCode != http.StatusBadRequest {
		t.Fatal("expected a HTTPError error with 400 status")
	}
}
