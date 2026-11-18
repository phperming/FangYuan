<?php

namespace app\api\service;


use think\Cache;
use think\facade\Db;
use think\Exception;
use think\Validate;

/**
 * 过期订单处理
 */
class ExpireOrderService extends BaseService
{

    private $log_class = 'ExpireOrderService';

    private $crontab_key = 'ExpireOrderServiceKey';

    private $begin_time;

    private $end_time;

    private $period_valid;

    private $type;

    // 单次批量处理数量
    private $batchNum = 1500;

    public function __construct($begin_time = '', $end_time = '', $type = 1)
    {
        $this->period_valid = config('api.SOURCE_TWO')['period_valid'];

        if ($begin_time) {
            $this->begin_time = $begin_time;
        } else {
            // 防止漏数据，时间往前提一点，跑70秒数据
            $this->begin_time = time() - $this->period_valid - 70;
        }

        if ($end_time) {
            $this->end_time = $end_time;
        } else {
            $this->end_time = time() - $this->period_valid;
        }

        $this->type = $type;
    }


    public function exec()
    {
        try {
            this_log("{$this->log_class} begin, type = {$this->type}");
            $startTime = $this->microtime_float();

            $this->settle();

            $endTime = $this->microtime_float();
            this_log("{$this->log_class} end, type = {$this->type}, execution time：" . ($endTime - $startTime) . " s");

        } catch (\Exception $exception) {

            this_log("{$this->log_class} Script execution exception:" . $exception->getMessage());
            this_log("{$this->log_class} Script execution exception File:" . $exception->getFile() . " Line:" . $exception->getLine());
            this_log("{$this->log_class} Script execution exception:" . $exception->getTraceAsString());
        }
    }
    
    public function execBak()
    {
        try {
            this_log("{$this->log_class} begin, type = {$this->type}");
            $startTime = $this->microtime_float();

            $this->settleBak();

            $endTime = $this->microtime_float();
            this_log("{$this->log_class} end, type = {$this->type}, execution time：" . ($endTime - $startTime) . " s");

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
        // 获取表标识
        $order_mark_arr = getMonthByInterval($this->begin_time, $this->end_time);

        // 循环查询满足条件的数据
        $data = [];
        foreach ($order_mark_arr as $mark) {

            $table_name = 'order_' . $mark;

            $temp_data = Db::table($table_name)
                ->where('create_time', '>=', $this->begin_time)
                ->where('create_time', '<=', $this->end_time)
                ->where('status', 0);

            if ($this->type == 1 && $this->manualReleaseSourceType()) {
                // 如果type为1，则排除需要手动释放的资源方
                $temp_data = $temp_data->where('source_type', 'not in', $this->manualReleaseSourceType());
            }

            $temp_data = $temp_data->order('id DESC')->select()->toArray();
	    
	    $data = array_merge($data, $temp_data);
	}

        if (!$data) {
            this_log("{$this->log_class}, type = {$this->type} 未找到满足条件的数据，退出");
            return true;
        }

        this_log("{$this->log_class} 过期订单处理, type = {$this->type}, 找到订单数：" . count($data) . ", 开始时间：" . date('Y-m-d H:i:s', $this->begin_time) . ", 结束时间：" . date('Y-m-d H:i:s', $this->end_time));

        // 为防止数据量太大，批量处理
        $chunkData = array_chunk($data, $this->batchNum);

        foreach ($chunkData as $chunkDatum) {

            // 存储需要同步redis的订单数据，批量一次性同步
            $syncRedisData = [];

            $user_ids = array_unique(array_column($chunkDatum, 'user_id'));

            foreach ($user_ids as $temp_user_id) {

                // 启动事务
                Db::startTrans();
                try {

                    // 走预处理逻辑，存储要更新的用户信息，用户uid_日期 => 要修改的积分数
                    $beforeUserUpdateData = [];
                    foreach ($chunkDatum as $order) {

                        if ($order['user_id'] != $temp_user_id) {
                            continue;
                        }

                        // 订单处理，单个处理
                        $result = $this->settleOrder($order);
                        if ($result) {
                            $user_id = $result['user_id'];
                            $return_integral = $result['return_integral'];
                            $day = $result['day'];
                            $is_before_order = $result['is_before_order'];
                            $sync_redis_order = $result['sync_redis_order'] ?? [];
                            if ($sync_redis_order) {
                                $syncRedisData[] = $sync_redis_order;
                            }

                            if ($user_id && $return_integral) {
                                $unique_key = $user_id . '_' . $day;

                                if ($is_before_order) {    // 是预处理逻辑的订单
                                    if (isset($beforeUserUpdateData[$unique_key])) {
                                        $beforeUserUpdateData[$unique_key] = $beforeUserUpdateData[$unique_key] + $return_integral;
                                    } else {
                                        $beforeUserUpdateData[$unique_key] = $return_integral;
                                    }
                                }
                            }
                        }

                    }

                    // 走预处理逻辑, 批量更新用户积分，区分日期，同一天的生成一条数据
                    foreach ($beforeUserUpdateData as $key2 => $up_total_integral2) {
                        $key_arr_2 = explode('_', $key2);
                        $up_user_id_2 = $key_arr_2[0];

                        // 用户冻结积分减
                        $this->setRedisUserFreezingIntegral($up_user_id_2, $up_total_integral2, 'DECRBY');
                    }

                    // 提交事务
                    Db::commit();

                    this_log("{$this->log_class} 返还积分成功, type = {$this->type}, 预处理逻辑：" . json_encode($beforeUserUpdateData));

                } catch (\Exception $e) {
                    // 回滚事务
                    Db::rollback();

                    this_log("{$this->log_class} 批量返还积分失败, type = {$this->type}, " . $e->getMessage());
                }
            }
            if ($syncRedisData) {
                $sync_results = $this->syncRedisOrderPipe($syncRedisData);
                this_log("{$this->log_class} 批量同步redis订单数据成功, 成功数: " . count($sync_results) . ", result: " . json_encode($sync_results));
            }

            this_log("{$this->log_class} 批量返还积分成功{$this->batchNum}");
        }

        return true;
    }


    public function settleBak()
    {
        // 获取表标识
        //$order_mark_arr = getMonthByInterval($this->begin_time, $this->end_time);

        // 循环查询满足条件的数据
        $data = [];
        //foreach ($order_mark_arr as $mark) {

            $table_name = 'order_202606';

            $temp_data = Db::table($table_name)
                //->where('create_time', '>=', $this->begin_time)
                //->where('create_time', '<=', 1781057075)
                ->where('status', 0);

            //if ($this->type == 1 && $this->manualReleaseSourceType()) {
                // 如果type为1，则排除需要手动释放的资源方
            //    $temp_data = $temp_data->where('source_type', 'not in', $this->manualReleaseSourceType());
            //}

            $temp_data = $temp_data->order('id DESC')->select()->toArray();

            $data = array_merge($data, $temp_data);
        //}

        if (!$data) {
            this_log("{$this->log_class}, type = {$this->type} 未找到满足条件的数据，退出");
            return true;
        }

        this_log("{$this->log_class} 过期订单处理, type = {$this->type}, 找到订单数：" . count($data) . ", 开始时间：" . date('Y-m-d H:i:s', $this->begin_time) . ", 结束时间：" . date('Y-m-d H:i:s', $this->end_time));

        // 为防止数据量太大，批量处理
        $chunkData = array_chunk($data, $this->batchNum);

        foreach ($chunkData as $chunkDatum) {

            // 存储需要同步redis的订单数据，批量一次性同步
            $syncRedisData = [];

            $user_ids = array_unique(array_column($chunkDatum, 'user_id'));

            foreach ($user_ids as $temp_user_id) {

                // 启动事务
                Db::startTrans();
                try {

                    // 走预处理逻辑，存储要更新的用户信息，用户uid_日期 => 要修改的积分数
                    $beforeUserUpdateData = [];
                    foreach ($chunkDatum as $order) {

                        if ($order['user_id'] != $temp_user_id) {
                            continue;
                        }

                        // 订单处理，单个处理
                        $result = $this->settleOrder($order);
                        if ($result) {
                            $user_id = $result['user_id'];
                            $return_integral = $result['return_integral'];
                            $day = $result['day'];
                            $is_before_order = $result['is_before_order'];
                            $sync_redis_order = $result['sync_redis_order'] ?? [];
                            if ($sync_redis_order) {
                                $syncRedisData[] = $sync_redis_order;
                            }

                            if ($user_id && $return_integral) {
                                $unique_key = $user_id . '_' . $day;

                                if ($is_before_order) {    // 是预处理逻辑的订单
                                    if (isset($beforeUserUpdateData[$unique_key])) {
                                        $beforeUserUpdateData[$unique_key] = $beforeUserUpdateData[$unique_key] + $return_integral;
                                    } else {
                                        $beforeUserUpdateData[$unique_key] = $return_integral;
                                    }
                                }
                            }
                        }

                    }

                    // 走预处理逻辑, 批量更新用户积分，区分日期，同一天的生成一条数据
                    foreach ($beforeUserUpdateData as $key2 => $up_total_integral2) {
                        $key_arr_2 = explode('_', $key2);
                        $up_user_id_2 = $key_arr_2[0];

                        // 用户冻结积分减
                        $this->setRedisUserFreezingIntegral($up_user_id_2, $up_total_integral2, 'DECRBY');
                    }

                    // 提交事务
                    Db::commit();

                    this_log("{$this->log_class} 返还积分成功, type = {$this->type}, 预处理逻辑：" . json_encode($beforeUserUpdateData));

                } catch (\Exception $e) {
                    // 回滚事务
                    Db::rollback();

                    this_log("{$this->log_class} 批量返还积分失败, type = {$this->type}, " . $e->getMessage());
                }
            }
            if ($syncRedisData) {
                $sync_results = $this->syncRedisOrderPipe($syncRedisData);
                this_log("{$this->log_class} 批量同步redis订单数据成功, 成功数: " . count($sync_results) . ", result: " . json_encode($sync_results));
            }

            this_log("{$this->log_class} 批量返还积分成功{$this->batchNum}");
        }

        return true;
    }



    /**
     * 单个订单处理逻辑
     * @param $order
     */
    public function settleOrder($order)
    {
        try {
            // 表名
            $table_name = $order['table_name'];
            $task_id = $order['task_id'];
            $status = $order['status'];
            $create_time = $order['create_time'];
            $order_integral = $order['integral'];
            $user_id = $order['user_id'];
            $phone = $order['phone'];
            $product_id = $order['product_id'];
            $source_type = $order['source_type'];

            if ($status != 0) {
                this_log("订单已经处理过，task_id: {$task_id}, 当前状态为: {$status}");
                return true;
            }

            if (($create_time + $this->period_valid) > time()) {
                this_log("订单未到失效期，task_id: {$task_id}, 创建时间: " . date('Y-m-d H:i:s'));
                return true;
            }

            // 订单过期处理逻辑
            $api_status = 2;       // 过期
            $vcode = '';           // 验证码为空

            // 订单修改参数
            $updateOrderParam = [
                'phone_code' => $vcode,
                'status' => $api_status,
                'update_time' => time(),
            ];
            if (in_array($api_status, ['2', '3'])) {
                // 返还积分
                $updateOrderParam['return_integral'] = $order_integral;
            }

            // 2、为预防并发问题，先订单修改成功后才处理以下逻辑
            $ors = Db::table($table_name)
                ->where('task_id', $task_id)
                ->where('status', 0)
                ->update($updateOrderParam);
            if (!$ors) {
                throw new Exception("修改订单状态失败");
            }

            // 先判断是否是order_before表中预扣款数据
            $before_rs = Db::table('order_before')
                ->where('task_id', $task_id)
                ->update([
                    'status' => 2,     // 状态，0预扣款，1成功扣款，2订单取消或过期等
                    'update_time' => time(),
                ]);
            if (!$before_rs) {
                throw new Exception("order_before表状态修改失败");
            }

            if ($source_type == 8) {
                // 如果是资源方八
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

            // 4、同步redis数据
            // 优化，这里不查询数据库
            //$new_order = Db::table($table_name)->where('task_id', $task_id)->find();
            $new_order = $order;
            // 订单修改参数
            $new_order['phone_code'] = $vcode;
            $new_order['status'] = $api_status;
            $new_order['update_time'] = time();
            $new_order['return_integral'] = $order_integral;

            // 2024.12.4 修改：这里先不同步redis，后面批量同步redis
            //$this->syncRedisOrder($new_order);

            this_log("订单过期逻辑处理成功，task_id: {$task_id}");

            return [
                'user_id' => $user_id,
                'return_integral' => $order_integral,
                'day' => date('Ymd', $create_time),
                'is_before_order' => $before_rs,
                'sync_redis_order' => $new_order,
            ];

        } catch (\Exception $e) {
            this_log("订单过期逻辑处理失败, task_id: {$task_id}，" . $e->getMessage());
            return false;
        }
    }


}




