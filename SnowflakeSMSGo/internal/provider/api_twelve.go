package provider

import "net/url"

// ApiTwelve 资源方十二，对应 PHP ApiTwelve.php（form 表单 POST，uid/token 放表单）
type ApiTwelve struct{}

const apiTwelveBaseURL = "http://www.smsbnb.com:8059/api/sms_api"

func (ApiTwelve) post(path string, param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	values := url.Values{}
	for k, v := range param {
		values.Set(k, strVal(v))
	}
	values.Set("uid", ch.Channel)
	values.Set("token", ch.SecretKey)
	return decodeMap(httpxPostForm(apiTwelveBaseURL+path, values))
}

// Phone 下单接口
func (a ApiTwelve) Phone(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("/order", param, ch)
}

// Code 验证码获取接口
func (a ApiTwelve) Code(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("/phoneCode", param, ch)
}

// Balance 获取余额
func (a ApiTwelve) Balance(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("/api/balance", param, ch)
}
