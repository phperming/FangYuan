<?php

namespace app\api\service;


use app\api\service\sourceApi\Api;
use think\Exception;
use think\facade\Db;
use think\facade\Request;
use Swoole\Coroutine;

/**
 * 基类
 */
class BaseService
{


    /**
     * 资源方配置
     */
    public function sourceTypeMap()
    {
        return [
            1 => "Y1Origin",
            2 => "GAGA",
            3 => "YH-New",
            4 => "YH",
            5 => "xiaonan",
            6 => "Bower",
            7 => "Tiger",
            8 => "xiaonan3",
            9 => "Luckabc",
            10 => "Y1",
            11 => "Custom",
            12 => "SmsBnb",
            13 => "Mwze167",
            14 => "I18nvc",
            15 => "Opnuhs",
            16 => "Durianrcs",
	    17 => "DigGold",
	    18 => "S3"
        ];
    }


    /**
     * 需要手动释放的资源方
     * @return array
     */
    public function manualReleaseSourceType()
    {
        // 资源方
        return [];
    }


    /**
     * 获取需要提前拿号的资源方
     * @return array
     */
    public function getBeforeSourceType()
    {
        // 资源方
        return [];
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
            "CN" => 86,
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
     * 获取号码池表名
     * @param $product_id
     * @return string
     */
    public function getPoolTableName($product_id)
    {
        $map = $this->getPoolProductList();

        $suffix = $map[$product_id] ?? '';

        return "import_pool_{$suffix}";
    }


    /**
     * 获取号码池支持产品列表
     * @return array
     */
    public function getPoolProductList()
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

        return $map;
    }


    /**
     * 获取号码池中统计时重复的产品列表，需要剔除
     * @return array
     */
    public function getRepeatProductList()
    {
        return [1, 1861, 1865];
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
     * 获取当前登录用户信息
     */
    public function getCurrentUser()
    {
        $token = Request::instance()->header('token');
        $user = Db::table('user' . ' a')
            ->join('roles' . ' b', 'a.role_id = b.id', 'left')
            ->field('a.*, b.is_admin')
            ->where('token', $token)
            ->find();
        return $user;
    }


    /**
     * 获取单个用户信息
     * @param $user_id
     */
    public function getUserInfo($user_id)
    {
        // 返回用户相关数据
        $return_data = Db::table("user" . " a")
            ->join("roles" . " b", "a.role_id = b.id", "left")
            ->join("user_secret" . " c", "a.id = c.user_id", "left")
            ->where("a.id", $user_id)
            ->field('a.id, a.username, a.role_id, a.integral, a.freezing_integral, a.token, a.status, a.last_login_time, b.is_admin, c.api_token')
            ->find();

        $return_data['api_token'] = $return_data['api_token'] ?: '';

        // 用户积分
        $integral = $return_data['integral'];
        // 从redis中获取
        $freezing_integral = $this->getRedisUserFreezingIntegral($user_id);
        if (!$freezing_integral) {
            $freezing_integral = 0;
        }

        // 2024-11-7优化，如果redis里面的值和数据库里面的值相差太大，同步
        // 冻结金额从order_before中获取
        $db_freezing_integral = Db::table('order_before')
            ->where('user_id', $user_id)
            ->where('status', 0)
            ->sum('freezing_integral');

        // 如果数据库和redis里面的值相差大于600，则同步
        if ($freezing_integral < 0 || $integral < $freezing_integral || abs($freezing_integral - $db_freezing_integral) >= 600) {
            this_log("请求用户信息同步用户冻结积分，user_id: {$user_id}, integral: {$integral}, new_freezing_integral: {$db_freezing_integral}, old_freezing_integral: {$freezing_integral}", 'sync_integral_userinfo');
            // 直接同步数据库中最新值
            $this->syncRedisUserFreezingIntegral($user_id, $db_freezing_integral);
            $freezing_integral = $db_freezing_integral;
        }

        // 冻结积分
        $return_data['freezing_integral'] = $freezing_integral;
        // API文档下载地址
        $return_data['api_down_url'] = '/uploads/API.pdf';

        // 查询用户菜单信息
        $userAllMenus = $this->userMenus($return_data['role_id']);
        $return_data['menus'] = $userAllMenus;

        return $return_data;
    }


    /**
     * 根据角色ID查询权限路由信息
     * @param int $role_id 角色ID
     * @param array $menu_type 类型 0目录 1菜单 2按钮
     * @param int $inherit_condition 是否可继承条件，0不加条件全部展示，1需要排除不可继承权限
     */
    public function userMenus($role_id, $menu_type = ['0', '1', '2'], $inherit_condition = 0)
    {
        $field = 'id, pid, name, weigh, menu_type, is_inherit';
        $query = Db::table('menus')
            ->field($field)
            ->where('is_hide', 1)
            ->where('is_white', 0)
            ->where('menu_type', 'in', $menu_type)
            ->order('weigh DESC, id ASC');

        // 是否可继承是针对管理员来说的，排除超级管理员和客户
        if ($role_id > 2 && $inherit_condition) {
            $query = $query->where('is_inherit', 1);
        }

        if ($role_id == 1) {
            // 超级管理员，查询全部
            $menus = $query->select()->toArray();

        } else {
            // 查询purview
            $purview = Db::table('roles')->where('id', $role_id)->value('purview');
            $purviewArr = explode(',', $purview);

            $menus = $query->where('id', 'in', $purviewArr)->select()->toArray();
        }
        $menusTree = $this->recursion($menus);

        return $menusTree;
    }


    /**
     * 根据父级id查找子级数据，递归查询
     * @param array $data 要查询的数据
     * @param int $pid 父级id
     */
    public function recursion($data, $pid = 0)
    {
        $child = [];   // 定义存储子级数据数组
        foreach ($data as $key => $value) {
            if ($value['pid'] == $pid) {
                unset($data[$key]);  // 使用过后可以销毁
                $value['children'] = $this->recursion($data, $value['id']);   // 递归调用，查找当前数据的子级
                $child[] = $value;   // 把子级数据添加进数组
            }
        }
        return $child;
    }


    /**
     * 根据key获取一个全局参数配置的值
     * @param $key
     */
    public function getOneSysConfigByKey($key)
    {
        $sys_config = config('config.SYS_CONFIG');

        $field_value = '';
        $field_key = isset($sys_config[$key]) ? $sys_config[$key] : '';
        if ($field_key) {
            $field_value = Db::table('sys_config')->where('config_key', $field_key)->value('config_value');
        }

        return $field_value;
    }


    /**
     * 获取全局参数配置的映射关系值
     * @return array
     */
    public function getConfigKeyMap()
    {
        $sys_config = Db::table('sys_config')->column('config_value', 'config_key');
        return $sys_config;
    }


    /**
     * 通过用户名称查询用户user_ids
     * @param $userName
     * @return int|string
     */
    public function getUserIdsByUserName($userName)
    {
        $user_ids = Db::table("user")->where('username', 'like', "%{$userName}%")->column('id');
        $user_ids_str = $user_ids ? implode(',', $user_ids) : -1;
        return $user_ids_str;
    }


    /**
     * 根据用户ID查询该用户名下所有用户
     * @param $user_id
     * @return int|string
     */
    public function getChildIdsByUserId($user_id)
    {
        $user_ids = Db::table("user")->where("top_uid = {$user_id} OR p_uid = {$user_id}")->column('id');
        $user_ids_str = $user_ids ? implode(',', $user_ids) : -1;
        return $user_ids_str;
    }


    /**
     * 根据渠道名称查询渠道ID
     * @param $channelName
     * @return int|string
     */
    public function getChannelIdsByChannelName($channelName)
    {
        $channel_ids = Db::table("channel_config")->where("name", "like", $channelName)->column("id");
        $channel_ids_str = $channel_ids ? implode(',', $channel_ids) : -1;
        return $channel_ids_str;
    }


    /**
     * 根据产品名称查询产品ID
     * @param $productName
     * @return int|string
     */
    public function getProductIdsByProductName($productName)
    {
        $product_ids = Db::table('products')->where('name', 'like', $productName)->column('product_id');
        $product_ids_str = $product_ids ? implode(',', $product_ids) : -1;
        return $product_ids_str;
    }


    /**
     * 渠道数据同步redis
     */
    public function syncRedisChannelConfig()
    {
        $data = Db::table('channel_config')
            ->where('status', 1)
            ->column('id, name, channel, secretkey, status, source_type, curl_ip', 'id');
        $json_data = $data ? json_encode($data) : null;

        $redis = redis_inst();
        $channel_config_key = redis_kmap('channel_config_key');

        $rs = $redis->set($channel_config_key, $json_data);

        return $rs;
    }


    /**
     * 渠道数据同步redis
     */
    public function syncRedisChannelConfigByChannelId($channel_id)
    {
        $data = Db::table('channel_config')
            ->where('id', $channel_id)
            ->field('name, channel, secretkey, status, source_type, limit_pids, curl_ip, cp, chn, req_rate')
            ->find();

        // 查询渠道限号产品
        $product_ids = Db::table('channel_config_limit')
            ->where('channel_id', $channel_id)
            ->where('status', 1)
            ->column('product_id');

        $data['config_pids'] = $product_ids ? implode(',', $product_ids) : '';

        $json_data = $data ? json_encode($data) : null;

        $redis = redis_inst();
        $channel_map_key = redis_kmap('channel_map_key', ['[CHANNEL_ID]' => $channel_id]);

        $rs = $redis->set($channel_map_key, $json_data);

        return $rs;
    }


    /**
     * 获取redis渠道配置
     */
    public function getRedisChannelConfig()
    {
        $redis = redis_inst();
        $channel_config_key = redis_kmap('channel_config_key');

        $channel_config = $redis->get($channel_config_key);
        $channel_config = $channel_config ? json_decode($channel_config, true) : null;

        if (!$channel_config) {
            // 查询数据库
            $channel_config = Db::table('channel_config')
                ->where('status', 1)
                ->column('id, name, channel, secretkey, status, source_type, curl_ip', 'id');

            if ($channel_config) {
                // 反写redis
                $json_data = $channel_config ? json_encode($channel_config) : null;
                $redis->set($channel_config_key, $json_data);
            }
        }
        return $channel_config;
    }


    /**
     * 用户数据同步redis
     * @param $user_id
     * @param $api_token
     */
    public function syncRedisUser($user_id)
    {
        // 查询要同步的用户数据
        $data = Db::table('user' . ' a')
            ->join('user_secret' . ' b', 'a.id = b.user_id', 'left')
            ->field('a.id as user_id, a.username, a.status, a.is_integral_mark, a.is_mark, b.api_token')
            ->where('a.id', $user_id)
            ->find();
        $json_data = $data ? json_encode($data) : null;

        $redis = redis_inst();
        $user_key = redis_kmap('user_key', ['[USER_ID]' => $user_id]);

        $rs = $redis->set($user_key, $json_data);

        return $rs;
    }


    /**
     * 用户产品价格数据同步redis
     * @param $user_id
     */
    public function syncRedisUserProductsPrice($user_id)
    {
        $data = Db::table('user_products_price' . ' a')
            ->join('products' . ' b', 'a.product_id = b.product_id', 'left')
            ->field('a.id, a.user_id, a.product_id, a.channel_ids, a.price, a.cp_cfg, a.max_limit, b.api_pid, b.p2, b.p3, b.p4, b.p5, b.p6')
            ->where('a.user_id', $user_id)
            ->where('a.status', 1)
            ->select()->toArray();
        $json_data = $data ? json_encode($data) : null;

        $redis = redis_inst();
        $user_products_price_key = redis_kmap('user_products_price_key', ['[USER_ID]' => $user_id]);

        $rs = $redis->set($user_products_price_key, $json_data);

        return $rs;
    }


    /**
     * 用户产品价格数据同步redis
     * @param $user_id
     */
    public function syncRedisUserProductsPriceOne($user_id, $product_id)
    {
        $data = Db::table('user_products_price' . ' a')
            ->join('products' . ' b', 'a.product_id = b.product_id', 'left')
            ->field('a.channel_ids, a.price, a.max_limit, a.cw_map, a.nw_cfg, a.cp_cfg, a.chn_cfg, b.api_pid, b.p2, b.p3, b.p4, b.p5, b.p6,b.p7,b.p8,b.p9,b.p10,b.p11,b.p12,b.p13,b.p14,b.p15,b.p16,b.p17,b.p18')
            ->where('a.user_id', $user_id)
            ->where('a.product_id', $product_id)
            ->where('a.status', 1)
            ->find();
        $json_data = $data ? json_encode($data) : null;

        $redis = redis_inst();
        $user_products_key = redis_kmap('user_products_key', ['[USER_ID]' => $user_id, '[PRODUCT_ID]' => $product_id]);

        $rs = $redis->set($user_products_key, $json_data);

        return $rs;
    }


    /**
     * 获取redis国家数据
     */
    public function getRedisCountry()
    {
        $redis = redis_inst();
        $country_key = redis_kmap('country_key');

        $country = $redis->get($country_key);
        $country = $country ? json_decode($country, true) : null;

        if (!$country) {
            // 查询数据库
            $country = Db::table('country')
                ->column('abbr, id, name', 'abbr');

            if ($country) {
                // 反写redis
                $json_data = $country ? json_encode($country) : null;
                $redis->set($country_key, $json_data);
            }

        }

        return $country;
    }


    /**
     * 订单数据同步至redis
     * @param $data
     * @return bool
     */
    public function syncRedisOrder($data)
    {
        $redis = redis_inst();
        $user_order_key = redis_kmap('user_order_key', ['[TASK_ID]' => $data['task_id']]);

        // 12小时过期
        $rs = $redis->set($user_order_key, json_encode($data), 43200);
        return $rs;
    }


    /**
     * 订单数据同步至redis(批量处理)
     * @param array $data
     * @return array
     */
    public function syncRedisOrderPipe($data)
    {
        $redis = redis_inst();
        $pipe = $redis->multi(\Redis::PIPELINE);

        foreach ($data as $key => $value) {
            $user_order_key = redis_kmap('user_order_key', ['[TASK_ID]' => $value['task_id']]);
            // 12小时过期
            $pipe->set($user_order_key, json_encode($value), 43200);
        }

        $results = $pipe->exec();
        return $results;
    }


    /**
     * 订单数据同步至redis
     * @param $data
     * @return bool
     */
    public function swooleSyncRedisOrder($data)
    {
        $redis = redis_inst();
        $user_order_key = redis_kmap('user_order_key', ['[TASK_ID]' => $data['task_id']]);

        // 使用协程
        $wg = new Coroutine\WaitGroup();
        $wg->add();
        $rs = 0;
        Coroutine::create(function () use ($wg, $redis, $user_order_key, $data, &$rs) {

            // 12小时过期
            $rs = $redis->set($user_order_key, json_encode($data), 43200);

            $wg->done();
        });
        $wg->wait();

        return $rs;
    }


    /**
     * 获取redis订单数据
     * @param $task_id
     */
    public function getRedisOrder($task_id)
    {
        $redis = redis_inst();
        $user_order_key = redis_kmap('user_order_key', ['[TASK_ID]' => $task_id]);

        $orderData = $redis->get($user_order_key);
        $orderData = $orderData ? json_decode($orderData, true) : null;

        if (!$orderData) {
            // 查询数据库
            $table_name = 'order_' . date('Ym');
            $orderData = Db::table($table_name)->where('task_id', $task_id)->find();

            // 可能出现跨月情况，查询上一个月
            if (!$orderData && date('Ym') > '202308') {
                $last_table_name = 'order_' . date('Ym', strtotime("-1 month"));
                $orderData = Db::table($last_table_name)->where('task_id', $task_id)->find();
            }
        }

        return $orderData;
    }


    /**
     * 释放手机号
     * @param array $order 订单数据
     */
    public function handleReleasePhone($order, $channel_config = [])
    {
        $channel_id = $order['channel_id'];
        $phone = $order['phone'];
        $task_id = $order['task_id'] ?? '';

        // 查询渠道秘钥等信息
        if (!$channel_config) {
            $channel_config = $this->getRedisChannelConfig();
        }

        // 调用API releasePhone接口
        $apiChannel = [
            'channel' => $channel_config[$channel_id]['channel'] ?? '',
            'secretkey' => $channel_config[$channel_id]['secretkey'] ?? '',
        ];
        $apiParam = [
            'phone' => $phone,
        ];
        $api = new Api();
        $apiResult = $api->releasePhone($apiParam, $apiChannel);
        $code = $apiResult['code'] ?? -1;

        if ($code != 0) {
            $api_msg = $apiResult['msg'] ?? -1;
            this_log("释放手机号报错，channel_id：{$channel_id}，phone：{$phone}，task_id：{$task_id}，接口返回code：{$code}，msg：{$api_msg}, apiResult: " . json_encode($apiResult), 'api');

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
     * @param bool $is_error_return 是否要返回错误信息
     * @return bool
     */
    public function handleOrder($order, $api_param, $is_callback_send = true, $is_error_return = false)
    {
        $api_status = $api_param['taskstatus'];     // 订单状态,1-完成 2-过期 3-已取消
        $vcode = $api_param['vcode'];               // 验证码
        $is_expired = $api_param['is_expired'] ?? 0;    // 是否是过期后拿到的验证码，0否，1是
        $imsi = $api_param['imsi'] ?? '';    // 是否是过期后拿到的验证码，0否，1是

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

        // 标识订单是否重复处理，先已过期，然后已完成
        $is_repeat = false;

        // 启动事务
        Db::startTrans();
        try {

            // 订单修改参数
            $updateOrderParam = [
                'phone_code' => $vcode,
                'status' => $api_status,
                'imsi' => $imsi,
                'update_time' => time(),
                'is_expired' => $is_expired,
            ];
            if (in_array($api_status, ['2', '3'])) {
                // 返还积分
                $updateOrderParam['return_integral'] = $order_integral;
            }

            // 2、为预防并发问题，先订单修改成功后才处理以下逻辑
            $ors = Db::table($table_name)
                ->where('task_id', $task_id)
                ->where('status', '<>', $api_status)
                ->where('status', 0)
                ->update($updateOrderParam);
            if (!$ors) {

                // 如果是操作订单已完成，并且当前订单已超时
                if ($api_status == 1 && ($create_time + 300) < time()) {
                    // 需要再次判断订单是否已过期，如果订单过期，则重新修改订单状态为已完成
                    $tempOrder = Db::table($table_name)->where('task_id', $task_id)->find();
                    $tempStatus = $tempOrder['status'];
                    if ($tempStatus != 1) {

                        this_log("订单已完成重复处理，订单原先状态为：{$tempStatus}，订单task_id：{$task_id}，api_status: {$api_status}", 'order_repeat');

                        $updateOrderParam['return_integral'] = 0;
                        $ors2 = Db::table($table_name)
                            ->where('task_id', $task_id)
                            ->where('status', '<>', $api_status)
                            ->update($updateOrderParam);
                        if (!$ors2) {
                            throw new Exception("重复处理逻辑，修改订单状态失败");
                        }

                        $is_repeat = true;

                    } else {
                        throw new Exception("订单已完成");
                    }

                } else {
                    throw new Exception("修改订单状态失败");
                }
            }

            // 先判断是否是order_before表中预扣款数据
            $before_rs = Db::table('order_before')
                ->where('task_id', $task_id)
                ->update([
                    'status' => $api_status == 1 ? 1 : 2,     // 状态，0预扣款，1成功扣款，2订单取消或过期等
                    'update_time' => time(),
                ]);
            if (!$before_rs) {
                throw new Exception("order_before表状态修改失败");
            }

            if ($api_status == 1) {  // 已完成

                // 如果是资源方八，需要更新号码池表数据为已删除
                if ($source_type == 8) {
                    $pool_phone = trim($phone, '+');
                    $pool_table_name = $this->getPoolTableName($product_id);
                    $pool_rs = Db::table($pool_table_name)
                        ->where('phone', $pool_phone)
                        ->where('status', 1)
                        ->update([
                            'status' => 2,
                            'update_time' => time(),
                        ]);

                    if (!$pool_rs) {
                        throw new Exception("import_pool表状态修改失败,api_status=>{$api_status}");
                    }
                }

                // 查询数据库中用户积分，并锁表处理
                $user = Db::table('user')->where('id', $user_id)->lock(true)->find();
                $old_integral = $user['integral'];

                if ($order_integral > 0) {

                    // Db中用户积分实际扣除
                    $new_integral = $old_integral - $order_integral;

                    // 如果是重复处理的订单，遇到订单积分不够的情况，直接退出
                    if ($is_repeat && $new_integral < 0) {
                        this_log("订单已完成重复处理，订单task_id：{$task_id}，用户积分不够，不处理", 'order_repeat');
                        throw new Exception("重复处理逻辑，用户积分不足");
                    }

                    // 1、积分扣除
                    $urs = Db::table('user')->where('id', $user_id)
                        ->update([
                            'integral' => $new_integral,
                            'update_time' => time(),
                        ]);
                    if (!$urs) {
                        throw new Exception("预处理逻辑，修改用户积分失败");
                    }

                    // 2、添加用户消费日志
                    $log_param = [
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
                    $lrs = Db::table('user_recharge')->insert($log_param);
                    if (!$lrs) {
                        throw new Exception("预处理逻辑，添加订单积分返还消费日志失败");
                    }

                    // 3、修改redis里面的积分和冻结积分
                    // 积分减
                    //$this->setRedisUserIntegral($user_id, $order_integral, 'DECRBY');
                    // 这里用户积分不用加减的方式，直接同步最新的数据库里面的积分数
                    $this->syncRedisUserIntegral($user_id, $new_integral);

                    // 如果是重复处理的情况，冻结积分不用减
                    if (!$is_repeat) {
                        // 为预防redis冻结积分出现问题，如果积分小于2000，则看是否直接查询数据库重置冻结积分
                        if ($new_integral < 2000 || $order_after_integral < 2000) {

                            // 从redis中获取
                            $freezing_integral = $this->getRedisUserFreezingIntegral($user_id);

                            // 冻结金额从order_before中获取
                            $db_freezing_integral = Db::table('order_before')
                                ->where('user_id', $user_id)
                                ->where('status', 0)
                                ->sum('freezing_integral');

                            // 如果数据库和redis里面的值相差大于500，则同步
                            if (abs($new_integral - $db_freezing_integral) <= ($order_integral * 3) || $new_integral < 0 || $freezing_integral < 0 || $new_integral < $freezing_integral || abs($new_integral - $freezing_integral) <= ($order_integral * 3) || $freezing_integral < $db_freezing_integral) {
                                this_log("订单已完成，直接同步冻结积分，user_id: {$user_id}, integral: {$new_integral}, new_freezing_integral: {$db_freezing_integral}, old_freezing_integral: {$freezing_integral}, order_after_integral: {$order_after_integral}", 'sync_integral');
                                // 直接同步数据库中最新值
                                $this->syncRedisUserFreezingIntegral($user_id, $db_freezing_integral);
                            } else {
                                // 冻结积分减
                                $this->setRedisUserFreezingIntegral($user_id, $order_integral, 'DECRBY');
                            }

                        } else {
                            // 冻结积分减
                            $this->setRedisUserFreezingIntegral($user_id, $order_integral, 'DECRBY');
                        }
                    }
                }

            } elseif ($api_status == 2 || $api_status == 3) {    // 过期、已取消

                // 如果是过期并且是资源方八
                if ($api_status == 2 && $source_type == 8) {
                    $pool_phone = trim($phone, '+');
                    $pool_table_name = $this->getPoolTableName($product_id);
                    $pool_data = Db::table($pool_table_name)->where('phone', $pool_phone)->find();

                    if ($pool_data) {
                        $used3 = $pool_data['used3'];
                        $new_status = $used3 ? 3 : 0;    // 状态，0未使用，1使用中，2已完成，3已删除
                        $pool_rs = Db::table($pool_table_name)
                            ->where('phone', $pool_phone)
                            ->where('status', 1)
                            ->update([
                                'status' => $new_status,
                                'update_time' => time(),
                            ]);

                        if (!$pool_rs) {
                            throw new Exception("import_pool表状态修改失败,api_status=>{$api_status}");
                        }
                    }
                }

                // 冻结积分减
                $this->setRedisUserFreezingIntegral($user_id, $order_integral, 'DECRBY');

            }

            // 4、同步redis数据
            // 优化，这里不查询数据库
            //$new_order = Db::table($table_name)->where('task_id', $task_id)->find();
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
            if ($is_repeat) {
                $new_order['return_integral'] = 0;
            }

            $this->syncRedisOrder($new_order);

            // 提交事务
            Db::commit();

            // 2023.12.19修改，防止回调超时，放到最后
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

                $cbrs = requestCurlPOST($callback, $cbParam);
            }

        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            this_log("订单逻辑处理，正在处理订单task_id：{$task_id}，api_status: {$api_status}, 接口报错：" . $e->getMessage(), 'api');

            // 返回错误信息
            if ($is_error_return) {
                return $e->getMessage();
            } else {
                return false;
            }

        } catch (\Throwable $throwable) {
            // 回滚事务
            Db::rollback();

            this_log("订单逻辑处理Throwable，正在处理订单task_id：{$task_id}，api_status: {$api_status}, 接口报错：" . $throwable->getMessage(), 'handleOrderThrowable');
            return false;
        }

        return true;
    }


    /**
     * 查询用户余额信息
     */
    public function getUserIntegral($user_id)
    {
        // 先从redis里面获取
        $user = $this->getRedisUserIntegral($user_id);

        // 如果两个积分是0，要初始化
        if (!$user['integral'] && !$user['freezing_integral']) {
            // 没有则查询数据库
            $user = $this->getDbUserIntegral($user_id);

            $temp_user = $this->getRedisUserIntegral($user_id);
            if (!$temp_user['integral'] && !$temp_user['freezing_integral']) {
                // 反写redis
                //$this->setRedisUserIntegral($user_id, $user['integral'], 'INCRBY');
                //$this->setRedisUserFreezingIntegral($user_id, $user['freezing_integral'], 'INCRBY');
                $this->syncRedisUserIntegral($user_id, $user['integral']);
                $this->syncRedisUserFreezingIntegral($user_id, $user['freezing_integral']);
            }
        }

        return $user;
    }


    /**
     * 从redis中取出用户积分、冻结积分
     */
    public function getRedisUserIntegral($user_id)
    {
        $redis = redis_inst();
        $user_integral_key = redis_kmap('user_integral_key', ['[USER_ID]' => $user_id]);
        $user_freezing_integral_key = redis_kmap('user_freezing_integral_key', ['[USER_ID]' => $user_id]);

        $integral = $redis->get($user_integral_key);
        $freezing_integral = $redis->get($user_freezing_integral_key);

        return [
            'integral' => $integral,
            'freezing_integral' => $freezing_integral,
        ];
    }


    /**
     * 从redis中取出冻结积分
     */
    public function getRedisUserFreezingIntegral($user_id)
    {
        $redis = redis_inst();
        $user_freezing_integral_key = redis_kmap('user_freezing_integral_key', ['[USER_ID]' => $user_id]);

        $freezing_integral = $redis->get($user_freezing_integral_key);

        return $freezing_integral;
    }


    /**
     * 从Db中查询用户最新的积分、冻结积分
     * @param $user_id
     */
    public function getDbUserIntegral($user_id)
    {
        // 查询数据库
        $user_integral = Db::table('user')->where('id', $user_id)->value('integral');

        // 冻结金额从order_before中获取
        $freezing_integral = Db::table('order_before')
            ->where('user_id', $user_id)
            ->where('status', 0)
            ->sum('freezing_integral');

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
    public function setRedisUserIntegral($user_id, $change_integral, $type)
    {
        $redis = redis_inst();
        $user_integral_key = redis_kmap('user_integral_key', ['[USER_ID]' => $user_id]);

        if ($type == 'INCRBY') {
            $new_integral = $redis->incrBy($user_integral_key, $change_integral);
        } else {
            $new_integral = $redis->decrBy($user_integral_key, $change_integral);
        }

        return $new_integral;
    }


    /**
     * 同步用户积分数
     * @param $user_id
     * @param $integral
     */
    public function syncRedisUserIntegral($user_id, $integral)
    {
        $redis = redis_inst();
        $user_integral_key = redis_kmap('user_integral_key', ['[USER_ID]' => $user_id]);

        $rs = $redis->set($user_integral_key, (int)$integral);

        return $rs;
    }


    /**
     * 设置用户冻结积分至redis
     * @param int $user_id 用户uid
     * @param int $change_integral 积分变动
     * @param string $type 类型，INCRBY 加，DECRBY 减
     */
    public function setRedisUserFreezingIntegral($user_id, $change_integral, $type)
    {
        $redis = redis_inst();
        $user_freezing_integral_key = redis_kmap('user_freezing_integral_key', ['[USER_ID]' => $user_id]);

        // 返回操作成功后的最新值
        if ($type == 'INCRBY') {
            $new_freezing_integral = $redis->incrBy($user_freezing_integral_key, $change_integral);
        } else {
            $new_freezing_integral = $redis->decrBy($user_freezing_integral_key, $change_integral);
        }

        return $new_freezing_integral;
    }


    /**
     * 同步用户冻结积分数
     * @param $user_id
     * @param $freezing_integral
     */
    public function syncRedisUserFreezingIntegral($user_id, $freezing_integral)
    {
        $redis = redis_inst();
        $user_freezing_integral_key = redis_kmap('user_freezing_integral_key', ['[USER_ID]' => $user_id]);

        $rs = $redis->set($user_freezing_integral_key, (int)$freezing_integral);

        return $rs;
    }


    /**
     * 针对提前拿号逻辑：渠道变化hash值
     */
    public function syncRedisChannelHash()
    {
        $redis = redis_inst();
        $channel_hash_key = redis_kmap('channel_hash_key');

        $rs = $redis->set($channel_hash_key, time());

        return $rs;
    }


    /**
     * 针对提前拿号逻辑：需要提前拿号的渠道配置数据
     */
    public function syncRedisBeforeChannelConfig()
    {
        $redis = redis_inst();
        $before_channel_config_key = redis_kmap('before_channel_config_key');

        $before_source_type = $this->getBeforeSourceType();
        $data = Db::table('channel_config')
            ->where('status', 1)
            ->where('source_type', 'in', $before_source_type)
            ->field('id, name, channel, secretkey, source_type, limit_pids, curl_ip')
            ->select()->toArray();

        // 查询配置的限制产品
        $channel_ids = array_column($data, 'id');
        if ($channel_ids) {
            $configData = Db::table('channel_config_limit')
                ->where('channel_id', 'in', $channel_ids)
                ->where('status', 1)
                ->group('channel_id')
                ->column('GROUP_CONCAT(product_id) as product_ids', 'channel_id');

            foreach ($data as &$datum) {
                $channel_id = $datum['id'];
                $datum['config_pids'] = $configData[$channel_id] ?? '';
            }
        }

        $json_data = $data ? json_encode($data) : null;
        $rs = $redis->set($before_channel_config_key, $json_data);

        return $rs;
    }


    /**
     * 针对提前拿号逻辑：渠道变化hash值
     */
    public function syncRedisThreadHash()
    {
        $redis = redis_inst();
        $thread_hash_key = redis_kmap('thread_hash_key');

        $rs = $redis->set($thread_hash_key, time());

        return $rs;
    }


    /**
     * 针对提前拿号逻辑：国家线程数配置
     */
    public function syncRedisCountryThread()
    {
        $redis = redis_inst();
        $country_thread_key = redis_kmap('country_thread_key');

        $data = Db::table('pool_config')
            ->where('status', 1)
            ->column('thread_num', 'country_code');

        $json_data = $data ? json_encode($data) : null;
        $rs = $redis->set($country_thread_key, $json_data);

        return $rs;
    }


    /**
     * 针对提前拿号逻辑：渠道变化hash值
     */
    public function syncRedisCountryHash($machine_id)
    {
        $redis = redis_inst();
        $country_hash_key = redis_kmap('country_hash_key', ['[MACHINE_ID]' => $machine_id]);

        $rs = $redis->set($country_hash_key, time());

        return $rs;
    }


    /**
     * 针对提前拿号逻辑：国家线程数配置
     */
    public function syncRedisCountryMachine($machine_id, $source_type)
    {
        $redis = redis_inst();
        $country_machine_key = redis_kmap('country_machine_key', [
            '[MACHINE_ID]' => $machine_id,
            '[SOURCE_TYPE]' => $source_type,
        ]);

        $data = Db::table('source_country_machine')
            ->where('source_type', $source_type)
            ->where('machine_id', $machine_id)
            ->find();

        $status = $data['status'] ?? 0;

        if ($status == 1) {
            // 只有生效才写入数据，否则删除
            $country = $data['country'] ?? '';
            $rs = $redis->set($country_machine_key, $country);
        } else {
            $rs = $redis->del($country_machine_key);
        }

        return $rs;
    }


    /**
     * 针对提前拿号逻辑：是否启用提前拿号逻辑
     */
    public function syncRedisPoolSwitch($config_value)
    {
        $redis = redis_inst();
        $pool_switch_key = redis_kmap('pool_switch_key');

        $rs = $redis->set($pool_switch_key, $config_value);

        return $rs;
    }


    /**
     * 针对提前拿号逻辑：队列池限制数量
     */
    public function syncRedisPoolLimit($redis_key, $config_value)
    {
        $redis = redis_inst();
        $pool_switch_key = redis_kmap($redis_key);

        $rs = $redis->set($pool_switch_key, $config_value);

        return $rs;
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
     * 针对提前拿号逻辑：白名单配置
     */
    public function syncRedisWhiteUser($config_value)
    {
        $redis = redis_inst();
        $pool_switch_key = redis_kmap('white_user_key');

        $rs = $redis->set($pool_switch_key, $config_value);

        return $rs;
    }

}



