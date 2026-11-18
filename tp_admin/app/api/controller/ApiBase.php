<?php

namespace app\api\controller;


use app\BaseController;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use think\App;
use think\Config;
use think\facade\Db;
use think\facade\Request;
use think\Log;

/**
 * 登录后相关接口基类，需要校验token，需要校验sign
 */
class ApiBase extends BaseController
{


    /**
     * @api {post} /    用户鉴权校验（统一在请求头传递）
     * @apiVersion 1.0.0
     * @apiGroup Auto
     *
     * @apiParam {string} token      token
     * @apiParam {string} appKey     用户标识
     * @apiParam {int} t             当前时间戳
     * @apiParam {int} sign          sign签名
     *
     */
    public function __construct(App $app)
    {
        parent::__construct($app);

        // token校验
        $this->validateToken();

        // sign校验
        $appKey = Request::instance()->header('appKey');
        $t = Request::instance()->header('t');
        $sign = Request::instance()->header('sign');
        checkSign(['appKey' => $appKey, 't' => $t, 'sign' => $sign]);

        // 权限路由校验
        $this->validatePurview();

        //$app_debug = Config::get('app_debug');
        //if (!$app_debug) {
        //    // 如果没有开启debug模式，则手动记录一下请求信息
        //    Log::record('[ PARAM ] ' . var_export($request->param(), true), 'info');
        //    Log::record('[ HEADER ] ' . var_export($request->header(), true), 'info');
        //}
    }


    /**
     * token 校验
     */
    protected function validateToken()
    {
        // token校验
        $token = Request::instance()->header('token');

        if (!$token) {
            // 鉴权失败
            abort(json(["result" => 1001, "tips" => "token is empty", "data" => []]));
        }

        // 解析token
        $userData = checkToken($token);
        if (!$userData['status']) {
            // 鉴权错误
            abort(json(["result" => 1001, "tips" => $userData['info'], "data" => []]));
        }

        // 再次数据库判断
        $user = Db::table("user")->where("token", $token)->find();

        if (!$user) {
            abort(json(["result" => 1001, "tips" => "token matching failed", "data" => []]));
        }

        // 判断是否过期
        $expire_time = $user['expire_time'];
        if ($expire_time <= time()) {
            abort(json(["result" => 1001, "tips" => "token expire", "data" => []]));
        }
    }


    /**
     * 权限路由校验
     */
    protected function validatePurview()
    {
        $token = Request::instance()->header('token');

        // 当前请求路由
        $route = Request::instance()->baseUrl();
        $route = trim($route, '/');

        // 查询路由是否存在
        $menus = Db::table('menus')->where('purview_route', $route)->find();

        if (!$menus) {
            abort(json(["result" => -1, "tips" => "Route matching failed", "data" => []]));
        }

        // 判断是否白名单，白名单可以直接通过
        $is_white = $menus['is_white'];

        if (!$is_white) {
            // 不是白名单，需要查询用户配置的权限
            $user = Db::table('user' . ' a')
                ->field('a.id, a.username, a.role_id, b.purview')
                ->join('roles' . ' b', 'a.role_id = b.id', 'left')
                ->where('token', $token)
                ->find();

            if ($user['role_id'] != 1) {    // 不是超级管理员
                // 用户可访问的权限
                $purview = $user['purview'];
                $purviewArr = explode(',', $purview);

                if (!in_array($menus['id'], $purviewArr)) {
                    abort(json(["result" => -1, "tips" => "permission denied, please contact the administrator!", "data" => []]));
                }
            }
        }

        return true;
    }

}




