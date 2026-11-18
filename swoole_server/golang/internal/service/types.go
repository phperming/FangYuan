package service

// User 用户鉴权信息（对齐 user + user_secret 联查，json tag 与 PHP 写入 Redis 的键一致）
type User struct {
	UserID         int64  `json:"user_id"`
	Username       string `json:"username"`
	Status         int    `json:"status"`
	IsIntegralMark int    `json:"is_integral_mark"`
	IsMark         int    `json:"is_mark"`
	APIToken       string `json:"api_token"`
}

// ProductPrice 用户产品价格配置（user_products_price + products 联查）
type ProductPrice struct {
	ChannelIDs string `json:"channel_ids"`
	Price      int    `json:"price"`
	MaxLimit   int    `json:"max_limit"`
	CwMap      string `json:"cw_map"`  // 渠道权重 "33-15,34-70"
	NwCfg      string `json:"nw_cfg"`  // 国家权重 "ALL-50,US-60"
	CpCfg      string `json:"cp_cfg"`  // 国家价格 "US_TH-15,UK-20"
	ChnCfg     string `json:"chn_cfg"` // 渠道国家限制 json
	APIPID     string `json:"api_pid"` // p1
	P2         string `json:"p2"`
	P3         string `json:"p3"`
	P4         string `json:"p4"`
	P5         string `json:"p5"`
	P6         string `json:"p6"`
	P7         string `json:"p7"`
	P8         string `json:"p8"`
	P9         string `json:"p9"`
	P10        string `json:"p10"`
	P11        string `json:"p11"`
	P12        string `json:"p12"`
	P13        string `json:"p13"`
	P14        string `json:"p14"`
	P15        string `json:"p15"`
	P16        string `json:"p16"`
	P17        string `json:"p17"`
	P18        string `json:"p18"`

	// CountryPrice 由 cp_cfg 解析出的 国家->价格 映射（非持久化字段）
	CountryPrice map[string]int `json:"-"`
}

// ChannelConfig 渠道配置（channel_config + channel_config_limit）
type ChannelConfig struct {
	Name       string `json:"name"`
	Channel    string `json:"channel"`
	SecretKey  string `json:"secretkey"`
	Status     int    `json:"status"`
	SourceType int    `json:"source_type"`
	LimitPids  string `json:"limit_pids"`
	ConfigPids string `json:"config_pids"`
	CurlIP     string `json:"curl_ip"`
	CP         string `json:"cp"`
	Chn        string `json:"chn"`
	ReqRate    int    `json:"req_rate"`
	IsFetchLog int    `json:"is_fetch_log"` // 1=记录资源方接口返回日志，2=不记录
}

// Order 订单（order_yyyymm 行，字段对齐 SELECT *）
type Order struct {
	ID              int64  `json:"id"`
	TaskID          string `json:"task_id"`
	SourceTaskID    string `json:"source_task_id"`
	UserID          int64  `json:"user_id"`
	ProductID       int    `json:"product_id"`
	ChannelID       int    `json:"channel_id"`
	CountryCode     string `json:"country_code"`
	RealCountryCode string `json:"real_country_code"`
	Phone           string `json:"phone"`
	PhoneCode       string `json:"phone_code"`
	Callback        string `json:"callback"`
	Integral        int    `json:"integral"`
	ReturnIntegral  int    `json:"return_integral"`
	BeforeIntegral  int    `json:"before_integral"`
	AfterIntegral   int    `json:"after_integral"`
	SourceType      int    `json:"source_type"`
	Status          int    `json:"status"`
	CreateTime      int64  `json:"create_time"`
	UpdateTime      int64  `json:"update_time"`
	TableName       string `json:"table_name"`
	IsExpired       int    `json:"is_expired"`
	IMSI            string `json:"imsi,omitempty"`
}
