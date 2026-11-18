package provider

import (
	"net/url"

	"snowflake-sms/internal/httpx"
)

// ApiThirteen 资源方十三，对应 PHP ApiThirteen.php（form 表单 POST，memberId/token 放表单）
type ApiThirteen struct{}

const apiThirteenBaseURL = "https://tapi.boluo888.xyz/api/phone/"

func (ApiThirteen) post(path string, param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	values := url.Values{}
	for k, v := range param {
		values.Set(k, strVal(v))
	}
	values.Set("memberId", ch.Channel)
	values.Set("token", ch.SecretKey)
	return decodeMap(httpx.Default().PostForm(apiThirteenBaseURL+path, values, nil))
}

// Phone 下单接口
func (a ApiThirteen) Phone(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("assign", param, ch)
}

// Code 验证码获取接口
func (a ApiThirteen) Code(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("task-result", param, ch)
}

// UserInfo 查询用户信息
func (a ApiThirteen) UserInfo(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("getUserInfo", param, ch)
}
