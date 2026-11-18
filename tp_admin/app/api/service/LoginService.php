<?php

namespace app\api\service;


use think\captcha\facade\Captcha;
use think\facade\Db;
use think\facade\Request;

/**
 * 登录相关
 */
class LoginService extends BaseService
{


    /**
     * 生成验证码
     */
    public function refreshCode()
    {
        return Captcha::create();
    }


    /**
     * 用户登录
     */
    public function login($param)
    {
        $username = isset($param['username']) ? $param['username'] : '';
        $password = isset($param['password']) ? $param['password'] : '';
        $code = isset($param['code']) ? $param['code'] : '';

        if (!$username || !$password || !$code) {
            return returnJson(-1, 'wrong parameter');
        }

        // 验证码校验
        if (!captcha_check($code)) {
            // 验证失败
            return returnJson(-1, 'Captcha error');
        };

        // 校验用户角色登信息
        $user = Db::table("user")
            ->where("username", $username)
            ->find();

        if (!$user) {
            return returnJson(-1, "User does not exist");
        }

        // 密码校验
        if (!password_verify($password, $user['password_hash'])) {
            return returnJson(-1, 'wrong password');
        }

        // 用户状态校验
        if ($user['status'] != 1) {
            return returnJson(-1, 'user disabled');
        }

        // 角色状态校验，如果角色被禁用，则该角色名下所有角色下的用户都不能登录
        $roles = Db::table('roles')->where('id', $user['role_id'])->find();
        if ($roles['status'] != 1) {
            return returnJson(-1, 'user role disabled');
        }
        // 判断顶级角色是否被禁用
        if ($roles['top_id'] > 0 && $roles['top_id'] != $roles['id']) {
            $topRoles = Db::table('roles')->where('id', $roles['top_id'])->find();
            if ($topRoles['status'] != 1) {
                return returnJson(-1, 'role disabled');
            }
        }

        // 可以登录，生成token
        $expire_time = time() + 21600;
        $tokenData = ['id' => $user['id'], 'expire_time' => $expire_time];
        $token = getToken($tokenData);

        // 记录上次登录时间
        $last_login_time = $user['last_login_time'];
        $rs = Db::table("user")->where("id", $user['id'])
            ->update(['token' => $token, 'expire_time' => $expire_time, 'last_login_time' => time(), 'last_login_ip' => Request::instance()->ip()]);

        if ($rs) {
            // 返回用户相关数据
            $return_data = $this->getUserInfo($user['id']);
            $return_data['last_login_time'] = $last_login_time;
        } else {
            $return_data = [];
        }

        return returnJson(0, 'success', $return_data);
    }


    /**
     * 退出登录
     * @param $param
     */
    public function logout()
    {
        $user = $this->getCurrentUser();

        if (!$user) {
            return returnJson(-1, 'User does not exist');
        }

        // 修改token有效期
        Db::table("user")->where("id", $user['id'])
            ->update(['expire_time' => time()]);

        return returnJson();
    }

}



