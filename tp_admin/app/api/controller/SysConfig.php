<?php

namespace app\api\controller;


use app\api\service\SysConfigService;


/**
 * 系统参数全局配置相关接口，需要校验token，校验sign
 */
class SysConfig extends ApiBase
{


    /**
     * @api {get} /api/sys_config/list   参数管理-列表
     * @apiVersion 1.0.0
     * @apiGroup SysConfig
     *
     * @apiParam {string} config_name   参数名称
     * @apiParam {string} config_key    参数键名
     * @apiParam {int} config_type      系统内置，0否，1是
     * @apiParam {int} begin_time       时间筛选，开始时间戳
     * @apiParam {int} end_time         时间筛选，结束时间戳
     * @apiParam {int} page             页码
     * @apiParam {int} size             每页数量
     *
     * @apiSuccess {int} config_id        配置ID
     * @apiSuccess {String} config_name   参数名称
     * @apiSuccess {String} config_key    参数键名
     * @apiSuccess {String} config_value  参数键值
     * @apiSuccess {int} config_type      系统内置，0否，1是
     * @apiSuccess {String} remark        备注
     * @apiSuccess {int} create_time      创建时间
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
     * "config_id": 1,
     * "config_name": "转换费率",
     * "config_key": "exchangeRate",
     * "config_value": "7",
     * "config_type": 1,
     * "remark": "转换费率，示例：7",
     * "create_time": "2023-06-15 10:57:54",
     * "update_time": 1690194094
     * }
     * ]
     * }
     * }
     */
    public function list()
    {
        $param = $this->request->param();
        $service = new SysConfigService();
        $data = $service->list($param);
        return $data;
    }


    /**
     * @api {get} /api/sys_config/add   参数管理-添加/修改
     * @apiVersion 1.0.0
     * @apiGroup SysConfig
     *
     * @apiParam {int} config_id        配置ID，添加操作时ID传空
     * @apiParam {string} config_name   参数名称
     * @apiParam {string} config_key    参数键名
     * @apiParam {string} config_value  参数键值
     * @apiParam {int} config_type      系统内置，0否，1是
     * @apiParam {int} remark           备注
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": []
     * }
     */
    public function add()
    {
        $param = $this->request->param();
        $service = new SysConfigService();
        $data = $service->add($param);
        return $data;
    }


    /**
     * @api {get} /api/sys_config/delete   参数管理-删除
     * @apiVersion 1.0.0
     * @apiGroup SysConfig
     *
     * @apiParam {string} config_ids     配置ID，可批量删除，多个用逗号隔开
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": []
     * }
     */
    public function delete()
    {
        $param = $this->request->param();
        $service = new SysConfigService();
        $data = $service->delete($param);
        return $data;
    }


    /**
     * @api {get} /api/sys_config/reset   参数管理-一键重置
     * @apiVersion 1.0.0
     * @apiGroup SysConfig
     *
     * @apiParam {string} type     重置类型，exchangeRate：汇率重置
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": []
     * }
     */
    public function reset()
    {
        $param = $this->request->param();
        $service = new SysConfigService();
        $data = $service->reset($param);
        return $data;
    }

}




