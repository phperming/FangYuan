package handler

import (
	"encoding/base64"
	"net/http"
	"time"

	"github.com/gin-gonic/gin"
	"github.com/mojocn/base64Captcha"
	"golang.org/x/crypto/bcrypt"

	"snowflake-sms/internal/api/middleware"
	"snowflake-sms/internal/core"
	"snowflake-sms/internal/database"
	"snowflake-sms/internal/service/ordersvc"
)

// 图形验证码：内存存储 + Cookie 传递 captcha_id（对齐原 think-captcha 的会话校验）
var captchaStore = base64Captcha.NewMemoryStore(1024, 5*time.Minute)

const captchaCookie = "captcha_id"

// LoginTest 测试接口
func LoginTest(c *gin.Context) {
	c.String(http.StatusOK, "Hello World")
}

// RefreshCode 生成图形验证码，返回 PNG
func RefreshCode(c *gin.Context) {
	driver := base64Captcha.NewDriverDigit(80, 240, 4, 0.7, 80)
	cp := base64Captcha.NewCaptcha(driver, captchaStore)
	id, b64s, _, err := cp.Generate()
	if err != nil {
		core.ReturnJson(c, -1, "captcha generate error", nil)
		return
	}
	// 5 分钟过期
	c.SetCookie(captchaCookie, id, 300, "/", "", false, true)
	c.Data(http.StatusOK, "image/png", []byte(b64sData(b64s)))
}

// b64sData 去掉 data:image/png;base64, 前缀后输出原始 PNG
func b64sData(b64s string) string {
	const prefix = "data:image/png;base64,"
	if len(b64s) > len(prefix) && b64s[:len(prefix)] == prefix {
		if bs, err := base64.StdEncoding.DecodeString(b64s[len(prefix):]); err == nil {
			return string(bs)
		}
	}
	return b64s
}

// Login 用户登录（POST）
func Login(c *gin.Context) {
	username := postOrQuery(c, "username")
	password := postOrQuery(c, "password")
	code := postOrQuery(c, "code")
	if username == "" || password == "" || code == "" {
		core.ReturnJson(c, -1, "wrong parameter", nil)
		return
	}

	// 验证码校验（Cookie 中携带 captcha_id）
	captchaID, err := c.Cookie(captchaCookie)
	if err != nil || !captchaStore.Verify(captchaID, code, true) {
		core.ReturnJson(c, -1, "Captcha error", nil)
		return
	}

	// 查询用户
	var user struct {
		ID            int    `gorm:"column:id"`
		Username      string `gorm:"column:username"`
		PasswordHash  string `gorm:"column:password_hash"`
		RoleID        int    `gorm:"column:role_id"`
		Status        int    `gorm:"column:status"`
		LastLoginTime int64  `gorm:"column:last_login_time"`
		Token         string `gorm:"column:token"`
		ExpireTime    int64  `gorm:"column:expire_time"`
	}
	err = database.DB().Table("user").Where("username = ?", username).First(&user).Error
	if err != nil {
		core.ReturnJson(c, -1, "User does not exist", nil)
		return
	}
	// 密码校验（bcrypt，对齐 PHP password_verify）
	if bcrypt.CompareHashAndPassword([]byte(user.PasswordHash), []byte(password)) != nil {
		core.ReturnJson(c, -1, "wrong password", nil)
		return
	}
	if user.Status != 1 {
		core.ReturnJson(c, -1, "user disabled", nil)
		return
	}
	// 角色状态校验
	var role struct {
		Status int `gorm:"column:status"`
		TopID  int `gorm:"column:top_id"`
	}
	if err := database.DB().Table("roles").Where("id = ?", user.RoleID).First(&role).Error; err != nil || role.Status != 1 {
		core.ReturnJson(c, -1, "user role disabled", nil)
		return
	}
	if role.TopID > 0 && role.TopID != user.RoleID {
		var topStatus int
		database.DB().Table("roles").Select("status").Where("id = ?", role.TopID).Scan(&topStatus)
		if topStatus != 1 {
			core.ReturnJson(c, -1, "role disabled", nil)
			return
		}
	}

	// 生成 token（6 小时）
	expireTime := time.Now().Unix() + 21600
	token, err := middleware.GenToken(user.ID, expireTime)
	if err != nil {
		core.ReturnJson(c, -1, "token generate error", nil)
		return
	}
	lastLoginTime := user.LastLoginTime
	database.DB().Table("user").Where("id = ?", user.ID).Updates(map[string]interface{}{
		"token":           token,
		"expire_time":     expireTime,
		"last_login_time": time.Now().Unix(),
		"last_login_ip":   c.ClientIP(),
	})

	info, err := getUserInfoFull(user.ID)
	if err != nil {
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}
	info["last_login_time"] = lastLoginTime
	core.ReturnJson(c, 0, "success", info)
}

// getUserInfoFull 登录返回的用户完整信息（对齐 BaseService::getUserInfo）
func getUserInfoFull(userID int) (map[string]interface{}, error) {
	var user struct {
		ID       int    `gorm:"column:id"`
		Username string `gorm:"column:username"`
		RoleID   int    `gorm:"column:role_id"`
		Integral int64  `gorm:"column:integral"`
		Token    string `gorm:"column:token"`
		Status   int    `gorm:"column:status"`
	}
	err := database.DB().Table("user").Where("id = ?", userID).
		Select("id, username, role_id, integral, token, status").First(&user).Error
	if err != nil {
		return nil, err
	}
	var isAdmin int
	database.DB().Table("roles").Select("is_admin").Where("id = ?", user.RoleID).Scan(&isAdmin)

	freezing := ordersvc.GetRedisUserFreezingIntegral(userID)

	var apiToken string
	database.DB().Table("user_secret").Select("api_token").Where("user_id = ?", userID).Scan(&apiToken)

	return map[string]interface{}{
		"id":                user.ID,
		"username":          user.Username,
		"role_id":           user.RoleID,
		"integral":          user.Integral,
		"freezing_integral": freezing,
		"token":             user.Token,
		"status":            user.Status,
		"is_admin":          isAdmin,
		"api_token":         apiToken,
		"api_down_url":      "/uploads/API.pdf",
		"menus":             userMenus(user.RoleID, []int{0, 1, 2}, false),
	}, nil
}
