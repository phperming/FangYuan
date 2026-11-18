package provider

import (
	"time"

	"snowflake-sms/internal/httpx"
)

// ApiNine 资源方九，对应 PHP ApiNine.php
// 特殊点：sign 请求头值为 "sign:{secretkey}"（冒号后无空格），请求体额外带 a/b 字段
type ApiNine struct{}

const apiNineBaseURL = "http://d2m8f.sfuhi.com/vqawf"

func (ApiNine) post(path string, param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	para := make(map[string]interface{}, len(param)+2)
	for k, v := range param {
		para[k] = v
	}
	para["a"] = ch.Channel
	para["b"] = time.Now().Unix()
	headers := map[string]string{"sign": ch.SecretKey}
	return decodeMap(httpx.Default().PostJSON(apiNineBaseURL+path, para, headers))
}

// Phone 下单接口
func (a ApiNine) Phone(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("/uyhni", param, ch)
}

// Code 验证码获取接口
func (a ApiNine) Code(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("/dibvy", param, ch)
}

// Inventory 查询库存
func (a ApiNine) Inventory(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("/mzrsb", param, ch)
}

// Cancel 取消订单
func (a ApiNine) Cancel(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("/ylwvq", param, ch)
}
