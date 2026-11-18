package provider

import (
	"time"

	"snowflake-sms/internal/httpx"
)

// ApiFiveteen 资源方十五，对应 PHP ApiFiveteen.php（与 ApiTen 同构）
// sign 请求头 "sign: {secretkey}"（冒号后有空格），请求体额外带 c/t 字段
type ApiFiveteen struct{}

const apiFiveteenBaseURL = "https://yrssba.com"

func (ApiFiveteen) post(path string, param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	para := make(map[string]interface{}, len(param)+2)
	for k, v := range param {
		para[k] = v
	}
	para["c"] = ch.Channel
	para["t"] = time.Now().Unix()
	headers := map[string]string{"sign": ch.SecretKey}
	return decodeMap(httpx.Default().PostJSON(apiFiveteenBaseURL+path, para, headers))
}

// Phone 下单接口
func (a ApiFiveteen) Phone(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("/p32gdj", param, ch)
}

// Code 验证码获取接口
func (a ApiFiveteen) Code(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("/v32gdj", param, ch)
}

// Inventory 查询库存
func (a ApiFiveteen) Inventory(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("/q32gdj", param, ch)
}

// Cancel 取消订单
func (a ApiFiveteen) Cancel(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("/c32gdj", param, ch)
}
