// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

package middleware

import (
	"context"

	"github.com/google/uuid"
	"github.com/rs/zerolog"
	"google.golang.org/grpc"
	"google.golang.org/grpc/metadata"
)

type ctxKey string

const (
	xRequestID       = "x-request-id"
	correlationIDTag = "correlation_id"
	methodTag        = "method"
	requestTag       = "request"
)

func ZerologClientInterceptor(log *zerolog.Logger) func(
	ctx context.Context,
	method string,
	req,
	reply interface{},
	cc *grpc.ClientConn,
	invoker grpc.UnaryInvoker,
	opts ...grpc.CallOption) error {
	return func(
		ctx context.Context,
		method string,
		req, reply interface{},
		cc *grpc.ClientConn,
		invoker grpc.UnaryInvoker,
		opts ...grpc.CallOption) error {
		correlationID := ctx.Value(ctxKey(correlationIDTag)).(string)
		updatedLog := log.With().
			Str(correlationIDTag, correlationID).
			Str(methodTag, method).
			Interface(requestTag, req).
			Logger()
		logCtx := updatedLog.WithContext(ctx)
		updatedLog.Debug().Msg("sending request")

		return invoker(logCtx, method, req, reply, cc, opts...)
	}
}

func CorrelationID(
	ctx context.Context,
	method string,
	req, reply interface{},
	cc *grpc.ClientConn,
	invoker grpc.UnaryInvoker,
	opts ...grpc.CallOption) error {
	if id, ok := ctx.Value(correlationIDTag).(string); !ok || id == "" {
		correlationID := uuid.New().String()
		ctx = metadata.NewOutgoingContext(
			context.WithValue(ctx, ctxKey(correlationIDTag), correlationID),
			metadata.Pairs(xRequestID, correlationID),
		)
	}

	return invoker(ctx, method, req, reply, cc, opts...)
}
