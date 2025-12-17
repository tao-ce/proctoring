// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

package config

import (
	"context"
	"os"
	"strconv"
	"testing"
)

func setCorrectRequiredEnv() {
	_ = os.Setenv("ROUTE_PREFIX", "routePrefix")

	_ = os.Setenv("PUBSUB_PROJECT_ID", "psProjectId")
	_ = os.Setenv("PUBSUB_SUBSCRIPTION", "psSubscription")
}

func unsetRequiredEnv() {
	_ = os.Unsetenv("ROUTE_PREFIX")

	_ = os.Unsetenv("PUBSUB_PROJECT_ID")
	_ = os.Unsetenv("PUBSUB_SUBSCRIPTION")
}

func TestNew_ReadsRequiredValues_OnPresentEnvs(t *testing.T) {
	unsetRequiredEnv()
	setCorrectRequiredEnv()

	_ = New(context.Background())
}

func TestNew_Fails_OnMissingRequiredEnvs(t *testing.T) {
	unsetRequiredEnv()

	cases := map[string]func(){
		"noRoutePrefix": func() {

			_ = os.Setenv("PUBSUB_PROJECT_ID", "psProjectId")
			_ = os.Setenv("PUBSUB_SUBSCRIPTION", "psSubscription")
		},
		"noEtcdHost": func() {
			_ = os.Setenv("PUBSUB_PROJECT_ID", "psProjectId")
			_ = os.Setenv("PUBSUB_SUBSCRIPTION", "psSubscription")
		},
		"noEtcdPort": func() {
			_ = os.Setenv("ROUTE_PREFIX", "routePrefix")
			_ = os.Setenv("ETCD_HOST", "etcdHost")

			_ = os.Setenv("PUBSUB_PROJECT_ID", "psProjectId")
			_ = os.Setenv("PUBSUB_SUBSCRIPTION", "psSubscription")
		},
		"noPubsubProjectId": func() {
			_ = os.Setenv("ROUTE_PREFIX", "routePrefix")

			_ = os.Setenv("PUBSUB_SUBSCRIPTION", "psSubscription")
		},
		"noPubsubSubscription": func() {
			_ = os.Setenv("ROUTE_PREFIX", "routePrefix")

			_ = os.Setenv("PUBSUB_PROJECT_ID", "psProjectId")
		},
	}

	for testCase, setup := range cases {
		setup()
		func() {
			defer func() {
				if r := recover(); r == nil {
					t.Fatalf("%s test case failed: expected a panic to occur", testCase)
				}
			}()
			New(context.Background())
		}()
		unsetRequiredEnv()
	}
}

func TestNew_ReadsOptionalValues_OnPresentEnv(t *testing.T) {
	cases := []struct {
		env   string
		val   string
		check func(env, val string, cfg *Config)
	}{
		{env: "LOG_LEVEL", val: "223", check: func(env, val string, cfg *Config) {
			if strconv.Itoa(cfg.ServiceConfig.LogLevel) != val {
				t.Fatalf("expected %s to be %s but got %d", env, val, cfg.ServiceConfig.LogLevel)
			}
		}},
		{env: "SERVER_PORT", val: "testPort", check: func(env, val string, cfg *Config) {
			if cfg.ServiceConfig.Port != val {
				t.Fatalf("expected %s to be %s but got %s", env, val, cfg.ServiceConfig.Port)
			}
		}},
		{env: "NUM_WORKERS", val: "3", check: func(env, val string, cfg *Config) {
			if strconv.Itoa(cfg.ServiceConfig.Workers) != val {
				t.Fatalf("expected %s to be %s but got %d", env, val, cfg.ServiceConfig.Workers)
			}
		}},
		{env: "QUEUE_SIZE", val: "3", check: func(env, val string, cfg *Config) {
			if strconv.Itoa(cfg.ServiceConfig.QueueSize) != val {
				t.Fatalf("expected %s to be %s but got %d", env, val, cfg.ServiceConfig.QueueSize)
			}
		}},

		{env: "PUBSUB_QUEUE_SIZE", val: "3", check: func(env, val string, cfg *Config) {
			if strconv.Itoa(cfg.PubsubConfig.QueueSize) != val {
				t.Fatalf("expected %s to be %s but got %d", env, val, cfg.PubsubConfig.QueueSize)
			}
		}},

		{env: "GRPC_PING_PERIOD", val: "52s", check: func(env, val string, cfg *Config) {
			if cfg.GRPCConfig.KeepAlive.PingPeriod.String() != val {
				t.Fatalf("expected %s to be %s but got %s", env, val, cfg.GRPCConfig.KeepAlive.PingPeriod)
			}
		}},
		{env: "GRPC_TIMEOUT", val: "52s", check: func(env, val string, cfg *Config) {
			if cfg.GRPCConfig.KeepAlive.Timeout.String() != val {
				t.Fatalf("expected %s to be %s but got %s", env, val, cfg.GRPCConfig.KeepAlive.Timeout)
			}
		}},
		{env: "GRPC_PERMIT_WITHOUT_STREAM", val: "true", check: func(env, val string, cfg *Config) {
			if strconv.FormatBool(cfg.GRPCConfig.KeepAlive.PermitWithoutStream) != val {
				t.Fatalf("expected %s to be %s but got %v", env, val, cfg.GRPCConfig.KeepAlive.PermitWithoutStream)
			}
		}},
	}

	setup := func(env, val string) {
		setCorrectRequiredEnv()
		os.Setenv(env, val)
	}

	for _, testCase := range cases {
		setup(testCase.env, testCase.val)
		cfg := New(context.Background())
		testCase.check(testCase.env, testCase.val, cfg)
	}
}
