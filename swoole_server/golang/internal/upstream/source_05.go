package upstream

import (
	"context"
	"fmt"
	"time"
)

// Source5 资源方五：http://18.180.2.120:4631/Api.ashx（GET，PHP 未设超时按 15s，成功 status==200）
type Source5 struct {
	client *Client
}

func NewSource5(c *Client) *Source5 {
	return &Source5{client: c}
}

const source5BaseURL = "http://18.180.2.120:4631/Api.ashx"

func (s *Source5) Order(ctx context.Context, p OrderParam, ch Channel) (Number, error) {
	reqURL := fmt.Sprintf("%s?method=getPhone&token=%s&country=%s&business=%s", source5BaseURL, ch.SecretKey, p.CountryCode, p.Pid)
	body, err := s.client.DoGet(ctx, 5, reqURL, ch, 15*time.Second)
	if err != nil {
		return Number{}, err
	}
	m, err := parseJSON(body)
	if err != nil {
		return Number{}, err
	}
	if toInt(m["status"], -1) != 200 {
		return Number{}, ErrNoNumber
	}
	taskID := toStr(m["orderNo"])
	phone := toStr(m["phone"])
	if taskID == "" || phone == "" {
		return Number{}, ErrNoNumber
	}
	return Number{SourceTaskID: taskID, Phone: phone}, nil
}

func (s *Source5) GetCode(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) (SMSCode, error) {
	reqURL := fmt.Sprintf("%s?method=getCode&token=%s&orderNo=%s", source5BaseURL, ch.SecretKey, taskID)
	body, err := s.client.DoGet(ctx, 5, reqURL, ch, 15*time.Second)
	if err != nil {
		return SMSCode{}, err
	}
	m, err := parseJSON(body)
	if err != nil {
		return SMSCode{}, err
	}
	if toInt(m["status"], -1) != 200 {
		return SMSCode{}, ErrNoCode
	}
	vcode := toStr(m["code"])
	if vcode == "" {
		return SMSCode{}, ErrNoCode
	}
	return SMSCode{Code: vcode}, nil
}

func (s *Source5) Release(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) error {
	return errReleaseNotSupported(5)
}
