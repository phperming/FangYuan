<?php

namespace api\service;


use api\common;
use api\service\Db;
use api\service\sourceApi\ApiEighteen;
use api\service\sourceApi\Api;
use api\service\sourceApi\ApiFour;
use api\service\sourceApi\ApiNine;
use api\service\sourceApi\ApiSeven;
use api\service\sourceApi\ApiSix;
use api\service\sourceApi\ApiSixteen;
use api\service\sourceApi\ApiThree;
use api\service\sourceApi\ApiTwo;
use Exception;
use Swoole\Database\PDOPool;
use Swoole\Database\RedisPool;
use Swoole\Table;

require_once(dirname(__DIR__) . '/common.php');
require_once(dirname(__DIR__) . '/service/sourceApi/Api.php');
require_once(dirname(__DIR__) . '/service/sourceApi/ApiTwo.php');
require_once(dirname(__DIR__) . '/service/Db.php');


/**
 * 基类
 */
class BaseService
{



    /**
     * 获取资源方三国家配置
     * @return array
     */
    public function getThreeCountry($product_id)
    {
        $data = [];
        if (in_array($product_id, [1, 2])) {
            // ws
            $data = ["KE", "BD", "ET", "TZ", "ZA", "GH", "UG", "IN", "CD", "TN", "NG", "PK", "EG", "ZM", "MW", "DZ", "ML", "MA", "PH", "CG", "SA", "BJ", "CI", "MZ", "MX", "ID", "IQ", "BR", "SN", "VN", "TR", "SD", "BG", "AE", "TL", "YE", "MY", "AO", "CM", "BW", "BF", "RW", "FR", "LR", "GA", "CO", "SY", "SS", "QA", "GR", "TG", "MM", "NE", "TH", "AF", "ZW", "SO", "LS", "SZ", "PT", "NA"];
        } else {
            // tg
            $data = ["KE", "BD", "ET", "TZ", "ZA", "GH", "UG", "IN", "CD", "TN", "NG", "PK", "EG", "ZM", "MW", "DZ", "ML", "MA", "PH", "CG", "SA", "BJ", "CI", "MZ", "MX", "ID", "IQ", "BR", "SN", "VN", "TR", "SD", "BG", "AE", "TL", "YE", "MY", "AO", "CM", "BW", "BF", "RW", "FR", "LR", "GA", "CO", "SY", "SS", "QA", "GR", "TG", "MM", "NE", "TH", "AF", "ZW", "SO", "LS", "SZ", "PT", "NA"];
        }
        return $data;
    }




    /**
     * 获取资源方六国家配置
     * @return array
     */
    public function getSixCountry()
    {
        $data = ["ET", "CI", "KE", "DZ", "BD", "TG", "IN"];
        return $data;
    }



    /**
     * 获取国家编码和国家区号的对应关系表
     * @return array
     */
    public function getCcodeMap()
    {
        return [
            "US" => 1,
            "CA" => 1,
            "BS" => 1242,
            "BB" => 1246,
            "AI" => 1264,
            "AG" => 1268,
            "VG" => 1284,
            "VI" => 1340,
            "KY" => 1345,
            "BM" => 1441,
            "GD" => 1473,
            "TC" => 1649,
            "MS" => 1664,
            "MP" => 1670,
            "GU" => 1671,
            "AS" => 1684,
            "LC" => 1758,
            "DM" => 1767,
            "VC" => 1784,
            "PR" => 1787,
            "DO" => 1809,
            "TT" => 1868,
            "KN" => 1869,
            "JM" => 1876,
            "EG" => 20,
            "SS" => 211,
            "MA" => 212,
            "DZ" => 213,
            "TN" => 216,
            "LY" => 218,
            "GM" => 220,
            "SN" => 221,
            "MR" => 222,
            "ML" => 223,
            "GN" => 224,
            "CI" => 225,
            "BF" => 226,
            "NE" => 227,
            "TG" => 228,
            "BJ" => 229,
            "MU" => 230,
            "LR" => 231,
            "SL" => 232,
            "GH" => 233,
            "NG" => 234,
            "TD" => 235,
            "CF" => 236,
            "CM" => 237,
            "CV" => 238,
            "ST" => 239,
            "GQ" => 240,
            "GA" => 241,
            "CG" => 242,
            "CD" => 243,
            "AO" => 244,
            "GW" => 245,
            "SC" => 248,
            "SD" => 249,
            "RW" => 250,
            "ET" => 251,
            "SO" => 252,
            "DJ" => 253,
            "KE" => 254,
            "TZ" => 255,
            "UG" => 256,
            "BI" => 257,
            "MZ" => 258,
            "ZM" => 260,
            "MG" => 261,
            "RE" => 262,
            "ZW" => 263,
            "NA" => 264,
            "MW" => 265,
            "LS" => 266,
            "BW" => 267,
            "SZ" => 268,
            "KM" => 269,
            "ZA" => 27,
            "ER" => 291,
            "AW" => 297,
            "FO" => 298,
            "GL" => 299,
            "GR" => 30,
            "NL" => 31,
            "BE" => 32,
            "FR" => 33,
            "ES" => 34,
            "GI" => 350,
            "PT" => 351,
            "LU" => 352,
            "IE" => 353,
            "IS" => 354,
            "AL" => 355,
            "MT" => 356,
            "CY" => 357,
            "FI" => 358,
            "BG" => 359,
            "HU" => 36,
            "LT" => 370,
            "LV" => 371,
            "EE" => 372,
            "MD" => 373,
            "AM" => 374,
            "BY" => 375,
            "AD" => 376,
            "MC" => 377,
            "SM" => 378,
            "VA" => 379,
            "UA" => 380,
            "RS" => 381,
            "ME" => 382,
            "HR" => 385,
            "SI" => 386,
            "BA" => 387,
            "MK" => 389,
            "IT" => 39,
            "RO" => 40,
            "CH" => 41,
            "CZ" => 420,
            "SK" => 421,
            "LI" => 423,
            "AT" => 43,
            "GB" => 44,
            "DK" => 45,
            "SE" => 46,
            "NO" => 47,
            "PL" => 48,
            "DE" => 49,
            "FK" => 500,
            "BZ" => 501,
            "GT" => 502,
            "SV" => 503,
            "HN" => 504,
            "NI" => 505,
            "CR" => 506,
            "PA" => 507,
            "PM" => 508,
            "HT" => 509,
            "PE" => 51,
            "MX" => 52,
            "CU" => 53,
            "AR" => 54,
            "BR" => 55,
            "CL" => 56,
            "CO" => 57,
            "VE" => 58,
            "BO" => 591,
            "GY" => 592,
            "EC" => 593,
            "GF" => 594,
            "PY" => 595,
            "MQ" => 596,
            "SR" => 597,
            "UY" => 598,
            "CW" => 5999,
            "MY" => 60,
            "AU" => 61,
            "ID" => 62,
            "PH" => 63,
            "NZ" => 64,
            "SG" => 65,
            "TH" => 66,
            "TL" => 670,
            "BN" => 673,
            "NR" => 674,
            "PG" => 675,
            "TO" => 676,
            "SB" => 677,
            "VU" => 678,
            "FJ" => 679,
            "PW" => 680,
            "WF" => 681,
            "CK" => 682,
            "NU" => 683,
            "WS" => 685,
            "KI" => 686,
            "NC" => 687,
            "PF" => 689,
            "FM" => 691,
            "MH" => 692,
            "KZ" => 7,
            "RU" => 7,
            "JP" => 81,
            "KR" => 82,
            "VN" => 84,
            "KP" => 850,
            "HK" => 852,
            "MO" => 853,
            "KH" => 855,
            "LA" => 856,
            "BD" => 880,
            "TW" => 886,
            "TR" => 90,
            "IN" => 91,
            "PK" => 92,
            "AF" => 93,
            "LK" => 94,
            "MM" => 95,
            "MV" => 960,
            "LB" => 961,
            "JO" => 962,
            "SY" => 963,
            "IQ" => 964,
            "KW" => 965,
            "SA" => 966,
            "YE" => 967,
            "OM" => 968,
            "PS" => 970,
            "AE" => 971,
            "IL" => 972,
            "BH" => 973,
            "QA" => 974,
            "BT" => 975,
            "MN" => 976,
            "NP" => 977,
            "IR" => 98,
            "TJ" => 992,
            "TM" => 993,
            "AZ" => 994,
            "GE" => 995,
            "KG" => 996,
            "UZ" => 998
        ];
    }


    /**
     * 获取手机区号和国家编码的映射关系
     * @return array
     */
    public function getCodeCountryMap()
    {
        return [
            "1" => "US",
            "77" => "KZ",
            "79" => "RU",
            "20" => "EG",
            "27" => "ZA",
            "30" => "GR",
            "31" => "NL",
            "32" => "BE",
            "33" => "FR",
            "34" => "ES",
            "36" => "HU",
            "39" => "IT",
            "40" => "RO",
            "41" => "CH",
            "43" => "AT",
            "44" => "GB",
            "45" => "DK",
            "46" => "SE",
            "47" => "NO",
            "48" => "PL",
            "49" => "DE",
            "51" => "PE",
            "52" => "MX",
            "53" => "CU",
            "54" => "AR",
            "55" => "BR",
            "56" => "CL",
            "57" => "CO",
            "58" => "VE",
            "60" => "MY",
            "61" => "AU",
            "62" => "ID",
            "63" => "PH",
            "64" => "NZ",
            "65" => "SG",
            "66" => "TH",
            "81" => "JP",
            "82" => "KR",
            "84" => "VN",
            "90" => "TR",
            "91" => "IN",
            "92" => "PK",
            "93" => "AF",
            "94" => "LK",
            "95" => "MM",
            "98" => "IR",
            "212" => "MA",
            "213" => "DZ",
            "216" => "TN",
            "218" => "LY",
            "220" => "GM",
            "221" => "SN",
            "222" => "MR",
            "223" => "ML",
            "224" => "GN",
            "225" => "CI",
            "226" => "BF",
            "227" => "NE",
            "228" => "TG",
            "229" => "BJ",
            "230" => "MU",
            "231" => "LR",
            "232" => "SL",
            "233" => "GH",
            "234" => "NG",
            "235" => "TD",
            "237" => "CM",
            "238" => "CV",
            "239" => "ST",
            "240" => "GQ",
            "241" => "GA",
            "243" => "CD",
            "244" => "AO",
            "245" => "GW",
            "248" => "SC",
            "249" => "SD",
            "250" => "RW",
            "251" => "ET",
            "252" => "SO",
            "253" => "DJ",
            "254" => "KE",
            "255" => "TZ",
            "256" => "UG",
            "257" => "BI",
            "258" => "MZ",
            "260" => "ZM",
            "261" => "MG",
            "263" => "ZW",
            "264" => "NA",
            "265" => "MW",
            "266" => "LS",
            "267" => "BW",
            "268" => "SZ",
            "269" => "KM",
            "291" => "ER",
            "350" => "GI",
            "351" => "PT",
            "352" => "LU",
            "353" => "IE",
            "354" => "IS",
            "355" => "AL",
            "356" => "MT",
            "357" => "CY",
            "358" => "FI",
            "359" => "BG",
            "370" => "LT",
            "371" => "LV",
            "372" => "EE",
            "373" => "MD",
            "374" => "AM",
            "375" => "BY",
            "376" => "AD",
            "377" => "MC",
            "378" => "SM",
            "380" => "UA",
            "381" => "RS",
            "385" => "HR",
            "386" => "SI",
            "387" => "BA",
            "421" => "SK",
            "423" => "LI",
            "501" => "BZ",
            "502" => "GT",
            "503" => "SV",
            "504" => "HN",
            "505" => "NI",
            "506" => "CR",
            "507" => "PA",
            "509" => "HT",
            "591" => "BO",
            "592" => "GY",
            "593" => "EC",
            "594" => "GF",
            "595" => "PY",
            "597" => "SR",
            "598" => "UY",
            "670" => "TL",
            "673" => "BN",
            "674" => "NR",
            "675" => "PG",
            "676" => "TO",
            "677" => "SB",
            "678" => "VU",
            "682" => "CK",
            "683" => "NU",
            "685" => "WS",
            "686" => "KI",
            "689" => "PF",
            "692" => "MH",
            "850" => "KP",
            "853" => "MO",
            "855" => "KH",
            "856" => "LA",
            "880" => "BD",
            "960" => "MV",
            "961" => "LB",
            "962" => "JO",
            "963" => "SY",
            "964" => "IQ",
            "965" => "KW",
            "966" => "SA",
            "967" => "YE",
            "968" => "OM",
            "971" => "AE",
            "972" => "IL",
            "973" => "BH",
            "974" => "QA",
            "975" => "BT",
            "976" => "MN",
            "977" => "NP",
            "992" => "TJ",
            "993" => "TM",
            "994" => "AZ",
            "996" => "KG",
            "998" => "UZ",
            "1242" => "BS",
            "1246" => "BB",
            "1268" => "AG",
            "1473" => "GD",
            "1758" => "LC",
            "1767" => "DM",
            "1784" => "VC",
            "1868" => "TT",
            "1869" => "KN",
            "1876" => "JM",
            "86" => "CN",
            "852" => "HK",
            "211" => "SS",
            "420" => "CZ",
            "236" => "CF",
            "680" => "PW",
            "886" => "TW",
            "299" => "GL",
            "691" => "FM",
            "389" => "MK",
            "508" => "PM",
            "1809" => "DO",
            "500" => "FK",
            "298" => "FO",
            "1441" => "BM",
            "242" => "CG",
            "382" => "ME",
            "1670" => "MP",
            "970" => "PS",
            "1671" => "GU",
            "679" => "FJ",
            "379" => "VA",
            "687" => "NC",
            "1787" => "PR",
            "262" => "RE",
            "1284" => "VG",
            "1340" => "VI",
            "995" => "GE",
            "1264" => "AI",
            "1664" => "MS",
            "596" => "MQ",
            "297" => "AW",
            "681" => "WF",
            "1684" => "AS",
            "1649" => "TC",
            "1345" => "KY",
            "5999" => "CW"
        ];
    }


    /**
     * 根据手机号来匹配国家
     * @param $phone
     */
    public function getCountryByPhone($phone)
    {
        $countryMap = $this->getCodeCountryMap();

        $phone = trim($phone, '+');

        $country_code = '';
        // 匹配方式，从手机号前四位开始，匹配不上则前三位，一直到匹配前一位
        for ($i = 4; $i >= 1; $i--) {

            $prefix = substr($phone, 0, $i);
            if (isset($countryMap[$prefix])) {
                $country_code = $countryMap[$prefix];
                break;
            }

        }

        // 如果最后还是匹配不上，查询是否是7开头
        // 如果前两位大于79，则是RU，小于79，则是KZ
        if (!$country_code) {
            $one = $phone[0] ?? '';
            $two = $phone[1] ?? '';
            $oneTwo = $one . $two;

            if ($one == 7) {
                if ($oneTwo >= 79) {
                    $country_code = 'RU';
                } else {
                    $country_code = 'KZ';
                }
            }
        }

        return $country_code;
    }


    /**
     * 获取号码池表名
     * @param $product_id
     * @return string
     */
    public function getPoolTableName($product_id)
    {
        $map = [
            1 => 'wa',
            2 => 'wa',
            5 => 'tg',
            6 => 'google',
            132 => 'gms',
            1861 => 'gms',
            1865 => 'wa',
        ];

        $suffix = $map[$product_id] ?? '';

        if ($suffix) {
            return "import_pool_{$suffix}";
        } else {
            return '';
        }
    }


    /**
     * 针对提前拿号逻辑：用户没有传国家，则轮询里面的国家列表
     * @return array
     */
    public function getBeforePoolCountry()
    {
        return ["US", "CA", "KZ", "RU", "EG", "ZA", "GR", "NL", "BE", "FR", "ES", "HU", "IT", "RO", "CH", "AT", "GB", "DK", "SE", "NO", "PL", "DE", "PE", "MX", "CU", "AR", "BR", "CL", "CO", "VE", "MY", "AU", "ID", "PH", "NZ", "SG", "TH", "JP", "KR", "VN", "TR", "PK", "AF", "LK", "MM", "IR", "MA", "DZ", "TN", "LY", "GM", "SN", "MR", "ML", "GN", "CI", "BF", "NE", "TG", "BJ", "MU", "LR", "SL", "GH", "NG", "TD", "CM", "CV", "ST", "GQ", "GA", "CD", "AO", "GW", "SC", "SD", "RW", "ET", "SO", "DJ", "KE", "TZ", "UG", "BI", "MZ", "ZM", "MG", "ZW", "NA", "MW", "LS", "BW", "SZ", "KM", "ER", "GI", "PT", "LU", "IE", "IS", "AL", "MT", "CY", "FI", "BG", "LT", "LV", "EE", "MD", "AM", "BY", "AD", "MC", "SM", "UA", "RS", "HR", "SI", "BA", "SK", "LI", "BZ", "GT", "SV", "HN", "NI", "CR", "PA", "HT", "BO", "GY", "EC", "GF", "PY", "SR", "UY", "TL", "BN", "NR", "PG", "TO", "SB", "VU", "CK", "NU", "WS", "KI", "PF", "MH", "KP", "MO", "KH", "LA", "BD", "MV", "LB", "JO", "SY", "IQ", "KW", "SA", "YE", "OM", "AE", "IL", "BH", "QA", "BT", "MN", "NP", "TJ", "TM", "AZ", "KG", "UZ", "BS", "BB", "AG", "GD", "LC", "DM", "VC", "TT", "KN", "JM", "HK", "SS", "CZ", "CF", "PW", "TW", "GL", "FM", "MK", "PM", "DO", "FK", "FO", "BM", "CG", "ME", "MP", "PS", "GU", "FJ", "VA", "NC", "PR", "RE", "VG", "VI", "GE", "AI", "MS", "MQ", "AW", "WF", "AS", "TC", "KY", "CW"];
    }


    /**
     * 针对资源方十二提前拿号逻辑：用户没有传国家，则轮询里面的国家列表
     * @return array
     */
    public function getBeforePoolCountry12()
    {
        return ["KH", "TJ", "ET", "IQ", "SD", "MG", "KG", "SO", "AF", "NG", "UA", "UZ", "EG", "AR", "BY", "GN", "TG", "IL", "IR", "YE", "PK", "KW", "LY", "NE", "TN"];
    }


    /**
     * 获取当前时间，微秒
     * @return float
     */
    public function microtime_float()
    {
        list($usec, $sec) = explode(" ", microtime());
        return ((float)$usec + (float)$sec);
    }



    /**
     * 根据渠道ID获取redis渠道配置
     */
    public function getRedisChannelByChannelId(RedisPool $redisPool, PDOPool $dbPool, $channel_id, Table $channelTable)
    {
        if (!$channel_id) {
            return [];
        }

        //$pool = common::redis_inst();
        $channel_map_key = common::redis_kmap('channel_map_key', ['[CHANNEL_ID]' => $channel_id]);

        // 2024.12.4 优化，先从内存表中取数据
        $channel_config = null;
        $tableData = $channelTable->get($channel_map_key);
        if ($tableData) {
            // 还需要判断时间，3分钟失效
            $table_time = $tableData['time'] ?? 0;
            if (($table_time + 180) > time()) {
                $channel_config = $tableData['value'] ?? '';
                $channel_config = $channel_config ? json_decode($channel_config, true) : null;
            }
        }

        if (!$channel_config) {
            // 连接池获取一个redis实例
            $redis = $redisPool->get();

            $channel_config = $redis->get($channel_map_key);
            $channel_config = $channel_config ? json_decode($channel_config, true) : null;

            if (!$channel_config) {
                // 查询数据库
                //$pdo = common::db_inst();

                // 连接池获取一个DB实例
                $pdo = $dbPool->get();

                $sql = "SELECT `name`, `channel`,`secretkey`,`status`,`source_type`,`limit_pids`,`curl_ip`, `cp`, `chn`, `req_rate` FROM `channel_config` WHERE id = {$channel_id}";

                $channel_config = Db::find($pdo, $sql);

                // 查询渠道限号产品
                $limit_config_sql = "SELECT
                                        `product_id` 
                                    FROM
                                        `channel_config_limit` 
                                    WHERE
                                        `channel_id` = {$channel_id} 
                                        AND `status` = 1";
                $limit_config = Db::findAll($pdo, $limit_config_sql);
                $config_pids = $limit_config ? implode(',', array_column($limit_config, 'product_id')) : '';

                // DB实例返还连接池
                $dbPool->put($pdo);

                if ($channel_config) {
                    $channel_config['config_pids'] = $config_pids;
                    // 反写redis
                    $json_data = $channel_config ? json_encode($channel_config) : null;
                    $redis->set($channel_map_key, $json_data);
                }
            }

            $redisPool->put($redis);

            // 写入table
            if ($channel_config) {
                $channelTable->set($channel_map_key, ['value' => json_encode($channel_config), 'time' => time()]);
            }
        }

        return $channel_config;
    }


    /**
     * 用户数据同步redis
     * @param $user_id
     * @param RedisPool $redisPool
     * @param PDOPool $dbPool
     * @return bool
     */
    public function syncRedisUser($user_id, RedisPool $redisPool, Table $channelTable, PDOPool $dbPool, $is_integral_mark = 0, $is_mark = 0)
    {
        // 连接池获取一个DB实例
        $pdo = $dbPool->get();

        // 这里只需要更新一个字段
        if ($is_integral_mark) {
            // 更新$is_integral_mark字段
            $userSql = <<<EOF
                        update user set is_integral_mark = {$is_integral_mark} where id = {$user_id}
EOF;
            $urs = Db::exec($pdo, $userSql);
        }
        if ($is_mark) {
            // 更新is_mark字段
            $userSql = <<<EOF
                        update user set is_mark = {$is_mark} where id = {$user_id}
EOF;
            $urs = Db::exec($pdo, $userSql);
        }

        $sql = <<<EOF
                        SELECT
                            a.id AS user_id,
                            a.username,
                            a.status,
                            a.is_integral_mark,
                            a.is_mark,
                            b.api_token 
                        FROM
                            user AS a
                            LEFT JOIN user_secret AS b ON a.id = b.user_id 
                        WHERE
                            a.id = {$user_id};
EOF;
        $data = Db::find($pdo, $sql);

        // DB实例返还连接池
        $dbPool->put($pdo);

        $json_data = $data ? json_encode($data) : null;

        // 连接池获取一个redis实例
        $redis = $redisPool->get();
        $user_key = common::redis_kmap('user_key', ['[USER_ID]' => $user_id]);

        $rs = $redis->set($user_key, $json_data);

        // redis实例返还连接池
        $redisPool->put($redis);

        // 同步swoole Table
        $channelTable->set($user_key, ['value' => $json_data, 'time' => time()]);

        return $rs;
    }


    /**
     * 获取redis用户产品价格数据
     * @param $user_id
     */
    public function getRedisUserProductsPrice($user_id, RedisPool $redisPool, PDOPool $dbPool)
    {
        //$redis = common::redis_inst();
        $user_products_price_key = common::redis_kmap('user_products_price_key', ['[USER_ID]' => $user_id]);

        // 连接池获取一个redis实例
        $redis = $redisPool->get();

        $price_config = $redis->get($user_products_price_key);
        $price_config = $price_config ? json_decode($price_config, true) : null;

        if (!$price_config) {
            // 查询数据库
            //$pdo = common::db_inst();

            // 连接池获取一个DB实例
            $pdo = $dbPool->get();

            $sql = <<<EOF
                    SELECT
                        `a`.`id`,
                        `a`.`user_id`,
                        `a`.`product_id`,
                        `a`.`channel_ids`,
                        `a`.`price`,
                        `a`.`max_limit`,
                        `b`.`api_pid`,                
                        `b`.`p2`,                
                        `b`.`p3`,                 
                        `b`.`p4`,                  
                        `b`.`p5`,                   
                        `b`.`p6`                    
                    FROM
                        `user_products_price` `a`
                        LEFT JOIN `products` `b` ON `a`.`product_id` = `b`.`product_id` 
                    WHERE
                        `a`.`user_id` = {$user_id} 
                        AND `a`.`status` = 1;
EOF;
            $price_config = Db::findAll($pdo, $sql);

            // DB实例返还连接池
            $dbPool->put($pdo);

            if ($price_config) {
                // 反写redis
                $json_data = $price_config ? json_encode($price_config) : null;
                $redis->set($user_products_price_key, $json_data);
            }
        }

        // redis实例返还连接池
        $redisPool->put($redis);

        return $price_config;
    }


    /**
     * 获取redis用户产品价格数据
     * @param $user_id
     */
    public function getRedisUserProductsPriceOne($user_id, $product_id, RedisPool $redisPool, PDOPool $dbPool, Table $channelTable)
    {
        //$redis = common::redis_inst();
        $user_products_key = common::redis_kmap('user_products_key', ['[USER_ID]' => $user_id, '[PRODUCT_ID]' => $product_id]);

        $price_config = null;
        // 2024.12.4 优化，先从内存表中取数据
        $tableData = $channelTable->get($user_products_key);
        if ($tableData) {
            // 还需要判断时间，2分钟失效
            $table_time = $tableData['time'] ?? 0;
            if (($table_time + 120) > time()) {
                $price_config = $tableData['value'] ?? '';
                $price_config = $price_config ? json_decode($price_config, true) : null;
            }
        }

        if (!$price_config) {
            // 连接池获取一个redis实例
            $redis = $redisPool->get();

            $price_config = $redis->get($user_products_key);
            $price_config = $price_config ? json_decode($price_config, true) : null;

            if (!$price_config) {
                // 查询数据库
                //$pdo = common::db_inst();

                // 连接池获取一个DB实例
                $pdo = $dbPool->get();

                $sql = <<<EOF
                    SELECT
                        `a`.`channel_ids`,
                        `a`.`price`,
                        `a`.`max_limit`,
                        `a`.`cw_map`,
			`a`.`nw_cfg`,
			`a`.`cp_cfg`,
                        `a`.`chn_cfg`,
                        `b`.`api_pid`,               
                        `b`.`p2`,                
                        `b`.`p3`,                 
                        `b`.`p4`,                  
                        `b`.`p5`,                   
                        `b`.`p6`,
                        `b`.`p7`,
                        `b`.`p8`,
                        `b`.`p9`,
                        `b`.`p10`,
                        `b`.`p11`,
                        `b`.`p12`,
                        `b`.`p13`,
                        `b`.`p14`,
                        `b`.`p15`,
                        `b`.`p16`,
			`b`.`p17`,
			`b`.`p18`
                    FROM
                        `user_products_price` `a`
                        LEFT JOIN `products` `b` ON `a`.`product_id` = `b`.`product_id` 
                    WHERE
                        `a`.`user_id` = {$user_id} 
                        AND `a`.`status` = 1 AND `a`.`product_id` = {$product_id};
EOF;
                $price_config = Db::find($pdo, $sql);

                // DB实例返还连接池
                $dbPool->put($pdo);

                if ($price_config) {
                    // 反写redis
                    $json_data = $price_config ? json_encode($price_config) : null;
                    $redis->set($user_products_key, $json_data);
                }
            }

            // redis实例返还连接池
            $redisPool->put($redis);

            // 写入table
            if ($price_config) {
                $channelTable->set($user_products_key, ['value' => json_encode($price_config), 'time' => time()]);
            }
	}

	$cp_cfg = $price_config['cp_cfg'] ?? '';
        $countryPrice = [];
        if ($cp_cfg) {
            $cp_cfg_arr =explode(',', $cp_cfg) ;
            foreach ($cp_cfg_arr as $cp) {
                $cp_arr = explode('-', $cp);
                $price = $cp_arr[1];
                $countries = explode("_", $cp_arr[0]);
                foreach ($countries as $country) {
                    $countryPrice[$country] = $price;
                }
            }
        }

        $price_config['country_price'] = $countryPrice;

        return $price_config;
    }



    /**
     * 订单数据同步至redis
     * @param $data
     * @return bool
     */
    public function syncRedisOrder($data, RedisPool $pool)
    {
        //$pool = common::redis_inst();
        $user_order_key = common::redis_kmap('user_order_key', ['[TASK_ID]' => $data['task_id']]);

        //// 连接池获取一个redis实例
        $redis = $pool->get();

        // 6小时过期
        $rs = $redis->set($user_order_key, json_encode($data), 21600);

        //// redis实例返还连接池
        $pool->put($redis);

        return $rs;
    }


    /**
     * 获取redis订单数据
     * @param $task_id
     */
    public function getRedisOrder($task_id, PDOPool $dbPool, RedisPool $redisPool)
    {
        //$redis = common::redis_inst();
        $user_order_key = common::redis_kmap('user_order_key', ['[TASK_ID]' => $task_id]);

        // 连接池获取一个redis实例
        $redis = $redisPool->get();

        $orderData = $redis->get($user_order_key);
        $orderData = $orderData ? json_decode($orderData, true) : null;

        if (!$orderData) {
            // 查询数据库
            //$pdo = common::db_inst();

            // 连接池获取一个DB实例
            $pdo = $dbPool->get();

            $table_name = 'order_' . date('Ym');
            $sql = "SELECT * FROM {$table_name} WHERE `task_id` = '{$task_id}'";
            $orderData = Db::find($pdo, $sql);

            // 可能出现跨月情况，查询上一个月
            if (!$orderData && date('Ym') > '202308') {
                $last_table_name = 'order_' . date('Ym', strtotime("-1 month"));
                $lastSql = "SELECT * FROM {$last_table_name} WHERE `task_id` = '{$task_id}'";
                $orderData = Db::find($pdo, $lastSql);
            }

            // DB实例返还连接池
            $dbPool->put($pdo);
        }

        // redis实例返还连接池
        $redisPool->put($redis);

        return $orderData;
    }


    /**
     * 释放手机号
     * @param array $order 订单数据
     */
    public function handleReleasePhone($order, RedisPool $redisPool, PDOPool $dbPool, Table $channelTable, $channel_config = [])
    {
        $channel_id = $order['channel_id'];
        $phone = $order['phone'];
        $product_id = $order['product_id'];
        $task_id = $order['task_id'] ?? '';
        $source_type = $order['source_type'] ?? '';
        $source_task_id = $order['source_task_id'] ?? '';

        // 查询渠道秘钥等信息
        if (!$channel_config) {
            $channel_config = $this->getRedisChannelByChannelId($redisPool, $dbPool, $channel_id, $channelTable);
        }

        // 调用API releasePhone接口
        $apiChannel = [
            'channel' => $channel_config['channel'] ?? '',
            'secretkey' => $channel_config['secretkey'] ?? '',
            'curl_ip' => $channel_config['curl_ip'] ?? '',
        ];

        $code = -1;
        if ($source_type == 1) {      // 资源方一，2024.1.23参数由phone改成taskid

            $apiParam = [
                'taskid' => $source_task_id,
            ];
            $api = new Api();
            $apiResult = $api->releasePhone($apiParam, $apiChannel);
            $code = $apiResult['code'] ?? -1;

        } elseif ($source_type == 2) {   // 资源方二

            $apiParam = [
                'orderId' => $source_task_id,
            ];
            $apiTwo = new ApiTwo();
            $apiResult = $apiTwo->releaseInfo($apiParam, $apiChannel);
            $code = $apiResult['code'] ?? -1;
            if ($code == 1001) {   // 成功
                $code = 0;
            } else {
                $code = -1;
            }

        } elseif ($source_type == 3) {   // 资源方三

            $apiParam = [
                'taskIds' => $source_task_id,
            ];
            $apiThree = new ApiThree();
            $apiResult = $apiThree->release($apiParam, $apiChannel);
            $code = $apiResult['status'] ?? -1;
            if ($code == 0) {   // 成功
                $code = 0;
            } else {
                $code = -1;
            }

        } elseif ($source_type == 4) {   // 资源方四

            $apiParam = [
                'taskIds' => $source_task_id,
            ];
            $apiFour = new ApiFour();
            $apiResult = $apiFour->release($apiParam, $apiChannel);
            $code = $apiResult['status'] ?? -1;
            if ($code == 0) {   // 成功
                $code = 0;
            } else {
                $code = -1;
            }

        } elseif ($source_type == 6) {   // 资源方二

            $apiParam = [
                'orderId' => $source_task_id,
            ];
            $apiSix = new ApiSix();
            $apiResult = $apiSix->releasePhone($apiParam, $apiChannel);

            if ($apiResult == 'ACCESS_CANCEL') {   // 成功
                $code = 0;
            } else {
                $code = -1;
            }

        }  elseif ($source_type == 16) {   // 资源方二
            $pidMap = [
                '1' => '0528',
                '2' => '0107',
                '3' => '0156',
                '4' => '0257',
                '5' => '6003',
                '10' => '0148',
                '151' => '6058',
            ];
            $pid = $pidMap[$product_id] ?? 0;
            $apiParam = [
                'pn' => $phone,
                'pid' => $pid
            ];
            $apiSixteen = new ApiSixteen();
            $apiResult = $apiSixteen->releasePhone($apiParam, $apiChannel);
            $code = $apiResult['code'] ?? -1;
            if ($code == 200) {   // 成功
                $code = 0;
            } else {
                $code = -1;
            }

        } elseif ($source_type == 18) {
            $apiParam = [
                'orderNo' => $source_task_id,
            ];
            $apiEighteen = new ApiEighteen();
            $apiResult = $apiEighteen->release($apiParam, $apiChannel);

            $code = $apiResult['a'] ?? -1;

            if ($code == 1001) {   // 成功
                $code = 0;
            } else {
                $code = -1;
            }
        }

        if ($code != 0) {
            //$api_msg = $apiResult['msg'] ?? -1;
            // TODO 日志，线上注释
            //common::this_api("释放手机号报错，channel_id：{$channel_id}，phone：{$phone}，task_id：{$task_id}，接口返回code：{$code}，msg：{$api_msg}, apiResult: " . json_encode($apiResult));

            return false;
        } else {
            return true;
        }
    }


    /**
     * 订单逻辑处理（1-完成 2-过期 3-已取消）、统一在这处理
     * @param array $order 订单数据，订单表完整字段数据
     * @param array $api_param 接口返回的最新状态等数据
     * @param bool $is_callback_send 是否要调用回调通知
     * @param bool $is_sleep bug：在协程里面同时使用DB和redis，进程会直接退出，加上sleep可以运行
     * @return bool
     */
    public function handleOrder($order, $api_param, RedisPool $redisPool, PDOPool $dbPool, $is_callback_send = true)
    {
        $api_status = $api_param['taskstatus'];     // 订单状态,1-完成 2-过期 3-已取消
        $vcode = $api_param['vcode'];               // 验证码
        $is_expired = $api_param['is_expired'] ?? 0;    // 是否是过期后拿到的验证码，0否，1是

        // 表名
        $table_name = $order['table_name'];

        $task_id = $order['task_id'];
        $user_id = $order['user_id'];
        $order_integral = $order['integral'];
        $status = $order['status'];           // 订单状态，0:获取中、1:已完成、2:已过期、3:已取消
        $phone = $order['phone'];
        $callback = $order['callback'];
        $create_time = $order['create_time'];
        $order_after_integral = $order['after_integral'] ?? 0;
        $source_type = $order['source_type'] ?? 0;
        $product_id = $order['product_id'] ?? 0;

        // 只有获取中状态才需要处理
        if ($status != 0) {
            return true;
        }
        // 不能重复处理
        if ($status == $api_status) {
            return true;
        }

        // 启动事务
        //$pdo = common::db_inst();

        // 连接池获取一个DB实例
        $pdo = $dbPool->get();
        $pdo->beginTransaction();
        try {

            // 订单修改参数
            $updateOrderParam = [
                'phone_code' => $vcode,
                'status' => $api_status,
                'update_time' => time(),
                'is_expired' => $is_expired,
            ];
            if (in_array($api_status, ['2', '3'])) {
                // 返还积分
                $updateOrderParam['return_integral'] = $order_integral;
            } else {
                $updateOrderParam['return_integral'] = 0;
            }

            // 2、为预防并发问题，先订单修改成功后才处理以下逻辑
            $updateOrderSql = <<<EOF
                            update {$table_name} set 
                            phone_code = '{$updateOrderParam['phone_code']}',
                            status = {$updateOrderParam['status']},
                            update_time = {$updateOrderParam['update_time']},
                            return_integral = {$updateOrderParam['return_integral']},
                            is_expired = {$updateOrderParam['is_expired']}
                            where task_id = '{$task_id}'
                            and status <> {$api_status}
                            and status = 0;
EOF;
            $ors = Db::exec($pdo, $updateOrderSql);
            if (!$ors) {
                throw new Exception("修改订单状态失败");
            }

            // 先判断是否是order_before表中预扣款数据
            $beforeUpdateParam = [
                'status' => $api_status == 1 ? 1 : 2,     // 状态，0预扣款，1成功扣款，2订单取消或过期等
                'update_time' => time(),
            ];
            $beforeSql = <<<EOF
                        update order_before set 
                        status = {$beforeUpdateParam['status']},
                        update_time = {$beforeUpdateParam['update_time']}
                        where task_id = '{$task_id}';
EOF;
            $before_rs = Db::exec($pdo, $beforeSql);
            if (!$before_rs) {
                throw new Exception("order_before表状态修改失败");
            }

            if ($api_status == 1) {  // 已完成

                // 查询数据库中用户积分，并锁表处理
                $userSql = "SELECT * FROM `user` WHERE `id` = {$user_id} FOR UPDATE";
                $user = Db::find($pdo, $userSql);
                $old_integral = $user['integral'];

                if ($order_integral > 0) {

                    // Db中用户积分实际扣除
                    $new_integral = $old_integral - $order_integral;

                    // 1、积分扣除
                    $userUpdateParam = [
                        'integral' => $new_integral,
                        'update_time' => time(),
                    ];
                    $userUpdateSql = <<<EOF
                                    update `user` set 
                                    integral = {$userUpdateParam['integral']},
                                    update_time = {$userUpdateParam['update_time']} 
                                    where id = {$user_id}
EOF;
                    $urs = Db::exec($pdo, $userUpdateSql);
                    if (!$urs) {
                        throw new Exception("预处理逻辑，修改用户积分失败");
                    }

                    // 2、添加用户消费日志
                    $logParam = [
                        'user_id' => $user_id,
                        'type' => 3,    // 类型 1、充值 2、退还 3、支出
                        'product_id' => $order['product_id'],
                        'channel_id' => $order['channel_id'],
                        'integral' => -$order_integral,
                        'order_name' => $task_id,
                        'order_sn' => $task_id,
                        'order_time' => $create_time,
                        'remark' => '下单成功获取验证码',
                        'before_integral' => $old_integral,
                        'after_integral' => $new_integral,
                        'create_time' => time(),
                    ];
                    $logSql = <<<EOF
                                INSERT INTO user_recharge ( 
                                    user_id, 
                                    `type`, 
                                    product_id, 
                                    channel_id, 
                                    integral, 
                                    order_name, 
                                    order_sn, 
                                    order_time, 
                                    remark, 
                                    before_integral, 
                                    after_integral, 
                                    create_time 
                                ) VALUES (
                                        {$logParam['user_id']},
                                        {$logParam['type']},
                                        {$logParam['product_id']},
                                        {$logParam['channel_id']},
                                        {$logParam['integral']},
                                        '{$logParam['order_name']}',
                                        '{$logParam['order_sn']}',
                                        {$logParam['order_time']},
                                        '{$logParam['remark']}',
                                        {$logParam['before_integral']},
                                        {$logParam['after_integral']},
                                        {$logParam['create_time']}
                                )
EOF;

                    $lrs = Db::exec($pdo, $logSql);
                    if (!$lrs) {
                        throw new Exception("预处理逻辑，添加订单积分返还消费日志失败");
                    }

                    // 3、修改redis里面的积分和冻结积分
                    // 这里用户积分不用加减的方式，直接同步最新的数据库里面的积分数
                    $this->syncRedisUserIntegral($user_id, $new_integral, $redisPool);

                    // 为预防redis冻结积分出现问题，如果积分小于2000，则看是否直接查询数据库重置冻结积分
                    if ($new_integral < 2000 || $order_after_integral < 2000) {

                        // 从redis中获取
                        $freezing_integral = $this->getRedisUserFreezingIntegral($user_id, $redisPool);

                        // 冻结金额从order_before中获取
                        $freezing_sql = <<<EOF
                                SELECT
                                    SUM(`freezing_integral`) AS think_sum 
                                FROM
                                    `order_before` 
                                WHERE
                                    `user_id` = {$user_id} 
                                    AND `status` = 0;
EOF;

                        $db_freezing_integral = Db::aggregate($pdo, $freezing_sql, 'think_sum');

                        // 如果数据库和redis里面的值相差小于三个订单金额，或者任意一个数值出现负数，则同步
                        if (abs($new_integral - $db_freezing_integral) <= ($order_integral * 3) || $new_integral < 0 || $freezing_integral < 0 || $new_integral < $freezing_integral || abs($new_integral - $freezing_integral) <= ($order_integral * 3) || $freezing_integral < $db_freezing_integral) {
                            common::this_api("订单已完成，直接同步冻结积分，user_id: {$user_id}, integral: {$new_integral}, new_freezing_integral: {$db_freezing_integral}, old_freezing_integral: {$freezing_integral}");
                            // 直接同步数据库中最新值
                            $this->syncRedisUserFreezingIntegral($user_id, $db_freezing_integral, $redisPool);
                        } else {
                            // 冻结积分减
                            $this->setRedisUserFreezingIntegral($user_id, $order_integral, 'DECRBY', $redisPool);
                        }

                    } else {
                        // 冻结积分减
                        $this->setRedisUserFreezingIntegral($user_id, $order_integral, 'DECRBY', $redisPool);
                    }
                }

            } elseif ($api_status == 2 || $api_status == 3) {    // 过期、已取消

                // 冻结积分减
                $this->setRedisUserFreezingIntegral($user_id, $order_integral, 'DECRBY', $redisPool);

            }


            // 3、如果有回调地址，调用回调地址通知返回验证码
            if ($callback && $is_callback_send && $vcode && $api_status == 1) {
                // 这个回调不用等返回结果
                $cbParam = [
                    'Code' => 0,
                    'ErrMsg' => 'success',
                    'task_id' => $task_id,
                    'phone' => $phone,
                    'phone_code' => $vcode,
                    'status' => $api_status,
                ];

                $cbrs = common::requestCurlPOST($callback, $cbParam);
            }

            // 4、同步redis数据
            $new_order = $order;
            // 订单修改参数
            $new_order['phone_code'] = $vcode;
            $new_order['status'] = $api_status;
            $new_order['update_time'] = time();
            $new_order['is_expired'] = $is_expired;
            if (in_array($api_status, ['2', '3'])) {
                // 返还积分
                $new_order['return_integral'] = $order_integral;
            }

            $this->syncRedisOrder($new_order, $redisPool);

            // 提交事务
            $pdo->commit();

            // DB实例返还连接池
            $dbPool->put($pdo);

        } catch (\Exception $e) {
            // 回滚事务
            $pdo->rollBack();

            // DB实例返还连接池
            $dbPool->put($pdo);

            common::this_api("BaseService订单逻辑处理，正在处理订单task_id：{$task_id}，api_status: {$api_status}, 接口报错：" . $e->getMessage());

            return false;
        }

        return true;
    }


    /**
     * 查询用户余额信息
     */
    public function getUserIntegral($user_id, RedisPool $redisPool, PDOPool $dbPool)
    {
        // 先从redis里面获取
        $user = $this->getRedisUserIntegral($user_id, $redisPool);

        // 如果两个积分是0，要初始化
        if (!$user['integral'] && !$user['freezing_integral']) {
            // 没有则查询数据库
            $user = $this->getDbUserIntegral($user_id, $dbPool);

            $temp_user = $this->getRedisUserIntegral($user_id, $redisPool);
            if (!$temp_user['integral'] && !$temp_user['freezing_integral']) {
                // 反写redis
                $this->syncRedisUserIntegral($user_id, $user['integral'], $redisPool);
                $this->syncRedisUserFreezingIntegral($user_id, $user['freezing_integral'], $redisPool);
            }
        }

        return $user;
    }


    /**
     * 从redis中取出用户积分、冻结积分
     */
    public function getRedisUserIntegral($user_id, RedisPool $redisPool)
    {
        //$redis = common::redis_inst();
        $user_integral_key = common::redis_kmap('user_integral_key', ['[USER_ID]' => $user_id]);
        $user_freezing_integral_key = common::redis_kmap('user_freezing_integral_key', ['[USER_ID]' => $user_id]);

        // 连接池获取一个redis实例
        $redis = $redisPool->get();

        $integral = $redis->get($user_integral_key);
        $freezing_integral = $redis->get($user_freezing_integral_key);

        // redis实例返还连接池
        $redisPool->put($redis);

        return [
            'integral' => $integral,
            'freezing_integral' => $freezing_integral,
        ];
    }


    /**
     * 从redis中取出冻结积分
     */
    public function getRedisUserFreezingIntegral($user_id, RedisPool $pool)
    {
        //$pool = common::redis_inst();
        $user_freezing_integral_key = common::redis_kmap('user_freezing_integral_key', ['[USER_ID]' => $user_id]);

        // 连接池获取一个redis实例
        $redis = $pool->get();

        $freezing_integral = $redis->get($user_freezing_integral_key);

        // redis实例返还连接池
        $pool->put($redis);

        return $freezing_integral;
    }


    /**
     * 从Db中查询用户最新的积分、冻结积分
     * @param $user_id
     */
    public function getDbUserIntegral($user_id, PDOPool $dbPool)
    {
        // 查询数据库
        //$pdo = common::db_inst();

        // 连接池获取一个DB实例
        $pdo = $dbPool->get();

        $sql = "SELECT `integral` FROM `user` WHERE `id` = {$user_id}";

        $user_integral = Db::value($pdo, $sql, 'integral');

        // 冻结金额从order_before中获取
        $freezing_sql = <<<EOF
                        SELECT
                            SUM( `freezing_integral` ) AS think_sum 
                        FROM
                            `order_before` 
                        WHERE
                            `user_id` = {$user_id} 
                            AND `status` = 0;
EOF;

        $freezing_integral = Db::aggregate($pdo, $freezing_sql, 'think_sum');

        // DB实例返还连接池
        $dbPool->put($pdo);

        // 拼接数据
        $user = [
            'integral' => $user_integral,
            'freezing_integral' => $freezing_integral,
        ];

        return $user;
    }


    /**
     * 设置用户积分至redis
     * @param int $user_id 用户uid
     * @param int $change_integral 积分变动
     * @param string $type 类型，INCRBY 加，DECRBY 减
     */
    public function setRedisUserIntegral($user_id, $change_integral, $type, RedisPool $pool)
    {
        //$pool = common::redis_inst();
        $user_integral_key = common::redis_kmap('user_integral_key', ['[USER_ID]' => $user_id]);

        // 连接池获取一个redis实例
        $redis = $pool->get();

        if ($type == 'INCRBY') {
            $new_integral = $redis->incrBy($user_integral_key, $change_integral);
        } else {
            $new_integral = $redis->decrBy($user_integral_key, $change_integral);
        }

        // redis实例返还连接池
        $pool->put($redis);

        return $new_integral;
    }


    /**
     * 同步用户积分数
     * @param $user_id
     * @param $integral
     */
    public function syncRedisUserIntegral($user_id, $integral, RedisPool $pool)
    {
        //$pool = common::redis_inst();
        $user_integral_key = common::redis_kmap('user_integral_key', ['[USER_ID]' => $user_id]);

        // 连接池获取一个redis实例
        $redis = $pool->get();

        $rs = $redis->set($user_integral_key, (int)$integral);

        // redis实例返还连接池
        $pool->put($redis);

        return $rs;
    }


    /**
     * 设置用户冻结积分至redis
     * @param int $user_id 用户uid
     * @param int $change_integral 积分变动
     * @param string $type 类型，INCRBY 加，DECRBY 减
     */
    public function setRedisUserFreezingIntegral($user_id, $change_integral, $type, RedisPool $pool)
    {
        //$pool = common::redis_inst();
        $user_freezing_integral_key = common::redis_kmap('user_freezing_integral_key', ['[USER_ID]' => $user_id]);

        // 连接池获取一个redis实例
        $redis = $pool->get();

        // 返回操作成功后的最新值
        if ($type == 'INCRBY') {
            $new_freezing_integral = $redis->incrBy($user_freezing_integral_key, $change_integral);
        } else {
            $new_freezing_integral = $redis->decrBy($user_freezing_integral_key, $change_integral);
        }

        // redis实例返还连接池
        $pool->put($redis);

        return $new_freezing_integral;
    }


    /**
     * 同步用户冻结积分数
     * @param $user_id
     * @param $freezing_integral
     */
    public function syncRedisUserFreezingIntegral($user_id, $freezing_integral, RedisPool $pool)
    {
        //$pool = common::redis_inst();
        $user_freezing_integral_key = common::redis_kmap('user_freezing_integral_key', ['[USER_ID]' => $user_id]);

        // 连接池获取一个redis实例
        $redis = $pool->get();

        $rs = $redis->set($user_freezing_integral_key, (int)$freezing_integral);

        // redis实例返还连接池
        $pool->put($redis);

        return $rs;
    }


    /**
     * 请求数加1
     * @param $user_id
     * @param $product_id
     * @param $channel_id
     * @param RedisPool $redisPool
     */
    public function incrRequestNum($user_id, $product_id, $channel_id, $country_code, RedisPool $redisPool, Table $table)
    {
        if (!$country_code) {
            $country_code = 'AA';
        }
        // 统一大写字母
        $country_code = strtoupper($country_code);

        // 连接池获取一个redis实例
        //$redis = $redisPool->get();
        $period = date('Ymd', time());
        $user_request_num_key = common::redis_kmap('user_request_num_key', [
            '[PERIOD]' => $period,
            '[USER_ID]' => $user_id,
            '[PRODUCT_ID]' => $product_id,
            '[CHANNEL_ID]' => $channel_id,
            '[COUNTRY_CODE]' => $country_code,
        ]);

        // 添加内存表
        $table->incr($user_request_num_key, 'increment', 1);

        //$new_num = $redis->incrBy($user_request_num_key, 1);
        //
        //// 如果是第一次添加，则要设置key的过期时间
        //if ($new_num == 1) {
        //    $expire_time = 48 * 3600;
        //    $redis->expire($user_request_num_key, $expire_time);
        //}
        //
        //// redis实例返还连接池
        //$redisPool->put($redis);
    }


    /**
     * 异常请求数加1
     * @param $user_id
     * @param $product_id
     * @param $channel_id
     * @param RedisPool $redisPool
     */
    public function incrErrorRequestNum($user_id, $product_id, $channel_id, $country_code, RedisPool $redisPool, Table $table)
    {
        if (!$country_code) {
            $country_code = 'AA';
        }
        // 统一大写字母
        $country_code = strtoupper($country_code);

        // 连接池获取一个redis实例
        //$redis = $redisPool->get();
        $period = date('Ymd', time());
        $user_request_error_num_key = common::redis_kmap('user_request_error_num_key', [
            '[PERIOD]' => $period,
            '[USER_ID]' => $user_id,
            '[PRODUCT_ID]' => $product_id,
            '[CHANNEL_ID]' => $channel_id,
            '[COUNTRY_CODE]' => $country_code,
        ]);

        // 添加内存表
        $table->incr($user_request_error_num_key, 'increment', 1);

        //$new_num = $redis->incrBy($user_request_error_num_key, 1);
        //
        //// 如果是第一次添加，则要设置key的过期时间
        //if ($new_num == 1) {
        //    $expire_time = 48 * 3600;
        //    $redis->expire($user_request_error_num_key, $expire_time);
        //}
        //
        //// redis实例返还连接池
        //$redisPool->put($redis);
    }


    /**
     * 添加号码池队列
     * @param $product_id
     * @param $country_code
     * @param $pool_data
     * @param RedisPool $redisPool
     * @return bool
     */
    public function pushPoolList($product_id, $country_code, $pool_data, RedisPool $redisPool)
    {
        // 连接池获取一个redis实例
        $redis = $redisPool->get();

        $viv_phone_pool_key = common::redis_kmap('viv_phone_pool_key', [
            '[PRODUCT_ID]' => $product_id,
            '[COUNTRY_CODE]' => $country_code,
        ]);

        // 先判断是否满
        $len = $redis->lLen($viv_phone_pool_key);
        if ($len >= 3) {    // 不写入
            return false;
        }
        $redis->lPush($viv_phone_pool_key, json_encode($pool_data));

        // redis实例返还连接池
        $redisPool->put($redis);

        return true;
    }


    /**
     * 从号码池队列取出一条数据
     * @param $product_id
     * @param $country_code
     * @param RedisPool $redisPool
     * @return array|mixed
     */
    public function popPoolList($product_id, $country_code, RedisPool $redisPool)
    {
        // 连接池获取一个redis实例
        $redis = $redisPool->get();

        $viv_phone_pool_key = common::redis_kmap('viv_phone_pool_key', [
            '[PRODUCT_ID]' => $product_id,
            '[COUNTRY_CODE]' => $country_code,
        ]);

        $phoneData = $redis->rPop($viv_phone_pool_key);
        $phoneArr = $phoneData ? json_decode($phoneData, true) : [];

        // redis实例返还连接池
        $redisPool->put($redis);

        return $phoneArr;
    }


    /**
     * 从提前拿号号码池队列取出一条数据
     * @param $product_id
     * @param $channel_id
     * @param RedisPool $redisPool
     * @return array|mixed
     */
    public function indiaPopPoolList($product_id, $channel_id, RedisPool $redisPool)
    {
        // 连接池获取一个redis实例
        $redis = $redisPool->get();

        $phone_pool_key = common::redis_kmap('phone_pool_key', [
            '[PRODUCT_ID]' => $product_id,
            '[CHANNEL_ID]' => $channel_id,
        ]);

        $phoneData = $redis->rPop($phone_pool_key);
        $phoneArr = $phoneData ? json_decode($phoneData, true) : [];

        // redis实例返还连接池
        $redisPool->put($redis);

        return $phoneArr;
    }


    /**
     * 添加一条数据到印度号码池队列
     * @param $product_id
     * @param $channel_id
     * @param $pool_data
     * @param RedisPool $redisPool
     * @return bool
     */
    public function indiaPushPoolList($product_id, $channel_id, $pool_data, RedisPool $redisPool)
    {
        // 连接池获取一个redis实例
        $redis = $redisPool->get();

        $phone_pool_key = common::redis_kmap('phone_pool_key', [
            '[PRODUCT_ID]' => 1,
            '[CHANNEL_ID]' => $channel_id,
        ]);

        // 先判断是否满
        $len = $redis->lLen($phone_pool_key);
        if ($len >= 10) {    // 不写入
            // redis实例返还连接池
            $redisPool->put($redis);
            return false;
        }
        $redis->lPush($phone_pool_key, json_encode($pool_data));

        // redis实例返还连接池
        $redisPool->put($redis);

        return true;
    }


    /**
     * 根据手机号查询号码池号码信息
     */
    public function getPoolByPhone($phone, $product_id, PDOPool $dbPool)
    {
        // 连接池获取一个DB实例
        $pdo = $dbPool->get();

        $table_name = $this->getPoolTableName($product_id);

        $sql = "SELECT * FROM {$table_name} WHERE `phone` = '{$phone}'";

        $data = Db::find($pdo, $sql);

        // DB实例返还连接池
        $dbPool->put($pdo);

        return $data;
    }


    /**
     * 针对所有用户的提前拿号逻辑：获取一条数据
     */
    public function getPoolData($country_code, $source_type, RedisPool $redisPool, $product_id = 2)
    {
        if (in_array($product_id, [132, 1861])) {
            $search_product_id = 132;
        } else {
            $search_product_id = 2;
        }

        // 连接池获取一个redis实例
        $redis = $redisPool->get();

        $pool_key = common::redis_kmap('pool_key', [
            '[COUNTRY_CODE]' => $country_code,
            '[PRODUCT_ID]' => $search_product_id,
            '[SOURCE_TYPE]' => $source_type,
        ]);

        $phoneData = $redis->rPop($pool_key);
        $phoneArr = $phoneData ? json_decode($phoneData, true) : [];

        // redis实例返还连接池
        $redisPool->put($redis);

        return $phoneArr;
    }


    /**
     * 针对所有用户的提前拿号逻辑：添加一条数据
     */
    public function pushPoolData($pool_data, $country_code, $source_type, RedisPool $redisPool, $is_check_len = false, $product_id = 2)
    {
        if (in_array($product_id, [132, 1861])) {
            $search_product_id = 132;
        } else {
            $search_product_id = 2;
        }

        // 连接池获取一个redis实例
        $redis = $redisPool->get();

        $pool_key = common::redis_kmap('pool_key', [
            '[COUNTRY_CODE]' => $country_code,
            '[PRODUCT_ID]' => $search_product_id,
            '[SOURCE_TYPE]' => $source_type,
        ]);

        // 先检查是否队列已满
        if ($is_check_len) {
            $len = $redis->lLen($pool_key);
            if ($len >= 10) {    // 不写入
                // redis实例返还连接池
                $redisPool->put($redis);
                return false;
            }
        }

        $redis->lPush($pool_key, json_encode($pool_data));

        // redis实例返还连接池
        $redisPool->put($redis);

        return true;
    }


    /**
     * 针对所有用户的提前拿号逻辑：如果用户国家传空，轮询一个国家
     */
    public function getPoolRandomCountry(RedisPool $redisPool, $source_type)
    {
        // 获取所有支持的国家
        if ($source_type == 12) {      // 如果是资源方十二
            $countryArr = $this->getBeforePoolCountry12();
        } else {
            $countryArr = $this->getBeforePoolCountry();
        }
        $count = count($countryArr);

        // 连接池获取一个redis实例
        $redis = $redisPool->get();

        if ($source_type == 12) {
            $country_random_key = common::redis_kmap('country_random_12_key');
        } else {
            $country_random_key = common::redis_kmap('country_random_key');
        }

        $next_num = $redis->incrBy($country_random_key, 1);

        // 防止值过大
        if ($next_num >= 100000000) {
            $redis->set($country_random_key, 0);
        }

        $mark = $next_num % $count;

        $country_code = $countryArr[$mark] ?? $countryArr[0];

        // redis实例返还连接池
        $redisPool->put($redis);

        return $country_code;
    }


    /**
     * 针对所有用户的提前拿号逻辑：获取是否开启提前拿号开关
     */
    public function getPoolSwitch(RedisPool $redisPool, Table $channelTable)
    {
        $pool_switch_key = common::redis_kmap('pool_switch_key');

        // 2024.12.4 优化，先从内存表中取数据
        $is_switch = -1;
        $tableData = $channelTable->get($pool_switch_key);
        if ($tableData) {
            // 还需要判断时间，5分钟失效
            $table_time = $tableData['time'] ?? 0;
            if (($table_time + 300) > time()) {
                $is_switch = $tableData['value'] ?? -1;
            }
        }

        if ($is_switch == -1) {
            // 连接池获取一个redis实例
            $redis = $redisPool->get();

            $is_switch = $redis->get($pool_switch_key);

            // redis实例返还连接池
            $redisPool->put($redis);

            // 写入table
            $channelTable->set($pool_switch_key, ['value' => $is_switch, 'time' => time()]);
        }

        return $is_switch;
    }


    /**
     * 针对所有用户的提前拿号逻辑：获取白名单用户配置
     */
    public function getWhiteUser(RedisPool $redisPool)
    {
        // 连接池获取一个redis实例
        $redis = $redisPool->get();

        $pool_switch_key = common::redis_kmap('white_user_key');

        $white_user_ids = $redis->get($pool_switch_key);

        // redis实例返还连接池
        $redisPool->put($redis);

        return $white_user_ids;
    }


    /**
     * 提前拿号：查询用户请求次数
     * @param $uid
     * @param $type
     * @param RedisPool $redisPool
     * @return int
     */
    public function setBeforeLimitNum($uid, $type, RedisPool $redisPool)
    {
        // 连接池获取一个redis实例
        $redis = $redisPool->get();

        // 先判断是否满足限制条件，每个用户1秒请求5次
        $t_time = time();
        $before_limit_num_key = "sms:new_before_limit_num:{$uid}:{$t_time}";

        if ($type == 'incrBy') {    // 加1
            $new_num = $redis->incrBy($before_limit_num_key, 1);
        } else {     // 减1
            $new_num = $redis->decrBy($before_limit_num_key, 1);
        }

        // 如果是第一次添加，则要设置key的过期时间
        if ($new_num <= 1) {
            $redis->expire($before_limit_num_key, 3);
        }

        // redis实例返还连接池
        $redisPool->put($redis);

        return $new_num;
    }


    /**
     * 提前拿号：查询用户请求次数，get
     * @param $uid
     * @param RedisPool $redisPool
     * @return int
     */
    public function getBeforeLimitNum($uid, RedisPool $redisPool)
    {
        // 连接池获取一个redis实例
        $redis = $redisPool->get();

        // 先判断是否满足限制条件，每个用户1秒请求5次
        $t_time = time();
        $before_limit_num_key = "sms:new_before_limit_num:{$uid}:{$t_time}";

        $num = $redis->get($before_limit_num_key);

        // redis实例返还连接池
        $redisPool->put($redis);

        return $num;
    }


    /**
     * 通过正则匹配获取验证码
     * @param $product_id
     * @param $code_msg
     * @return mixed|string
     */
    public function matchCode($product_id, $code_msg)
    {
        if (!$code_msg) {
            return '';
        }

        // 正则匹配
        $code = $this->pregMatchCode($product_id, $code_msg);

        if (!$code) {
            // 去掉空格、去掉-，再跑一次
            $code_msg = str_replace(' ', '', $code_msg);
            $code_msg = str_replace('-', '', $code_msg);

            $code = $this->pregMatchCode($product_id, $code_msg);
        }


        return $code;
    }


    /**
     * 正则匹配验证码
     * @param $product_id
     * @param $code_msg
     * @return mixed|string
     */
    public function pregMatchCode($product_id, $code_msg)
    {
        $matches = [];

        // 根据产品获取验证码，加上正则匹配
        if (in_array($product_id, [1, 2,151, 1865])) {    // wa
            // 提取数字
            preg_match('/\d\d\d-\d\d\d/', $code_msg, $matches);
            // 如果提取不到，则不用-
            if (!isset($matches[0])) {
                preg_match('/\d{6}/', $code_msg, $matches);
            }
        } elseif (in_array($product_id, [4, 5,152,153])) {       // tg
            // 提取数字
            preg_match('/\d{5}/', $code_msg, $matches);
        } else {
            // 提取数字
            preg_match('/\d{6}/', $code_msg, $matches);
        }

        if (isset($matches[0]) && $matches[0]) {
            $code = $matches[0];
        } else {
            $code = '';
        }

        return $code;
    }


    /**
     * 同步每分钟拿号数量以及延迟时间
     * @param $delayed
     * @param RedisPool $redisPool
     * @return bool
     */
    public function syncDelayed($delayed, RedisPool $redisPool)
    {
        // 连接池获取一个redis实例
        $redis = $redisPool->get();

        // 当前分钟
        $t_time = date('YmdHi');
        $delayed_num_key = "sms:delayed_num:{$t_time}";
        $delayed_time_key = "sms:delayed_time:{$t_time}";

        $new_delayed_num = $redis->incrBy($delayed_num_key, 1);
        // 如果是第一次添加，则要设置key的过期时间
        if ($new_delayed_num == 1) {
            // 3分钟过期
            $redis->expire($delayed_num_key, 180);
        }

        $new_delayed_time = $redis->incrBy($delayed_time_key, $delayed);
        // 如果是第一次添加，则要设置key的过期时间
        if ($new_delayed_time == $delayed) {
            // 3分钟过期
            $redis->expire($delayed_time_key, 180);
        }

        // redis实例返还连接池
        $redisPool->put($redis);

        return true;
    }


    /**
     * 针对客户项目数量限制：查询用户当前可用次数
     */
    public function getNumProductLimit($user_id, $product_id, RedisPool $redisPool)
    {
        $date = date('Ymd');

        // 连接池获取一个redis实例
        $redis = $redisPool->get();

        $user_product_limit_key = common::redis_kmap('user_product_limit_key', [
            '[USER_ID]' => $user_id,
            '[PRODUCT_ID]' => $product_id,
            '[DATE]' => $date,
        ]);

        $remain_num = $redis->get($user_product_limit_key);

        // redis实例返还连接池
        $redisPool->put($redis);

        return $remain_num;
    }


    /**
     * 针对客户项目数量限制：更新用户当前可用次数
     */
    public function updateProductLimit($user_id, $product_id, RedisPool $redisPool)
    {
        $date = date('Ymd');

        // 连接池获取一个redis实例
        $redis = $redisPool->get();

        $user_product_limit_key = common::redis_kmap('user_product_limit_key', [
            '[USER_ID]' => $user_id,
            '[PRODUCT_ID]' => $product_id,
            '[DATE]' => $date,
        ]);

        // 拿到后减1，这里要用浮点型，-1
        $remain_num = $redis->incrByFloat($user_product_limit_key, -1);

        // redis实例返还连接池
        $redisPool->put($redis);

        return $remain_num;
    }


    /**
     * 针对渠道项目数量限制：更新渠道产品拿号数量
     */
    public function updateChannelLimit($channel_id, $product_id, RedisPool $redisPool)
    {
        $date = date('Ymd');

        // 连接池获取一个redis实例
        $redis = $redisPool->get();

        $channel_product_limit_key = common::redis_kmap('channel_product_limit_key', [
            '[CHANNEL_ID]' => $channel_id,
            '[PRODUCT_ID]' => $product_id,
            '[DATE]' => $date,
        ]);

        // 拿到加1
        $new_num = $redis->incrBy($channel_product_limit_key, 1);
        if ($new_num == 1) {
            // 设置过期时间
            $redis->expire($channel_product_limit_key, 86700);
        }

        // redis实例返还连接池
        $redisPool->put($redis);

        return $new_num;
    }


    /**
     * 智能调控每个用户每秒拿号数量：查询用户每秒可拿号数量
     */
    public function getUserNumLimit($user_id, RedisPool $redisPool)
    {
        // 连接池获取一个redis实例
        $redis = $redisPool->get();

        $user_limit_num_key = common::redis_kmap('user_limit_num_key', ['[USER_ID]' => $user_id]);

        $num = $redis->get($user_limit_num_key);

        // redis实例返还连接池
        $redisPool->put($redis);

        // 防止redis没有数据，默认10
        if (!$num) {
            $num = 10;
        }

        return $num;
    }


    /**
     * 组装数据格式，map
     * @param $str
     */
    public function getDataMap($str)
    {
        $data_map = [];
        // 33-15,34-15,35-70  或者 ALL-50,US-60,TH-60
        $str_arr = $str ? explode(',', $str) : [];

        foreach ($str_arr as $v) {

            $v_arr = explode('-', $v);
            if (count($v_arr) != 2) {
                continue;
            }

            $data_map[$v_arr[0]] = $v_arr[1];
        }

        return $data_map;
    }


    /**
     * 通过指定概率获取渠道ID
     * @param $channels
     * @return mixed
     */
    public function chooseChannel($channels)
    {
        // 计算总概率
        $totalProbability = array_sum($channels);

        // 创建累积概率分布
        $cumulativeProbabilities = [];
        $cumulativeProbability = 0;
        foreach ($channels as $channelId => $probability) {
            $cumulativeProbability += $probability;
            $cumulativeProbabilities[$channelId] = $cumulativeProbability;
        }

        // 生成一个0到总概率之间的随机数
        $rand = mt_rand(0, $totalProbability);

        // 查找随机数落在哪个区间，并返回相应的渠道ID
        foreach ($cumulativeProbabilities as $channelId => $upperBound) {
            if ($rand < $upperBound) {
                return $channelId;
            }
        }

        // 如果没有匹配（理论上不应该发生），返回最后一个key
        return array_key_last($cumulativeProbabilities);
    }


}



