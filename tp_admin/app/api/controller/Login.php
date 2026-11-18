<?php

namespace app\api\controller;


use app\api\service\LoginService;
use think\facade\Db;


/**
 * 用户登录相关接口，不用校验token，需要校验sign
 */
class Login extends OpenBase
{


    public function test()
    {
        return 'Hello World';
    }


    /**
     * @api {get} /api/login/refreshCode 生成验证码
     * @apiVersion 1.0.0
     * @apiGroup Login
     */
    public function refreshCode()
    {
        $service = new LoginService();
        $data = $service->refreshCode();

        return $data;
    }


    /**
     * @api {post} /api/login/login 用户登录
     * @apiVersion 1.0.0
     * @apiGroup Login
     *
     * @apiParam {string} username   账号
     * @apiParam {string} password   密码
     * @apiParam {int} code          验证码
     *
     * @apiSuccess {int} id                        用户ID
     * @apiSuccess {String} username               用户名
     * @apiSuccess {int} role_id                   角色ID
     * @apiSuccess {int} integral                  可用积分
     * @apiSuccess {int} freezing_integral         冻结积分
     * @apiSuccess {String} token                  用户token
     * @apiSuccess {int} status                    状态，1启用，2禁用，3已删除
     * @apiSuccess {int} last_login_time           最后登录时间
     * @apiSuccess {int} is_admin                  是否是后台角色（后台角色能看到所有用户信息）0否，1是
     * @apiSuccess {string} api_token              API秘钥
     * @apiSuccess {string} api_down_url           API文档下载地址
     * @apiSuccess {array} menus                   菜单权限
     *
     * @apiSuccessExample Success-Response:
     *{
     * "result": 0,
     * "tips": "success",
     * "data": {
     * "id": 10000,
     * "username": "admin",
     * "role_id": 1,
     * "integral": 358101,
     * "freezing_integral": 31599,
     * "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJpc3MiOiIiLCJhdWQiOiIiLCJpYXQiOjE2OTA1MjYwMTAsImV4cCI6MTY5MDU0NzYxMCwiZGF0YSI6eyJpZCI6MTAwMDAsImV4cGlyZV90aW1lIjoxNjkwNTQ3NjEwfX0.RtUD8k-tWUJN98QKmUhq_JYmmGHhh2bp0rYkZaAC4RU",
     * "status": 1,
     * "last_login_time": 1690514798,
     * "is_admin": 1,
     * "api_token": "",
     * "api_down_url": "",
     * "menus": []
     * }
     * }
     */
    public function login()
    {
        $param = $this->request->post();
        $service = new LoginService();
        $data = $service->login($param);

        return $data;
    }


}




