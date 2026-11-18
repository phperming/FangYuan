package upstream

import (
	"context"
	"fmt"
	"time"
)

// Source2 资源方二：https://api.gaga-sms.com/api（GET，超时 15s，成功码 1001）
type Source2 struct {
	client *Client
}

func NewSource2(c *Client) *Source2 {
	return &Source2{client: c}
}

const source2BaseURL = "https://api.gaga-sms.com/api"

func (s *Source2) Order(ctx context.Context, p OrderParam, ch Channel) (Number, error) {
	reqURL := fmt.Sprintf("%s/phoneInfo?userid=%s&product=%s&token=%s&country=%s", source2BaseURL, ch.Channel, p.Pid, ch.SecretKey, p.CountryCode)
	body, err := s.client.DoGet(ctx, 2, reqURL, ch, 15*time.Second)
	if err != nil {
		return Number{}, err
	}
	m, err := parseJSON(body)
	if err != nil {
		return Number{}, err
	}
	if toInt(m["code"], -1) != 1001 {
		return Number{}, ErrNoNumber
	}
	taskID := toStr(dig(m, "data", "orderId"))
	phone := toStr(dig(m, "data", "phone"))
	if taskID == "" || phone == "" {
		return Number{}, ErrNoNumber
	}
	return Number{SourceTaskID: taskID, Phone: phone}, nil
}

func (s *Source2) GetCode(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) (SMSCode, error) {
	reqURL := fmt.Sprintf("%s/smsInfo?userid=%s&token=%s&orderId=%s", source2BaseURL, ch.Channel, ch.SecretKey, taskID)
	body, err := s.client.DoGet(ctx, 2, reqURL, ch, 15*time.Second)
	if err != nil {
		return SMSCode{}, err
	}
	m, err := parseJSON(body)
	if err != nil {
		return SMSCode{}, err
	}
	if toInt(m["code"], -1) != 1001 {
		return SMSCode{}, ErrNoCode
	}
	vcode := toStr(dig(m, "data", "code"))
	if vcode == "" {
		return SMSCode{}, ErrNoCode
	}
	return SMSCode{Code: vcode}, nil
}

func (s *Source2) Release(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) error {
	reqURL := fmt.Sprintf("%s/releaseInfo?userid=%s&token=%s&orderId=%s", source2BaseURL, ch.Channel, ch.SecretKey, taskID)
	body, err := s.client.DoGet(ctx, 2, reqURL, ch, 15*time.Second)
	if err != nil {
		return err
	}
	m, err := parseJSON(body)
	if err != nil {
		return err
	}
	if toInt(m["code"], -1) != 1001 {
		return fmt.Errorf("source2 release failed: code=%d", toInt(m["code"], -1))
	}
	return nil
}
