package upstream

import (
	"context"
	"encoding/json"
	"fmt"
	"time"
)

// Source4 资源方四：https://7f79kycya96e.jev7.com（POST JSON，超时 30s，成功 status==0，与资源方三同上游不同账号）
type Source4 struct {
	client *Client
}

func NewSource4(c *Client) *Source4 {
	return &Source4{client: c}
}

const source4BaseURL = "https://7f79kycya96e.jev7.com"

type source4OrderInfo struct {
	CodeTaskID string `json:"codeTaskId"`
	Abbr       string `json:"abbr"`
	Number     int    `json:"number"`
}

type source4OrderBody struct {
	Infos     []source4OrderInfo `json:"infos"`
	AppKey    string             `json:"appKey"`
	SecretKey string             `json:"secretKey"`
}

type source4TaskID struct {
	TaskID string `json:"taskId"`
}

type source4CodeBody struct {
	TaskIds   []source4TaskID `json:"taskIds"`
	AppKey    string          `json:"appKey"`
	SecretKey string          `json:"secretKey"`
}

// source4ReleaseBody 释放接口报文：PHP 里 taskIds 直接传任务ID字符串（与取码接口的数组结构不同）
type source4ReleaseBody struct {
	TaskIds   string `json:"taskIds"`
	AppKey    string `json:"appKey"`
	SecretKey string `json:"secretKey"`
}

func (s *Source4) Order(ctx context.Context, p OrderParam, ch Channel) (Number, error) {
	req := source4OrderBody{
		Infos:     []source4OrderInfo{{CodeTaskID: p.Pid, Abbr: p.CountryCode, Number: 1}},
		AppKey:    ch.Channel,
		SecretKey: ch.SecretKey,
	}
	raw, err := json.Marshal(req)
	if err != nil {
		return Number{}, err
	}
	body, err := s.client.DoPostJSON(ctx, 4, source4BaseURL+"/api/phone/v2", raw, ch, 30*time.Second)
	if err != nil {
		return Number{}, err
	}
	m, err := parseJSON(body)
	if err != nil {
		return Number{}, err
	}
	if toInt(m["status"], -1) != 0 {
		return Number{}, ErrNoNumber
	}
	node := phoneNode(m)
	if node == nil {
		return Number{}, ErrNoNumber
	}
	taskID := toStr(node["taskId"])
	phone := toStr(node["phone"])
	if taskID == "" || phone == "" {
		return Number{}, ErrNoNumber
	}
	return Number{SourceTaskID: taskID, Phone: phone}, nil
}

func (s *Source4) GetCode(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) (SMSCode, error) {
	req := source4CodeBody{
		TaskIds:   []source4TaskID{{TaskID: taskID}},
		AppKey:    ch.Channel,
		SecretKey: ch.SecretKey,
	}
	raw, err := json.Marshal(req)
	if err != nil {
		return SMSCode{}, err
	}
	body, err := s.client.DoPostJSON(ctx, 4, source4BaseURL+"/api/code", raw, ch, 30*time.Second)
	if err != nil {
		return SMSCode{}, err
	}
	m, err := parseJSON(body)
	if err != nil {
		return SMSCode{}, err
	}
	if toInt(m["status"], -1) != 0 {
		return SMSCode{}, ErrNoCode
	}
	node := firstCodeNode(m)
	if node == nil {
		return SMSCode{}, ErrNoCode
	}
	vcode := toStr(node["code"])
	if vcode == "" {
		return SMSCode{}, ErrNoCode
	}
	return SMSCode{Code: vcode, IMSI: toStr(node["imsi"])}, nil
}

func (s *Source4) Release(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) error {
	// PHP：POST /api/feedback，taskIds 传任务ID字符串，status==0 为成功
	req := source4ReleaseBody{
		TaskIds:   taskID,
		AppKey:    ch.Channel,
		SecretKey: ch.SecretKey,
	}
	raw, err := json.Marshal(req)
	if err != nil {
		return err
	}
	body, err := s.client.DoPostJSON(ctx, 4, source4BaseURL+"/api/feedback", raw, ch, 30*time.Second)
	if err != nil {
		return err
	}
	m, err := parseJSON(body)
	if err != nil {
		return err
	}
	if toInt(m["status"], -1) != 0 {
		return fmt.Errorf("source4 release failed: status=%d", toInt(m["status"], -1))
	}
	return nil
}
