package provider

import "fmt"

// ApiTwo 资源方二，对应 PHP ApiTwo.php（GET 请求，参数拼在 URL 上）
type ApiTwo struct{}

const apiTwoBaseURL = "https://api.gaga-sms.com/api/"

// PhoneInfo 下单接口
func (ApiTwo) PhoneInfo(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	u := fmt.Sprintf("%sphoneInfo?userid=%s&product=%s&token=%s&country=%s",
		apiTwoBaseURL, ch.Channel, strVal(param["product"]), ch.SecretKey, strVal(param["country"]))
	return decodeMap(httpxGet(u))
}

// SmsInfo 验证码获取接口
func (ApiTwo) SmsInfo(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	u := fmt.Sprintf("%ssmsInfo?userid=%s&token=%s&orderId=%s",
		apiTwoBaseURL, ch.Channel, ch.SecretKey, strVal(param["orderId"]))
	return decodeMap(httpxGet(u))
}

// ReleaseInfo 手机号释放接口
func (ApiTwo) ReleaseInfo(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	u := fmt.Sprintf("%sreleaseInfo?userid=%s&token=%s&orderId=%s",
		apiTwoBaseURL, ch.Channel, ch.SecretKey, strVal(param["orderId"]))
	return decodeMap(httpxGet(u))
}

// UserBalance 获取用户积分
func (ApiTwo) UserBalance(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	u := fmt.Sprintf("%suserBalance?userid=%s&token=%s", apiTwoBaseURL, ch.Channel, ch.SecretKey)
	return decodeMap(httpxGet(u))
}
