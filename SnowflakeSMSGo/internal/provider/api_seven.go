package provider

import "fmt"

// ApiSeven 资源方七，对应 PHP ApiSeven.php（tiger-sms，与 ApiSix 同协议）
// getNumber/getStatus 返回纯文本，getBalance 返回 JSON
type ApiSeven struct{}

const apiSevenBaseURL = "https://api.tiger-sms.com/stubs/handler_api.php"

// GetNumber 下单接口，返回纯文本
func (ApiSeven) GetNumber(param map[string]interface{}, ch Channel) (string, error) {
	u := fmt.Sprintf("%s?api_key=%s&action=getNumber&service=%s&country=%s",
		apiSevenBaseURL, ch.SecretKey, strVal(param["appCode"]), strVal(param["countryCode"]))
	return decodeStr(httpxGet(u))
}

// GetStatus 验证码获取接口，返回纯文本
func (ApiSeven) GetStatus(param map[string]interface{}, ch Channel) (string, error) {
	u := fmt.Sprintf("%s?api_key=%s&action=getStatus&id=%s",
		apiSevenBaseURL, ch.SecretKey, strVal(param["orderId"]))
	return decodeStr(httpxGet(u))
}

// GetBalance 获取余额
func (ApiSeven) GetBalance(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	u := fmt.Sprintf("%s?api_key=%s&action=getBalance", apiSevenBaseURL, ch.SecretKey)
	return decodeMap(httpxGet(u))
}

// GetCountryIdByCode 国家二字码转资源方国家 ID（表与 ApiSix 完全相同，PHP 中也是各自复制了一份）
func (ApiSeven) GetCountryIdByCode(code string) string {
	if id, ok := apiSixCountries[code]; ok {
		return id
	}
	return "0"
}

// GetCountries 国家二字码到资源方国家 ID 的映射
func (a ApiSeven) GetCountries() map[string]string {
	m := make(map[string]string, len(apiSixCountries))
	for k, v := range apiSixCountries {
		m[k] = v
	}
	return m
}
