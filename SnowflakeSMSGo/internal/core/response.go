package core

import (
	"net/http"
	"reflect"

	"github.com/gin-gonic/gin"
)

// 开放接口错误码（对齐原 config/api.php ERROR_CODE）
var errorCodeMap = map[int]string{
	0:    "Success",
	1000: "Fail",
	1001: "请求方法有误",
	1002: "token错误",
	1003: "用户uid错误",
	1004: "用户不可用",
	1005: "用户不存在",
	1010: "参数错误",
	1011: "产品价格未配置",
	1012: "国家编码不匹配",
	1013: "渠道未配置",
	1014: "用户余额不足",
	1015: "余额更新失败",
	1016: "订单创建失败",
	1017: "消费日志添加失败",
	1018: "订单不存在",
	1019: "订单已处理",
	1020: "验证码还未获取到",
	1021: "手机号不存在",
	1022: "产品不存在",
	1023: "当前号码不支持释放",
	2001: "积分不够支付本次订单",
	2002: "下单错误",
	2003: "未匹配到满足条件的号码",
	3001: "订单ID为空",
	3002: "该任务不存在",
	3003: "验证码为空",
	3004: "任务已过期",
	3005: "任务已完成",
	3006: "任务已取消",
	3007: "任务完成处理失败",
}

// ReturnJson 后台接口统一返回（对齐原 returnJson：result/tips/data）
func ReturnJson(c *gin.Context, code int, msg string, data interface{}) {
	if data == nil {
		data = []interface{}{}
	}
	c.JSON(http.StatusOK, gin.H{
		"result": code,
		"tips":   msg,
		"data":   data,
	})
}

// ReturnPage 后台分页返回
// 对齐原 PHP 分页结构：data 为 {total, current_page, data} 嵌套对象，
// 前端统一以 res.data.data 取列表、res.data.total 取总数；ext 可附加额外字段
func ReturnPage(c *gin.Context, code int, msg string, data interface{}, total int64, ext ...gin.H) {
	payload := gin.H{
		"total":        total,
		"current_page": c.DefaultPostForm("page", "1"),
		"data":         normalizeSlice(data),
	}
	for _, e := range ext {
		for k, v := range e {
			payload[k] = v
		}
	}
	c.JSON(http.StatusOK, gin.H{
		"result": code,
		"tips":   msg,
		"data":   payload,
	})
}

// normalizeSlice nil slice 序列化为 [] 而非 null（对齐 PHP 空数组行为）
func normalizeSlice(data interface{}) interface{} {
	if data == nil {
		return []interface{}{}
	}
	v := reflect.ValueOf(data)
	if v.Kind() == reflect.Slice && v.IsNil() {
		return []interface{}{}
	}
	return data
}

// ReturnApiJson 开放接口统一返回（对齐原 returnApiJson：code/msg/data）
func ReturnApiJson(c *gin.Context, code int, msg string, data interface{}) {
	if msg == "" {
		msg = errorCodeMap[code]
		if msg == "" {
			msg = "unknown error"
		}
	}
	if data == nil {
		data = []interface{}{}
	}
	c.JSON(http.StatusOK, gin.H{
		"code": code,
		"msg":  msg,
		"data": data,
	})
}

// AbortJson 中断请求并返回
func AbortJson(c *gin.Context, code int, msg string) {
	ReturnJson(c, code, msg, []interface{}{})
	c.Abort()
}
