package upstream

import (
	"context"
	"strconv"
	"sync/atomic"
	"time"
)

// MockProvider 压测/联调用的假资源方（source_type=99）：即时返回号码，第二次查询返回验证码
type MockProvider struct {
	seq atomic.Int64
}

func NewMockProvider() *MockProvider { return &MockProvider{} }

func (m *MockProvider) Order(ctx context.Context, p OrderParam, ch Channel) (Number, error) {
	n := m.seq.Add(1)
	return Number{
		SourceTaskID: "mock" + strconv.FormatInt(n, 10),
		Phone:        "+8613" + leftPad(strconv.FormatInt(100000000+n%900000000, 10)),
	}, nil
}

func (m *MockProvider) GetCode(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) (SMSCode, error) {
	return SMSCode{Code: "888666"}, nil
}

func (m *MockProvider) Release(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) error {
	return nil
}

func leftPad(s string) string {
	for len(s) < 10 {
		s = "0" + s
	}
	return s
}

// MockDelayProvider 带延迟的假资源方，用于模拟上游 RT 的压测
type MockDelayProvider struct {
	seq   atomic.Int64
	Delay time.Duration
}

func NewMockDelayProvider(d time.Duration) *MockDelayProvider {
	return &MockDelayProvider{Delay: d}
}

func (m *MockDelayProvider) Order(ctx context.Context, p OrderParam, ch Channel) (Number, error) {
	select {
	case <-time.After(m.Delay):
	case <-ctx.Done():
		return Number{}, ctx.Err()
	}
	n := m.seq.Add(1)
	return Number{SourceTaskID: "md" + strconv.FormatInt(n, 10), Phone: "+86138000" + leftPad(strconv.FormatInt(n%100000, 10))}, nil
}

func (m *MockDelayProvider) GetCode(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) (SMSCode, error) {
	return SMSCode{Code: "123456"}, nil
}

func (m *MockDelayProvider) Release(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) error {
	return nil
}
