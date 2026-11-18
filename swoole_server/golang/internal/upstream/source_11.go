package upstream

import (
	"context"
	"encoding/json"
	"math/rand"
	"time"
)

// Source11 资源方十一：按国家映射动态选择出口机 POST http://{ip}/custom/api/phone（超时 30s，成功 status==0）
type Source11 struct {
	client *Client
}

func NewSource11(c *Client) *Source11 {
	return &Source11{client: c}
}

// source11CountryMap 资源方国家ID→出口机地址列表，原样抄录 ApiEleven.php countryMap
var source11CountryMap = map[string][]string{
	"94":  {"54.203.112.29:9292"},
	"51":  {"16.145.140.154"},
	"240": {"3.131.249.33:9292"},
	"591": {"52.205.118.14:9191"},
	"254": {"54.203.112.29:9191"},
	"60":  {"54.203.112.29"},
	"55":  {"52.200.133.129:9191"},
	"52":  {"16.79.32.85:9292"},
	"57":  {"52.200.133.129"},
	"93":  {"3.131.249.33:9191"},
	"258": {"3.151.34.220:9191"},
	"92":  {"3.150.35.42:9292"},
	"244": {"3.13.204.74:9191"},
	"243": {"3.150.180.40:9191"},
	"880": {"3.13.204.74"},
	"263": {"3.20.77.13"},
	"267": {"3.148.63.239"},
	"238": {"3.131.249.33"},
	"266": {"3.150.180.40"},
	"856": {"3.150.35.42", "3.150.35.42:9191"},
	"241": {"3.151.9.194"},
	"222": {"16.79.32.85"},
	"223": {"16.145.140.154:9191"},
	"383": {"3.150.244.111"},
	"226": {"3.151.34.220"},
	"62":  {"16.79.32.85:9191", "3.150.180.40:9292"},
	"251": {"3.151.9.194:9191"},
	"976": {"3.20.77.13:9191"},
	"504": {"3.20.77.13:9393"},
	"590": {"16.79.32.85:9393"},
	"595": {"3.20.133.224:9393"},
	"960": {"52.205.118.14"},
	"670": {"3.20.133.224", "3.20.133.224:9191", "3.20.133.224:9292"},
}

// source11CountryCodeMap 国家编码→资源方国家ID，原样抄录 ApiEleven.php countryCodeMap
var source11CountryCodeMap = map[string]string{
	"ZW": "60", "BD": "880", "CV": "238", "LS": "266", "LA": "856", "GA": "241", "MR": "222", "YK": "383",
	"BF": "226", "ET": "251", "TL": "670", "CG": "243", "CD": "243", "AO": "244", "MN": "975", "PK": "92",
	"MZ": "258", "AF": "93", "CO": "57", "BR": "55", "MX": "52", "MY": "60", "KE": "254", "MV": "960",
	"BO": "591", "GQ": "240", "PE": "51", "LK": "94", "ID": "62", "ML": "223", "BW": "267", "HN": "504",
	"GF": "590", "PF": "590", "MF": "590", "PY": "595",
}

// source11PickAddr 按国家编码选一个出口机地址；国家不支持时返回空串（对齐 PHP 返回"不支持的国家"）
func source11PickAddr(countryCode string) string {
	countryID := source11CountryCodeMap[countryCode]
	addrs := source11CountryMap[countryID]
	if len(addrs) == 0 {
		return ""
	}
	return addrs[rand.Intn(len(addrs))]
}

type source11OrderInfo struct {
	ProductID string `json:"productId"`
	Abbr      string `json:"abbr"`
	Number    int    `json:"number"`
}

type source11OrderBody struct {
	Infos     []source11OrderInfo `json:"infos"`
	AppKey    string              `json:"appKey"`
	SecretKey string              `json:"secretKey"`
}

type source11TaskID struct {
	TaskID string `json:"taskId"`
}

type source11CodeBody struct {
	TaskIds   []source11TaskID `json:"taskIds"`
	AppKey    string           `json:"appKey"`
	SecretKey string           `json:"secretKey"`
}

func (s *Source11) Order(ctx context.Context, p OrderParam, ch Channel) (Number, error) {
	addr := source11PickAddr(p.CountryCode)
	if addr == "" {
		return Number{}, ErrNoNumber
	}
	// PHP：body 中 infos[0].abbr 由编码替换为资源方国家ID
	countryID := source11CountryCodeMap[p.CountryCode]
	req := source11OrderBody{
		Infos:     []source11OrderInfo{{ProductID: p.Pid, Abbr: countryID, Number: 1}},
		AppKey:    ch.Channel,
		SecretKey: ch.SecretKey,
	}
	raw, err := json.Marshal(req)
	if err != nil {
		return Number{}, err
	}
	body, err := s.client.DoPostJSON(ctx, 11, "http://"+addr+"/custom/api/phone", raw, ch, 30*time.Second)
	if err != nil {
		return Number{}, err
	}
	m, err := parseJSON(body)
	if err != nil {
		return Number{}, err
	}
	if toInt(m["status"], -1) != 0 {
		return Number{}, ErrNoNumber
	}
	node := phoneNode(m)
	if node == nil {
		return Number{}, ErrNoNumber
	}
	taskID := toStr(node["taskId"])
	phone := toStr(node["phone"])
	if taskID == "" || phone == "" {
		return Number{}, ErrNoNumber
	}
	return Number{SourceTaskID: taskID, Phone: phone, IMSI: toStr(node["imsi"])}, nil
}

func (s *Source11) GetCode(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) (SMSCode, error) {
	addr := source11PickAddr(p.CountryCode)
	if addr == "" {
		return SMSCode{}, ErrNoCode
	}
	// PHP：unset($param['abbr'])，abbr 只用于选出口机，不进 body
	req := source11CodeBody{
		TaskIds:   []source11TaskID{{TaskID: taskID}},
		AppKey:    ch.Channel,
		SecretKey: ch.SecretKey,
	}
	raw, err := json.Marshal(req)
	if err != nil {
		return SMSCode{}, err
	}
	body, err := s.client.DoPostJSON(ctx, 11, "http://"+addr+"/custom/api/phone", raw, ch, 30*time.Second)
	if err != nil {
		return SMSCode{}, err
	}
	m, err := parseJSON(body)
	if err != nil {
		return SMSCode{}, err
	}
	if toInt(m["status"], -1) != 0 {
		return SMSCode{}, ErrNoCode
	}
	node := firstCodeNode(m)
	if node == nil {
		return SMSCode{}, ErrNoCode
	}
	vcode := toStr(node["code"])
	if vcode == "" {
		return SMSCode{}, ErrNoCode
	}
	return SMSCode{Code: vcode, IMSI: toStr(node["imsi"])}, nil
}

func (s *Source11) Release(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) error {
	return errReleaseNotSupported(11)
}

// SupportCountries 支持的国家编码列表（供 service 在国家为空时随机选择）
func (s *Source11) SupportCountries() []string {
	list := make([]string, 0, len(source11CountryCodeMap))
	for code := range source11CountryCodeMap {
		list = append(list, code)
	}
	return list
}

// CountryID 国家编码转资源方国家ID
func (s *Source11) CountryID(countryCode string) string {
	return source11CountryCodeMap[countryCode]
}
