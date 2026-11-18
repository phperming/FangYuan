<?php

namespace app\api\controller;


use app\api\service\ChannelConfigService;
use think\facade\Db;


/**
 * 渠道管理相关接口，需要校验token，校验sign
 */
class ChannelConfig extends ApiBase
{


    /**
     * @api {get} /api/channel_config/channelList   渠道管理-列表
     * @apiVersion 1.0.0
     * @apiGroup ChannelConfig
     *
     * @apiParam {string} name          渠道名称
     * @apiParam {int} status           状态，1启用，2禁用，3已删除
     * @apiParam {int} page             页码
     * @apiParam {int} size             每页数量
     *
     * @apiSuccess {int} id               渠道ID
     * @apiSuccess {String} name          渠道名称
     * @apiSuccess {String} channel       渠道号
     * @apiSuccess {String} secretkey     秘钥
     * @apiSuccess {int} status           状态，1启用，2禁用，3已删除
     * @apiSuccess {String} remark        备注
     * @apiSuccess {int} source_type      渠道来源，1：资源方一、2：资源方二
     * @apiSuccess {string} source_name   渠道来源名称
     * @apiSuccess {int} limit_pids       已经限制拿号的产品，多个用逗号隔开
     * @apiSuccess {string} limit_product_name       已经限制拿号的产品名称
     * @apiSuccess {int} create_time      创建时间
     * @apiSuccess {int} limit_config.product_id         产品ID
     * @apiSuccess {int} limit_config.channel_limit      限制数量
     * @apiSuccess {string} chn           渠道国家配置，国家编码，多个用逗号隔开
     * @apiSuccess {int} req_rate         请求转发率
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
     * "name": "a",
     * "channel": "123",
     * "secretkey": "234",
     * "status": 1,
     * "remark": "",
     * "source_type": 1,
     * "create_time": "2023-07-28 16:16:01",
     * "update_time": 0,
     * "limit_config": {
     * "channel_id": 1,
     * "product_id": 2,
     * "channel_limit": 1000
     * }
     * }
     * ]
     * }
     * }
     */
    public function channelList()
    {
        $param = $this->request->param();
        $service = new ChannelConfigService();
        $data = $service->channelList($param);
        return $data;
    }


    /**
     * @api {get} /api/channel_config/channelAdd   渠道管理-添加/编辑
     * @apiVersion 1.0.0
     * @apiGroup ChannelConfig
     *
     * @apiParam {int} id               渠道ID，编辑时必传
     * @apiParam {string} name          渠道名称
     * @apiParam {string} channel       渠道号
     * @apiParam {string} secretkey     秘钥
     * @apiParam {int} status           状态，1启用，2禁用
     * @apiParam {string} remark        备注
     * @apiParam {int} source_type      渠道来源，1：资源方一、2：资源方二
     * @apiParam {string} curl_ip       请求出口IP
     * @apiParam {string} currency      币种
     * @apiParam {int} req_rate         请求转发率
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": []
     * }
     */
    public function channelAdd()
    {
        $param = $this->request->param();
        $service = new ChannelConfigService();
        $data = $service->channelAdd($param);
        return $data;
    }


    /**
     * @api {get} /api/channel_config/channelDel   渠道管理-删除
     * @apiVersion 1.0.0
     * @apiGroup ChannelConfig
     *
     * @apiParam {int} id               渠道ID
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": []
     * }
     */
    public function channelDel()
    {
        $param = $this->request->param();
        $service = new ChannelConfigService();
        $data = $service->channelDel($param);
        return $data;
    }


    /**
     * @api {post} /api/channel_config/setChannelLimit   渠道管理—渠道限制配置
     * @apiVersion 1.0.0
     * @apiGroup ChannelConfig
     *
     * @apiParam {int} channel_id          渠道ID
     * @apiParam {array} config            配置json串，格式：[{"product_id":1, "channel_limit":1000},{"product_id":2, "channel_limit":1000}]，如果没有传[]
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": []
     * }
     */
    public function setChannelLimit()
    {
        $param = $this->request->param();
        $service = new ChannelConfigService();
        $data = $service->setChannelLimit($param);

        return $data;
    }


    /**
     * @api {get} /api/channel_config/getAllSourceType   渠道管理-获取所有渠道来源
     * @apiVersion 1.0.0
     * @apiGroup ChannelConfig
     *
     *
     * @apiSuccess {int} source_type      资源方ID
     * @apiSuccess {String} name          名称
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": [
     * {
     * "source_type": 1,
     * "name": "资源方一"
     * }
     * ]
     * }
     */
    public function getAllSourceType()
    {
        $param = $this->request->param();
        $service = new ChannelConfigService();
        $data = $service->getAllSourceType($param);

        return $data;
    }


    /**
     * @api {post} /api/channel_config/setCountryPrice   渠道管理—国家价格配置（目前只支持资源方十四）
     * @apiVersion 1.0.0
     * @apiGroup ChannelConfig
     *
     * @apiParam {int} channel_id          渠道ID
     * @apiParam {array} config            配置json串，格式：[{"country":"TH","price":2.4},{"country":"US","price":1.7}]，如果没有传[]
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": []
     * }
     */
    public function setCountryPrice()
    {
        $param = $this->request->param();
        $service = new ChannelConfigService();
        $data = $service->setCountryPrice($param);

        return $data;
    }


    /**
     * @api {post} /api/channel_config/setCountry    渠道管理—渠道国家配置
     * @apiVersion 1.0.0
     * @apiGroup ChannelConfig
     *
     * @apiParam {int} channel_id          渠道ID
     * @apiParam {string} country          国家编码，多个用逗号隔开
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": []
     * }
     */
    public function setCountry()
    {
        $param = $this->request->param();
        $service = new ChannelConfigService();
        $data = $service->setCountry($param);

        return $data;
    }

}




