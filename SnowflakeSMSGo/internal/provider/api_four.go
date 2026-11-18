package provider

import "snowflake-sms/internal/httpx"

// ApiFour 资源方四，对应 PHP ApiFour.php（与 ApiThree 同构）
type ApiFour struct{}

const apiFourBaseURL = "https://7f79kycya96e.jev7.com"

func (ApiFour) post(path string, param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	para := make(map[string]interface{}, len(param)+2)
	for k, v := range param {
		para[k] = v
	}
	para["appKey"] = ch.Channel
	para["secretKey"] = ch.SecretKey
	return decodeMap(httpx.Default().PostJSON(apiFourBaseURL+path, para, nil))
}

// Phone 下单接口
func (a ApiFour) Phone(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("/api/phone/v2", param, ch)
}

// Code 验证码获取接口
func (a ApiFour) Code(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("/api/code", param, ch)
}

// Balance 获取余额
func (a ApiFour) Balance(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("/api/balance", param, ch)
}
