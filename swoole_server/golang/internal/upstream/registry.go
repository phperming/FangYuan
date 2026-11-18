package upstream

// BuiltinProviders 内置 18 个资源方实现，key 为 source_type
func BuiltinProviders(c *Client) map[int]Provider {
	return map[int]Provider{
		1:  NewSource1(c),
		2:  NewSource2(c),
		3:  NewSource3(c),
		4:  NewSource4(c),
		5:  NewSource5(c),
		6:  NewSource6(c),
		7:  NewSource7(c),
		8:  NewSource8(c),
		9:  NewSource9(c),
		10: NewSource10(c),
		11: NewSource11(c),
		12: NewSource12(c),
		13: NewSource13(c),
		14: NewSource14(c),
		15: NewSource15(c),
		16: NewSource16(c),
		17: NewSource17(c),
		18: NewSource18(c),
	}
}
