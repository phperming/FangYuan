package upstream

import (
	"context"
	"encoding/json"
	"time"
)

// Source17 资源方十七：https://api-sms.diggold.org（POST JSON + X-Api-Token 头，超时 30s，成功 code==200）
type Source17 struct {
	client *Client
}

func NewSource17(c *Client) *Source17 {
	return &Source17{client: c}
}

const source17BaseURL = "https://api-sms.diggold.org"

type source17OrderBody struct {
	Category string `json:"category"`
	Country  string `json:"country"`
}

type source17CodeBody struct {
	Phone string `json:"phone"`
}

func (s *Source17) headers(ch Channel) map[string]string {
	// PHP：header "X-Api-Token: {secretkey}"
	return map[string]string{"X-Api-Token": ch.SecretKey}
}

func (s *Source17) Order(ctx context.Context, p OrderParam, ch Channel) (Number, error) {
	req := source17OrderBody{Category: p.Pid, Country: p.CountryCode}
	raw, err := json.Marshal(req)
	if err != nil {
		return Number{}, err
	}
	body, err := s.client.DoPostJSONWithHeaders(ctx, 17, source17BaseURL+"/open/api/phone/getPhone", raw, s.headers(ch), ch, 30*time.Second)
	if err != nil {
		return Number{}, err
	}
	m, err := parseJSON(body)
	if err != nil {
		return Number{}, err
	}
	if toInt(m["code"], -1) != 200 {
		return Number{}, ErrNoNumber
	}
	phone := toStr(m["data"])
	if phone == "" {
		return Number{}, ErrNoNumber
	}
	// PHP：source_task_id 由平台 common::getOrderId() 生成，上游不返回
	return Number{Phone: phone}, nil
}

func (s *Source17) GetCode(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) (SMSCode, error) {
	req := source17CodeBody{Phone: phone}
	raw, err := json.Marshal(req)
	if err != nil {
		return SMSCode{}, err
	}
	body, err := s.client.DoPostJSONWithHeaders(ctx, 17, source17BaseURL+"/open/api/phone/getCode", raw, s.headers(ch), ch, 30*time.Second)
	if err != nil {
		return SMSCode{}, err
	}
	m, err := parseJSON(body)
	if err != nil {
		return SMSCode{}, err
	}
	if toInt(m["code"], -1) != 200 {
		return SMSCode{}, ErrNoCode
	}
	vcode := toStr(m["data"])
	if vcode == "" {
		return SMSCode{}, ErrNoCode
	}
	return SMSCode{Code: vcode}, nil
}

func (s *Source17) Release(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) error {
	return errReleaseNotSupported(17)
}
