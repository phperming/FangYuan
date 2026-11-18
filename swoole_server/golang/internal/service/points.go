package service

import (
	"context"
	"fmt"

	"sms-api/internal/store"
)

// GetUserIntegral 用户积分+冻结积分（Redis 双零回源 DB，对齐 PHP getUserIntegral）
func (s *Service) GetUserIntegral(ctx context.Context, uid int64) (integral, freezing int, err error) {
	integral, freezing, err = s.rdb.GetIntegralPair(ctx, uid)
	if err != nil {
		return 0, 0, err
	}
	if integral == 0 && freezing == 0 {
		// 回源数据库
		dbIntegral, dbFreezing, derr := s.getDbUserIntegral(ctx, uid)
		if derr != nil {
			return integral, freezing, nil // 对齐 PHP：DB 查询失败时容忍
		}
		integral, freezing = dbIntegral, dbFreezing
		// 仍是双零才回写，防并发覆盖
		if cur, curF, _ := s.rdb.GetIntegralPair(ctx, uid); cur == 0 && curF == 0 {
			s.rdb.SetIntegral(ctx, uid, integral)
			s.rdb.SetFreezing(ctx, uid, freezing)
		}
	}
	return integral, freezing, nil
}

// getDbUserIntegral DB 查积分与 order_before 在途冻结合计
func (s *Service) getDbUserIntegral(ctx context.Context, uid int64) (int, int, error) {
	row, err := s.queryOne(ctx, fmt.Sprintf("SELECT `integral` FROM `user` WHERE `id` = %d", uid))
	if err != nil || row == nil {
		return 0, 0, err
	}
	integral := toInt(row["integral"], 0)
	frow, ferr := s.queryOne(ctx, fmt.Sprintf(
		"SELECT SUM(`freezing_integral`) AS think_sum FROM `order_before` WHERE `user_id` = %d AND `status` = 0", uid))
	if ferr != nil || frow == nil {
		return integral, 0, nil
	}
	return integral, toInt(frow["think_sum"], 0), nil
}

// SyncFreezingFromDB 冻结积分为负/异常时从 order_before 重算（对齐 PHP 冻结锁内同步逻辑）
func (s *Service) SyncFreezingFromDB(ctx context.Context, uid int64) (int, error) {
	frow, ferr := s.queryOne(ctx, fmt.Sprintf(
		"SELECT SUM(`freezing_integral`) AS think_sum FROM `order_before` WHERE `user_id` = %d AND `status` = 0", uid))
	if ferr != nil || frow == nil {
		return 0, ferr
	}
	v := toInt(frow["think_sum"], 0)
	s.rdb.SetFreezing(ctx, uid, v)
	return v, nil
}

// CheckAndFreeze 原子校验并冻结积分
func (s *Service) CheckAndFreeze(ctx context.Context, uid int64, price int) (code int, err error) {
	code, _, _, err = s.rdb.CheckAndFreeze(ctx, uid, price)
	return code, err
}

// IncrFreezing 冻结积分增减
func (s *Service) IncrFreezing(ctx context.Context, uid int64, delta int) (int, error) {
	return s.rdb.IncrFreezing(ctx, uid, delta)
}

// SetIntegral 直接设置积分（结算后同步 DB 最新值）
func (s *Service) SetIntegral(ctx context.Context, uid int64, v int) error {
	return s.rdb.SetIntegral(ctx, uid, v)
}

// SetFreezing 直接设置冻结积分
func (s *Service) SetFreezing(ctx context.Context, uid int64, v int) error {
	return s.rdb.SetFreezing(ctx, uid, v)
}

// UserIntegralKey 暴露给结算逻辑
func UserIntegralKey(uid int64) string { return store.UserIntegralKey(uid) }
func UserFreezingKey(uid int64) string { return store.UserFreezingIntegralKey(uid) }
