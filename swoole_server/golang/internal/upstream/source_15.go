package upstream

import (
	"context"
	"encoding/json"
	"time"
)

// Source15 资源方十五：https://yrssba.com（POST JSON + sign 头，超时 30s，成功 a==0，与资源方十同构）
type Source15 struct {
	client *Client
}

func NewSource15(c *Client) *Source15 {
	return &Source15{client: c}
}

const source15BaseURL = "https://yrssba.com"

type source15OrderBody struct {
	P  string `json:"p"`
	CC string `json:"cc"`
	C  string `json:"c"`
	T  int64  `json:"t"`
}

type source15CodeBody struct {
	O string `json:"o"`
	C string `json:"c"`
	T int64  `json:"t"`
}

func (s *Source15) headers(ch Channel) map[string]string {
	// PHP：header "sign: {secretkey}"（冒号后有空格）
	return map[string]string{"sign": ch.SecretKey}
}

func (s *Source15) Order(ctx context.Context, p OrderParam, ch Channel) (Number, error) {
	req := source15OrderBody{P: p.Pid, CC: p.CountryCode, C: ch.Channel, T: time.Now().Unix()}
	raw, err := json.Marshal(req)
	if err != nil {
		return Number{}, err
	}
	body, err := s.client.DoPostJSONWithHeaders(ctx, 15, source15BaseURL+"/p32gdj", raw, s.headers(ch), ch, 30*time.Second)
	if err != nil {
		return Number{}, err
	}
	m, err := parseJSON(body)
	if err != nil {
		return Number{}, err
	}
	if toInt(m["a"], -1) != 0 {
		return Number{}, ErrNoNumber
	}
	taskID := toStr(m["c"])
	phone := toStr(m["d"])
	if taskID == "" || phone == "" {
		return Number{}, ErrNoNumber
	}
	return Number{SourceTaskID: taskID, Phone: phone}, nil
}

func (s *Source15) GetCode(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) (SMSCode, error) {
	req := source15CodeBody{O: taskID, C: ch.Channel, T: time.Now().Unix()}
	raw, err := json.Marshal(req)
	if err != nil {
		return SMSCode{}, err
	}
	body, err := s.client.DoPostJSONWithHeaders(ctx, 15, source15BaseURL+"/v32gdj", raw, s.headers(ch), ch, 30*time.Second)
	if err != nil {
		return SMSCode{}, err
	}
	m, err := parseJSON(body)
	if err != nil {
		return SMSCode{}, err
	}
	if toInt(m["a"], -1) != 0 {
		return SMSCode{}, ErrNoCode
	}
	vcode := toStr(m["d"])
	if vcode == "" {
		return SMSCode{}, ErrNoCode
	}
	return SMSCode{Code: vcode}, nil
}

func (s *Source15) Release(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) error {
	return errReleaseNotSupported(15)
}
