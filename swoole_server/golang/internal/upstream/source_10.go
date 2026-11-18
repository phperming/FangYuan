package upstream

import (
	"context"
	"encoding/json"
	"time"
)

// Source10 资源方十：https://gun.voconvo2.com（POST JSON + sign 头，超时 30s，成功 a==0）
type Source10 struct {
	client *Client
}

func NewSource10(c *Client) *Source10 {
	return &Source10{client: c}
}

const source10BaseURL = "https://gun.voconvo2.com"

type source10OrderBody struct {
	P  string `json:"p"`
	CC string `json:"cc"`
	C  string `json:"c"`
	T  int64  `json:"t"`
}

type source10CodeBody struct {
	O string `json:"o"`
	C string `json:"c"`
	T int64  `json:"t"`
}

func (s *Source10) headers(ch Channel) map[string]string {
	// PHP：header "sign: {secretkey}"（冒号后有空格）
	return map[string]string{"sign": ch.SecretKey}
}

func (s *Source10) Order(ctx context.Context, p OrderParam, ch Channel) (Number, error) {
	req := source10OrderBody{P: p.Pid, CC: p.CountryCode, C: ch.Channel, T: time.Now().Unix()}
	raw, err := json.Marshal(req)
	if err != nil {
		return Number{}, err
	}
	body, err := s.client.DoPostJSONWithHeaders(ctx, 10, source10BaseURL+"/p32gdj", raw, s.headers(ch), ch, 30*time.Second)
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

func (s *Source10) GetCode(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) (SMSCode, error) {
	req := source10CodeBody{O: taskID, C: ch.Channel, T: time.Now().Unix()}
	raw, err := json.Marshal(req)
	if err != nil {
		return SMSCode{}, err
	}
	body, err := s.client.DoPostJSONWithHeaders(ctx, 10, source10BaseURL+"/v32gdj", raw, s.headers(ch), ch, 30*time.Second)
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

func (s *Source10) Release(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) error {
	return errReleaseNotSupported(10)
}
