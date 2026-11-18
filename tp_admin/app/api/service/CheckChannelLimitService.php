<?php

namespace app\api\service;


use think\Cache;
use think\facade\Db;
use think\Exception;
use think\Validate;

/**
 * 针对渠道项目数量限制，每分钟检查渠道项目是否超过限制，以及凌晨重置数据
 */
class CheckChannelLimitService extends BaseService
{

    private $log_class = 'CheckChannelLimitService';


    public function __construct()
    {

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
        // 查询是否配置项目
        $config_limit = Db::table('channel_config_limit')
            ->where('status', 1)
            ->where('channel_limit', '>', 0)
            ->select()->toArray();

        // 查询已经限号的渠道产品，需要更新
        $limit_data = Db::table('channel_config')
            ->where('limit_pids', '<>', '')
            ->select()->toArray();

        // 已经配置的项目根据 渠道ID_产品ID 分组
        $exist_config_list = [];
        // 汇总数据, 根据渠道ID分组
        $data = [];
        foreach ($config_limit as $item) {
            $exist_config_list[$item['channel_id'] . '_' . $item['product_id']] = $item['channel_limit'];
            if (isset($data[$item['channel_id']])) {
                if (!in_array($item['product_id'], $data[$item['channel_id']])) {
                    $data[$item['channel_id']][] = $item['product_id'];
                }
            } else {
                $data[$item['channel_id']][] = $item['product_id'];
            }
        }

        foreach ($limit_data as $datum) {
            $limit_pids_arr = $datum['limit_pids'] ? explode(',', $datum['limit_pids']) : [];

            foreach ($limit_pids_arr as $value) {
                if (isset($data[$datum['id']])) {
                    if (!in_array($value, $data[$datum['id']])) {
                        $data[$datum['id']][] = $value;
                    }
                } else {
                    $data[$datum['id']][] = $value;
                }
            }
        }

        if (!$data) {
            this_log("{$this->log_class} 数据未找到，退出");
            return true;
        }

        // 查询渠道原先数据
        $old_channel = Db::table('channel_config')->column('source_type, limit_pids', 'id');

        $redis = redis_inst();

        $date = date('Ymd');

        // 标识1、2、7的渠道是否变动过
        $is_mark = 0;
        foreach ($data as $channel_id => $product_ids) {

            $source_type = $old_channel[$channel_id]['source_type'] ?? 0;
            $old_limit_pids = $old_channel[$channel_id]['limit_pids'] ?? '';

            // 最新的满足限制条件的产品
            $new_limit_pids = [];

            foreach ($product_ids as $product_id) {

                $k = $channel_id . '_' . $product_id;

                // 先判断是否存在配置文件中，不存在则说明已经删除，不用管了
                if (!isset($exist_config_list[$k])) {
                    continue;
                }

                $channel_limit = $exist_config_list[$k];

                $channel_product_limit_key = redis_kmap('channel_product_limit_key', [
                    '[CHANNEL_ID]' => $channel_id,
                    '[PRODUCT_ID]' => $product_id,
                    '[DATE]' => $date,
                ]);
                $num = $redis->get($channel_product_limit_key);

                // 已经超过限制
                if ($num >= $channel_limit) {
                    $new_limit_pids[] = $product_id;
                }

                //this_log("{$this->log_class} redis_key: {$channel_product_limit_key}, num: {$num}");
            }

            sort($new_limit_pids);
            $new_limit_pids = $new_limit_pids ? implode(',', $new_limit_pids) : '';

            // 判断是否需要更新
            if ($new_limit_pids != $old_limit_pids) {

                this_log("{$this->log_class} channel_id: {$channel_id}, 需要更新, old_limit_pids: {$old_limit_pids}, new_limit_pids: {$new_limit_pids}");

                // 更新数据库
                $rs = Db::table('channel_config')
                    ->where('id', $channel_id)
                    ->update([
                        'limit_pids' => $new_limit_pids,
                        'update_time' => time(),
                    ]);
                // 同步redis
                $this->syncRedisChannelConfigByChannelId($channel_id);
                if (in_array($source_type, $this->getBeforeSourceType())) {
                    $is_mark = 1;
                }
            }
        }
        if ($is_mark) {
            this_log("{$this->log_class} 提前拿号redis数据同步");
            // 更新提前拿号redis数据
            $this->syncRedisChannelHash();
            $this->syncRedisBeforeChannelConfig();
        }

        return true;
    }


}




