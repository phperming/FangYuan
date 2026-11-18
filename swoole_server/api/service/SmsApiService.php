<?php

namespace api\service;


use api\common;
use api\service\sourceApi\Api;
use api\service\sourceApi\ApiEight;
use api\service\sourceApi\ApiEighteen;
use api\service\sourceApi\ApiEleven;
use api\service\sourceApi\ApiFive;
use api\service\sourceApi\ApiFiveteen;
use api\service\sourceApi\ApiFour;
use api\service\sourceApi\ApiFourteen;
use api\service\sourceApi\ApiNine;
use api\service\sourceApi\ApiSeven;
use api\service\sourceApi\ApiSeventeen;
use api\service\sourceApi\ApiSix;
use api\service\sourceApi\ApiSixteen;
use api\service\sourceApi\ApiTen;
use api\service\sourceApi\ApiThirteen;
use api\service\sourceApi\ApiThree;
use api\service\sourceApi\ApiTwelve;
use api\service\sourceApi\ApiTwo;
use PDO;
use Exception;
use Swoole\Database\PDOPool;
use Swoole\Database\RedisPool;
use Swoole\Table;

require_once(dirname(__FILE__) . '/BaseService.php');
require_once(dirname(__DIR__) . '/common.php');
require_once(dirname(__DIR__) . '/service/sourceApi/Api.php');
require_once(dirname(__DIR__) . '/service/sourceApi/ApiTwo.php');
require_once(dirname(__DIR__) . '/service/sourceApi/ApiThree.php');
require_once(dirname(__DIR__) . '/service/sourceApi/ApiFour.php');
require_once(dirname(__DIR__) . '/service/sourceApi/ApiFive.php');
require_once(dirname(__DIR__) . '/service/sourceApi/ApiSix.php');
require_once(dirname(__DIR__) . '/service/sourceApi/ApiSeven.php');
require_once(dirname(__DIR__) . '/service/sourceApi/ApiEight.php');
require_once(dirname(__DIR__) . '/service/Db.php');


/**
 * 对外API
 */
class SmsApiService extends BaseService
{


    /**
     * 下单接口（获取手机号）
     * @param $param
     */
    public function order($param, PDOPool $dbPool, RedisPool $redisPool, Table $table, Table $channelTable, $is_mark = 0)
    {
      //  return common::returnApiJson(2003);
        // 参数校验
        if (!isset($param['product_id']) || !$param['product_id'] || !is_numeric($param['product_id'])) {
            return common::returnApiJson(1010, 'pid 必传且为数字');
        }
        if (isset($param['callback']) && $param['callback']) {
            if (filter_var($param['callback'], FILTER_VALIDATE_URL) === false) {
                return common::returnApiJson(1010, 'callback 请输入有效url');
            }
        }

        $uid = $param['clientId'];
        $product_id = $param['product_id'];
        $country_code = isset($param['country']) && $param['country'] ? trim($param['country']) : '';
        $callback = isset($param['callback']) ? urldecode($param['callback']) : '';

        // 2024.6.28 国家强制大写
        if ($country_code) {
            $country_code = strtoupper($country_code);
        }

        // 2024.1.4 产品2的数据，如果国家是印度，则直接退出
        if ($product_id == 2 && $country_code == 'IN') {
            return common::returnApiJson(2003);          // 未匹配到满足条件的号码
        }
        // 产品5的数据，如果国家是印度，则直接退出
        if ($product_id == 5 && $country_code == 'IN') {
            return common::returnApiJson(2003);          // 未匹配到满足条件的号码
        }
        // 产品1、产品4的数据，强制国家为印度
        if ($product_id == 1 || $product_id == 4) {
            $country_code = 'IN';
        }

        // 如果用户传了AA，则置为空
        if ($country_code == 'AA') {
            $country_code = '';
        }

        // 查询该用户是否配置产品价格
        $productInfo = $this->getRedisUserProductsPriceOne($uid, $product_id, $redisPool, $dbPool, $channelTable);
        if (!$productInfo) {
            return common::returnApiJson(1011);     // 产品价格未配置
        }

        // 配置渠道，逗号隔开
        $channel_ids = $productInfo['channel_ids'];
        $enable_channel_ids = $channel_ids ? explode(',', $channel_ids) : [];

        $channel_num = count($enable_channel_ids);
        if ($channel_num <= 0) {
            return common::returnApiJson(1013);    // 渠道未配置
        }

        // 价格
        $price = $productInfo['price'];
        // 对应API方的pid
        $api_pid = $productInfo['api_pid'];
        // 拿号数量限制，针对用户项目每天可拿号数量，默认0不限制
        $max_limit = $productInfo['max_limit'] ?? 0;
        // 渠道权重配置，存储每个渠道对应的权重，格式：渠道ID-权重,渠道ID-权重
        $cw_map = $productInfo['cw_map'] ?? '';
        // 国家权重配置，格式：国家编码-权重,国家编码-权重
        $nw_cfg = $productInfo['nw_cfg'] ?? '';
        // 渠道国家配置，json格式：渠道ID => 国家编码, {"1,2":"US,TH","3":"AA"}
	$chn_cfg = $productInfo['chn_cfg'] ?? '';

	//国家价格配置
        $country_price = $productInfo['country_price'][$country_code] ?? '';
        if ($country_price) {
            $price = $country_price;
        }

        // 2024.1.17 如果用户快没钱了，则先查询余额
        if ($is_mark) {
            // 为尽量减少并发，加锁
            $is_mark_lock_key = "user_is_mark_trigger_{$uid}";

            // 连接池获取一个redis实例
            $redis = $redisPool->get();

            // 2024-11-14 加锁替换成原子性操作
            $is_mark_lock = $redis->set($is_mark_lock_key, 1, ['nx', 'ex' => 5]);
            //$is_mark_lock = $redis->setnx($is_mark_lock_key, 1);
            if (!$is_mark_lock) {
                // 以防万一，可能存在锁没释放，按概率加过期时间
                $l_k = rand(0, 100);
                if ($l_k < 5) {
                    $l_ttl = $redis->ttl($is_mark_lock_key);
                    if ($l_ttl == -1) {
                        $redis->expire($is_mark_lock_key, 5);
                    }
                }

                // redis实例返还连接池
                $redisPool->put($redis);
                //common::this_log("触发没钱加锁机制：uid: {$uid}", 'user_mark');
                // 如果存在锁直接提示用户余额不足
                return common::returnApiJson(2003);          // 未匹配到满足条件的号码
            }
            //$redis->setex($is_mark_lock_key, 5, 2);

            // 查询用户余额
            $markUser = $this->getUserIntegral($uid, $redisPool, $dbPool);
            $mark_old_integral = $markUser['integral'] ?? 0;
            $mark_old_freezing_integral = $markUser['freezing_integral'] ?? 0;

            // 判断余额是否足够，需要先减去冻结积分，再减去订单积分
            $mark_is_enough = $mark_old_integral - $mark_old_freezing_integral - $price;
            if ($mark_old_integral < $price) {
                // 余额不足需要更新用户标识，这里需要等用户表中余额字段没钱才更新
                $this->syncRedisUser($uid, $redisPool, $channelTable, $dbPool, 1);
                // redis实例返还连接池
                $redisPool->put($redis);
                return common::returnApiJson(1014);          // 用户余额不足
            }
            if ($mark_is_enough < 0) {
                // redis实例返还连接池
                $redisPool->put($redis);
                //common::this_log("触发没钱余额不足：uid: {$uid}", 'user_mark');
                // 如果存在锁直接提示用户余额不足
                return common::returnApiJson(2003);          // 未匹配到满足条件的号码
            }

            $redis->del($is_mark_lock_key);
            // redis实例返还连接池
            $redisPool->put($redis);
        }

        // 2024.1.23 针对客户项目数量限制
        if ($max_limit > 0) {
            // 开启限制
            $remain_num = $this->getNumProductLimit($uid, $product_id, $redisPool);
            if ($remain_num < 1) {
                common::this_log("项目数量限制：uid: {$uid}, product_id: {$product_id}, remain_num: {$remain_num}", 'product_limit');
                return common::returnApiJson(2003);          // 未匹配到满足条件的号码
            }
        }

        // 2024.12.20 国家权重配置
        if ($nw_cfg) {
            // 组装成map数据
            $nw_cfg_map = $this->getDataMap($nw_cfg);

            // 通过权重
            $pass_weight = 100;
            // 不管用户有没有传国家, 只要配置了 ALL, 说明要所有请求都过滤
            $pass_weight = isset($nw_cfg_map['ALL']) ? $nw_cfg_map['ALL'] : $pass_weight;

            // 再判断用户有没有传国家
            if ($country_code) {
                $pass_weight = isset($nw_cfg_map[$country_code]) ? $nw_cfg_map[$country_code] : $pass_weight;
            } else {
                $pass_weight = isset($nw_cfg_map['AA']) ? $nw_cfg_map['AA'] : $pass_weight;
            }

            if ($pass_weight < 100) {
                // 说明配置了限制，说明：配置0也算，0表示不能通过
                $w_mark = mt_rand(1, 100);
                if ($w_mark > $pass_weight) {
                    common::this_log("国家权重限制：uid: {$uid}, product_id: {$product_id}, country_code: {$country_code}, weight: {$pass_weight}", 'country_weight');
                    return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                }
            }
        }

        // 2024.12.20 渠道权重配置
        if ($cw_map) {   // 按照配置的新比例
            // 组装成map数据
            $cw_arr_map = $this->getDataMap($cw_map);
            $next_channel_id = $this->chooseChannel($cw_arr_map);
        } else {   // 没有配置则走老逻辑，随机
            // 2023.10.13 轮询随机
            if ($channel_num == 1) {
                $mark = 0;
            } else {
                $mark = rand(1, $channel_num) - 1;
            }
            $next_channel_id = $enable_channel_ids[$mark] ?? $enable_channel_ids[0];
        }

        $phone = '';
        $release_task_id = '';       // 要释放的任务ID
        $is_redis_success = false;   // redis冻结积分是否加成功
        $poolArr = [];               // 针对提前拿号逻辑，拿到的数据
        $country_push_pool = '';     // 针对提前拿号逻辑，取得的国家
        $is_channel_config_limit = 0;       // 针对渠道项目数量限制，当前产品是否配置限制

        $is_pool_handle = false;     // 是否走号码池拿好逻辑，默认不是
        $next_channel_config = [];   // 定义空变量，如果catch释放手机号不报错

        // 记录用户请求次数
        $this->incrRequestNum($uid, $product_id, $next_channel_id, $country_code, $redisPool, $table);

        // 不走连接池逻辑
        if (!$is_pool_handle) {
            // 根据渠道ID查询渠道信息
            $next_channel_config = $this->getRedisChannelByChannelId($redisPool, $dbPool, $next_channel_id, $channelTable);
            if (!$next_channel_config) {
                // 统计异常请求数
                $this->incrErrorRequestNum($uid, $product_id, $next_channel_id, $country_code, $redisPool, $table);
                return common::returnApiJson(1013);    // 渠道未配置
            }

            // 渠道不可用
            if ($next_channel_config['status'] != 1) {
                // 统计异常请求数
                $this->incrErrorRequestNum($uid, $product_id, $next_channel_id, $country_code, $redisPool, $table);
                return common::returnApiJson(2003);          // 未匹配到满足条件的号码
            }

            // 2024.1.24新增逻辑：针对渠道项目数量限制
            $limit_pids = $next_channel_config['limit_pids'] ?? '';       // 已经限制拿号的产品，多个用逗号隔开
            $config_pids = $next_channel_config['config_pids'] ?? '';     // 配置的需要限号的产品
            $limit_pid_arr = $limit_pids ? explode(',', $limit_pids) : [];
            $config_pid_arr = $config_pids ? explode(',', $config_pids) : [];

            // 2025.3.25 请求通过率，按比例丢弃掉部分请求
            $req_rate = isset($next_channel_config['req_rate']) && $next_channel_config['req_rate'] ? $next_channel_config['req_rate'] : 100;
            if ($req_rate < 100) {
                $drop_mark = rand(0, 100);
                if ($drop_mark >= $req_rate) {
                    return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                }
            }

            // 2024.12.26 新增逻辑：针对渠道国家限制
            $chn = $next_channel_config['chn'] ?? '';
            if ($chn) {
                $chn_arr = explode(',', $chn);
                if ($country_code) {
                    if (in_array($country_code, $chn_arr)) {
                        common::this_log("渠道国家限制：uid: {$uid}, country_code: {$country_code}, channel_id: {$next_channel_id}", 'channel_country_limit');
                        return common::returnApiJson(2003);
                    }
                } else {
                    // 没传国家，用AA
                    if (in_array("AA", $chn_arr)) {
                        common::this_log("渠道国家限制：uid: {$uid}, country_code: AA, channel_id: {$next_channel_id}", 'channel_country_limit');
                        return common::returnApiJson(2003);
                    }
                }
            }

            // 针对用户产品渠道国家限制
            if ($chn_cfg) {
                // {"33,34":"US,TH"}
                $chn_cfg_arr = $chn_cfg ? json_decode($chn_cfg, true) : [];

                $chn_map = [];
                foreach ($chn_cfg_arr as $ck => $cv) {
                    $ck_arr = explode(',', $ck);
                    foreach ($ck_arr as $t_ck) {
                        $chn_map[$t_ck] = explode(',', $cv);
                    }
                }

                // 判断是否配置这个渠道的数据
                $channel_country_limit = $chn_map[$next_channel_id] ?? [];

                if ($channel_country_limit) {
                    if ($country_code) {
                        if (in_array($country_code, $channel_country_limit)) {
                            common::this_log("用户渠道国家限制：uid: {$uid}, product_id: {$product_id}, country_code: {$country_code}, channel_id: {$next_channel_id}", 'user_channel_country_limit');
                            return common::returnApiJson(2003);
                        }
                    } else {
                        // 没传国家，用AA
                        if (in_array("AA", $channel_country_limit)) {
                            common::this_log("用户渠道国家限制：uid: {$uid}, product_id: {$product_id}, country_code: AA, channel_id: {$next_channel_id}", 'user_channel_country_limit');
                            return common::returnApiJson(2003);
                        }
                    }
                }
            }

            // API调用的秘钥配置
            $api_channel = $next_channel_config['channel'];
            $api_secretkey = $next_channel_config['secretkey'];
            // 渠道来源
            $source_type = $next_channel_config['source_type'];
            // 出口IP
            $curl_ip = $next_channel_config['curl_ip'] ?? '';
            // 国家价格配置
            $cp = $next_channel_config['cp'] ?? '';
            $cp = $cp ? json_decode($cp, true) : [];
            // 渠道名称
            $channel_name = $next_channel_config['name'] ?? '';
            // 2024.9.6 逻辑，如果渠道中包含"转发"两个字的就不要提前拿号
            $is_zhuanfa = false;
            if (strpos($channel_name, "转发") !== false) {
                $is_zhuanfa = true;
            }

            // 2024.1.5逻辑：提前拿号逻辑，针对ws产品
            // 暂时没有提前拿号资源方，这里先写 999
            if (!$is_zhuanfa && (in_array($product_id, [1, 2]) && in_array($source_type, [999]))) {

                // 获取开关，0：需要提前拿号，1：同时运行，2：转发拿号
                $is_switch = $this->getPoolSwitch($redisPool, $channelTable);
                $white_user_ids_arr = [];
                if ($is_switch == 1) {   // 只有同时运行时才需要查询白名单
                    // 查询是否配置白名单：如果没有设置白名单，则说明全部可以提前拿号；如果设置了白名单，则说明只有指定用户才能提前拿号
                    $white_user_ids = $this->getWhiteUser($redisPool);
                    $white_user_ids_arr = $white_user_ids ? explode(',', $white_user_ids) : [];
                }
                if ($is_switch < 2 && (!$white_user_ids_arr || ($white_user_ids_arr && in_array($uid, $white_user_ids_arr)))) {

                    if ($is_switch == 0 && $source_type != 7) {
                        // 2024.1.9 新增逻辑：限制每个用户每秒最多拿10个号码，资源方七不限制
                        $before_limit_num = $this->getBeforeLimitNum($uid, $redisPool);
                        if ($before_limit_num > 10) {
                            common::this_log("before_limit_num：uid: {$uid}, num: {$before_limit_num}", 'ws_pool_limit');
                            return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                        }
                    }

                    if (!$country_code) {
                        // 随机一个国家
                        $country_code_pool = $this->getPoolRandomCountry($redisPool, $source_type);
                        $log_user_country = 0;
                    } else {
                        $country_code_pool = $country_code;
                        $log_user_country = 1;
                    }

                    $is_aa_phone = 0;     // 标识是否是从AA中获取的数据
                    $n = 0;
                    // 如果拿到号码又超时, 最多循环20次拿号码
                    while (!$poolArr && $n <= 20) {

                        // 循环加1
                        $n++;

                        // 获取一个手机号
                        $poolArr = $this->getPoolData($country_code_pool, $source_type, $redisPool, $product_id);
                        if ($poolArr) {
                            $country_push_pool = $country_code_pool;
                        }

                        // 为减少请求量，按30%的概率通过再次查询一次AA
                        $s = rand(1, 100);
                        // 如果用户没传国家，并且轮询国家也没获取到手机号，则从AA中取数据
                        // 2024.8.16 风控，用户都会传国家，这里不按概率，全部通过
                        if (!$country_code && !$poolArr) {
                            $poolArr = $this->getPoolData('AA', $source_type, $redisPool, $product_id);
                            if ($poolArr) {
                                $country_push_pool = 'AA';
                                $is_aa_phone = 1;
                            }
                        }

                        if ($poolArr) {

                            // 成功从连接池中拿到数据
                            $is_pool_handle = true;

                            $phone = $poolArr['phone'];
                            $source_task_id = $poolArr['task_id'];
                            $next_channel_id = $poolArr['channel_id'];
                            // 是否配置了数量限制
                            $is_channel_config_limit = $poolArr['isLimit'] ?? 0;

                            // 判断时间
                            $p_time = $poolArr['time'] ?? 0;
                            $sub_time = time() - $p_time;

                            $release_task_id = $source_task_id;

                            // 同步每分钟拿号数量以及延迟时间
                            $this->syncDelayed($sub_time, $redisPool);

                            // 打印日志
                            common::this_log("before_pool_{$n}：uid: {$uid}, channel_id: {$next_channel_id}, source_task_id: {$source_task_id}, source_type: {$source_type}, country_code: {$country_code_pool}, log_user_country: {$log_user_country}, is_aa_phone: {$is_aa_phone}, sub_time: {$sub_time}, product_id: {$product_id}", 'ws_pool');

                            // 如果大于6分钟的数据，直接舍弃
                            if ($sub_time >= 360) {
                                common::this_log("before_pool_{$n}_fail：uid: {$uid}, channel_id: {$next_channel_id}, source_task_id: {$source_task_id}, source_type: {$source_type}, country_code: {$country_code_pool}, log_user_country: {$log_user_country}, is_aa_phone: {$is_aa_phone}, sub_time: {$sub_time}, product_id: {$product_id}", 'ws_pool_timeout');

                                // 赋值为空，重新拿
                                $poolArr = [];
                                $phone = '';
                                //return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                            } else {

                                if ($is_switch == 0 && $source_type != 7) {
                                    // 拿到号码加1
                                    $new_limit_num = $this->setBeforeLimitNum($uid, 'incrBy', $redisPool);
                                    if ($new_limit_num > 10) {
                                        // 如果大于10个了，要放回去
                                        $pushRet = $this->pushPoolData($poolArr, $country_push_pool, $source_type, $redisPool, false, $product_id);
                                        common::this_log("before_limit_num：uid: {$uid}, new_limit_num: {$new_limit_num}, pushResult: {$pushRet}", 'ws_pool_limit_push');

                                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                                    }
                                }
                            }

                        } else {

                            if ($is_switch == 0) {

                                //if ($source_type != 7) {
                                //    // 如果没有拿到手机号，则需要减1
                                //    $this->setBeforeLimitNum($uid, 'decrBy', $redisPool);
                                //}

                                // 没有拿到手机号直接退出
                                return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                            }

                            // 没拿到号码要退出
                            break;
                        }
                    }
                }
            }

            // 不走提前拿号逻辑的走转发逻辑
            if (!$is_pool_handle) {

                // 2024.1.24新增逻辑：针对渠道项目数量限制
                if (in_array($product_id, $limit_pid_arr)) {
                    common::this_log("渠道项目限制：uid: {$uid}, product_id: {$product_id}, channel_id: {$next_channel_id}", 'channel_limit');
                    return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                }
                if (in_array($product_id, $config_pid_arr)) {
                    $is_channel_config_limit = 1;
                }

                // 调用API order接口
                $apiChannel = [
                    'channel' => $api_channel,
                    'secretkey' => $api_secretkey,
                    'curl_ip' => $curl_ip,
                ];

                // 判断渠道来源
                if ($source_type == 1) {

                    // 2024.3.22 资源方一直接返回
                    //return common::returnApiJson(2003);

                    // 资源方一
                    if (!$api_pid) {
                        return common::returnApiJson(1022);    // 产品不存在
                    }
                    $apiParam = [
                        'pid' => $api_pid,
                    ];
                    if ($country_code) {
                        $apiParam['country'] = $country_code;
                    }
                    $api = new Api();
                    $apiResult = $api->order($apiParam, $apiChannel);
                    $code = $apiResult['code'] ?? -1;
                    if (!in_array($code, [0, 2003])) {
                        // 统计异常请求数
                        $this->incrErrorRequestNum($uid, $product_id, $next_channel_id, $country_code, $redisPool, $table);
                    }
                    if ($code != 0) {
                        $msg = $apiResult['msg'] ?? -1;
                        // TODO 日志，线上注释
                        //common::this_api("调用资源方一获取手机号(order)接口报错：code => {$code}, msg => {$msg}, apiChannel: " . json_encode($apiChannel) . " apiParam: " . json_encode($apiParam) . " apiResult: " . json_encode($apiResult));
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }

                    $source_task_id = $apiResult['taskid'];
                    $phone = $apiResult['phone'];

                    if (!$source_task_id || !$phone) {
                        return common::returnApiJson(2003);
                    }
                    if (strpos($phone, '+') === false) {    // 手动加上+号
                        $phone = '+' . $phone;
                    }

                    $release_task_id = $source_task_id;

                } elseif ($source_type == 2) {    // 资源方二

                    $p2 = $productInfo['p2'] ?? '';
                    if (!$p2) {
                        return common::returnApiJson(1022);    // 产品不存在
                    }
                    $apiParam = [
                        'product' => $p2,
                        'country' => $country_code,
                    ];
                    $apiTwo = new ApiTwo();
                    $apiResult = $apiTwo->phoneInfo($apiParam, $apiChannel);
                    $code = $apiResult['code'] ?? -1;
                    if (!in_array($code, [1000, 1001])) {
                        // 统计异常请求数
                        $this->incrErrorRequestNum($uid, $product_id, $next_channel_id, $country_code, $redisPool, $table);
                    }
                    if ($code != 1001) {
                        $msg = $apiResult['message'] ?? -1;
                        // TODO 日志，线上注释
                        //common::this_api("调用资源方二获取手机号(phoneInfo)接口报错：code => {$code}, msg => {$msg}, apiChannel: " . json_encode($apiChannel) . " apiParam: " . json_encode($apiParam) . " apiResult: " . json_encode($apiResult));
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }

                    $source_task_id = $apiResult['data']['orderId'] ?? '';
                    $phone = $apiResult['data']['phone'] ?? '';

                    if (!$source_task_id || !$phone) {
                        return common::returnApiJson(2003);
                    }
                    if (strpos($phone, '+') === false) {    // 手动加上+号
                        $phone = '+' . $phone;
                    }

                    $release_task_id = $source_task_id;

                } elseif ($source_type == 3) {    // 资源方三

                    // 资源方三
                    $p3 = $productInfo['p3'] ?? '';
                    if (!$p3) {
                        return common::returnApiJson(1022);         // 产品不存在
                    }

                    // 如果不是产品1和4，并且随机到了IN，舍弃
                    if (!in_array($product_id, [1, 4]) && $country_code == 'IN') {
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }

                    $apiParam = [
                        'infos' => [
                            [
                                'codeTaskId' => $p3,
                                'abbr' => $country_code,
                                'number' => 1
                            ]
                        ]
                    ];
                    $apiThree = new ApiThree();
                    $apiResult = $apiThree->phone($apiParam, $apiChannel);

                    $code = $apiResult['status'] ?? -1;
                    if (!in_array($code, [0, 20000])) {
                        // 统计异常请求数
                        $this->incrErrorRequestNum($uid, $product_id, $next_channel_id, $country_code, $redisPool, $table);
                    }
                    if ($code != 0) {
                        $msg = $apiResult['msg'] ?? -1;
                        // TODO 日志，线上注释
                        //common::this_api("调用资源方四获取手机号(getMobile)接口报错：code => {$code}, msg => {$msg}, apiChannel: " . json_encode($apiChannel) . " apiParam: " . json_encode($apiParam) . " apiResult: " . json_encode($apiResult));
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }

                    $source_task_id = $apiResult['phones'][0]['phoneNodes'][0]['taskId'];
                    $phone = $apiResult['phones'][0]['phoneNodes'][0]['phone'];

                    if (!$source_task_id || !$phone) {
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }

                    if (strpos($phone, '+') === false) {
                        $phone = '+' . $phone;
                    }

                } elseif ($source_type == 4) {    // 资源方四

                    // 资源方四
                    $p4 = $productInfo['p4'] ?? '';
                    if (!$p4) {
                        return common::returnApiJson(1022);         // 产品不存在
                    }

                    // 如果不是产品1和4，并且随机到了IN，舍弃
                    if (!in_array($product_id, [1, 4]) && $country_code == 'IN') {
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }

                    $apiParam = [
                        'infos' => [
                            [
                                'codeTaskId' => $p4,
                                'abbr' => $country_code,
                                'number' => 1
                            ]
                        ]
                    ];
                    $apiFour = new ApiFour();
                    $apiResult = $apiFour->phone($apiParam, $apiChannel);

                    $code = $apiResult['status'] ?? -1;
                    if (!in_array($code, [0, 20000])) {
                        // 统计异常请求数
                        $this->incrErrorRequestNum($uid, $product_id, $next_channel_id, $country_code, $redisPool, $table);
                    }
                    if ($code != 0) {
                        $msg = $apiResult['msg'] ?? -1;
                        // TODO 日志，线上注释
                        //common::this_api("调用资源方四获取手机号(getMobile)接口报错：code => {$code}, msg => {$msg}, apiChannel: " . json_encode($apiChannel) . " apiParam: " . json_encode($apiParam) . " apiResult: " . json_encode($apiResult));
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }

                    $source_task_id = $apiResult['phones'][0]['phoneNodes'][0]['taskId'];
                    $phone = $apiResult['phones'][0]['phoneNodes'][0]['phone'];

                    if (!$source_task_id || !$phone) {
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }

                    if (strpos($phone, '+') === false) {
                        $phone = '+' . $phone;
                    }

                } elseif ($source_type == 5) {    // 资源方五

                    $p5 = $productInfo['p5'] ?? '';
                    if (!$p5) {
                        return common::returnApiJson(1022);    // 产品不存在
                    }

                    if (!$country_code) {
                        // 随机获取一个
                        $countryCodeMap = array_keys($this->getCcodeMap());
                        $r_mark = rand(1, count($countryCodeMap)) - 1;
                        $p5_country_code = $countryCodeMap[$r_mark] ?? $countryCodeMap[0];
                    } else {
                        $p5_country_code = $country_code;
                    }

                    $apiParam = [
                        'business' => $p5,
                        'country' => $p5_country_code,
                    ];
                    $apiFive = new ApiFive();
                    $apiResult = $apiFive->getPhone($apiParam, $apiChannel);
                    $code = $apiResult['status'] ?? -1;
                    if (!in_array($code, [200, 0])) {
                        // 统计异常请求数
                        $this->incrErrorRequestNum($uid, $product_id, $next_channel_id, $country_code, $redisPool, $table);
                    }
                    if ($code != 200) {
                        $msg = $apiResult['msg'] ?? -1;
                        // TODO 日志，线上注释
                        //common::this_api("调用资源方五获取手机号(phoneInfo)接口报错：code => {$code}, msg => {$msg}, apiChannel: " . json_encode($apiChannel) . " apiParam: " . json_encode($apiParam) . " apiResult: " . json_encode($apiResult));
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }

                    $source_task_id = $apiResult['orderNo'] ?? '';
                    $phone = $apiResult['phone'] ?? '';

                    if (!$source_task_id || !$phone) {
                        return common::returnApiJson(2003);
                    }

                } elseif ($source_type == 6) {    // 资源方六

                    $p6 = $productInfo['p6'] ?? '';
                    if (!$p6) {
                        return common::returnApiJson(1022);    // 产品不存在
                    }

                    // 获取国家数据

                    $apiSix = new ApiSix();
                    $sevenCountries = array_keys(
                        $apiSix->getCountries()
                    );
                    if (!$country_code) {
//                        // 因为资源方必传国家，所以随机一个国家
                        $c_mark = rand(1, count($sevenCountries)) - 1;
//                        // 国家编码
                        $p6_country_code = $sevenCountries[$c_mark] ?? $sevenCountries[0];
//                        $p7_country_code = "US";
                    } else {
                        $p6_country_code = $country_code;
                    }

                    if (!in_array($p6_country_code, $sevenCountries)) {
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }
                    // 如果不是产品1和4，并且随机到了IN，舍弃
//                    if (!in_array($product_id, [1, 4]) && $p6_country_code == 'IN') {
//                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
//                    }

                    // 根据配置的比例丢弃
                    $channel = $apiChannel['channel'];
                    $channel_arr = explode('_', $channel);
                    if (count($channel_arr) == 2) {
                        $ratio = $channel_arr[1];
                        $s = rand(0, 100);
                        if ($s >= $ratio) {
                            return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                        }
                    }

                    $apiParam = [
                        'appCode' => $p6,
                        'countryCode' => $apiSix->getCountryIdByCode($p6_country_code),
                    ];

                    $apiResult = $apiSix->getNumber($apiParam, $apiChannel);
                    $result = explode(":",$apiResult);

                    if (count($result) < 3) {
                        // 统计异常请求数
                        $this->incrErrorRequestNum($uid, $product_id, $next_channel_id, $country_code, $redisPool, $table);
                    }

                    $source_task_id = $result[1] ?? '';
                    $phone = $result[2] ?? '';
                    if (count($result) == 3 && $result[0] == 'ACCESS_NUMBER') {     // 成功
                        if (!$source_task_id || !$phone) {
                            return common::returnApiJson(2003);
                        }
                    } else {
                        // TODO 日志，线上注释
//                        common::this_api("调用资源方七获取手机号(getNumber)接口报错： msg => {$apiResult}, apiChannel: " . json_encode($apiChannel) . " apiParam: " . json_encode($apiParam));
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }


                } else if ($source_type == 7) {

                    $p7 = $productInfo['p7'] ?? '';
                    if (!$p7) {
                        return common::returnApiJson(1022);    // 产品不存在
                    }

                    // 获取国家数据

                    $apiSeven = new ApiSeven();
                    $sevenCountries = array_keys(
                        $apiSeven->getCountries()
                    );
                    if (!$country_code) {
//                        // 因为资源方必传国家，所以随机一个国家
                        $c_mark = rand(1, count($sevenCountries)) - 1;
//                        // 国家编码
                        $p7_country_code = $sevenCountries[$c_mark] ?? $sevenCountries[0];
//                        $p7_country_code = "US";
                    } else {
                        $p7_country_code = $country_code;
                    }

                    if (!in_array($p7_country_code, $sevenCountries)) {
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }
                    // 如果不是产品1和4，并且随机到了IN，舍弃
//                    if (!in_array($product_id, [1, 4]) && $p6_country_code == 'IN') {
//                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
//                    }

                    // 根据配置的比例丢弃
                    $channel = $apiChannel['channel'];
                    $channel_arr = explode('_', $channel);
                    if (count($channel_arr) == 2) {
                        $ratio = $channel_arr[1];
                        $s = rand(0, 100);
                        if ($s >= $ratio) {
                            return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                        }
                    }

                    $apiParam = [
                        'appCode' => $p7,
                        'countryCode' => $apiSeven->getCountryIdByCode($p7_country_code),
                    ];

                    $apiResult = $apiSeven->getNumber($apiParam, $apiChannel);
                    $result = explode(":",$apiResult);

                    if (count($result) < 3) {
                        // 统计异常请求数
                        $this->incrErrorRequestNum($uid, $product_id, $next_channel_id, $country_code, $redisPool, $table);
                    }

                    $source_task_id = $result[1] ?? '';
                    $phone = $result[2] ?? '';
                    if (count($result) == 3 && $result[0] == 'ACCESS_NUMBER') {     // 成功
                        if (!$source_task_id || !$phone) {
                            return common::returnApiJson(2003);
                        }
                    } else {
                        // TODO 日志，线上注释
//                        common::this_api("调用资源方七获取手机号(getNumber)接口报错： msg => {$apiResult}, apiChannel: " . json_encode($apiChannel) . " apiParam: " . json_encode($apiParam));
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }



                } elseif ($source_type == 8) {    // 资源方八

                    $p8 = $productInfo['p8'] ?? '';
                    if (!$p8) {
                        return common::returnApiJson(1022);    // 产品不存在
                    }

                    if (!$country_code) {
                        // 随机获取一个
                        $countryCodeMap = array_keys($this->getCcodeMap());
                        $r_mark = rand(1, count($countryCodeMap)) - 1;
                        $p8_country_code = $countryCodeMap[$r_mark] ?? $countryCodeMap[0];
                    } else {
                        $p8_country_code = $country_code;
                    }

                    $apiParam = [
                        'business' => $p8,
                        'country' => $p8_country_code,
                    ];
                    $apiFive = new ApiEight();
                    $apiResult = $apiFive->getPhone($apiParam, $apiChannel);
                    $code = $apiResult['status'] ?? -1;
                    if (!in_array($code, [200, 0])) {
                        // 统计异常请求数
                        $this->incrErrorRequestNum($uid, $product_id, $next_channel_id, $country_code, $redisPool, $table);
                    }
                    if ($code != 200) {
                        $msg = $apiResult['msg'] ?? -1;
                        // TODO 日志，线上注释
                        //common::this_api("调用资源方五获取手机号(phoneInfo)接口报错：code => {$code}, msg => {$msg}, apiChannel: " . json_encode($apiChannel) . " apiParam: " . json_encode($apiParam) . " apiResult: " . json_encode($apiResult));
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }

                    $source_task_id = $apiResult['orderNo'] ?? '';
                    $phone = $apiResult['phone'] ?? '';

                    if (!$source_task_id || !$phone) {
                        return common::returnApiJson(2003);
                    }

                }  elseif ($source_type == 9) {    // 资源方九

                    $p9 = $productInfo['p9'] ?? '';
                    if (!$p9) {
                        return common::returnApiJson(1022);    // 产品不存在
                    }

                    if (!$country_code) {
                        $p9_country_code = '';
                    } else {
                        $p9_country_code = $country_code;
                    }

                    $apiParam = [
                        'c' => $p9,
                        'd' => $p9_country_code,
                    ];
                    $apiNine = new ApiNine();
                    $apiResult = $apiNine->phone($apiParam, $apiChannel);
                    $code = $apiResult['a'] ?? -1;
                    if ($code != 100) {
                        // 统计异常请求数
                        $this->incrErrorRequestNum($uid, $product_id, $next_channel_id, $country_code, $redisPool, $table);
                    }
                    if ($code != 100) {
                        $msg = $apiResult['a'] ?? -1;
                        // TODO 日志，线上注释
//                        common::this_api("调用资源方九获取手机号(phoneInfo)接口报错：code => {$code}, msg => {$msg}, apiChannel: " . json_encode($apiChannel) . " apiParam: " . json_encode($apiParam) . " apiResult: " . json_encode($apiResult));
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }

                    $source_task_id = $apiResult['c'] ?? '';
                    $phone = $apiResult['d'] ?? '';

                    if (!$source_task_id || !$phone) {
                        return common::returnApiJson(2003);
                    }

                }  elseif ($source_type == 10) {    // 资源方十

                    $p10 = $productInfo['p10'] ?? '';
                    if (!$p10) {
                        return common::returnApiJson(1022);    // 产品不存在
                    }

                    if (!$country_code) {
                        $p10_country_code = '';
                    } else {
                        $p10_country_code = $country_code;
                    }

                    $apiParam = [
                        'p' => $p10,
                        'cc' => $p10_country_code,
                    ];
                    $apiNine = new ApiTen();
                    $apiResult = $apiNine->phone($apiParam, $apiChannel);
                    $code = $apiResult['a'] ?? -1;
                    if ($code !== 0) {
                        // 统计异常请求数
                        $this->incrErrorRequestNum($uid, $product_id, $next_channel_id, $country_code, $redisPool, $table);
                    }
                    if ($code !== 0) {
                        $msg = $apiResult['a'] ?? -1;
                        // TODO 日志，线上注释
//                        common::this_api("调用资源方十获取手机号(phoneInfo)接口报错：code => {$code}, msg => {$msg}, apiChannel: " . json_encode($apiChannel) . " apiParam: " . json_encode($apiParam) . " apiResult: " . json_encode($apiResult));
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }

                    $source_task_id = $apiResult['c'] ?? '';
                    $phone = $apiResult['d'] ?? '';

                    if (!$source_task_id || !$phone) {
                        return common::returnApiJson(2003);
                    }

                } elseif ($source_type == 11) {    // 资源方十

                    $p11 = $productInfo['p11'] ?? '';
                    if (!$p11) {
                        return common::returnApiJson(1022);    // 产品不存在
                    }
                    $apiEleven = new ApiEleven();
                    if (!$country_code) {
                        $country_code_arr = array_keys($apiEleven->countryMap);
                        $numbs = mt_rand(1, count($country_code_arr)-1);
                        $p11_country_code = $country_code_arr[$numbs];
                    } else {
                        $p11_country_code = $country_code;
                    }

                    $apiParam = [
                        'infos' => [
                            [
                                'productId' => $p11,
                                'abbr' => $p11_country_code,
                                'number' => 1
                            ]
                        ]
                    ];

                    $apiResult = $apiEleven->phone($apiParam, $apiChannel);

                    $code = $apiResult['status'] ?? -1;
                    if (!in_array($code, [0, 20000])) {
                        // 统计异常请求数
                        $this->incrErrorRequestNum($uid, $product_id, $next_channel_id, $country_code, $redisPool, $table);
                    }
                    if ($code != 0) {
                        $msg = $apiResult['msg'] ?? -1;
                        // TODO 日志，线上注释
//                        common::this_api("调用资源方十一获取手机号(getMobile)接口报错：code => {$code}, msg => {$msg}, apiChannel: " . json_encode($apiChannel) . " apiParam: " . json_encode($apiParam) . " apiResult: " . json_encode($apiResult));
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }

                    $source_task_id = $apiResult['phones'][0]['phoneNodes'][0]['taskId'];
                    $phone = $apiResult['phones'][0]['phoneNodes'][0]['phone'];
                    $imsi = $apiResult['phones'][0]['phoneNodes'][0]['imsi'];

                    if (!$source_task_id || !$phone) {
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }

                    if (strpos($phone, '+') === false) {
                        $phone = '+' . $phone;
                    }

                } elseif ($source_type == 12) {    // 资源方十

                    $p12 = $productInfo['p12'] ?? '';
                    if (!$p12) {
                        return common::returnApiJson(1022);    // 产品不存在
                    }

                    if (!$country_code) {
                        $p12_country_code = '';
                    } else {
                        $p12_country_code = $country_code;
                    }

                    $apiParam =[
                                'product_id' => $p12,
                                'country_code' => $p12_country_code,
                            ];
                    $apiEleven = new ApiTwelve();
                    $apiResult = $apiEleven->phone($apiParam, $apiChannel);

                    $code = $apiResult['Code'] ?? -1;
                    if ($code !== 0) {
                        // 统计异常请求数
                        $this->incrErrorRequestNum($uid, $product_id, $next_channel_id, $country_code, $redisPool, $table);
                    }
                    if ($code !== 0) {
                        $msg = $apiResult['ErrMsg'] ?? -1;
                        // TODO 日志，线上注释
//                        common::this_api("调用资源方十二获取手机号(getMobile)接口报错：code => {$code}, msg => {$msg}, apiChannel: " . json_encode($apiChannel) . " apiParam: " . json_encode($apiParam) . " apiResult: " . json_encode($apiResult));
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }

                    $source_task_id = $apiResult['Data']['task_id'];
                    $phone = $apiResult['Data']['phone'];

                    if (!$source_task_id || !$phone) {
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }

                    if (strpos($phone, '+') === false) {
                        $phone = '+' . $phone;
                    }

                } elseif ($source_type == 13) {    // 资源方十

                    $p13 = $productInfo['p13'] ?? '';
                    if (!$p13) {
                        return common::returnApiJson(1022);    // 产品不存在
                    }

                    if (!$country_code) {
                        $p13_country_code = '';
                    } else {
                        $p13_country_code = $country_code;
                    }

                    $apiParam = [
                        'projectId' => $p13,
                        'country' => $p13_country_code,
                    ];
                    $apiEleven = new ApiThirteen();
                    $apiResult = $apiEleven->phone($apiParam, $apiChannel);

                    $code = $apiResult['success'] ?? false;
                    if ($code !== true) {
                        // 统计异常请求数
                        $this->incrErrorRequestNum($uid, $product_id, $next_channel_id, $country_code, $redisPool, $table);
                    }
                    if ($code !== true) {
                        $msg = $apiResult['msg'] ?? -1;
                        // TODO 日志，线上注释
//                        common::this_api("调用资源方十三获取手机号(getMobile)接口报错：code => {$code}, msg => {$msg}, apiChannel: " . json_encode($apiChannel) . " apiParam: " . json_encode($apiParam) . " apiResult: " . json_encode($apiResult));
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }

                    $source_task_id = $apiResult['taskId'];
                    $phone = $apiResult['phone'];


                    if (!$source_task_id || !$phone) {
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }

                    if (strpos($phone, '+') === false) {
                        $phone = '+' . $phone;
                    }

                }  elseif ($source_type == 14) {    // 资源方十

                    $p14 = $productInfo['p14'] ?? '';
                    if (!$p14) {
                        return common::returnApiJson(1022);    // 产品不存在
                    }

                    if (!$country_code) {
                        $country_codes = ['BD','KE','ET','TZ','GH','ZA','UG','IN','CD','TN','NG','PK','EG','ZM','MW','DZ','ML','MA','PH','CG',
                            'SA','CI','BJ','MZ','MX','ID','IQ','BR','SN','VN','TR','SD','AE','BG','TL','YE','MY','AO','CM','BW',
                            'BF','RW','FR','LR','GA','CO','SY','QA','SS','GR','TG','MM','NE','TH','AF','SO','LS','SZ','ZW'];
                        // 因为资源方必传国家，所以随机一个国家
                        $c_mark = rand(1, count($country_codes)) - 1;
//                        // 国家编码
                        $p14_country_code = $sevenCountries[$c_mark] ?? $country_codes[0];
                    } else {
                        $p14_country_code = $country_code;
                    }

                    $apiParam = [
                        'act' => $p14,
                        'country' => $p14_country_code,
                    ];
                    $apiEleven = new ApiFourteen();
                    $apiResult = $apiEleven->phone($apiParam, $apiChannel);

                    $code = $apiResult['code'] ?? -1;
                    if ($code != 1) {
                        // 统计异常请求数
                        $this->incrErrorRequestNum($uid, $product_id, $next_channel_id, $country_code, $redisPool, $table);
                    }
                    if ($code != 0) {
                        $msg = $apiResult['msg'] ?? -1;
                        // TODO 日志，线上注释
//                        common::this_api("调用资源方十四获取手机号(getMobile)接口报错：code => {$code}, msg => {$msg}, apiChannel: " . json_encode($apiChannel) . " apiParam: " . json_encode($apiParam) . " apiResult: " . json_encode($apiResult));
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }

                    $source_task_id = $apiResult['data']['num'];
                    $phone = $apiResult['data']['num'];


                    if (!$source_task_id || !$phone) {
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }

                    if (strpos($phone, '+') === false) {
                        $phone = '+' . $phone;
                    }

                }   elseif ($source_type == 15) {    // 资源方十

                    $p15 = $productInfo['p15'] ?? '';
                    if (!$p15) {
                        return common::returnApiJson(1022);    // 产品不存在
                    }

                    if (!$country_code) {
                        $p15_country_code = '';
                    } else {
                        $p15_country_code = $country_code;
                    }

                    $apiParam = [
                        'p' => $p15,
                        'cc' => $p15_country_code,
                    ];
                    $apiFiveteen = new ApiFiveteen();
                    $apiResult = $apiFiveteen->phone($apiParam, $apiChannel);
                    $code = $apiResult['a'] ?? -1;
                    if ($code !== 0) {
                        // 统计异常请求数
                        $this->incrErrorRequestNum($uid, $product_id, $next_channel_id, $country_code, $redisPool, $table);
                    }
                    if ($code !== 0) {
                        $msg = $apiResult['a'] ?? -1;
                        // TODO 日志，线上注释
//                        common::this_api("调用资源方十五获取手机号(phoneInfo)接口报错：code => {$code}, msg => {$msg}, apiChannel: " . json_encode($apiChannel) . " apiParam: " . json_encode($apiParam) . " apiResult: " . json_encode($apiResult));
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }

                    $source_task_id = $apiResult['c'] ?? '';
                    $phone = $apiResult['d'] ?? '';

                    if (!$source_task_id || !$phone) {
                        return common::returnApiJson(2003);
                    }

                } elseif ($source_type == 16) {    // 资源方十六

                    $p16 = $productInfo['p16'] ?? '';
                    if (!$p16) {
                        return common::returnApiJson(1022);    // 产品不存在
                    }

                    if ($p16 == '6003' && !empty($country_code)) {
                        if (!in_array($country_code,['EG','US','DO','GT','RU','TR','VE','IT'])) {
                            return common::returnApiJson(2003);
                        }
                    }

                    if ($p16 == '6058' && $country_code != 'US') {
                        $country_code = 'US';
                    }


                    $apiParam = [
                        'pid' => $p16,
                        'cuy' => $country_code,
                    ];
                    $apiSixteen = new ApiSixteen();
                    $apiResult = $apiSixteen->getPhone($apiParam, $apiChannel);
                    $code = $apiResult['code'] ?? -1;
                    if ($code != 200) {
                        // 统计异常请求数
                        $this->incrErrorRequestNum($uid, $product_id, $next_channel_id, $country_code, $redisPool, $table);
                    }
                    if ($code != 200) {
                        $msg = $apiResult['msg'] ?? -1;
                        // TODO 日志，线上注释
//                        common::this_api("调用资源方九获取手机号(phoneInfo)接口报错：code => {$code}, msg => {$msg}, apiChannel: " . json_encode($apiChannel) . " apiParam: " . json_encode($apiParam) . " apiResult: " . json_encode($apiResult));
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }

                    // 自己生成订单号
                    $source_task_id = common::getOrderId();
                    $phone = $apiResult['data'] ?? '';

                    if (!$source_task_id || !$phone) {
                        return common::returnApiJson(2003);
                    }

                } elseif ($source_type == 17) {    // 资源方十二

                    // 资源方四
                    $p17 = $productInfo['p17'] ?? '';
                    if (!$p17) {
                        return common::returnApiJson(1022);         // 产品不存在
                    }

                    // 如果不是产品1和4，并且随机到了IN，舍弃
                    if (!in_array($product_id, [1, 4]) && $country_code == 'IN') {
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }

                    if (!in_array($country_code, ['BR', 'ID','COL','PAK','PE','LKA'])) {
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }


                    $apiParam = [
                        'category' => $p17,
                        'country' => $country_code,
                    ];

                    $apiSeventeen = new ApiSeventeen();
                    $apiResult = $apiSeventeen->phone($apiParam, $apiChannel);

                    $code = $apiResult['code'] ?? -1;
                    if ($code != 200) {
                        // 统计异常请求数
                        $this->incrErrorRequestNum($uid, $product_id, $next_channel_id, $country_code, $redisPool, $table);
                    }
                    if ($code != 200) {
                        $msg = $apiResult['msg'] ?? -1;
                        // TODO 日志，线上注释
                        //common::this_api("调用资源方十一获取手机号(getMobile)接口报错：code => {$code}, msg => {$msg}, apiChannel: " . json_encode($apiChannel) . " apiParam: " . json_encode($apiParam) . " apiResult: " . json_encode($apiResult));
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }

                    // 自己生成订单号
                    $source_task_id = common::getOrderId();
                    $phone = $apiResult['data'] ?? '';

                    if (!$source_task_id || !$phone) {
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }

                }   else if($source_type == 18) {
                    // 资源方四
                    $p18 = $productInfo['p18'] ?? '';
                    if (!$p18) {
                        return common::returnApiJson(1022);         // 产品不存在
                    }

                    $apiParam = [
                        'service' => $p18,
                        'country' => $country_code,
                    ];

                    $apiEighteen = new ApiEighteen();
                    $apiResult = $apiEighteen->getPhone($apiParam, $apiChannel);

                    $code = $apiResult['a'] ?? -1;
                    if ($code != 1001) {
                        // 统计异常请求数
                        $this->incrErrorRequestNum($uid, $product_id, $next_channel_id, $country_code, $redisPool, $table);
                    }
                    if ($code != 1001) {
                        $msg = $apiResult['msg'] ?? -1;
                        // TODO 日志，线上注释
                        //common::this_api("调用资源方十一获取手机号(getMobile)接口报错：code => {$code}, msg => {$msg}, apiChannel: " . json_encode($apiChannel) . " apiParam: " . json_encode($apiParam) . " apiResult: " . json_encode($apiResult));
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }

                    // 自己生成订单号
                    $source_task_id = $apiResult['c'];
                    $phone = $apiResult['b'] ?? '';

                    if (!$source_task_id || !$phone) {
                        return common::returnApiJson(2003);          // 未匹配到满足条件的号码
                    }
                }

            }

        }

        // 可能存在其他异常情况，没有拿到手机号，再次判断
        if (!trim($phone, '+')) {
            return common::returnApiJson(2003);          // 未匹配到满足条件的号码
        }


        // 2024.2.22 根据手机号查询国家
        if (!$country_code) {
            $real_country_code = $this->getCountryByPhone($phone);
        } else {
            $real_country_code = $country_code;
        }

        // 启动事务
        //$pdo = common::db_inst();

        // 是否加锁
        $is_lock = false;
        $lock_key = "order_add_{$uid}";

        // 连接池获取一个DB实例
        $pdo = $dbPool->get();
        $pdo->beginTransaction();

        try {

            // 2023.9.25 修改逻辑，下单不更新用户余额等信息，先预扣款，等拿到验证码再实际扣款
            $user = $this->getUserIntegral($uid, $redisPool, $dbPool);
            if (!$user) {
                throw new Exception(1005);     // 用户不存在
            }

            $old_integral = $user['integral'];
            $old_freezing_integral = $user['freezing_integral'];
            if ($old_freezing_integral < 0) {

                // 连接池获取一个redis实例
                $redis = $redisPool->get();

                $freezing_lock_key = "freezing_lock_{$uid}";
                $is_sync_freezing_lock = $redis->set($freezing_lock_key, 1, ['nx', 'ex' => 5]);
                //$is_sync_freezing_lock = $redis->setnx($freezing_lock_key, 1);
                if (!$is_sync_freezing_lock) {

                    // 可能存在锁没释放，按概率加过期时间
                    $f_k = rand(0, 100);
                    if ($f_k < 5) {
                        $f_ttl = $redis->ttl($freezing_lock_key);
                        if ($f_ttl == -1) {
                            $redis->expire($freezing_lock_key, 5);
                        }
                    }

                    // redis实例返还连接池
                    $redisPool->put($redis);
                    // 如果锁存在直接提示余额不足
                    throw new Exception(1014);      // 用户余额不足
                }
                // 设置5秒超时
                //$redis->setex($freezing_lock_key, 5, 2);

                // 如果冻结积分小于0，则同步一下冻结积分
                $freezing_sql = <<<EOF
                                SELECT
                                    SUM(`freezing_integral`) AS think_sum 
                                FROM
                                    `order_before` 
                                WHERE
                                    `user_id` = {$uid} 
                                    AND `status` = 0;
EOF;
                $db_freezing_integral = Db::aggregate($pdo, $freezing_sql, 'think_sum');

                $this->syncRedisUserFreezingIntegral($uid, $db_freezing_integral, $redisPool);

                // 同步完成后释放
                $redis->del($freezing_lock_key);
                // redis实例返还连接池
                $redisPool->put($redis);

                $old_freezing_integral = $db_freezing_integral;
            }
            // 判断余额是否足够，需要先减去冻结积分，再减去订单积分
            $is_enough = $old_integral - $old_freezing_integral - $price;
            if ($old_integral < $price) {
                // 余额不足需要更新用户标识，这里需要等用户表中余额字段没钱才更新
                $this->syncRedisUser($uid, $redisPool, $channelTable, $dbPool, 1);
                throw new Exception(1014);      // 用户余额不足
            }
            if ($is_enough < 0 || $old_freezing_integral < 0) {
                // 用户快没钱了，需要同步is_mark字段标识
                $this->syncRedisUser($uid, $redisPool, $channelTable, $dbPool, 0, 1);
                common::this_log("user_is_mark：uid: {$uid}, is_enough: {$is_enough}, old_integral: {$old_integral}, old_freezing_integral: {$old_freezing_integral}, price: {$price}", 'user_is_mark_add');
                throw new Exception(1014);      // 用户余额不足
            }

            // 用户积分少于2000，加锁机制
            if ($is_enough < 2000) {

                // 连接池获取一个redis实例
                $redis = $redisPool->get();

                $is_lock_add = $redis->set($lock_key, 1, ['nx', 'ex' => 5]);
                //$is_lock_add = $redis->setnx($lock_key, 1);
                if (!$is_lock_add) {

                    // 可能存在锁没释放，按概率加过期时间
                    $e_k = rand(0, 100);
                    if ($e_k < 5) {
                        $e_ttl = $redis->ttl($lock_key);
                        if ($e_ttl == -1) {
                            $redis->expire($lock_key, 5);
                        }
                    }

                    // redis实例返还连接池
                    $redisPool->put($redis);
                    // 如果存在锁直接提示没获取到手机号
                    throw new Exception(2003);
                }
                //$redis->setex($lock_key, 5, 2);
                $is_lock = true;
            }

            // 1、扣费，冻结积分+
            $new_freezing_integral = $old_freezing_integral + $price;
            if ($price > 0) {
                $new_freezing_integral = $this->setRedisUserFreezingIntegral($uid, $price, 'INCRBY', $redisPool);
                $is_redis_success = true;
            }

            // 如果有锁就释放
            if ($is_lock) {
                $redis->del($lock_key);
                // redis实例返还连接池
                $redisPool->put($redis);
            }

            // 计算当前订单实际的之前积分，之后积分
            $order_before_integral = $old_integral - $new_freezing_integral + $price;
            $order_after_integral = $old_integral - $new_freezing_integral;
            if ($order_before_integral < 0 || $order_after_integral < 0) {
                throw new Exception(1014);      // 用户余额不足
            }

            // 2、生成订单
            $order_table = 'order_' . date('Ym');

            // 订单ID（平台自己生成的，规则：source_type + 小时 + source_task_id）
            $hour = date('H');
            $task_id = $source_type . $hour . $source_task_id;

            $create_time = time();
            $orderParam = [];
            $orderParam['task_id'] = $task_id;
            $orderParam['source_task_id'] = $source_task_id;
            $orderParam['user_id'] = $uid;
            $orderParam['product_id'] = $product_id;
            $orderParam['channel_id'] = $next_channel_id;
            $orderParam['country_code'] = $country_code;
            $orderParam['real_country_code'] = $real_country_code;
            $orderParam['phone'] = $phone;
            $orderParam['phone_code'] = '';
            $orderParam['callback'] = $callback;
            $orderParam['integral'] = $price;
            $orderParam['return_integral'] = 0;
            $orderParam['before_integral'] = $order_before_integral;
            $orderParam['after_integral'] = $order_after_integral;
            $orderParam['source_type'] = $source_type;
            $orderParam['status'] = 0;
            $orderParam['create_time'] = $create_time;
            $orderParam['table_name'] = $order_table;

            $orderSql = <<<EOF
                        INSERT INTO {$order_table} (
                            task_id,
                            source_task_id,
                            user_id,
                            product_id,
                            channel_id,
                            country_code,
                            real_country_code,
                            phone,
                            phone_code,
                            callback,
                            integral,
                            return_integral,
                            before_integral,
                            after_integral,
                            source_type,
                            STATUS,
                            create_time,
                            `table_name`
                        ) VALUES (
                                '{$orderParam['task_id']}',
                                '{$orderParam['source_task_id']}',
                                {$orderParam['user_id']},
                                {$orderParam['product_id']},
                                {$orderParam['channel_id']},
                                '{$orderParam['country_code']}',
                                '{$orderParam['real_country_code']}',
                                '{$orderParam['phone']}',
                                '{$orderParam['phone_code']}',
                                '{$orderParam['callback']}',
                                {$orderParam['integral']},
                                {$orderParam['return_integral']},
                                {$orderParam['before_integral']},
                                {$orderParam['after_integral']},
                                {$orderParam['source_type']},
                                {$orderParam['status']},
                                {$orderParam['create_time']},
                                '{$orderParam['table_name']}'
                            )
EOF;

            $insertId = Db::lastInsertId($pdo, $orderSql);
            if (!$insertId) {
                throw new Exception(1016);      // 订单创建失败
            }

            // 3、添加订单预扣款记录order_before
            $logSql = <<<EOF
                        insert into order_before (
                            task_id,
                            user_id,
                            freezing_integral,
                            status,
                            create_time
                        ) values (
                            '{$task_id}',
                            {$uid},
                            {$price},
                            0,
                            {$create_time}
                        )
EOF;

            $lrs = Db::exec($pdo, $logSql);
            if (!$lrs) {
                throw new Exception(1016);     // 消费日志添加失败
            }

            // 4、订单数据写redis
            $orderParam['id'] = $insertId;
            $this->syncRedisOrder($orderParam, $redisPool);

            // 提交事务
            $pdo->commit();

            // DB实例返还连接池
            $dbPool->put($pdo);

            // 2024.1.23 针对客户项目数量限制，拿到号码后，数量减1
            if ($max_limit) {
                $this->updateProductLimit($uid, $product_id, $redisPool);
            }
            // 2024.1.24 针对渠道项目数量限制，拿到号码后，数量加1
            if ($is_channel_config_limit) {
                $this->updateChannelLimit($next_channel_id, $product_id, $redisPool);
            }

        } catch (\Exception $e) {
            // 回滚事务
            $pdo->rollBack();

            // 只有资源方一、资源方二才能主动释放手机号
            if (in_array($source_type, [1, 2]) && $phone && $release_task_id && !$poolArr) {
                // 注：成功生成手机号后，后续步骤如果出现问题要释放手机号
                $releaseParam = [
                    'channel_id' => $next_channel_id,
                    'phone' => $phone,
                    'task_id' => $release_task_id,
                    'source_type' => $source_type,
                    'source_task_id' => $release_task_id,
                    'product_id' => $product_id,
                ];
                $this->handleReleasePhone($releaseParam, $redisPool, $dbPool, $channelTable, $next_channel_config);

                common::this_log("orderRollBack Release：param => " . json_encode($param) . ", source_type: {$source_type}, phone: {$phone}, msg => {$e->getMessage()}, line => {$e->getLine()}", "orderRollBack");
            }

            // 如果是提前拿号的，则重新写入队列，只有余额不足才写入
            if ($poolArr && $e->getMessage() == 1014) {

                // 判断时间
                $pb_time = $poolArr['time'] ?? 0;
                $pb_sub_time = time() - $pb_time;

                // 5分钟以前的数据才写入
                if ($pb_sub_time < 300) {

                    // 如果已经超过3分钟了，则需要检查一下队列是否已满，如果满了就别写入了
                    if ($pb_sub_time >= 180) {
                        $pushResult = $this->pushPoolData($poolArr, $country_push_pool, $source_type, $redisPool, true, $product_id);
                    } else {
                        $pushResult = $this->pushPoolData($poolArr, $country_push_pool, $source_type, $redisPool, false, $product_id);
                    }

                    $pushResultLog = $pushResult ? 1 : 0;
                    common::this_log("orderRollBack Push：param => " . json_encode($param) . ", msg => {$e->getMessage()}, pushResult => {$pushResultLog}", "orderRollBack");
                }
            }

            // 如果redis冻结积分已经加成功了，需要减去
            if ($is_redis_success && $price > 0) {
                $this->setRedisUserFreezingIntegral($uid, $price, 'DECRBY', $redisPool);
            }

            common::this_log("orderRollBack Total：param => " . json_encode($param) . ", source_type: {$source_type}, phone: {$phone}, msg => {$e->getMessage()}, line => {$e->getLine()}", "orderRollBack");

            // DB实例返还连接池
            $dbPool->put($pdo);

            return common::returnApiJson($e->getMessage());
        }

        // TODO 日志，线上注释
        $log_is_pool_handle = $is_pool_handle ? 1 : 0;
        common::this_log("order：task_id => {$task_id}, phone => {$phone}, uid => {$uid}, is_pool_handle => {$log_is_pool_handle}", "order");

        $return_data = [
            'orderId' => $task_id,
            'phone' => $phone,
        ];

        return common::returnApiJson(0, 'success', $return_data);
    }


    /**
     * 验证码获取接口
     * @param $param
     */
    public function phoneCode($param, PDOPool $dbPool, RedisPool $redisPool, Table $channelTable)
    {
        if (!isset($param['orderId']) || !$param['orderId']) {
            return common::returnApiJson(1010, 'orderId 必传');   // 参数错误
        }

        $task_id = $param['orderId'];

        // 查询订单数据
        $order = $this->getRedisOrder($task_id, $dbPool, $redisPool);
        if (!$order) {
            return common::returnApiJson(1018);      // 订单不存在
        }
	
	if ($order['user_id'] != $param['clientId']) {
            return common::returnApiJson(2003);
        }


        $table_name = $order['table_name'];

        $source_task_id = $order['source_task_id'];
        $source_type = $order['source_type'];
        $channel_id = $order['channel_id'];
        $status = $order['status'];
        $phone = $order['phone'];
        $phone_code = $order['phone_code'];
	$country_code = $order['country_code'];
	$create_time = $order['create_time'];
        $user_id = $order['user_id'];
        $product_id = $order['product_id'];
        $imsi = $order['imsi'] ?? '';

        if ($status == 2) {
            return common::returnApiJson(3004);      // 任务已过期
        }
        if ($status == 3) {
            return common::returnApiJson(3006);      // 任务已取消
        }

        // 截止时间，加5分钟
        $deadline_time = $create_time + common::getApiConfig()['SOURCE_ONE']['period_valid'];
        if (in_array($source_type, [5, 6])) {
            $deadline_time = $create_time + common::getApiConfig()['SOURCE_TWO']['period_valid'];
        }

        // 如果还没结果，并且到了5分钟
        if ($status == 0 && $deadline_time <= time()) {
            //首先查询成功获取码的表是否有
            $succ_db = $dbPool->get();
            $sql = "SELECT * FROM `order_success_code` WHERE `task_id` = '{$task_id}'";
            $successCode = Db::find($succ_db, $sql);

            if ($successCode) {
                $vcode = $successCode['vcode'];
                if (!empty($vcode)) {
                    $code = 0;
                } else {
                    $code = -1;
                }
                $dbPool->put($succ_db);
            } else {
                $dbPool->put($succ_db);
                // 再查询一次资源方接口查询状态
                // 查询渠道秘钥等信息
                $channel_config = $this->getRedisChannelByChannelId($redisPool, $dbPool, $channel_id, $channelTable);

                // 调用API code接口
                $apiChannel = [
                    'channel' => $channel_config['channel'] ?? '',
                    'secretkey' => $channel_config['secretkey'] ?? '',
                    'curl_ip' => $channel_config['curl_ip'] ?? '',
                ];

                if ($source_type == 1) {    // 资源方一

                    $apiParam = [
                        'taskid' => $source_task_id,
                    ];
                    $api = new Api();
                    $apiResult = $api->code($apiParam, $apiChannel);
                    $code = $apiResult['code'] ?? -1;
                    $vcode = $apiResult['vcode'] ?? '';

                } elseif ($source_type == 2) {   // 资源方二

                    $apiParam = [
                        'orderId' => $source_task_id,
                    ];
                    $apiTwo = new ApiTwo();
                    $apiResult = $apiTwo->smsInfo($apiParam, $apiChannel);
                    $code = $apiResult['code'] ?? -1;
                    $vcode = $apiResult['data']['code'] ?? '';
                    if ($code == 1001) {    // 成功
                        $code = 0;
                    }

                } elseif ($source_type == 3) {       // 资源方三

                    $apiParam = [
                        'taskIds' => [
                            [
                                'taskId' => $source_task_id,
                            ]
                        ]
                    ];
                    $apiThree = new ApiThree();
                    $apiResult = $apiThree->code($apiParam, $apiChannel);
                    $code = $apiResult['status'] ?? -1;
                    $vcode = $apiResult['codes'][0]['code'] ?? '';
                    $imsi = $apiResult['codes'][0]['imsi'] ?? '';

                    if ($vcode) {
                        // 提取数字
                        $vcode = $this->matchCode($product_id, $vcode);
                    }

                } elseif ($source_type == 4) {       // 资源方四
                    $apiParam = [
                        'taskIds' => [
                            [
                                'taskId' => $source_task_id,
                            ]
                        ]
                    ];
                    $apiFour = new ApiFour();
                    $apiResult = $apiFour->code($apiParam, $apiChannel);
                    $code = $apiResult['status'] ?? -1;
                    $vcode = $apiResult['codes'][0]['code'] ?? '';
                    $imsi = $apiResult['codes'][0]['imsi'] ?? '';

                    if ($vcode) {
                        // 提取数字
                        $vcode = $this->matchCode($product_id, $vcode);
                    }

                } elseif ($source_type == 5) {       // 资源方五

                    $apiParam = [
                        'orderNo' => $source_task_id,
                    ];
                    $apiFive = new ApiFive();
                    $apiResult = $apiFive->getCode($apiParam, $apiChannel);
                    $code = $apiResult['status'] ?? -1;
                    $vcode = $apiResult['code'] ?? '';

                    if ($code == 200) {     // 成功
                        $code = 0;
                    } else {
                        $code = -1;
                    }

                } elseif ($source_type == 6) {       // 资源方六

                    $apiParam = [
                        'orderId' => $source_task_id,
                    ];
                    $apiSix = new ApiSeven();
                    $apiResult = $apiSix->getStatus($apiParam, $apiChannel);
                    $result = explode(":",$apiResult);

                    if (isset($result[0]) && $result[0] == 'STATUS_OK') {     // 成功
                        $code = 0;
                        $vcode = $result[1];
                    } else {
                        $code = -1;
                        $vcode = '';
                    }

                } elseif ($source_type == 7) {       // 资源方七

                    $apiParam = [
                        'orderId' => $source_task_id,
                    ];
                    $apiSix = new ApiSeven();
                    $apiResult = $apiSix->getStatus($apiParam, $apiChannel);
                    $result = explode(":",$apiResult);

                    if (isset($result[0]) && $result[0] == 'STATUS_OK') {     // 成功
                        $code = 0;
                        $vcode = $result[1];
                    } else {
                        $code = -1;
                        $vcode = '';
                    }

                } elseif ($source_type == 8) {       // 资源方八

                    $apiParam = [
                        'orderNo' => $source_task_id,
                    ];
                    $apiEight = new ApiEight();
                    $apiResult = $apiEight->getCode($apiParam, $apiChannel);
                    $code = $apiResult['status'] ?? -1;
                    $vcode = $apiResult['code'] ?? '';

                    if ($code == 200) {     // 成功
                        $code = 0;
                    } else {
                        $code = -1;
                    }

                } elseif ($source_type == 9) {       // 资源方八

                    $apiParam = [
                        'c' => $source_task_id,
                    ];
                    $apiNine = new ApiNine();
                    $apiResult = $apiNine->code($apiParam, $apiChannel);
                    $code = $apiResult['a'] ?? -1;
                    $vcode = $apiResult['d'] ?? '';

                    if ($code == 100) {     // 成功
                        $code = 0;
                    } else {
                        $code = -1;
                    }

                } elseif ($source_type == 10) {       // 资源方八

                    $apiParam = [
                        'o' => $source_task_id,
                    ];
                    $apiTen = new ApiTen();
                    $apiResult = $apiTen->code($apiParam, $apiChannel);
                    $code = $apiResult['a'] ?? -1;
                    $vcode = $apiResult['d'] ?? '';

                    if ($code == 0) {     // 成功
                        $code = 0;
                    } else {
                        $code = -1;
                    }

                } elseif ($source_type == 11) {       // 资源方八

                    $apiParam = [
                        'taskIds' => [
                            [
                                'taskId' => $source_task_id,
                            ]
			],
			'abbr' => $country_code
                    ];
                    $apiEleven = new ApiEleven();
                    $apiResult = $apiEleven->code($apiParam, $apiChannel);
                    $code = $apiResult['status'] ?? -1;
                    $vcode = $apiResult['codes'][0]['code'] ?? '';
                    $imsi = $apiResult['codes'][0]['imsi'] ?? '';

                    if ($vcode) {
                        // 提取数字
                        $vcode = $this->matchCode($product_id, $vcode);
                    }

                } elseif ($source_type == 12) {       // 资源方八

                    $apiParam = [
                        'task_id' => $source_task_id,
                    ];
                    $apiTwelve = new ApiTwelve();
                    $apiResult = $apiTwelve->code($apiParam, $apiChannel);
                    $code = $apiResult['Code'] ?? -1;
                    $vcode = $apiResult['Data']['phone_code'] ?? '';

                    if ($code == 0) {     // 成功
                        $code = 0;
                    } else {
                        $code = -1;
                    }

                } elseif ($source_type == 13) {       // 资源方八

                    $apiParam = [
                        'taskId' => $source_task_id,
                    ];
                    $apiThirteen = new ApiThirteen();
                    $apiResult = $apiThirteen->code($apiParam, $apiChannel);
                    $code = $apiResult['success'] ?? -1;
                    $vcode = $apiResult['data']['code'] ?? '';

                    if ($code === true) {     // 成功
                        $code = 0;
                    } else {
                        $code = -1;
                    }

                } elseif ($source_type == 14) {       // 资源方八
                    $productInfo = $this->getRedisUserProductsPriceOne($user_id, $product_id, $redisPool, $dbPool, $channelTable);
                    $act = $productInfo['p14'] ?? '';
                    $apiParam = [
                        'act' => $act,
                        'num' => $phone,
                    ];
                    $apiFourteen = new ApiFourteen();
                    $apiResult = $apiFourteen->code($apiParam, $apiChannel);
                    $code = $apiResult['code'] ?? -1;
                    $vcode = $apiResult['data']['rcode'] ?? '';

                    if ($code == 1) {     // 成功
                        $code = 0;
                    } else {
                        $code = -1;
                    }

                } elseif ($source_type == 15) {       // 资源方十五

                    $apiParam = [
                        'o' => $source_task_id,
                    ];
                    $apiFiveteen = new ApiFiveteen();
                    $apiResult = $apiFiveteen->code($apiParam, $apiChannel);
                    $code = $apiResult['a'] ?? -1;
                    $vcode = $apiResult['d'] ?? '';

                    if ($code == 0) {     // 成功
                        $code = 0;
                    } else {
                        $code = -1;
                    }

                } elseif ($source_type == 16) {
                    // 获取对应的产品ID
                    $productInfo = $this->getRedisUserProductsPriceOne($user_id, $product_id, $redisPool, $dbPool, $channelTable);
                    $act = $productInfo['p16'] ?? '';
                    $apiParam = [
                        'pid' => $act,
                        'pn' => $phone
                    ];
                    $apiSixteen = new ApiSixteen();
                    $apiResult = $apiSixteen->getCode($apiParam, $apiChannel);

                    $code = $apiResult['code'] ?? -1;
                    $vcode = $apiResult['data'] ?? '';

                    if ($code == 200) {     // 成功
                        $code = 0;
                    } else {
                        $code = -1;
                    }
                } elseif ($source_type == 17) {       // 资源方十三

                    $apiParam = [
                        'phone' => $phone,
                    ];
                    $apiSeventeen = new ApiSeventeen();
                    $apiResult = $apiSeventeen->code($apiParam, $apiChannel);
                    $code = $apiResult['code'] ?? -1;
                    $vcode = $apiResult['data'] ?? '';

                    if ($code == 200) {     // 成功
                        $code = 0;
                    } else {
                        $code = -1;
                    }

                    if ($vcode) {
                        // 提取数字
                        $vcode = $this->matchCode($product_id, $vcode);
                    }

                } else if ($source_type == 18) {

                    $apiParam = [
                        'orderNo' => $source_task_id,
                    ];
                    $apiSeventeen = new ApiEighteen();
                    $apiResult = $apiSeventeen->getCode($apiParam, $apiChannel);
                    $code = $apiResult['a'] ?? -1;
                    $vcode = $apiResult['c'] ?? '';

                    if ($code == 1001 || $code == 1011 ) {     // 成功
                        $code = 0;
                    } else {
                        $code = -1;
                    }

//                    if ($vcode) {
//                        // 提取数字
//                        $vcode = $this->matchCode($product_id, $vcode);
//                    }
                }
            }

//            common::this_api("验证码获取接口，调用资源方{$source_type}，task_id: {$task_id}，code: {$code}, vcode: {$vcode}, apiResult: " . json_encode($apiResult));

            // 是否要订单逻辑处理流程
            $is_handle_order = true;
            if ($code != 0 || !$vcode) {

                // 查询没有结果
                if ($deadline_time <= time()) {
                    // 并且已经过期
                    // 过期处理
                    $new_order = [
                        'taskstatus' => 2,     // 已过期
                    ];

                    if (in_array($source_type, [1, 2])) {
                        // 释放手机号逻辑，已经过期的订单不用管释放返回的结果
                        $this->handleReleasePhone($order, $redisPool, $dbPool, $channelTable, $channel_config);
                    }
                } else {
                    $is_handle_order = false;
                }

            } else {
                // 已完成处理
                $new_order = [
                    'taskstatus' => 1,     // 已完成
                    'is_expired' => 1,     // 标识是过期后才获取到的验证码
                ];

            }
            $new_order['vcode'] = $vcode;
            $new_order['imsi'] = $imsi;
            if ($is_handle_order) {
                $this->handleOrder($order, $new_order, $redisPool, $dbPool, false);
            }

            $phone_code = $vcode;
        }

        // 结果返回
        $return_data = [
            'phone' => $phone,
            'smsCode' => $phone_code,
        ];


        if ($phone_code) {
            return common::returnApiJson(0, 'success', $return_data);
        } else {
            return common::returnApiJson(1020, '', $return_data);
        }
    }


    /**
     * 释放手机号
     * @param $param
     */
    public function releasePhone($param, PDOPool $dbPool, RedisPool $redisPool, Table $channelTable)
    {
        if (!isset($param['orderId']) || !$param['orderId']) {
            return common::returnApiJson(1010, 'orderId 必传');   // 参数错误
        }

        common::this_log("releasePhone：" . json_encode($param), 'releasePhone');

        $task_id = $param['orderId'];

        // 先查询订单状态
        $order = $this->getRedisOrder($task_id, $dbPool, $redisPool);

        if (!$order) {
            return common::returnApiJson(1021);     // 手机号不存在
        }

        $status = $order['status'];
        if ($status != 0) {
            return common::returnApiJson(1019);      // 订单已处理
        }

        $source_type = $order['source_type'];
        if (in_array($source_type, [5])) {
            return common::returnApiJson(1023);      // 当前号码不支持释放
        }

        // 1、释放手机号
        $result = $this->handleReleasePhone($order, $redisPool, $dbPool, $channelTable);
        if ($result) {
            // 2、订单已过期处理
            $api_param = [
                'taskstatus' => 3,     // 已取消
                'vcode' => '',
            ];
            $this->handleOrder($order, $api_param, $redisPool, $dbPool, false);

            return common::returnApiJson(0);
        } else {
            return common::returnApiJson(1000);
        }
    }


    /**
     * 获取用户积分等信息接口
     * @param $param
     */
    public function userInfo($param, PDOPool $dbPool, RedisPool $redisPool)
    {
        $uid = $param['clientId'];

        common::this_log("{$uid}请求userInfo接口", "apiUserInfo");

        // 数据全部从redis中获取
        //$redis = common::redis_inst();

        // 连接池获取一个redis实例
        $redis = $redisPool->get();

        $user_key = common::redis_kmap('user_key', ['[USER_ID]' => $uid]);
        $user = $redis->get($user_key);
        $user = $user ? json_decode($user, true) : null;

        // redis实例返还连接池
        $redisPool->put($redis);

        // 积分、冻结积分数据
        $integralInfo = $this->getUserIntegral($uid, $redisPool, $dbPool);

        $return_user = [
            'integral' => $integralInfo['integral'],
            'freezeIntegral' => $integralInfo['freezing_integral'],
        ];

        return common::returnApiJson(0, 'success', $return_user);
    }


    /**
     * 获取用户配置价格
     * @param $param
     */
    public function getPrice($param, PDOPool $dbPool, RedisPool $redisPool, Table $channelTable)
    {
        $uid = $param['clientId'];
        $product_id = $param['product_id'] ?? '';

        common::this_log("{$uid}请求getPrice接口, product_id: {$product_id}", "getPrice");

        $return_data = [];
        // 如果传了产品ID，返回单个产品价格，否则默认查询全部
        if ($product_id) {

            $data = $this->getRedisUserProductsPriceOne($uid, $product_id, $redisPool, $dbPool, $channelTable);
            // 数据处理
            if ($data) {
                $return_data[] = [
                    'pid' => (int)$product_id,
                    'price' => (int)$data['price'],
                ];
            }

        } else {

            $data = $this->getRedisUserProductsPrice($uid, $redisPool, $dbPool);
            // 数据处理
            foreach ($data as $item) {
                $return_data[] = [
                    'pid' => (int)$item['product_id'],
                    'price' => (int)$item['price'],
                ];
            }

        }

        return common::returnApiJson(0, 'success', $return_data);
    }



    /**
     * php访问url路径，get请求
     * @param $url
     * @return bool|string
     */
    private function requestCurlGet($url)
    {
        // 初始化
        $curl = curl_init();
        // 设置url路径
        curl_setopt($curl, CURLOPT_URL, $url);
        // 将 curl_exec()获取的信息以文件流的形式返回，而不是直接输出。
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        // 在启用 CURLOPT_RETURNTRANSFER 时候将获取数据返回
        curl_setopt($curl, CURLOPT_BINARYTRANSFER, true);
        // 超时时间
        curl_setopt($curl, CURLOPT_TIMEOUT, 20);
        // CURLINFO_HEADER_OUT选项可以拿到请求头信息
        curl_setopt($curl, CURLINFO_HEADER_OUT, true);
        // 不验证SSL
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, FALSE);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, FALSE);
        // 返回的内容采用了gzip压缩
        curl_setopt($curl, CURLOPT_ENCODING, 'gzip');

        $responseJson = curl_exec($curl);
        //echo curl_error($curl);exit;
        //echo json_encode($responseJson);exit;
        $error = curl_error($curl);
        if ($error) {
            common::this_api("请求报错：" . json_encode($error) . "，当前请求链接：{$url}");
        }
        curl_close($curl);
        return $responseJson;
    }




    // 测试
    public function test($param, PDOPool $dbPool, RedisPool $redisPool)
    {
        return 123;
    }


}




