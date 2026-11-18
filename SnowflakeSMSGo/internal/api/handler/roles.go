package handler

import (
	"time"

	"github.com/gin-gonic/gin"

	"snowflake-sms/internal/core"
	"snowflake-sms/internal/database"
)

// RolesPageList 角色列表
func RolesPageList(c *gin.Context) {
	page, size := pageParams(c)
	rolename := postOrQuery(c, "rolename")
	status := postInt(c, "status", 0)

	query := database.DB().Table("roles")
	if rolename != "" {
		query = query.Where("rolename LIKE ?", "%"+rolename+"%")
	}
	if status > 0 {
		query = query.Where("status = ?", status)
	}
	var total int64
	query.Count(&total)

	var rows []map[string]interface{}
	query.Select("id, rolename, status, remark, purview, is_admin, top_id, create_time, update_time").
		Order("id ASC").
		Offset((page - 1) * size).Limit(size).
		Find(&rows)
	core.ReturnPage(c, 0, "success", rows, total)
}

// RolesSearchMenusList 角色权限菜单：allMenus + selected
func RolesSearchMenusList(c *gin.Context) {
	roleID := postInt(c, "role_id", 0)

	// 全部菜单（角色 1 视角，取全量可见菜单）
	allMenus := userMenus(1, []int{0, 1, 2}, false)

	selected := []int{}
	if roleID > 0 {
		var purview string
		database.DB().Table("roles").Select("purview").Where("id = ?", roleID).Scan(&purview)
		selected = splitInts(purview)
	}
	core.ReturnJson(c, 0, "success", map[string]interface{}{
		"allMenus": allMenus,
		"selected": selected,
	})
}

// RolesAdd 新增/编辑角色
func RolesAdd(c *gin.Context) {
	id := postInt(c, "role_id", 0)
	rolename := postOrQuery(c, "rolename")
	status := postInt(c, "status", 0)
	remark := postOrQuery(c, "remark")
	purview := postOrQuery(c, "purview")
	isAdmin := postInt(c, "is_admin", 0)
	topID := postInt(c, "top_id", 0)

	if rolename == "" || status == 0 {
		core.ReturnJson(c, -1, "rolename/status 必填", nil)
		return
	}
	now := time.Now().Unix()
	if id > 0 {
		res := database.DB().Table("roles").Where("id = ?", id).Updates(map[string]interface{}{
			"rolename":    rolename,
			"status":      status,
			"remark":      remark,
			"purview":     purview,
			"is_admin":    isAdmin,
			"top_id":      topID,
			"update_time": now,
		})
		if res.Error != nil || res.RowsAffected == 0 {
			core.ReturnJson(c, -1, "update failed", nil)
			return
		}
	} else {
		// 重名校验
		var cnt int64
		database.DB().Table("roles").Where("rolename = ?", rolename).Count(&cnt)
		if cnt > 0 {
			core.ReturnJson(c, -1, "role already exists", nil)
			return
		}
		err := database.DB().Table("roles").Create(map[string]interface{}{
			"rolename":    rolename,
			"status":      status,
			"remark":      remark,
			"purview":     purview,
			"is_admin":    isAdmin,
			"top_id":      topID,
			"create_time": now,
		}).Error
		if err != nil {
			core.ReturnJson(c, -1, err.Error(), nil)
			return
		}
	}
	core.ReturnJson(c, 0, "success", nil)
}

// RolesDel 删除角色（软删：status=3）
func RolesDel(c *gin.Context) {
	roleID := postInt(c, "role_id", 0)
	if roleID == 0 {
		core.ReturnJson(c, -1, "role_id 必填", nil)
		return
	}
	res := database.DB().Table("roles").Where("id = ?", roleID).
		Updates(map[string]interface{}{"status": 3, "update_time": time.Now().Unix()})
	if res.Error != nil || res.RowsAffected == 0 {
		core.ReturnJson(c, -1, "delete failed", nil)
		return
	}
	core.ReturnJson(c, 0, "success", nil)
}
