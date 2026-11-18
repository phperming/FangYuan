package service

import "time"

// PHP 端 date_default_timezone_set('Asia/Shanghai')，全部业务时间按上海时区
var shanghai *time.Location

func init() {
	loc, err := time.LoadLocation("Asia/Shanghai")
	if err != nil {
		loc = time.FixedZone("CST", 8*3600)
	}
	shanghai = loc
}

func Now() time.Time    { return time.Now().In(shanghai) }
func Unix() int64       { return time.Now().Unix() }
func Day() string       { return Now().Format("20060102") }
func Hour() string      { return Now().Format("2006010215") }
func Minute() string    { return Now().Format("200601021504") }
func Month() string     { return Now().Format("200601") }
func LastMonth() string { return Now().AddDate(0, -1, 1).Format("200601") }
func HourH() string     { return Now().Format("15") }
func Timestamp() string { return Now().Format("20060102150405") }
