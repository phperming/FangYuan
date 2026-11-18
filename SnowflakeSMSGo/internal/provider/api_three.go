package provider

import "snowflake-sms/internal/httpx"

// ApiThree 资源方三，对应 PHP ApiThree.php（JSON POST，appKey/secretKey 放请求体）
type ApiThree struct{}

const apiThreeBaseURL = "https://7f79kycya96e.jev7.com"

func (ApiThree) post(path string, param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	para := make(map[string]interface{}, len(param)+2)
	for k, v := range param {
		para[k] = v
	}
	para["appKey"] = ch.Channel
	para["secretKey"] = ch.SecretKey
	return decodeMap(httpx.Default().PostJSON(apiThreeBaseURL+path, para, nil))
}

// Phone 下单接口
func (a ApiThree) Phone(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("/api/phone/v2", param, ch)
}

// Code 验证码获取接口
func (a ApiThree) Code(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("/api/code", param, ch)
}

// Balance 获取余额
func (a ApiThree) Balance(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("/api/balance", param, ch)
}
