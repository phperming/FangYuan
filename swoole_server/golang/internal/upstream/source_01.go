package upstream

import (
	"context"
	"crypto/md5"
	"encoding/hex"
	"fmt"
	"sort"
	"strconv"
	"strings"
	"time"
)

// Source1 资源方一：https://zqdql.svenkvint.com（POST form + md5 签名，超时 10s）
type Source1 struct {
	client *Client
}

func NewSource1(c *Client) *Source1 {
	return &Source1{client: c}
}

const source1BaseURL = "https://zqdql.svenkvint.com"

// source1Sign 对齐 PHP getSign：按键名升序拼接 k=v，末尾追加 secretkey，md5 小写十六进制
func source1Sign(para map[string]string, secretKey string) string {
	keys := make([]string, 0, len(para))
	for k := range para {
		keys = append(keys, k)
	}
	sort.Strings(keys)
	var b strings.Builder
	for _, k := range keys {
		b.WriteString(k)
		b.WriteByte('=')
		b.WriteString(para[k])
	}
	b.WriteString(secretKey)
	sum := md5.Sum([]byte(b.String()))
	return hex.EncodeToString(sum[:])
}

// source1Form 组装接口参数并附加 t/channel/sign
func source1Form(para map[string]string, ch Channel) map[string]string {
	para["t"] = strconv.FormatInt(time.Now().Unix(), 10)
	para["channel"] = ch.Channel
	para["sign"] = source1Sign(para, ch.SecretKey)
	return para
}

func (s *Source1) Order(ctx context.Context, p OrderParam, ch Channel) (Number, error) {
	para := map[string]string{"pid": p.Pid}
	if p.CountryCode != "" {
		para["country"] = p.CountryCode
	}
	body, err := s.client.DoPostForm(ctx, 1, source1BaseURL+"/api/order", source1Form(para, ch), ch, 10*time.Second)
	if err != nil {
		return Number{}, err
	}
	m, err := parseJSON(body)
	if err != nil {
		return Number{}, err
	}
	if toInt(m["code"], -1) != 0 {
		return Number{}, ErrNoNumber
	}
	taskID := toStr(m["taskid"])
	phone := toStr(m["phone"])
	if taskID == "" || phone == "" {
		return Number{}, ErrNoNumber
	}
	return Number{SourceTaskID: taskID, Phone: phone}, nil
}

func (s *Source1) GetCode(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) (SMSCode, error) {
	para := map[string]string{"taskid": taskID}
	body, err := s.client.DoPostForm(ctx, 1, source1BaseURL+"/api/code", source1Form(para, ch), ch, 10*time.Second)
	if err != nil {
		return SMSCode{}, err
	}
	m, err := parseJSON(body)
	if err != nil {
		return SMSCode{}, err
	}
	// 过期码 3004 及一切 code!=0 都算没拿到码
	if toInt(m["code"], -1) != 0 {
		return SMSCode{}, ErrNoCode
	}
	vcode := toStr(m["vcode"])
	if vcode == "" {
		return SMSCode{}, ErrNoCode
	}
	return SMSCode{Code: vcode}, nil
}

func (s *Source1) Release(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) error {
	para := map[string]string{"taskid": taskID}
	body, err := s.client.DoPostForm(ctx, 1, source1BaseURL+"/api/releasePhone", source1Form(para, ch), ch, 10*time.Second)
	if err != nil {
		return err
	}
	m, err := parseJSON(body)
	if err != nil {
		return err
	}
	if toInt(m["code"], -1) != 0 {
		return fmt.Errorf("source1 release failed: code=%d", toInt(m["code"], -1))
	}
	return nil
}
