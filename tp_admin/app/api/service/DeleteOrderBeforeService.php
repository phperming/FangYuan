<?php

namespace app\api\service;


use think\Cache;
use think\facade\Db;
use think\Exception;
use think\Validate;

/**
 * 删除order_before表数据
 */
class DeleteOrderBeforeService extends BaseService
{

    private $log_class = 'DeleteOrderBeforeService';


    private $end_time;


    public function __construct()
    {
        // 默认保留15天数据
        $this->end_time = time() - (15 * 86400);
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

        // 查询满足条件数量
        $total = Db::table('order_before')
            ->where('create_time', '<=', $this->end_time)
            ->where('status', '>', 0)
            ->count();

        if ($total > 0) {
            Db::table('order_before')
                ->where('create_time', '<=', $this->end_time)
                ->where('status', '>', 0)
                ->delete();

            this_log("{$this->log_class} 删除数据：{$total}");
        }
    }


}




