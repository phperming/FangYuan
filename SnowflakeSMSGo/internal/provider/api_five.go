package provider

import "fmt"

// ApiFive 资源方五，对应 PHP ApiFive.php（GET 请求，参数拼在 URL 上）
type ApiFive struct{}

const apiFiveBaseURL = "http://18.180.2.120:4631/Api.ashx"

// GetPhone 下单接口
func (ApiFive) GetPhone(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	u := fmt.Sprintf("%s?method=getPhone&token=%s&country=%s&business=%s",
		apiFiveBaseURL, ch.SecretKey, strVal(param["country"]), strVal(param["business"]))
	return decodeMap(httpxGet(u))
}

// GetCode 验证码获取接口
func (ApiFive) GetCode(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	u := fmt.Sprintf("%s?method=getCode&token=%s&orderNo=%s",
		apiFiveBaseURL, ch.SecretKey, strVal(param["orderNo"]))
	return decodeMap(httpxGet(u))
}
