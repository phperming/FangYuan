package store

import (
	"context"
	"database/sql"
	"database/sql/driver"
	"errors"
	"strings"
	"time"

	_ "github.com/go-sql-driver/mysql"
)

// MySQL 连接池封装（对齐 PHP PDOPool，参数化查询替代字符串拼接）
type MySQL struct {
	db *sql.DB
}

func NewMySQL(dsn string, maxOpen, maxIdle, maxLifetimeSec int) (*MySQL, error) {
	db, err := sql.Open("mysql", dsn)
	if err != nil {
		return nil, err
	}
	db.SetMaxOpenConns(maxOpen)
	db.SetMaxIdleConns(maxIdle)
	db.SetConnMaxLifetime(time.Duration(maxLifetimeSec) * time.Second)
	db.SetConnMaxIdleTime(45 * time.Second) // 必须小于服务端 wait_timeout，防止拿到被服务端掐断的闲置连接
	ctx, cancel := context.WithTimeout(context.Background(), 5*time.Second)
	defer cancel()
	if err := db.PingContext(ctx); err != nil {
		return nil, err
	}
	return &MySQL{db: db}, nil
}

func (m *MySQL) DB() *sql.DB  { return m.db }
func (m *MySQL) Close() error { return m.db.Close() }

// InTx 事务辅助；拿到失效连接时重试一次（高并发下连接池边缘情况兜底）
func (m *MySQL) InTx(ctx context.Context, fn func(tx *sql.Tx) error) error {
	for attempt := 0; attempt < 2; attempt++ {
		tx, err := m.db.BeginTx(ctx, nil)
		if err != nil {
			if attempt == 0 && isBadConnErr(err) {
				continue
			}
			return err
		}
		if err := fn(tx); err != nil {
			_ = tx.Rollback()
			return err
		}
		if err := tx.Commit(); err != nil {
			// 提交失败不整事务重试（INSERT 可能已生效，重试会产生重复订单），交给上层回滚补偿
			return err
		}
		return nil
	}
	return nil
}

// isBadConnErr driver 的连接失效错误（go-sql-driver 的 "invalid connection" 不是 driver.ErrBadConn）
func isBadConnErr(err error) bool {
	return errors.Is(err, driver.ErrBadConn) || strings.Contains(err.Error(), "invalid connection")
}
