package provider

import (
	"time"

	"snowflake-sms/internal/httpx"
)

// ApiTen 资源方十，对应 PHP ApiTen.php
// 特殊点：sign 请求头值为 "sign: {secretkey}"（冒号后有空格），请求体额外带 c/t 字段
type ApiTen struct{}

const apiTenBaseURL = "https://gun.voconvo2.com"

func (ApiTen) post(path string, param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	para := make(map[string]interface{}, len(param)+2)
	for k, v := range param {
		para[k] = v
	}
	para["c"] = ch.Channel
	para["t"] = time.Now().Unix()
	headers := map[string]string{"sign": ch.SecretKey}
	return decodeMap(httpx.Default().PostJSON(apiTenBaseURL+path, para, headers))
}

// Phone 下单接口
func (a ApiTen) Phone(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("/p32gdj", param, ch)
}

// Code 验证码获取接口
func (a ApiTen) Code(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("/v32gdj", param, ch)
}

// Inventory 查询库存
func (a ApiTen) Inventory(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("/q32gdj", param, ch)
}

// Cancel 取消订单
func (a ApiTen) Cancel(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("/c32gdj", param, ch)
}
