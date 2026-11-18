<?php

namespace app\api\controller;


use app\api\service\RolesService;
use think\facade\Db;

/**
 * 角色管理相关接口，需要校验token，校验sign
 */
class Roles extends ApiBase
{


    /**
     * @api {get} /api/roles/list    角色管理-列表
     * @apiVersion 1.0.0
     * @apiGroup Roles
     *
     * @apiParam {string} rolename      角色名称
     * @apiParam {int} status           状态，1启用，2禁用
     * @apiParam {int} page             页码
     * @apiParam {int} size             每页数量
     *
     * @apiSuccess {int} id             角色ID
     * @apiSuccess {String} rolename    角色名称
     * @apiSuccess {String} remark      备注
     * @apiSuccess {String} purview     权限规则ID，默认用逗号分割
     * @apiSuccess {int} status         状态，1启用，2禁用
     * @apiSuccess {int} is_admin       是否是后台角色（后台角色能看到所有用户信息）0否，1是
     * @apiSuccess {int} create_time    创建时间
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
     * "pid": 1,
     * "top_id": 3,
     * "rolename": "管理员",
     * "remark": "管理员",
     * "purview": "9,10,11,48,12,13,49,14,15,16,18,19,23,24,25,26,27,28,29,30,54,55,33,34,35,36,41,42,43,44,50,51,52,32",
     * "status": 1,
     * "is_admin": 1,
     * "create_time": "2023-06-15 19:45:04",
     * "update_time": 1689572893
     * },
     * {
     * "id": 2,
     * "pid": 0,
     * "top_id": 0,
     * "rolename": "客户",
     * "remark": "客户",
     * "purview": "9,10,11,12,13,32,33,34,35,36,41,42,43,44,48,49,50,51",
     * "status": 1,
     * "is_admin": 0,
     * "create_time": "2023-06-15 19:45:04",
     * "update_time": 1686829504
     * },
     * {
     * "id": 1,
     * "pid": 0,
     * "top_id": 0,
     * "rolename": "超级管理员",
     * "remark": "超级管理员",
     * "purview": null,
     * "status": 1,
     * "is_admin": 1,
     * "create_time": "2023-06-15 19:45:04",
     * "update_time": 1686829504
     * }
     * ]
     * }
     * }
     */
    public function list()
    {
        $param = $this->request->param();
        $service = new RolesService();
        $data = $service->list($param);
        return $data;
    }


    /**
     * @api {get} /api/roles/searchMenusList    角色管理-添加角色时查询菜单权限信息
     * @apiVersion 1.0.0
     * @apiGroup Roles
     *
     * @apiParam {int} role_id          角色ID，添加时传当前登录用户角色ID，编辑时传要编辑的角色ID
     *
     * @apiSuccess {array} allMenus     菜单权限
     * @apiSuccess {String} id          权限ID
     * @apiSuccess {String} name        权限名称
     * @apiSuccess {array} children     子权限
     * @apiSuccess {array} selected     已经勾选的权限
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": {
     * "allMenus": [
     * {
     * "id": 4,
     * "pid": 0,
     * "name": "系统配置",
     * "weigh": 0,
     * "menu_type": 0,
     * "is_inherit": 1,
     * "children": [
     * {
     * "id": 5,
     * "pid": 4,
     * "name": "参数管理",
     * "weigh": 0,
     * "menu_type": 1,
     * "is_inherit": 1,
     * "children": [
     * {
     * "id": 6,
     * "pid": 5,
     * "name": "列表展示",
     * "weigh": 0,
     * "menu_type": 2,
     * "is_inherit": 1,
     * "children": []
     * },
     * {
     * "id": 7,
     * "pid": 5,
     * "name": "添加/编辑",
     * "weigh": 0,
     * "menu_type": 2,
     * "is_inherit": 1,
     * "children": []
     * },
     * {
     * "id": 8,
     * "pid": 5,
     * "name": "删除",
     * "weigh": 0,
     * "menu_type": 2,
     * "is_inherit": 1,
     * "children": []
     * }
     * ]
     * }
     * ]
     * },
     * {
     * "id": 9,
     * "pid": 0,
     * "name": "消费管理",
     * "weigh": 0,
     * "menu_type": 0,
     * "is_inherit": 1,
     * "children": [
     * {
     * "id": 10,
     * "pid": 9,
     * "name": "消费记录",
     * "weigh": 0,
     * "menu_type": 1,
     * "is_inherit": 1,
     * "children": [
     * {
     * "id": 11,
     * "pid": 10,
     * "name": "列表展示",
     * "weigh": 0,
     * "menu_type": 2,
     * "is_inherit": 1,
     * "children": []
     * }
     * ]
     * },
     * {
     * "id": 12,
     * "pid": 9,
     * "name": "充值记录",
     * "weigh": 0,
     * "menu_type": 1,
     * "is_inherit": 1,
     * "children": [
     * {
     * "id": 13,
     * "pid": 12,
     * "name": "列表展示",
     * "weigh": 0,
     * "menu_type": 2,
     * "is_inherit": 1,
     * "children": []
     * }
     * ]
     * }
     * ]
     * }
     * ],
     * "selected": [
     * "4",
     * "5",
     * "6",
     * "7",
     * "8",
     * "9",
     * "10",
     * "11",
     * "12",
     * "13"
     * ]
     * }
     * }
     */
    public function searchMenusList()
    {
        $param = $this->request->param();
        $service = new RolesService();
        $data = $service->searchMenusList($param);
        return $data;
    }


    /**
     * @api {post} /api/roles/add       角色管理-添加/编辑角色
     * @apiVersion 1.0.0
     * @apiGroup Roles
     *
     * @apiParam {int} role_id          角色ID，添加时传空，编辑时传要编辑的角色ID
     * @apiParam {string} rolename      角色名称
     * @apiParam {string} remark        角色描述
     * @apiParam {int} status           状态，1启用，2禁用
     * @apiParam {int} is_admin         是否是后台角色（后台角色能看到所有用户信息）0否，1是
     * @apiParam {string} purview       权限规则ID，默认用逗号分割，选择了子权限也要把对应的上级权限ID传过来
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
        $service = new RolesService();
        $data = $service->add($param);
        return $data;
    }


    /**
     * @api {post} /api/roles/del    角色管理-删除角色
     * @apiVersion 1.0.0
     * @apiGroup Roles
     *
     * @apiParam {int} role_id          角色ID
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": []
     * }
     */
    public function del()
    {
        $param = $this->request->param();
        $service = new RolesService();
        $data = $service->del($param);
        return $data;
    }


}




