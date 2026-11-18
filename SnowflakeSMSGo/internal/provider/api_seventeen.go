package provider

import "snowflake-sms/internal/httpx"

// ApiSeventeen 资源方十七，对应 PHP ApiSeventeen.php
// 特殊点：密钥放请求头 X-Api-Token，请求体为业务参数原文
type ApiSeventeen struct{}

const apiSeventeenBaseURL = "https://api-sms.diggold.org"

func (ApiSeventeen) post(path string, param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	headers := map[string]string{"X-Api-Token": ch.SecretKey}
	return decodeMap(httpx.Default().PostJSON(apiSeventeenBaseURL+path, param, headers))
}

// Phone 下单接口
func (a ApiSeventeen) Phone(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("/open/api/phone/getPhone", param, ch)
}

// Code 验证码获取接口
func (a ApiSeventeen) Code(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("/open/api/phone/getCode", param, ch)
}

// Balance 获取余额
func (a ApiSeventeen) Balance(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("/open/api/phone/balance", param, ch)
}

// ReleasePhone 释放手机号
func (a ApiSeventeen) ReleasePhone(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("/open/api/phone/releasePhone", param, ch)
}
