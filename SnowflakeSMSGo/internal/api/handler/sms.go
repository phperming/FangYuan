package handler

import (
	"time"

	"github.com/gin-gonic/gin"

	"snowflake-sms/internal/core"
	"snowflake-sms/internal/database"
	"snowflake-sms/internal/model"
	"snowflake-sms/internal/service/ordersvc"
)

// SmsCallBack 验证码回调接口（资源方调用，无鉴权）
// 对齐原 Sms::smsCallBack + SmsApiService
// 注意：资源方只认识自己的订单号，回调 taskid 带的是 source_task_id（资源方订单号），
// task_id 是本平台内部单号（客户 API 用），这里不能搞混
func SmsCallBack(c *gin.Context) {
	param := map[string]string{
		"code":       postOrQuery(c, "code"),
		"msg":        postOrQuery(c, "msg"),
		"taskstatus": postOrQuery(c, "taskstatus"),
		"taskid":     postOrQuery(c, "taskid"),
		"vcode":      postOrQuery(c, "vcode"),
		"phone":      postOrQuery(c, "phone"),
		"nexttaskid": postOrQuery(c, "nexttaskid"),
	}
	core.Logf("api", "smsCallBack 收到回调: %+v", param)

	sourceTaskID := param["taskid"]
	if sourceTaskID == "" {
		c.JSON(200, gin.H{"Code": 3001, "ErrMsg": "订单ID为空", "Data": []interface{}{}})
		return
	}

	// 优先按 source_task_id（资源方订单号）查；兼容按内部 task_id 查
	order := findOrderBySourceTaskID(sourceTaskID)
	if order == nil {
		order = ordersvc.GetRedisOrder(sourceTaskID)
	}
	if order == nil {
		core.Logf("api", "smsCallBack 订单不存在, source_task_id: %s", sourceTaskID)
		c.JSON(200, gin.H{"Code": 3002, "ErrMsg": "该任务不存在", "Data": []interface{}{}})
		return
	}

	if order.Status != 0 {
		c.JSON(200, gin.H{"Code": 0, "ErrMsg": "Success", "Data": []interface{}{}})
		return
	}

	taskStatus := toInt(param["taskstatus"])
	vcode := param["vcode"]
	if taskStatus == 0 {
		taskStatus = 1
	}

	// 已完成必须有验证码
	if taskStatus == 1 && vcode == "" {
		c.JSON(200, gin.H{"Code": 3003, "ErrMsg": "验证码为空", "Data": []interface{}{}})
		return
	}

	ok, errMsg := ordersvc.HandleOrder(order, ordersvc.ApiParam{
		TaskStatus: taskStatus,
		Vcode:      vcode,
	}, true)
	if !ok {
		core.Logf("api", "smsCallBack 订单处理失败, source_task_id: %s, task_id: %s, err: %s", sourceTaskID, order.TaskID, errMsg)
		c.JSON(200, gin.H{"Code": 3007, "ErrMsg": errMsg, "Data": []interface{}{}})
		return
	}
	c.JSON(200, gin.H{"Code": 0, "ErrMsg": "Success", "Data": []interface{}{}})
}

// findOrderBySourceTaskID 按资源方订单号查当月+上月订单表
func findOrderBySourceTaskID(sourceTaskID string) *model.Order {
	now := time.Now()
	for i := 0; i >= -1; i-- {
		table := "order_" + now.AddDate(0, i, 0).Format("200601")
		var o model.Order
		if err := database.DB().Table(table).Where("source_task_id = ?", sourceTaskID).First(&o).Error; err == nil {
			o.TableName = table
			return &o
		}
	}
	return nil
}
