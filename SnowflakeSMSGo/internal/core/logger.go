package core

import (
	"fmt"
	"os"
	"path/filepath"
	"sync"
	"time"
)

// Logger 文件日志，对齐原 PHP this_log：log/YYYYMMDD/app_xxx.log
type Logger struct {
	dir string
	mu  sync.Mutex
}

var stdLogger *Logger

func InitLogger(dir string) {
	if err := os.MkdirAll(dir, 0o755); err != nil {
		panic(err)
	}
	stdLogger = &Logger{dir: dir}
}

// Log 写日志，filename 对应原 PHP 的 this_log($log, $filename)
func Log(log string, filename ...string) {
	if stdLogger == nil {
		InitLogger("./log")
	}
	name := "info"
	if len(filename) > 0 && filename[0] != "" {
		name = filename[0]
	}
	stdLogger.write(name, log)
}

func (l *Logger) write(filename, log string) {
	l.mu.Lock()
	defer l.mu.Unlock()
	day := time.Now().Format("20060102")
	dir := filepath.Join(l.dir, day)
	if err := os.MkdirAll(dir, 0o755); err != nil {
		return
	}
	f, err := os.OpenFile(filepath.Join(dir, "app_"+filename+".log"), os.O_CREATE|os.O_APPEND|os.O_WRONLY, 0o644)
	if err != nil {
		return
	}
	defer f.Close()
	fmt.Fprintf(f, "[%s] %s\n", time.Now().Format("2006-01-02 15:04:05"), log)
}

// Logf 格式化写日志
func Logf(filename string, format string, args ...interface{}) {
	Log(fmt.Sprintf(format, args...), filename)
}

// LogSub 写入 log/<sub>/YYYYMMDD/app_<filename>.log（如资源方取码响应日志 log/fetch/20261103/app_api_3.log）
func LogSub(sub, filename, log string) {
	if stdLogger == nil {
		InitLogger("./log")
	}
	stdLogger.writeSub(sub, filename, log)
}

// LogDir 日志根目录（供读取方定位 LogSub 写出的文件）
func LogDir() string {
	if stdLogger == nil {
		InitLogger("./log")
	}
	return stdLogger.dir
}

func (l *Logger) writeSub(sub, filename, log string) {
	l.mu.Lock()
	defer l.mu.Unlock()
	day := time.Now().Format("20060102")
	dir := filepath.Join(l.dir, sub, day)
	if err := os.MkdirAll(dir, 0o755); err != nil {
		return
	}
	f, err := os.OpenFile(filepath.Join(dir, "app_"+filename+".log"), os.O_CREATE|os.O_APPEND|os.O_WRONLY, 0o644)
	if err != nil {
		return
	}
	defer f.Close()
	fmt.Fprintf(f, "[%s] %s\n", time.Now().Format("2006-01-02 15:04:05"), log)
}
