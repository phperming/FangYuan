package ordersvc

import (
	"regexp"
	"strings"
)

var (
	reWaDash = regexp.MustCompile(`\d\d\d-\d\d\d`)
	reDigit6 = regexp.MustCompile(`\d{6}`)
	reDigit5 = regexp.MustCompile(`\d{5}`)
)

// MatchCode 通过正则匹配获取验证码（对齐原 BaseService::matchCode）
func MatchCode(productID int, codeMsg string) string {
	if codeMsg == "" {
		return ""
	}
	code := pregMatchCode(productID, codeMsg)
	if code == "" {
		// 去掉空格、去掉-，再跑一次
		codeMsg = strings.ReplaceAll(codeMsg, " ", "")
		codeMsg = strings.ReplaceAll(codeMsg, "-", "")
		code = pregMatchCode(productID, codeMsg)
	}
	return code
}

// pregMatchCode 按产品类型提取验证码
func pregMatchCode(productID int, codeMsg string) string {
	switch {
	case productID == 1 || productID == 2 || productID == 151 || productID == 1865:
		// wa
		if m := reWaDash.FindString(codeMsg); m != "" {
			return m
		}
		return reDigit6.FindString(codeMsg)
	case productID == 4 || productID == 5 || productID == 152 || productID == 153:
		// tg
		return reDigit5.FindString(codeMsg)
	default:
		return reDigit6.FindString(codeMsg)
	}
}
