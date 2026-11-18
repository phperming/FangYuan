<?php

namespace app\api\controller;


use app\api\service\CheckChannelLimitService;
use app\api\service\DeleteLimitRedisService;
use app\api\service\DeleteOrderBeforeService;
use app\api\service\DeleteRedisService;
use app\api\service\ExpireOrderService;
use app\api\service\OrderStatHourService;
use app\api\service\OrderStatService;
use app\api\service\ResetCallOrderCountService;
use app\api\service\UpdateProductLimitService;
use app\api\service\UserCodeRateService;
use app\api\service\UserConsumeStatService;
use app\BaseController;


/**
 * 脚本相关
 */
class Crontab extends BaseController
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
     * 过期订单处理
     *
     * 查询6分钟还没结果的订单，释放手机号，过期处理
     *
     * 运行周期：30秒/次
     */
    public function expireOrder()
    {
        $begin_time = $this->request->param('begin_time', '');
        $stime = time();
        $service = new ExpireOrderService($begin_time);
        $service->exec();
        $this->trace($stime);
    }

    public function expireOrderBak()
    {
        $begin_time = $this->request->param('begin_time', '');
        $stime = time();
        $service = new ExpireOrderService($begin_time);
        $service->execBak();
        $this->trace($stime);
    }


    /**
     * 过期订单修复处理，补订单
     *
     * 查询半小时后还没处理的订单，最多处理一天数据
     *
     * 运行周期：30分钟/次
     */
    public function expireOrderRepair()
    {
        $begin_time = $this->request->param('begin_time', '');
        $end_time = $this->request->param('end_time', '');
        // type = 1   过期订单处理
        // type = 2   过期订单修复处理，补订单
        $type = $this->request->param('type', 2);
        if (!$begin_time) {
            $begin_time = time() - 86400;
        }
        if (!$end_time) {
            $end_time = time() - 600;
        }
        $stime = time();
        $service = new ExpireOrderService($begin_time, $end_time, $type);
        $service->exec();
        $this->trace($stime);
    }


    /**
     * 订单统计脚本
     *
     * 每天跑前一天的订单数据，统计汇总
     *
     * 运行周期：每天9点运行一次
     */
    public function orderStat()
    {
        $date = $this->request->param('date', '');
        $type = $this->request->param('type', 1);
        $stime = time();
        $service = new OrderStatService($date, $type);
        $service->exec();
        $this->trace($stime);
    }


    /**
     * 删除redis数据
     *
     * 手动执行
     */
    public function deleteRedis()
    {
        $keys = $this->request->param('keys', '');
        $stime = time();
        $service = new DeleteRedisService($keys);
        $service->exec();
        $this->trace($stime);
    }


    /**
     * 用户消费统计数据脚本
     *
     * 每天跑前一天的订单数据，统计汇总
     *
     * 运行周期：每天9点运行一次
     */
    public function userConsumeStat()
    {
        $date = $this->request->param('date', '');
        $stime = time();
        $service = new UserConsumeStatService($date);
        $service->exec();
        $this->trace($stime);
    }


    /**
     * 重置用户一分钟内调用获取手机号接口次数
     *
     * 运行周期：1分钟/次
     */
    public function resetCallOrderCount()
    {
        $stime = time();
        $service = new ResetCallOrderCountService();
        $service->exec();
        $this->trace($stime);
    }


    /**
     * 删除order_before表数据
     *
     * 运行周期：1天/次
     */
    public function deleteOrderBefore()
    {
        $stime = time();
        $service = new DeleteOrderBeforeService();
        $service->exec();
        $this->trace($stime);
    }


    /**
     * 智能调控每个用户每秒拿号数量，查询用户最近一个小时的获码成功率
     *
     * 运行周期：1小时/次
     */
    public function UserCodeRate()
    {
        $stime = time();
        $service = new UserCodeRateService();
        $service->exec();
        $this->trace($stime);
    }


    /**
     * 针对客户项目数量限制，每分钟添加用户可用次数
     *
     * 运行周期：1分钟/次
     */
    public function updateProductLimit()
    {
        $stime = time();
        $service = new UpdateProductLimitService();
        $service->exec();
        $this->trace($stime);
    }


    /**
     * 针对渠道项目数量限制，每分钟检查渠道项目是否超过限制，以及凌晨重置数据
     *
     * 运行周期：1分钟/次
     */
    public function checkChannelLimit()
    {
        $stime = time();
        $service = new CheckChannelLimitService();
        $service->exec();
        $this->trace($stime);
    }


    /**
     * 删除redis数据sms:before_limit_num(历史遗留数据)
     *
     * 手动执行
     *
     * curl -m 600 'http://127.0.0.1:8081/api/crontab/deleteLimitRedis'
     */
    public function deleteLimitRedis()
    {
        $stime = time();
        $service = new DeleteLimitRedisService();
        $service->exec();
        $this->trace($stime);
    }


    /**
     * 统计每小时的订单数
     *
     * 运行周期：1小时/次
     */
    public function orderStatHour()
    {
        // 时间戳，指定要运行哪个小时的数据，传那个小时内随意一个时间戳即可
        $t = $this->request->param('t', '');
        $stime = time();
        $service = new OrderStatHourService($t);
        $service->exec();
        $this->trace($stime);
    }

    public function createOrderTable()
    {
        $table_name = "order_".date("Ym");
        $sql = "CREATE TABLE IF NOT EXISTS {$table_name} (
            `id` bigint(20) NOT NULL AUTO_INCREMENT,
            `task_id` varchar(100) NOT NULL DEFAULT '' COMMENT '订单ID（平台自己生成的，规则：source_type + source_task_id）',
            `source_task_id` varchar(100) NOT NULL DEFAULT '' COMMENT '资源方订单ID',
            `user_id` int(11) NOT NULL DEFAULT '0' COMMENT '用户uid',
            `product_id` int(11) NOT NULL COMMENT '产品ID',
            `channel_id` int(11) NOT NULL DEFAULT '0' COMMENT '渠道ID',
            `country_code` varchar(20) NOT NULL DEFAULT '' COMMENT '国家编码',
            `real_country_code` varchar(20) NOT NULL DEFAULT '' COMMENT '真实国家编码',
            `phone` varchar(50) NOT NULL DEFAULT '' COMMENT '手机号',
            `phone_code` varchar(20) NOT NULL DEFAULT '' COMMENT '手机验证码',
            `callback` varchar(255) NOT NULL DEFAULT '' COMMENT '验证码回传地址',
            `integral` int(11) NOT NULL DEFAULT '0' COMMENT '消耗积分',
            `return_integral` int(11) NOT NULL DEFAULT '0' COMMENT '退款积分',
            `before_integral` bigint(20) NOT NULL DEFAULT '0' COMMENT '扣除前积分',
            `after_integral` bigint(20) NOT NULL DEFAULT '0' COMMENT '扣除后积分',
            `source_type` tinyint(4) NOT NULL DEFAULT '0' COMMENT '订单来源，1：资源方一、2：资源方二',
            `status` tinyint(4) NOT NULL DEFAULT '0' COMMENT '订单状态，0:获取中、1:已完成、2:已过期、3:已取消',
            `create_time` int(11) NOT NULL DEFAULT '0' COMMENT '创建时间',
            `update_time` int(11) NOT NULL DEFAULT '0' COMMENT '更新时间',
            `table_name` varchar(100) NOT NULL DEFAULT '' COMMENT '分表名称',
            `imsi` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL COMMENT 'imsi',
            `is_expired` tinyint(4) NOT NULL DEFAULT '0' COMMENT '是否是过期后拿到的验证码，0否，1是',
            PRIMARY KEY (`id`),
            UNIQUE KEY `task_id` (`task_id`) USING BTREE,
            KEY `phone` (`phone`) USING BTREE,
            KEY `source_task_id` (`source_task_id`) USING BTREE,
            KEY `join_index` (`create_time`,`user_id`,`channel_id`,`product_id`) USING BTREE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='订单表';";
        try {
            $res = Db::execute($sql);
            if ($res) {
                echo "{$table_name} 创建成功";
            } else {
                echo "{$table_name} 创建失败";
            }
        } catch (\Exception $e) {
            echo $e->getMessage();
        }

    }

}




