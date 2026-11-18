package logger

import (
	"fmt"
	"os"
	"path/filepath"
	"strings"
	"sync"
	"time"
)

// Logger 异步日志：业务路径不落盘阻塞，单后台协程批量写
// 文件命名：{dir}/{Ymd}/{prefix}_{name}.log（按天分目录，便于排查和清理）
type Logger struct {
	dir  string
	ch   chan entry
	quit chan struct{}
	wg   sync.WaitGroup
}

type entry struct {
	name   string // 如 "error"、"count"、"api"
	prefix string // 如 "app"
	line   string
}

func New(dir string, size int) *Logger {
	l := &Logger{
		dir:  dir,
		ch:   make(chan entry, size),
		quit: make(chan struct{}),
	}
	l.wg.Add(1)
	go l.loop()
	return l
}

func (l *Logger) log(name, prefix, msg string) {
	line := fmt.Sprintf("[%s] %s", time.Now().Format("2006-01-02 15:04:05"), msg)
	select {
	case l.ch <- entry{name: name, prefix: prefix, line: line}:
	default:
		// 队列满直接丢弃，高并发下日志不能反压业务
	}
}

func (l *Logger) Errorf(format string, a ...any) { l.log("error", "app", fmt.Sprintf(format, a...)) }
func (l *Logger) Infof(format string, a ...any)  { l.log("info", "app", fmt.Sprintf(format, a...)) }
func (l *Logger) API(msg string)                 { l.log("api", "app", msg) }
func (l *Logger) Info(name, msg string)          { l.log(name, "app", msg) }

func (l *Logger) loop() {
	defer l.wg.Done()
	bufs := map[string][]string{}
	files := map[string]*os.File{} // key: "20060102/app_name"，按天分开句柄
	curDay := ""
	closeStale := func() {
		// 跨天后关闭旧日期的句柄，避免 fd 泄漏
		for k, f := range files {
			if !strings.HasPrefix(k, curDay+"/") {
				f.Close()
				delete(files, k)
			}
		}
	}
	ticker := time.NewTicker(time.Second)
	defer ticker.Stop()
	flush := func() {
		for k, lines := range bufs {
			f := files[k]
			if f == nil {
				continue
			}
			for _, ln := range lines {
				fmt.Fprintln(f, ln)
			}
			delete(bufs, k)
		}
		for _, f := range files {
			f.Sync()
		}
	}
	for {
		select {
		case e := <-l.ch:
			day := time.Now().Format("20060102")
			if day != curDay {
				curDay = day
				closeStale()
			}
			key := day + "/" + e.prefix + "_" + e.name
			if _, ok := files[key]; !ok {
				path := filepath.Join(l.dir, day, e.prefix+"_"+e.name+".log")
				if err := os.MkdirAll(filepath.Dir(path), 0o755); err != nil {
					continue
				}
				f, err := os.OpenFile(path, os.O_CREATE|os.O_APPEND|os.O_WRONLY, 0o644)
				if err != nil {
					continue
				}
				files[key] = f
			}
			bufs[key] = append(bufs[key], e.line)
		case <-ticker.C:
			flush()
		case <-l.quit:
			flush()
			for _, f := range files {
				f.Close()
			}
			return
		}
	}
}

func (l *Logger) Close() {
	close(l.quit)
	l.wg.Wait()
}
