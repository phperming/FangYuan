<?php

namespace app\api\service;


use think\Cache;
use think\facade\Db;
use think\Exception;
use think\Validate;

/**
 * 智能调控每个用户每秒拿号数量，查询用户最近一个小时的获码成功率
 */
class UserCodeRateService extends BaseService
{

    private $log_class = 'UserCodeRateService';


    // 要处理的产品
    private $product;


    public function __construct()
    {
        $this->product = ['ws', 'tg'];
    }


    public function exec()
    {
        try {
            this_log("{$this->log_class} begin");
            $startTime = $this->microtime_float();

            $this->settle();

            $endTime = $this->microtime_float();
            this_log("{$this->log_class} end, execution time：" . ($endTime - $startTime) . " s");

        } catch (\Exception $exception) {

            this_log("{$this->log_class} Script execution exception:" . $exception->getMessage());
            this_log("{$this->log_class} Script execution exception File:" . $exception->getFile() . " Line:" . $exception->getLine());
            this_log("{$this->log_class} Script execution exception:" . $exception->getTraceAsString());
        }
    }


    /**
     * 处理逻辑
     */
    public function settle()
    {
        // 时间范围，获取前一小时
        $begin_date = date('Y-m-d H:i:s', strtotime('-1 hour'));

        this_log("{$this->log_class} 统计用户获码成功率，正在处理数据，时间：{$begin_date}");

        $begin_time = strtotime($begin_date);

        $end_time = time();

        // 查询表名称
        $begin_table_name = "order_" . date('Ym', $begin_time);
        $end_table_name = "order_" . date('Ym', $end_time);

        if ($begin_table_name != $end_table_name) {
            // 说明跨月了
            // 查询小时和分钟
            $hm = date('Hi', $end_time);
            if ($hm >= '0030') {    // 过了零点30分，拿当前月数据
                $table_name = $end_table_name;
            } else {
                $table_name = $begin_table_name;
            }
        } else {
            $table_name = $begin_table_name;
        }

        // 查询等级配置信息
        $config = Db::table('sys_config')->where('config_key', 'phoneLimitConfig')->value('config_value');
        $config = $config ? json_decode($config, true) : [];

        if (!$config) {
            this_log("{$this->log_class} 未配置等级信息，退出");
            return true;
        }

        $source_type = $this->getBeforeSourceType();
        $source_type_ids = implode(',', $source_type);

        $redis = redis_inst();

        // 循环处理产品
        foreach ($this->product as $product_name) {

            // 未配置
            if (!isset($config[$product_name]) || !$config[$product_name]) {
                continue;
            }

            if ($product_name == 'ws') {
                $product_ids = '1,2,1865';
            } else {
                $product_ids = '5';
            }

            // 查询用户最近一个小时的获码成功率
            $sql = "SELECT
                        user_id,
                        COUNT(*) AS totalNum,
                        sum(IF(`status` = 1, 1, 0 )) AS codeNum 
                    FROM
                        {$table_name} 
                    WHERE
                        create_time >= {$begin_time} 
                        AND product_id IN ({$product_ids}) 
                        AND source_type IN ({$source_type_ids}) 
                    GROUP BY
                        user_id";

            $data = Db::query($sql);

            //// TODO 测试固定数据
            //$data = [
            //    [
            //        "user_id" => 10004,
            //        "totalNum" => 600,
            //        "codeNum" => "61"
            //    ],
            //    [
            //        "user_id" => 10003,
            //        "totalNum" => 16,
            //        "codeNum" => "1"
            //    ]
            //];

            if (!$data) {
                this_log("{$this->log_class} 未获取到用户{$product_name}订单数据，退出");
                continue;
            }

            // 产品配置数据
            $productConfig = $config[$product_name];

            // 是否开启等级配置
            $isOn = $productConfig['isOn'] ?? 0;
            // 默认次数，没开启时或者等级匹配不上时使用
            $defaultNum = $productConfig['defaultNum'] ?? 10;
            // 满足匹配的最少号码数
            $minPhone = $productConfig['minPhone'] ?? 500;
            // 等级配置
            $levelConfig = $productConfig['config'] ?? [];

            foreach ($data as $value) {

                $user_id = $value['user_id'];
                // 总获取手机号数量
                $totalNum = $value['totalNum'];
                // 总获取验证码数量
                $codeNum = $value['codeNum'];

                // 成功率
                $rate = $totalNum > 0 ? bcdiv($codeNum, $totalNum, 2) : 0;

                $user_limit_num_key = redis_kmap('user_limit_num_key', ['[USER_ID]' => $user_id]);

                // 最后匹配的次数，默认值
                $finalNum = $defaultNum;
                // 只有开启了配置并且满足最低数量条件才匹配
                if ($isOn && $totalNum >= $minPhone) {

                    // 预防配置时没有顺序，排序
                    array_multisort($levelConfig, array_column($levelConfig, 'level'));

                    // 根据用户匹配的等级查询次数
                    foreach ($levelConfig as $k => $v) {

                        $succussRate = $v['succussRate'];
                        $upSuccussRate = $levelConfig[$k - 1]['succussRate'] ?? 0;
                        if ($rate >= $upSuccussRate && $rate < $succussRate) {
                            $finalNum = $v['num'];
                        }
                    }
                }

                this_log("{$this->log_class} 将测到用户数据 user_id: {$user_id}, totalNum: {$totalNum}, rate: {$rate}, finalNum: {$finalNum}");

                // 更新redis次数信息
                $redis->set($user_limit_num_key, $finalNum);
            }

        }

        return true;
    }


}




