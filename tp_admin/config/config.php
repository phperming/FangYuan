<?php
// +----------------------------------------------------------------------
// | ThinkPHP [ WE CAN DO IT JUST THINK IT ]
// +----------------------------------------------------------------------
// | Copyright (c) 2006-2016 http://thinkphp.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: yunwuxin <448901948@qq.com>
// +----------------------------------------------------------------------

use think\Config;

return [

    // redis配置
    'REDIS_DB' => [
        'host' => '127.0.0.1',
        'port' => '22379',
        'password' => 'Asd@123456',
    ],


    // JWT生成token的key
    'JWT_KEY' => 'sms_user_token',


    // 接口配置，和前端联调的鉴权配置等
    'INTERFACE_CONFIG' => [
        // 白名单，只有白名单里面的用户可以调用接口
        // 格式 appKey（用户标识） => security（秘钥）
        'appKeyConfig' => [
            'j7MzOjuOUGiHQfSL' => 'dA2lPKvbdWQ3qk7VwaFbLK8q0453pBRTqzq5TEi4HuHaiXDSlwoMOdjxFdYDfYh4',
        ],
        //TODO 签名有效期，秒，默认60秒，0表示不过期
        'validity' => 60,
    ],


    // 全局参数配置，对应sys_config表的配置，根据对应的key去sys_config表中找具体的参数值
    'SYS_CONFIG' => [
        // 转换费率
        'exchangeRate' => 'exchangeRate',
        // 是否开启提前拿号
        'smsWsSwitch' => 'smsWsSwitch',
    ],


    // 提前获取手机号码池相关配置
    'PHONE_POOL_CONFIG' => [
        // 触发条件，调用满足50次
        'trigger_count' => 50,
        // 每个产品-渠道对应的号码池大小
        'pool_count' => 10,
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

        // 记录脚本超时次数
        // [DATE] : 日期 Ymd
        // 类型：string
        'crontab_timeout_num_key' => 'sms:crontab_timeout_num:[DATE]',

        // 针对提前拿号逻辑：渠道变化hash值
        // 类型：string，记录变化时间戳
        'channel_hash_key' => 'channel_hash',

        // 针对提前拿号逻辑：国家线程数变化hash值
        // 类型：string，记录变化时间戳
        'thread_hash_key' => 'thread_hash',

        // 针对提前拿号逻辑：渠道支持的国家变化hash值
        // 类型：string，记录变化时间戳
        // [MACHINE_ID]: 机器ID
        'country_hash_key' => 'country_hash_[MACHINE_ID]',

        // 针对提前拿号逻辑：需要提前拿号的渠道配置数据
        // 类型: string
        'before_channel_config_key' => 'before_channel_config',

        // 针对提前拿号逻辑：国家线程数配置
        // 类型：string   json串：国家 => 线程数
        'country_thread_key' => 'country_thread',

        // 针对提前拿号逻辑：机器支持的资源方国家配置
        // 类型：string   国家用逗号隔开
        // [MACHINE_ID]: 机器ID
        // [SOURCE_TYPE]: 资源方ID
        'country_machine_key' => 'country_[MACHINE_ID]_[SOURCE_TYPE]',

        // 针对提前拿号逻辑：机器是否存活
        // 类型：string   时间戳
        // [MACHINE_ID]: 机器ID
        'alive_key' => 'alive_[MACHINE_ID]',

        // 提前拿号逻辑：是否启用提前拿号逻辑
        // 类型：string  0提前拿号，1转发拿号
        'pool_switch_key' => 'sms_ws_switch',

        // 针对提前拿号逻辑：机器是否停止拿号
        // 类型：string   时间戳
        // [MACHINE_ID]: 机器ID
        'alive_phone_key' => 'alive_phone_[MACHINE_ID]',

        // 提前拿号逻辑：混合队列池最大限制数
        // 类型：string
        'country_aa_limit_key' => 'country_AA_limit',

        // 提前拿号逻辑：其他队列池最大限制数
        // 类型：string
        'country_other_limit_key' => 'country_OTHER_limit',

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

        // 非官方手机号上报存储队列
        // [COUNTRY_CODE]：国家编码，如IN
        // 类型：list  json数据 {"source_task_id" => "source_task_id", "phone" => "phone", "channel_id" => "channel_id", "time" => "time", "old_task_id" => "old_task_id", "source_type" => "source_type", "table_name" => "table_name"}
        'unofficial_pool_key' => 'sms:unofficial_pool:[COUNTRY_CODE]',


    ],

];
