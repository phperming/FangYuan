// Package poller 验证码轮询引擎：Go 协程并发请求资源方获取验证码
package poller

import (
	"encoding/json"
	"fmt"
	"strconv"
	"strings"

	"snowflake-sms/internal/model"
	"snowflake-sms/internal/provider"
	"snowflake-sms/internal/service/ordersvc"
)

// FetchResult 拉取验证码结果
type FetchResult struct {
	Vcode string
	Imsi  string
	OK    bool
	Err   string
	Raw   string // 资源方接口原始返回（渠道开启取码日志时写入文件）
	Req   string // 实际请求 URL（不含密钥；目前仅资源方18记录，排查参数错误如 a=1002 用）
}

// fetchErr 组装拉取失败原因：err 非空返回请求错误，否则返回业务码异常及实际值
func fetchErr(err error, res map[string]interface{}, keys ...string) string {
	if err != nil {
		return "请求失败: " + err.Error()
	}
	if len(keys) == 0 {
		return "业务码异常"
	}
	return fmt.Sprintf("业务码异常: %s=%s", keys[len(keys)-1], mapStr(res, keys...))
}

// jsonStr map 序列化为紧凑 JSON（取码响应日志用）
func jsonStr(m map[string]interface{}) string {
	if m == nil {
		return ""
	}
	bs, err := json.Marshal(m)
	if err != nil {
		return ""
	}
	return string(bs)
}

// truncStr 按 rune 截断，防止超长内容写爆日志
func truncStr(s string, n int) string {
	runes := []rune(s)
	if len(runes) > n {
		return string(runes[:n])
	}
	return s
}

// mapStr 从 map[string]interface{} 取字符串（容错各种数字类型）
func mapStr(m map[string]interface{}, keys ...string) string {
	if m == nil {
		return ""
	}
	cur := interface{}(m)
	for _, k := range keys {
		mm, ok := cur.(map[string]interface{})
		if !ok {
			return ""
		}
		cur, ok = mm[k]
		if !ok || cur == nil {
			return ""
		}
	}
	switch t := cur.(type) {
	case string:
		return t
	case float64:
		// 去掉小数部分
		if t == float64(int64(t)) {
			return itoa64(int64(t))
		}
		return ftoa(t)
	}
	return ""
}

// mapInt 从 map 取 int
// 容错字符串数字：部分资源方把业务码序列化成 JSON 字符串（如 {"a":"1001"}），
// PHP 松散比较 "1001"==1001 成立，移植到 Go 若不解析字符串会把来码误判为业务码异常丢弃
func mapInt(m map[string]interface{}, keys ...string) int {
	if m == nil {
		return -1
	}
	cur := interface{}(m)
	for _, k := range keys {
		mm, ok := cur.(map[string]interface{})
		if !ok {
			return -1
		}
		cur, ok = mm[k]
		if !ok || cur == nil {
			return -1
		}
	}
	switch t := cur.(type) {
	case float64:
		return int(t)
	case int:
		return t
	case bool:
		if t {
			return 1
		}
		return 0
	case string:
		s := strings.TrimSpace(t)
		if s == "" {
			return -1
		}
		if n, err := strconv.Atoi(s); err == nil {
			return n
		}
		if f, err := strconv.ParseFloat(s, 64); err == nil {
			return int(f)
		}
		return -1
	}
	return -1
}

// codesFirst 取 codes 数组第一个元素
func codesFirst(m map[string]interface{}, key string) map[string]interface{} {
	codes, ok := m["codes"].([]interface{})
	if !ok || len(codes) == 0 {
		return nil
	}
	first, ok := codes[0].(map[string]interface{})
	if !ok {
		return nil
	}
	if key == "" {
		return first
	}
	return map[string]interface{}{key: first[key]}
}

// itoa64 / ftoa 小工具
func itoa64(v int64) string {
	if v == 0 {
		return "0"
	}
	neg := v < 0
	if neg {
		v = -v
	}
	var b [24]byte
	p := len(b)
	for v > 0 {
		p--
		b[p] = byte('0' + v%10)
		v /= 10
	}
	if neg {
		p--
		b[p] = '-'
	}
	return string(b[p:])
}

func ftoa(f float64) string {
	return strings.TrimRight(strings.TrimRight(ftoa6(f), "0"), ".")
}

func ftoa6(f float64) string {
	// 简单实现：整数部分+6位小数
	i := int64(f)
	frac := f - float64(i)
	if frac < 0 {
		frac = -frac
	}
	fracPart := int64(frac * 1e6)
	s := itoa64(i)
	if fracPart == 0 {
		return s
	}
	digits := itoa64(fracPart)
	for len(digits) < 6 {
		digits = "0" + digits
	}
	return s + "." + digits
}

// chOf 组装 provider.Channel
func chOf(cfg map[int]model.ChannelConfig, channelID int) provider.Channel {
	c, ok := cfg[channelID]
	if !ok {
		return provider.Channel{}
	}
	return provider.Channel{Channel: c.Channel, SecretKey: c.SecretKey, CurlIP: c.CurlIP}
}

// FetchCode 按资源方拉取订单验证码（对齐原 SwoolePollingPhoneCodeService::settleOrder 中各资源方分支）
// productMap: product_id -> Product，用于资源方 3/14/16 的 act 映射
func FetchCode(order *model.Order, cfg map[int]model.ChannelConfig, productMap map[int]model.Product) FetchResult {
	ch := chOf(cfg, order.ChannelID)
	st := order.SourceType

	// 渠道配置缺失（被禁用/删除/未同步）时凭据为零值，请求资源方必然失败
	// （如资源方18 id 为空报 a=1002 参数错误），不再发无效请求，直接返回可读原因
	if ch.Channel == "" && ch.SecretKey == "" {
		return FetchResult{Err: fmt.Sprintf("渠道配置缺失或已禁用: channel_id=%d", order.ChannelID)}
	}

	extractMatch := func(vcode string) string {
		if vcode != "" {
			return ordersvc.MatchCode(order.ProductID, vcode)
		}
		return ""
	}

	switch st {
	case 1: // 资源方一
		res, err := provider.ApiOne{}.Code(map[string]interface{}{"taskid": order.SourceTaskID}, ch)
		if err != nil || mapInt(res, "code") != 0 {
			return FetchResult{Err: fetchErr(err, res, "code"), Raw: jsonStr(res)}
		}
		return FetchResult{Vcode: mapStr(res, "vcode"), OK: mapStr(res, "vcode") != "", Raw: jsonStr(res)}

	case 2: // 资源方二
		res, err := provider.ApiTwo{}.SmsInfo(map[string]interface{}{"orderId": order.SourceTaskID}, ch)
		if err != nil {
			return FetchResult{Err: fetchErr(err, nil), Raw: jsonStr(res)}
		}
		code := mapInt(res, "code")
		if code == 1001 {
			code = 0
		}
		if code != 0 {
			return FetchResult{Err: fetchErr(nil, res, "code"), Raw: jsonStr(res)}
		}
		vcode := mapStr(res, "data", "code")
		return FetchResult{Vcode: vcode, OK: vcode != "", Raw: jsonStr(res)}

	case 3, 4, 11: // 资源方三/四/十一：codes[0] 结构
		var api interface {
			Code(map[string]interface{}, provider.Channel) (map[string]interface{}, error)
		}
		switch st {
		case 3:
			api = provider.ApiThree{}
		case 4:
			api = provider.ApiFour{}
		case 11:
			api = provider.ApiEleven{}
		}
		param := map[string]interface{}{
			"taskIds": []map[string]interface{}{{"taskId": order.SourceTaskID}},
		}
		if st == 11 {
			param["abbr"] = order.CountryCode
		}
		res, err := api.Code(param, ch)
		if err != nil || mapInt(res, "status") != 1 && mapInt(res, "status") != 0 {
			// PHP 只判断取到的 vcode，status 非强制；保持宽松
			if err != nil {
				return FetchResult{Err: fetchErr(err, nil), Raw: jsonStr(res)}
			}
		}
		first := codesFirst(res, "")
		vcode := mapStr(first, "code")
		imsi := mapStr(first, "imsi")
		vcode = extractMatch(vcode)
		return FetchResult{Vcode: vcode, Imsi: imsi, OK: vcode != "", Raw: jsonStr(res)}

	case 5: // 资源方五
		res, err := provider.ApiFive{}.GetCode(map[string]interface{}{"orderNo": order.SourceTaskID}, ch)
		if err != nil || mapInt(res, "status") != 200 {
			return FetchResult{Err: fetchErr(err, res, "status"), Raw: jsonStr(res)}
		}
		vcode := mapStr(res, "code")
		return FetchResult{Vcode: vcode, OK: vcode != "", Raw: jsonStr(res)}

	case 6, 7: // 资源方六/七：纯文本 "STATUS_OK:vcode"
		var raw string
		var err error
		if st == 6 {
			raw, err = provider.ApiSix{}.GetStatus(map[string]interface{}{"orderId": order.SourceTaskID}, ch)
		} else {
			raw, err = provider.ApiSeven{}.GetStatus(map[string]interface{}{"orderId": order.SourceTaskID}, ch)
		}
		if err != nil {
			return FetchResult{Err: fetchErr(err, nil)}
		}
		parts := strings.SplitN(raw, ":", 2)
		if len(parts) == 2 && parts[0] == "STATUS_OK" {
			return FetchResult{Vcode: parts[1], OK: parts[1] != "", Raw: truncStr(raw, 500)}
		}
		return FetchResult{Err: "状态非STATUS_OK: " + truncStr(raw, 100), Raw: truncStr(raw, 500)}

	case 8: // 资源方八
		res, err := provider.ApiEight{}.GetCode(map[string]interface{}{"orderNo": order.SourceTaskID}, ch)
		if err != nil || mapInt(res, "status") != 200 {
			return FetchResult{Err: fetchErr(err, res, "status"), Raw: jsonStr(res)}
		}
		vcode := mapStr(res, "code")
		return FetchResult{Vcode: vcode, OK: vcode != "", Raw: jsonStr(res)}

	case 9: // 资源方九
		res, err := provider.ApiNine{}.Code(map[string]interface{}{"c": order.SourceTaskID}, ch)
		if err != nil || mapInt(res, "a") != 100 {
			return FetchResult{Err: fetchErr(err, res, "a"), Raw: jsonStr(res)}
		}
		vcode := mapStr(res, "d")
		return FetchResult{Vcode: vcode, OK: vcode != "", Raw: jsonStr(res)}

	case 10: // 资源方十
		res, err := provider.ApiTen{}.Code(map[string]interface{}{"o": order.SourceTaskID}, ch)
		if err != nil || mapInt(res, "a") != 0 {
			return FetchResult{Err: fetchErr(err, res, "a"), Raw: jsonStr(res)}
		}
		vcode := mapStr(res, "d")
		return FetchResult{Vcode: vcode, OK: vcode != "", Raw: jsonStr(res)}

	case 12: // 资源方十二
		res, err := provider.ApiTwelve{}.Code(map[string]interface{}{"task_id": order.SourceTaskID}, ch)
		if err != nil || mapInt(res, "Code") != 0 {
			return FetchResult{Err: fetchErr(err, res, "Code"), Raw: jsonStr(res)}
		}
		vcode := mapStr(res, "Data", "phone_code")
		return FetchResult{Vcode: vcode, OK: vcode != "", Raw: jsonStr(res)}

	case 13: // 资源方十三
		res, err := provider.ApiThirteen{}.Code(map[string]interface{}{"taskId": order.SourceTaskID}, ch)
		if err != nil || mapInt(res, "success") != 1 {
			return FetchResult{Err: fetchErr(err, res, "success"), Raw: jsonStr(res)}
		}
		vcode := mapStr(res, "data", "code")
		return FetchResult{Vcode: vcode, OK: vcode != "", Raw: jsonStr(res)}

	case 14: // 资源方十四
		act := ""
		if p, ok := productMap[order.ProductID]; ok {
			act = p.P14
		}
		res, err := provider.ApiFourteen{}.Code(map[string]interface{}{"act": act, "num": order.Phone}, ch)
		if err != nil || mapInt(res, "code") != 1 {
			return FetchResult{Err: fetchErr(err, res, "code"), Raw: jsonStr(res)}
		}
		vcode := mapStr(res, "data", "rcode")
		return FetchResult{Vcode: vcode, OK: vcode != "", Raw: jsonStr(res)}

	case 15: // 资源方十五
		res, err := provider.ApiFiveteen{}.Code(map[string]interface{}{"o": order.SourceTaskID}, ch)
		if err != nil || mapInt(res, "a") != 0 {
			return FetchResult{Err: fetchErr(err, res, "a"), Raw: jsonStr(res)}
		}
		vcode := mapStr(res, "d")
		return FetchResult{Vcode: vcode, OK: vcode != "", Raw: jsonStr(res)}

	case 16: // 资源方十六
		act := ""
		if p, ok := productMap[order.ProductID]; ok {
			act = p.P16
		}
		res, err := provider.ApiSixteen{}.GetCode(map[string]interface{}{"pid": act, "pn": order.Phone}, ch)
		if err != nil || mapInt(res, "code") != 200 {
			return FetchResult{Err: fetchErr(err, res, "code"), Raw: jsonStr(res)}
		}
		vcode := mapStr(res, "data")
		return FetchResult{Vcode: vcode, OK: vcode != "", Raw: jsonStr(res)}

	case 17: // 资源方十七
		res, err := provider.ApiSeventeen{}.Code(map[string]interface{}{"phone": order.Phone}, ch)
		if err != nil || mapInt(res, "code") != 200 {
			return FetchResult{Err: fetchErr(err, res, "code"), Raw: jsonStr(res)}
		}
		vcode := extractMatch(mapStr(res, "data"))
		return FetchResult{Vcode: vcode, OK: vcode != "", Raw: jsonStr(res)}

	case 18: // 资源方十八：保留原始响应体，JSON 解析失败时原文也不丢，便于排查资源方是否来码
		body, req, err := provider.ApiEighteen{}.GetCodeRaw(map[string]interface{}{"orderNo": order.SourceTaskID}, ch)
		raw := truncStr(string(body), 2000)
		if err != nil {
			return FetchResult{Err: fetchErr(err, nil), Raw: raw, Req: req}
		}
		res, derr := provider.DecodeMap(body)
		if derr != nil {
			return FetchResult{Err: "响应解析失败: " + truncStr(derr.Error(), 100), Raw: raw, Req: req}
		}
		code := mapInt(res, "a")
		if code != 1001 && code != 1011 {
			return FetchResult{Err: fetchErr(nil, res, "a"), Raw: raw, Req: req}
		}
		vcode := mapStr(res, "c")
		return FetchResult{Vcode: vcode, OK: vcode != "", Raw: raw, Req: req}
	}
	return FetchResult{Err: fmt.Sprintf("不支持的资源方类型: %d", st)}
}
