// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

package model

import "testing"

func TestAddConnection(t *testing.T) {
	a := Addresses{}
	a.AddConnection("a1", "c1")
	a.AddConnection("a1", "c2")
	a.AddConnection("a2", "c3")

	expect := map[string][]string{
		"a1": {
			"c1",
			"c2",
		},
		"a2": {
			"c3",
		},
	}

	if a.addressConnections == nil {
		t.Fatalf("expected inner map to not be nil")
	}

	checkAddresses(expect, nil, a.addressConnections, t)
}

func TestRemoveConnection(t *testing.T) {
	a := Addresses{
		addressConnections: map[string]*ConnectionMap{
			"a1": {
				connections: map[string]struct{}{
					"c1": {},
					"c2": {},
				},
			},
			"a2": {
				connections: map[string]struct{}{
					"c3": {},
				},
			},
		},
	}

	gotLen := a.RemoveConnection("a1", "c1")
	checkAddressesLen(2, gotLen, a.addressConnections, t)
	checkAddresses(
		map[string][]string{
			"a1": {
				"c2",
			},
		},
		map[string][]string{
			"a1": {
				"c1",
			},
			"a3": {},
		},
		a.addressConnections, t)

	gotLen = a.RemoveConnection("a2", "c3")
	checkAddressesLen(1, gotLen, a.addressConnections, t)
	checkAddresses(
		map[string][]string{
			"a1": {
				"c2",
			},
		},
		map[string][]string{
			"a1": {
				"c1",
			},
			"a3": {},
		},
		a.addressConnections, t)

	gotLen = a.RemoveConnection("a1", "c2")
	checkAddressesLen(0, gotLen, a.addressConnections, t)
	checkAddresses(
		nil,
		map[string][]string{
			"a1": {
				"c1",
				"c2",
			},
			"a3": {},
		},
		a.addressConnections, t)
}

func TestGetAddressConnections(t *testing.T) {
	a := Addresses{
		addressConnections: map[string]*ConnectionMap{
			"a1": {
				connections: map[string]struct{}{
					"c1": {},
					"c2": {},
				},
			},
			"a2": {
				connections: map[string]struct{}{
					"c3": {},
				},
			},
		},
	}

	checkConns(a.GetAddressConnections("a1"), nil, a.addressConnections["a1"].connections, t)
	checkConns(a.GetAddressConnections("a2"), nil, a.addressConnections["a2"].connections, t)
}

func TestGetAddresses(t *testing.T) {
	a := Addresses{
		addressConnections: map[string]*ConnectionMap{
			"a1": {
				connections: map[string]struct{}{
					"c1": {},
					"c2": {},
				},
			},
			"a2": {
				connections: map[string]struct{}{
					"c3": {},
				},
			},
		},
	}

	addrs := a.GetAddresses()
	for _, addr := range addrs {
		if _, ok := a.addressConnections[addr]; !ok {
			t.Errorf("expected to find address='%s' in map but is not present", addr)
		}
	}
}

func checkAddressesLen(expectedLen, gotLen int, addresses map[string]*ConnectionMap, t *testing.T) {
	if len(addresses) != expectedLen || gotLen != len(addresses) {
		t.Errorf("expected to have '%d' addressConnections but got '%d' and map has '%d'", expectedLen, gotLen, len(addresses))
	}
}

func checkAddresses(keysToFind map[string][]string, keysNotToFind map[string][]string, addresses map[string]*ConnectionMap, t *testing.T) {
	for expectAddr, expectAddrConns := range keysToFind {
		conns, ok := addresses[expectAddr]
		if !ok {
			t.Errorf("expected to find address='%s' in map but is not present", expectAddr)
		}

		for _, conn := range expectAddrConns {
			if _, ok := conns.connections[conn]; !ok {
				t.Errorf("expected to find connection='%s' inside address='%s' but is not present", conn, expectAddr)
			}
		}
	}

	for expectAddr, expectAddrConns := range keysNotToFind {
		conns, ok := addresses[expectAddr]
		if ok {
			if len(conns.connections) > 0 {
				for _, conn := range expectAddrConns {
					if _, ok := conns.connections[conn]; ok {
						t.Errorf("expected not to find connection='%s' inside address='%s' but is present", conn, expectAddr)
					}
				}
			} else {
				t.Errorf("expected not to find address='%s' in map but is present", expectAddr)
			}
		}
	}
}
