package middleware

import (
	"bytes"
	"encoding/json"
	"fmt"
	"io"
	"net/http"
	"strconv"
	"strings"

	"github.com/gin-gonic/gin"
)

// JSONBodyToForm 前端 axios 统一以 application/json POST，
// 而后端取值统一走 c.PostForm（对齐 PHP 的 $request->param()，表单/JSON 通吃）。
// 该中间件把 JSON body 展开进 c.Request.PostForm，让所有 handler 无感知兼容。
// multipart（文件上传）与空 body 直接放行。
func JSONBodyToForm() gin.HandlerFunc {
	return func(c *gin.Context) {
		if c.Request.Method != http.MethodPost && c.Request.Method != http.MethodPut && c.Request.Method != http.MethodPatch {
			c.Next()
			return
		}
		ct := c.ContentType()
		if ct != "application/json" {
			c.Next()
			return
		}

		body, err := io.ReadAll(c.Request.Body)
		if err != nil {
			c.Next()
			return
		}
		// 还原 body，便于后续 ShouldBindJSON 等读取
		c.Request.Body = io.NopCloser(bytes.NewReader(body))

		if len(bytes.TrimSpace(body)) == 0 {
			c.Next()
			return
		}

		var m map[string]interface{}
		dec := json.NewDecoder(bytes.NewReader(body))
		dec.UseNumber() // 数字保留原始十进制表示，避免 float64 的科学计数法问题
		if err := dec.Decode(&m); err != nil {
			// 非法 JSON 交给后续处理（保持原行为）
			c.Next()
			return
		}

		if c.Request.PostForm == nil {
			c.Request.PostForm = make(map[string][]string)
		}
		for k, v := range m {
			switch t := v.(type) {
			case nil:
			case string:
				c.Request.PostForm.Set(k, t)
			case json.Number:
				// 时间戳等大整数走这里：若用 fmt %v 转 float64 会得到
				// 科学计数法（如 1.7620512e+09），ParseInt 失败导致过滤条件丢失
				c.Request.PostForm.Set(k, string(t))
			case bool:
				c.Request.PostForm.Set(k, fmt.Sprintf("%v", t))
			case float64:
				// 兜底：'f' 格式不输出科学计数法
				c.Request.PostForm.Set(k, strconv.FormatFloat(t, 'f', -1, 64))
			case []interface{}:
				// 数组转逗号分隔（对齐前端 join 行为）；json.Number 直接取原文
				parts := make([]string, 0, len(t))
				for _, item := range t {
					if n, ok := item.(json.Number); ok {
						parts = append(parts, string(n))
					} else {
						parts = append(parts, fmt.Sprintf("%v", item))
					}
				}
				c.Request.PostForm.Set(k, strings.Join(parts, ","))
			default:
				if b, err := json.Marshal(v); err == nil {
					c.Request.PostForm.Set(k, string(b))
				}
			}
		}
		c.Next()
	}
}
