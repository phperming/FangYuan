<?php

namespace app\api\service;


use think\Cache;
use think\facade\Db;
use think\Exception;
use think\Request;
use think\Validate;

/**
 * 订单统计脚本
 */
class OrderStatService extends BaseService
{

    private $log_class = 'OrderStatService';

    private $date;

    private $type;

    public function __construct($date = '', $type = 1)
    {
        if ($date) {
            $this->date = $date;
        } else {
            // 默认处理前一天的数据
            $this->date = date('Y-m-d', strtotime('-1 days'));
        }

        $this->type = $type;
    }


    public function exec()
    {
        try {
            this_log("{$this->log_class} type: {$this->type} begin");
            $startTime = $this->microtime_float();

            $this->settle();

            $endTime = $this->microtime_float();
            this_log("{$this->log_class} type: {$this->type} end, execution time：" . ($endTime - $startTime) . " s");

        } catch (\Exception $exception) {

            this_log("{$this->log_class} type: {$this->type} Script execution exception:" . $exception->getMessage());
            this_log("{$this->log_class} type: {$this->type} Script execution exception File:" . $exception->getFile() . " Line:" . $exception->getLine());
            this_log("{$this->log_class} type: {$this->type} Script execution exception:" . $exception->getTraceAsString());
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

        // 获取表标识
        $order_mark_arr = getMonthByInterval($begin_time, $end_time);
        $order_mark = $order_mark_arr[0] ?? '';

        $order_table = 'order_' . $order_mark;

        $period = date('Ymd', $begin_time);

        // 先获取redis的数据，存到文件中，下次直接读取
        $redisData = $this->getRedisData($period);

        if ($this->type == 1) {
            // 订单统计脚本
            $this->countryHandleNew($redisData, $order_table, $begin_time, $end_time, $period);
        } else {
            // 统计订单实际国家
            $this->realCountryHandelNew($redisData, $order_table, $begin_time, $end_time, $period);

            // 清理3天前的redis数据
            $this->delRedisData($begin_time);
        }

        // 如果是跑当天数据，则跑完后需要删除redis文件数据
        $nowDay = date('Ymd', time());
        if ($period == $nowDay) {
            this_log("{$this->log_class} type: {$this->type} 跑当天数据，删除redis同步文件...");
            $sync_file_full_url = root_path("public") . 'log/' . date('Ymd') . "/request_redis.txt";
            if (file_exists($sync_file_full_url)) {
                $rs = unlink($sync_file_full_url);
                this_log("{$this->log_class} type: {$this->type} 跑当天数据，删除redis同步文件, 文件已删除{$rs}");
            }
        }
    }



    /**
     * 读取redis数据
     * @param $period
     */
    public function delRedisData($begin_time)
    {
        $period_time = $begin_time - (72 * 3600);
        $period = date('Ymd', $period_time);

        this_log("{$this->log_class} type: {$this->type} 清理三天前的redis数据, period: {$period}...");

        // 要删除的keys
        $delKeys = [];
        // 要查询的key
        $redis_key = "sms:user_request*:{$period}:*:*:*:*";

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
        this_log("{$this->log_class} type: {$this->type} 清理三天前的redis数据, period: {$period}, 查询到需要清理{$total}条数据...");

        // 使用管道，批量删除
        $batchSize = 1000;
        foreach (array_chunk($delKeys, $batchSize) as $batch) {

            $pipe = $redis->multi(\Redis::PIPELINE);

            foreach ($batch as $k) {
                $pipe->del($k);
            }
            // 获取并处理结果 是一个数组，返回值如 [3,5]
            $results = $pipe->exec();

            this_log("{$this->log_class} type: {$this->type} 清理三天前的redis数据, 清理key: " . json_encode($batch) . ", result: " . json_encode($results));
        }

        return true;
    }



    /**
     * 读取redis数据
     * @param $period
     */
    public function getRedisData($period)
    {
        this_log("{$this->log_class} type: {$this->type} 获取redis同步数据...");

        // 先判断文件是否存在
        $path = root_path("public") . 'log/' . date('Ymd');
        !file_exists($path) && @mkdir($path, 0755, true);
        $sync_file_url = 'log/' . date('Ymd') . "/request_redis.txt";
        $sync_file_full_url = root_path("public") . $sync_file_url;

        $redisData = [];
        if (file_exists($sync_file_full_url)) {

            this_log("{$this->log_class} type: {$this->type} 检测到文件已存在，直接读取文件数据...");

            $tempRedisData = getFileData($sync_file_url);
            foreach ($tempRedisData as $v) {
                // 按照_分割
                $v_arr = explode('-', $v);
                if (count($v_arr) == 2) {
                    $redisData[] = [
                        'key' => $v_arr[0],
                        'num' => $v_arr[1],
                    ];
                }
            }

            if (!$redisData) {
                this_log("{$this->log_class} type: {$this->type} 检测到文件已存在，读取文件数据为空...");
            }
        }

        if (!$redisData) {

            this_log("{$this->log_class} type: {$this->type} 读取redis数据...");

            // 要查询的key
            $redis_key = "sms:user_request*:{$period}:*:*:*:*";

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

            this_log("{$this->log_class} type: {$this->type} 读取redis数据, 以获取所有key, 数量: {$c}, 批量读取中...");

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

                this_log("{$this->log_class} type: {$this->type} 读取redis数据, 批量{$batchSize}读取完成.");
            }

            this_log("{$this->log_class} type: {$this->type} 读取redis数据, 全部读取完成.");

            if ($fileStr) {
                // 写入文件
                writeFile($sync_file_url, $fileStr);
                this_log("{$this->log_class} type: {$this->type} 读取redis数据, 文件写入成功, url: {$sync_file_url}");
            }
        }

        return $redisData;
    }


    /**
     * 订单统计脚本（新）
     */
    public function countryHandleNew($redisData, $order_table, $begin_time, $end_time, $period)
    {
        this_log("{$this->log_class} type: {$this->type} 订单统计脚本，正在处理数据，日期：{$this->date}");

        $sql = "SELECT
                    user_id,
                    product_id,
                    channel_id,
                    country_code,
                    count( id ) AS order_num,
                    sum(IF( `status` = 1, 1, 0 )) AS success_num,
                    sum( integral - return_integral ) AS total_integral 
                FROM
                    {$order_table} 
                WHERE
                    create_time >= {$begin_time} 
                    AND create_time <= {$end_time} 
                    AND status < 4 
                GROUP BY
                    user_id,
                    product_id,
                    channel_id,
                    country_code";

        $dbData = Db::query($sql);

        $this->handle($redisData, $dbData, $period, "order_stat");
    }


    /**
     * 统计订单实际国家
     */
    public function realCountryHandelNew($redisData, $order_table, $begin_time, $end_time, $period)
    {
        this_log("{$this->log_class} type: {$this->type} 统计订单实际国家，正在处理数据，日期：{$this->date}");

        // 统计订单实际国家
        $sql = "SELECT
                    user_id,
                    product_id,
                    channel_id,
                    real_country_code as country_code,
                    count( id ) AS order_num,
                    sum(IF( `status` = 1, 1, 0 )) AS success_num,
                    sum( integral - return_integral ) AS total_integral 
                FROM
                    {$order_table} 
                WHERE
                    create_time >= {$begin_time} 
                    AND create_time <= {$end_time} 
                    AND real_country_code <> '' 
                GROUP BY
                    user_id,
                    product_id,
                    channel_id,
                    real_country_code";

        $dbData = Db::query($sql);

        $this->handle($redisData, $dbData, $period, "order_aa_stat");
    }


    /**
     * 数据统一处理
     */
    public function handle($redisData, $dbData, $period, $stat_table_name)
    {
        if ($this->type == 1) {
            $log = "订单统计脚本";
        } else {
            $log = "统计订单实际国家";
        }

        // 查询渠道对应的资源方
        $channelConfigMap = Db::table('channel_config')->column('source_type', 'id');

        // 可能会出现redis数据有，DB数据没有或者DB数据有，redis数据没有的情况，所以两边数据合并

        // redis数据map  key格式：user_id:product_id:channel_id:country_code
        $redisDataMap = [];
        // redis error数据map  key格式：user_id:product_id:channel_id:country_code
        $redisErrorDataMap = [];
        // DB数据map  key格式：user_id:product_id:channel_id:country_code
        $dbDataMap = [];

        foreach ($redisData as $rv) {

            // sms:user_request_error_num:20241202:10004:2:34:AA
            $fullKey = $rv['key'];
            $request_num = $rv['num'];

            $fullKeyArr = explode(":", $fullKey);

            if (count($fullKeyArr) != 7) {
                continue;
            }
            $key = "{$fullKeyArr[3]}:{$fullKeyArr[4]}:{$fullKeyArr[5]}:{$fullKeyArr[6]}";
            if ($fullKeyArr[1] == "user_request_num") {
                $redisDataMap[$key] = $request_num;
            } else {
                $redisErrorDataMap[$key] = $request_num;
            }
        }

        foreach ($dbData as $value) {

            $user_id = $value['user_id'];
            $product_id = $value['product_id'];
            $channel_id = $value['channel_id'];
            $country_code = $value['country_code'];

            if ($this->type == 1) {
                // 如果国家为空，则默认AA
                if (!$country_code) {
                    $country_code = 'AA';
                }
            } else {
                if (!$country_code) {
                    continue;
                }
            }
            // 国家大写
            $country_code = strtoupper($country_code);

            $key = "{$user_id}:{$product_id}:{$channel_id}:{$country_code}";

            $dbDataMap[$key] = $value;
        }

        // 合并key
        $data = array_unique(array_merge(array_keys($redisDataMap), array_keys($dbDataMap)));
        foreach ($data as $k) {

            // $k  10004:2:34:AA
            $value = explode(':', $k);
            if (count($value) != 4) {
                continue;
            }

            $user_id = $value[0];
            $product_id = $value[1];
            $channel_id = $value[2];
            $country_code = $value[3];
            // 资源方ID
            $source_type = $channelConfigMap[$channel_id] ?? 0;

            // 去除AA
            if ($this->type == 2 && $country_code == 'AA') {
                continue;
            }

            $order_num = $dbDataMap[$k]['order_num'] ?? 0;
            $success_num = $dbDataMap[$k]['success_num'] ?? 0;
            $fail_num = $order_num - $success_num;
            $success_ratio = $order_num > 0 ? bcmul(bcdiv($success_num, $order_num, 4), 100, 2) . '%' : '0%';
            $total_integral = $dbDataMap[$k]['total_integral'] ?? 0;

            // 查询redis里面的请求数
            $request_num = $redisDataMap[$k] ?? 0;
            // 请求异常数
            $request_error_num = $redisErrorDataMap[$k] ?? 0;
            // 响应请求数 = 请求数 - 请求异常数
            $request_ok_num = $request_num - $request_error_num;
            if ($request_ok_num < 0) {
                $request_ok_num = 0;
            }
            // 请求成功率 = 生成订单数/请求响应数
            $request_ratio = $request_ok_num > 0 ? bcmul(bcdiv($order_num, $request_ok_num, 4), 100, 2) . '%' : '0%';
            // 响应请求率 = 响应请求数/请求数；数据按百分比呈现，保留两位小数。
            $request_ok_ratio = $request_num > 0 ? bcmul(bcdiv($request_ok_num, $request_num, 4), 100, 2) . '%' : '0%';

            // 判断数据是否存在
            $is_exist = Db::table($stat_table_name)
                ->field('id')
                ->where('period', $period)
                ->where('user_id', $user_id)
                ->where('product_id', $product_id)
                ->where('channel_id', $channel_id)
                ->where('country_code', $country_code)
                ->find();

            $param = [
                'period' => $period,
                'user_id' => $user_id,
                'product_id' => $product_id,
                'channel_id' => $channel_id,
                'country_code' => $country_code,
                'source_type' => $source_type,
                'request_num' => $request_num,
                'request_error_num' => $request_error_num,
                'request_ok_num' => $request_ok_num,
                'order_num' => $order_num,
                'success_num' => $success_num,
                'fail_num' => $fail_num,
                'success_ratio' => $success_ratio,
                'request_ratio' => $request_ratio,
                'request_ok_ratio' => $request_ok_ratio,
                'total_integral' => $total_integral,
            ];

            if ($is_exist) {
                // 更新
                $param['update_time'] = time();
                Db::table($stat_table_name)
                    ->where('period', $period)
                    ->where('user_id', $user_id)
                    ->where('product_id', $product_id)
                    ->where('channel_id', $channel_id)
                    ->where('country_code', $country_code)
                    ->update($param);

            } else {
                // 添加
                $param['create_time'] = time();
                Db::table($stat_table_name)
                    ->insert($param);

            }

            this_log("{$this->log_class} type: {$this->type} {$log}，{$k} 已处理.");
        }
    }





    ///**
    // * 订单统计脚本
    // */
    //public function countryHandle($order_table, $begin_time, $end_time, $period)
    //{
    //    this_log("{$this->log_class} type: {$this->type} 订单统计脚本，正在处理数据，日期：{$this->date}");
    //
    //    $sql = "SELECT
    //                user_id,
    //                product_id,
    //                channel_id,
    //                country_code,
    //                count( id ) AS order_num,
    //                sum(IF( `status` = 1, 1, 0 )) AS success_num,
    //                sum( integral - return_integral ) AS total_integral
    //            FROM
    //                {$order_table}
    //            WHERE
    //                create_time >= {$begin_time}
    //                AND create_time <= {$end_time}
    //                AND status < 4
    //            GROUP BY
    //                user_id,
    //                product_id,
    //                channel_id,
    //                country_code";
    //
    //    $data = Db::query($sql);
    //
    //    $redis = redis_inst();
    //
    //    foreach ($data as $key => $value) {
    //
    //        $user_id = $value['user_id'];
    //        $product_id = $value['product_id'];
    //        $channel_id = $value['channel_id'];
    //        $country_code = $value['country_code'];
    //        // 如果国家为空，则默认AA
    //        if (!$country_code) {
    //            $country_code = 'AA';
    //        }
    //        // 国家大写
    //        $country_code = strtoupper($country_code);
    //
    //        $order_num = $value['order_num'];
    //        $success_num = $value['success_num'];
    //        $fail_num = $order_num - $success_num;
    //        $success_ratio = $order_num > 0 ? bcmul(bcdiv($success_num, $order_num, 4), 100, 2) . '%' : '0%';
    //        $total_integral = $value['total_integral'];
    //
    //        // 查询redis里面的请求数
    //        $user_request_num_key = redis_kmap('user_request_num_key', [
    //            '[PERIOD]' => $period,
    //            '[USER_ID]' => $user_id,
    //            '[PRODUCT_ID]' => $product_id,
    //            '[CHANNEL_ID]' => $channel_id,
    //            '[COUNTRY_CODE]' => $country_code,
    //        ]);
    //        $request_num = $redis->get($user_request_num_key);
    //        // 请求成功率
    //        $request_ratio = $request_num > 0 ? bcmul(bcdiv($order_num, $request_num, 4), 100, 2) . '%' : '0%';
    //
    //        // 判断数据是否存在
    //        $is_exist = Db::table('order_stat')
    //            ->field('id')
    //            ->where('period', $period)
    //            ->where('user_id', $user_id)
    //            ->where('product_id', $product_id)
    //            ->where('channel_id', $channel_id)
    //            ->where('country_code', $country_code)
    //            ->find();
    //
    //        $param = [
    //            'period' => $period,
    //            'user_id' => $user_id,
    //            'product_id' => $product_id,
    //            'channel_id' => $channel_id,
    //            'country_code' => $country_code,
    //            'request_num' => $request_num,
    //            'order_num' => $order_num,
    //            'success_num' => $success_num,
    //            'fail_num' => $fail_num,
    //            'success_ratio' => $success_ratio,
    //            'request_ratio' => $request_ratio,
    //            'total_integral' => $total_integral,
    //        ];
    //
    //        if ($is_exist) {
    //            // 更新
    //            $param['update_time'] = time();
    //            Db::table('order_stat')
    //                ->where('period', $period)
    //                ->where('user_id', $user_id)
    //                ->where('product_id', $product_id)
    //                ->where('channel_id', $channel_id)
    //                ->where('country_code', $country_code)
    //                ->update($param);
    //
    //        } else {
    //            // 添加
    //            $param['create_time'] = time();
    //            Db::table('order_stat')
    //                ->insert($param);
    //
    //        }
    //    }
    //}
    //
    //
    ///**
    // * 统计订单实际国家
    // */
    //public function realCountryHandel($order_table, $begin_time, $end_time, $period)
    //{
    //    this_log("{$this->log_class} type: {$this->type} 统计订单实际国家，正在处理数据，日期：{$this->date}");
    //
    //    // 统计订单实际国家
    //    $sql = "SELECT
    //                user_id,
    //                product_id,
    //                channel_id,
    //                real_country_code,
    //                count( id ) AS order_num,
    //                sum(IF( `status` = 1, 1, 0 )) AS success_num,
    //                sum( integral - return_integral ) AS total_integral
    //            FROM
    //                {$order_table}
    //            WHERE
    //                create_time >= {$begin_time}
    //                AND create_time <= {$end_time}
    //                AND real_country_code <> ''
    //            GROUP BY
    //                user_id,
    //                product_id,
    //                channel_id,
    //                real_country_code";
    //
    //    $data = Db::query($sql);
    //
    //    $redis = redis_inst();
    //
    //    foreach ($data as $key => $value) {
    //
    //        $user_id = $value['user_id'];
    //        $product_id = $value['product_id'];
    //        $channel_id = $value['channel_id'];
    //        $real_country_code = $value['real_country_code'];
    //        // 如果国家为空，则退出
    //        if (!$real_country_code) {
    //            continue;
    //        }
    //        // 国家大写
    //        $real_country_code = strtoupper($real_country_code);
    //
    //        $order_num = $value['order_num'];
    //        $success_num = $value['success_num'];
    //        $fail_num = $order_num - $success_num;
    //        $success_ratio = $order_num > 0 ? bcmul(bcdiv($success_num, $order_num, 4), 100, 2) . '%' : '0%';
    //        $total_integral = $value['total_integral'];
    //
    //        // 查询redis里面的请求数
    //        $user_request_num_key = redis_kmap('user_request_num_key', [
    //            '[PERIOD]' => $period,
    //            '[USER_ID]' => $user_id,
    //            '[PRODUCT_ID]' => $product_id,
    //            '[CHANNEL_ID]' => $channel_id,
    //            '[COUNTRY_CODE]' => $real_country_code,
    //        ]);
    //        $request_num = $redis->get($user_request_num_key);
    //        // 请求成功率
    //        $request_ratio = $request_num > 0 ? bcmul(bcdiv($order_num, $request_num, 4), 100, 2) . '%' : '0%';
    //
    //        // 判断数据是否存在
    //        $is_exist = Db::table('order_aa_stat')
    //            ->field('id')
    //            ->where('period', $period)
    //            ->where('user_id', $user_id)
    //            ->where('product_id', $product_id)
    //            ->where('channel_id', $channel_id)
    //            ->where('country_code', $real_country_code)
    //            ->find();
    //
    //        $param = [
    //            'period' => $period,
    //            'user_id' => $user_id,
    //            'product_id' => $product_id,
    //            'channel_id' => $channel_id,
    //            'country_code' => $real_country_code,
    //            'request_num' => $request_num,
    //            'order_num' => $order_num,
    //            'success_num' => $success_num,
    //            'fail_num' => $fail_num,
    //            'success_ratio' => $success_ratio,
    //            'request_ratio' => $request_ratio,
    //            'total_integral' => $total_integral,
    //        ];
    //
    //        if ($is_exist) {
    //            // 更新
    //            $param['update_time'] = time();
    //            Db::table('order_aa_stat')
    //                ->where('period', $period)
    //                ->where('user_id', $user_id)
    //                ->where('product_id', $product_id)
    //                ->where('channel_id', $channel_id)
    //                ->where('country_code', $real_country_code)
    //                ->update($param);
    //
    //        } else {
    //            // 添加
    //            $param['create_time'] = time();
    //            Db::table('order_aa_stat')
    //                ->insert($param);
    //
    //        }
    //    }
    //}


}




