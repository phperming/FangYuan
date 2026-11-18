package service

import (
	"strings"
	"testing"
)

func TestChooseChannel(t *testing.T) {
	// 单渠道直接返回
	if got := chooseChannel(map[string]int{"33": 100}); got != 33 {
		t.Fatalf("single channel: got %d", got)
	}
	// 累计权重覆盖
	m := map[string]int{"1": 10, "2": 20, "3": 70}
	seen := map[int]bool{}
	for i := 0; i < 1000; i++ {
		seen[chooseChannel(m)] = true
	}
	if !seen[1] || !seen[2] || !seen[3] {
		t.Fatalf("weighted choose missing ids: %v", seen)
	}
	// 非法数据兜底
	if got := chooseChannel(map[string]int{"x": 10}); got != 0 {
		t.Fatalf("invalid id: got %d", got)
	}
}

func TestGetDataMap(t *testing.T) {
	m := getDataMap("33-15,ALL-50,US-60")
	if m["33"] != 15 || m["ALL"] != 50 || m["US"] != 60 || len(m) != 3 {
		t.Fatalf("bad map: %v", m)
	}
	// 对齐 PHP：两段式即合法，"also-bad" -> also:0（非数字权重按 0 处理）
	if got := getDataMap("bad,x-y-z"); len(got) != 0 {
		t.Fatalf("should skip invalid: %v", got)
	}
	if got := getDataMap("also-bad"); got["also"] != 0 {
		t.Fatalf("php-compatible parse: %v", got)
	}
}

func TestMatchCode(t *testing.T) {
	cases := []struct {
		pid  int
		msg  string
		want string
	}{
		{1, "Your code is 123-456", "123-456"},
		{1, "code 123456", "123456"},
		{2, "123-456 wa", "123-456"},
		{4, "tg code 12345", "12345"},
		{5, "12345", "12345"},
		{99, "code: 654321", "654321"},
		{1, "no digits here", ""},
		{1, "1-2-3", ""},
	}
	for _, c := range cases {
		if got := MatchCode(c.pid, c.msg); got != c.want {
			t.Errorf("MatchCode(%d, %q) = %q, want %q", c.pid, c.msg, got, c.want)
		}
	}
}

func TestGetCountryByPhone(t *testing.T) {
	cases := map[string]string{
		"+91691053755":   "IN",
		"+14155552671":   "US",
		"+7999123456":    "RU", // >=79
		"+7701123456":    "KZ", // <79
		"+254712345678":  "KE",
		"+8613800138000": "CN",
	}
	for phone, want := range cases {
		if got := GetCountryByPhone(phone); got != want {
			t.Errorf("GetCountryByPhone(%s) = %q, want %q", phone, got, want)
		}
	}
}

func TestGenOrderID(t *testing.T) {
	id := GenOrderID()
	if len(id) != 27 || !strings.HasPrefix(id, Timestamp()[:8]) {
		t.Fatalf("bad order id: %s", id)
	}
	id2 := GenOrderID()
	if id == id2 {
		t.Fatalf("order id not unique")
	}
}

func TestSplitAndContains(t *testing.T) {
	if got := splitNonEmpty("1, 2,,3 "); len(got) != 3 || got[1] != "2" {
		t.Fatalf("splitNonEmpty: %v", got)
	}
	if got := splitNonEmptyInt("1,2,3"); len(got) != 3 || got[2] != 3 {
		t.Fatalf("splitNonEmptyInt: %v", got)
	}
	if !containsInt([]int{1, 2}, 2) || containsInt([]int{1}, 5) {
		t.Fatal("containsInt")
	}
	if !containsStr([]string{"US", "TH"}, "TH") || containsStr([]string{"US"}, "AA") {
		t.Fatal("containsStr")
	}
}
