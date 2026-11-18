<?php

namespace app\api\controller;


use app\api\service\OrderService;
use think\facade\Db;


/**
 * 订单管理相关接口，需要校验token，校验sign
 */
class Order extends ApiBase
{


    /**
     * @api {get} /api/order/orderList   订单管理-订单列表
     * @apiVersion 1.0.0
     * @apiGroup Order
     *
     * @apiParam {string} username      用户名称
     * @apiParam {string} channelname   渠道名称
     * @apiParam {string} productid     产品ID
     * @apiParam {string} productname   产品名称
     * @apiParam {int} status           状态筛选，订单状态，0:获取中、1:已完成、2:已过期、3:已取消
     * @apiParam {int} begin_time       开始时间
     * @apiParam {int} end_time         结束时间
     * @apiParam {int} page             页码
     * @apiParam {int} size             每页数量
     *
     * @apiSuccess {int} task_id                订单ID
     * @apiSuccess {int} user_id                用户ID
     * @apiSuccess {int} product_id             产品ID
     * @apiSuccess {int} channel_id             渠道ID
     * @apiSuccess {string} country_code        国家编码
     * @apiSuccess {string} phone               手机号
     * @apiSuccess {string} phone_code          验证码
     * @apiSuccess {int} integral               扣除积分
     * @apiSuccess {int} before_integral        扣除前积分
     * @apiSuccess {int} after_integral         扣除后积分
     * @apiSuccess {int} status                 订单状态，0:获取中、1:已完成、2:已过期、3:已取消
     * @apiSuccess {int} create_time            创建时间
     * @apiSuccess {string} username            用户名称
     * @apiSuccess {string} channelname         渠道名称
     * @apiSuccess {string} productname         产品名称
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
     * "id": 1,
     * "task_id": "1234567890",
     * "user_id": 10000,
     * "product_id": 1,
     * "channel_id": 1,
     * "country_code": "CN",
     * "phone": "+91425462225",
     * "phone_code": "123456",
     * "callback": "",
     * "integral": 100,
     * "return_integral": 0,
     * "before_integral": 0,
     * "after_integral": 0,
     * "status": 0,
     * "create_time": "2023-08-02 14:54:54",
     * "update_time": 1690959294,
     * "username": "admin",
     * "channelname": "渠道名称",
     * "productname": "Whatsapp 印度"
     * }
     * ]
     * }
     * }
     */
    public function orderList()
    {
        $param = $this->request->param();
        $service = new OrderService();
        $data = $service->orderList($param);
        return $data;
    }


    /**
     * @api {get} /api/order/orderStatList   订单管理-订单统计列表
     * @apiVersion 1.0.0
     * @apiGroup Order
     *
     * @apiParam {string} username      用户名称
     * @apiParam {string} productname   产品名称
     * @apiParam {string} channelname   渠道名称
     * @apiParam {int} begin_time       开始时间
     * @apiParam {int} end_time         结束时间
     * @apiParam {int} page             页码
     * @apiParam {int} size             每页数量
     *
     * @apiSuccess {int} period                 日期
     * @apiSuccess {int} user_id                用户ID
     * @apiSuccess {int} product_id             产品ID
     * @apiSuccess {int} request_num            请求数
     * @apiSuccess {int} order_num              生成订单数
     * @apiSuccess {int} success_num            成功订单数
     * @apiSuccess {int} fail_num               未成功订单数
     * @apiSuccess {int} success_ratio          获码成功率
     * @apiSuccess {int} request_ratio          请求成功率
     * @apiSuccess {int} total_integral         消费积分
     * @apiSuccess {int} create_time            创建时间
     * @apiSuccess {int} username               用户名称
     * @apiSuccess {int} productname            产品名称
     * @apiSuccess {int} channelname            渠道名称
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
     * "id": 1,
     * "period": "20230802",
     * "user_id": 10000,
     * "product_id": 1,
     * "order_num": 2,
     * "success_num": 1,
     * "fail_num": 1,
     * "success_ratio": "50%",
     * "total_integral": 100,
     * "create_time": "2023-08-02 14:54:54",
     * "update_time": 0,
     * "username": "admin",
     * "productname": "Whatsapp 印度"
     * }
     * ]
     * }
     * }
     */
    public function orderStatList()
    {
        $param = $this->request->param();
        $service = new OrderService();
        $data = $service->orderStatList($param);
        return $data;
    }


    /**
     * @api {get} /api/order/orderStatListExport   订单管理-订单统计列表-导出
     * @apiVersion 1.0.0
     * @apiGroup Order
     *
     * @apiParam {string} username      用户名称
     * @apiParam {string} productname   产品名称
     * @apiParam {int} begin_time       开始时间
     * @apiParam {int} end_time         结束时间
     *
     * @apiSuccessExample Success-Response:
     * {}
     */
    public function orderStatListExport()
    {
        $param = $this->request->param();
        $param['export'] = 1;
        $service = new OrderService();
        $service->orderStatListExport($param);
    }


    /**
     * @api {get} /api/order/channelStatList   订单管理-渠道统计列表
     * @apiVersion 1.0.0
     * @apiGroup Order
     *
     * @apiParam {string} product_id    产品ID
     * @apiParam {string} channelname   渠道名称
     * @apiParam {int} begin_time       开始时间
     * @apiParam {int} end_time         结束时间
     * @apiParam {int} page             页码
     * @apiParam {int} size             每页数量
     *
     * @apiSuccess {int} period                 日期
     * @apiSuccess {int} request_num            请求数
     * @apiSuccess {int} order_num              生成订单数
     * @apiSuccess {int} success_num            成功订单数
     * @apiSuccess {int} fail_num               未成功订单数
     * @apiSuccess {int} success_ratio          获码成功率
     * @apiSuccess {int} request_ratio          请求成功率
     * @apiSuccess {int} channelname            渠道名称
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": {
     * "total": 331,
     * "current_page": "1",
     * "data": [
     * {
     * "period": "20230920",
     * "channel_id": 2,
     * "request_num": "0",
     * "order_num": "28156",
     * "success_num": "1058",
     * "fail_num": "27098",
     * "channelname": "五",
     * "request_ratio": "0%",
     * "success_ratio": "3.75%"
     * }
     * ]
     * }
     * }
     */
    public function channelStatList()
    {
        $param = $this->request->param();
        $service = new OrderService();
        $data = $service->channelStatList($param);
        return $data;
    }


    /**
     * @api {get} /api/order/channelStatListExport   订单管理-渠道统计列表-导出
     * @apiVersion 1.0.0
     * @apiGroup Order
     *
     * @apiParam {string} product_id    产品ID
     * @apiParam {string} channelname   渠道名称
     * @apiParam {int} begin_time       开始时间
     * @apiParam {int} end_time         结束时间
     *
     * @apiSuccessExample Success-Response:
     * {}
     */
    public function channelStatListExport()
    {
        $param = $this->request->param();
        $param['export'] = 1;
        $service = new OrderService();
        $service->channelStatListExport($param);
    }


    /**
     * @api {get} /api/order/getUsedProductList   订单管理-获取正在使用的产品
     * @apiVersion 1.0.0
     * @apiGroup Order
     *
     * @apiSuccess {int} product_id                 产品ID
     * @apiSuccess {int} productname                产品名称
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": [
     * {
     * "product_id": 2,
     * "productname": "WhatsApp 混合"
     * }
     * ]
     * }
     */
    public function getUsedProductList()
    {
        $param = $this->request->param();
        $service = new OrderService();
        $data = $service->getUsedProductList($param);
        return $data;
    }


    /**
     * @api {get} /api/order/productCountryStatList   订单管理-项目国家统计列表
     * @apiVersion 1.0.0
     * @apiGroup Order
     *
     * @apiParam {string} product_id    产品ID
     * @apiParam {string} country_code  国家编码
     * @apiParam {int} begin_time       开始时间
     * @apiParam {int} end_time         结束时间
     * @apiParam {int} page             页码
     * @apiParam {int} size             每页数量
     * @apiParam {int} type             类型：1：指定国家订单、2：混合国家订单
     *
     * @apiSuccess {int} period                 日期
     * @apiSuccess {int} request_num            请求数
     * @apiSuccess {int} order_num              生成订单数
     * @apiSuccess {int} success_num            成功订单数
     * @apiSuccess {int} fail_num               未成功订单数
     * @apiSuccess {int} success_ratio          获码成功率
     * @apiSuccess {int} request_ratio          请求成功率
     * @apiSuccess {int} productname            产品名称
     * @apiSuccess {int} country_code           国家编码
     * @apiSuccess {int} country_name           国家名称
     * @apiSuccess {int} username               用户名称
     * @apiSuccess {int} channelname            渠道名称
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": {
     * "total": 219,
     * "current_page": "1",
     * "data": [
     * {
     * "period": "20240103",
     * "product_id": 2,
     * "country_code": "",
     * "request_num": "0",
     * "order_num": "13",
     * "success_num": "2",
     * "fail_num": "11",
     * "productname": "WhatsApp 混合",
     * "country_name": "",
     * "request_ratio": "0%",
     * "success_ratio": "15.38%"
     * }
     * ]
     * }
     * }
     */
    public function productCountryStatList()
    {
        $param = $this->request->param();
        $service = new OrderService();
        $data = $service->productCountryStatList($param);
        return $data;
    }


    /**
     * @api {get} /api/order/productCountryStatListExport   订单管理-项目国家统计列表-导出
     * @apiVersion 1.0.0
     * @apiGroup Order
     *
     * @apiParam {string} product_id    产品ID
     * @apiParam {string} channelname   渠道名称
     * @apiParam {int} begin_time       开始时间
     * @apiParam {int} end_time         结束时间
     * @apiParam {int} type             类型：1：指定国家订单、2：混合国家订单
     *
     * @apiSuccessExample Success-Response:
     * {}
     */
    public function productCountryStatListExport()
    {
        $param = $this->request->param();
        $param['export'] = 1;
        $service = new OrderService();
        $service->productCountryStatListExport($param);
    }


    /**
     * @api {get} /api/order/orderStatHourChart   订单管理-渠道放量统计-生成订单数分析图表
     * @apiVersion 1.0.0
     * @apiGroup Order
     *
     * @apiParam {int} source_type       资源方ID
     * @apiParam {int} product_id        产品ID
     * @apiParam {int} day               日期，格式：Y-m-d
     *
     * @apiSuccess {array} dayData       日期
     * @apiSuccess {array} numData       每个小时对应的订单数
     *
     * @apiSuccessExample Success-Response:
     *{
     * "result": 0,
     * "tips": "success",
     * "data": {
     * "dayData": [
     * "20241205",
     * "20241204",
     * "20241128"
     * ],
     * "numData": {
     * "20241205": [
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * "12",
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0
     * ],
     * "20241204": [
     * 0,
     * "4",
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0
     * ],
     * "20241128": [
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0
     * ]
     * }
     * }
     * }
     */
    public function orderStatHourChart()
    {
        $param = $this->request->param();
        $service = new OrderService();
        $data = $service->orderStatHourChart($param);
        return $data;
    }


    /**
     * @api {get} /api/order/orderStatRequestNumChart   订单管理-渠道放量统计-请求响应数分析图表
     * @apiVersion 1.0.0
     * @apiGroup Order
     *
     * @apiParam {int} source_type       资源方ID
     * @apiParam {int} product_id        产品ID
     * @apiParam {int} day               日期，格式：Y-m-d
     *
     * @apiSuccess {array} dayData       日期
     * @apiSuccess {array} numData       每个小时对应的订单数
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": {
     * "dayData": [
     * "2024-12-10",
     * "2024-12-16",
     * "2024-12-17"
     * ],
     * "hourData": [
     * "00",
     * "01",
     * "02",
     * "03",
     * "04",
     * "05",
     * "06",
     * "07",
     * "08",
     * "09",
     * "10",
     * "11",
     * "12",
     * "13",
     * "14",
     * "15",
     * "16",
     * "17",
     * "18",
     * "19",
     * "20",
     * "21",
     * "22",
     * "23"
     * ],
     * "numData": {
     * "20241210": [
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0
     * ],
     * "20241216": [
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * "3",
     * 0,
     * 0,
     * 0,
     * 0,
     * 0
     * ],
     * "20241217": [
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0,
     * 0
     * ]
     * }
     * }
     * }
     */
    public function orderStatRequestNumChart()
    {
        $param = $this->request->param();
        $service = new OrderService();
        $data = $service->orderStatRequestNumChart($param);
        return $data;
    }


    /**
     * @api {get} /api/order/orderStatSourceType   订单管理-渠道放量统计-渠道来源统计列表
     * @apiVersion 1.0.0
     * @apiGroup Order
     *
     * @apiParam {int} source_type       渠道来源ID
     * @apiParam {int} product_id        产品ID
     * @apiParam {int} channel_id        渠道ID，如果查询全部传0，如果不查询传-1
     * @apiParam {int} begin_time        筛选开始时间，时间戳
     * @apiParam {int} end_time          筛选开始时间，时间戳
     * @apiParam {int} page              页码
     * @apiParam {int} size              每页显示数量
     *
     * @apiSuccess {int} period                 日期
     * @apiSuccess {int} sourcename             资源方
     * @apiSuccess {int} productname            产品名称
     * @apiSuccess {int} channelname            渠道名称
     * @apiSuccess {int} request_num            请求数
     * @apiSuccess {int} request_ok_num         响应请求数
     * @apiSuccess {int} request_ok_ratio       响应请求率
     * @apiSuccess {int} order_num              生成订单数
     * @apiSuccess {int} success_num            成功订单数
     * @apiSuccess {int} success_ratio          获码成功率
     * @apiSuccess {int} request_ratio          请求成功率
     * @apiSuccess {int} total_integral         消费积分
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
     * "period": "20241204",
     * "product_id": 2,
     * "source_type": 7,
     * "channel_id": 0,
     * "request_num": 20,
     * "request_error_num": "2",
     * "request_ok_num": 18,
     * "order_num": 2,
     * "success_num": 0,
     * "fail_num": 2,
     * "total_integral": 10,
     * "sourcename": "资源方七",
     * "productname": "WhatsApp 混合",
     * "channelname": "",
     * "request_ratio": "11.11%",
     * "request_ok_ratio": "90.00%",
     * "success_ratio": "0.00%"
     * }
     * ]
     * }
     * }
     */
    public function orderStatSourceType()
    {
        $param = $this->request->param();
        $service = new OrderService();
        $data = $service->orderStatSourceType($param);
        return $data;
    }


    /**
     * @api {get} /api/order/orderStatSourceTypeExport   订单管理-渠道放量统计-渠道来源统计列表-导出
     * @apiVersion 1.0.0
     * @apiGroup Order
     *
     * @apiParam {int} source_type       渠道来源ID
     * @apiParam {int} product_id        产品ID
     * @apiParam {int} channel_id        渠道ID，如果查询全部传0，如果不查询传-1
     * @apiParam {int} begin_time        筛选开始时间，时间戳
     * @apiParam {int} end_time          筛选开始时间，时间戳
     *
     * @apiSuccessExample Success-Response:
     * {}
     */
    public function orderStatSourceTypeExport()
    {
        $param = $this->request->param();
        $param['export'] = 1;
        $service = new OrderService();
        $service->orderStatSourceTypeExport($param);
    }


}




