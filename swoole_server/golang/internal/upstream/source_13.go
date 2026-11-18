package upstream

import (
	"context"
	"time"
)

// Source13 资源方十三：https://tapi.boluo888.xyz/api（POST form，超时 30s，成功 success==true）
type Source13 struct {
	client *Client
}

func NewSource13(c *Client) *Source13 {
	return &Source13{client: c}
}

const source13BaseURL = "https://tapi.boluo888.xyz/api"

func (s *Source13) Order(ctx context.Context, p OrderParam, ch Channel) (Number, error) {
	form := map[string]string{
		"projectId": p.Pid,
		"country":   p.CountryCode,
		"memberId":  ch.Channel,
		"token":     ch.SecretKey,
	}
	body, err := s.client.DoPostForm(ctx, 13, source13BaseURL+"/phone/assign", form, ch, 30*time.Second)
	if err != nil {
		return Number{}, err
	}
	m, err := parseJSON(body)
	if err != nil {
		return Number{}, err
	}
	ok, _ := m["success"].(bool)
	if !ok {
		return Number{}, ErrNoNumber
	}
	taskID := toStr(m["taskId"])
	phone := toStr(m["phone"])
	if taskID == "" || phone == "" {
		return Number{}, ErrNoNumber
	}
	return Number{SourceTaskID: taskID, Phone: phone}, nil
}

func (s *Source13) GetCode(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) (SMSCode, error) {
	form := map[string]string{
		"taskId":   taskID,
		"memberId": ch.Channel,
		"token":    ch.SecretKey,
	}
	body, err := s.client.DoPostForm(ctx, 13, source13BaseURL+"/phone/task-result", form, ch, 30*time.Second)
	if err != nil {
		return SMSCode{}, err
	}
	m, err := parseJSON(body)
	if err != nil {
		return SMSCode{}, err
	}
	ok, _ := m["success"].(bool)
	if !ok {
		return SMSCode{}, ErrNoCode
	}
	vcode := toStr(dig(m, "data", "code"))
	if vcode == "" {
		return SMSCode{}, ErrNoCode
	}
	return SMSCode{Code: vcode}, nil
}

func (s *Source13) Release(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) error {
	return errReleaseNotSupported(13)
}
