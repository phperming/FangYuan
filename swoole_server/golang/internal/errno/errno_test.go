package errno

import (
	"encoding/json"
	"testing"
)

func TestJSONMapping(t *testing.T) {
	// 内部码 -> 对外码映射
	var r Response
	json.Unmarshal(JSON(1014, "", nil), &r)
	if r.Code != 2010 {
		t.Fatalf("1014 should map to 2010, got %d", r.Code)
	}
	json.Unmarshal(JSON(2003, "", nil), &r)
	if r.Code != 2018 || r.Msg != "暂无号码" {
		t.Fatalf("2003 should map to 2018 暂无号码, got %+v", r)
	}
	json.Unmarshal(JSON(1020, "", map[string]string{"phone": "x"}), &r)
	if r.Code != 2014 || r.Data == nil {
		t.Fatalf("1020 with data failed: %+v", r)
	}
	json.Unmarshal(JSON(0, "success", map[string]string{"orderId": "1"}), &r)
	if r.Code != 0 || r.Msg != "success" {
		t.Fatalf("success response failed: %+v", r)
	}
}
