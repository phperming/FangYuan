package service

import (
	"context"
	"encoding/json"
	"fmt"
	"strings"
	"time"

	"sms-api/internal/store"
	"sms-api/internal/upstream"
)

// ---- 配置/数据读取：本地缓存 -> Redis -> MySQL（三级，对齐 PHP Table->Redis->DB）----

// GetUser 用户鉴权信息
func (s *Service) GetUser(ctx context.Context, uid int64) (*User, error) {
	key := store.UserKey(uid)
	if v, ok := s.local.Get(key); ok {
		if u, ok2 := v.(*User); ok2 {
			return u, nil
		}
	}
	rdb := s.rdb.Client()
	data, err := rdb.Get(ctx, key).Bytes()
	if err != nil || len(data) == 0 {
		row, qerr := s.queryOne(ctx, fmt.Sprintf(
			"SELECT a.id AS user_id, a.username, a.status, a.is_integral_mark, a.is_mark, b.api_token FROM user AS a LEFT JOIN user_secret AS b ON a.id = b.user_id WHERE a.id = %d", uid))
		if qerr != nil || row == nil {
			return nil, qerr
		}
		u := &User{}
		fill(u, row)
		data = marshalLoose(u)
		rdb.Set(ctx, key, data, 0)
	}
	m, err := looseJSON(data)
	if err != nil {
		return nil, nil // 缓存数据异常按无用户处理（对齐 PHP json_decode 失败为 null）
	}
	u := &User{}
	fill(u, m)
	s.local.Set(key, u, ttlUserKey*time.Second)
	return u, nil
}

// SyncUser 同步用户到 Redis 和本地缓存（对齐 PHP syncRedisUser）
// isIntegralMark/isMark 非 0 时先写库；返回 DB 最新用户（传 0,0 仅刷新缓存，用于复核）
func (s *Service) SyncUser(ctx context.Context, uid int64, isIntegralMark, isMark int) (*User, error) {
	db := s.db.DB()
	if isIntegralMark != 0 {
		if _, err := db.ExecContext(ctx, fmt.Sprintf("UPDATE user SET is_integral_mark = %d WHERE id = %d", isIntegralMark, uid)); err != nil {
			return nil, err
		}
	}
	if isMark != 0 {
		if _, err := db.ExecContext(ctx, fmt.Sprintf("UPDATE user SET is_mark = %d WHERE id = %d", isMark, uid)); err != nil {
			return nil, err
		}
	}
	row, err := s.queryOne(ctx, fmt.Sprintf(
		"SELECT a.id AS user_id, a.username, a.status, a.is_integral_mark, a.is_mark, b.api_token FROM user AS a LEFT JOIN user_secret AS b ON a.id = b.user_id WHERE a.id = %d", uid))
	if err != nil {
		return nil, err
	}
	u := &User{}
	if row != nil {
		fill(u, row)
	}
	data := marshalLoose(u)
	s.rdb.Client().Set(ctx, store.UserKey(uid), data, 0)
	s.local.Set(store.UserKey(uid), u, ttlUserKey*time.Second)
	return u, nil
}

// GetChannelByID 渠道配置（含限号产品 config_pids）
func (s *Service) GetChannelByID(ctx context.Context, channelID int) (*ChannelConfig, error) {
	key := store.ChannelMapKey(channelID)
	if v, ok := s.local.Get(key); ok {
		if c, ok2 := v.(*ChannelConfig); ok2 {
			return c, nil
		}
	}
	rdb := s.rdb.Client()
	data, err := rdb.Get(ctx, key).Bytes()
	if err != nil || len(data) == 0 {
		row, qerr := s.queryOne(ctx, fmt.Sprintf(
			"SELECT `name`, `channel`, `secretkey`, `status`, `source_type`, `limit_pids`, `curl_ip`, `cp`, `chn`, `req_rate`, `is_fetch_log` FROM `channel_config` WHERE id = %d", channelID))
		if qerr != nil || row == nil {
			return nil, qerr
		}
		limitRows, _ := s.queryAll(ctx, fmt.Sprintf(
			"SELECT `product_id` FROM `channel_config_limit` WHERE `channel_id` = %d AND `status` = 1", channelID))
		pids := make([]string, 0, len(limitRows))
		for _, r := range limitRows {
			pids = append(pids, toStr(r["product_id"]))
		}
		row["config_pids"] = strings.Join(pids, ",")
		c := &ChannelConfig{}
		fill(c, row)
		data = marshalLoose(c)
		rdb.Set(ctx, key, data, 0)
	}
	m, err := looseJSON(data)
	if err != nil {
		return nil, nil
	}
	c := &ChannelConfig{}
	fill(c, m)
	s.local.Set(key, c, ttlChannelMap*time.Second)
	return c, nil
}

// GetProductPriceOne 用户单产品价格配置（含国家价格解析）
func (s *Service) GetProductPriceOne(ctx context.Context, uid int64, pid int) (*ProductPrice, error) {
	key := store.UserProductsKey(uid, pid)
	if v, ok := s.local.Get(key); ok {
		if p, ok2 := v.(*ProductPrice); ok2 {
			return p, nil
		}
	}
	rdb := s.rdb.Client()
	data, err := rdb.Get(ctx, key).Bytes()
	if err != nil || len(data) == 0 {
		row, qerr := s.queryOne(ctx, fmt.Sprintf(
			"SELECT a.channel_ids, a.price, a.max_limit, a.cw_map, a.nw_cfg, a.cp_cfg, a.chn_cfg, b.api_pid, b.p2, b.p3, b.p4, b.p5, b.p6, b.p7, b.p8, b.p9, b.p10, b.p11, b.p12, b.p13, b.p14, b.p15, b.p16, b.p17, b.p18 FROM user_products_price a LEFT JOIN products b ON a.product_id = b.product_id WHERE a.user_id = %d AND a.status = 1 AND a.product_id = %d", uid, pid))
		if qerr != nil || row == nil {
			return nil, qerr
		}
		p := &ProductPrice{}
		fill(p, row)
		data = marshalLoose(p)
		rdb.Set(ctx, key, data, 0)
	}
	m, err := looseJSON(data)
	if err != nil {
		return nil, nil
	}
	p := &ProductPrice{}
	fill(p, m)
	parseCountryPrice(p)
	s.local.Set(key, p, ttlUserProducts*time.Second)
	return p, nil
}

// parseCountryPrice 解析 cp_cfg："US_TH-15,UK-20" -> {US:15, TH:15, UK:20}
func parseCountryPrice(p *ProductPrice) {
	p.CountryPrice = map[string]int{}
	if p.CpCfg == "" {
		return
	}
	for _, seg := range strings.Split(p.CpCfg, ",") {
		kv := strings.SplitN(seg, "-", 2)
		if len(kv) != 2 {
			continue
		}
		price := toInt(kv[1], 0)
		for _, country := range strings.Split(kv[0], "_") {
			p.CountryPrice[country] = price
		}
	}
}

// GetProductPriceAll 用户全部产品价格
func (s *Service) GetProductPriceAll(ctx context.Context, uid int64) ([]map[string]any, error) {
	key := store.UserProductsPriceKey(uid)
	rdb := s.rdb.Client()
	data, err := rdb.Get(ctx, key).Bytes()
	if err != nil || len(data) == 0 {
		rows, qerr := s.queryAll(ctx, fmt.Sprintf(
			"SELECT a.id, a.user_id, a.product_id, a.channel_ids, a.price, a.max_limit, b.api_pid, b.p2, b.p3, b.p4, b.p5, b.p6 FROM user_products_price a LEFT JOIN products b ON a.product_id = b.product_id WHERE a.user_id = %d AND a.status = 1", uid))
		if qerr != nil {
			return nil, qerr
		}
		data = marshalLoose(rows)
		if len(rows) > 0 {
			rdb.Set(ctx, key, data, 0)
		}
	}
	var out []map[string]any
	if jerr := jsonUnmarshal(data, &out); jerr != nil {
		return nil, nil
	}
	return out, nil
}

// GetOrder 订单：Redis -> 当月表 -> 上月表
func (s *Service) GetOrder(ctx context.Context, taskID string) (*Order, error) {
	key := store.UserOrderKey(taskID)
	rdb := s.rdb.Client()
	data, err := rdb.Get(ctx, key).Bytes()
	if err == nil && len(data) > 0 {
		if m, jerr := looseJSON(data); jerr == nil {
			o := &Order{}
			fill(o, m)
			return o, nil
		}
	}
	// 查库（当月 + 上月）；表名由 Month() 生成（order_yyyymm），task_id 走参数化
	row, qerr := s.queryOneArgs(ctx, fmt.Sprintf("SELECT * FROM order_%s WHERE task_id = ?", Month()), taskID)
	if (qerr != nil || row == nil) && Month() > "202308" {
		row, qerr = s.queryOneArgs(ctx, fmt.Sprintf("SELECT * FROM order_%s WHERE task_id = ?", LastMonth()), taskID)
	}
	if qerr != nil || row == nil {
		return nil, qerr
	}
	o := &Order{}
	fill(o, row)
	return o, nil
}

// SaveOrder 订单写 Redis（6h）
func (s *Service) SaveOrder(ctx context.Context, o *Order) {
	s.rdb.Client().Set(ctx, store.UserOrderKey(o.TaskID), marshalLoose(o), orderRedisTTL*time.Second)
}

// queryOne/queryAll 小封装。凡涉及外部输入（task_id、字符串参数）一律走 Args 参数化版本，
// 禁止把用户输入拼进 query 字符串（曾导致 task_id SQL 注入）。
func (s *Service) queryOne(ctx context.Context, query string) (map[string]any, error) {
	return s.queryOneArgs(ctx, query)
}

func (s *Service) queryAll(ctx context.Context, query string) ([]map[string]any, error) {
	return s.queryAllArgs(ctx, query)
}

func (s *Service) queryOneArgs(ctx context.Context, query string, args ...any) (map[string]any, error) {
	rows, err := s.db.DB().QueryContext(ctx, query, args...)
	if err != nil {
		return nil, err
	}
	defer rows.Close()
	maps, err := rowsToMaps(rows)
	if err != nil || len(maps) == 0 {
		return nil, err
	}
	return maps[0], nil
}

func (s *Service) queryAllArgs(ctx context.Context, query string, args ...any) ([]map[string]any, error) {
	rows, err := s.db.DB().QueryContext(ctx, query, args...)
	if err != nil {
		return nil, err
	}
	defer rows.Close()
	return rowsToMaps(rows)
}

func jsonUnmarshal(data []byte, v any) error {
	if len(data) == 0 {
		return nil
	}
	return json.Unmarshal(data, v)
}

// apiChannel 组装资源方渠道信息
func apiChannelOf(c *ChannelConfig) upstream.Channel {
	return upstream.Channel{Channel: c.Channel, SecretKey: c.SecretKey, CurlIP: c.CurlIP, FetchLog: c.IsFetchLog == 1}
}
