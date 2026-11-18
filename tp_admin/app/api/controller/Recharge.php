<?php

namespace app\api\controller;


use app\api\service\RechargeService;

/**
 * 消费管理相关接口，需要校验token，校验sign
 */
class Recharge extends ApiBase
{

    /**
     * @api {get} /api/recharge/rechargeList   消费管理-充值记录列表
     * @apiVersion 1.0.0
     * @apiGroup Recharge
     *
     * @apiParam {string} username      用户名称
     * @apiParam {string} order_name    订单名称
     * @apiParam {int} begin_time       开始时间
     * @apiParam {int} end_time         结束时间
     * @apiParam {int} page             页码
     * @apiParam {int} size             每页数量
     *
     * @apiSuccess {int} id             id
     * @apiSuccess {int} user_id        用户ID
     * @apiSuccess {int} type           类型 1、充值 2、退还 3、支出
     * @apiSuccess {int} money          充值金额（美元）
     * @apiSuccess {int} rate           汇率
     * @apiSuccess {int} integral       充值积分
     * @apiSuccess {int} give_integral  赠送积分
     * @apiSuccess {int} order_name     订单名称
     * @apiSuccess {int} order_sn       订单编号
     * @apiSuccess {int} remark         备注
     * @apiSuccess {int} before_integral   充值前积分
     * @apiSuccess {int} after_integral    充值后积分
     * @apiSuccess {int} create_time    创建时间
     * @apiSuccess {int} username       用户名
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": {
     * "total": 3,
     * "current_page": "1",
     * "data": [
     * {
     * "id": 3,
     * "user_id": 10003,
     * "type": 1,
     * "product_id": 0,
     * "channel_id": 0,
     * "money": 100,
     * "rate": "7",
     * "integral": 70000,
     * "give_integral": 0,
     * "order_name": "",
     * "order_sn": "",
     * "remark": "测试备注呀",
     * "before_integral": 0,
     * "after_integral": 70000,
     * "create_time": "2023-07-31 14:40:26",
     * "update_time": 0,
     * "username": "添加用户"
     * }
     * ]
     * }
     * }
     */
    public function rechargeList()
    {
        $param = $this->request->param();
        $service = new RechargeService();
        $data = $service->list($param);
        return $data;
    }


    /**
     * @api {get} /api/recharge/rechargeListExport   消费管理-充值记录列表-导出
     * @apiVersion 1.0.0
     * @apiGroup Recharge
     *
     * @apiParam {string} username      用户名称
     * @apiParam {string} order_name    订单名称
     * @apiParam {int} begin_time       开始时间
     * @apiParam {int} end_time         结束时间
     *
     * @apiSuccessExample Success-Response:
     * {}
     */
    public function rechargeListExport()
    {
        $param = $this->request->param();
        $param['type'] = 1;       // 类型 1、充值 2、退还 3、支出
        $param['export'] = 1;
        $service = new RechargeService();
        $service->listExport($param);
    }


    /**
     * @api {get} /api/recharge/userConsumeList   消费管理-用户消费列表
     * @apiVersion 1.0.0
     * @apiGroup Recharge
     *
     * @apiParam {string} username      用户名称
     * @apiParam {int} begin_time       开始时间
     * @apiParam {int} end_time         结束时间
     * @apiParam {int} page             页码
     * @apiParam {int} size             每页数量
     *
     * @apiSuccess {int} user_id                  用户ID
     * @apiSuccess {int} total_integral           积分
     * @apiSuccess {int} type                     类型 1、充值 2、退还 3、支出
     * @apiSuccess {string} username              用户名称
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": {
     * "total": 1,
     * "current_page": "1",
     * "data": [
     * {
     * "user_id": 10003,
     * "total_integral": "70000",
     * "type": 3,
     * "username": "添加用户"
     * }
     * ]
     * }
     * }
     */
    public function userConsumeList()
    {
        $param = $this->request->param();
        $service = new RechargeService();
        $data = $service->userConsumeList($param);
        return $data;
    }


    /**
     * @api {get} /api/recharge/userConsumeListExport   消费管理-用户消费列表-导出
     * @apiVersion 1.0.0
     * @apiGroup Recharge
     *
     * @apiParam {string} username      用户名称
     * @apiParam {int} begin_time       开始时间
     * @apiParam {int} end_time         结束时间
     *
     * @apiSuccessExample Success-Response:
     * {}
     */
    public function userConsumeListExport()
    {
        $param = $this->request->param();
        $param['export'] = 1;
        $service = new RechargeService();
        $service->userConsumeListExport($param);
    }


    /**
     * @api {get} /api/recharge/channelConsumeList   消费管理-渠道消费列表
     * @apiVersion 1.0.0
     * @apiGroup Recharge
     *
     * @apiParam {string} channelname   渠道名称筛选
     * @apiParam {int} begin_time       开始时间
     * @apiParam {int} end_time         结束时间
     * @apiParam {int} page             页码
     * @apiParam {int} size             每页数量
     *
     * @apiSuccess {int} channel_id               渠道ID
     * @apiSuccess {int} total_integral           积分
     * @apiSuccess {int} type                     类型 1、充值 2、退还 3、支出
     * @apiSuccess {string} channelname           渠道名称
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": {
     * "total": 1,
     * "current_page": "1",
     * "data": [
     * {
     * "channel_id": 0,
     * "total_integral": "70000",
     * "type": 3,
     * "channelname": ""
     * }
     * ]
     * }
     * }
     */
    public function channelConsumeList()
    {
        $param = $this->request->param();
        $service = new RechargeService();
        $data = $service->channelConsumeList($param);
        return $data;
    }


    /**
     * @api {get} /api/recharge/channelConsumeListExport   消费管理-渠道消费列表-导出
     * @apiVersion 1.0.0
     * @apiGroup Recharge
     *
     * @apiParam {string} channelname   渠道名称
     * @apiParam {int} begin_time       开始时间
     * @apiParam {int} end_time         结束时间
     *
     * @apiSuccessExample Success-Response:
     * {}
     */
    public function channelConsumeListExport()
    {
        $param = $this->request->param();
        $param['export'] = 1;
        $service = new RechargeService();
        $service->channelConsumeListExport($param);
    }


    /**
     * @api {get} /api/recharge/productList   消费管理-项目消费列表
     * @apiVersion 1.0.0
     * @apiGroup Recharge
     *
     * @apiParam {string} username      用户名称筛选
     * @apiParam {string} channelname   渠道名称筛选
     * @apiParam {string} productname   产品名称筛选
     * @apiParam {int} begin_time       开始时间
     * @apiParam {int} end_time         结束时间
     * @apiParam {int} page             页码
     * @apiParam {int} size             每页数量
     *
     * @apiSuccess {int} user_id                  用户uid
     * @apiSuccess {int} product_id               产品ID
     * @apiSuccess {int} channel_id               渠道ID
     * @apiSuccess {int} total_integral           积分
     * @apiSuccess {int} type                     类型 1、充值 2、退还 3、支出
     * @apiSuccess {string} username              用户名称
     * @apiSuccess {string} channelname           渠道名称
     * @apiSuccess {string} productname           产品名称
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": {
     * "total": 1,
     * "current_page": "1",
     * "data": [
     * {
     * "user_id": 10003,
     * "product_id": 0,
     * "channel_id": 0,
     * "total_integral": "70000",
     * "type": 3,
     * "username": "添加用户",
     * "channelname": "",
     * "productname": ""
     * }
     * ]
     * }
     * }
     */
    public function productList()
    {
        $param = $this->request->param();
        $service = new RechargeService();
        $data = $service->productList($param);
        return $data;
    }


    /**
     * @api {get} /api/recharge/productListExport   消费管理-项目消费列表-导出
     * @apiVersion 1.0.0
     * @apiGroup Recharge
     *
     * @apiParam {string} username      用户名称筛选
     * @apiParam {string} channelname   渠道名称筛选
     * @apiParam {string} productname   产品名称筛选
     * @apiParam {int} begin_time       开始时间
     * @apiParam {int} end_time         结束时间
     *
     * @apiSuccessExample Success-Response:
     * {}
     */
    public function productListExport()
    {
        $param = $this->request->param();
        $param['export'] = 1;
        $service = new RechargeService();
        $service->productListExport($param);
    }


    /**
     * @api {get} /api/recharge/remainIntegralList   消费管理-客户积分列表
     * @apiVersion 1.0.0
     * @apiGroup Recharge
     *
     * @apiParam {string} username      用户名称筛选
     * @apiParam {int} begin_time       开始时间
     * @apiParam {int} end_time         结束时间
     * @apiParam {int} page             页码
     * @apiParam {int} size             每页数量
     *
     * @apiSuccess {string} period                日期
     * @apiSuccess {int} user_id                  用户uid
     * @apiSuccess {string} username              用户名称
     * @apiSuccess {int} before_integral          前一天剩余积分
     * @apiSuccess {int} total_integral           当天消费积分
     * @apiSuccess {int} after_integral           当天剩余积分
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": {
     * "total": 10,
     * "current_page": "1",
     * "data": [
     * {
     * "user_id": 10009,
     * "username": "测试用户2",
     * "before_integral": 0,
     * "before_order_name": "",
     * "before_remark": "",
     * "before_order_time": "",
     * "total_integral": 0,
     * "after_integral": 350000,
     * "after_order_name": "",
     * "after_remark": "",
     * "after_order_time": "2023-08-30 14:02:23"
     * }
     * ]
     * }
     * }
     */
    public function remainIntegralList()
    {
        $param = $this->request->param();
        $service = new RechargeService();
        $data = $service->remainIntegralList($param);
        return $data;
    }


    /**
     * @api {get} /api/recharge/remainIntegralListExport   消费管理-客户积分列表导出
     * @apiVersion 1.0.0
     * @apiGroup Recharge
     *
     * @apiParam {string} username      用户名称
     * @apiParam {int} begin_time       开始时间
     * @apiParam {int} end_time         结束时间
     * @apiParam {int} page             页码
     * @apiParam {int} size             每页数量
     *
     * @apiSuccessExample Success-Response:
     * {}
     */
    public function remainIntegralListExport()
    {
        $param = $this->request->param();
        $param['export'] = 1;
        $service = new RechargeService();
        $service->remainIntegralListExport($param);
    }

}




