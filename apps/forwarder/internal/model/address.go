// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

package model

type Addresses struct {
	addressConnections map[string]*ConnectionMap
}

func (a *Addresses) AddConnection(address, id string) {
	if a.addressConnections == nil {
		a.addressConnections = make(map[string]*ConnectionMap)
	}

	if _, ok := a.addressConnections[address]; !ok {
		a.addressConnections[address] = &ConnectionMap{}
	}

	a.addressConnections[address].Add(id)
}

func (a *Addresses) RemoveConnection(address, id string) int {
	if a == nil || a.addressConnections == nil {
		return 0
	}

	if a.addressConnections[address].Remove(id) == 0 {
		delete(a.addressConnections, address)
	}

	return len(a.addressConnections)
}

func (a Addresses) GetAddressConnections(address string) []string {
	return a.addressConnections[address].GetConnections()
}

func (a Addresses) GetAddresses() []string {
	addresses := make([]string, 0, len(a.addressConnections))
	for address := range a.addressConnections {
		addresses = append(addresses, address)
	}

	return addresses
}
