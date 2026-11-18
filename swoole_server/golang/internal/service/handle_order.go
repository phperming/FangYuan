package service

import (
	"context"
	"database/sql"
	"fmt"
	"time"

	"sms-api/internal/upstream"
)

// HandleOrder 订单状态处理（1完成 2过期 3取消），对齐 PHP BaseService::handleOrder
// apiStatus: 1完成 2过期 3取消；isCallbackSend 为 true 且成功时回调客户
func (s *Service) HandleOrder(ctx context.Context, order *Order, apiStatus int, vcode, imsi string, isExpired int, isCallbackSend bool) bool {
	if order.Status != 0 {
		return true
	}
	if order.Status == apiStatus {
		return true
	}

	tableName := order.TableName
	if !validOrderTable(tableName) {
		s.log.Errorf("HandleOrder 非法订单表名: task_id=%s table=%q", order.TaskID, tableName)
		return false
	}
	taskID := order.TaskID
	userID := order.UserID
	orderIntegral := order.Integral
	phone := order.Phone
	callback := order.Callback

	returnIntegral := 0
	if apiStatus == 2 || apiStatus == 3 {
		returnIntegral = orderIntegral
	}
	now := Unix()

	// 事务内计算、提交后同步 Redis 的值（闭包捕获，并发安全）
	var newIntegral int

	txErr := s.db.InTx(ctx, func(tx *sql.Tx) error {
		// 1、条件更新订单：只有"获取中"状态能流转，天然防并发重复结算
		res, err := tx.ExecContext(ctx, fmt.Sprintf(
			"UPDATE %s SET phone_code = ?, status = ?, update_time = ?, return_integral = ?, is_expired = ? WHERE task_id = ? AND status <> ? AND status = 0",
			tableName), vcode, apiStatus, now, returnIntegral, isExpired, taskID, apiStatus)
		if err != nil {
			return err
		}
		if n, _ := res.RowsAffected(); n == 0 {
			return fmt.Errorf("修改订单状态失败")
		}

		// 2、预扣款记录状态
		beforeStatus := 2
		if apiStatus == 1 {
			beforeStatus = 1
		}
		res, err = tx.ExecContext(ctx,
			"UPDATE order_before SET status = ?, update_time = ? WHERE task_id = ?",
			beforeStatus, now, taskID)
		if err != nil {
			return err
		}
		if n, _ := res.RowsAffected(); n == 0 {
			return fmt.Errorf("order_before表状态修改失败")
		}

		if apiStatus == 1 && orderIntegral > 0 {
			// 3、条件扣款：integral >= 订单额 才更新成功，无需 SELECT FOR UPDATE
			res, err = tx.ExecContext(ctx,
				"UPDATE `user` SET integral = integral - ?, update_time = ? WHERE id = ? AND integral >= ?",
				orderIntegral, now, userID, orderIntegral)
			if err != nil {
				return err
			}
			if n, _ := res.RowsAffected(); n == 0 {
				return fmt.Errorf("预处理逻辑，修改用户积分失败")
			}
			if err := tx.QueryRowContext(ctx, "SELECT integral FROM `user` WHERE id = ?", userID).Scan(&newIntegral); err != nil {
				return err
			}
			// 4、消费日志
			if _, err := tx.ExecContext(ctx,
				"INSERT INTO user_recharge (user_id, type, product_id, channel_id, integral, order_name, order_sn, order_time, remark, before_integral, after_integral, create_time) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)",
				userID, 3, order.ProductID, order.ChannelID, -orderIntegral, taskID, taskID, order.CreateTime, "下单成功获取验证码", newIntegral+orderIntegral, newIntegral, now); err != nil {
				return fmt.Errorf("预处理逻辑，添加订单积分返还消费日志失败")
			}
		}
		return nil
	})
	if txErr != nil {
		s.log.API(fmt.Sprintf("BaseService订单逻辑处理，正在处理订单task_id：%s，api_status: %d, 接口报错：%v", taskID, apiStatus, txErr))
		return false
	}

	// 事务提交后同步 Redis（不在本地事务内操作外部存储，保证一致性边界清晰）
	if apiStatus == 1 && orderIntegral > 0 {
		s.SetIntegral(ctx, userID, newIntegral)
		if newIntegral < 2000 || order.AfterIntegral < 2000 {
			// 对齐 PHP 低余额时重算 order_before 冻结值再决定同步策略
			dbFreezing, ferr := s.freezingFromDB(ctx, userID)
			if ferr == nil {
				_, curFreezing, _ := s.rdb.GetIntegralPair(ctx, userID)
				if abs(newIntegral-dbFreezing) <= orderIntegral*3 || newIntegral < 0 || curFreezing < 0 || newIntegral < curFreezing || abs(newIntegral-curFreezing) <= orderIntegral*3 || curFreezing < dbFreezing {
					s.SetFreezing(ctx, userID, dbFreezing)
				} else {
					s.IncrFreezing(ctx, userID, -orderIntegral)
				}
			} else {
				s.IncrFreezing(ctx, userID, -orderIntegral)
			}
		} else {
			s.IncrFreezing(ctx, userID, -orderIntegral)
		}
	} else if apiStatus == 2 || apiStatus == 3 {
		s.IncrFreezing(ctx, userID, -orderIntegral)
	}

	// 5、回调通知（fire-and-forget，对齐 PHP requestCurlPOST）
	if callback != "" && isCallbackSend && vcode != "" && apiStatus == 1 {
		go s.notifyCallback(callback, taskID, phone, vcode, apiStatus)
	}

	// 6、同步订单到 Redis
	order.PhoneCode = vcode
	order.Status = apiStatus
	order.UpdateTime = now
	order.IsExpired = isExpired
	order.ReturnIntegral = returnIntegral
	if imsi != "" {
		order.IMSI = imsi
	}
	s.SaveOrder(ctx, order)
	return true
}

func (s *Service) freezingFromDB(ctx context.Context, uid int64) (int, error) {
	frow, ferr := s.queryOne(ctx, fmt.Sprintf(
		"SELECT SUM(`freezing_integral`) AS think_sum FROM `order_before` WHERE `user_id` = %d AND `status` = 0", uid))
	if ferr != nil || frow == nil {
		return 0, ferr
	}
	return toInt(frow["think_sum"], 0), nil
}

func abs(v int) int {
	if v < 0 {
		return -v
	}
	return v
}

// notifyCallback 客户回调通知（对齐 PHP requestCurlPOST，Content-Type form）
func (s *Service) notifyCallback(callback, taskID, phone, vcode string, status int) {
	form := map[string]string{
		"Code": "0", "ErrMsg": "success", "task_id": taskID,
		"phone": phone, "phone_code": vcode, "status": fmt.Sprint(status),
	}
	ctx, cancel := context.WithTimeout(context.Background(), 15*time.Second)
	defer cancel()
	if _, err := s.upstream.DoPostForm(ctx, 0, callback, form, upstream.Channel{}, 15*time.Second); err != nil {
		s.log.API(fmt.Sprintf("回调客户失败：task_id=%s, callback=%s, err=%v", taskID, callback, err))
	}
}
