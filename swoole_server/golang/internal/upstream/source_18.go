package upstream

import (
	"context"
	"crypto/sha256"
	"encoding/hex"
	"fmt"
	"time"
)

// Source18 资源方十八：https://api.jmsadlkfsakldf.com（GET + X-API-Key 头，超时 15s，成功 a==1001，取码另认 1011）
type Source18 struct {
	client *Client
}

func NewSource18(c *Client) *Source18 {
	return &Source18{client: c}
}

const source18BaseURL = "https://ccapi.alkuzoioajfas.com"

func (s *Source18) headers(ch Channel) map[string]string {
	// PHP：header "X-API-Key: sha256(secretkey)"，小写十六进制
	sum := sha256.Sum256([]byte(ch.SecretKey))
	return map[string]string{"X-API-Key": hex.EncodeToString(sum[:])}
}

func (s *Source18) Order(ctx context.Context, p OrderParam, ch Channel) (Number, error) {
	reqURL := fmt.Sprintf("%s/api/number?id=%s&service=%s&country=%s", source18BaseURL, ch.Channel, p.Pid, p.CountryCode)
	body, err := s.client.DoGetWithHeaders(ctx, 18, reqURL, s.headers(ch), ch, 15*time.Second)
	if err != nil {
		return Number{}, err
	}
	m, err := parseJSON(body)
	if err != nil {
		return Number{}, err
	}
	if toInt(m["a"], -1) != 1001 {
		return Number{}, ErrNoNumber
	}
	// PHP：source_task_id = c，phone = b
	taskID := toStr(m["c"])
	phone := toStr(m["b"])
	if taskID == "" || phone == "" {
		return Number{}, ErrNoNumber
	}
	return Number{SourceTaskID: taskID, Phone: phone}, nil
}

func (s *Source18) GetCode(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) (SMSCode, error) {
	reqURL := fmt.Sprintf("%s/api/sms?id=%s&order_id=%s", source18BaseURL, ch.Channel, taskID)
	body, err := s.client.DoGetWithHeaders(ctx, 18, reqURL, s.headers(ch), ch, 15*time.Second)
	if err != nil {
		return SMSCode{}, err
	}
	m, err := parseJSON(body)
	if err != nil {
		return SMSCode{}, err
	}
	a := toInt(m["a"], -1)
	if a != 1001 && a != 1011 {
		return SMSCode{}, ErrNoCode
	}
	vcode := toStr(m["c"])
	if vcode == "" {
		return SMSCode{}, ErrNoCode
	}
	return SMSCode{Code: vcode}, nil
}

func (s *Source18) Release(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) error {
	// 资源方要求释放接口为 POST（参数仍在 query，2026-11 变更）
	reqURL := fmt.Sprintf("%s/api/number/release?id=%s&order_id=%s", source18BaseURL, ch.Channel, taskID)
	body, err := s.client.DoPostJSONWithHeaders(ctx, 18, reqURL, nil, s.headers(ch), ch, 15*time.Second)
	if err != nil {
		return err
	}
	m, err := parseJSON(body)
	if err != nil {
		return err
	}
	if toInt(m["a"], -1) != 1001 {
		return fmt.Errorf("source18 release failed: a=%d", toInt(m["a"], -1))
	}
	return nil
}
