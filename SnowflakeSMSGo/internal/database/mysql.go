package database

import (
	"fmt"
	"log"
	"sync"
	"time"

	"gorm.io/driver/mysql"
	"gorm.io/gorm"
	gormlogger "gorm.io/gorm/logger"

	"snowflake-sms/internal/config"
)

var (
	db     *gorm.DB
	dbOnce sync.Once
)

// DB 返回全局 gorm 连接
func DB() *gorm.DB {
	dbOnce.Do(func() {
		c := config.C().MySQL
		gormCfg := &gorm.Config{
			Logger: gormlogger.Default.LogMode(gormlogger.Warn),
		}
		var err error
		db, err = gorm.Open(mysql.Open(c.DSN()), gormCfg)
		if err != nil {
			panic(fmt.Sprintf("连接 MySQL 失败: %v", err))
		}
		sqlDB, err := db.DB()
		if err != nil {
			panic(err)
		}
		sqlDB.SetMaxOpenConns(c.MaxOpenConns)
		sqlDB.SetMaxIdleConns(c.MaxIdleConns)
		sqlDB.SetConnMaxLifetime(time.Duration(c.ConnMaxLifetime) * time.Second)
		sqlDB.SetConnMaxIdleTime(time.Duration(c.ConnMaxIdleTime) * time.Second)

		// 启动时 ping 一次，失败直接 panic（对齐 PHP break_reconnect 语义，启动即暴露问题）
		if err := sqlDB.Ping(); err != nil {
			log.Fatalf("MySQL ping 失败: %v", err)
		}
	})
	return db
}
