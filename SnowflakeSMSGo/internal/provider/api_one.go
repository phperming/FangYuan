package provider

import (
	"crypto/md5"
	"encoding/hex"
	"net/url"
	"sort"
	"time"
)

// ApiOne 资源方一，对应 PHP Api.php
type ApiOne struct{}

const apiOneBaseURL = "https://zqdql.svenkvint.com"

// getSign 对应 PHP getSign：参数按键名升序拼接 k=v，末尾追加 secretkey 后取 MD5
func (ApiOne) getSign(para map[string]interface{}, secretKey string) string {
	keys := make([]string, 0, len(para))
	for k := range para {
		keys = append(keys, k)
	}
	sort.Strings(keys)
	s := ""
	for _, k := range keys {
		s += k + "=" + strVal(para[k])
	}
	s += secretKey
	sum := md5.Sum([]byte(s))
	// PHP md5() 默认输出 32 位小写十六进制
	return hex.EncodeToString(sum[:])
}

func (a ApiOne) post(path string, param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	para := make(map[string]interface{}, len(param)+3)
	for k, v := range param {
		para[k] = v
	}
	para["t"] = time.Now().Unix()
	para["channel"] = ch.Channel
	para["sign"] = a.getSign(para, ch.SecretKey)

	values := url.Values{}
	for k, v := range para {
		values.Set(k, strVal(v))
	}
	// 原 PHP 用 Swoole Client 发 form 表单，curl_ip 对应 bind_address
	return decodeMap(clientFor(ch).PostForm(apiOneBaseURL+path, values, nil))
}

// Order 下单接口
func (a ApiOne) Order(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("/api/order", param, ch)
}

// Code 验证码获取接口
func (a ApiOne) Code(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("/api/code", param, ch)
}

// ReleasePhone 释放手机号
func (a ApiOne) ReleasePhone(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("/api/releasePhone", param, ch)
}

// QueryScore 获取余额
func (a ApiOne) QueryScore(param map[string]interface{}, ch Channel) (map[string]interface{}, error) {
	return a.post("/api/queryScore", param, ch)
}
