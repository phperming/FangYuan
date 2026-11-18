<?php

namespace app\api\controller;


use app\BaseController;
use think\App;
use think\facade\Db;
use Swoole\Coroutine;

/**
 * 对外API基类
 */
class OpenApiBase extends BaseController
{


    public function __construct(App $app)
    {
        parent::__construct($app);

        $uid = $this->request->param('uid');
        $token = $this->request->param('token');

        // 用户鉴权校验
        $this->userAuth($uid, $token);
    }


    /**
     * 用户鉴权校验
     * @param $uid
     * @param $token
     */
    private function userAuth($uid, $token)
    {
        if (!$token) {
            abort(json(["Code" => 1002, "ErrMsg" => config('api.ERROR_CODE')['1002'], "Data" => []]));
        }
        if (!$uid) {
            abort(json(["Code" => 1003, "ErrMsg" => config('api.ERROR_CODE')['1003'], "Data" => []]));
        }

        // 判断token是否有效
        // 先查询redis
        $redis = redis_inst();
        $user_key = redis_kmap('user_key', ['[USER_ID]' => $uid]);

        $user = $redis->get($user_key);
        $user = $user ? json_decode($user, true) : null;

        if (!$user) {
            // 查询数据库
            $user = Db::table('user' . ' a')
                ->join('user_secret' . ' b', 'a.id = b.user_id', 'left')
                ->field('a.id as user_id, a.username, a.status, b.api_token')
                ->where('a.id', $uid)
                ->find();

            // 反写redis
            $json_data = $user ? json_encode($user) : null;
            $redis->set($user_key, $json_data);
        }

        if (!$user) {
            abort(json(["Code" => 1005, "ErrMsg" => config('api.ERROR_CODE')['1005'], "Data" => []]));
        }

        if ($user['api_token'] != $token) {
            abort(json(["Code" => 1002, "ErrMsg" => config('api.ERROR_CODE')['1002'], "Data" => []]));
        }

        if ($user['status'] != 1) {
            abort(json(["Code" => 1004, "ErrMsg" => config('api.ERROR_CODE')['1004'], "Data" => []]));
        }
    }


}




