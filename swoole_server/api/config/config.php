<?php


return [

    // redis配置
    'REDIS_DB' => [
        'host' => '127.0.0.1',
        'port' => '22379',
        'password' => 'Asd@123456',
        'pool_size' => 800,     // 连接池大小，不设置默认是64，经测试不宜设置太大，1000以上相同请求响应时间多三四倍
    ],


    // Db配置
    'DB' => [
        // 数据库类型
        'type'            => 'mysql',
        // 服务器地址
        'hostname'        => '127.0.0.1',
        // 数据库名
        'database'        => 'sms_api',
        // 用户名
        'username'        => 'root',
        // 密码
        'password'        => 'Asd@123456',
        // 端口
        'hostport'        => '18306',
        // 数据库编码默认采用utf8
        'charset'         => 'utf8mb4',
        // 连接池大小，不设置默认是64
        'pool_size'       => 100,
    ],



    /**
     * --------------------------------------------------------------------------
     * 以下是Redis缓存键的配置, []包括的内容要进行替换使用
     * --------------------------------------------------------------------------
     */
    'redis_kmap' => [

        // 渠道配置，全部渠道的json串
        // 类型: string
        'channel_config_key' => 'sms:channel_config',

        // 渠道映射配置
        // [CHANNEL_ID] : 渠道ID
        // 类型: string
        'channel_map_key' => 'sms:channel_map:[CHANNEL_ID]',

        // 用户数据
        // [USER_ID] : 用户user_id
        // 类型：string
        'user_key' => 'sms:user:[USER_ID]',

        // 用户产品价格配置
        // [USER_ID] : 用户user_id
        // 类型：string
        'user_products_price_key' => 'sms:user_products_price:[USER_ID]',

        // 用户产品价格配置
        // [USER_ID] : 用户user_id
        // [PRODUCT_ID] : 产品ID
        // 类型：string
        'user_products_key' => 'sms:user_products:[USER_ID]:[PRODUCT_ID]',

        // 国家信息，全部国家的json串
        // 类型：string
        'country_key' => 'sms:country',

        // 用户订单
        // [TASK_ID] ：订单ID
        // 类型：string
        // 过期时间：12小时
        'user_order_key' => 'sms:user_order:[TASK_ID]',

        // 用户下单接口调用次数，用于渠道轮询
        // [USER_ID]：用户user_id
        // 类型：string
        'user_channel_count_key' => 'sms:user_channel_count:[USER_ID]',

        // 用户一分钟内调用获取手机号接口次数，针对没传国家的调用才算有效次数
        // [USER_ID]：用户user_id
        // [PRODUCT_ID]：产品id
        // 类型：string
        'user_call_order_count_key' => 'sms:user_call_order_count:[USER_ID]:[PRODUCT_ID]',

        // 提前获取的手机号码池
        // [PRODUCT_ID]：产品id
        // [CHANNEL_ID]：渠道id
        // 类型：list
        'phone_pool_key' => 'sms:phone_pool:[PRODUCT_ID]:[CHANNEL_ID]',

        // 获取手机号成功率
        // [PRODUCT_ID]：产品id
        // [CHANNEL_ID]：渠道id
        // 类型：string
        'phone_success_key' => 'sms:phone_success:[PRODUCT_ID]:[CHANNEL_ID]',

        // 存储用户积分
        // [USER_ID]：用户user_id
        // 类型：string
        'user_integral_key' => 'sms:user_integral:[USER_ID]',

        // 存储用户冻结积分
        // [USER_ID]：用户user_id
        // 类型：string
        'user_freezing_integral_key' => 'sms:user_freezing_integral:[USER_ID]',

        // 存储用户、产品、渠道、国家每天的请求数
        // [PERIOD]：统计周期，如：20231129
        // [USER_ID]：用户user_id
        // [PRODUCT_ID]：产品ID
        // [CHANNEL_ID]：渠道ID
        // [COUNTRY_CODE]：国家编码，混合用AA
        'user_request_num_key' => 'sms:user_request_num:[PERIOD]:[USER_ID]:[PRODUCT_ID]:[CHANNEL_ID]:[COUNTRY_CODE]',

        // 存储用户、产品、渠道、国家每天的异常请求数
        // [PERIOD]：统计周期，如：20231129
        // [USER_ID]：用户user_id
        // [PRODUCT_ID]：产品ID
        // [CHANNEL_ID]：渠道ID
        // [COUNTRY_CODE]：国家编码，混合用AA
        'user_request_error_num_key' => 'sms:user_request_error_num:[PERIOD]:[USER_ID]:[PRODUCT_ID]:[CHANNEL_ID]:[COUNTRY_CODE]',

        // 存储产品、渠道每小时的请求数
        // [PERIOD]：统计周期，如：2024121617
        // [PRODUCT_ID]：产品ID
        // [CHANNEL_ID]：渠道ID
        'hour_request_num_key' => 'sms:hour_request_num:[PERIOD]:[PRODUCT_ID]:[CHANNEL_ID]',

        // 存储产品、渠道每小时的异常请求数
        // [PERIOD]：统计周期，如：2024121617
        // [PRODUCT_ID]：产品ID
        // [CHANNEL_ID]：渠道ID
        'hour_request_error_num_key' => 'sms:hour_request_error_num:[PERIOD]:[PRODUCT_ID]:[CHANNEL_ID]',

        // viv特定国家号码存储
        // [PRODUCT_ID]：产品id
        // [COUNTRY_CODE]：国家编码
        // 类型：list  json数据 {"p" => "phone", "t" => "source_task_id", "c" => "channel_id", "s" => "source_type"}
        'viv_phone_pool_key' => 'sms:viv_phone_pool:[PRODUCT_ID]:[COUNTRY_CODE]',

        // 提前拿号逻辑，存储手机号信息
        // [COUNTRY_CODE]：国家编码，如IN
        // [PRODUCT_ID]：产品id
        // [SOURCE_TYPE]：资源方ID
        // 类型：list  json数据 {"task_id" => "task_id", "phone" => "phone", "channel_id" => "channel_id", "time" => "time"}
        'pool_key' => 'sms:pool:[COUNTRY_CODE]:[PRODUCT_ID]:[SOURCE_TYPE]',

        // 提前拿号逻辑，针对不传国家的用户，轮询次数
        // 类型：string
        'country_random_key' => 'sms:country_random_num',

        // 提前资源方十二拿号逻辑，针对不传国家的用户，轮询次数
        // 类型：string
        'country_random_12_key' => 'sms:country_random_12_num',

        // 提前拿号逻辑：是否启用提前拿号逻辑
        // 类型：string  0提前拿号，1转发拿号
        'pool_switch_key' => 'sms_ws_switch',

        // 用户拿号限制，存储用户产品每天可拿号剩余数量
        // 类型：string
        // [USER_ID]：用户user_id
        // [PRODUCT_ID]：产品id
        // [DATE]：日期，Ymd格式，24小时过期
        'user_product_limit_key' => 'sms:product_limit:[USER_ID]:[PRODUCT_ID]:[DATE]',

        // 针对渠道项目数量限制，存储渠道产品每天拿号数量
        // 类型：string
        // [CHANNEL_ID]：渠道ID
        // [PRODUCT_ID]：产品id
        // [DATE]：日期，Ymd格式，24小时过期
        'channel_product_limit_key' => 'sms:channel_limit:[CHANNEL_ID]:[PRODUCT_ID]:[DATE]',

        // 提前拿号逻辑：存储用户每秒最多可拿号码数
        // [USER_ID]：用户user_id
        // 类型：string
        'user_limit_num_key' => 'sms:user_limit_num:[USER_ID]',

        // 提前拿号逻辑：存储白名单配置
        // 类型：string
        'white_user_key' => 'sms_ws_white_user',

    ],

];
