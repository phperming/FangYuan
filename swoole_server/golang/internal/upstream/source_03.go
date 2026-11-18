package upstream

import (
	"context"
	"encoding/json"
	"fmt"
	"time"
)

// Source3 资源方三：https://7f79kycya96e.jev7.com（POST JSON，超时 30s，成功 status==0）
type Source3 struct {
	client *Client
}

func NewSource3(c *Client) *Source3 {
	return &Source3{client: c}
}

const source3BaseURL = "https://7f79kycya96e.jev7.com"

type source3OrderInfo struct {
	CodeTaskID string `json:"codeTaskId"`
	Abbr       string `json:"abbr"`
	Number     int    `json:"number"`
}

type source3OrderBody struct {
	Infos     []source3OrderInfo `json:"infos"`
	AppKey    string             `json:"appKey"`
	SecretKey string             `json:"secretKey"`
}

type source3TaskID struct {
	TaskID string `json:"taskId"`
}

type source3CodeBody struct {
	TaskIds   []source3TaskID `json:"taskIds"`
	AppKey    string          `json:"appKey"`
	SecretKey string          `json:"secretKey"`
}

// source3ReleaseBody 释放接口报文：PHP 里 taskIds 直接传任务ID字符串（与取码接口的数组结构不同）
type source3ReleaseBody struct {
	TaskIds   string `json:"taskIds"`
	AppKey    string `json:"appKey"`
	SecretKey string `json:"secretKey"`
}

// phoneNode 取 phones[0].phoneNodes[0] 节点，缺失返回 nil（对齐 PHP 容错）
func phoneNode(m map[string]any) map[string]any {
	phones, ok := m["phones"].([]any)
	if !ok || len(phones) == 0 {
		return nil
	}
	p0, ok := phones[0].(map[string]any)
	if !ok {
		return nil
	}
	nodes, ok := p0["phoneNodes"].([]any)
	if !ok || len(nodes) == 0 {
		return nil
	}
	n0, ok := nodes[0].(map[string]any)
	if !ok {
		return nil
	}
	return n0
}

// firstCodeNode 取 codes[0] 节点，缺失返回 nil
func firstCodeNode(m map[string]any) map[string]any {
	codes, ok := m["codes"].([]any)
	if !ok || len(codes) == 0 {
		return nil
	}
	c0, ok := codes[0].(map[string]any)
	if !ok {
		return nil
	}
	return c0
}

func (s *Source3) Order(ctx context.Context, p OrderParam, ch Channel) (Number, error) {
	req := source3OrderBody{
		Infos:     []source3OrderInfo{{CodeTaskID: p.Pid, Abbr: p.CountryCode, Number: 1}},
		AppKey:    ch.Channel,
		SecretKey: ch.SecretKey,
	}
	raw, err := json.Marshal(req)
	if err != nil {
		return Number{}, err
	}
	body, err := s.client.DoPostJSON(ctx, 3, source3BaseURL+"/api/phone/v2", raw, ch, 30*time.Second)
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

func (s *Source3) GetCode(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) (SMSCode, error) {
	req := source3CodeBody{
		TaskIds:   []source3TaskID{{TaskID: taskID}},
		AppKey:    ch.Channel,
		SecretKey: ch.SecretKey,
	}
	raw, err := json.Marshal(req)
	if err != nil {
		return SMSCode{}, err
	}
	body, err := s.client.DoPostJSON(ctx, 3, source3BaseURL+"/api/code", raw, ch, 30*time.Second)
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

func (s *Source3) Release(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) error {
	// PHP：POST /api/feedback，taskIds 传任务ID字符串，status==0 为成功
	req := source3ReleaseBody{
		TaskIds:   taskID,
		AppKey:    ch.Channel,
		SecretKey: ch.SecretKey,
	}
	raw, err := json.Marshal(req)
	if err != nil {
		return err
	}
	body, err := s.client.DoPostJSON(ctx, 3, source3BaseURL+"/api/feedback", raw, ch, 30*time.Second)
	if err != nil {
		return err
	}
	m, err := parseJSON(body)
	if err != nil {
		return err
	}
	if toInt(m["status"], -1) != 0 {
		return fmt.Errorf("source3 release failed: status=%d", toInt(m["status"], -1))
	}
	return nil
}
