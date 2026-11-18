package provider

import "fmt"

// ApiFourteen 资源方十四，对应 PHP ApiFourteen.php（GET 请求，参数拼在 URL 上）
type ApiFourteen struct{}

const apiFourteenBaseURL = "http://www.vcex.site:8088/capi/"

// Phone 下单接口
func (ApiFourteen) Phone(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	u := fmt.Sprintf("%sgetnum?key=%s&app=%s&country=%s",
		apiFourteenBaseURL, ch.SecretKey, strVal(param["act"]), strVal(param["country"]))
	return decodeMap(httpxGet(u))
}

// Code 验证码获取接口
func (ApiFourteen) Code(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	u := fmt.Sprintf("%sgetcode?key=%s&app=%s&num=%s",
		apiFourteenBaseURL, ch.SecretKey, strVal(param["act"]), strVal(param["num"]))
	return decodeMap(httpxGet(u))
}

// ReleaseInfo 手机号释放接口
func (ApiFourteen) ReleaseInfo(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	u := fmt.Sprintf("%sreleaseInfo?userid=%s&token=%s&orderId=%s",
		apiFourteenBaseURL, ch.Channel, ch.SecretKey, strVal(param["orderId"]))
	return decodeMap(httpxGet(u))
}
