package provider

import (
	"math/rand"

	"snowflake-sms/internal/httpx"
)

// ApiEleven 资源方十一，对应 PHP ApiEleven.php
// 特殊点：按国家二字码从 countryMap 选出资源节点 IP（多 IP 随机取一个），向该节点发请求；
// 命中不到国家时返回 {"status":-1,"msg":"不支持的国家"}（与原 PHP 一致，非错误）
type ApiEleven struct{}

const apiElevenBaseURL = "http://52.14.162.178:80/custom"

// countryMap 对应 PHP $countryMap：国家 ID -> 资源节点（PHP 中可能是字符串或数组，统一为切片）
var apiElevenCountryMap = map[string][]string{
	"94":  {"54.203.112.29:9292"},
	"51":  {"16.145.140.154"},
	"240": {"3.131.249.33:9292"},
	"591": {"52.205.118.14:9191"},
	"254": {"54.203.112.29:9191"},
	"60":  {"54.203.112.29"},
	"55":  {"52.200.133.129:9191"},
	"52":  {"16.79.32.85:9292"},
	"57":  {"52.200.133.129"},
	"93":  {"3.131.249.33:9191"},
	"258": {"3.151.34.220:9191"},
	"92":  {"3.150.35.42:9292"},
	"244": {"3.13.204.74:9191"},
	"243": {"3.150.180.40:9191"},
	"880": {"3.13.204.74"},
	"263": {"3.20.77.13"},
	"267": {"3.148.63.239"},
	"238": {"3.131.249.33"},
	"266": {"3.150.180.40"},
	"856": {"3.150.35.42", "3.150.35.42:9191"},
	"241": {"3.151.9.194"},
	"222": {"16.79.32.85"},
	"223": {"16.145.140.154:9191"},
	"383": {"3.150.244.111"},
	"226": {"3.151.34.220"},
	"62":  {"16.79.32.85:9191", "3.150.180.40:9292"},
	"251": {"3.151.9.194:9191"},
	"976": {"3.20.77.13:9191"},
	"504": {"3.20.77.13:9393"},
	"590": {"16.79.32.85:9393"},
	"595": {"3.20.133.224:9393"},
	"960": {"52.205.118.14"},
	"670": {"3.20.133.224", "3.20.133.224:9191", "3.20.133.224:9292"},
}

// countryCodeMap 对应 PHP $countryCodeMap：国家二字码 -> 国家 ID
var apiElevenCountryCodeMap = map[string]string{
	"ZW": "60",
	"BD": "880",
	"CV": "238",
	"LS": "266",
	"LA": "856",
	"GA": "241",
	"MR": "222",
	"YK": "383",
	"BF": "226",
	"ET": "251",
	"TL": "670",
	"CG": "243",
	"CD": "243",
	"AO": "244",
	"MN": "975",
	"PK": "92",
	"MZ": "258",
	"AF": "93",
	"CO": "57",
	"BR": "55",
	"MX": "52",
	"MY": "60",
	"KE": "254",
	"MV": "960",
	"BO": "591",
	"GQ": "240",
	"PE": "51",
	"LK": "94",
	"ID": "62",
	"ML": "223",
	"BW": "267",
	"HN": "504",
	"GF": "590",
	"PF": "590",
	"MF": "590",
	"PY": "595",
}

// pickNode 按国家二字码选出资源节点 IP；不支持的国家返回空串（对应 PHP 中 ?? 0 / ?? ” 链路）
func pickNode(abbr string) string {
	countryId, ok := apiElevenCountryCodeMap[abbr]
	if !ok {
		return ""
	}
	nodes, ok := apiElevenCountryMap[countryId]
	if !ok || len(nodes) == 0 {
		return ""
	}
	// 对应 PHP mt_rand(0, count-1) 随机取一个节点
	return nodes[rand.Intn(len(nodes))]
}

func (ApiEleven) post(u string, param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	para := make(map[string]interface{}, len(param)+2)
	for k, v := range param {
		para[k] = v
	}
	para["appKey"] = ch.Channel
	para["secretKey"] = ch.SecretKey
	return decodeMap(httpx.Default().PostJSON(u, para, nil))
}

// Phone 下单接口，param["infos"][0]["abbr"] 为国家二字码
func (a ApiEleven) Phone(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	abbr := ""
	if infos, ok := param["infos"].([]interface{}); ok && len(infos) > 0 {
		if m, ok := infos[0].(map[string]interface{}); ok {
			abbr, _ = m["abbr"].(string)
		}
	}
	node := pickNode(abbr)
	if node == "" {
		return map[string]interface{}{"status": -1, "msg": "不支持的国家"}, nil
	}
	return a.post("http://"+node+"/custom/api/phone", param, ch)
}

// Code 验证码获取接口，param["abbr"] 为国家二字码；请求前会剔除 abbr 字段（对应 PHP unset）
func (a ApiEleven) Code(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	abbr, _ := param["abbr"].(string)
	node := pickNode(abbr)
	if node == "" {
		return map[string]interface{}{"status": -1, "msg": "不支持的国家"}, nil
	}
	para := make(map[string]interface{}, len(param))
	for k, v := range param {
		para[k] = v
	}
	delete(para, "abbr")
	return a.post("http://"+node+"/custom/api/phone", para, ch)
}

// Balance 获取余额
func (a ApiEleven) Balance(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post(apiElevenBaseURL+"/api/balance", param, ch)
}
