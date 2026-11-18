package provider

import (
	"crypto/sha256"
	"encoding/hex"
	"fmt"

	"snowflake-sms/internal/httpx"
)

// ApiEighteen 资源方十八，对应 PHP ApiEighteen.php
// 特殊点：GET 请求带 JSON Content-Type，密钥经 sha256 后放请求头 X-API-Key
type ApiEighteen struct{}

const apiEighteenBaseURL = "https://ccapi.alkuzoioajfas.com"

func (ApiEighteen) headers(ch Channel) map[string]string {
	sum := sha256.Sum256([]byte(ch.SecretKey))
	return map[string]string{
		"Content-Type": "application/json",
		"X-API-Key":    hex.EncodeToString(sum[:]),
	}
}

// GetPhone 下单接口
func (a ApiEighteen) GetPhone(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	u := fmt.Sprintf("%s/api/number?id=%s&service=%s&country=%s",
		apiEighteenBaseURL, ch.Channel, strVal(param["service"]), strVal(param["country"]))
	return decodeMap(httpx.Default().Get(u, a.headers(ch)))
}

// GetCodeRaw 验证码获取请求，返回原始响应体。
// 与 GetCode 的区别：JSON 解析失败时原文也不丢，取码日志要记录资源方实际返回
func (a ApiEighteen) GetCodeRaw(param map[string]interface{}, ch Channel) ([]byte, error) {
	u := fmt.Sprintf("%s/api/sms?id=%s&order_id=%s",
		apiEighteenBaseURL, ch.Channel, strVal(param["orderNo"]))
	return httpx.Default().Get(u, a.headers(ch))
}

// GetCode 验证码获取接口
func (a ApiEighteen) GetCode(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return decodeMap(a.GetCodeRaw(param, ch))
}
