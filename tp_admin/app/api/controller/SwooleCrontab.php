<?php

namespace app\api\controller;


use app\api\service\SwooleChannelScoreReportService;
use app\api\service\DelLogFileService;
use app\api\service\SwooleExpireOrderSourceThree;
use app\api\service\SwoolePollingPhoneCodeService;
use app\BaseController;


/**
 * 脚本相关，使用了swoole协程技术
 */
class SwooleCrontab extends BaseController
{

    function _initialize()
    {
        set_time_limit(0);
    }


    private function trace(int $stime)
    {
        $etime = time();
        $cost = $etime - $stime;
        $class = get_called_class();
        dump("crontab ({$class}) exec ok, cost time {$cost} seconds...");
    }


    /**
     * 轮询获取验证码
     *
     * 针对未完成的订单，因为没有回调，脚本轮询获取验证码
     *
     * task_type = 1   运行资源方一的数据    1分钟一次
     * task_type = 2   运行资源方二的数据    20秒一次
     */
    public function pollingPhoneCode()
    {
        // task_type = 1   运行资源方一的数据    1分钟一次
        // task_type = 2   运行资源方二的数据    20秒一次
        $task_type = $this->request->param('task_type', 2);
        $task_ids = $this->request->param('task_ids', '');
        $begin_time = $this->request->param('begin_time', '');
        // 脚本数量
        $num = $this->request->param('num', 1);

        // $period_type = 0   默认运行6分钟内所有未完成的订单
        // $period_type = 1   运行前3分钟内订单
        // $period_type = 2   运行后3分钟内订单
        $period_type = $this->request->param('period_type', 0);

        $stime = time();
        $service = new SwoolePollingPhoneCodeService($task_type, $task_ids, $begin_time, $period_type, $num);
        $service->exec();
        $this->trace($stime);
    }


    /**
     * 资源方 过期订单单独处理
     *
     * 查询6分钟还没结果的订单，释放手机号，过期处理
     *
     * 运行周期：1分钟/次
     */
    public function expireOrderSourceThree()
    {
        // $period_type = 1  运行5分钟到6分钟的数据，每30秒一次
        // $period_type = 2  运行6分钟以后的数据，每分钟一次
        $period_type = $this->request->param('period_type', 2);
        $begin_time = $this->request->param('begin_time', '');
        $task_type = $this->request->param('task_type', 3);
        $stime = time();
        $service = new SwooleExpireOrderSourceThree($task_type, $period_type, $begin_time);
        $service->exec();
        $this->trace($stime);
    }


    /**
     * 获取当前时间，微秒
     * @return float
     */
    public function microtime_float()
    {
        list($usec, $sec) = explode(" ", microtime());
        return ((float)$usec + (float)$sec);
    }



    /**
     * 删除日志文件，每天凌晨删除
     *
     * 运行周期：每天零点/次
     */
    public function delLogFile()
    {
        $stime = time();
        $service = new DelLogFileService();
        $service->exec();
        $this->trace($stime);
    }


    /**
     * 渠道余额报表生成
     *
     * 每个月1号0点生成一份报表，当前所有渠道剩余余额
     *
     * 运行周期：每月1号0点运行一次
     */
    public function channelScoreReport()
    {
        $date = $this->request->param('date', '');
        $stime = time();
        $service = new SwooleChannelScoreReportService($date);
        $service->exec();
        $this->trace($stime);
    }

}




