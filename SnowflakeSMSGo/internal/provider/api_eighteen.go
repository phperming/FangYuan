package provider

import (
	"crypto/sha256"
	"encoding/hex"
	"fmt"
)

// ApiEighteen 资源方十八，对应 PHP ApiEighteen.php
// 特殊点：GET 请求带 JSON Content-Type，密钥经 sha256 后放请求头 X-API-Key；
// 渠道配置 curl_ip（出口绑定池，逗号分隔的本机网卡IP）时，请求轮询绑定池中IP作为源地址（见 egress.go）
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
	cli, err := clientForSource(18, ch)
	if err != nil {
		return nil, err
	}
	return decodeMap(cli.Get(u, a.headers(ch)))
}

// GetCodeRaw 验证码获取请求，返回原始响应体、实际请求 URL 和错误。
// 与 GetCode 的区别：JSON 解析失败时原文也不丢，取码日志要记录资源方实际返回；
// req 原样回显请求参数（URL 不含密钥，密钥只经 sha256 放在请求头），资源方报参数错误（如 a=1002）时据此排查
func (a ApiEighteen) GetCodeRaw(param map[string]interface{}, ch Channel) ([]byte, string, error) {
	u := fmt.Sprintf("%s/api/sms?id=%s&order_id=%s",
		apiEighteenBaseURL, ch.Channel, strVal(param["orderNo"]))
	cli, err := clientForSource(18, ch)
	if err != nil {
		return nil, u, err
	}
	body, err := cli.Get(u, a.headers(ch))
	return body, u, err
}

// GetCode 验证码获取接口
func (a ApiEighteen) GetCode(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	body, _, err := a.GetCodeRaw(param, ch)
	return decodeMap(body, err)
}
