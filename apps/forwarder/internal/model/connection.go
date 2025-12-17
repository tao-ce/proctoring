// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

package model

type ConnectionMap struct {
	connections map[string]struct{}
}

func (c *ConnectionMap) Add(id string) {
	if c.connections == nil {
		c.connections = make(map[string]struct{})
	}

	c.connections[id] = struct{}{}
}

func (c *ConnectionMap) Remove(id string) int {
	if c == nil || c.connections == nil {
		return 0
	}

	delete(c.connections, id)
	return len(c.connections)
}

func (c ConnectionMap) GetConnections() []string {
	conns := make([]string, 0, len(c.connections))
	for conn := range c.connections {
		conns = append(conns, conn)
	}

	return conns
}
