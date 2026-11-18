// Package handler 后台管理接口
package handler

import (
	"strconv"

	"github.com/gin-gonic/gin"

	"snowflake-sms/internal/database"
	"snowflake-sms/internal/model"
)

// pageParams 解析分页参数
func pageParams(c *gin.Context) (page, size int) {
	page, _ = strconv.Atoi(c.DefaultQuery("page", c.DefaultPostForm("page", "1")))
	size, _ = strconv.Atoi(c.DefaultQuery("size", c.DefaultPostForm("size", "10")))
	if page <= 0 {
		page = 1
	}
	if size <= 0 || size > 500 {
		size = 10
	}
	return
}

// postOrQuery 前端全部用 POST JSON/表单，统一取值
func postOrQuery(c *gin.Context, key string) string {
	if v := c.PostForm(key); v != "" {
		return v
	}
	return c.Query(key)
}

// postInt 取 int 参数
func postInt(c *gin.Context, key string, def int) int {
	v := postOrQuery(c, key)
	if v == "" {
		return def
	}
	n, err := strconv.Atoi(v)
	if err != nil {
		return def
	}
	return n
}

// postInt64 取 int64 参数
func postInt64(c *gin.Context, key string, def int64) int64 {
	v := postOrQuery(c, key)
	if v == "" {
		return def
	}
	n, err := strconv.ParseInt(v, 10, 64)
	if err != nil {
		return def
	}
	return n
}

// postFloat 取 float64 参数（金额、汇率等可能带小数的参数）
func postFloat(c *gin.Context, key string, def float64) float64 {
	v := postOrQuery(c, key)
	if v == "" {
		return def
	}
	n, err := strconv.ParseFloat(v, 64)
	if err != nil {
		return def
	}
	return n
}

// currentUserID 当前登录用户ID（JWT 中间件注入）
func currentUserID(c *gin.Context) int {
	if v, ok := c.Get("user_id"); ok {
		if id, ok := v.(int); ok {
			return id
		}
	}
	return 0
}

// getUserByID 查询用户（带角色信息）
func getUserByID(userID int) (map[string]interface{}, error) {
	var user model.User
	err := database.DB().Table("user a").
		Select("a.*, b.is_admin").
		Joins("LEFT JOIN roles b ON a.role_id = b.id").
		Where("a.id = ?", userID).
		Scan(&user).Error
	if err != nil {
		return nil, err
	}
	out := map[string]interface{}{
		"id":              user.ID,
		"username":        user.Username,
		"role_id":         user.RoleID,
		"integral":        user.Integral,
		"token":           user.Token,
		"status":          user.Status,
		"last_login_time": user.LastLoginTime,
		"is_admin":        0,
	}
	var isAdmin int
	database.DB().Table("roles").Select("is_admin").Where("id = ?", user.RoleID).Scan(&isAdmin)
	out["is_admin"] = isAdmin
	return out, nil
}

// userMenus 按角色查询菜单树（对齐 BaseService::userMenus）
func userMenus(roleID int, menuTypes []int, inheritCondition bool) []map[string]interface{} {
	field := "id, pid, name, weigh, menu_type, is_inherit"
	query := database.DB().Table("menus").
		Select(field).
		Where("is_hide = 1").
		Where("is_white = 0").
		Where("menu_type IN ?", menuTypes).
		Order("weigh DESC, id ASC")

	if roleID > 2 && inheritCondition {
		query = query.Where("is_inherit = 1")
	}
	var menus []map[string]interface{}
	if roleID == 1 {
		if err := query.Find(&menus).Error; err != nil {
			return nil
		}
	} else {
		var purview string
		database.DB().Table("roles").Select("purview").Where("id = ?", roleID).Scan(&purview)
		ids := splitInts(purview)
		if len(ids) == 0 {
			return nil
		}
		if err := query.Where("id IN ?", ids).Find(&menus).Error; err != nil {
			return nil
		}
	}
	return buildMenuTree(menus, 0)
}

// buildMenuTree 递归构造菜单树
func buildMenuTree(data []map[string]interface{}, pid int) []map[string]interface{} {
	var child []map[string]interface{}
	for i := 0; i < len(data); i++ {
		v := data[i]
		if toInt(v["pid"]) == pid {
			v["children"] = buildMenuTree(data, toInt(v["id"]))
			child = append(child, v)
		}
	}
	return child
}

// splitInts "1,2,3" -> []int
func splitInts(s string) []int {
	var out []int
	for _, p := range splitComma(s) {
		if n, err := strconv.Atoi(p); err == nil {
			out = append(out, n)
		}
	}
	return out
}

func splitComma(s string) []string {
	var out []string
	for _, p := range splitCommaRaw(s) {
		if p != "" {
			out = append(out, p)
		}
	}
	return out
}

func splitCommaRaw(s string) []string {
	var out []string
	cur := ""
	for _, ch := range s {
		if ch == ',' {
			out = append(out, cur)
			cur = ""
		} else {
			cur += string(ch)
		}
	}
	out = append(out, cur)
	return out
}

// toInt 任意数字转 int
func toInt(v interface{}) int {
	switch t := v.(type) {
	case int:
		return t
	case int64:
		return int(t)
	case int32:
		return int(t)
	case float64:
		return int(t)
	case float32:
		return int(t)
	case string:
		n, _ := strconv.Atoi(t)
		return n
	case []byte:
		n, _ := strconv.Atoi(string(t))
		return n
	}
	return 0
}

// toInt64 任意数字转 int64
func toInt64(v interface{}) int64 {
	switch t := v.(type) {
	case int64:
		return t
	case int:
		return int64(t)
	case int32:
		return int64(t)
	case float64:
		return int64(t)
	case float32:
		return int64(t)
	case string:
		n, _ := strconv.ParseInt(t, 10, 64)
		return n
	case []byte:
		n, _ := strconv.ParseInt(string(t), 10, 64)
		return n
	}
	return 0
}
