package upstream

import (
	"context"
	"fmt"
	"time"
)

// Source8 资源方八：http://13.114.128.9:4631/Api.ashx（GET，PHP 未设超时按 15s，成功 status==200，与资源方五同构）
type Source8 struct {
	client *Client
}

func NewSource8(c *Client) *Source8 {
	return &Source8{client: c}
}

const source8BaseURL = "http://13.114.128.9:4631/Api.ashx"

func (s *Source8) Order(ctx context.Context, p OrderParam, ch Channel) (Number, error) {
	reqURL := fmt.Sprintf("%s?method=getPhone&token=%s&country=%s&business=%s", source8BaseURL, ch.SecretKey, p.CountryCode, p.Pid)
	body, err := s.client.DoGet(ctx, 8, reqURL, ch, 15*time.Second)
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

func (s *Source8) GetCode(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) (SMSCode, error) {
	reqURL := fmt.Sprintf("%s?method=getCode&token=%s&orderNo=%s", source8BaseURL, ch.SecretKey, taskID)
	body, err := s.client.DoGet(ctx, 8, reqURL, ch, 15*time.Second)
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

func (s *Source8) Release(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) error {
	return errReleaseNotSupported(8)
}
