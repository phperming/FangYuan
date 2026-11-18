<?php

namespace app\api\service;


use think\Cache;
use think\Exception;

/**
 * 删除redis数据
 */
class DeleteLimitRedisService extends BaseService
{

    private $log_class = 'DeleteLimitRedisService';


    public function __construct()
    {

    }


    public function exec()
    {
        $redis_key = "sms:before_limit_num:*";

        $redis = redis_inst();

        // 游标
        $cursor = null;
        // 每次取10000条数据
        $count = 10000;
        // 删除数量
        $delete_count = 0;
        // 第几次扫描
        $i = 0;

        do {
            $keys = $redis->scan($cursor, $redis_key, $count);
            // 扫描结果可能返回空, 需要校验
            if ($keys !== false) {
                foreach ($keys as $key) {

                    // sms:before_limit_num:10038:1709479740
                    $ex_key = explode(":", $key);
                    if (count($ex_key) == 4) {
                        $ex_time = $ex_key[3] ?? 0;
                        if ($ex_time < time()) {
                            $redis->del($key);
                            $delete_count += 1;

                            this_log("{$this->log_class} delete: {$key}");
                        }
                    }
                }
            }

            $i++;

            this_log("{$this->log_class} delete scan: {$i}");

        } while ($cursor > 0);

        this_log("{$this->log_class} delete count: {$delete_count}");

    }

}




