package handler

import (
	"crypto/md5"
	"fmt"
	"os"
	"path/filepath"
	"time"

	"github.com/gin-gonic/gin"
	"github.com/google/uuid"

	"snowflake-sms/internal/core"
)

// uploadBaseDir 上传根目录（对齐原 public/storage）
const uploadBaseDir = "./public/storage"

// FileUpload 文件上传，返回可访问路径 /storage/YYYYMMDD/md5/xxx.ext
func FileUpload(c *gin.Context) {
	fh, err := c.FormFile("file")
	if err != nil {
		core.ReturnJson(c, -1, "file 必填", nil)
		return
	}
	if fh.Size > 50<<20 {
		core.ReturnJson(c, -1, "文件不能超过 50MB", nil)
		return
	}
	src, err := fh.Open()
	if err != nil {
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}
	defer src.Close()

	buf := make([]byte, fh.Size)
	if _, err := src.Read(buf); err != nil && fh.Size > 0 {
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}
	sum := md5.Sum(buf)
	ext := filepath.Ext(fh.Filename)
	day := time.Now().Format("20060102")
	rel := fmt.Sprintf("/storage/%s/%x/%s%s", day, sum, uuid.NewString(), ext)
	abs := filepath.Join(uploadBaseDir, day, fmt.Sprintf("%x", sum))
	if err := os.MkdirAll(abs, 0o755); err != nil {
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}
	if err := os.WriteFile(filepath.Join(uploadBaseDir, rel), buf, 0o644); err != nil {
		core.ReturnJson(c, -1, err.Error(), nil)
		return
	}
	core.ReturnJson(c, 0, "success", map[string]interface{}{
		"file_url": rel,
		"name":     fh.Filename,
	})
}
