package upstream

import (
	"context"
	"encoding/json"
	"time"
)

// Source9 资源方九：http://d2m8f.sfuhi.com/vqawf（POST JSON + sign 头，超时 30s，成功 a==100）
type Source9 struct {
	client *Client
}

func NewSource9(c *Client) *Source9 {
	return &Source9{client: c}
}

const source9BaseURL = "http://d2m8f.sfuhi.com/vqawf"

type source9OrderBody struct {
	C string `json:"c"`
	D string `json:"d"`
	A string `json:"a"`
	B int64  `json:"b"`
}

type source9CodeBody struct {
	C string `json:"c"`
	A string `json:"a"`
	B int64  `json:"b"`
}

func (s *Source9) headers(ch Channel) map[string]string {
	// PHP：header "sign:{secretkey}"（冒号后无空格）
	return map[string]string{"sign": ch.SecretKey}
}

func (s *Source9) Order(ctx context.Context, p OrderParam, ch Channel) (Number, error) {
	req := source9OrderBody{C: p.Pid, D: p.CountryCode, A: ch.Channel, B: time.Now().Unix()}
	raw, err := json.Marshal(req)
	if err != nil {
		return Number{}, err
	}
	body, err := s.client.DoPostJSONWithHeaders(ctx, 9, source9BaseURL+"/uyhni", raw, s.headers(ch), ch, 30*time.Second)
	if err != nil {
		return Number{}, err
	}
	m, err := parseJSON(body)
	if err != nil {
		return Number{}, err
	}
	if toInt(m["a"], -1) != 100 {
		return Number{}, ErrNoNumber
	}
	taskID := toStr(m["c"])
	phone := toStr(m["d"])
	if taskID == "" || phone == "" {
		return Number{}, ErrNoNumber
	}
	return Number{SourceTaskID: taskID, Phone: phone}, nil
}

func (s *Source9) GetCode(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) (SMSCode, error) {
	req := source9CodeBody{C: taskID, A: ch.Channel, B: time.Now().Unix()}
	raw, err := json.Marshal(req)
	if err != nil {
		return SMSCode{}, err
	}
	body, err := s.client.DoPostJSONWithHeaders(ctx, 9, source9BaseURL+"/dibvy", raw, s.headers(ch), ch, 30*time.Second)
	if err != nil {
		return SMSCode{}, err
	}
	m, err := parseJSON(body)
	if err != nil {
		return SMSCode{}, err
	}
	if toInt(m["a"], -1) != 100 {
		return SMSCode{}, ErrNoCode
	}
	vcode := toStr(m["d"])
	if vcode == "" {
		return SMSCode{}, ErrNoCode
	}
	return SMSCode{Code: vcode}, nil
}

func (s *Source9) Release(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) error {
	return errReleaseNotSupported(9)
}
