package limiter

import (
	"testing"
	"time"
)

func TestAuthFailBlockAndReset(t *testing.T) {
	a := NewAuthFail(3, time.Minute)
	defer a.Close()

	key := "ip:1.2.3.4"
	// 未超阈值不熔断
	for i := 0; i < 3; i++ {
		a.Record(key)
	}
	if a.Blocked(key) {
		t.Fatalf("should not block at limit")
	}
	// 第 4 次失败触发熔断
	a.Record(key)
	if !a.Blocked(key) {
		t.Fatalf("should block after exceeding limit")
	}
	// 熔断期间继续失败：续期，仍然熔断
	a.Record(key)
	if !a.Blocked(key) {
		t.Fatalf("record during block should extend block")
	}
	// 其他 key 不受影响
	if a.Blocked("ip:5.6.7.8") {
		t.Fatalf("other key should not be blocked")
	}
	// Reset 解除熔断
	a.Reset(key)
	if a.Blocked(key) {
		t.Fatalf("reset should clear block")
	}
	// 空 key 恒不熔断
	if a.Blocked("") {
		t.Fatalf("empty key should never block")
	}
}
