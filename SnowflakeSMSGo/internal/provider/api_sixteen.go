package provider

import "fmt"

// ApiSixteen 资源方十六，对应 PHP ApiSixteen.php（GET 请求，参数拼在 URL 上）
type ApiSixteen struct{}

const apiSixteenBaseURL = "https://api.durianrcs.vip/out/ext_api/"

// GetPhone 下单接口
func (ApiSixteen) GetPhone(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	u := fmt.Sprintf("%sgetMobile?name=%s&ApiKey=%s&cuy=%s&pid=%s&num=1&noblack=0&serial=2&secret_key=null&vip=null",
		apiSixteenBaseURL, ch.Channel, ch.SecretKey, strVal(param["cuy"]), strVal(param["pid"]))
	return decodeMap(httpxGet(u))
}

// GetCode 验证码获取接口
func (ApiSixteen) GetCode(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	u := fmt.Sprintf("%sgetMsg?name=%s&ApiKey=%s&pn=%s&pid=%s&serial=2",
		apiSixteenBaseURL, ch.Channel, ch.SecretKey, strVal(param["pn"]), strVal(param["pid"]))
	return decodeMap(httpxGet(u))
}
