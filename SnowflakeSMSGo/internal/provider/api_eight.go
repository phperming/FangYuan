package provider

import "fmt"

// ApiEight 资源方八，对应 PHP ApiEight.php（GET 请求，参数拼在 URL 上）
type ApiEight struct{}

const apiEightBaseURL = "http://13.114.128.9:4631/Api.ashx"

// GetPhone 下单接口
func (ApiEight) GetPhone(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	u := fmt.Sprintf("%s?method=getPhone&token=%s&country=%s&business=%s",
		apiEightBaseURL, ch.SecretKey, strVal(param["country"]), strVal(param["business"]))
	return decodeMap(httpxGet(u))
}

// GetCode 验证码获取接口
func (ApiEight) GetCode(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	u := fmt.Sprintf("%s?method=getCode&token=%s&orderNo=%s",
		apiEightBaseURL, ch.SecretKey, strVal(param["orderNo"]))
	return decodeMap(httpxGet(u))
}
