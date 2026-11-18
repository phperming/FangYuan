// Package router Gin 路由注册
package router

import (
	"github.com/gin-gonic/gin"

	"snowflake-sms/internal/api/handler"
	"snowflake-sms/internal/api/middleware"
)

// Register 注册全部路由
func Register(r *gin.Engine) {
	// 健康检查
	r.GET("/health", func(c *gin.Context) { c.JSON(200, gin.H{"status": "ok"}) })

	api := r.Group("/api", middleware.JSONBodyToForm())
	{
		// 登录相关：校验 sign
		login := api.Group("/login", middleware.SignCheck())
		{
			login.GET("/refreshCode", handler.RefreshCode)
			login.POST("/login", handler.Login)
			login.GET("/test", handler.LoginTest)
		}

		// 资源方回调：无鉴权
		api.POST("/sms/smsCallBack", handler.SmsCallBack)

		// 以下均需 token
		auth := api.Group("", middleware.TokenCheck())
		{
			// 用户
			auth.POST("/user/logout", handler.UserLogout)
			auth.POST("/user/userInfo", handler.UserInfo)
			auth.POST("/user/userList", handler.UserList)
			// 导出接口前端用 GET（downloadFile 带 token/sign 头发起），统一注册 GET
			auth.GET("/user/userListExport", handler.UserListExport)
			auth.POST("/user/modifyPassword", handler.ModifyPassword)
			auth.POST("/user/rolesList", handler.RolesList)
			auth.POST("/user/userAdd", handler.UserAdd)
			auth.POST("/user/integralAdd", handler.IntegralAdd)
			auth.POST("/user/productsList", handler.ProductsList)
			auth.POST("/user/channelList", handler.UserChannelList)
			auth.POST("/user/setUserPrice", handler.SetUserPrice)
			auth.POST("/user/userDelete", handler.UserDelete)
			auth.POST("/user/setExchangeRate", handler.SetExchangeRate)
			auth.POST("/user/generateSecret", handler.GenerateSecret)
			auth.POST("/user/countryList", handler.CountryList)
			auth.POST("/user/getUserProduct", handler.GetUserProduct)
			auth.POST("/user/getUserChannel", handler.GetUserChannel)
			auth.POST("/user/setChannelWeightConfig", handler.SetChannelWeightConfig)
			auth.POST("/user/setCountryWeightConfig", handler.SetCountryWeightConfig)
			auth.POST("/user/setChannelCountryConfig", handler.SetChannelCountryConfig)

			// 角色
			auth.POST("/roles/list", handler.RolesPageList)
			auth.POST("/roles/searchMenusList", handler.RolesSearchMenusList)
			auth.POST("/roles/add", handler.RolesAdd)
			auth.POST("/roles/del", handler.RolesDel)

			// 参数配置
			auth.POST("/sys_config/list", handler.SysConfigList)
			auth.POST("/sys_config/add", handler.SysConfigAdd)
			auth.POST("/sys_config/delete", handler.SysConfigDelete)
			auth.POST("/sys_config/reset", handler.SysConfigReset)

			// 渠道管理
			auth.POST("/channel_config/channelList", handler.ChannelList)
			auth.POST("/channel_config/channelAdd", handler.ChannelAdd)
			auth.POST("/channel_config/channelDel", handler.ChannelDel)
			auth.POST("/channel_config/setChannelLimit", handler.SetChannelLimit)
			auth.POST("/channel_config/getAllSourceType", handler.GetAllSourceType)
			auth.POST("/channel_config/setCountryPrice", handler.SetCountryPrice)
			auth.POST("/channel_config/setCountry", handler.SetCountry)

			// 订单管理
			auth.POST("/order/orderList", handler.OrderList)
			auth.POST("/order/orderStatList", handler.OrderStatList)
			auth.POST("/order/channelStatList", handler.ChannelStatList)
			auth.GET("/order/channelStatListExport", handler.ChannelStatListExport)
			auth.GET("/order/orderStatListExport", handler.OrderStatListExport)
			auth.POST("/order/getUsedProductList", handler.GetUsedProductList)
			auth.POST("/order/orderStatSourceType", handler.OrderStatSourceType)
			auth.POST("/order/productCountryStatList", handler.ProductCountryStatList)
			auth.GET("/order/productCountryStatListExport", handler.ProductCountryStatListExport)
			auth.POST("/order/orderStatHourChart", handler.OrderStatHourChart)
			auth.POST("/order/orderStatRequestNumChart", handler.OrderStatRequestNumChart)

			// 号码池管理（对齐 PHP ImportPool）
			auth.POST("/import_pool/phoneList", handler.ImportPoolPhoneList)
			auth.POST("/import_pool/importLogList", handler.ImportPoolLogList)
			auth.POST("/import_pool/getProductList", handler.ImportPoolProductList)
			auth.POST("/import_pool/countryStatsList", handler.ImportPoolCountryStats)
			auth.POST("/import_pool/productStatsList", handler.ImportPoolProductStats)
			auth.POST("/import_pool/import", handler.ImportPoolImport)
			auth.POST("/import_pool/delImportPhone", handler.ImportPoolDelPhone)

			// 消费管理
			auth.POST("/recharge/rechargeList", handler.RechargeList)
			auth.GET("/recharge/rechargeListExport", handler.RechargeListExport)
			auth.POST("/recharge/userConsumeList", handler.UserConsumeList)
			auth.POST("/recharge/channelConsumeList", handler.ChannelConsumeList)
			auth.POST("/recharge/productList", handler.ProductConsumeList)
			auth.POST("/recharge/remainIntegralList", handler.RemainIntegralList)
			auth.GET("/recharge/remainIntegralListExport", handler.RemainIntegralListExport)

			// 渠道余额
			auth.POST("/channel_score/channelScoreList", handler.ChannelScoreList)
			auth.POST("/channel_score/channelScoreAdd", handler.ChannelScoreAdd)
			auth.POST("/channel_score/channelScoreDel", handler.ChannelScoreDel)
			auth.POST("/channel_score/getSourceScore", handler.GetSourceScore)

			// 轮询任务管理（本次重构新增）
			auth.POST("/task/list", handler.TaskList)
			auth.POST("/task/update", handler.TaskUpdate)
			auth.POST("/task/trigger", handler.TaskTrigger)
			auth.POST("/task/logs", handler.TaskLogs)

			// 上传
			auth.POST("/upload/fileUpload", handler.FileUpload)
		}
	}
}
