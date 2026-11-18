<?php

namespace app\api\controller;


use app\api\service\LoginService;
use app\api\service\RolesService;
use app\api\service\UserService;
use think\facade\Db;


/**
 * 用户相关接口，需要校验token，校验sign
 */
class User extends ApiBase
{


    /**
     * @api {post} /api/user/logout 用户注销
     * @apiVersion 1.0.0
     * @apiGroup Login
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": []
     * }
     */
    public function logout()
    {
        $service = new LoginService();
        $data = $service->logout();

        return $data;
    }


    /**
     * @api {post} /api/user/userInfo 获取当前用户信息
     * @apiVersion 1.0.0
     * @apiGroup User
     *
     * @apiSuccess {int} id           用户ID
     * @apiSuccess {String} username  用户名
     * @apiSuccess {int} role_id      角色ID
     * @apiSuccess {int} integral     可用积分
     * @apiSuccess {int} freezing_integral   冻结积分
     * @apiSuccess {String} token            用户token
     * @apiSuccess {int} status              状态，1启用，2禁用，3已删除
     * @apiSuccess {int} last_login_time     最后登录时间
     * @apiSuccess {int} is_admin            是否是后台角色（后台角色能看到所有用户信息）0否，1是
     * @apiSuccess {array} menus             菜单权限
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": {
     * "id": 3,
     * "username": "user2",
     * "role_id": 3,
     * "platform_id": 1,
     * "integral": 100000,
     * "freezing_integral": 0,
     * "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJpc3MiOiIiLCJhdWQiOiIiLCJpYXQiOjE2ODcxNDQ0NTksImV4cCI6MTY4NzE2NjA1OSwiZGF0YSI6eyJpZCI6MywiZXhwaXJlX3RpbWUiOjE2ODcxNjYwNTl9fQ.Sk9-La4AS3x3kPViMdoH0rGUwVXIMJhUpXKyC5jSG-o",
     * "status": 1,
     * "last_login_time": 1687144459,
     * "menus": [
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
     * "children": []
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
     * "children": []
     * },
     * {
     * "id": 12,
     * "pid": 9,
     * "name": "充值记录",
     * "weigh": 0,
     * "menu_type": 1,
     * "is_inherit": 1,
     * "children": []
     * }
     * ]
     * }
     * ]
     * }
     * }
     */
    public function userInfo()
    {
        $service = new UserService();
        $data = $service->userInfo();

        return $data;
    }


    /**
     * @api {get} /api/user/userList   用户管理——用户列表
     * @apiVersion 1.0.0
     * @apiGroup User
     *
     * @apiParam {string} username      用户名筛选
     * @apiParam {int} status           状态筛选，1启用，2禁用
     * @apiParam {int} begin_time       时间筛选，开始时间戳
     * @apiParam {int} end_time         时间筛选，结束时间戳
     * @apiParam {int} page             页码
     * @apiParam {int} size             每页数量
     *
     * @apiSuccess {int} id               用户ID
     * @apiSuccess {String} username      账号名称
     * @apiSuccess {int} role_id          角色ID
     * @apiSuccess {string} rolename      角色名称
     * @apiSuccess {int} integral         积分
     * @apiSuccess {int} status           状态，1启用，2禁用
     * @apiSuccess {int} exchange_rate    转换汇率
     * @apiSuccess {int} create_time      创建时间
     * @apiSuccess {string} api_token     api_token
     * @apiSuccess {array} price_config              项目配置
     * @apiSuccess {int} price_config.user_id        用户UID
     * @apiSuccess {int} price_config.product_id     产品ID
     * @apiSuccess {int} price_config.channel_ids    渠道ID，多个逗号隔开
     * @apiSuccess {int} price_config.price          价格
     * @apiSuccess {int} price_config.max_limit      拿号数量限制，默认0不限制
     * @apiSuccess {array} price_config.channel      渠道限制
     * @apiSuccess {array} cw_cfg                      渠道权重配置
     * @apiSuccess {string} cw_cfg.channel_ids         渠道ID，多个用逗号隔开
     * @apiSuccess {string} cw_cfg.weight              权重值
     * @apiSuccess {array} nw_cfg                      国家权重配置
     * @apiSuccess {string} nw_cfg.country             国家编号，多个用逗号隔开
     * @apiSuccess {string} nw_cfg.weight              权重值
     * @apiSuccess {array} chn_cfg                     渠道国家配置
     * @apiSuccess {string} chn_cfg.channel_ids        渠道ID
     * @apiSuccess {string} chn_cfg.country            国家编码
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
     * "id": 10004,
     * "username": "api_user_test",
     * "role_id": 2,
     * "integral": 100000,
     * "status": 1,
     * "exchange_rate": "7.3",
     * "create_time": "2023-08-03 11:08:22",
     * "remark": "测试备注呀",
     * "rolename": "客户",
     * "api_token": "d8f30ca7ea92aad48042ffa0855f8040",
     * "price_config": [
     * {
     * "user_id": 10004,
     * "product_id": 2,
     * "channel_ids": "34,33,35",
     * "price": 18,
     * "max_limit": 1000,
     * "cw_cfg": "34_33-50,35-50",
     * "nw_cfg": "US-0,RU-30,CA-20",
     * "chn_cfg": "{\"33,34\":\"US,TH\"}",
     * "channel": [
     * {
     * "channel_ids": "34,33",
     * "weight": "50"
     * },
     * {
     * "channel_ids": "35",
     * "weight": "50"
     * }
     * ]
     * },
     * {
     * "user_id": 10004,
     * "product_id": 1,
     * "channel_ids": "34,33,35",
     * "price": 17,
     * "max_limit": 1000,
     * "cw_cfg": "34_33-50,35-50",
     * "nw_cfg": "ALL-20,ZA-30,EG-30",
     * "chn_cfg": "",
     * "channel": [
     * {
     * "channel_ids": "34,33",
     * "weight": "50"
     * },
     * {
     * "channel_ids": "35",
     * "weight": "50"
     * }
     * ]
     * }
     * ],
     * "nw_cfg": {
     * "2": [
     * {
     * "country": "US",
     * "weight": 0
     * },
     * {
     * "country": "RU",
     * "weight": 30
     * },
     * {
     * "country": "CA",
     * "weight": 20
     * }
     * ],
     * "1": [
     * {
     * "country": "ALL",
     * "weight": 20
     * },
     * {
     * "country": "ZA,EG",
     * "weight": 30
     * }
     * ]
     * },
     * "chn_cfg": [
     * {
     * "channel_ids": "33,34",
     * "country": "US,TH"
     * }
     * ]
     * }
     * ]
     * }
     * }
     */
    public function userList()
    {
        $param = $this->request->param();
        $service = new UserService();
        $data = $service->userList($param);

        return $data;
    }


    /**
     * @api {get} /api/user/userListExport   用户管理——用户列表-导出
     * @apiVersion 1.0.0
     * @apiGroup User
     *
     * @apiParam {string} username      用户名筛选
     * @apiParam {int} status           状态筛选，1启用，2禁用
     * @apiParam {int} begin_time       时间筛选，开始时间戳
     * @apiParam {int} end_time         时间筛选，结束时间戳
     *
     * @apiSuccessExample Success-Response:
     * {}
     */
    public function userListExport()
    {
        $param = $this->request->param();
        $param['export'] = 1;
        $service = new UserService();
        $service->userListExport($param);
    }


    /**
     * @api {post} /api/user/modifyPassword   用户管理——修改密码
     * @apiVersion 1.0.0
     * @apiGroup User
     *
     * @apiParam {int} user_id            用户ID
     * @apiParam {int} password           密码
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": []
     * }
     */
    public function modifyPassword()
    {
        $param = $this->request->param();
        $service = new UserService();
        $data = $service->modifyPassword($param);

        return $data;
    }


    /**
     * @api {post} /api/user/rolesList   用户管理——添加用户时查询角色列表
     * @apiVersion 1.0.0
     * @apiGroup User
     *
     * @apiSuccess {int} id                   角色ID
     * @apiSuccess {string} rolename          角色名称
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": {
     * "total": 3,
     * "current_page": 1,
     * "data": [
     * {
     * "id": 2,
     * "pid": 0,
     * "top_id": 0,
     * "rolename": "客户",
     * "remark": "客户",
     * "purview": "4,5,6,7,8,9,10,11,12,13",
     * "status": 1,
     * "create_time": "2023-06-15 19:45:04",
     * "update_time": 1686829504
     * },
     * {
     * "id": 3,
     * "pid": 1,
     * "top_id": 3,
     * "rolename": "管理员",
     * "remark": "管理员",
     * "purview": "4,5,6,7,8,9,10,11,12,13,20",
     * "status": 1,
     * "create_time": "2023-06-15 19:45:04",
     * "update_time": 1686829504
     * },
     * {
     * "id": 4,
     * "pid": 3,
     * "top_id": 3,
     * "rolename": "测试角色",
     * "remark": "测试",
     * "purview": "4,5,6,7,8,9,10,11,12",
     * "status": 1,
     * "create_time": "2023-06-16 17:31:42",
     * "update_time": 1686908390
     * }
     * ]
     * }
     * }
     */
    public function rolesList()
    {
        $param = $this->request->param();
        $service = new RolesService();
        $param['page'] = 1;
        $param['size'] = 999;
        $param['is_self'] = false;        // 是否展示自己的角色
        $param['statusSearch'] = '1';     // 只展示启用中的
        $data = $service->list($param);

        return $data;
    }


    /**
     * @api {post} /api/user/userAdd   用户管理——用户添加/编辑
     * @apiVersion 1.0.0
     * @apiGroup User
     *
     * @apiParam {int} user_id          用户ID，编辑用户时传值，添加时传空
     * @apiParam {string} username      用户名
     * @apiParam {string} password      密码
     * @apiParam {int} role_id          关联的角色ID
     * @apiParam {int} status           状态，1启用，2禁用
     * @apiParam {string} remark        备注
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": []
     * }
     */
    public function userAdd()
    {
        $param = $this->request->param();
        $service = new UserService();
        $data = $service->userAdd($param);

        return $data;
    }


    /**
     * @api {post} /api/user/integralAdd   用户管理——添加积分
     * @apiVersion 1.0.0
     * @apiGroup User
     *
     * @apiParam {int} user_id          用户ID
     * @apiParam {int} money            充值金额，负数代表扣除
     * @apiParam {int} rate             汇率
     * @apiParam {int} integral         充值积分
     * @apiParam {int} give_integral    赠送积分，没有要传0
     * @apiParam {string} remark        备注
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": []
     * }
     */
    public function integralAdd()
    {
        $param = $this->request->param();
        $service = new UserService();
        $data = $service->integralAdd($param);

        return $data;
    }


    /**
     * @api {get} /api/user/productsList   用户管理——产品列表下拉框选择
     * @apiVersion 1.0.0
     * @apiGroup User
     *
     * @apiParam {int} is_all              是否展示全部数据，0否，1是，不传默认1
     *
     * @apiSuccess {int} product_id               产品ID
     * @apiSuccess {String} name                  产品名称
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": [
     * {
     * "product_id": 1,
     * "name": "Whatsapp 印度"
     * },
     * {
     * "product_id": 2,
     * "name": "WhatsApp 混合"
     * }
     * ]
     * }
     */
    public function productsList()
    {
        $param = $this->request->param();
        $service = new UserService();
        $data = $service->productsList($param);

        return $data;
    }


    /**
     * @api {get} /api/user/countryList   国家列表下拉框
     * @apiVersion 1.0.0
     * @apiGroup User
     *
     * @apiParam {int} is_used            是否正在使用中（提前拿号），0否，1是，默认为空
     * @apiParam {int} is_add_all         是否加上所有国家（国家比重配置），0否，1是，默认为空
     *
     * @apiSuccess {int} id               国家编码
     * @apiSuccess {String} name          国家名称
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": [
     * {
     * "id": CN,
     * "name": "CN-中国"
     * },
     * ]
     * }
     */
    public function countryList()
    {
        $param = $this->request->param();
        $service = new UserService();
        $data = $service->countryList($param);

        return $data;
    }


    /**
     * @api {get} /api/user/channelList   用户管理——渠道列表下拉框选择
     * @apiVersion 1.0.0
     * @apiGroup User
     *
     * @apiSuccess {int} id               渠道ID
     * @apiSuccess {String} name          渠道名称
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": [
     * {
     * "id": 2,
     * "name": "渠道名称2"
     * },
     * {
     * "id": 3,
     * "name": "渠道名称3"
     * },
     * {
     * "id": 4,
     * "name": "渠道名称5"
     * }
     * ]
     * }
     */
    public function channelList()
    {
        $param = $this->request->param();
        $service = new UserService();
        $data = $service->channelList($param);

        return $data;
    }


    /**
     * @api {post} /api/user/setUserPrice   用户管理——添加项目（配置价格）
     * @apiVersion 1.0.0
     * @apiGroup User
     *
     * @apiParam {int} user_id          用户ID
     * @apiParam {array} config         价格配置json串，格式：[{"product_id":1, "price":17, "max_limit":1000, "channel":[{"channel_ids":"1,2","weight":50},{"channel_ids":"3","weight":50}]},{"product_id":2, "price":18, "max_limit":1000, "channel":[{"channel_ids":"1,2","weight":50},{"channel_ids":"3","weight":50}]}]，如果没有传[]
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": []
     * }
     */
    public function setUserPrice()
    {
        $param = $this->request->param();
        $service = new UserService();
        $data = $service->setUserPrice($param);

        return $data;
    }


    /**
     * @api {post} /api/user/userDelete   用户管理——删除用户
     * @apiVersion 1.0.0
     * @apiGroup User
     *
     * @apiParam {int} user_id          用户ID
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": []
     * }
     */
    public function userDelete()
    {
        $param = $this->request->param();
        $service = new UserService();
        $data = $service->userDelete($param);

        return $data;
    }


    /**
     * @api {post} /api/user/setExchangeRate   用户管理——用户汇率设置
     * @apiVersion 1.0.0
     * @apiGroup User
     *
     * @apiParam {int} user_id          要设置汇率的用户ID
     * @apiParam {int} exchange_rate    汇率值
     *
     * @apiSuccessExample Success-Response:
     * {
     *  "result": 0,
     *  "tips": "success",
     *  "data": []
     * }
     */
    public function setExchangeRate()
    {
        $param = $this->request->param();
        $service = new UserService();
        $data = $service->setExchangeRate($param);

        return $data;
    }


    /**
     * @api {post} /api/user/generateSecret   用户管理——用户秘钥生成/重置
     * @apiVersion 1.0.0
     * @apiGroup User
     *
     * @apiParam {int} user_id          用户ID
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": []
     * }
     */
    public function generateSecret()
    {
        $param = $this->request->param();
        $service = new UserService();
        $data = $service->generateSecret($param);

        return $data;
    }


    /**
     * @api {get} /api/user/getUserProduct   用户管理——获取指定用户产品下拉列表
     * @apiVersion 1.0.0
     * @apiGroup User
     *
     * @apiParam {int} user_id                    用户ID
     *
     * @apiSuccess {int} product_id               产品ID
     * @apiSuccess {String} name                  产品名称
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": [
     * {
     * "product_id": 1,
     * "name": "Whatsapp 印度"
     * },
     * {
     * "product_id": 2,
     * "name": "WhatsApp 混合"
     * }
     * ]
     * }
     */
    public function getUserProduct()
    {
        $param = $this->request->param();
        $service = new UserService();
        $data = $service->getUserProduct($param);

        return $data;
    }


    /**
     * @api {get} /api/user/getUserChannel   用户管理——获取指定用户渠道下拉列表
     * @apiVersion 1.0.0
     * @apiGroup User
     *
     * @apiParam {int} user_id               用户ID
     * @apiParam {int} product_id            产品ID
     *
     * @apiSuccess {int} id               渠道ID
     * @apiSuccess {String} name          渠道名称
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": [
     * {
     * "id": 2,
     * "name": "渠道名称2"
     * },
     * {
     * "id": 3,
     * "name": "渠道名称3"
     * },
     * {
     * "id": 4,
     * "name": "渠道名称5"
     * }
     * ]
     * }
     */
    public function getUserChannel()
    {
        $param = $this->request->param();
        $service = new UserService();
        $data = $service->getUserChannel($param);

        return $data;
    }


    /**
     * @api {post} /api/user/setChannelWeightConfig     用户管理——精细运营——渠道比重配置（废弃使用）
     * @apiVersion 1.0.0
     * @apiGroup User
     *
     * @apiParam {int} user_id          用户ID
     * @apiParam {int} product_id       产品ID
     * @apiParam {array} config         配置json串，格式：[{"channel_ids":"1,2", "weight":20},{"channel_ids":"1,2", "weight":80}]，如果没有传[]
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": []
     * }
     */
    public function setChannelWeightConfig()
    {
        $param = $this->request->param();
        $service = new UserService();
        $data = $service->setChannelWeightConfig($param);

        return $data;
    }


    /**
     * @api {post} /api/user/setCountryWeightConfig     用户管理——精细运营——国家比重配置
     * @apiVersion 1.0.0
     * @apiGroup User
     *
     * @apiParam {int} user_id          用户ID
     * @apiParam {int} product_id       产品ID
     * @apiParam {array} config         配置json串，格式：[{"country":"ALL","weight":50},{"country":"US","weight":60}]，如果没有传[]
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": []
     * }
     */
    public function setCountryWeightConfig()
    {
        $param = $this->request->param();
        $service = new UserService();
        $data = $service->setCountryWeightConfig($param);

        return $data;
    }


    /**
     * @api {post} /api/user/setChannelCountryConfig     用户管理——精细运营——渠道国家配置
     * @apiVersion 1.0.0
     * @apiGroup User
     *
     * @apiParam {int} user_id          用户ID
     * @apiParam {int} product_id       产品ID
     * @apiParam {array} config         配置json串，格式：[{"channel_ids":"1,2", "country":"US,TH"},{"channel_ids":"3", "country":"AA"}]，如果没有传[]
     *
     * @apiSuccessExample Success-Response:
     * {
     * "result": 0,
     * "tips": "success",
     * "data": []
     * }
     */
    public function setChannelCountryConfig()
    {
        $param = $this->request->param();
        $service = new UserService();
        $data = $service->setChannelCountryConfig($param);

        return $data;
    }


}




