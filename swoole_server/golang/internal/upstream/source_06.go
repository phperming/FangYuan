package upstream

import (
	"context"
	"errors"
	"fmt"
	"strings"
	"time"
)

// errReleaseNotSupported 未实现释放接口的资源方统一返回该错误（service 层按 source_type 拦截，不会调到）
func errReleaseNotSupported(n int) error {
	return errors.New(fmt.Sprintf("release not supported for source %d", n))
}

// Source6 资源方六：https://smsbower.page/stubs/handler_api.php（GET，超时 15s，纯文本 "ACCESS_NUMBER:taskid:phone"）
type Source6 struct {
	client *Client
}

func NewSource6(c *Client) *Source6 {
	return &Source6{client: c}
}

const source6BaseURL = "https://smsbower.page/stubs/handler_api.php"

// source6Countries 国家编码→资源方国家ID，原样抄录 ApiSix.php getCountries
var source6Countries = map[string]string{
	"UA": "1", "KZ": "2", "CN": "3", "PH": "4", "MM": "5", "ID": "6", "MY": "7", "KE": "8", "TZ": "9",
	"VN": "10", "KG": "11", "LI": "12", "IL": "13", "HK": "14", "PL": "15", "GB": "16", "MG": "17", "CD": "18",
	"NG": "19", "MO": "20", "EG": "21", "IN": "22", "IE": "23", "KH": "24", "LA": "25", "HT": "26", "CI": "27",
	"GM": "28", "RS": "29", "YE": "30", "ZA": "31", "RO": "32", "CO": "33", "EE": "34", "AZ": "35", "CA": "36",
	"MA": "37", "GH": "38", "AR": "39", "UZ": "40", "CM": "41", "TD": "42", "DE": "43", "LT": "44", "HR": "45",
	"SE": "46", "IQ": "47", "NL": "48", "LV": "49", "AT": "50", "BY": "51", "TH": "52", "SA": "53", "MX": "54",
	"TW": "55", "ES": "56", "IR": "57", "DZ": "58", "SI": "59", "BD": "60", "SN": "61", "TR": "62", "CZ": "63",
	"LK": "64", "PE": "65", "PK": "66", "NZ": "67", "GN": "68", "ML": "69", "VE": "70", "ET": "71", "MN": "72",
	"BR": "73", "AF": "74", "UG": "75", "AO": "76", "CY": "77", "FR": "78", "PG": "79", "MZ": "80", "NP": "81",
	"BE": "82", "BG": "83", "HU": "84", "MD": "85", "IT": "86", "PY": "87", "HN": "88", "TN": "89", "NI": "90",
	"TL": "91", "BO": "92", "CR": "93", "AE": "95", "GT": "94", "ZW": "96", "PR": "97", "SD": "98", "TG": "99",
	"KW": "100", "SV": "101", "LY": "102", "JM": "103", "TT": "104", "EC": "105", "SZ": "106", "OM": "107",
	"BA": "108", "DO": "109", "SY": "110", "QA": "111", "PA": "112", "CU": "113", "MR": "114", "SL": "115",
	"JO": "116", "PT": "117", "BB": "118", "BI": "119", "BJ": "120", "BN": "121", "BS": "122", "BW": "123",
	"BZ": "124", "CF": "125", "DM": "126", "GD": "127", "GE": "128", "GR": "129", "GW": "130", "GY": "131",
	"IS": "132", "KM": "133", "KN": "134", "LR": "135", "LS": "136", "MW": "137", "NA": "138", "NE": "139",
	"RW": "140", "SK": "141", "SR": "142", "TJ": "143", "MC": "144", "BH": "145", "RE": "146", "ZM": "147",
	"AM": "148", "SO": "149", "CG": "150", "CL": "151", "BF": "152", "LB": "153", "GA": "154", "AL": "155",
	"UY": "156", "MU": "157", "BT": "158", "MV": "159", "GP": "160", "TM": "161", "GF": "162", "FI": "163",
	"LC": "164", "LU": "165", "VC": "166", "GQ": "167", "DJ": "168", "AG": "169", "KY": "170", "ME": "171",
	"DK": "172", "CH": "173", "NO": "174", "AU": "175", "ER": "176", "SS": "177", "ST": "178", "AW": "179",
	"MS": "180", "AI": "181", "MK": "183", "SC": "184", "NC": "185", "CV": "186", "US": "187", "FJ": "189",
	"PS": "190", "JP": "191", "KR": "192", "MT": "193", "NR": "194", "MQ": "195", "SG": "196", "KV": "197",
	"FO": "199", "SB": "200", "GI": "201", "TC": "202", "AD": "204", "BM": "205", "CK": "206", "CW": "207",
	"FK": "208", "PF": "209", "GL": "210", "GU": "211", "KI": "212", "KP": "213", "MH": "215",
}

func (s *Source6) SupportCountries() []string {
	list := make([]string, 0, len(source6Countries))
	for code := range source6Countries {
		list = append(list, code)
	}
	return list
}

func (s *Source6) CountryID(countryCode string) string {
	return source6Countries[countryCode]
}

func (s *Source6) Order(ctx context.Context, p OrderParam, ch Channel) (Number, error) {
	reqURL := fmt.Sprintf("%s?api_key=%s&action=getNumber&service=%s&country=%s", source6BaseURL, ch.SecretKey, p.Pid, s.CountryID(p.CountryCode))
	// wa/tg/lf 追加固定 maxPrice=100
	if p.Pid == "wa" || p.Pid == "tg" || p.Pid == "lf" {
		reqURL += "&maxPrice=100"
	}
	body, err := s.client.DoGet(ctx, 6, reqURL, ch, 15*time.Second)
	if err != nil {
		return Number{}, err
	}
	parts := strings.Split(string(body), ":")
	// PHP：count==3 且 result[0]=='ACCESS_NUMBER' 才算成功，字段可能为空串
	if len(parts) != 3 || parts[0] != "ACCESS_NUMBER" || parts[1] == "" || parts[2] == "" {
		return Number{}, ErrNoNumber
	}
	return Number{SourceTaskID: parts[1], Phone: parts[2]}, nil
}

func (s *Source6) GetCode(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) (SMSCode, error) {
	reqURL := fmt.Sprintf("%s?api_key=%s&action=getStatus&id=%s", source6BaseURL, ch.SecretKey, taskID)
	body, err := s.client.DoGet(ctx, 6, reqURL, ch, 15*time.Second)
	if err != nil {
		return SMSCode{}, err
	}
	parts := strings.Split(string(body), ":")
	if len(parts) < 2 || parts[0] != "STATUS_OK" {
		return SMSCode{}, ErrNoCode
	}
	if parts[1] == "" {
		return SMSCode{}, ErrNoCode
	}
	return SMSCode{Code: parts[1]}, nil
}

func (s *Source6) Release(ctx context.Context, taskID, phone string, p OrderParam, ch Channel) error {
	reqURL := fmt.Sprintf("%s?api_key=%s&action=setStatus&status=8&id=%s", source6BaseURL, ch.SecretKey, taskID)
	body, err := s.client.DoGet(ctx, 6, reqURL, ch, 15*time.Second)
	if err != nil {
		return err
	}
	if string(body) != "ACCESS_CANCEL" {
		return fmt.Errorf("source6 release failed: %s", string(body))
	}
	return nil
}
