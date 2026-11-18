package service

import (
	"context"
	"crypto/rand"
	"database/sql"
	"encoding/json"
	"errors"
	"fmt"
	mrand "math/rand"
	"net"
	"net/url"
	"strconv"
	"strings"

	"sms-api/internal/errno"
	"sms-api/internal/upstream"
)

// Order 下单（获取手机号），返回响应 JSON。u 为已通过鉴权的用户信息（对齐 PHP $this->is_mark 来自鉴权）
func (s *Service) Order(ctx context.Context, post map[string]string, u *User) []byte {
	uid, _ := strconv.ParseInt(strings.TrimSpace(post["clientId"]), 10, 64)
	productID, _ := strconv.Atoi(strings.TrimSpace(post["product_id"]))
	if productID <= 0 {
		return errno.JSON(1010, "pid 必传且为数字", nil)
	}
	callbackRaw := strings.TrimSpace(post["callback"])
	callback := ""
	if callbackRaw != "" {
		decoded, derr := url.QueryUnescape(callbackRaw)
		if derr == nil {
			callbackRaw = decoded
		}
		u, uerr := url.Parse(callbackRaw)
		if uerr != nil || !u.IsAbs() || !validCallbackURL(u) {
			return errno.JSON(1010, "callback 请输入有效url", nil)
		}
		callback = callbackRaw
	}

	countryCode := strings.ToUpper(strings.TrimSpace(post["country"]))
	if productID == 2 && countryCode == "IN" {
		return errno.JSON(2003, "", nil)
	}
	if productID == 5 && countryCode == "IN" {
		return errno.JSON(2003, "", nil)
	}
	if productID == 1 || productID == 4 {
		countryCode = "IN"
	}
	if countryCode == "AA" {
		countryCode = ""
	}

	// 用户产品价格
	priceCfg, err := s.GetProductPriceOne(ctx, uid, productID)
	if err != nil || priceCfg == nil {
		return errno.JSON(1011, "", nil)
	}
	enableChannelIDs := splitNonEmptyInt(priceCfg.ChannelIDs)
	if len(enableChannelIDs) == 0 {
		return errno.JSON(1013, "", nil)
	}
	price := priceCfg.Price
	if cp, ok := priceCfg.CountryPrice[countryCode]; ok && cp > 0 {
		price = cp
	}

	// is_mark 预检：Lua 原子校验，替代 PHP 的 SET NX 锁
	if u != nil && u.IsMark == 1 {
		code, _, _, lerr := s.rdb.CheckOnly(ctx, uid, price)
		if lerr == nil {
			switch code {
			case -1014:
				s.SyncUser(ctx, uid, 1, 0)
				return errno.JSON(1014, "", nil)
			case -2003:
				return errno.JSON(2003, "", nil)
			}
		}
	}

	// 客户项目数量限制
	if priceCfg.MaxLimit > 0 {
		if s.GetProductLimit(ctx, uid, productID) < 1 {
			s.log.Info("product_limit", fmt.Sprintf("项目数量限制：uid: %d, product_id: %d", uid, productID))
			return errno.JSON(2003, "", nil)
		}
	}

	// 国家权重
	if priceCfg.NwCfg != "" {
		nwMap := getDataMap(priceCfg.NwCfg)
		passWeight := 100
		if w, ok := nwMap["ALL"]; ok {
			passWeight = w
		}
		if countryCode != "" {
			if w, ok := nwMap[countryCode]; ok {
				passWeight = w
			}
		} else if w, ok := nwMap["AA"]; ok {
			passWeight = w
		}
		if passWeight < 100 && mrand.Intn(100)+1 > passWeight {
			s.log.Info("country_weight", fmt.Sprintf("国家权重限制：uid: %d, product_id: %d, country_code: %s, weight: %d", uid, productID, countryCode, passWeight))
			return errno.JSON(2003, "", nil)
		}
	}

	// 渠道选择
	var nextChannelID int
	if priceCfg.CwMap != "" {
		nextChannelID = chooseChannel(getDataMap(priceCfg.CwMap))
	} else {
		if len(enableChannelIDs) == 1 {
			nextChannelID = enableChannelIDs[0]
		} else {
			nextChannelID = enableChannelIDs[mrand.Intn(len(enableChannelIDs))]
		}
	}

	// 请求数统计（对齐 PHP：渠道选定后即统计）
	s.IncrRequestNum(uid, productID, nextChannelID, countryCode)

	var (
		phone          string
		sourceTaskID   string
		sourceType     int
		releaseTaskID  string
		poolData       *PoolData
		poolCountry    string
		isPoolHandle   bool
		isChannelLimit int
		nextChannelCfg *ChannelConfig
		imsi           string
	)

	// 提前拿号逻辑：渠道名含"转发"不走；产品1/2 且资源方999 才走（与 PHP 一致）
	nextChannelCfg, err = s.GetChannelByID(ctx, nextChannelID)
	if err != nil || nextChannelCfg == nil {
		s.IncrErrorRequestNum(uid, productID, nextChannelID, countryCode)
		return errno.JSON(1013, "", nil)
	}
	isZhuanfa := strings.Contains(nextChannelCfg.Name, "转发")

	if !isZhuanfa && (productID == 1 || productID == 2) && nextChannelCfg.SourceType == 999 {
		isSwitch := s.GetPoolSwitch(ctx)
		var whiteList []string
		if isSwitch == "1" {
			whiteList = splitNonEmpty(s.GetWhiteUser(ctx))
		}
		inWhite := len(whiteList) == 0 || containsStr(whiteList, strconv.FormatInt(uid, 10))
		if (isSwitch == "0" || isSwitch == "1") && inWhite {
			if isSwitch == "0" && nextChannelCfg.SourceType != 7 && !s.BeforeAllow(uid) {
				s.log.Info("ws_pool_limit", fmt.Sprintf("before_limit_num：uid: %d", uid))
				return errno.JSON(2003, "", nil)
			}
			poolCC := countryCode
			if poolCC == "" {
				poolCC = s.GetPoolRandomCountry(ctx, nextChannelCfg.SourceType)
			}
			for n := 0; n <= 20 && poolData == nil; n++ {
				poolData, _ = s.GetPoolData(ctx, poolCC, nextChannelCfg.SourceType, productID)
				if poolData == nil && countryCode == "" {
					if pd, _ := s.GetPoolData(ctx, "AA", nextChannelCfg.SourceType, productID); pd != nil {
						poolData = pd
						poolCC = "AA"
					}
				}
				if poolData != nil {
					poolCountry = poolCC
					sub := Unix() - poolData.Time
					s.SyncDelayed(ctx, sub)
					if sub >= 360 {
						s.log.Info("ws_pool_timeout", fmt.Sprintf("before_pool_fail：uid: %d, source_task_id: %s, sub_time: %d", uid, poolData.TaskID, sub))
						poolData = nil
						continue
					}
					isPoolHandle = true
					phone = poolData.Phone
					sourceTaskID = poolData.TaskID
					nextChannelID = poolData.ChannelID
					isChannelLimit = poolData.IsLimit
					sourceType = nextChannelCfg.SourceType
					releaseTaskID = sourceTaskID
					if isSwitch == "0" && nextChannelCfg.SourceType != 7 && !s.BeforeAllow(uid) {
						s.PushPoolData(ctx, poolData, poolCountry, sourceType, productID, false)
						return errno.JSON(2003, "", nil)
					}
					break
				}
				if isSwitch == "0" {
					return errno.JSON(2003, "", nil)
				}
				break
			}
		}
	}

	// 转发路径
	if !isPoolHandle {
		if nextChannelCfg.Status != 1 {
			s.IncrErrorRequestNum(uid, productID, nextChannelID, countryCode)
			return errno.JSON(2003, "", nil)
		}
		// 渠道限号产品
		limitPids := splitNonEmptyInt(nextChannelCfg.LimitPids)
		configPids := splitNonEmptyInt(nextChannelCfg.ConfigPids)
		if containsInt(limitPids, productID) {
			s.log.Info("channel_limit", fmt.Sprintf("渠道项目限制：uid: %d, product_id: %d, channel_id: %d", uid, productID, nextChannelID))
			return errno.JSON(2003, "", nil)
		}
		if containsInt(configPids, productID) {
			isChannelLimit = 1
		}
		// 请求通过率丢弃
		reqRate := nextChannelCfg.ReqRate
		if reqRate == 0 {
			reqRate = 100
		}
		if reqRate < 100 && mrand.Intn(101) >= reqRate {
			s.log.Info("req_rate_drop", fmt.Sprintf("转发率丢弃：uid: %d, product_id: %d, channel_id: %d, req_rate: %d", uid, productID, nextChannelID, reqRate))
			return errno.JSON(2003, "", nil)
		}
		// 渠道国家限制
		if nextChannelCfg.Chn != "" {
			chnArr := splitNonEmpty(nextChannelCfg.Chn)
			if countryCode != "" {
				if containsStr(chnArr, countryCode) {
					s.log.Info("channel_country_limit", fmt.Sprintf("渠道国家限制：uid: %d, country_code: %s, channel_id: %d", uid, countryCode, nextChannelID))
					return errno.JSON(2003, "", nil)
				}
			} else if containsStr(chnArr, "AA") {
				s.log.Info("channel_country_limit", fmt.Sprintf("渠道国家限制：uid: %d, country_code: AA, channel_id: %d", uid, nextChannelID))
				return errno.JSON(2003, "", nil)
			}
		}
		// 用户渠道国家限制 chn_cfg: {"1,2":"US,TH"}
		if priceCfg.ChnCfg != "" {
			var chnCfgArr map[string]string
			if json.Unmarshal([]byte(priceCfg.ChnCfg), &chnCfgArr) == nil {
				chnMap := map[int][]string{}
				for k, v := range chnCfgArr {
					for _, idStr := range strings.Split(k, ",") {
						if id, err := strconv.Atoi(strings.TrimSpace(idStr)); err == nil {
							chnMap[id] = splitNonEmpty(v)
						}
					}
				}
				if list, ok := chnMap[nextChannelID]; ok {
					if countryCode != "" {
						if containsStr(list, countryCode) {
							s.log.Info("user_channel_country_limit", fmt.Sprintf("用户渠道国家限制：uid: %d, product_id: %d, country_code: %s, channel_id: %d", uid, productID, countryCode, nextChannelID))
							return errno.JSON(2003, "", nil)
						}
					} else if containsStr(list, "AA") {
						s.log.Info("user_channel_country_limit", fmt.Sprintf("用户渠道国家限制：uid: %d, product_id: %d, country_code: AA, channel_id: %d", uid, productID, nextChannelID))
						return errno.JSON(2003, "", nil)
					}
				}
			}
		}

		sourceType = nextChannelCfg.SourceType
		prov := s.providers[sourceType]
		if prov == nil {
			s.IncrErrorRequestNum(uid, productID, nextChannelID, countryCode)
			return errno.JSON(1013, "", nil)
		}
		num, oerr := s.callSourceOrder(ctx, prov, sourceType, uid, productID, priceCfg, countryCode, apiChannelOf(nextChannelCfg))
		if oerr != nil {
			if !errors.Is(oerr, upstream.ErrNoNumber) || alwaysCountErrorStat(sourceType) {
				s.IncrErrorRequestNum(uid, productID, nextChannelID, countryCode)
			}
			if errors.Is(oerr, errProductNotExist) {
				return errno.JSON(1022, "", nil)
			}
			return errno.JSON(2003, "", nil)
		}
		phone = num.Phone
		sourceTaskID = num.SourceTaskID
		imsi = num.IMSI
		releaseTaskID = sourceTaskID
		if !strings.HasPrefix(phone, "+") {
			phone = "+" + phone
		}
	}

	if strings.Trim(phone, "+") == "" {
		return errno.JSON(2003, "", nil)
	}

	realCountryCode := countryCode
	if realCountryCode == "" {
		realCountryCode = GetCountryByPhone(phone)
	}

	// DB 事务：冻结积分 + 订单 + 预扣款记录
	order := &Order{
		TaskID:          strconv.Itoa(sourceType) + HourH() + sourceTaskID,
		SourceTaskID:    sourceTaskID,
		UserID:          uid,
		ProductID:       productID,
		ChannelID:       nextChannelID,
		CountryCode:     countryCode,
		RealCountryCode: realCountryCode,
		Phone:           phone,
		IMSI:            imsi,
		Callback:        callback,
		Integral:        price,
		SourceType:      sourceType,
		Status:          0,
		CreateTime:      Unix(),
		TableName:       "order_" + Month(),
	}

	freezeOK := false
	txErr := s.db.InTx(ctx, func(tx *sql.Tx) error {
		integral, freezing, gerr := s.GetUserIntegral(ctx, uid)
		if gerr != nil {
			return gerr
		}
		// 冻结积分为负：从 order_before 重算（对齐 PHP 同步逻辑，去掉分布式锁）
		if freezing < 0 {
			freezing, _ = s.SyncFreezingFromDB(ctx, uid)
		}
		// 原子校验+冻结（Lua 一次网络往返替代 PHP 锁+读+写多次往返）
		code, newIntegral, newFreezing, lerr := s.rdb.CheckAndFreeze(ctx, uid, price)
		if lerr != nil {
			return lerr
		}
		_ = newIntegral
		freezeOK = true
		if code == -1014 {
			s.SyncUser(ctx, uid, 1, 0)
			return errno.Err(1014)
		}
		if code == -2003 {
			s.SyncUser(ctx, uid, 0, 1)
			s.log.Info("user_is_mark_add", fmt.Sprintf("user_is_mark：uid: %d", uid))
			return errno.Err(1014)
		}
		_ = newFreezing
		beforeIntegral := integral + price - newFreezing
		afterIntegral := integral - newFreezing
		if beforeIntegral < 0 || afterIntegral < 0 {
			return errno.Err(1014)
		}
		order.BeforeIntegral = beforeIntegral
		order.AfterIntegral = afterIntegral

		if err := insertOrderTx(ctx, tx, order); err != nil {
			return err
		}
		if err := insertOrderBeforeTx(ctx, tx, order); err != nil {
			return err
		}
		s.SaveOrder(ctx, order)
		return nil
	})

	if txErr != nil {
		var code int
		if e, ok := txErr.(errno.BizError); ok {
			code = e.Code
		} else {
			s.log.Errorf("order tx error: uid=%d product=%d channel=%d err=%v", uid, productID, nextChannelID, txErr)
			code = 1016
		}
		// 回滚补偿
		if releaseTaskID != "" && phone != "" && poolData == nil && (sourceType == 1 || sourceType == 2) {
			s.handleReleasePhone(ctx, &Order{ChannelID: nextChannelID, Phone: phone, ProductID: productID,
				TaskID: order.TaskID, SourceType: sourceType, SourceTaskID: releaseTaskID}, nextChannelCfg)
			s.log.Info("orderRollBack", fmt.Sprintf("orderRollBack Release：uid=%d, phone=%s, code=%d", uid, phone, code))
		}
		if poolData != nil && code == 1014 {
			if Unix()-poolData.Time < 300 {
				checkLen := Unix()-poolData.Time >= 180
				s.PushPoolData(ctx, poolData, poolCountry, sourceType, productID, checkLen)
			}
		}
		if freezeOK && price > 0 {
			s.IncrFreezing(ctx, uid, -price)
		}
		return errno.JSON(code, "", nil)
	}

	// 事务后限额扣减
	if priceCfg.MaxLimit > 0 {
		s.DecrProductLimit(ctx, uid, productID)
	}
	if isChannelLimit == 1 {
		s.IncrChannelLimit(ctx, nextChannelID, productID)
	}

	s.log.Info("order", fmt.Sprintf("order：task_id => %s, phone => %s, uid => %d, is_pool_handle => %v", order.TaskID, phone, uid, isPoolHandle))

	data := map[string]string{"orderId": order.TaskID, "phone": phone}
	return errno.JSON(0, "success", data)
}

// errProductNotExist 资源方映射缺失（1022）
var errProductNotExist = errors.New("product mapping not exists")

// validCallbackURL 防 SSRF：仅允许 http/https，且目标主机不得是回环/私网/链路本地/多播等保留地址。
// 说明：这里只对字面 IP 与 localhost 类主机名做拦截；域名经 DNS 解析到内网的 rebinding 型 SSRF
// 需在出口防火墙/解析侧兜底，公网回调地址不受影响。
func validCallbackURL(u *url.URL) bool {
	scheme := strings.ToLower(u.Scheme)
	if scheme != "http" && scheme != "https" {
		return false
	}
	host := u.Hostname()
	if host == "" {
		return false
	}
	lower := strings.ToLower(strings.TrimSuffix(host, "."))
	if lower == "localhost" || strings.HasSuffix(lower, ".localhost") {
		return false
	}
	if ip := net.ParseIP(host); ip != nil {
		return ip.IsGlobalUnicast() && !ip.IsPrivate()
	}
	return true
}

// orderTableRe 订单分表名白名单（order_yyyymm），用于所有以表名拼接的 SQL 标识符校验
var orderTableRe = getRegexp(`^order_[0-9]{6}$`)

func validOrderTable(name string) bool { return orderTableRe.MatchString(name) }

// alwaysCountErrorStat PHP 中对所有非成功码都计异常请求数的资源方
func alwaysCountErrorStat(sourceType int) bool {
	switch sourceType {
	case 9, 10, 12, 13, 14, 15, 16, 17, 18:
		return true
	}
	return false
}

// callSourceOrder 按资源方编号调用下单（参数映射对齐 PHP order() 内各 source_type 分支）
func (s *Service) callSourceOrder(ctx context.Context, prov upstream.Provider, sourceType int, uid int64, productID int, cfg *ProductPrice, countryCode string, ch upstream.Channel) (upstream.Number, error) {
	p := upstream.OrderParam{CountryCode: countryCode}
	switch sourceType {
	case 1:
		if cfg.APIPID == "" {
			return upstream.Number{}, errProductNotExist
		}
		p.Pid = cfg.APIPID
	case 2:
		if cfg.P2 == "" {
			return upstream.Number{}, errProductNotExist
		}
		p.Pid = cfg.P2
	case 3:
		if cfg.P3 == "" {
			return upstream.Number{}, errProductNotExist
		}
		if productID != 1 && productID != 4 && countryCode == "IN" {
			return upstream.Number{}, upstream.ErrNoNumber
		}
		p.Pid = cfg.P3
	case 4:
		if cfg.P4 == "" {
			return upstream.Number{}, errProductNotExist
		}
		if productID != 1 && productID != 4 && countryCode == "IN" {
			return upstream.Number{}, upstream.ErrNoNumber
		}
		p.Pid = cfg.P4
	case 5:
		if cfg.P5 == "" {
			return upstream.Number{}, errProductNotExist
		}
		if countryCode == "" {
			countryCode = randomCountryFromCcodeMap()
			p.CountryCode = countryCode
		}
		p.Pid = cfg.P5
	case 6:
		if cfg.P6 == "" {
			return upstream.Number{}, errProductNotExist
		}
		if ex, ok := prov.(upstream.ProviderExtra); ok {
			if countryCode == "" {
				list := ex.SupportCountries()
				if len(list) > 0 {
					countryCode = list[mrand.Intn(len(list))]
					p.CountryCode = countryCode
				}
			}
			if len(ex.SupportCountries()) > 0 && !containsStr(ex.SupportCountries(), countryCode) {
				return upstream.Number{}, upstream.ErrNoNumber
			}
		}
		// 渠道串 "xxx_60" 按比例丢弃
		if parts := strings.Split(ch.Channel, "_"); len(parts) == 2 {
			if ratio := toInt(parts[1], 100); mrand.Intn(101) >= ratio {
				return upstream.Number{}, upstream.ErrNoNumber
			}
		}
		p.Pid = cfg.P6
	case 7:
		if cfg.P7 == "" {
			return upstream.Number{}, errProductNotExist
		}
		if ex, ok := prov.(upstream.ProviderExtra); ok {
			if countryCode == "" {
				list := ex.SupportCountries()
				if len(list) > 0 {
					countryCode = list[mrand.Intn(len(list))]
					p.CountryCode = countryCode
				}
			}
			if len(ex.SupportCountries()) > 0 && !containsStr(ex.SupportCountries(), countryCode) {
				return upstream.Number{}, upstream.ErrNoNumber
			}
		}
		if parts := strings.Split(ch.Channel, "_"); len(parts) == 2 {
			if ratio := toInt(parts[1], 100); mrand.Intn(101) >= ratio {
				return upstream.Number{}, upstream.ErrNoNumber
			}
		}
		p.Pid = cfg.P7
	case 8:
		if cfg.P8 == "" {
			return upstream.Number{}, errProductNotExist
		}
		if countryCode == "" {
			countryCode = randomCountryFromCcodeMap()
			p.CountryCode = countryCode
		}
		p.Pid = cfg.P8
	case 9:
		if cfg.P9 == "" {
			return upstream.Number{}, errProductNotExist
		}
		p.Pid = cfg.P9
	case 10:
		if cfg.P10 == "" {
			return upstream.Number{}, errProductNotExist
		}
		p.Pid = cfg.P10
	case 11:
		if cfg.P11 == "" {
			return upstream.Number{}, errProductNotExist
		}
		if ex, ok := prov.(upstream.ProviderExtra); ok {
			if countryCode == "" {
				list := ex.SupportCountries()
				if len(list) > 1 {
					countryCode = list[mrand.Intn(len(list)-1)+1]
					p.CountryCode = countryCode
				}
			}
		}
		p.Pid = cfg.P11
	case 12:
		if cfg.P12 == "" {
			return upstream.Number{}, errProductNotExist
		}
		p.Pid = cfg.P12
	case 13:
		if cfg.P13 == "" {
			return upstream.Number{}, errProductNotExist
		}
		p.Pid = cfg.P13
	case 14:
		if cfg.P14 == "" {
			return upstream.Number{}, errProductNotExist
		}
		// 对齐 PHP：国家为空时取 $country_codes[0]（原代码 $sevenCountries 未定义，恒为 'BD'）
		if countryCode == "" {
			countryCode = "BD"
			p.CountryCode = countryCode
		}
		p.Pid = cfg.P14
	case 15:
		if cfg.P15 == "" {
			return upstream.Number{}, errProductNotExist
		}
		p.Pid = cfg.P15
	case 16:
		if cfg.P16 == "" {
			return upstream.Number{}, errProductNotExist
		}
		if cfg.P16 == "6003" && countryCode != "" && !containsStr([]string{"EG", "US", "DO", "GT", "RU", "TR", "VE", "IT"}, countryCode) {
			return upstream.Number{}, upstream.ErrNoNumber
		}
		if cfg.P16 == "6058" && countryCode != "US" {
			countryCode = "US"
			p.CountryCode = countryCode
		}
		p.Pid = cfg.P16
	case 17:
		if cfg.P17 == "" {
			return upstream.Number{}, errProductNotExist
		}
		if productID != 1 && productID != 4 && countryCode == "IN" {
			return upstream.Number{}, upstream.ErrNoNumber
		}
		if !containsStr([]string{"BR", "ID", "COL", "PAK", "PE", "LKA"}, countryCode) {
			return upstream.Number{}, upstream.ErrNoNumber
		}
		p.Pid = cfg.P17
	case 18:
		if cfg.P18 == "" {
			return upstream.Number{}, errProductNotExist
		}
		p.Pid = cfg.P18
	case 99: // mock 资源方（压测/联调）
		p.Pid = "mock"
	default:
		return upstream.Number{}, fmt.Errorf("unsupported source_type %d", sourceType)
	}
	return prov.Order(ctx, p, ch)
}

// insertOrderTx 订单入库（对齐 PHP 字段）
func insertOrderTx(ctx context.Context, tx *sql.Tx, o *Order) error {
	if !validOrderTable(o.TableName) {
		return fmt.Errorf("invalid order table name %q", o.TableName)
	}
	res, err := tx.ExecContext(ctx, fmt.Sprintf(
		"INSERT INTO %s (task_id, source_task_id, user_id, product_id, channel_id, country_code, real_country_code, phone, phone_code, callback, integral, return_integral, before_integral, after_integral, source_type, status, create_time, table_name) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
		o.TableName),
		o.TaskID, o.SourceTaskID, o.UserID, o.ProductID, o.ChannelID, o.CountryCode, o.RealCountryCode,
		o.Phone, "", o.Callback, o.Integral, 0, o.BeforeIntegral, o.AfterIntegral, o.SourceType, 0, o.CreateTime, o.TableName)
	if err != nil {
		return err
	}
	id, err := res.LastInsertId()
	if err != nil {
		return err
	}
	if id == 0 {
		return errno.Err(1016)
	}
	o.ID = id
	return nil
}

func insertOrderBeforeTx(ctx context.Context, tx *sql.Tx, o *Order) error {
	res, err := tx.ExecContext(ctx,
		"INSERT INTO order_before (task_id, user_id, freezing_integral, status, create_time) VALUES (?,?,?,?,?)",
		o.TaskID, o.UserID, o.Integral, 0, o.CreateTime)
	if err != nil {
		return err
	}
	if n, _ := res.RowsAffected(); n == 0 {
		return errno.Err(1016)
	}
	return nil
}

// GenOrderID 对齐 PHP common::getOrderId：14位时间 + 8随机数字 + 5随机数字
func GenOrderID() string {
	return Timestamp() + randDigits(8) + randDigits(5)
}

func randDigits(n int) string {
	b := make([]byte, n)
	raw := make([]byte, n)
	if _, err := rand.Read(raw); err != nil {
		for i := range b {
			b[i] = byte('0' + mrand.Intn(10))
		}
		return string(b)
	}
	for i, v := range raw {
		b[i] = byte('0' + int(v)%10)
	}
	return string(b)
}

// GetCountryByPhone 按区号前缀识别国家（对齐 PHP，4位->1位前缀逐级匹配）
func GetCountryByPhone(phone string) string {
	phone = strings.TrimPrefix(phone, "+")
	for i := 4; i >= 1; i-- {
		if len(phone) < i {
			continue
		}
		if cc, ok := codeCountryMap[phone[:i]]; ok {
			return cc
		}
	}
	// 7开头特殊处理：>=79 RU，否则 KZ
	if len(phone) >= 2 && phone[0] == '7' {
		two, _ := strconv.Atoi(phone[:2])
		if two >= 79 {
			return "RU"
		}
		return "KZ"
	}
	return ""
}

// chooseChannel 权重选择渠道（对齐 PHP：rand(0,total) 落入累计区间）
func chooseChannel(channels map[string]int) int {
	total := 0
	type item struct {
		id  int
		cum int
	}
	items := make([]item, 0, len(channels))
	for idStr, w := range channels {
		id, err := strconv.Atoi(idStr)
		if err != nil || w <= 0 {
			continue
		}
		total += w
		items = append(items, item{id, total})
	}
	if total <= 0 || len(items) == 0 {
		return 0
	}
	r := mrand.Intn(total + 1)
	for _, it := range items {
		if r < it.cum {
			return it.id
		}
	}
	return items[len(items)-1].id
}

// getDataMap "33-15,ALL-50" -> map
func getDataMap(s string) map[string]int {
	out := map[string]int{}
	for _, seg := range strings.Split(s, ",") {
		kv := strings.Split(seg, "-")
		if len(kv) != 2 {
			continue
		}
		out[strings.TrimSpace(kv[0])] = toInt(kv[1], 0)
	}
	return out
}

func splitNonEmpty(s string) []string {
	if strings.TrimSpace(s) == "" {
		return nil
	}
	parts := strings.Split(s, ",")
	out := make([]string, 0, len(parts))
	for _, p := range parts {
		if t := strings.TrimSpace(p); t != "" {
			out = append(out, t)
		}
	}
	return out
}

func splitNonEmptyInt(s string) []int {
	strs := splitNonEmpty(s)
	out := make([]int, 0, len(strs))
	for _, v := range strs {
		if n, err := strconv.Atoi(v); err == nil {
			out = append(out, n)
		}
	}
	return out
}

func containsStr(list []string, v string) bool {
	for _, x := range list {
		if x == v {
			return true
		}
	}
	return false
}

func containsInt(list []int, v int) bool {
	for _, x := range list {
		if x == v {
			return true
		}
	}
	return false
}

func randomCountryFromCcodeMap() string {
	n := mrand.Intn(len(ccodeMap))
	i := 0
	for k := range ccodeMap {
		if i == n {
			return k
		}
		i++
	}
	return "US"
}
