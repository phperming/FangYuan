package upstream

import (
	"context"
	"fmt"
	"time"
)

// Source16 资源方十六：https://api.durianrcs.vip/out/ext_api（GET，超时 15s，成功 code==200；上游不下发订单号，由平台自生成）
type Source16 struct {
	client *Client
}

func NewSource16(c *Client) *Source16 {
	return &Source16{client: c}
}

const source16BaseURL = "https://api.durianrcs.vip/out/ext_api"

func (s *Source16) Order(ctx context.Context, p OrderParam, ch Channel) (Number, error) {
	reqURL := fmt.Sprintf("%s/getMobile?name=%s&ApiKey=%s&cuy=%s&pid=%s&num=1&noblack=0&serial=2&secret_key=null&vip=null", source16BaseURL, ch.Channel, ch.SecretKey, p.CountryCode, p.Pid)
	body, err := s.client.DoGet(ctx, 16, reqURL, ch, 15*time.Second)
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

func (s *Source16) GetCode(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) (SMSCode, error) {
	reqURL := fmt.Sprintf("%s/getMsg?name=%s&ApiKey=%s&pn=%s&pid=%s&serial=2", source16BaseURL, ch.Channel, ch.SecretKey, phone, p.Pid)
	body, err := s.client.DoGet(ctx, 16, reqURL, ch, 15*time.Second)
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

func (s *Source16) Release(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) error {
	reqURL := fmt.Sprintf("%s/passMobile?name=%s&ApiKey=%s&pn=%s&pid=%s&serial=2", source16BaseURL, ch.Channel, ch.SecretKey, phone, p.Pid)
	body, err := s.client.DoGet(ctx, 16, reqURL, ch, 15*time.Second)
	if err != nil {
		return err
	}
	m, err := parseJSON(body)
	if err != nil {
		return err
	}
	if toInt(m["code"], -1) != 200 {
		return fmt.Errorf("source16 release failed: code=%d", toInt(m["code"], -1))
	}
	return nil
}
