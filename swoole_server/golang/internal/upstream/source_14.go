package upstream

import (
	"context"
	"fmt"
	"time"
)

// Source14 资源方十四：http://www.vcex.site:8088/capi（GET，超时 15s，成功 code==1，下单与取码都用 data.num）
type Source14 struct {
	client *Client
}

func NewSource14(c *Client) *Source14 {
	return &Source14{client: c}
}

const source14BaseURL = "http://www.vcex.site:8088/capi"

func (s *Source14) Order(ctx context.Context, p OrderParam, ch Channel) (Number, error) {
	reqURL := fmt.Sprintf("%s/getnum?key=%s&app=%s&country=%s", source14BaseURL, ch.SecretKey, p.Pid, p.CountryCode)
	body, err := s.client.DoGet(ctx, 14, reqURL, ch, 15*time.Second)
	if err != nil {
		return Number{}, err
	}
	m, err := parseJSON(body)
	if err != nil {
		return Number{}, err
	}
	if toInt(m["code"], -1) != 1 {
		return Number{}, ErrNoNumber
	}
	phone := toStr(dig(m, "data", "num"))
	if phone == "" {
		return Number{}, ErrNoNumber
	}
	return Number{SourceTaskID: phone, Phone: phone}, nil
}

func (s *Source14) GetCode(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) (SMSCode, error) {
	reqURL := fmt.Sprintf("%s/getcode?key=%s&app=%s&num=%s", source14BaseURL, ch.SecretKey, p.Pid, phone)
	body, err := s.client.DoGet(ctx, 14, reqURL, ch, 15*time.Second)
	if err != nil {
		return SMSCode{}, err
	}
	m, err := parseJSON(body)
	if err != nil {
		return SMSCode{}, err
	}
	if toInt(m["code"], -1) != 1 {
		return SMSCode{}, ErrNoCode
	}
	vcode := toStr(dig(m, "data", "rcode"))
	if vcode == "" {
		return SMSCode{}, ErrNoCode
	}
	return SMSCode{Code: vcode}, nil
}

func (s *Source14) Release(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) error {
	return errReleaseNotSupported(14)
}
