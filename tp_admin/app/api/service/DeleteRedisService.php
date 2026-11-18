<?php

namespace app\api\service;


use think\Cache;
use think\Exception;

/**
 * 删除redis数据
 */
class DeleteRedisService extends BaseService
{

    private $log_class = 'DeleteRedisService';


    // 删除指定键
    private $keys;


    // 要删除的全部键
    private $allKey = [
        'sms:channel_config',
        'sms:user:*',
        'sms:user_products_price:*',
        'sms:country',
        'sms:user_order:*',
        'sms:user_channel_count:*',
    ];


    public function __construct($keys = '')
    {
        $this->keys = $keys;
    }


    public function exec()
    {
        if ($this->keys) {
            $need_delete_key = explode(',', $this->keys);
        } else {
            $need_delete_key = $this->allKey;
        }

        $redis = redis_inst();

        // 本次删除总数量
        $total_delete = 0;
        // 循环删除键值
        foreach ($need_delete_key as $delete_key) {
            // 替换参数
            $redis_key = $delete_key;

            // 游标
            $cursor = null;
            // 每次取10000条数据
            $count = 10000;
            // 删除数量
            $delete_count = 0;

            do {
                $keys = $redis->scan($cursor, $redis_key, $count);
                // 扫描结果可能返回空, 需要校验
                if ($keys !== false) {
                    foreach ($keys as $key) {
                        $redis->del($key);
                        $delete_count += 1;
                        $total_delete += 1;
                    }
                }
            } while ($cursor > 0);

            echo "redis_key:{$redis_key},删除数量:{$delete_count}" . PHP_EOL;
        }

        echo "数据全部处理完,删除总数量:{$total_delete}" . PHP_EOL;
    }

}




