package model

// Order 订单表 order_YYYYMM（分月表）
type Order struct {
	ID              int64  `gorm:"column:id;primaryKey;autoIncrement" json:"id"`
	TaskID          string `gorm:"column:task_id" json:"task_id"`
	SourceTaskID    string `gorm:"column:source_task_id" json:"source_task_id"`
	UserID          int    `gorm:"column:user_id" json:"user_id"`
	ProductID       int    `gorm:"column:product_id" json:"product_id"`
	ChannelID       int    `gorm:"column:channel_id" json:"channel_id"`
	CountryCode     string `gorm:"column:country_code" json:"country_code"`
	RealCountryCode string `gorm:"column:real_country_code" json:"real_country_code"`
	Phone           string `gorm:"column:phone" json:"phone"`
	PhoneCode       string `gorm:"column:phone_code" json:"phone_code"`
	Callback        string `gorm:"column:callback" json:"callback"`
	Integral        int    `gorm:"column:integral" json:"integral"`
	ReturnIntegral  int    `gorm:"column:return_integral" json:"return_integral"`
	BeforeIntegral  int64  `gorm:"column:before_integral" json:"before_integral"`
	AfterIntegral   int64  `gorm:"column:after_integral" json:"after_integral"`
	SourceType      int    `gorm:"column:source_type" json:"source_type"`
	Status          int    `gorm:"column:status" json:"status"`
	CreateTime      int64  `gorm:"column:create_time" json:"create_time"`
	UpdateTime      int64  `gorm:"column:update_time" json:"update_time"`
	TableName       string `gorm:"column:table_name" json:"table_name"`
	IsExpired       int    `gorm:"column:is_expired" json:"is_expired"`
}

// OrderBefore 预扣款表
type OrderBefore struct {
	TaskID           string `gorm:"column:task_id;primaryKey" json:"task_id"`
	UserID           int    `gorm:"column:user_id" json:"user_id"`
	FreezingIntegral int    `gorm:"column:freezing_integral" json:"freezing_integral"`
	Status           int    `gorm:"column:status" json:"status"`
	CreateTime       int64  `gorm:"column:create_time" json:"create_time"`
	UpdateTime       int64  `gorm:"column:update_time" json:"update_time"`
}

func (OrderBefore) TableName() string { return "order_before" }

// UserRecharge 用户积分流水（充值/退还/支出）
type UserRecharge struct {
	ID             int64  `gorm:"column:id;primaryKey;autoIncrement" json:"id"`
	UserID         int    `gorm:"column:user_id" json:"user_id"`
	Type           int    `gorm:"column:type" json:"type"` // 1充值 2退还 3支出
	ProductID      int    `gorm:"column:product_id" json:"product_id"`
	ChannelID      int    `gorm:"column:channel_id" json:"channel_id"`
	Integral       int    `gorm:"column:integral" json:"integral"`
	OrderName      string `gorm:"column:order_name" json:"order_name"`
	OrderSn        string `gorm:"column:order_sn" json:"order_sn"`
	OrderTime      int64  `gorm:"column:order_time" json:"order_time"`
	Remark         string `gorm:"column:remark" json:"remark"`
	BeforeIntegral int64  `gorm:"column:before_integral" json:"before_integral"`
	AfterIntegral  int64  `gorm:"column:after_integral" json:"after_integral"`
	CreateTime     int64  `gorm:"column:create_time" json:"create_time"`
}

func (UserRecharge) TableName() string { return "user_recharge" }

// ChannelConfig 渠道配置表
type ChannelConfig struct {
	ID         int    `gorm:"column:id;primaryKey;autoIncrement" json:"id"`
	Name       string `gorm:"column:name" json:"name"`
	Channel    string `gorm:"column:channel" json:"channel"`
	SecretKey  string `gorm:"column:secretkey" json:"secretkey"`
	Status     int    `gorm:"column:status" json:"status"`
	Remark     string `gorm:"column:remark" json:"remark"`
	SourceType int    `gorm:"column:source_type" json:"source_type"`
	LimitPids  string `gorm:"column:limit_pids" json:"limit_pids"`
	CurlIP     string `gorm:"column:curl_ip" json:"curl_ip"`
	Cp         string `gorm:"column:cp" json:"cp"`
	Chn        string `gorm:"column:chn" json:"chn"`
	Currency   string `gorm:"column:currency" json:"currency"`
	ReqRate    int    `gorm:"column:req_rate" json:"req_rate"`
	IsFetchLog int    `gorm:"column:is_fetch_log" json:"is_fetch_log"` // 取码响应日志开关：1记录 2/0不记录
	CreateTime int64  `gorm:"column:create_time" json:"create_time"`
	UpdateTime int64  `gorm:"column:update_time" json:"update_time"`
}

func (ChannelConfig) TableName() string { return "channel_config" }

// Product 产品表
type Product struct {
	ProductID int    `gorm:"column:product_id;primaryKey" json:"product_id"`
	Name      string `gorm:"column:name" json:"name"`
	ApiPid    int    `gorm:"column:api_pid" json:"api_pid"`
	P2        string `gorm:"column:p2" json:"p2"`
	P3        string `gorm:"column:p3" json:"p3"`
	P4        int    `gorm:"column:p4" json:"p4"`
	P5        string `gorm:"column:p5" json:"p5"`
	P6        string `gorm:"column:p6" json:"p6"`
	P7        string `gorm:"column:p7" json:"p7"`
	P8        string `gorm:"column:p8" json:"p8"`
	P9        string `gorm:"column:p9" json:"p9"`
	P10       string `gorm:"column:p10" json:"p10"`
	P11       string `gorm:"column:p11" json:"p11"`
	P12       string `gorm:"column:p12" json:"p12"`
	P13       string `gorm:"column:p13" json:"p13"`
	P14       string `gorm:"column:p14" json:"p14"`
	P15       string `gorm:"column:p15" json:"p15"`
	P16       string `gorm:"column:p16" json:"p16"`
	P17       string `gorm:"column:p17" json:"p17"`
	P18       string `gorm:"column:p18" json:"p18"`
}

func (Product) TableName() string { return "products" }

// User 用户表
type User struct {
	ID               int    `gorm:"column:id;primaryKey;autoIncrement" json:"id"`
	Username         string `gorm:"column:username" json:"username"`
	Password         string `gorm:"column:password" json:"password"`
	RoleID           int    `gorm:"column:role_id" json:"role_id"`
	Integral         int64  `gorm:"column:integral" json:"integral"`
	FreezingIntegral int64  `gorm:"column:freezing_integral" json:"freezing_integral"`
	Token            string `gorm:"column:token" json:"token"`
	Status           int    `gorm:"column:status" json:"status"`
	LastLoginTime    int64  `gorm:"column:last_login_time" json:"last_login_time"`
	TopUID           int    `gorm:"column:top_uid" json:"top_uid"`
	PUID             int    `gorm:"column:p_uid" json:"p_uid"`
	IsIntegralMark   int    `gorm:"column:is_integral_mark" json:"is_integral_mark"`
	IsMark           int    `gorm:"column:is_mark" json:"is_mark"`
	ExchangeRate     string `gorm:"column:exchange_rate" json:"exchange_rate"`
	CreateTime       int64  `gorm:"column:create_time" json:"create_time"`
	UpdateTime       int64  `gorm:"column:update_time" json:"update_time"`
}

func (User) TableName() string { return "user" }

// Roles 角色表
type Roles struct {
	ID         int    `gorm:"column:id;primaryKey;autoIncrement" json:"id"`
	Pid        int    `gorm:"column:pid" json:"pid"`
	TopID      int    `gorm:"column:top_id" json:"top_id"`
	Rolename   string `gorm:"column:rolename" json:"rolename"`
	Status     int    `gorm:"column:status" json:"status"`
	Remark     string `gorm:"column:remark" json:"remark"`
	Purview    string `gorm:"column:purview" json:"purview"`
	IsAdmin    int    `gorm:"column:is_admin" json:"is_admin"`
	CreateTime int64  `gorm:"column:create_time" json:"create_time"`
	UpdateTime int64  `gorm:"column:update_time" json:"update_time"`
}

func (Roles) TableName() string { return "roles" }

// Menus 菜单权限表
type Menus struct {
	ID           int    `gorm:"column:id;primaryKey;autoIncrement" json:"id"`
	Name         string `gorm:"column:name" json:"name"`
	Pid          int    `gorm:"column:pid" json:"pid"`
	PurviewRoute string `gorm:"column:purview_route" json:"purview_route"`
	Weigh        int    `gorm:"column:weigh" json:"weigh"`
	MenuType     int    `gorm:"column:menu_type" json:"menu_type"`
	IsHide       int    `gorm:"column:is_hide" json:"is_hide"`
	IsInherit    int    `gorm:"column:is_inherit" json:"is_inherit"`
	IsWhite      int    `gorm:"column:is_white" json:"is_white"`
	CreateTime   int64  `gorm:"column:create_time" json:"create_time"`
	UpdateTime   int64  `gorm:"column:update_time" json:"update_time"`
}

func (Menus) TableName() string { return "menus" }

// Country 国家表
type Country struct {
	ID     int    `gorm:"column:id;primaryKey;autoIncrement" json:"id"`
	Name   string `gorm:"column:name" json:"name"`
	Abbr   string `gorm:"column:abbr" json:"abbr"`
	Ccode  string `gorm:"column:ccode" json:"ccode"`
	IsUsed int    `gorm:"column:is_used" json:"is_used"`
}

func (Country) TableName() string { return "country" }

// SysConfig 全局参数配置
type SysConfig struct {
	ConfigID    int    `gorm:"column:config_id;primaryKey;autoIncrement" json:"config_id"`
	ConfigName  string `gorm:"column:config_name" json:"config_name"`
	ConfigKey   string `gorm:"column:config_key" json:"config_key"`
	ConfigValue string `gorm:"column:config_value" json:"config_value"`
	ConfigType  int    `gorm:"column:config_type" json:"config_type"`
	Remark      string `gorm:"column:remark" json:"remark"`
	CreateTime  int64  `gorm:"column:create_time" json:"create_time"`
	UpdateTime  int64  `gorm:"column:update_time" json:"update_time"`
}

func (SysConfig) TableName() string { return "sys_config" }

// ChannelConfigLimit 渠道产品拿号限制
type ChannelConfigLimit struct {
	ID           int   `gorm:"column:id;primaryKey;autoIncrement" json:"id"`
	ChannelID    int   `gorm:"column:channel_id" json:"channel_id"`
	ProductID    int   `gorm:"column:product_id" json:"product_id"`
	ChannelLimit int   `gorm:"column:channel_limit" json:"channel_limit"`
	Status       int   `gorm:"column:status" json:"status"`
	CreateTime   int64 `gorm:"column:create_time" json:"create_time"`
	UpdateTime   int64 `gorm:"column:update_time" json:"update_time"`
}

func (ChannelConfigLimit) TableName() string { return "channel_config_limit" }

// ImportPoolLog 号码池导入日志
type ImportPoolLog struct {
	ID         int    `gorm:"column:id;primaryKey;autoIncrement" json:"id"`
	UserID     int    `gorm:"column:user_id" json:"user_id"`
	ProductID  int    `gorm:"column:product_id" json:"product_id"`
	FileURL    string `gorm:"column:file_url" json:"file_url"`
	FailURL    string `gorm:"column:fail_url" json:"fail_url"`
	TotalNum   int    `gorm:"column:total_num" json:"total_num"`
	SuccessNum int    `gorm:"column:success_num" json:"success_num"`
	Status     int    `gorm:"column:status" json:"status"`
	CreateTime int64  `gorm:"column:create_time" json:"create_time"`
	UpdateTime int64  `gorm:"column:update_time" json:"update_time"`
}

func (ImportPoolLog) TableName() string { return "import_pool_log" }

// OrderStatHour 小时级订单/请求统计表（对齐 PHP OrderStatHourService 写入结构）
type OrderStatHour struct {
	ID              int64  `gorm:"column:id;primaryKey;autoIncrement" json:"id"`
	Day             string `gorm:"column:day;index" json:"day"`       // Ymd
	Period          string `gorm:"column:period;index" json:"period"` // YmdH
	ProductID       int    `gorm:"column:product_id" json:"product_id"`
	ChannelID       int    `gorm:"column:channel_id" json:"channel_id"`
	SourceType      int    `gorm:"column:source_type" json:"source_type"`
	OrderNum        int    `gorm:"column:order_num" json:"order_num"`
	RequestNum      int    `gorm:"column:request_num" json:"request_num"`
	RequestErrorNum int    `gorm:"column:request_error_num" json:"request_error_num"`
	RequestOkNum    int    `gorm:"column:request_ok_num" json:"request_ok_num"`
	CreateTime      int64  `gorm:"column:create_time" json:"create_time"`
	UpdateTime      int64  `gorm:"column:update_time" json:"update_time"`
}

func (OrderStatHour) TableName() string { return "order_stat_hour" }

// CodeRecover 取码成功留痕表（漏码兜底）
// 取到验证码即写入（task_id 唯一，重复取到覆盖最新值）；订单进入过期处理前先查此表，
// 已取到码的订单改为按完成结算（is_expired=1 标记过期后拿到码），
// 防止"已取到码但订单更新失败"的订单被直接过期造成漏码
type CodeRecover struct {
	ID           int64  `gorm:"column:id;primaryKey;autoIncrement" json:"id"`
	TaskID       string `gorm:"column:task_id;uniqueIndex:uk_cr_task;size:64" json:"task_id"`
	SourceTaskID string `gorm:"column:source_task_id;size:64" json:"source_task_id"`
	SourceType   int    `gorm:"column:source_type" json:"source_type"`
	Vcode        string `gorm:"column:vcode;size:64" json:"vcode"`
	Imsi         string `gorm:"column:imsi;size:64" json:"imsi"`
	FetchTime    int64  `gorm:"column:fetch_time;index" json:"fetch_time"`
}

func (CodeRecover) TableName() string { return "code_recover" }
