<?php

namespace app\api\service;


use app\api\service\sourceApi\Api;
use app\api\service\sourceApi\ApiTwo;
use Swoole\Coroutine;
use think\Cache;
use think\facade\Db;
use think\Exception;
use think\Validate;

/**
 * 重置用户一分钟内调用获取手机号接口次数
 */
class ResetCallOrderCountService extends BaseService
{

    private $log_class = 'ResetCallOrderCountService';


    // 触发条件，调用满足50次
    private $trigger_count;


    public function __construct()
    {
        $this->trigger_count = config('config.PHONE_POOL_CONFIG')['trigger_count'];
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
        $redis = redis_inst();
        // 游标
        $cursor = null;
        // 每次取1000条数据
        $count = 1000;

        $redis_key = redis_kmap('user_call_order_count_key', ['[USER_ID]' => '*', '[PRODUCT_ID]' => '*']);

        do {
            $keys = $redis->scan($cursor, $redis_key, $count);
            // 扫描结果可能返回空, 需要校验
            if ($keys !== false) {
                foreach ($keys as $key) {
                    $num = $redis->get($key);

                    $new_num = ($num - $this->trigger_count) >= $this->trigger_count ? $this->trigger_count : 0;
                    // 重新设置新值
                    $redis->set($key, $new_num);

                    this_log("{$this->log_class} 重置key：{$key}, 原值为：{$num}, 设置值为：{$new_num}");
                }
            }
        } while ($cursor > 0);

    }


}




