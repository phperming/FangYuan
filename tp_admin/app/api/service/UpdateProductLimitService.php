<?php

namespace app\api\service;


use think\Cache;
use think\facade\Db;
use think\Exception;
use think\Validate;

/**
 * 针对客户项目数量限制，每分钟添加用户可用次数
 */
class UpdateProductLimitService extends BaseService
{

    private $log_class = 'UpdateProductLimitService';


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

        // 查询要限制的用户项目
        $data = Db::table('user_products_price')->where('status', 1)->where('max_limit', '>', 0)->select()->toArray();

        if (!$data) {
            this_log("{$this->log_class} 没有要限制的用户项目，退出");
            return true;
        }

        $redis = redis_inst();

        $date = date('Ymd');

        foreach ($data as $key => $value) {
            $max_limit = $value['max_limit'];

            if ($max_limit <= 0) {
                continue;
            }

            // 计算每分钟可以拿号数量
            $minute_num = bcdiv($max_limit, 1440, 2);
	   
            if ($minute_num <= 0) {
                continue;
            }

            $user_product_limit_key = redis_kmap('user_product_limit_key', [
                '[USER_ID]' => $value['user_id'],
                '[PRODUCT_ID]' => $value['product_id'],
                '[DATE]' => $date,
            ]);

            $new_num = $redis->incrByFloat($user_product_limit_key, $minute_num);
            if ($new_num == $minute_num) {
                // 设置过期时间
                $redis->expire($user_product_limit_key, 86700);
            }

            this_log("{$this->log_class} key: {$user_product_limit_key}, 添加成功, minute_num: {$minute_num}, new_num: {$new_num}");
        }

        return true;
    }


}




