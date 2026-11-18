package service

import (
	"context"
	"errors"
	"strconv"
	"strings"

	"sms-api/internal/errno"
	"sms-api/internal/upstream"
)

// PhoneCode 获取验证码（对齐 PHP SmsApiService::phoneCode）
// 注意：仅在订单超过有效期后才向资源方查询（与 PHP 一致）
func (s *Service) PhoneCode(ctx context.Context, post map[string]string, uid int64) []byte {
	taskID := strings.TrimSpace(post["orderId"])
	if taskID == "" {
		return errno.JSON(1010, "orderId 必传", nil)
	}
	order, err := s.GetOrder(ctx, taskID)
	if err != nil || order == nil {
		return errno.JSON(1018, "", nil)
	}
	if order.UserID != uid {
		return errno.JSON(2003, "", nil)
	}
	if order.Status == 2 {
		return errno.JSON(3004, "", nil)
	}
	if order.Status == 3 {
		return errno.JSON(3006, "", nil)
	}

	sourceType := order.SourceType
	status := order.Status
	phone := order.Phone
	phoneCode := order.PhoneCode
	imsi := order.IMSI

	// 有效期：资源方5/6 用 360s，其余 300s
	validSec := s.cfg.Pool.SourceOneValidSec
	if sourceType == 5 || sourceType == 6 {
		validSec = s.cfg.Pool.SourceTwoValidSec
	}
	deadline := order.CreateTime + int64(validSec)

	if status == 0 && deadline <= Unix() {
		vcode := ""
		// 先查 order_success_code 兜底表
		row, _ := s.queryOneArgs(ctx, "SELECT * FROM `order_success_code` WHERE `task_id` = ?", taskID)
		if row != nil && toStr(row["vcode"]) != "" {
			vcode = toStr(row["vcode"])
		} else if row == nil {
			// 再查资源方
			channelCfg, _ := s.GetChannelByID(ctx, order.ChannelID)
			if channelCfg != nil {
				prov := s.providers[sourceType]
				if prov != nil {
					v, ierr := s.callSourceCode(ctx, prov, sourceType, order, channelCfg)
					if ierr == nil {
						vcode = v.Code
						if v.IMSI != "" {
							imsi = v.IMSI
						}
					}
				}
			}
		}

		isHandleOrder := true
		newStatus := 0
		isExpired := 0
		if vcode == "" {
			// 已过期且无码
			if deadline <= Unix() {
				newStatus = 2
				if sourceType == 1 || sourceType == 2 {
					s.handleReleasePhone(ctx, order, nil)
				}
			} else {
				isHandleOrder = false
			}
		} else {
			newStatus = 1
			isExpired = 1
		}

		if isHandleOrder {
			s.HandleOrder(ctx, order, newStatus, vcode, imsi, isExpired, false)
		}
		phoneCode = vcode
	}

	data := map[string]string{"phone": phone, "smsCode": phoneCode}
	if phoneCode != "" {
		return errno.JSON(0, "success", data)
	}
	return errno.JSON(1020, "", data)
}

// callSourceCode 按资源方查询验证码（参数映射对齐 PHP phoneCode() 各分支）
func (s *Service) callSourceCode(ctx context.Context, prov upstream.Provider, sourceType int, order *Order, ch *ChannelConfig) (upstream.SMSCode, error) {
	p := upstream.OrderParam{
		Pid:         s.codePidParam(sourceType, order),
		CountryCode: order.CountryCode,
	}
	apiCh := upstream.Channel{Channel: ch.Channel, SecretKey: ch.SecretKey, CurlIP: ch.CurlIP, FetchLog: ch.IsFetchLog == 1, TaskID: order.TaskID}
	res, err := prov.GetCode(ctx, order.SourceTaskID, order.Phone, p, apiCh)
	if err != nil {
		return res, err
	}
	// 资源方 3/4/11/17 需要正则提取验证码
	switch sourceType {
	case 3, 4, 11, 17:
		res.Code = MatchCode(order.ProductID, res.Code)
	}
	return res, nil
}

// codePidParam 部分资源方取码还需要产品映射参数（对齐 PHP 里 getRedisUserProductsPriceOne 再取 p14/p16）
func (s *Service) codePidParam(sourceType int, order *Order) string {
	switch sourceType {
	case 14:
		cfg, err := s.GetProductPriceOne(context.Background(), order.UserID, order.ProductID)
		if err == nil && cfg != nil {
			return cfg.P14
		}
	case 16:
		cfg, err := s.GetProductPriceOne(context.Background(), order.UserID, order.ProductID)
		if err == nil && cfg != nil {
			return cfg.P16
		}
	}
	return ""
}

// MatchCode 正则提取验证码（对齐 PHP matchCode/pregMatchCode）
func MatchCode(productID int, codeMsg string) string {
	if codeMsg == "" {
		return ""
	}
	code := pregMatchCode(productID, codeMsg)
	if code == "" {
		replaced := strings.NewReplacer(" ", "", "-", "").Replace(codeMsg)
		code = pregMatchCode(productID, replaced)
	}
	return code
}

func pregMatchCode(productID int, msg string) string {
	var re string
	switch {
	case productID == 1 || productID == 2 || productID == 151 || productID == 1865:
		if m := matchFirst(msg, `\d\d\d-\d\d\d`); m != "" {
			return m
		}
		re = `\d{6}`
	case productID == 4 || productID == 5 || productID == 152 || productID == 153:
		re = `\d{5}`
	default:
		re = `\d{6}`
	}
	return matchFirst(msg, re)
}

// matchFirst 返回正则首个匹配（对齐 PHP preg_match $matches[0]）
func matchFirst(s, pattern string) string {
	re := getRegexp(pattern)
	return re.FindString(s)
}

// ReleasePhone 释放手机号（对齐 PHP SmsApiService::releasePhone）
func (s *Service) ReleasePhone(ctx context.Context, post map[string]string, uid int64) []byte {
	taskID := strings.TrimSpace(post["orderId"])
	if taskID == "" {
		return errno.JSON(1010, "orderId 必传", nil)
	}
	s.log.Info("releasePhone", "releasePhone：orderId="+taskID)

	order, err := s.GetOrder(ctx, taskID)
	if err != nil || order == nil {
		return errno.JSON(1021, "", nil)
	}
	// 越权防护：只允许操作本人的订单（对齐 PhoneCode，防止遍历 orderId 取消他人订单）
	if order.UserID != uid {
		return errno.JSON(2003, "", nil)
	}
	if order.Status != 0 {
		return errno.JSON(1019, "", nil)
	}
	// 对齐 PHP：仅资源方五不支持释放
	if order.SourceType == 5 {
		return errno.JSON(1023, "", nil)
	}

	if s.handleReleasePhone(ctx, order, nil) {
		s.HandleOrder(ctx, order, 3, "", "", 0, false)
		return errno.JSON(0, "", nil)
	}
	return errno.JSON(1000, "", nil)
}

// handleReleasePhone 调用资源方释放（对齐 PHP handleReleasePhone）
func (s *Service) handleReleasePhone(ctx context.Context, order *Order, channelCfg *ChannelConfig) bool {
	if channelCfg == nil {
		channelCfg, _ = s.GetChannelByID(ctx, order.ChannelID)
	}
	if channelCfg == nil {
		return false
	}
	prov := s.providers[order.SourceType]
	if prov == nil {
		return false
	}
	apiCh := upstream.Channel{Channel: channelCfg.Channel, SecretKey: channelCfg.SecretKey, CurlIP: channelCfg.CurlIP, FetchLog: channelCfg.IsFetchLog == 1, TaskID: order.TaskID}
	p := upstream.OrderParam{CountryCode: order.CountryCode}
	// 资源方16释放需要按产品映射 pid（对齐 PHP pidMap）
	if order.SourceType == 16 {
		pidMap := map[int]string{1: "0528", 2: "0107", 3: "0156", 4: "0257", 5: "6003", 10: "0148", 151: "6058"}
		p.Pid = pidMap[order.ProductID]
	}
	if err := prov.Release(ctx, order.SourceTaskID, order.Phone, p, apiCh); err != nil {
		return false
	}
	return true
}

// UserInfo 用户积分信息（对齐 PHP userInfo）
func (s *Service) UserInfo(ctx context.Context, uid int64) []byte {
	// 顺带从 Redis 取一次用户信息（对齐 PHP 先 get user_key）
	s.rdb.Client().Get(ctx, UserIntegralKey(uid))
	integral, freezing, _ := s.GetUserIntegral(ctx, uid)
	data := map[string]int{"integral": integral, "freezeIntegral": freezing}
	return errno.JSON(0, "success", data)
}

// GetPrice 用户配置价格（对齐 PHP getPrice）
func (s *Service) GetPrice(ctx context.Context, post map[string]string, uid int64) []byte {
	pidStr := strings.TrimSpace(post["product_id"])
	out := []map[string]any{}
	if pidStr != "" {
		pid, _ := strconv.Atoi(pidStr)
		cfg, err := s.GetProductPriceOne(ctx, uid, pid)
		if err == nil && cfg != nil {
			out = append(out, map[string]any{"pid": pid, "price": cfg.Price})
		}
	} else {
		rows, _ := s.GetProductPriceAll(ctx, uid)
		for _, r := range rows {
			out = append(out, map[string]any{
				"pid":   toInt(r["product_id"], 0),
				"price": toInt(r["price"], 0),
			})
		}
	}
	return errno.JSON(0, "success", out)
}

// 兼容：errors 包引用（ReleasePhone 内历史残留保护）
var _ = errors.Is
