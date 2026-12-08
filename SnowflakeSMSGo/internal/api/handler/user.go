package handler

import (
	"crypto/rand"
	"encoding/csv"
	"encoding/json"
	"errors"
	"fmt"
	"math"
	"strconv"
	"strings"
	"time"

	"github.com/gin-gonic/gin"
	"golang.org/x/crypto/bcrypt"
	"gorm.io/gorm"

	"snowflake-sms/internal/core"
	"snowflake-sms/internal/database"
	"snowflake-sms/internal/service/ordersvc"
)

// ---------------------------------------------------------------------------
// 用户管理
// ---------------------------------------------------------------------------

// UserLogout 退出登录（token 立即过期）
func UserLogout(c *gin.Context) {
	uid := currentUserID(c)
	if uid == 0 {
		core.ReturnJson(c, -1, "User does not exist", nil)
		return
	}
	database.DB().Table("user").Where("id = ?", uid).
		Update("expire_time", time.Now().Unix())
	core.ReturnJson(c, 0, "success", nil)
}

// UserInfo 当前用户信息
func UserInfo(c *gin.Context) {
	uid := currentUserID(c)
	info, err := getUserInfoFull(uid)
	if err != nil {
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}
	// 冻结积分兜底同步（对齐 BaseService::getUserInfo 阈值 600 逻辑）
	integral := toInt64(info["integral"])
	freezing := toInt64(info["freezing_integral"])
	if freezing < 0 || integral < freezing {
		dbFreezing := ordersvc.DbFreezingIntegral(database.DB(), uid)
		ordersvc.SyncRedisUserFreezingIntegral(uid, dbFreezing)
		info["freezing_integral"] = dbFreezing
	} else {
		dbFreezing := ordersvc.DbFreezingIntegral(database.DB(), uid)
		if hlpAbs64(freezing-dbFreezing) >= 600 {
			ordersvc.SyncRedisUserFreezingIntegral(uid, dbFreezing)
			info["freezing_integral"] = dbFreezing
		}
	}
	core.ReturnJson(c, 0, "success", info)
}

// hlpAbs64 绝对值
func hlpAbs64(v int64) int64 {
	if v < 0 {
		return -v
	}
	return v
}

// UserList 用户列表（权限过滤：非管理员只看名下用户）
func UserList(c *gin.Context) {
	page, size := pageParams(c)
	username := postOrQuery(c, "username")
	status := postInt(c, "status", 0)
	beginTime := postInt64(c, "begin_time", 0)
	endTime := postInt64(c, "end_time", 0)

	uid := currentUserID(c)
	cur := hlpGetUserBrief(uid)

	query := database.DB().Table("user").Where("status IN (1,2)")
	if toInt(cur["is_admin"]) != 1 {
		query = query.Where("(p_uid = ? OR top_uid = ?) AND id <> ?", uid, uid, uid)
	}
	if username != "" {
		query = query.Where("username LIKE ?", "%"+username+"%")
	}
	if status > 0 {
		query = query.Where("status = ?", status)
	}
	if beginTime > 0 && endTime > 0 {
		query = query.Where("create_time >= ? AND create_time <= ?", beginTime, endTime)
	}

	var total int64
	query.Count(&total)
	var rows []map[string]interface{}
	query.Select("id, username, role_id, integral, freezing_integral, status, exchange_rate, remark, create_time").
		Order("id DESC").Offset((page - 1) * size).Limit(size).Find(&rows)

	// 角色名 / api_token / 产品 enrich
	ids := []int{}
	for _, r := range rows {
		ids = append(ids, toInt(r["id"]))
	}
	roleNames := map[int]string{}
	var roles []map[string]interface{}
	database.DB().Table("roles").Select("id, rolename").Find(&roles)
	for _, r := range roles {
		roleNames[toInt(r["id"])] = fmt.Sprint(r["rolename"])
	}
	tokenMap := map[int]string{}
	if len(ids) > 0 {
		var secrets []map[string]interface{}
		database.DB().Table("user_secret").Select("user_id, api_token").Where("user_id IN ?", ids).Find(&secrets)
		for _, s := range secrets {
			tokenMap[toInt(s["user_id"])] = fmt.Sprint(s["api_token"])
		}
	}
	priceMap := map[int][]map[string]interface{}{}
	if len(ids) > 0 {
		var prices []map[string]interface{}
		database.DB().Table("user_products_price").
			Select("user_id, product_id, channel_ids, price, max_limit, cw_cfg, nw_cfg, cp_cfg, chn_cfg").
			Where("user_id IN ?", ids).Where("status = 1").Find(&prices)
		for _, p := range prices {
			uid2 := toInt(p["user_id"])
			priceMap[uid2] = append(priceMap[uid2], p)
		}
	}
	exchangeRate := hlpSysConfig("exchangeRate")
	for _, r := range rows {
		id := toInt(r["id"])
		r["rolename"] = roleNames[toInt(r["role_id"])]
		r["create_time"] = time.Unix(toInt64(r["create_time"]), 0).Format("2006-01-02 15:04:05")
		if fmt.Sprint(r["exchange_rate"]) == "" {
			r["exchange_rate"] = exchangeRate
		}
		r["api_token"] = tokenMap[id]
		ps := priceMap[id]
		if ps == nil {
			ps = []map[string]interface{}{}
		}
		r["products"] = ps
		priceConfig, nwCfg, chnCfg := hlpBuildPriceConfig(ps)
		r["price_config"] = priceConfig
		r["nw_cfg"] = nwCfg
		r["chn_cfg"] = chnCfg
	}
	core.ReturnPage(c, 0, "success", rows, total)
}

// UserListExport 用户列表导出 CSV
func UserListExport(c *gin.Context) {
	username := postOrQuery(c, "username")
	uid := currentUserID(c)
	cur := hlpGetUserBrief(uid)
	query := database.DB().Table("user").Where("status IN (1,2)")
	if toInt(cur["is_admin"]) != 1 {
		query = query.Where("(p_uid = ? OR top_uid = ?) AND id <> ?", uid, uid, uid)
	}
	if username != "" {
		query = query.Where("username LIKE ?", "%"+username+"%")
	}
	var rows []map[string]interface{}
	query.Select("id, username, role_id, integral, freezing_integral, status, create_time").
		Order("id DESC").Limit(50000).Find(&rows)

	c.Header("Content-Type", "text/csv; charset=utf-8")
	c.Header("Content-Disposition", "attachment; filename=user_list.csv")
	w := csv.NewWriter(c.Writer)
	w.Write([]string{"\xEF\xBB\xBF" + "用户ID", "用户名", "角色ID", "积分", "冻结积分", "状态", "创建时间"})
	for _, r := range rows {
		status := "启用"
		if toInt(r["status"]) == 2 {
			status = "禁用"
		}
		w.Write([]string{
			fmt.Sprint(r["id"]),
			fmt.Sprint(r["username"]),
			fmt.Sprint(r["role_id"]),
			fmt.Sprint(r["integral"]),
			fmt.Sprint(r["freezing_integral"]),
			status,
			time.Unix(toInt64(r["create_time"]), 0).Format("2006-01-02 15:04:05"),
		})
	}
	w.Flush()
}

// ModifyPassword 修改密码（管理员重置）
func ModifyPassword(c *gin.Context) {
	userID := postInt(c, "user_id", 0)
	password := postOrQuery(c, "password")
	if userID == 0 || password == "" {
		core.ReturnJson(c, -1, "user_id/password 必填", nil)
		return
	}
	if len(password) < 6 {
		core.ReturnJson(c, -1, "Password verification error", nil)
		return
	}
	hash, err := bcrypt.GenerateFromPassword([]byte(password), bcrypt.DefaultCost)
	if err != nil {
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}
	res := database.DB().Table("user").Where("id = ?", userID).
		Updates(map[string]interface{}{"password_hash": string(hash), "update_time": time.Now().Unix()})
	if res.Error != nil || res.RowsAffected == 0 {
		core.ReturnJson(c, -1, "update failed", nil)
		return
	}
	core.ReturnJson(c, 0, "success", nil)
}

// RolesList 角色下拉（启用中的角色）
func RolesList(c *gin.Context) {
	var rows []map[string]interface{}
	database.DB().Table("roles").Select("id, rolename, status, is_admin").
		Where("status = 1").Order("id ASC").Find(&rows)
	// 对齐 PHP rolesList：返回分页结构（total/current_page/data 嵌套），前端以 res.data.data 取列表
	var total int64
	database.DB().Table("roles").Where("status = 1").Count(&total)
	core.ReturnPage(c, 0, "success", rows, total)
}

// UserAdd 新增/编辑用户（对齐 PHP userAdd：id=tid+10000、top_uid 逻辑、生成秘钥）
func UserAdd(c *gin.Context) {
	userID := postInt(c, "user_id", 0)
	username := postOrQuery(c, "username")
	password := postOrQuery(c, "password")
	roleID := postInt(c, "role_id", 0)
	status := postInt(c, "status", 0)
	remark := postOrQuery(c, "remark")
	if username == "" || roleID == 0 || status == 0 {
		core.ReturnJson(c, -1, "username/role_id/status 必填", nil)
		return
	}
	// 角色校验
	var roleStatus int
	database.DB().Table("roles").Select("status").Where("id = ?", roleID).Scan(&roleStatus)
	if roleStatus != 1 {
		core.ReturnJson(c, -1, "role does not exist", nil)
		return
	}
	uid := currentUserID(c)
	cur := hlpGetUserBrief(uid)
	now := time.Now().Unix()

	if userID > 0 { // 编辑
		var targetRoleID int
		database.DB().Table("user").Select("role_id").Where("id = ?", userID).Scan(&targetRoleID)
		if targetRoleID == 1 {
			core.ReturnJson(c, -1, "cannot edit", nil)
			return
		}
		var cnt int64
		database.DB().Table("user").Where("username = ? AND id <> ?", username, userID).Count(&cnt)
		if cnt > 0 {
			core.ReturnJson(c, -1, "user already exists", nil)
			return
		}
		database.DB().Table("user").Where("id = ?", userID).Updates(map[string]interface{}{
			"username": username, "role_id": roleID, "status": status,
			"remark": remark, "update_time": now,
		})
		hlpSyncUser(userID)
		core.ReturnJson(c, 0, "success", nil)
		return
	}

	// 新增
	if roleID == 1 {
		core.ReturnJson(c, -1, "Cannot add super administrator", nil)
		return
	}
	if !hlpPasswordCheck(password) {
		core.ReturnJson(c, -1, "Password verification error", nil)
		return
	}
	var cnt int64
	database.DB().Table("user").Where("username = ?", username).Count(&cnt)
	if cnt > 0 {
		core.ReturnJson(c, -1, "user already exists", nil)
		return
	}
	hash, _ := bcrypt.GenerateFromPassword([]byte(password), bcrypt.DefaultCost)

	err := database.DB().Transaction(func(tx *gorm.DB) error {
		res := tx.Table("user").Create(map[string]interface{}{
			"username": username, "role_id": roleID, "status": status, "remark": remark,
			"password_hash": string(hash), "create_time": now, "update_time": now,
		})
		if res.Error != nil {
			return res.Error
		}
		// tid -> id = tid + 10000
		// LAST_INSERT_ID() 精确取本次插入行的 tid，避免按 username 查询在异常数据下取错行
		var tid int
		if err := tx.Raw("SELECT LAST_INSERT_ID()").Scan(&tid).Error; err != nil {
			return err
		}
		if tid == 0 {
			return errors.New("get insert tid failed")
		}
		newID := tid + 10000
		// id 冲突保护：newID 已被占用时报错回滚，防止覆盖已有用户 id 并重置其 api_token
		var idCnt int64
		if err := tx.Table("user").Where("id = ?", newID).Count(&idCnt).Error; err != nil {
			return err
		}
		if idCnt > 0 {
			return fmt.Errorf("user id %d already exists", newID)
		}
		if err := tx.Table("user").Where("tid = ?", tid).Update("id", newID).Error; err != nil {
			return err
		}
		// 上下级关系
		var topUID int
		if toInt(cur["is_admin"]) == 1 {
			if toInt(cur["role_is_admin"]) == 1 {
				// 超管添加后台人员 top_uid=0；添加代理 top_uid=自己
				var addRoleIsAdmin int
				tx.Table("roles").Select("is_admin").Where("id = ?", roleID).Scan(&addRoleIsAdmin)
				if addRoleIsAdmin == 1 {
					topUID = 0
				} else {
					topUID = newID
				}
			}
		} else {
			var curTopUID int
			tx.Table("user").Select("top_uid").Where("id = ?", uid).Scan(&curTopUID)
			topUID = curTopUID
		}
		tx.Table("user").Where("id = ?", newID).Updates(map[string]interface{}{
			"p_uid": uid, "top_uid": topUID,
		})
		// 生成 API 秘钥
		hlpUpdateUserSecretTx(tx, newID)
		return nil
	})
	if err != nil {
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}
	core.ReturnJson(c, 0, "success", nil)
}

// IntegralAdd 添加积分（充值，事务）
func IntegralAdd(c *gin.Context) {
	userID := postInt(c, "user_id", 0)
	money := postFloat(c, "money", 0)
	rate := postFloat(c, "rate", 0)
	giveIntegral := postInt64(c, "give_integral", 0)
	remark := postOrQuery(c, "remark")
	if remark == "" {
		remark = "后台添加积分"
	}
	if userID == 0 || money == 0 || rate == 0 {
		core.ReturnJson(c, -1, "user_id/money/rate 必填", nil)
		return
	}
	// 积分 = 金额 × 汇率 × 100（单位：分）+ 赠送积分；金额为负表示扣减（对齐 PHP）
	integral := int64(math.Round(money*rate*100)) + giveIntegral
	now := time.Now().Unix()
	err := database.DB().Transaction(func(tx *gorm.DB) error {
		var user struct {
			Integral int64 `gorm:"column:integral"`
		}
		if err := tx.Table("user").Where("id = ?", userID).First(&user).Error; err != nil {
			return err
		}
		newIntegral := user.Integral + integral
		if newIntegral < 0 {
			return errors.New("Insufficient user integral")
		}
		if err := tx.Table("user").Where("id = ?", userID).Updates(map[string]interface{}{
			"integral": newIntegral, "update_time": now,
			// 充值/扣减后清除余额不足标记（对齐 PHP，否则标记未清时客户一直被 1014 拦截）
			"is_integral_mark": 0, "is_mark": 0,
		}).Error; err != nil {
			return err
		}
		if err := tx.Table("user_recharge").Create(map[string]interface{}{
			"user_id": userID, "type": 1, "money": int64(money), "rate": fmt.Sprint(rate),
			"integral": integral, "give_integral": giveIntegral,
			"order_name": fmt.Sprintf("manual_add_%d", now), "order_sn": fmt.Sprintf("manual_add_%d", now),
			"order_time": now, "remark": remark, "before_integral": user.Integral, "after_integral": newIntegral,
			"create_time": now,
		}).Error; err != nil {
			return err
		}
		// 充值记录独立表（充值记录列表页 user_recharge_alone），与流水同事务写入
		return tx.Table("user_recharge_alone").Create(map[string]interface{}{
			"user_id": userID, "type": 1, "money": int64(money), "rate": fmt.Sprint(rate),
			"integral": integral, "give_integral": giveIntegral, "remark": remark,
			"before_integral": user.Integral, "after_integral": newIntegral,
			"create_time": now, "update_time": now,
		}).Error
	})
	if err != nil {
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}
	// 同步 redis 积分
	var newIntegral int64
	database.DB().Table("user").Select("integral").Where("id = ?", userID).Scan(&newIntegral)
	ordersvc.SyncRedisUserIntegral(userID, newIntegral)
	// 刷新用户缓存（mark 已清零），避免 sms-api 继续用带标记的旧缓存拦截客户
	hlpSyncUser(userID)
	core.ReturnJson(c, 0, "success", nil)
}

// ProductsList 产品下拉
func ProductsList(c *gin.Context) {
	var rows []map[string]interface{}
	database.DB().Table("products").Select("product_id, name, api_pid").
		Order("product_id ASC").Find(&rows)
	core.ReturnJson(c, 0, "success", rows)
}

// UserChannelList 渠道下拉
func UserChannelList(c *gin.Context) {
	var rows []map[string]interface{}
	database.DB().Table("channel_config").Select("id, name, source_type").
		Where("status = 1").Order("id ASC").Find(&rows)
	core.ReturnJson(c, 0, "success", rows)
}

// SetUserPrice 添加项目（配置价格，对齐 PHP UserService::setUserPrice）
// config: JSON 字符串 [{"product_id","price","max_limit","channel":[{"channel_ids","weight"}],"country_price":[{"country_ids","price"}]}]
func SetUserPrice(c *gin.Context) {
	userID := postInt(c, "user_id", 0)
	configStr := postOrQuery(c, "config")
	if userID == 0 {
		core.ReturnJson(c, -1, "wrong parameter", nil)
		return
	}
	var decodeConfig []map[string]interface{}
	if configStr != "" {
		if err := json.Unmarshal([]byte(configStr), &decodeConfig); err != nil {
			core.ReturnJson(c, -1, "wrong parameter config", nil)
			return
		}
	}
	if decodeConfig == nil {
		decodeConfig = []map[string]interface{}{}
	}

	// 校验 config 格式（权重必须为数字、非 0，单产品渠道权重合计必须等于 100）
	isValid := true
	for _, v1 := range decodeConfig {
		var totalWeight float64
		productID := toInt(v1["product_id"])
		channelArr, _ := v1["channel"].([]interface{})
		price := hlpStr(v1["price"])
		if productID == 0 || len(channelArr) == 0 || price == "" {
			isValid = false
		}
		for _, v11 := range channelArr {
			vc, _ := v11.(map[string]interface{})
			cids := hlpStr(vc["channel_ids"])
			w, wok := hlpFloatOk(vc["weight"])
			if cids == "" || !wok || w == 0 {
				isValid = false
			} else {
				totalWeight += w
			}
		}
		if math.Abs(totalWeight-100) > 0.000001 {
			core.ReturnJson(c, -1, "权重配置渠道加起来需等于100", nil)
			return
		}
	}
	if !isValid {
		core.ReturnJson(c, -1, "wrong parameter config", nil)
		return
	}

	// 检测产品是否重复
	productIDs := []int{}
	for _, v := range decodeConfig {
		productIDs = append(productIDs, toInt(v["product_id"]))
	}
	if len(productIDs) != len(hlpUniqueInts(productIDs)) {
		core.ReturnJson(c, -1, "The configured product data is duplicated", nil)
		return
	}

	// 检测所选产品是否是可用数据
	if len(productIDs) > 0 {
		var existIDs []int
		database.DB().Table("products").Select("product_id").Where("product_id IN ?", productIDs).Find(&existIDs)
		if len(existIDs) != len(productIDs) {
			core.ReturnJson(c, -1, "Please select a valid product", nil)
			return
		}
	}

	// 检测所选渠道是否是可用数据
	activeChannels := map[int]bool{}
	{
		var ids []int
		database.DB().Table("channel_config").Select("id").Where("status = 1").Find(&ids)
		for _, id := range ids {
			activeChannels[id] = true
		}
	}
	for _, item := range decodeConfig {
		channelArr, _ := item["channel"].([]interface{})
		tChannelIDs := []int{}
		for _, v := range channelArr {
			vc, _ := v.(map[string]interface{})
			for _, cid := range splitInts(hlpStr(vc["channel_ids"])) {
				if !activeChannels[cid] {
					core.ReturnJson(c, -1, "Please select an effective channel", nil)
					return
				}
				tChannelIDs = append(tChannelIDs, cid)
			}
		}
		if len(tChannelIDs) != len(hlpUniqueInts(tChannelIDs)) {
			core.ReturnJson(c, -1, "Channel duplication", nil)
			return
		}
	}

	// 权限校验（代理只能配置名下用户，价格不能低于上级代理）
	var topUID int
	database.DB().Table("user").Select("top_uid").Where("id = ?", userID).Scan(&topUID)
	if msg, ok := hlpCheckUserPricePerm(c, userID, topUID); !ok {
		core.ReturnJson(c, -1, msg, nil)
		return
	}
	if topUID > 0 && topUID != userID {
		topPrices := map[int]float64{}
		var rows []map[string]interface{}
		database.DB().Table("user_products_price").Select("product_id, price").
			Where("user_id = ? AND status = 1", topUID).Find(&rows)
		for _, r := range rows {
			p, _ := hlpFloatOk(r["price"])
			topPrices[toInt(r["product_id"])] = p
		}
		for _, v := range decodeConfig {
			topPrice := topPrices[toInt(v["product_id"])]
			p, _ := hlpFloatOk(v["price"])
			if p <= 0 || topPrice > p {
				core.ReturnJson(c, -1, "Please choose the right price", nil)
				return
			}
		}
	}

	// 查询原先配置的产品ID
	var oldProductIDs []int
	database.DB().Table("user_products_price").Select("product_id").
		Where("user_id = ?", userID).Find(&oldProductIDs)

	// 先删除（软删）原有数据
	now := time.Now().Unix()
	database.DB().Table("user_products_price").Where("user_id = ?", userID).
		Updates(map[string]interface{}{"status": 2, "update_time": now})

	// 循环添加或更新
	successProductIDs := []int{}
	for _, value := range decodeConfig {
		productID := toInt(value["product_id"])
		price := hlpStr(value["price"])
		maxLimit := toInt(value["max_limit"])
		channelArr, _ := value["channel"].([]interface{})
		countryPriceArr, _ := value["country_price"].([]interface{})

		channelIDsArr := []string{}
		cwCfgArr := []string{}
		cwMapArr := []string{}
		for _, v := range channelArr {
			vc, _ := v.(map[string]interface{})
			cids := hlpStr(vc["channel_ids"])
			weight := hlpStr(vc["weight"])
			tc := splitCommaRaw(cids)
			channelIDsArr = append(channelIDsArr, tc...)
			// 渠道ID_渠道ID-权重
			cwCfgArr = append(cwCfgArr, fmt.Sprintf("%s-%s", strings.ReplaceAll(cids, ",", "_"), weight))
			// 每个渠道的比重（bcdiv 保留2位小数截断后向上取整）
			wf, _ := hlpFloatOk(vc["weight"])
			oneWeight := int(math.Ceil(math.Floor(wf/float64(len(tc))*100) / 100))
			if oneWeight <= 0 {
				oneWeight = 1
			}
			for _, idstr := range tc {
				cwMapArr = append(cwMapArr, fmt.Sprintf("%s-%d", idstr, oneWeight))
			}
		}

		cpCfgArr := []string{}
		for _, v := range countryPriceArr {
			vp, _ := v.(map[string]interface{})
			cids := hlpStr(vp["country_ids"])
			if cids == "" {
				continue
			}
			cpCfgArr = append(cpCfgArr, fmt.Sprintf("%s-%s", strings.ReplaceAll(cids, ",", "_"), hlpStr(vp["price"])))
		}

		tempData := map[string]interface{}{
			"user_id": userID, "product_id": productID,
			"channel_ids": strings.Join(hlpUniqueStrings(channelIDsArr), ","),
			"price":       price, "max_limit": maxLimit,
			"cp_cfg": strings.Join(cpCfgArr, ","), "cw_cfg": strings.Join(cwCfgArr, ","),
			"cw_map": strings.Join(cwMapArr, ","), "status": 1, "update_time": now,
		}
		var rowID int
		database.DB().Table("user_products_price").Select("id").
			Where("user_id = ? AND product_id = ?", userID, productID).Scan(&rowID)
		if rowID > 0 {
			database.DB().Table("user_products_price").Where("id = ?", rowID).Updates(tempData)
		} else {
			tempData["create_time"] = now
			database.DB().Table("user_products_price").Create(tempData)
		}
		successProductIDs = append(successProductIDs, productID)
		hlpSyncUserProductsPriceOne(userID, productID)
	}

	hlpSyncUserProductsPrice(userID)

	// 删除已从配置中移除产品的 redis 数据
	removed := map[int]bool{}
	for _, pid := range oldProductIDs {
		removed[pid] = true
	}
	for _, pid := range successProductIDs {
		delete(removed, pid)
	}
	for pid := range removed {
		database.R().Del(database.Ctx(), database.K("user_products_key", map[string]string{
			"[USER_ID]": fmt.Sprint(userID), "[PRODUCT_ID]": fmt.Sprint(pid),
		}))
	}

	core.ReturnJson(c, 0, "success", nil)
}

// UserDelete 删除用户（软删 status=3）
func UserDelete(c *gin.Context) {
	userID := postInt(c, "user_id", 0)
	if userID == 0 {
		core.ReturnJson(c, -1, "user_id 必填", nil)
		return
	}
	res := database.DB().Table("user").Where("id = ?", userID).
		Updates(map[string]interface{}{"status": 3, "update_time": time.Now().Unix()})
	if res.Error != nil || res.RowsAffected == 0 {
		core.ReturnJson(c, -1, "delete failed", nil)
		return
	}
	core.ReturnJson(c, 0, "success", nil)
}

// SetExchangeRate 设置用户汇率
func SetExchangeRate(c *gin.Context) {
	userID := postInt(c, "user_id", 0)
	rate := postOrQuery(c, "exchange_rate")
	if userID == 0 || rate == "" {
		core.ReturnJson(c, -1, "user_id/exchange_rate 必填", nil)
		return
	}
	database.DB().Table("user").Where("id = ?", userID).
		Updates(map[string]interface{}{"exchange_rate": rate, "update_time": time.Now().Unix()})
	core.ReturnJson(c, 0, "success", nil)
}

// GenerateSecret 生成/重置 API 秘钥
func GenerateSecret(c *gin.Context) {
	userID := postInt(c, "user_id", 0)
	operatorID := currentUserID(c)
	if userID == 0 {
		userID = operatorID
	}
	if !hlpCanManageUser(c, userID) {
		core.Logf("api", "generateSecret 越权拦截, 操作人: %s(%d), 目标用户: %d, IP: %s",
			hlpUsername(operatorID), operatorID, userID, c.ClientIP())
		core.ReturnJson(c, -1, "no permission", nil)
		return
	}
	token := hlpUpdateUserSecret(database.DB(), userID)
	hlpSyncUser(userID)
	core.Logf("api", "generateSecret 重置秘钥成功, 操作人: %s(%d), 目标用户: %s(%d), IP: %s",
		hlpUsername(operatorID), operatorID, hlpUsername(userID), userID, c.ClientIP())
	core.ReturnJson(c, 0, "success", map[string]interface{}{"api_token": token})
}

// CountryList 国家下拉（对齐 PHP：id=abbr，name=abbr-name，is_add_all 时前置 ALL 选项）
func CountryList(c *gin.Context) {
	isUsed := postInt(c, "is_used", 0)
	isAddAll := postInt(c, "is_add_all", 0)
	query := database.DB().Table("country").Select("abbr AS id, CONCAT(abbr, '-', name) AS name")
	if isUsed > 0 {
		query = query.Where("is_used = ?", isUsed)
	}
	var rows []map[string]interface{}
	query.Order("abbr ASC").Find(&rows)
	if isUsed > 0 && isAddAll == 1 {
		rows = append([]map[string]interface{}{{"id": "ALL", "name": "ALL-所有"}}, rows...)
	}
	core.ReturnJson(c, 0, "success", rows)
}

// GetUserProduct 指定用户的产品下拉
func GetUserProduct(c *gin.Context) {
	userID := postInt(c, "user_id", 0)
	var rows []map[string]interface{}
	database.DB().Table("user_products_price a").
		Select("a.product_id, b.name").
		Joins("LEFT JOIN products b ON a.product_id = b.product_id").
		Where("a.user_id = ? AND a.status = 1", userID).
		Find(&rows)
	core.ReturnJson(c, 0, "success", rows)
}

// GetUserChannel 指定用户某产品的渠道下拉
func GetUserChannel(c *gin.Context) {
	userID := postInt(c, "user_id", 0)
	productID := postInt(c, "product_id", 0)
	if userID == 0 || productID == 0 {
		core.ReturnJson(c, -1, "参数错误", nil)
		return
	}
	var channelIDsRows []string
	database.DB().Table("user_products_price").Select("channel_ids").
		Where("user_id = ? AND product_id = ? AND status = 1", userID, productID).Find(&channelIDsRows)
	ids := []int{}
	for _, s := range channelIDsRows {
		ids = append(ids, splitInts(s)...)
	}
	ids = hlpUniqueInts(ids)
	if len(ids) == 0 {
		core.ReturnJson(c, 0, "success", []interface{}{})
		return
	}
	var rows []map[string]interface{}
	database.DB().Table("channel_config").Select("id, name").
		Where("id IN ? AND status = 1", ids).Find(&rows)
	core.ReturnJson(c, 0, "success", rows)
}

// SetChannelWeightConfig 精细运营-渠道比重配置（cw_cfg/cw_map）
func SetChannelWeightConfig(c *gin.Context) {
	userID := postInt(c, "user_id", 0)
	productID := postInt(c, "product_id", 0)
	configStr := postOrQuery(c, "config")
	if userID == 0 || productID == 0 {
		core.ReturnJson(c, -1, "参数错误", nil)
		return
	}
	items, ok := hlpDecodeConfigArray(c, configStr)
	if !ok {
		return
	}

	// 校验 config 格式（权重可为 0）
	for _, v1 := range items {
		cids := hlpStr(v1["channel_ids"])
		w, wok := hlpFloatOk(v1["weight"])
		if cids == "" || !wok || w < 0 {
			core.ReturnJson(c, -1, "配置错误，所有参数必填", nil)
			return
		}
	}

	// 检测产品是否是用户已经配置的产品
	rowID, channelIDsStr := hlpUserProductPriceRow(userID, productID)
	if rowID == 0 {
		core.ReturnJson(c, -1, "用户产品未配置，先去添加项目中配置", nil)
		return
	}

	// 检测所选渠道是否是可用数据（限该产品已配置渠道中 status=1 的）
	activeChannels := map[int]bool{}
	{
		var ids []int
		database.DB().Table("channel_config").Select("id").
			Where("id IN ?", splitInts(channelIDsStr)).Where("status = 1").Find(&ids)
		for _, id := range ids {
			activeChannels[id] = true
		}
	}
	selectChannelIDs := []int{}
	var totalWeight float64
	for _, item := range items {
		tIDs := splitInts(hlpStr(item["channel_ids"]))
		for _, cid := range tIDs {
			if !activeChannels[cid] {
				core.ReturnJson(c, -1, "请选择有效渠道", nil)
				return
			}
		}
		if len(tIDs) != len(hlpUniqueInts(tIDs)) {
			core.ReturnJson(c, -1, "渠道重复", nil)
			return
		}
		selectChannelIDs = append(selectChannelIDs, tIDs...)
		w, _ := hlpFloatOk(item["weight"])
		totalWeight += w
	}
	if len(selectChannelIDs) != len(hlpUniqueInts(selectChannelIDs)) {
		core.ReturnJson(c, -1, "渠道配置重复", nil)
		return
	}
	if totalWeight > 100 {
		core.ReturnJson(c, -1, "配置比例大于100", nil)
		return
	}

	// 把剩余未配置渠道归为剩余比例
	if len(items) > 0 {
		remainChannelIDs := []int{}
		for cid := range activeChannels {
			found := false
			for _, sid := range selectChannelIDs {
				if sid == cid {
					found = true
					break
				}
			}
			if !found {
				remainChannelIDs = append(remainChannelIDs, cid)
			}
		}
		remainWeight := 100 - totalWeight
		if len(remainChannelIDs) > 0 && remainWeight <= 0 {
			core.ReturnJson(c, -1, "还有未配置渠道，且没有剩余比例可配置", nil)
			return
		}
		if len(remainChannelIDs) == 0 && remainWeight > 0 {
			core.ReturnJson(c, -1, "比例配置需按100配置", nil)
			return
		}
		if len(remainChannelIDs) > 0 && remainWeight > 0 {
			ids := make([]string, len(remainChannelIDs))
			for i, cid := range remainChannelIDs {
				ids[i] = fmt.Sprint(cid)
			}
			items = append(items, map[string]interface{}{
				"channel_ids": strings.Join(ids, ","),
				"weight":      remainWeight,
			})
		}
	}

	var topUID int
	database.DB().Table("user").Select("top_uid").Where("id = ?", userID).Scan(&topUID)
	if msg, ok2 := hlpCheckUserPricePerm(c, userID, topUID); !ok2 {
		core.ReturnJson(c, -1, msg, nil)
		return
	}

	// 组装数据
	cwCfgArr := []string{}
	cwMapArr := []string{}
	for _, value := range items {
		cids := hlpStr(value["channel_ids"])
		w, _ := hlpFloatOk(value["weight"])
		saveChannelID := strings.ReplaceAll(cids, ",", "_")
		cwCfgArr = append(cwCfgArr, fmt.Sprintf("%s-%s", saveChannelID, hlpTrimFloat(w)))
		// 每个渠道的比重（bcdiv 整数截断）
		chanIDs := splitCommaRaw(cids)
		oneWeight := int(math.Trunc(w / float64(len(chanIDs))))
		for _, idstr := range chanIDs {
			cwMapArr = append(cwMapArr, fmt.Sprintf("%s-%d", idstr, oneWeight))
		}
	}

	database.DB().Table("user_products_price").Where("id = ?", rowID).Updates(map[string]interface{}{
		"cw_cfg": strings.Join(cwCfgArr, ","), "cw_map": strings.Join(cwMapArr, ","),
		"update_time": time.Now().Unix(),
	})
	hlpSyncUserProductsPriceOne(userID, productID)
	core.ReturnJson(c, 0, "success", nil)
}

// SetCountryWeightConfig 精细运营-国家比重配置（nw_cfg）
func SetCountryWeightConfig(c *gin.Context) {
	userID := postInt(c, "user_id", 0)
	productID := postInt(c, "product_id", 0)
	configStr := postOrQuery(c, "config")
	if userID == 0 || productID == 0 {
		core.ReturnJson(c, -1, "参数错误", nil)
		return
	}
	items, ok := hlpDecodeConfigArray(c, configStr)
	if !ok {
		return
	}

	// 校验 config 格式（比重 0~100）
	for _, v1 := range items {
		country := hlpStr(v1["country"])
		w, wok := hlpFloatOk(v1["weight"])
		if country == "" || !wok || w < 0 || w > 100 {
			core.ReturnJson(c, -1, "配置错误，所有参数必填，且比重设置0~100", nil)
			return
		}
	}

	rowID, _ := hlpUserProductPriceRow(userID, productID)
	if rowID == 0 {
		core.ReturnJson(c, -1, "用户产品未配置，先去添加项目中配置", nil)
		return
	}

	// 检测所选国家是否是可用数据
	allCountry := map[string]bool{}
	{
		var abbrs []string
		database.DB().Table("country").Select("abbr").Find(&abbrs)
		for _, a := range abbrs {
			allCountry[a] = true
		}
	}
	selectCountry := []string{}
	for _, item := range items {
		tCodes := splitCommaRaw(hlpStr(item["country"]))
		for _, code := range tCodes {
			if !allCountry[code] {
				core.ReturnJson(c, -1, "请选择有效渠道", nil)
				return
			}
		}
		if len(tCodes) != len(hlpUniqueStrings(tCodes)) {
			core.ReturnJson(c, -1, "国家重复", nil)
			return
		}
		selectCountry = append(selectCountry, tCodes...)
	}
	if len(selectCountry) != len(hlpUniqueStrings(selectCountry)) {
		core.ReturnJson(c, -1, "国家配置重复", nil)
		return
	}

	var topUID int
	database.DB().Table("user").Select("top_uid").Where("id = ?", userID).Scan(&topUID)
	if msg, ok2 := hlpCheckUserPricePerm(c, userID, topUID); !ok2 {
		core.ReturnJson(c, -1, msg, nil)
		return
	}

	// 组装数据：国家编码-权重
	nwCfgArr := []string{}
	for _, value := range items {
		w, _ := hlpFloatOk(value["weight"])
		for _, code := range splitCommaRaw(hlpStr(value["country"])) {
			nwCfgArr = append(nwCfgArr, fmt.Sprintf("%s-%s", code, hlpTrimFloat(w)))
		}
	}

	database.DB().Table("user_products_price").Where("id = ?", rowID).Updates(map[string]interface{}{
		"nw_cfg": strings.Join(nwCfgArr, ","), "update_time": time.Now().Unix(),
	})
	hlpSyncUserProductsPriceOne(userID, productID)
	core.ReturnJson(c, 0, "success", nil)
}

// SetChannelCountryConfig 精细运营-渠道国家配置（chn_cfg）
func SetChannelCountryConfig(c *gin.Context) {
	userID := postInt(c, "user_id", 0)
	productID := postInt(c, "product_id", 0)
	configStr := postOrQuery(c, "config")
	if userID == 0 || productID == 0 {
		core.ReturnJson(c, -1, "参数错误", nil)
		return
	}
	items, ok := hlpDecodeConfigArray(c, configStr)
	if !ok {
		return
	}

	// 校验 config 格式
	for _, v1 := range items {
		if hlpStr(v1["channel_ids"]) == "" || hlpStr(v1["country"]) == "" {
			core.ReturnJson(c, -1, "配置错误，所有参数必填", nil)
			return
		}
	}

	rowID, channelIDsStr := hlpUserProductPriceRow(userID, productID)
	if rowID == 0 {
		core.ReturnJson(c, -1, "用户产品未配置，先去添加项目中配置", nil)
		return
	}

	activeChannels := map[int]bool{}
	{
		var ids []int
		database.DB().Table("channel_config").Select("id").
			Where("id IN ?", splitInts(channelIDsStr)).Where("status = 1").Find(&ids)
		for _, id := range ids {
			activeChannels[id] = true
		}
	}
	allCountry := map[string]bool{}
	{
		var abbrs []string
		database.DB().Table("country").Select("abbr").Find(&abbrs)
		for _, a := range abbrs {
			allCountry[a] = true
		}
	}
	selectChannelIDs := []int{}
	for _, item := range items {
		tIDs := splitInts(hlpStr(item["channel_ids"]))
		for _, cid := range tIDs {
			if !activeChannels[cid] {
				core.ReturnJson(c, -1, "请选择有效渠道", nil)
				return
			}
		}
		if len(tIDs) != len(hlpUniqueInts(tIDs)) {
			core.ReturnJson(c, -1, "渠道重复", nil)
			return
		}
		selectChannelIDs = append(selectChannelIDs, tIDs...)

		tCountries := splitCommaRaw(hlpStr(item["country"]))
		for _, tc := range tCountries {
			if !allCountry[tc] {
				core.ReturnJson(c, -1, "请选择有效国家", nil)
				return
			}
		}
		if len(tCountries) != len(hlpUniqueStrings(tCountries)) {
			core.ReturnJson(c, -1, "国家重复", nil)
			return
		}
	}
	if len(selectChannelIDs) != len(hlpUniqueInts(selectChannelIDs)) {
		core.ReturnJson(c, -1, "渠道配置重复", nil)
		return
	}

	var topUID int
	database.DB().Table("user").Select("top_uid").Where("id = ?", userID).Scan(&topUID)
	if msg, ok2 := hlpCheckUserPricePerm(c, userID, topUID); !ok2 {
		core.ReturnJson(c, -1, msg, nil)
		return
	}

	// 组装数据：{"channel_ids":"country"}（保序 JSON）
	database.DB().Table("user_products_price").Where("id = ?", rowID).Updates(map[string]interface{}{
		"chn_cfg":     hlpMarshalOrderedPairs(items, "channel_ids", "country"),
		"update_time": time.Now().Unix(),
	})
	hlpSyncUserProductsPriceOne(userID, productID)
	core.ReturnJson(c, 0, "success", nil)
}

// ---------------------------------------------------------------------------
// 内部辅助（hlp 前缀）
// ---------------------------------------------------------------------------

// hlpDecodeConfigArray 解析 config JSON 数组（空串视为清空配置）
func hlpDecodeConfigArray(c *gin.Context, configStr string) ([]map[string]interface{}, bool) {
	var items []map[string]interface{}
	if configStr != "" {
		if err := json.Unmarshal([]byte(configStr), &items); err != nil {
			core.ReturnJson(c, -1, "配置错误，所有参数必填", nil)
			return nil, false
		}
	}
	if items == nil {
		items = []map[string]interface{}{}
	}
	return items, true
}

// hlpUserProductPriceRow 查询用户已配置的产品行，返回行ID和渠道ID串
func hlpUserProductPriceRow(userID, productID int) (int, string) {
	var row struct {
		ID         int    `gorm:"column:id"`
		ChannelIDs string `gorm:"column:channel_ids"`
	}
	database.DB().Table("user_products_price").Select("id, channel_ids").
		Where("user_id = ? AND product_id = ? AND status = 1", userID, productID).Scan(&row)
	return row.ID, row.ChannelIDs
}

// hlpCheckUserPricePerm 配置用户项目/精细运营的权限校验（对齐 PHP 权限段）
func hlpCheckUserPricePerm(c *gin.Context, userID, topUID int) (string, bool) {
	curID := currentUserID(c)
	var curRoleID int
	database.DB().Table("user").Select("role_id").Where("id = ?", curID).Scan(&curRoleID)
	if topUID > 0 && topUID != curID && topUID != userID {
		return "Please contact the administrator to configure", false
	}
	if topUID == 0 && curRoleID != 1 {
		return "Please contact the super administrator to configure", false
	}
	if userID == curID && curRoleID != 1 {
		return "Please contact the administrator to configure the project", false
	}
	return "", true
}

// hlpBuildPriceConfig 组装 price_config/nw_cfg/chn_cfg（对齐 PHP userList 数据加工）
func hlpBuildPriceConfig(ps []map[string]interface{}) ([]map[string]interface{}, map[string]interface{}, map[string]interface{}) {
	priceConfig := []map[string]interface{}{}
	nwCfg := map[string]interface{}{}
	chnCfg := map[string]interface{}{}
	for _, p := range ps {
		// 渠道权重（cw_cfg），兼容旧数据：channel_ids 有值且 cw_cfg 为空时默认权重 100
		channel := []map[string]interface{}{}
		cwCfg := hlpStr(p["cw_cfg"])
		if hlpStr(p["channel_ids"]) != "" && cwCfg == "" {
			cwCfg = strings.ReplaceAll(hlpStr(p["channel_ids"]), ",", "_") + "-100"
		}
		for _, grp := range hlpParseDashGroups(cwCfg) {
			channel = append(channel, map[string]interface{}{
				"channel_ids": strings.ReplaceAll(grp[0], "_", ","),
				"weight":      grp[1],
			})
		}
		p["channel"] = channel

		// 国家价格（cp_cfg）
		countryPrice := []map[string]interface{}{}
		for _, grp := range hlpParseDashGroups(hlpStr(p["cp_cfg"])) {
			countryPrice = append(countryPrice, map[string]interface{}{
				"country_ids": strings.ReplaceAll(grp[0], "_", ","),
				"price":       grp[1],
			})
		}
		p["country_price"] = countryPrice

		priceConfig = append(priceConfig, p)
		pidKey := fmt.Sprint(toInt(p["product_id"]))

		// 国家权重（nw_cfg）：cid-weight 按 weight 聚合为国家列表
		nwList := []map[string]interface{}{}
		weightCountries := map[string]string{}
		var weightOrder []string
		for _, vn := range splitCommaRaw(hlpStr(p["nw_cfg"])) {
			vnArr := strings.SplitN(vn, "-", 2)
			if len(vnArr) != 2 {
				continue
			}
			if prev, ok := weightCountries[vnArr[1]]; ok {
				weightCountries[vnArr[1]] = prev + "," + vnArr[0]
			} else {
				weightCountries[vnArr[1]] = vnArr[0]
				weightOrder = append(weightOrder, vnArr[1])
			}
		}
		for _, w := range weightOrder {
			nwList = append(nwList, map[string]interface{}{"country": weightCountries[w], "weight": w})
		}
		if len(nwList) > 0 {
			nwCfg[pidKey] = nwList
		}

		// 渠道国家配置（chn_cfg）：JSON {"channel_ids":"country"}
		chnList := []map[string]interface{}{}
		for _, kv := range hlpParseOrderedJSON(hlpStr(p["chn_cfg"])) {
			chnList = append(chnList, map[string]interface{}{"channel_ids": kv[0], "country": kv[1]})
		}
		if len(chnList) > 0 {
			chnCfg[pidKey] = chnList
		}
	}
	return priceConfig, nwCfg, chnCfg
}

// hlpParseDashGroups 解析 "a_b-w,c-d" 为 [[a_b,w],[c,d]]
func hlpParseDashGroups(s string) [][]string {
	out := [][]string{}
	for _, grp := range splitCommaRaw(s) {
		parts := strings.SplitN(grp, "-", 2)
		if len(parts) == 2 {
			out = append(out, parts)
		}
	}
	return out
}

// hlpParseOrderedJSON 保序解析 JSON 对象，返回 [{"k","v"},...]
func hlpParseOrderedJSON(s string) [][2]string {
	out := [][2]string{}
	if s == "" {
		return out
	}
	dec := json.NewDecoder(strings.NewReader(s))
	tok, err := dec.Token()
	if err != nil || tok != json.Delim('{') {
		return out
	}
	for dec.More() {
		k, err := dec.Token()
		if err != nil {
			break
		}
		var v interface{}
		if err := dec.Decode(&v); err != nil {
			break
		}
		out = append(out, [2]string{fmt.Sprint(k), hlpStr(v)})
	}
	return out
}

// hlpMarshalOrderedPairs 把 items 的 keyField/valueField 组装为保序 JSON 对象
func hlpMarshalOrderedPairs(items []map[string]interface{}, keyField, valField string) string {
	if len(items) == 0 {
		return "[]"
	}
	var sb strings.Builder
	sb.WriteString("{")
	for i, item := range items {
		if i > 0 {
			sb.WriteString(",")
		}
		k, _ := json.Marshal(hlpStr(item[keyField]))
		v, _ := json.Marshal(hlpStr(item[valField]))
		sb.Write(k)
		sb.WriteString(":")
		sb.Write(v)
	}
	sb.WriteString("}")
	return sb.String()
}

// hlpFloatOk 任意值转 float（字符串/数字）
func hlpFloatOk(v interface{}) (float64, bool) {
	switch t := v.(type) {
	case nil:
		return 0, false
	case float64:
		return t, true
	case float32:
		return float64(t), true
	case int:
		return float64(t), true
	case int64:
		return float64(t), true
	case string:
		f, err := strconv.ParseFloat(strings.TrimSpace(t), 64)
		if err != nil {
			return 0, false
		}
		return f, true
	}
	return 0, false
}

// hlpTrimFloat 格式化权重数字：整数不带小数点（对齐 PHP 拼接效果）
func hlpTrimFloat(f float64) string {
	if f == float64(int64(f)) {
		return fmt.Sprint(int64(f))
	}
	return strconv.FormatFloat(f, 'f', -1, 64)
}

// hlpUniqueInts 去重
func hlpUniqueInts(in []int) []int {
	seen := map[int]bool{}
	out := []int{}
	for _, v := range in {
		if !seen[v] {
			seen[v] = true
			out = append(out, v)
		}
	}
	return out
}

// hlpUniqueStrings 去重
func hlpUniqueStrings(in []string) []string {
	seen := map[string]bool{}
	out := []string{}
	for _, v := range in {
		if !seen[v] {
			seen[v] = true
			out = append(out, v)
		}
	}
	return out
}

// hlpGetUserBrief 当前用户简要（id/is_admin/role_is_admin/top_uid）
func hlpGetUserBrief(userID int) map[string]interface{} {
	var row struct {
		ID          int `gorm:"column:id"`
		RoleID      int `gorm:"column:role_id"`
		TopUID      int `gorm:"column:top_uid"`
		RoleIsAdmin int `gorm:"column:role_is_admin"`
	}
	database.DB().Table("user a").
		Select("a.id, a.role_id, a.top_uid, b.is_admin AS role_is_admin").
		Joins("LEFT JOIN roles b ON a.role_id = b.id").
		Where("a.id = ?", userID).Scan(&row)
	return map[string]interface{}{
		"id":            row.ID,
		"role_id":       row.RoleID,
		"top_uid":       row.TopUID,
		"is_admin":      row.RoleIsAdmin,
		"role_is_admin": row.RoleIsAdmin,
	}
}

// hlpUsername 按用户ID取用户名（仅用于日志展示）
func hlpUsername(userID int) string {
	var name string
	database.DB().Table("user").Select("username").Where("id = ?", userID).Scan(&name)
	return name
}

// hlpCanManageUser 校验当前登录用户是否有权操作目标用户
// 与 UserList 可见范围一致：管理员（角色 is_admin=1）可操作所有用户；
// 非管理员只能操作自己或名下用户（p_uid / top_uid 为自己）
func hlpCanManageUser(c *gin.Context, targetID int) bool {
	uid := currentUserID(c)
	if uid == 0 || targetID == 0 {
		return false
	}
	if targetID == uid {
		return true
	}
	if toInt(hlpGetUserBrief(uid)["is_admin"]) == 1 {
		return true
	}
	var cnt int64
	database.DB().Table("user").
		Where("id = ? AND status IN (1,2) AND (p_uid = ? OR top_uid = ?)", targetID, uid, uid).
		Count(&cnt)
	return cnt > 0
}

// hlpPasswordCheck 密码校验（字母+数字，8-20位，对齐 PHP passwordCheck）
func hlpPasswordCheck(pwd string) bool {
	if len(pwd) < 8 || len(pwd) > 20 {
		return false
	}
	var hasLetter, hasDigit bool
	for _, ch := range pwd {
		switch {
		case ch >= 'a' && ch <= 'z', ch >= 'A' && ch <= 'Z':
			hasLetter = true
		case ch >= '0' && ch <= '9':
			hasDigit = true
		}
	}
	return hasLetter && hasDigit
}

// hlpUpdateUserSecret 生成并保存 api_token（upsert user_secret）
// 注意：user_secret 表主键是 user_id，没有 id 字段，必须按 user_id 更新
func hlpUpdateUserSecret(tx *gorm.DB, userID int) string {
	token := hlpRandStr(32, 7)
	now := time.Now().Unix()
	res := tx.Table("user_secret").Where("user_id = ?", userID).Updates(map[string]interface{}{
		"api_token": token, "update_time": now,
	})
	if res.Error != nil {
		core.Logf("api", "保存api_token更新失败，user_id：%d，err：%v", userID, res.Error)
		return token
	}
	if res.RowsAffected == 0 {
		if err := tx.Table("user_secret").Create(map[string]interface{}{
			"user_id": userID, "api_token": token, "create_time": now, "update_time": now,
		}).Error; err != nil {
			core.Logf("api", "保存api_token插入失败，user_id：%d，err：%v", userID, err)
		}
	}
	return token
}

func hlpUpdateUserSecretTx(tx *gorm.DB, userID int) {
	hlpUpdateUserSecret(tx, userID)
}

// hlpRandStr 随机字符串（对齐 PHP rand_str）
func hlpRandStr(length int, typ int) string {
	sets := map[int]string{
		1: "0123456789",
		2: "abcdefghijklmnopqrstuvwxyz",
		3: "ABCDEFGHIJKLMNOPQRSTUVWXYZ",
		4: "0123456789abcdefghijklmnopqrstuvwxyz",
		5: "0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ",
		6: "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ",
		7: "0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ",
	}
	chars := sets[typ]
	if chars == "" {
		chars = sets[1]
	}
	buf := make([]byte, length)
	rnd := make([]byte, length)
	rand.Read(rnd)
	for i := range buf {
		buf[i] = chars[int(rnd[i])%len(chars)]
	}
	return string(buf)
}

// hlpSysConfig 读取全局配置值
func hlpSysConfig(key string) string {
	var v string
	database.DB().Table("sys_config").Select("config_value").Where("config_key = ?", key).Scan(&v)
	return v
}

// hlpSyncUser 同步用户 redis
func hlpSyncUser(userID int) {
	var row map[string]interface{}
	database.DB().Table("user a").
		Select("a.id AS user_id, a.username, a.status, a.is_integral_mark, a.is_mark, b.api_token").
		Joins("LEFT JOIN user_secret b ON a.id = b.user_id").
		Where("a.id = ?", userID).Take(&row)
	if row == nil {
		return
	}
	bs := hlpMustJSON(row)
	database.R().Set(database.Ctx(), database.K("user_key", map[string]string{"[USER_ID]": fmt.Sprint(userID)}), bs, 0)
}

// hlpSyncUserProductsPrice 同步用户产品价格 redis
func hlpSyncUserProductsPrice(userID int) {
	var rows []map[string]interface{}
	database.DB().Table("user_products_price a").
		Select("a.id, a.user_id, a.product_id, a.channel_ids, a.price, a.cp_cfg, a.max_limit, b.api_pid, b.p2, b.p3, b.p4, b.p5, b.p6").
		Joins("LEFT JOIN products b ON a.product_id = b.product_id").
		Where("a.user_id = ? AND a.status = 1", userID).Find(&rows)
	bs := hlpMustJSON(rows)
	database.R().Set(database.Ctx(), database.K("user_products_price_key", map[string]string{"[USER_ID]": fmt.Sprint(userID)}), bs, 0)
}

// hlpSyncUserProductsPriceOne 同步单个用户产品价格 redis（对齐 PHP syncRedisUserProductsPriceOne）
func hlpSyncUserProductsPriceOne(userID, productID int) {
	var row map[string]interface{}
	database.DB().Table("user_products_price a").
		Select("a.channel_ids, a.price, a.max_limit, a.cw_map, a.nw_cfg, a.cp_cfg, a.chn_cfg, b.api_pid, b.p2, b.p3, b.p4, b.p5, b.p6, b.p7, b.p8, b.p9, b.p10, b.p11, b.p12, b.p13, b.p14, b.p15, b.p16, b.p17, b.p18").
		Joins("LEFT JOIN products b ON a.product_id = b.product_id").
		Where("a.user_id = ? AND a.product_id = ? AND a.status = 1", userID, productID).Take(&row)
	if row == nil {
		return
	}
	bs := hlpMustJSON(row)
	database.R().Set(database.Ctx(), database.K("user_products_key", map[string]string{
		"[USER_ID]": fmt.Sprint(userID), "[PRODUCT_ID]": fmt.Sprint(productID),
	}), bs, 0)
}

func hlpMustJSON(v interface{}) string {
	bs, _ := json.Marshal(v)
	return string(bs)
}
