package upstream

import (
	"context"
	"errors"
)

// 资源方业务错误哨兵，供 service 层区分"没号/没码"与"网络失败"
var (
	ErrNoNumber = errors.New("upstream: no number available")
	ErrNoCode   = errors.New("upstream: code not ready")
	ErrNotFound = errors.New("upstream: task not found")
)

// Channel 对应 PHP 里的 apiChannel：渠道秘钥与出口IP配置
type Channel struct {
	Channel   string // 渠道账号（部分资源方作为 userid/name/id 参与请求或验签）
	SecretKey string // 秘钥/token/ApiKey
	CurlIP    string // 出口IP：试点资源方(18)作为出口绑定池（逗号分隔的本机网卡IP，按请求轮询绑定源地址）；其余资源方绑定单个本地网卡地址发起请求（对齐 PHP bind_address）
	// FetchLog 渠道开启"资源方返回日志"时（is_fetch_log=1），把接口返回写入日志
	FetchLog bool
	// TaskID 订单ID，仅用于日志关联排查，不参与请求
	TaskID string
}

// Number 下单成功返回的号码信息（已归一化）
type Number struct {
	SourceTaskID string // 资源方订单号
	Phone        string // 手机号（未强制加+，由 service 统一处理）
	IMSI         string // 部分资源方返回
}

// SMSCode 取码结果（已归一化）
type SMSCode struct {
	Code string // 提取到的验证码原文，未提取到时为空串
	IMSI string
}

// OrderParam 下单参数（pid 映射等由 service 层算好后传入）
type OrderParam struct {
	Pid         string // 映射到资源方的产品ID（p1~p18 对应的值）
	CountryCode string // 国家编码，可能为空
	Extra       string // 备用（如资源方十六的 cuy）
}

// Provider 资源方统一抽象，每个 source_type 一个实现
type Provider interface {
	// Order 获取手机号；成功返回 nil error；
	// 业务层面无号返回 ErrNoNumber；其他错误视为上游故障
	Order(ctx context.Context, p OrderParam, ch Channel) (Number, error)
	// GetCode 查询验证码；拿到码返回 nil error 且 SMSCode.Code 非空；
	// 未就绪返回 ErrNoCode；不存在返回 ErrNotFound；其他为故障
	GetCode(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) (SMSCode, error)
	// Release 释放号码；成功返回 nil
	Release(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) error
}

// ProviderExtra 可选能力：需要国家列表/国家ID映射的资源方（6/7/11/14）
type ProviderExtra interface {
	Provider
	// SupportCountries 返回支持的国家编码列表；不需要时返回 nil
	SupportCountries() []string
	// CountryID 国家编码转资源方国家ID；不需要时返回空串
	CountryID(countryCode string) string
}
