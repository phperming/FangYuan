<?php

namespace app\api\service;


use think\Cache;
use think\facade\Db;
use think\Exception;
use think\Validate;
use Swoole\Coroutine;

/**
 * 过期订单处理
 */
class SwooleExpireOrderSourceThree extends BaseService
{

    private $log_class = 'SwooleExpireOrderSourceThree';

    private $begin_time;

    private $end_time;

    private $period_valid;

    private $task_type;

    private $task_type_arr;

    private $period_type;

    public function __construct($task_type = 3, $period_type = 2, $begin_time = '', $end_time = '')
    {
        // $period_type = 1  运行5分钟到6分钟的数据，每30秒一次
        // $period_type = 2  运行6分钟以后的数据，每分钟一次
        $this->period_type = $period_type;

        $this->period_valid = config('api.SOURCE_THREE')['period_valid'];
        if ($this->period_type == 1) {
            // 提前一分钟跑
            $this->period_valid = $this->period_valid - 60;
        } else {
            // 错开时间来跑，减1秒
            $this->period_valid = $this->period_valid - 1;
        }

        if ($begin_time) {
            $this->begin_time = $begin_time;
        } else {
            if ($this->period_type == 1) {
                // 跑一分钟数据
                $this->begin_time = time() - $this->period_valid - 60;
            } else {
                // 跑三分钟数据
                $this->begin_time = time() - $this->period_valid - 180;
            }
        }

        if ($end_time) {
            $this->end_time = $end_time;
        } else {
            $this->end_time = time() - $this->period_valid;
        }

        $this->task_type = $task_type;

        $this->task_type_arr = $task_type ? explode(',', $task_type) : [];
    }


    public function exec()
    {
        try {
            this_log("{$this->log_class} begin, task_type = {$this->task_type}, period_type = {$this->period_type}");
            $startTime = $this->microtime_float();

            $this->settle();

            $endTime = $this->microtime_float();
            this_log("{$this->log_class} end, task_type = {$this->task_type}, period_type = {$this->period_type}, execution time：" . ($endTime - $startTime) . " s");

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
        //echo date('Y-m-d H:i:s', $this->begin_time) . PHP_EOL;
        //echo date('Y-m-d H:i:s', $this->end_time) . PHP_EOL;
        //return;

        this_log("{$this->log_class} 过期订单处理, task_type = {$this->task_type}, period_type = {$this->period_type}, 开始时间：" . date('Y-m-d H:i:s', $this->begin_time) . ", 结束时间：" . date('Y-m-d H:i:s', $this->end_time));

        // 获取表标识
        $order_mark_arr = getMonthByInterval($this->begin_time, $this->end_time);

        // 循环查询满足条件的数据
        $data = [];
        foreach ($order_mark_arr as $mark) {

            $table_name = 'order_' . $mark;

            $query = Db::table($table_name)
                ->where('create_time', '>=', $this->begin_time)
                ->where('create_time', '<=', $this->end_time)
                ->where('status', 0);

            // 查询指定资源方数据
            if ($this->period_type == 1) {
                $query = $query->where('source_type', 'in', $this->task_type_arr);
            } else {
                // 6分钟以后的过期脚本，一起运行
                $query = $query->where('source_type', 'in', $this->manualReleaseSourceType());
            }
            //echo $query->fetchSql()->select();exit;
            $temp_data = $query->select()->order('id DESC')->toArray();

            $data = array_merge($data, $temp_data);
        }

        if (!$data) {
            this_log("{$this->log_class}, task_type = {$this->task_type}, period_type = {$this->period_type} 未找到满足条件的数据，退出");
            return true;
        }

        $count = count($data);

        this_log("{$this->log_class} 过期订单处理, task_type = {$this->task_type}, period_type = {$this->period_type}, 找到订单数：" . count($data) . ", 开始时间：" . date('Y-m-d H:i:s', $this->begin_time) . ", 结束时间：" . date('Y-m-d H:i:s', $this->end_time));

        // 查询渠道秘钥等信息
        $channel_config = $this->getRedisChannelConfig();

        $chan = new Coroutine\Channel($count);
        foreach ($data as $order) {

            // 使用协程方式
            Coroutine::create(function () use ($order, $channel_config, $chan) {

                // 订单处理
                $this->settleOrder($order, $channel_config, $chan);

            });
        }

        // 使用Coroutine\Channel方式，挂起等待，来一个处理一个
        for ($i = 1; $i <= $count; $i++) {
            $item = $chan->pop();
            $handleOrder = $item['order'];
            $handleApiParam = $item['api_param'];

            if (!$handleOrder || !$handleApiParam) {
                continue;
            }

            $task_id = $handleOrder['task_id'];
            //$source_task_id = $handleOrder['source_task_id'];
            //$taskstatus = $handleApiParam['taskstatus'];

            // 注意：里面涉及到的数据库ORM操作等，在协程立会报错，这里放到协程外面处理
            $rs = $this->handleOrder($handleOrder, $handleApiParam);
            if ($rs) {
                this_log("{$this->log_class} 订单过期成功，task_id: {$task_id}");
            } else {
                this_log("{$this->log_class} 订单过期失败, task_id: {$task_id}, 详细报错信息可以查询 app_api.log 文件");
            }
        }
    }


    /**
     * 单个订单处理逻辑
     * @param $order
     */
    public function settleOrder($order, $channel_config, $chan)
    {
        try {
            $task_id = $order['task_id'];
            $source_task_id = $order['source_task_id'];
            $status = $order['status'];
            $source_type = $order['source_type'];
            $channel_id = $order['channel_id'];
            $create_time = $order['create_time'];

            if ($status != 0) {
                this_log("{$this->log_class}订单已经处理过，task_id: {$task_id}, 当前状态为: {$status}");
                $chan->push([
                    'order' => '',
                    'api_param' => '',
                ]);
                return true;
            }

            if (($create_time + $this->period_valid) > time()) {
                this_log("{$this->log_class}订单未到失效期，task_id: {$task_id}, 创建时间: " . date('Y-m-d H:i:s'));
                $chan->push([
                    'order' => '',
                    'api_param' => '',
                ]);
                return true;
            }

            // 调用API code接口
            $apiChannel = [
                'channel' => $channel_config[$channel_id]['channel'] ?? '',
                'secretkey' => $channel_config[$channel_id]['secretkey'] ?? '',
            ];

            $code = -1;

            if ($code == 0) {
                // 订单成功取消
                $api_param = [
                    'taskstatus' => 2,     // 已过期
                    'vcode' => '',         // 验证码为空
                    'is_expired' => 0,
                ];

                $chan->push([
                    'order' => $order,
                    'api_param' => $api_param,
                ]);

            } else {
                // 订单不处理
                $chan->push([
                    'order' => '',
                    'api_param' => '',
                ]);

            }

        } catch (\Exception $e) {
            $chan->push([
                'order' => '',
                'api_param' => '',
            ]);
        } catch (\Throwable $throwable) {
            $chan->push([
                'order' => '',
                'api_param' => '',
            ]);
        }
    }


}




