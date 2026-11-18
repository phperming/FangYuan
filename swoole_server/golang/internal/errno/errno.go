package errno

import "encoding/json"

// 对外错误码
var errorCodeOpen = map[int]string{
	0: "Success", 2000: "Fail", 2001: "请求方法有误", 2002: "secret错误", 2003: "uid错误",
	2004: "用户禁用", 2005: "未找到用户信息", 2006: "参数错误", 2007: "价格未配置",
	2008: "国家错误", 2009: "渠道未配置", 2010: "余额不足", 2011: "下单错误",
	2012: "订单不存在", 2013: "订单已处理", 2014: "等待获取验证码", 2015: "手机号不存在",
	2016: "产品不存在", 2017: "号码不支持释放", 2018: "暂无号码",
}

// 内部错误码 -> 对外错误码（对齐 PHP ERROR_MAP）
var errorMap = map[int]int{
	0: 0, 1000: 2000, 1001: 2001, 1002: 2002, 1003: 2003, 1004: 2004, 1005: 2005,
	1010: 2006, 1011: 2007, 1012: 2008, 1013: 2009, 1014: 2010, 1016: 2011,
	1018: 2012, 1019: 2013, 1020: 2014, 1021: 2015, 1022: 2016, 1023: 2017,
	2001: 2010, 2002: 2011, 2003: 2018,
	3001: 2012, 3002: 2012, 3003: 2014, 3004: 2013, 3005: 2013, 3006: 2013, 3007: 2013,
}

// 内部错误码文案（写日志用）
var errorText = map[int]string{
	0: "Success", 1000: "Fail", 1001: "请求方法有误", 1002: "token错误", 1003: "用户uid错误",
	1004: "用户不可用", 1005: "用户不存在", 1010: "参数错误", 1011: "产品价格未配置",
	1012: "国家编码不匹配", 1013: "渠道未配置", 1014: "用户余额不足", 1016: "订单创建失败",
	1018: "订单不存在", 1019: "订单已处理", 1020: "验证码还未获取到", 1021: "手机号不存在",
	1022: "产品不存在", 1023: "当前号码不支持释放",
	2001: "积分不够支付本次订单", 2002: "下单错误", 2003: "未匹配到满足条件的号码",
	3001: "订单ID为空", 3002: "该任务不存在", 3003: "验证码为空", 3004: "任务已过期",
	3005: "任务已完成", 3006: "任务已取消", 3007: "任务完成处理失败",
}

// Response 统一响应结构
type Response struct {
	Code int    `json:"code"`
	Msg  string `json:"msg,omitempty"`
	Data any    `json:"data,omitempty"`
}

// JSON 生成响应 JSON（对齐 PHP returnApiJson：code!=0 且无 data 时只返回 code/msg）
func JSON(code int, msg string, data any) []byte {
	open := code
	if m, ok := errorMap[code]; ok {
		open = m
	}
	if msg == "" {
		msg = errorCodeOpen[open]
	}
	if code != 0 && data == nil {
		b, _ := json.Marshal(Response{Code: open, Msg: msg})
		return b
	}
	b, _ := json.Marshal(Response{Code: open, Msg: msg, Data: data})
	return b
}

// Text 内部码文案
func Text(code int) string { return errorText[code] }

// BizError 业务错误（在事务内抛出指定业务码，对齐 PHP throw new Exception(code)）
type BizError struct{ Code int }

func (e BizError) Error() string { return errorText[e.Code] }

// Err 构造业务错误
func Err(code int) BizError { return BizError{Code: code} }
