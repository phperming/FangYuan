// Package middleware 鉴权中间件
package middleware

import (
	"net/http"
	"strings"
	"time"

	"github.com/gin-gonic/gin"
	"github.com/golang-jwt/jwt/v5"

	"snowflake-sms/internal/config"
	"snowflake-sms/internal/core"
)

// interfaceConfig 对齐原 PHP config/config.php INTERFACE_CONFIG
var appKeyConfig = map[string]string{
	"j7MzOjuOUGiHQfSL": "dA2lPKvbdWQ3qk7VwaFbLK8q0453pBRTqzq5TEi4HuHaiXDSlwoMOdjxFdYDfYh4",
}

const signValidity = 60 // 签名有效期(秒)，0 表示不过期

// SignCheck sign 校验中间件（对齐原 OpenBase/checkSign）
// 规则：sign = md5("appKey={appKey}t={t}{security}") 小写
func SignCheck() gin.HandlerFunc {
	return func(c *gin.Context) {
		appKey := c.GetHeader("appkey")
		t := c.GetHeader("t")
		sign := c.GetHeader("sign")
		security, ok := appKeyConfig[appKey]
		if !ok {
			c.AbortWithStatusJSON(http.StatusOK, gin.H{"result": -1, "tips": "appKey error", "data": []interface{}{}})
			return
		}
		if signValidity > 0 {
			var ts int64
			if _, err := fmtSscanf(t, &ts); err != nil || abs64(time.Now().Unix()-ts) > signValidity {
				c.AbortWithStatusJSON(http.StatusOK, gin.H{"result": -1, "tips": "sign expire", "data": []interface{}{}})
				return
			}
		}
		expect := md5hex("appKey=" + appKey + "t=" + t + security)
		if !strings.EqualFold(sign, expect) {
			c.AbortWithStatusJSON(http.StatusOK, gin.H{"result": -1, "tips": "sign failed", "data": []interface{}{}})
			return
		}
		c.Next()
	}
}

// TokenClaims JWT 载荷
type TokenClaims struct {
	ID         int   `json:"id"`
	ExpireTime int64 `json:"expire_time"`
	jwt.RegisteredClaims
}

// TokenCheck 后台 token 校验（对齐原 ApiBase 行为：header token -> user）
// 将 user_id / role_id / is_admin 写入上下文
func TokenCheck() gin.HandlerFunc {
	return func(c *gin.Context) {
		tokenStr := c.GetHeader("token")
		if tokenStr == "" {
			core.AbortJson(c, -1, "token error")
			return
		}
		claims, err := ParseToken(tokenStr)
		if err != nil {
			core.AbortJson(c, -1, "token error")
			return
		}
		c.Set("user_id", claims.ID)
		c.Next()
	}
}

// GenToken 生成 token（对齐原 getToken：data={id, expire_time}, exp=expire_time）
func GenToken(userID int, expireTime int64) (string, error) {
	claims := TokenClaims{
		ID:         userID,
		ExpireTime: expireTime,
		RegisteredClaims: jwt.RegisteredClaims{
			IssuedAt:  jwt.NewNumericDate(time.Now()),
			ExpiresAt: jwt.NewNumericDate(time.Unix(expireTime, 0)),
		},
	}
	return jwt.NewWithClaims(jwt.SigningMethodHS256, claims).SignedString([]byte(config.C().App.JWTKey))
}

// ParseToken 解析并校验 token
func ParseToken(tokenStr string) (*TokenClaims, error) {
	claims := &TokenClaims{}
	_, err := jwt.ParseWithClaims(tokenStr, claims, func(t *jwt.Token) (interface{}, error) {
		return []byte(config.C().App.JWTKey), nil
	}, jwt.WithLeeway(60*time.Second))
	if err != nil {
		return nil, err
	}
	return claims, nil
}

func abs64(v int64) int64 {
	if v < 0 {
		return -v
	}
	return v
}

func fmtSscanf(s string, out *int64) (int, error) {
	var n int64
	var neg bool
	if s == "" {
		return 0, errEmpty
	}
	i := 0
	if s[0] == '-' {
		neg = true
		i++
	}
	for ; i < len(s); i++ {
		if s[i] < '0' || s[i] > '9' {
			return 0, errNaN
		}
		n = n*10 + int64(s[i]-'0')
	}
	if neg {
		n = -n
	}
	*out = n
	return 1, nil
}

var errEmpty = errorString("empty")
var errNaN = errorString("not a number")

type errorString string

func (e errorString) Error() string { return string(e) }
