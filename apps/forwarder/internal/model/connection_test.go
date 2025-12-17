// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

package model

import "testing"

func TestAdd(t *testing.T) {
	c := ConnectionMap{}

	c.Add("c1")
	c.Add("c2")
	if c.connections == nil {
		t.Fatalf("expected inner map to not be nil")
	}

	checkConns([]string{"c1", "c2"}, []string{}, c.connections, t)
}

func TestRemove(t *testing.T) {
	c := ConnectionMap{
		map[string]struct{}{
			"c1": {},
			"c2": {},
			"c3": {},
		},
	}

	gotLen := c.Remove("c1")
	checkConnsLen(2, gotLen, c.connections, t)
	checkConns([]string{"c2", "c3"}, []string{"c1"}, c.connections, t)

	gotLen = c.Remove("c3")
	checkConnsLen(1, gotLen, c.connections, t)
	checkConns([]string{"c2"}, []string{"c1", "c3"}, c.connections, t)

	gotLen = c.Remove("c2")
	checkConnsLen(0, gotLen, c.connections, t)
	checkConns([]string{}, []string{"c1", "c2", "c3"}, c.connections, t)
}

func TestGetConnections(t *testing.T) {
	c := ConnectionMap{
		map[string]struct{}{
			"c1": {},
			"c2": {},
			"c3": {},
		},
	}

	conns := c.GetConnections()
	if len(conns) != len(c.connections) {
		t.Errorf("addressConnections retrieved and inner map should have same length but map length='%d' and slice length='%d", len(c.connections), len(conns))
	}
	checkConns(conns, []string{}, c.connections, t)
}

func checkConnsLen(expectedLen, gotLen int, conns map[string]struct{}, t *testing.T) {
	if len(conns) != expectedLen || gotLen != len(conns) {
		t.Errorf("expected to have '%d' addressConnections but got '%d' and map has '%d'", expectedLen, gotLen, len(conns))
	}
}

func checkConns(keysToFind []string, keysNotToFind []string, conns map[string]struct{}, t *testing.T) {
	for _, conn := range keysToFind {
		if _, ok := conns[conn]; !ok {
			t.Errorf("expected to find connection='%s' in map but is not present", conn)
		}
	}

	for _, conn := range keysNotToFind {
		if _, ok := conns[conn]; ok {
			t.Errorf("expected to not connection key='%s' in map but is present", conn)
		}
	}
}
