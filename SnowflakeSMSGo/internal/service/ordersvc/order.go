// Package ordersvc 订单核心处理逻辑（对齐原 PHP BaseService::handleOrder）
package ordersvc

import (
	"errors"
	"fmt"
	"strings"
	"time"

	"gorm.io/gorm"
	"gorm.io/gorm/clause"

	"snowflake-sms/internal/core"
	"snowflake-sms/internal/database"
	"snowflake-sms/internal/model"
	"snowflake-sms/internal/provider"
)

// ApiParam 资源方接口返回的最新状态数据（对齐原 $api_param）
type ApiParam struct {
	TaskStatus int    // 订单状态 1完成 2过期 3取消
	Vcode      string // 验证码
	IsExpired  int    // 是否过期后拿到验证码
	Imsi       string
}

// HandleOrder 订单逻辑统一处理（1-完成 2-过期 3-已取消）
// 对齐原 BaseService::handleOrder，返回 true 成功；失败时若 isErrorReturn 返回错误字符串
// 注意：本系统客户通过 API 主动查询验证码，任何情况下都不回调客户
func HandleOrder(order *model.Order, apiParam ApiParam, isErrorReturn bool) (bool, string) {
	apiStatus := apiParam.TaskStatus
	vcode := apiParam.Vcode
	isExpired := apiParam.IsExpired
	imsi := apiParam.Imsi

	tableName := order.TableName
	taskID := order.TaskID
	userID := order.UserID
	orderIntegral := order.Integral
	status := order.Status
	phone := order.Phone
	createTime := order.CreateTime
	orderAfterIntegral := order.AfterIntegral
	sourceType := order.SourceType
	productID := order.ProductID

	// 只有获取中状态才需要处理
	if status != 0 {
		return true, ""
	}
	if status == apiStatus {
		return true, ""
	}

	isRepeat := false
	now := time.Now().Unix()

	db := database.DB()
	err := db.Transaction(func(tx *gorm.DB) error {
		// 1、修改订单状态
		updateOrder := map[string]interface{}{
			"phone_code":  vcode,
			"status":      apiStatus,
			"imsi":        imsi,
			"update_time": now,
			"is_expired":  isExpired,
		}
		if apiStatus == 2 || apiStatus == 3 {
			updateOrder["return_integral"] = orderIntegral
		}

		res := tx.Table(tableName).
			Where("task_id = ? AND status <> ? AND status = 0", taskID, apiStatus).
			Updates(updateOrder)
		if res.Error != nil {
			return res.Error
		}
		if res.RowsAffected == 0 {
			// 已完成但订单已超时的重复处理场景
			if apiStatus == 1 && createTime+300 < now {
				var tempStatus int
				if err := tx.Table(tableName).Select("status").Where("task_id = ?", taskID).Scan(&tempStatus).Error; err != nil {
					return err
				}
				if tempStatus != 1 {
					core.Logf("order_repeat", "订单已完成重复处理，订单原先状态为：%d，订单task_id：%s，api_status: %d", tempStatus, taskID, apiStatus)
					updateOrder["return_integral"] = 0
					res2 := tx.Table(tableName).
						Where("task_id = ? AND status <> ?", taskID, apiStatus).
						Updates(updateOrder)
					if res2.Error != nil {
						return res2.Error
					}
					if res2.RowsAffected == 0 {
						return errors.New("重复处理逻辑，修改订单状态失败")
					}
					isRepeat = true
				} else {
					return errors.New("订单已完成")
				}
			} else {
				return errors.New("修改订单状态失败")
			}
		}

		// 2、处理 order_before 预扣款记录
		beforeStatus := 2
		if apiStatus == 1 {
			beforeStatus = 1
		}
		res = tx.Table("order_before").
			Where("task_id = ?", taskID).
			Updates(map[string]interface{}{
				"status":      beforeStatus,
				"update_time": now,
			})
		if res.Error != nil {
			return res.Error
		}
		if res.RowsAffected == 0 {
			return errors.New("order_before表状态修改失败")
		}

		if apiStatus == 1 {
			// 资源方八：更新号码池为已完成
			if sourceType == 8 {
				poolTable := PoolTableName(productID)
				poolPhone := strings.TrimPrefix(phone, "+")
				res = tx.Table(poolTable).
					Where("phone = ? AND status = 1", poolPhone).
					Updates(map[string]interface{}{
						"status":      2,
						"update_time": now,
					})
				if res.Error != nil {
					return res.Error
				}
				if res.RowsAffected == 0 {
					return fmt.Errorf("import_pool表状态修改失败,api_status=>%d", apiStatus)
				}
			}

			// 锁行查询用户积分
			var user model.User
			if err := tx.Table("user").Where("id = ?", userID).Clauses(clause.Locking{Strength: "UPDATE"}).First(&user).Error; err != nil {
				return err
			}
			oldIntegral := user.Integral

			if orderIntegral > 0 {
				newIntegral := oldIntegral - int64(orderIntegral)
				if isRepeat && newIntegral < 0 {
					core.Logf("order_repeat", "订单已完成重复处理，订单task_id：%s，用户积分不够，不处理", taskID)
					return errors.New("重复处理逻辑，用户积分不足")
				}

				res = tx.Table("user").Where("id = ?", userID).Updates(map[string]interface{}{
					"integral":    newIntegral,
					"update_time": now,
				})
				if res.Error != nil {
					return res.Error
				}
				if res.RowsAffected == 0 {
					return errors.New("预处理逻辑，修改用户积分失败")
				}

				// 添加用户消费日志
				logParam := model.UserRecharge{
					UserID:         userID,
					Type:           3,
					ProductID:      productID,
					ChannelID:      order.ChannelID,
					Integral:       -orderIntegral,
					OrderName:      taskID,
					OrderSn:        taskID,
					OrderTime:      createTime,
					Remark:         "下单成功获取验证码",
					BeforeIntegral: oldIntegral,
					AfterIntegral:  newIntegral,
					CreateTime:     now,
				}
				if err := tx.Table("user_recharge").Create(&logParam).Error; err != nil {
					return errors.New("预处理逻辑，添加订单积分返还消费日志失败")
				}

				SyncRedisUserIntegral(userID, newIntegral)

				if !isRepeat {
					// 冻结积分扣减（低余额时校验同步）
					if newIntegral < 2000 || orderAfterIntegral < 2000 {
						freezing := GetRedisUserFreezingIntegral(userID)
						dbFreezing := DbFreezingIntegral(tx, userID)
						if abs64(newIntegral-dbFreezing) <= int64(orderIntegral*3) ||
							newIntegral < 0 || freezing < 0 || newIntegral < freezing ||
							abs64(newIntegral-freezing) <= int64(orderIntegral*3) || freezing < dbFreezing {
							core.Logf("sync_integral", "订单已完成，直接同步冻结积分，user_id: %d, integral: %d, new_freezing: %d, old_freezing: %d, after: %d", userID, newIntegral, dbFreezing, freezing, orderAfterIntegral)
							SyncRedisUserFreezingIntegral(userID, dbFreezing)
						} else {
							DecrRedisUserFreezingIntegral(userID, int64(orderIntegral))
						}
					} else {
						DecrRedisUserFreezingIntegral(userID, int64(orderIntegral))
					}
				}
			}
		} else if apiStatus == 2 || apiStatus == 3 {
			// 过期、已取消
			if apiStatus == 2 && sourceType == 8 {
				poolTable := PoolTableName(productID)
				poolPhone := strings.TrimPrefix(phone, "+")
				var used3 int
				err := tx.Table(poolTable).Select("used3").Where("phone = ?", poolPhone).Scan(&used3).Error
				if err == nil {
					newPoolStatus := 0
					if used3 != 0 {
						newPoolStatus = 3
					}
					res = tx.Table(poolTable).
						Where("phone = ? AND status = 1", poolPhone).
						Updates(map[string]interface{}{
							"status":      newPoolStatus,
							"update_time": now,
						})
					if res.Error != nil {
						return res.Error
					}
					if res.RowsAffected == 0 {
						return fmt.Errorf("import_pool表状态修改失败,api_status=>%d", apiStatus)
					}
				}
			}
			DecrRedisUserFreezingIntegral(userID, int64(orderIntegral))
		}

		// 3、同步 redis 订单数据
		newOrder := *order
		newOrder.PhoneCode = vcode
		newOrder.Status = apiStatus
		newOrder.UpdateTime = now
		newOrder.IsExpired = isExpired
		if apiStatus == 2 || apiStatus == 3 {
			newOrder.ReturnIntegral = orderIntegral
		}
		if isRepeat {
			newOrder.ReturnIntegral = 0
		}
		SyncRedisOrder(&newOrder)

		return nil
	})

	if err != nil {
		core.Logf("api", "订单逻辑处理报错，source_task_id：%s，task_id：%s，api_status: %d, err：%v", order.SourceTaskID, taskID, apiStatus, err)
		if isErrorReturn {
			return false, err.Error()
		}
		return false, ""
	}

	return true, ""
}

// ReleasePhone 释放手机号（资源方一）
func ReleasePhone(order *model.Order, channelCfg map[int]model.ChannelConfig) bool {
	ch := ChannelOf(order.ChannelID, channelCfg)
	api := provider.ApiOne{}
	res, err := api.ReleasePhone(map[string]interface{}{
		"phone": order.Phone,
	}, provider.Channel{Channel: ch.Channel, SecretKey: ch.SecretKey, CurlIP: ch.CurlIP})
	if err != nil {
		core.Logf("api", "释放手机号请求报错，channel_id：%d，phone：%s，source_task_id：%s，task_id：%s，err：%v", order.ChannelID, order.Phone, order.SourceTaskID, order.TaskID, err)
		return false
	}
	code := intVal(res["code"], -1)
	if code != 0 {
		core.Logf("api", "释放手机号报错，channel_id：%d，phone：%s，source_task_id：%s，task_id：%s，返回: %v", order.ChannelID, order.Phone, order.SourceTaskID, order.TaskID, res)
		return false
	}
	return true
}

// ChannelOf 从渠道配置 map 中取单个渠道，不存在返回零值
func ChannelOf(channelID int, cfg map[int]model.ChannelConfig) model.ChannelConfig {
	if c, ok := cfg[channelID]; ok {
		return c
	}
	return model.ChannelConfig{}
}

// PoolTableName 号码池表名（对齐 getPoolTableName）
func PoolTableName(productID int) string {
	suffix := ""
	switch productID {
	case 1, 2, 1865:
		suffix = "wa"
	case 5:
		suffix = "tg"
	case 6:
		suffix = "google"
	case 132, 1861:
		suffix = "gms"
	}
	return "import_pool_" + suffix
}

// abs64 绝对值
func abs64(v int64) int64 {
	if v < 0 {
		return -v
	}
	return v
}

// intVal 从 map 中取 int（容错 float64/string）
func intVal(v interface{}, def int) int {
	switch t := v.(type) {
	case float64:
		return int(t)
	case int:
		return t
	case int64:
		return int(t)
	case string:
		var n int
		if _, err := fmt.Sscanf(t, "%d", &n); err == nil {
			return n
		}
	}
	return def
}
