package upstream

import (
	"encoding/json"
	"strconv"
	"strings"
)

// dig 按层级取嵌套值：dig(m, "data", "orderId")，不存在返回 nil
func dig(m map[string]any, keys ...string) any {
	var cur any = m
	for _, k := range keys {
		mm, ok := cur.(map[string]any)
		if !ok {
			return nil
		}
		cur, ok = mm[k]
		if !ok {
			return nil
		}
	}
	return cur
}

// toStr 宽松转字符串：JSON 数字/字符串/布尔都能转（对齐 PHP 弱类型）
func toStr(v any) string {
	switch t := v.(type) {
	case nil:
		return ""
	case string:
		return t
	case float64:
		if t == float64(int64(t)) {
			return strconv.FormatInt(int64(t), 10)
		}
		return strconv.FormatFloat(t, 'f', -1, 64)
	case bool:
		if t {
			return "1"
		}
		return "0"
	case json.Number:
		return t.String()
	}
	return ""
}

// toInt 宽松转 int，失败返回 def
func toInt(v any, def int) int {
	switch t := v.(type) {
	case float64:
		return int(t)
	case string:
		if n, err := strconv.Atoi(strings.TrimSpace(t)); err == nil {
			return n
		}
		if f, err := strconv.ParseFloat(strings.TrimSpace(t), 64); err == nil {
			return int(f)
		}
	case bool:
		if t {
			return 1
		}
		return 0
	case json.Number:
		if n, err := t.Int64(); err == nil {
			return int(n)
		}
	}
	return def
}

// parseJSON 解析宽松 JSON（PHP json_decode 风格：顶层可以是对象/数组）
func parseJSON(body []byte) (map[string]any, error) {
	var m map[string]any
	if err := json.Unmarshal(body, &m); err == nil && m != nil {
		return m, nil
	}
	// 部分资源方返回纯文本（如资源方六/七 "ACCESS_NUMBER:xxx:phone"），上层自行处理
	return nil, errNotJSON
}

var errNotJSON = &jsonError{}

type jsonError struct{}

func (e *jsonError) Error() string { return "body is not a json object" }
