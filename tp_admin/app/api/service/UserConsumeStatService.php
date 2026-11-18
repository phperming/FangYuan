<?php

namespace app\api\service;


use think\Cache;
use think\facade\Db;
use think\Exception;
use think\Validate;

/**
 * 用户消费统计数据脚本
 */
class UserConsumeStatService extends BaseService
{

    private $log_class = 'UserConsumeStatService';

    private $date;

    public function __construct($date = '')
    {
        if ($date) {
            $this->date = $date;
        } else {
            // 默认处理前一天的数据
            $this->date = date('Y-m-d', strtotime('-1 days'));;
        }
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
        // 时间范围
        $begin_time = strtotime($this->date);
        $end_time = $begin_time + 86400 - 1;

        this_log("{$this->log_class} 用户消费统计数据脚本，正在处理数据，日期：{$this->date}");

        // 先查询所有用户
        $users = Db::table('user')->field('id')->select()->toArray();

        // 查询时间范围内
        $rechargeWhere = " order_time >= {$begin_time} and order_time <= {$end_time}";
        // 计算前一天的时候不能等于
        $minWhere = " order_time < {$begin_time}";
        // 计算当天最后的数据
        $maxWhere = " order_time <= {$end_time}";

        // 查询前一天剩余积分
        $minSql = "SELECT
                    r.* 
                FROM
                    ( SELECT SUBSTRING_INDEX( GROUP_CONCAT( id ORDER BY id DESC ), ',', 1 ) AS minid FROM user_recharge where {$minWhere} GROUP BY user_id ) t
                    LEFT JOIN user_recharge r ON r.id = t.minid 
                ORDER BY
                    r.id DESC";

        $minData = Db::query($minSql);

        $minMap = [];
        foreach ($minData as $minDatum) {
            $minMap[$minDatum['user_id']] = $minDatum;
        }

        // 当天消费积分
        $consumeSql = "select user_id, sum(integral) as total_integral 
                        from user_recharge 
                        where {$rechargeWhere} and type in (2, 3)
                        group by user_id";
        $consumeData = Db::query($consumeSql);

        $consumeMap = [];
        foreach ($consumeData as $consumeDatum) {
            $consumeMap[$consumeDatum['user_id']] = $consumeDatum;
        }

        // 当天剩余积分等数据
        $maxSql = "SELECT
                            r.* 
                        FROM
                            ( SELECT SUBSTRING_INDEX( GROUP_CONCAT( id ORDER BY id DESC ), ',', 1 ) AS maxid FROM user_recharge where {$maxWhere} GROUP BY user_id ) t
                            LEFT JOIN user_recharge r ON r.id = t.maxid 
                        ORDER BY
                            r.id DESC";

        $maxData = Db::query($maxSql);

        $maxMap = [];
        foreach ($maxData as $datum) {
            $maxMap[$datum['user_id']] = $datum;
        }

        $period = date('Y-m-d', $begin_time);
        // 循环写入数据
        foreach ($users as $user) {
            $user_id = $user['id'];

            $before_integral = $minMap[$user_id]['after_integral'] ?? 0;
            $total_integral = $consumeMap[$user_id]['total_integral'] ?? 0;
            $after_integral = $maxMap[$user_id]['after_integral'] ?? 0;

            // 积分取绝对值
            $total_integral = abs($total_integral);

            // 判断数据是否存在
            $is_exist = Db::table('user_consume_stat')
                ->where('period', $period)
                ->where('user_id', $user_id)
                ->find();
            if ($is_exist) {
                $rs = Db::table('user_consume_stat')
                    ->where('period', $period)
                    ->where('user_id', $user_id)
                    ->update([
                        'before_integral' => $before_integral,
                        'total_integral' => $total_integral,
                        'after_integral' => $after_integral,
                        'update_time' => time(),
                    ]);
            } else {
                $rs = Db::table('user_consume_stat')
                    ->insert([
                        'period' => $period,
                        'user_id' => $user_id,
                        'before_integral' => $before_integral,
                        'total_integral' => $total_integral,
                        'after_integral' => $after_integral,
                        'create_time' => time(),
                    ]);
            }

            if (!$rs) {
                this_log("{$this->log_class} 数据写入异常：period：{$period}, user_id：{$user_id}");
            }

        }
    }


}




