package httpx

import (
	"compress/gzip"
	"io"
)

// gzipReader 手动解压 gzip 响应（http.Client 在手动设置 Accept-Encoding 时不会自动解压）
func newGzipReader(r io.Reader) io.Reader {
	gr, err := gzip.NewReader(r)
	if err != nil {
		return r
	}
	return gr
}
