package upstream

import (
	"context"
	"time"
)

// Source12 资源方十二：http://www.smsbnb.com:8059/api/sms_api（POST form，超时 30s，成功 Code==0）
type Source12 struct {
	client *Client
}

func NewSource12(c *Client) *Source12 {
	return &Source12{client: c}
}

const source12BaseURL = "http://www.smsbnb.com:8059/api/sms_api"

func (s *Source12) Order(ctx context.Context, p OrderParam, ch Channel) (Number, error) {
	form := map[string]string{
		"product_id":   p.Pid,
		"country_code": p.CountryCode,
		"uid":          ch.Channel,
		"token":        ch.SecretKey,
	}
	body, err := s.client.DoPostForm(ctx, 12, source12BaseURL+"/order", form, ch, 30*time.Second)
	if err != nil {
		return Number{}, err
	}
	m, err := parseJSON(body)
	if err != nil {
		return Number{}, err
	}
	if toInt(m["Code"], -1) != 0 {
		return Number{}, ErrNoNumber
	}
	taskID := toStr(dig(m, "Data", "task_id"))
	phone := toStr(dig(m, "Data", "phone"))
	if taskID == "" || phone == "" {
		return Number{}, ErrNoNumber
	}
	return Number{SourceTaskID: taskID, Phone: phone}, nil
}

func (s *Source12) GetCode(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) (SMSCode, error) {
	form := map[string]string{
		"task_id": taskID,
		"uid":     ch.Channel,
		"token":   ch.SecretKey,
	}
	body, err := s.client.DoPostForm(ctx, 12, source12BaseURL+"/phoneCode", form, ch, 30*time.Second)
	if err != nil {
		return SMSCode{}, err
	}
	m, err := parseJSON(body)
	if err != nil {
		return SMSCode{}, err
	}
	if toInt(m["Code"], -1) != 0 {
		return SMSCode{}, ErrNoCode
	}
	vcode := toStr(dig(m, "Data", "phone_code"))
	if vcode == "" {
		return SMSCode{}, ErrNoCode
	}
	return SMSCode{Code: vcode}, nil
}

func (s *Source12) Release(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) error {
	return errReleaseNotSupported(12)
}
