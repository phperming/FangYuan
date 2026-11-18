<?php

namespace app\api\service;


use think\Cache;
use think\facade\Db;
use think\Exception;
use think\Validate;


/**
 * 统计每小时的订单数
 */
class OrderStatHourService extends BaseService
{

    private $log_class = 'orderStatHour';


    // 日期，格式：Ymd
    private $day;


    // 统计周期，格式: YmdH
    private $period;


    // 开始时间
    private $begin_time;


    // 结束时间
    private $end_time;


    public function __construct($t = '')
    {
        if (!$t) {
            // 计算前一个小时的时间戳（即60分钟前）
            $oneHourAgoTimestamp = strtotime('-1 hour', time());
        } else {
            $oneHourAgoTimestamp = $t;
        }

        // 获取前一个小时的第一秒（即整点）
        $this->begin_time = strtotime(date('Y-m-d H:00:00', $oneHourAgoTimestamp));

        // 获取前一个小时的最后一秒
        $this->end_time = strtotime(date('Y-m-d H:59:59', $oneHourAgoTimestamp));

        // 获取 YmdH 格式的字符串
        $this->period = date('YmdH', $this->begin_time);

        $this->day = date('Ymd', $this->begin_time);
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
        // 先读取redis的数据
        $redisData = $this->getRedisData();

        // 订单统计脚本
        $this->hourStatHandle($redisData);

        // 清理3天前的redis数据
        $this->delRedisData();
    }

    /**
     * 读取redis数据
     * @param $period
     */
    public function getRedisData()
    {
        $redisData = [];

        this_log("{$this->log_class} 读取redis数据...");

        // 要查询的key
        $redis_key = "sms:hour_request*:{$this->period}:*:*";

        $fileStr = "";

        $redis = redis_inst();
        // 游标
        $cursor = null;
        // 每次取10000条数据
        $count = 10000;
        // 存储所有的key
        $allKeys = [];

        do {
            $keys = $redis->scan($cursor, $redis_key, $count);
            // 扫描结果可能返回空, 需要校验
            if ($keys !== false) {
                foreach ($keys as $key) {
                    $allKeys[] = $key;
                }
            }
        } while ($cursor > 0);

        $c = count($allKeys);

        this_log("{$this->log_class} 读取redis数据, 以获取所有key, 数量: {$c}, 批量读取中...");

        // 使用管道批量执行
        $batchSize = 1000;
        foreach (array_chunk($allKeys, $batchSize) as $batch) {

            $pipe = $redis->multi(\Redis::PIPELINE);

            foreach ($batch as $k) {
                $pipe->get($k);
            }
            // 获取并处理结果 是一个数组，返回值如 [3,5]
            $results = $pipe->exec();

            foreach ($batch as $mark => $k2) {
                $num = $results[$mark] ?? 0;
                $redisData[] = [
                    'key' => $k2,
                    'num' => $num,
                ];

                $fileStr .= "{$k2}-{$num}" . PHP_EOL;
            }

            this_log("{$this->log_class} 读取redis数据, 批量{$batchSize}读取完成.");
        }

        this_log("{$this->log_class} 读取redis数据, 全部读取完成.");

        return $redisData;
    }


    /**
     * 删除redis数据
     * @param $period
     */
    public function delRedisData()
    {
        $period_time = $this->begin_time - (72 * 3600);
        $period = date('YmdH', $period_time);

        this_log("{$this->log_class} 清理三天前的redis数据, period: {$period}...");

        // 要删除的keys
        $delKeys = [];
        // 要查询的key
        $redis_key = "sms:hour_request*:{$period}:*:*";

        $redis = redis_inst();
        // 游标
        $cursor = null;
        // 每次取10000条数据
        $count = 10000;

        do {
            $keys = $redis->scan($cursor, $redis_key, $count);
            // 扫描结果可能返回空, 需要校验
            if ($keys !== false) {
                foreach ($keys as $key) {
                    $delKeys[] = $key;
                }
            }
        } while ($cursor > 0);

        $total = count($delKeys);
        this_log("{$this->log_class} 清理三天前的redis数据, period: {$period}, 查询到需要清理{$total}条数据...");

        // 使用管道，批量删除
        $batchSize = 1000;
        foreach (array_chunk($delKeys, $batchSize) as $batch) {

            $pipe = $redis->multi(\Redis::PIPELINE);

            foreach ($batch as $k) {
                $pipe->del($k);
            }
            // 获取并处理结果 是一个数组，返回值如 [3,5]
            $results = $pipe->exec();

            this_log("{$this->log_class} 清理三天前的redis数据, 清理key: " . json_encode($batch) . ", result: " . json_encode($results));
        }

        return true;
    }


    /**
     * 每小时订单量统计处理
     */
    public function hourStatHandle($redisData)
    {
        this_log("{$this->log_class} 正在处理 {$this->period} 的数据...");

        // 获取表标识
        $order_mark_arr = getMonthByInterval($this->begin_time, $this->end_time);
        $order_mark = $order_mark_arr[0] ?? '';

        $order_table = 'order_' . $order_mark;

        $sql = "SELECT
                    product_id,
                    channel_id,
                    count( id ) AS order_num 
                FROM
                    {$order_table} 
                WHERE
                    create_time >= {$this->begin_time} 
                    AND create_time <= {$this->end_time} 
                GROUP BY
                    product_id,
                    channel_id";

        $dbData = Db::query($sql);

        // 查询渠道对应的资源方
        $channelConfigMap = Db::table('channel_config')->column('source_type', 'id');

        // 可能会出现redis数据有，DB数据没有或者DB数据有，redis数据没有的情况，所以两边数据合并

        // redis数据map  key格式：product_id:channel_id
        $redisDataMap = [];
        // redis error数据map  key格式：product_id:channel_id
        $redisErrorDataMap = [];
        // DB数据map  key格式：product_id:channel_id
        $dbDataMap = [];

        foreach ($redisData as $rv) {

            // sms:hour_request_num:2024121618:2:34
            $fullKey = $rv['key'];
            $request_num = $rv['num'];

            $fullKeyArr = explode(":", $fullKey);

            if (count($fullKeyArr) != 5) {
                continue;
            }
            $key = "{$fullKeyArr[3]}:{$fullKeyArr[4]}";
            if ($fullKeyArr[1] == "hour_request_num") {
                $redisDataMap[$key] = $request_num;
            } else {
                $redisErrorDataMap[$key] = $request_num;
            }
        }

        foreach ($dbData as $value) {

            $product_id = $value['product_id'];
            $channel_id = $value['channel_id'];

            $key = "{$product_id}:{$channel_id}";

            $dbDataMap[$key] = $value;
        }

        // 合并key
        $data = array_unique(array_merge(array_keys($redisDataMap), array_keys($dbDataMap)));

        foreach ($data as $k) {

            // $k  2:34
            $value = explode(':', $k);
            if (count($value) != 2) {
                continue;
            }

            $product_id = $value[0];
            $channel_id = $value[1];

            $order_num = $dbDataMap[$k]['order_num'] ?? 0;
            $source_type = $channelConfigMap[$channel_id] ?? 0;

            // 查询redis里面的请求数
            $request_num = $redisDataMap[$k] ?? 0;
            // 请求异常数
            $request_error_num = $redisErrorDataMap[$k] ?? 0;
            // 响应请求数 = 请求数 - 请求异常数
            $request_ok_num = $request_num - $request_error_num;
            if ($request_ok_num < 0) {
                $request_ok_num = 0;
            }

            // 判断数据是否存在
            $is_exist = Db::table("order_stat_hour")
                ->field('id')
                ->where('period', $this->period)
                ->where('product_id', $product_id)
                ->where('channel_id', $channel_id)
                ->find();

            $param = [
                'day' => $this->day,
                'period' => $this->period,
                'product_id' => $product_id,
                'channel_id' => $channel_id,
                'source_type' => $source_type,
                'order_num' => $order_num,
                'request_num' => $request_num,
                'request_error_num' => $request_error_num,
                'request_ok_num' => $request_ok_num,
            ];

            if ($is_exist) {
                // 更新
                $param['update_time'] = time();
                Db::table("order_stat_hour")
                    ->where('period', $this->period)
                    ->where('product_id', $product_id)
                    ->where('channel_id', $channel_id)
                    ->update($param);

            } else {
                // 添加
                $param['create_time'] = time();
                Db::table("order_stat_hour")
                    ->insert($param);

            }

            this_log("{$this->log_class} {$this->period} {$product_id}_{$channel_id}_{$source_type} 已处理.");
        }
    }


}




