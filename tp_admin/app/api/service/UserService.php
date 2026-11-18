<?php

namespace app\api\service;


use app\api\service\export\DownloadExcel;
use think\facade\Db;
use think\Exception;
use think\Request;
use think\facade\Validate;

/**
 * 用户管理
 */
class UserService extends BaseService
{


    /**
     * 获取单个用户信息
     */
    public function userInfo()
    {
        // 当前用户信息
        $user = $this->getCurrentUser();

        $userData = $this->getUserInfo($user['id']);

        return returnJson(0, 'success', $userData);
    }


    /**
     * 列表
     * @param $param
     */
    public function userList($param)
    {
        $username = isset($param['username']) ? trim($param['username']) : '';
        $status = isset($param['status']) ? $param['status'] : '';
        $begin_time = isset($param['begin_time']) ? $param['begin_time'] : '';
        $end_time = isset($param['end_time']) ? $param['end_time'] : '';
        $page = isset($param['page']) ? $param['page'] : 1;
        $size = isset($param['size']) ? $param['size'] : 10;
        $export = isset($param['export']) ? $param['export'] : 0;

        $where = 'status in (1, 2)';

        // 当前用户信息
        $user = $this->getCurrentUser();

        // 列表权限，1：普通用户只能看到自己的数据，2：超级管理员看到所有数据，3：代理能看到名下所有用户数据
        if ($user['is_admin'] != 1) {      // 不是后台角色
            $where .= " and (p_uid = {$user['id']} or top_uid = {$user['id']})";
            // 排除自己
            $where .= " and id <> {$user['id']}";
        }

        // 条件筛选
        if ($username) {
            $where .= " and username like '%{$username}%'";
        }
        if ($status) {
            $where .= ' and status = ' . $status;
        }
        if ($begin_time && $end_time) {
            $where .= ' and create_time >= ' . $begin_time . ' and create_time <= ' . $end_time;
        }

        $query = Db::table('user')
            ->field('id, username, role_id, integral, status, exchange_rate, create_time, remark')
            ->where($where)
            ->order('id DESC');

        if ($export) {
            $data = $query->select()->toArray();
        } else {
            $totalQuery = clone $query;
            $total = $totalQuery->count();
            $data = $query->page($page, $size)->select()->toArray();
        }

        // 用户id
        $user_ids = array_column($data, 'id');

        // 查询项目信息
        $priceData = Db::table('user_products_price')
            ->where('user_id', 'in', $user_ids)
            ->where('status', 1)
            ->field('user_id, product_id, channel_ids, price, max_limit, cw_cfg, nw_cfg, cp_cfg, chn_cfg')
            ->select()->toArray();

        $priceMapData = [];
        foreach ($priceData as $datum) {
            $priceMapData[$datum['user_id']][] = $datum;
        }

        // 查询角色名称
        $roleNameData = Db::table('roles')->column('rolename', 'id');

        // 查询api_token信息
        $tokenData = Db::table('user_secret')->column('api_token', 'user_id');

        foreach ($data as $key => &$value) {

            $user_id = $value['id'];

            // 角色名称
            $value['rolename'] = $roleNameData[$value['role_id']] ?? '';
            // 时间转换
            $value['create_time'] = date('Y-m-d H:i:s', $value['create_time']);
            // 汇率
            if (!$value['exchange_rate']) {
                $value['exchange_rate'] = $this->getOneSysConfigByKey('exchangeRate');
            }

            // api_token
            $value['api_token'] = $tokenData[$user_id] ?? '';

            // 添加过的项目
            //$value['price_config'] = $priceMapData[$user_id] ?? [];

            // 渠道权重配置
            $configData = $priceMapData[$user_id] ?? [];
            foreach ($configData as &$v) {

                // 按权重分类
                $cw_cfg = $v['cw_cfg'];
                // 需要兼容一下之前没有设置的值
                if ($v['channel_ids'] && !$cw_cfg) {
                    // 默认100
                    $cw_cfg = str_replace(',', '_', $v['channel_ids']) . "-100";
                }

                $cw_cfg_arr = $cw_cfg ? explode(',', $cw_cfg) : [];

                foreach ($cw_cfg_arr as $cw) {

                    $cw_arr = explode('-', $cw);
                    $v['channel'][] = [
                        'channel_ids' => str_replace('_', ',', $cw_arr[0]),
                        'weight' => $cw_arr[1],
                    ];
		}

		$cp_cfg = $v['cp_cfg'];
                if ($cp_cfg) {
                    $cp_cfg_arr =explode(',', $cp_cfg) ;
                    foreach ($cp_cfg_arr as $cp) {
                        $cp_arr = explode('-', $cp);
                        $v['country_price'][] = [
                            'country_ids' => str_replace('_', ',', $cp_arr[0]),
                            'price' => $cp_arr[1],
                        ];
                    }
                }
            }
            $value['price_config'] = $configData;

            // 国家权重配置
            $nwConfigProductMap = [];
            foreach ($configData as $v_) {

                // 按权重分类
                $nw_cfg = $v_['nw_cfg'];
                $nw_cfg_arr = $nw_cfg ? explode(',', $nw_cfg) : [];

                $nw_weight_map = [];
                foreach ($nw_cfg_arr as $vn) {
                    $vn_arr = $vn ? explode('-', $vn) : [];

                    if (count($vn_arr) == 2) {
                        if (isset($nw_weight_map[$vn_arr[1]])) {
                            $nw_weight_map[$vn_arr[1]] = $nw_weight_map[$vn_arr[1]] . ",{$vn_arr[0]}";
                        } else {
                            $nw_weight_map[$vn_arr[1]] = $vn_arr[0];
                        }
                    }
                }

                foreach ($nw_weight_map as $n_weight => $country) {
                    $nwConfigProductMap[$v_['product_id']][] = [
                        'country' => $country,
                        'weight' => $n_weight,
                    ];
                }
            }
            $value['nw_cfg'] = $nwConfigProductMap;

            // 渠道国家配置
            $chnConfig = [];
            foreach ($configData as $cv) {

                $chn_cfg = $cv['chn_cfg'];
                $chn_cfg_arr = $chn_cfg ? json_decode($chn_cfg, true) : [];

                foreach ($chn_cfg_arr as $k1 => $v1) {
                    $chnConfig[$cv['product_id']][] = [
                        'channel_ids' => (string)$k1,
                        'country' => $v1,
                    ];
                }
            }
            $value['chn_cfg'] = $chnConfig;
        }

        if ($export) {
            return $data;
        } else {
            $returnData = [
                'total' => $total,
                'current_page' => $page,
                'data' => $data
            ];
            return returnJson(0, 'success', $returnData);
        }
    }


    /**
     * 用户列表导出
     * @param $param
     */
    public function userListExport($param)
    {
        $data = $this->userList($param);

        $title = ["账户名称", "角色名称", "用户ID", "积分", "用户状态", "创建时间"];

        $exportData = [];
        foreach ($data as $key => $value) {

            $exportData[] = [
                $value['username'],
                $value['rolename'],
                $value['id'],
                $value['integral'],
                $value['status'] == 1 ? '启用' : '禁用',
                $value['create_time'],
            ];

        }

        $downloadExcel = new DownloadExcel();
        $downloadExcel->export($title, $exportData, "记录导出.xlsx");
    }


    /**
     * 用户汇率设置
     * @param $param
     */
    public function setExchangeRate($param)
    {
        $user_id = isset($param['user_id']) ? $param['user_id'] : '';
        $exchange_rate = isset($param['exchange_rate']) ? $param['exchange_rate'] : '';

        if (!$user_id) {
            return returnJson(-1, 'wrong parameter');
        }

        $rs = Db::table('user')
            ->where('id', $user_id)
            ->update([
                'exchange_rate' => $exchange_rate,
                'update_time' => time(),
            ]);

        if ($rs) {
            return returnJson(0, 'success');
        } else {
            return returnJson(-1, 'fail');
        }
    }


    /**
     * 修改密码
     * @param $param
     */
    public function modifyPassword($param)
    {
        $user_id = isset($param['user_id']) ? $param['user_id'] : '';
        $password = isset($param['password']) ? trim($param['password']) : '';

        if (!$user_id || !$password) {
            return returnJson(-1, 'wrong parameter');
        }

        // 判断用户是否存在
        $is_exist = Db::table('user')->where('id', $user_id)->find();
        if (!$is_exist) {
            return returnJson(-1, 'user does not exist');
        }

        // 密码正则校验
        if (!$this->passwordCheck($password)) {
            return returnJson(-1, 'Password verification error');
        }

        $rs = Db::table('user')
            ->where('id', $user_id)
            ->update([
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'expire_time' => time(),
                'update_time' => time(),
            ]);

        if ($rs) {
            return returnJson(0, 'success');
        } else {
            return returnJson(-1, 'fail');
        }
    }


    /**
     * 用户添加/编辑
     * @param $param
     */
    public function userAdd($param)
    {
        $validate = Validate::rule([
            'user_id' => 'number',
            'username' => 'require|max:255',
            'password' => 'max:50',
            'role_id' => 'require|number',
            'status' => 'require|number|in:1,2',
            'remark' => 'max:255',
        ]);
        if (!$validate->check($param)) {
            return returnJson(-1, $validate->getError());
        }

        $user_id = isset($param['user_id']) ? $param['user_id'] : '';
        $username = isset($param['username']) ? trim($param['username']) : '';
        $password = isset($param['password']) ? trim($param['password']) : '';
        $role_id = $param['role_id'];
        $status = $param['status'];
        $remark = isset($param['remark']) ? $param['remark'] : '';

        // 判断角色是否存在
        $roles = Db::table('roles')->where('id', $role_id)->where('status', 1)->find();
        if (!$roles) {
            return returnJson(-1, 'role does not exist');
        }

        // 当前登录用户
        $currentUser = $this->getCurrentUser();
        $current_role_id = $currentUser['role_id'];

        $datagram = [
            'username' => $username,
            'role_id' => $role_id,
            'status' => $status,
            'remark' => $remark,
        ];

        if ($user_id) {     // 编辑

            // 超级管理员不能编辑
            $user = Db::table('user')->where('id', $user_id)->find();
            if ($user['role_id'] == 1) {
                return returnJson(-1, 'cannot edit');
            }

            // 用户名不能重复
            $is_exist = Db::table('user')
                ->where('username', $username)
                ->where('id', '<>', $user_id)
                ->find();

            if ($is_exist) {
                return returnJson(-1, 'user already exists');
            }

            $updateData = $datagram;
            $updateData['update_time'] = time();
            $rs = Db::table('user')
                ->where('id', $user_id)
                ->update($updateData);

            $insertId = $user_id;

        } else {    // 添加

            // 超级管理员不能添加
            if ($role_id == 1) {
                return returnJson(-1, 'Cannot add super administrator');
            }

            // 正则密码校验
            if (!$this->passwordCheck($password)) {
                return returnJson(-1, 'Password verification error');
            }

            // 用户名不能重复
            $is_exist = Db::table('user')
                ->where('username', $username)
                ->find();

            if ($is_exist) {
                return returnJson(-1, 'user already exists');
            }

            $insertData = $datagram;
            $insertData['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
            $insertData['create_time'] = time();
            $tempinsertId = Db::table('user')->insertGetId($insertData);

            // 2023.12.20 用户user_id = 自增ID + 10000
            $insertId = $tempinsertId + 10000;

            Db::table('user')->where('tid', $tempinsertId)->update(['id' => $insertId]);

            // 添加用户要生成API秘钥
            $srs = $this->updateUserSecret($insertId);
        }

        // 查询当前用户的角色信息
        $currentUserRole = Db::table('roles')->where('id', $currentUser['role_id'])->find();
        $currentIsAdmin = $currentUserRole['is_admin'];
        // 查询要添加的角色信息
        $addRole = Db::table('roles')->where('id', $role_id)->find();
        $addIsAdmin = $addRole['is_admin'];

        // 顶级代理ID，记录超级管理员的直属下级角色ID，即代理（管理员）
        // 注：用户所属角色修改后不会更新这个用户名下已有用户的数据
        if ($currentIsAdmin) {    // 后台管理人员添加

            if ($addIsAdmin) {    // 超管添加后台管理人员
                $top_uid = 0;
            } else {      // 超管添加代理或普通用户
                $top_uid = $insertId;
            }

        } else {
            $top_uid = $currentUser['top_uid'];
        }

        Db::table('user')->where('id', $insertId)
            ->update(['p_uid' => $currentUser['id'], 'top_uid' => $top_uid]);

        // 同步redis数据
        $this->syncRedisUser($insertId);

        return returnJson(0, 'success');
    }


    /**
     * 添加积分
     * @param $param
     */
    public function integralAdd($param)
    {
        $validate = Validate::rule([
            'user_id' => 'require|number',
            'money' => 'require',
            'rate' => 'require',
            'integral' => 'require',
            'give_integral' => 'require',
            'remark' => 'max:255',
        ]);
        if (!$validate->check($param)) {
            return returnJson(-1, $validate->getError());
        }

        $user_id = $param['user_id'];
        $money = $param['money'];
        $rate = $param['rate'];
        $integral = $param['integral'];
        $give_integral = $param['give_integral'];
        $remark = isset($param['remark']) ? $param['remark'] : '';

        // 判断积分公式是否正确
        // 充值积分=充值金额*汇率*100
        $check_integral = $money * $rate * 100;
        if ($check_integral != $integral) {
            return returnJson(-1, 'integral calculation error');
        }

        // 当前登录用户
        $currentUser = $this->getCurrentUser();

        // 不能自己给自己加积分
        if ($user_id == $currentUser['id']) {
            return returnJson(-1, 'Please contact the administrator to recharge');
        }

        // 启动事务
        Db::startTrans();
        try {

            // 1、给用户加积分，用户实际得到的积分=充值积分+赠送积分
            $user_change_integral = $integral + (int)$give_integral;

            // 加锁
            $user = Db::table('user')->where('id', $user_id)->lock(true)->find();
            if (!$user) {
                throw new Exception('user does not exist');
            }
            // 判断用户余额，因为这里可能是扣积分
            $user_old_integral = $user['integral'];
            $user_final_integral = $user_change_integral + $user_old_integral;
            if ($user_final_integral < 0) {
                throw new Exception('Insufficient user integral');
            }

            // 判断顶级代理积分是否足够，代理需要减去相应的积分
            $top_uid = $user['top_uid'];
            if ($top_uid > 0 && $top_uid != $user['id']) {   // 不是超级管理员
                $topUser = Db::table('user')->where('id', $top_uid)->lock(true)->find();
                $top_old_integral = $topUser['integral'];
                $top_final_integral = $top_old_integral - $user_change_integral;
                if ($top_final_integral < 0) {
                    throw new Exception('Insufficient integral');
                }

                $toprs = Db::table('user')
                    ->where('id', $top_uid)
                    ->update([
                        'integral' => $top_final_integral,
                        'is_integral_mark' => 0,      // 是否触发余额不足标识，0否，1是
                        'is_mark' => 0,               // 是否触发余额不足标识，0否，1是（快没钱了，冻结金额还有钱）
                        'update_time' => time(),
                    ]);
                if (!$toprs) {
                    throw new Exception('Integral update failed');
                }

                // 添加交易记录
                $insertTopRechargeData = [
                    'user_id' => $top_uid,
                    'type' => 3,     // 类型 1、充值 2、退还 3、支出
                    'money' => -$money,
                    'rate' => $rate,
                    'integral' => -$user_change_integral,
                    'remark' => $remark,
                    'before_integral' => $top_old_integral,
                    'after_integral' => $top_final_integral,
                    'create_time' => time(),
                ];
                $tirs = Db::table('user_recharge')->insert($insertTopRechargeData);
                if (!$tirs) {
                    throw new Exception('Adding recharge record failed');
                }

                // 更新代理余额
                $top_redis_user = $this->getUserIntegral($top_uid);
                $this->syncRedisUserIntegral($top_uid, $top_final_integral);
                // 同步redis数据
                $this->syncRedisUser($top_uid);

            }

            $rs = Db::table('user')
                ->where('id', $user_id)
                ->update([
                    'integral' => $user_final_integral,
                    'is_integral_mark' => 0,      // 是否触发余额不足标识，0否，1是
                    'is_mark' => 0,               // 是否触发余额不足标识，0否，1是（快没钱了，冻结金额还有钱）
                    'update_time' => time(),
                ]);
            if (!$rs) {
                throw new Exception('Integral update failed');
            }

            // 2、添加user_recharge表记录
            $insertRechargeData = [
                'user_id' => $user_id,
                'type' => 1,     // 类型 1、充值 2、退还 3、支出
                'money' => $money,
                'rate' => $rate,
                'integral' => $integral,
                'give_integral' => $give_integral,
                'remark' => $remark,
                'before_integral' => $user_old_integral,
                'after_integral' => $user_final_integral,
                'create_time' => time(),
                'order_time' => time(),
            ];
            $irs = Db::table('user_recharge')->insert($insertRechargeData);
            if (!$irs) {
                throw new Exception('Adding recharge record failed');
            }

            // 3、添加user_recharge_alone表记录
            $insertRechargeData = [
                'user_id' => $user_id,
                'type' => 1,     // 类型 1、充值 2、退还 3、支出
                'money' => $money,
                'rate' => $rate,
                'integral' => $integral,
                'give_integral' => $give_integral,
                'remark' => $remark,
                'before_integral' => $user_old_integral,
                'after_integral' => $user_final_integral,
                'create_time' => time(),
            ];
            $airs = Db::table('user_recharge_alone')->insert($insertRechargeData);
            if (!$airs) {
                throw new Exception('Adding recharge record failed');
            }

            // 用户充值成功，更新redis数据
            $redis_user = $this->getUserIntegral($user_id);
            $this->syncRedisUserIntegral($user_id, $user_final_integral);
            // 同步redis数据
            $this->syncRedisUser($user_id);

            // 提交事务
            Db::commit();
        } catch (\Exception $e) {
            // 回滚事务
            Db::rollback();

            return returnJson(-1, $e->getMessage());
        }

        return returnJson(0, 'success');
    }


    /**
     * 产品列表下拉框选择
     * @param $param
     */
    public function productsList($param)
    {
        $is_all = $param['is_all'] ?? 1;       // 是否展示全部数据，0否，1是，不传默认1

        // 当前登录用户
        $currentUser = $this->getCurrentUser();
        $user_id = $currentUser['id'];
        $is_admin = $currentUser['is_admin'];

        // 根据用户角色展示相应的内容
        if ($is_admin == 1 && $is_all == 1) {
            // 管理人员，展示全部产品
            $data = Db::table('products')
                ->field('product_id, concat(product_id, "-", name) as name')
                ->select()->toArray();

        } else {
            // 其他用户，只展示他自己配置的
            $data = Db::table('user_products_price' . ' a')
                ->join('products' . ' b', 'a.product_id = b.product_id', 'left')
                ->where('a.user_id', $user_id)
                ->where('a.status', 1)
                ->field('a.product_id, concat(a.product_id, "-", b.name) as name')
                ->select()->toArray();

        }

        return returnJson(0, 'success', $data);
    }


    /**
     * 用户管理——获取指定用户产品下拉列表
     * @param $param
     */
    public function getUserProduct($param)
    {
        $user_id = $param['user_id'] ?? '';
        if (!$user_id) {
            return returnJson(-1, "参数错误");
        }

        $data = Db::table('user_products_price' . ' a')
            ->join('products' . ' b', 'a.product_id = b.product_id', 'left')
            ->where('a.user_id', $user_id)
            ->where('a.status', 1)
            ->field('a.product_id, concat(a.product_id, "-", b.name) as name')
            ->select()->toArray();

        return returnJson(0, 'success', $data);
    }


    /**
     * 渠道列表下拉框选择
     * @param $param
     */
    public function channelList($param)
    {
        // 当前登录用户
        $currentUser = $this->getCurrentUser();
        $user_id = $currentUser['id'];
        $is_admin = $currentUser['is_admin'];

        // 根据用户角色展示相应的数据
        if ($is_admin == 1) {
            // 后台管理人员，展示全部渠道
            $data = Db::table('channel_config')
                ->field('id, name')
                ->where('status', 1)
                ->select()->toArray();

        } else {
            // 其余人员，只展示给他配置的渠道
            $channel_ids_data = Db::table('user_products_price')
                ->where('user_id', $user_id)
                ->where('status', 1)
                ->column('channel_ids');

            $channel_ids = [];
            foreach ($channel_ids_data as $channel_ids_datum) {
                $channel_ids_datum_arr = explode(',', $channel_ids_datum);
                if ($channel_ids_datum_arr) {
                    $channel_ids = array_merge($channel_ids, $channel_ids_datum_arr);
                }
            }
            $channel_ids = array_unique($channel_ids);

            $data = Db::table('channel_config')
                ->where('id', 'in', $channel_ids)
                ->where('status', 1)
                ->field('id, name')
                ->select()->toArray();

        }

        return returnJson(0, 'success', $data);
    }


    /**
     * 用户管理——获取指定用户渠道下拉列表
     * @param $param
     */
    public function getUserChannel($param)
    {
        $user_id = $param['user_id'] ?? '';
        $product_id = $param['product_id'] ?? '';
        if (!$user_id || !$product_id) {
            return returnJson(-1, "参数错误");
        }

        $channel_ids_data = Db::table('user_products_price')
            ->where('product_id', $product_id)
            ->where('user_id', $user_id)
            ->where('status', 1)
            ->column('channel_ids');

        $channel_ids = [];
        foreach ($channel_ids_data as $channel_ids_datum) {
            $channel_ids_datum_arr = explode(',', $channel_ids_datum);
            if ($channel_ids_datum_arr) {
                $channel_ids = array_merge($channel_ids, $channel_ids_datum_arr);
            }
        }
        $channel_ids = array_unique($channel_ids);

        $data = Db::table('channel_config')
            ->where('id', 'in', $channel_ids)
            ->where('status', 1)
            ->field('id, name')
            ->select()->toArray();

        return returnJson(0, 'success', $data);
    }


    /**
     * 添加项目（配置价格）
     * @param $param
     */
    public function setUserPrice($param)
    {
        $user_id = isset($param['user_id']) ? $param['user_id'] : '';
        $config = isset($param['config']) ? $param['config'] : '';

        // 参数校验
        if (!$user_id) {
            return returnJson(-1, 'wrong parameter');
        }

        // 这个可能为空，可能删除所有配置
        $decodeConfig = json_decode($config, true);

        // 校验config格式
        $decodeConfig = $decodeConfig ?? [];
        $is_valid = true;
        foreach ($decodeConfig as $v1) {
            $total_weight = 0;
            $valid_product_id = $v1['product_id'] ?? '';
            $valid_channel_arr = $v1['channel'] ?? '';
            $valid_price = $v1['price'] ?? '';
            if (!$valid_product_id || !$valid_channel_arr || !$valid_price) {
                $is_valid = false;
            }

            foreach ($valid_channel_arr as $v11) {
                if (!isset($v11['channel_ids']) || !isset($v11['weight']) || !$v11['channel_ids'] || !$v11['weight']) {
                    $is_valid = false;
                } else {
                    $total_weight += $v11['weight'];
                }
            }

            if ($total_weight != 100) {
                return returnJson(-1, "权重配置渠道加起来需等于100");
            }
        }
        if (!$is_valid) {
            return returnJson(-1, 'wrong parameter config');
        }

        // 检测产品是否重复
        $temp_product_ids = array_column($decodeConfig, 'product_id');
        if (count($temp_product_ids) != count(array_unique($temp_product_ids))) {
            return returnJson(-1, 'The configured product data is duplicated');
        }

        // 检测所选产品是否是可用数据
        $is_exist_product_ids = Db::table('products')
            ->where('product_id', 'in', $temp_product_ids)
            ->column('product_id');
        if (count($is_exist_product_ids) != count($temp_product_ids)) {
            return returnJson(-1, 'Please select a valid product');
        }

        // 检测所选渠道是否是可用数据
        $channel_config = Db::table('channel_config')->where('status', 1)->column('name', 'id');

        // 所选渠道是否存在不可用数据
        $is_valid_mark = false;
        // 同一个产品所选渠道是否重复
        $is_copy_mark = false;
        foreach ($decodeConfig as $item) {

            $t_channel_ids = [];
            foreach ($item['channel'] as $v2) {
                $cid = explode(',', $v2['channel_ids']);
                $t_channel_ids = array_merge($t_channel_ids, $cid);
            }

            foreach ($t_channel_ids as $c_id) {
                if (!isset($channel_config[$c_id])) {
                    $is_valid_mark = true;
                }
            }
            if (count($t_channel_ids) != count(array_unique($t_channel_ids))) {
                $is_copy_mark = true;
            }
        }
        if ($is_valid_mark) {
            return returnJson(-1, 'Please select an effective channel');
        }
        if ($is_copy_mark) {
            return returnJson(-1, 'Channel duplication');
        }

        // 当前登录用户
        $currentUser = $this->getCurrentUser();

        // 只能代理去配置自己的用户价格
        $user = Db::table('user')->where('id', $user_id)->find();
        if ($user['top_uid'] > 0 && $user['top_uid'] != $currentUser['id'] && $user['top_uid'] != $user_id) {
            return returnJson(-1, 'Please contact the administrator to configure');
        }
        // 超管下的用户
        if ($user['top_uid'] == 0 && $currentUser['role_id'] != 1) {
            return returnJson(-1, 'Please contact the super administrator to configure');
        }
        // 自己不能给自己设置
        if ($user_id == $currentUser['id'] && $currentUser['role_id'] != 1) {
            return returnJson(-1, 'Please contact the administrator to configure the project');
        }

        // 说明有代理，且代理不是超管
        if ($user['top_uid'] > 0 && $user['top_uid'] != $user_id) {

            // 查询代理配置的价格
            $topPriceData = Db::table('user_products_price')
                ->where('user_id', $user['top_uid'])
                ->where('status', 1)
                ->column('price', 'product_id');

            $is_true = false;
            // 用户设置的价格不能低于代理的价格
            foreach ($decodeConfig as $k => $v) {
                if ($is_true) {
                    break;
                }

                $top_price = $topPriceData[$v['product_id']] ?? 0;
                if ($v['price'] <= 0 || $top_price > $v['price']) {
                    $is_true = true;
                    break;
                }

            }
            if ($is_true) {
                return returnJson(-1, 'Please choose the right price');
            }
        }

        // 查询原先配置的产品ID
        $old_product_ids = Db::table('user_products_price')
            ->where('user_id', $user_id)
            ->column('product_id');

        // 先删除原有数据
        Db::table('user_products_price')
            ->where('user_id', $user_id)
            ->update(['status' => 2, 'update_time' => time()]);

        // 记录配置成功的产品ID
        $successProduceIds = [];
        // 循环添加或更新
        foreach ($decodeConfig as $key => $value) {

            $product_id = $value['product_id'];
            $channel = $value['channel'];
	    $price = $value['price'];
	    $country_price = $value['country_price'];
            $max_limit = $value['max_limit'] ?? 0;

            if (!$product_id || !$channel || !$price) {
                continue;
            }

            // 数据组装
            $channel_ids_arr = [];
            $cw_cfg_arr = [];
            $cw_map_arr = [];
            foreach ($channel as $kc => $vc) {
                $tc = explode(',', $vc['channel_ids']);
                $channel_ids_arr = array_merge($channel_ids_arr, $tc);

                // 渠道ID_渠道ID-权重
                $save_channel_id = str_replace(',', '_', $vc['channel_ids']);

                $cw_cfg_arr[] = "{$save_channel_id}-{$vc['weight']}";

                // 计算每个渠道的比重
                $one_weight = ceil(bcdiv($vc['weight'], count($tc), 2));
                if ($one_weight <= 0) {
                    $one_weight = 1;
                }

                foreach ($tc as $_id) {
                    $cw_map_arr[] = "{$_id}-{$one_weight}";
                }
	    }

	    $cp_cfg_arr = [];
	    $country_ids_arr = [];
	    if(!empty($country_price)) {
            	foreach ($country_price as $priced) {
                	$tc = explode(',', $priced['country_ids']);
                	$country_ids_arr = array_merge($country_ids_arr, $tc);

                	// 国家价格
                	$save_country_id = str_replace(',', '_', $priced['country_ids']);

                	$cp_cfg_arr[] = "{$save_country_id}-{$priced['price']}";
	   	 }
	    }

            $cw_cfg = $cw_cfg_arr ? implode(',', $cw_cfg_arr) : '';
	    $cp_cfg = $cp_cfg_arr ? implode(',', $cp_cfg_arr) : '';
	    $cw_map = $cw_map_arr ? implode(',', $cw_map_arr) : '';

            // 去重处理
            $channel_ids = implode(',', array_unique($channel_ids_arr));

            $tempData = [
                'user_id' => $user_id,
                'product_id' => $product_id,
                'channel_ids' => $channel_ids,
                'price' => $price,
		'max_limit' => $max_limit,
		'cp_cfg' => $cp_cfg,
                'cw_cfg' => $cw_cfg,
                'cw_map' => $cw_map,
                'status' => 1,
            ];

            $user_products_price = Db::table('user_products_price')
                ->where('user_id', $user_id)
                ->where('product_id', $product_id)
                ->find();

            if ($user_products_price) {
                // 更新
                $updateData = $tempData;
                $updateData['update_time'] = time();
                $rs = Db::table('user_products_price')->where('id', $user_products_price['id'])->update($updateData);

            } else {
                // 添加
                $insertData = $tempData;
                $insertData['create_time'] = time();
                $rs = Db::table('user_products_price')->insert($insertData);

            }

            // 添加成功后
            if ($rs) {
                // 记录下ID
                $successProduceIds[] = $product_id;
                // 同步redis数据
                $this->syncRedisUserProductsPriceOne($user_id, $product_id);
            }
        }

        // redis数据添加
        $this->syncRedisUserProductsPrice($user_id);

        // 删除redis没有配置的产品数据
        $del_product_ids = array_diff($old_product_ids, $successProduceIds);

        $redis = redis_inst();
        foreach ($del_product_ids as $del_product_id) {
            $user_products_key = redis_kmap('user_products_key', ['[USER_ID]' => $user_id, '[PRODUCT_ID]' => $del_product_id]);
            $redis->del($user_products_key);
        }

        return returnJson(0, 'success');
    }


    /**
     * 用户删除
     * @param $param
     */
    public function userDelete($param)
    {
        $user_id = isset($param['user_id']) ? $param['user_id'] : '';

        if (!$user_id) {
            return returnJson(-1, 'wrong parameter');
        }

        $currentUser = $this->getCurrentUser();

        // 超管能删除所有用户，代理只能删除名下用户
        if ($currentUser['role_id'] != 1) {
            $user = Db::table('user')->where('id', $user_id)->find();
            if ($currentUser['id'] != $user['top_uid'] || $currentUser['id'] != $user['p_uid']) {
                return returnJson(-1, 'You can only delete users under your own name');
            }
        }

        // 自己不能删除自己
        if ($user_id == $currentUser['id']) {
            return returnJson(-1, "can't delete itself");
        }

        $rs = Db::table('user')
            ->where('id', $user_id)
            ->update(['status' => 3, 'update_time' => time()]);

        if ($rs) {

            // 同步redis数据
            $this->syncRedisUser($user_id);

            return returnJson(0, 'success');
        } else {
            return returnJson(-1, 'fail');
        }
    }


    /**
     * 用户秘钥生成/重置
     * @param $param
     */
    public function generateSecret($param)
    {
        $user_id = isset($param['user_id']) ? $param['user_id'] : '';
        if (!$user_id) {
            return returnJson(-1, '参数错误');
        }

        // 判断用户是否存在
        $user = Db::table('user')->where('id', $user_id)->find();
        if (!$user) {
            return returnJson(-1, '用户不存在');
        }

        $rs = $this->updateUserSecret($user_id);

        if ($rs) {

            // 同步redis数据
            $this->syncRedisUser($user_id);

            return returnJson(0, 'success');
        } else {
            return returnJson(-1, 'fail');
        }
    }


    /**
     * 更新用户API秘钥信息
     * @param $user_id
     * @return int|string
     */
    public function updateUserSecret($user_id)
    {
        // app_key 生成，规则：随机6位字符串+用户uid
        $app_key = rand_str(6, 6) . $user_id;

        // api_token 生成，规则：随机6位字符串+app_key+当前时间戳+用户uid，最后md5加密
        $api_token = md5(rand_str(6, 7) . $app_key . time() . $user_id);

        $user_secret = Db::table('user_secret')->where('user_id', $user_id)->find();

        $tempParam = [
            'user_id' => $user_id,
            'api_token' => $api_token,
        ];

        if ($user_secret) {
            $tempParam['update_time'] = time();
            $rs = Db::table('user_secret')->where('user_id', $user_id)->update($tempParam);
        } else {
            $tempParam['create_time'] = time();
            $rs = Db::table('user_secret')->where('user_id', $user_id)->insert($tempParam);
        }

        return $rs;
    }


    /**
     * 用户密码正则校验
     * @param $password
     * @return bool
     */
    private function passwordCheck($password)
    {
        // 密码校验，只能是字母、数字、和特殊字符组成，4到16位
        $preg = "/^[a-zA-Z0-9_!@#$%^&*]{4,16}+$/";
        $result = preg_match($preg, $password, $matches);
        if (!$result) {
            return false;
        } else {
            return true;
        }
    }


    /**
     * 国家列表下拉框
     * @param $param
     */
    public function countryList($param)
    {
        $is_used = $param['is_used'] ?? '';
        $is_add_all = $param['is_add_all'] ?? '';

        $where = [];
        if ($is_used) {
            $where[] = ['is_used', '=', $is_used];
        }

        $data = Db::table('country')
            ->field("abbr as id, concat(abbr, '-', name) as name")
            ->where($where)
            ->select()->toArray();

        if ($is_used && $is_add_all) {
            // 加上所有国家
            array_unshift($data, ['id' => 'ALL', 'name' => 'ALL-所有']);
        }

        return returnJson(0, 'success', $data);
    }


    /**
     * 用户管理——精细运营——渠道比重配置（废弃使用）
     * @param $param
     */
    public function setChannelWeightConfig($param)
    {
        $user_id = isset($param['user_id']) ? $param['user_id'] : '';
        $product_id = isset($param['product_id']) ? $param['product_id'] : '';
        $config = isset($param['config']) ? $param['config'] : '';

        // 参数校验
        if (!$user_id || !$product_id) {
            return returnJson(-1, '参数错误');
        }

        // 这个可能为空，可能删除所有配置
        $decodeConfig = json_decode($config, true);

        // 校验config格式
        $decodeConfig = $decodeConfig ?? [];
        $is_valid = true;
        foreach ($decodeConfig as $v1) {
            $valid_channel_ids = $v1['channel_ids'] ?? '';
            // 权重可能为0
            if (!$valid_channel_ids || !isset($v1['weight']) || $v1['weight'] < 0 || !is_numeric($v1['weight'])) {
                $is_valid = false;
            }
        }
        if (!$is_valid) {
            return returnJson(-1, '配置错误，所有参数必填');
        }

        // 检测产品是否是用户已经配置的产品
        $userProductsPrice = Db::table('user_products_price')
            ->where('user_id', $user_id)
            ->where('product_id', $product_id)
            ->where('status', 1)
            ->find();
        if (!$userProductsPrice) {
            return returnJson(-1, '用户产品未配置，先去添加项目中配置');
        }

        // 检测所选渠道是否是可用数据
        $channelIdsArr = explode(',', $userProductsPrice['channel_ids']);
        $channel_config = Db::table('channel_config')
            ->where('id', 'in', $channelIdsArr)
            ->where('status', 1)
            ->column('name', 'id');

        // 所选渠道是否存在不可用数据
        $is_valid_mark = false;
        // 同一个产品所选渠道是否重复
        $is_copy_mark = false;
        // 选中的所有渠道
        $select_channel_ids = [];
        // 总的比例
        $total_weight = 0;
        foreach ($decodeConfig as $item) {
            $t_channel_ids = explode(',', $item['channel_ids']);
            foreach ($t_channel_ids as $c_id) {
                if (!isset($channel_config[$c_id])) {
                    $is_valid_mark = true;
                }
            }
            if (count($t_channel_ids) != count(array_unique($t_channel_ids))) {
                $is_copy_mark = true;
            }

            $select_channel_ids = array_merge($select_channel_ids, $t_channel_ids);
            $total_weight = $total_weight + $item['weight'];
        }
        if ($is_valid_mark) {
            return returnJson(-1, '请选择有效渠道');
        }
        if ($is_copy_mark) {
            return returnJson(-1, '渠道重复');
        }
        if (count($select_channel_ids) != count(array_unique($select_channel_ids))) {
            return returnJson(-1, '渠道配置重复');
        }
        if ($total_weight > 100) {
            return returnJson(-1, '配置比例大于100');
        }

        if ($decodeConfig) {
            // 判断有没有剩余未配置渠道，把剩余的比例归为剩余渠道
            $enableChannelIds = array_keys($channel_config);
            $remainChannelIds = array_diff($enableChannelIds, $select_channel_ids);
            $remain_weight = 100 - $total_weight;
            if ($remainChannelIds && $remain_weight <= 0) {
                return returnJson(-1, '还有未配置渠道，且没有剩余比例可配置');
            }
            if (!$remainChannelIds && $remain_weight > 0) {
                return returnJson(-1, '比例配置需按100配置');
            }
            // 将剩余的加入配置中
            if ($remainChannelIds && $remain_weight) {
                $decodeConfig = array_merge($decodeConfig, [['channel_ids' => implode(',', $remainChannelIds), 'weight' => $remain_weight]]);
            }
        }

        // 当前登录用户
        $currentUser = $this->getCurrentUser();

        // 只能代理去配置自己的用户价格
        $user = Db::table('user')->where('id', $user_id)->find();
        if ($user['top_uid'] > 0 && $user['top_uid'] != $currentUser['id'] && $user['top_uid'] != $user_id) {
            return returnJson(-1, 'Please contact the administrator to configure');
        }
        // 超管下的用户
        if ($user['top_uid'] == 0 && $currentUser['role_id'] != 1) {
            return returnJson(-1, 'Please contact the super administrator to configure');
        }
        // 自己不能给自己设置
        if ($user_id == $currentUser['id'] && $currentUser['role_id'] != 1) {
            return returnJson(-1, 'Please contact the administrator to configure the project');
        }

        // 组装数据
        $cw_cfg_arr = [];
        $cw_map_arr = [];
        foreach ($decodeConfig as $key => $value) {

            // 渠道ID_渠道ID-权重
            $save_channel_id = str_replace(',', '_', $value['channel_ids']);

            $cw_cfg_arr[] = "{$save_channel_id}-{$value['weight']}";

            // 计算每个渠道的比重
            $chan_ids = explode(',', $value['channel_ids']);

            $one_weight = ceil(bcdiv($value['weight'], count($chan_ids)));

            foreach ($chan_ids as $_id) {
                $cw_map_arr[] = "{$_id}-{$one_weight}";
            }
        }

        $cw_cfg = $cw_cfg_arr ? implode(',', $cw_cfg_arr) : '';
        $cw_map = $cw_map_arr ? implode(',', $cw_map_arr) : '';

        Db::table('user_products_price')
            ->where('user_id', $user_id)
            ->where('product_id', $product_id)
            ->update([
                'cw_cfg' => $cw_cfg,
                'cw_map' => $cw_map,
            ]);

        // 同步redis数据
        $this->syncRedisUserProductsPriceOne($user_id, $product_id);

        return returnJson(0, 'success');
    }


    /**
     * 用户管理——精细运营——国家比重配置
     * @param $param
     */
    public function setCountryWeightConfig($param)
    {
        $user_id = isset($param['user_id']) ? $param['user_id'] : '';
        $product_id = isset($param['product_id']) ? $param['product_id'] : '';
        $config = isset($param['config']) ? $param['config'] : '';

        // 参数校验
        if (!$user_id || !$product_id) {
            return returnJson(-1, '参数错误');
        }

        // 这个可能为空，可能删除所有配置
        $decodeConfig = json_decode($config, true);

        // 校验config格式
        $decodeConfig = $decodeConfig ?? [];
        $is_valid = true;
        foreach ($decodeConfig as $v1) {
            $valid_country = $v1['country'] ?? '';
            // 权重可能为0
            if (!$valid_country || !isset($v1['weight']) || $v1['weight'] < 0 || $v1['weight'] > 100 || !is_numeric($v1['weight'])) {
                $is_valid = false;
            }
        }
        if (!$is_valid) {
            return returnJson(-1, '配置错误，所有参数必填，且比重设置0~100');
        }

        // 检测产品是否是用户已经配置的产品
        $userProductsPrice = Db::table('user_products_price')
            ->where('user_id', $user_id)
            ->where('product_id', $product_id)
            ->where('status', 1)
            ->find();
        if (!$userProductsPrice) {
            return returnJson(-1, '用户产品未配置，先去添加项目中配置');
        }

        // 检测所选国家是否是可用数据
        $allCountry = Db::table('country')->column('abbr');

        // 所选国家是否存在不可用数据
        $is_valid_mark = false;
        // 同一个产品所选国家是否重复
        $is_copy_mark = false;
        // 选中的国家
        $select_country_code = [];
        foreach ($decodeConfig as $item) {
            $t_country_codes = explode(',', $item['country']);
            foreach ($t_country_codes as $c_id) {
                if (!in_array($c_id, $allCountry)) {
                    $is_valid_mark = true;
                }
            }
            if (count($t_country_codes) != count(array_unique($t_country_codes))) {
                $is_copy_mark = true;
            }

            $select_country_code = array_merge($select_country_code, $t_country_codes);
        }
        if ($is_valid_mark) {
            return returnJson(-1, '请选择有效渠道');
        }
        if ($is_copy_mark) {
            return returnJson(-1, '国家重复');
        }
        if (count($select_country_code) != count(array_unique($select_country_code))) {
            return returnJson(-1, '国家配置重复');
        }

        // 当前登录用户
        $currentUser = $this->getCurrentUser();

        // 只能代理去配置自己的用户价格
        $user = Db::table('user')->where('id', $user_id)->find();
        if ($user['top_uid'] > 0 && $user['top_uid'] != $currentUser['id'] && $user['top_uid'] != $user_id) {
            return returnJson(-1, 'Please contact the administrator to configure');
        }
        // 超管下的用户
        if ($user['top_uid'] == 0 && $currentUser['role_id'] != 1) {
            return returnJson(-1, 'Please contact the super administrator to configure');
        }
        // 自己不能给自己设置
        if ($user_id == $currentUser['id'] && $currentUser['role_id'] != 1) {
            return returnJson(-1, 'Please contact the administrator to configure the project');
        }

        // 组装数据
        $nw_cfg_arr = [];
        foreach ($decodeConfig as $key => $value) {

            $save_country = explode(',', $value['country']);

            foreach ($save_country as $country_code) {
                // 国家编码-权重
                $nw_cfg_arr[] = "{$country_code}-{$value['weight']}";
            }
        }

        $nw_cfg = $nw_cfg_arr ? implode(',', $nw_cfg_arr) : '';

        Db::table('user_products_price')
            ->where('user_id', $user_id)
            ->where('product_id', $product_id)
            ->update([
                'nw_cfg' => $nw_cfg,
            ]);

        // 同步redis数据
        $this->syncRedisUserProductsPriceOne($user_id, $product_id);

        return returnJson(0, 'success');
    }


    /**
     * 用户管理——精细运营——渠道国家配置
     * @param $param
     */
    public function setChannelCountryConfig($param)
    {
        $user_id = isset($param['user_id']) ? $param['user_id'] : '';
        $product_id = isset($param['product_id']) ? $param['product_id'] : '';
        $config = isset($param['config']) ? $param['config'] : '';

        // 参数校验
        if (!$user_id || !$product_id) {
            return returnJson(-1, '参数错误');
        }

        // 这个可能为空，可能删除所有配置
        $decodeConfig = json_decode($config, true);

        // 校验config格式
        $decodeConfig = $decodeConfig ?? [];
        $is_valid = true;
        foreach ($decodeConfig as $v1) {
            $valid_channel_ids = $v1['channel_ids'] ?? '';
            $valid_country = $v1['country'] ?? '';
            if (!$valid_channel_ids || !$valid_country) {
                $is_valid = false;
            }
        }
        if (!$is_valid) {
            return returnJson(-1, '配置错误，所有参数必填');
        }

        // 检测产品是否是用户已经配置的产品
        $userProductsPrice = Db::table('user_products_price')
            ->where('user_id', $user_id)
            ->where('product_id', $product_id)
            ->where('status', 1)
            ->find();
        if (!$userProductsPrice) {
            return returnJson(-1, '用户产品未配置，先去添加项目中配置');
        }

        // 检测所选渠道是否是可用数据
        $channelIdsArr = explode(',', $userProductsPrice['channel_ids']);
        $channel_config = Db::table('channel_config')
            ->where('id', 'in', $channelIdsArr)
            ->where('status', 1)
            ->column('name', 'id');

        // 检测是否有效国家
        $allCountryMap = Db::table('country')->column('abbr');

        // 选中的所有渠道
        $select_channel_ids = [];
        foreach ($decodeConfig as $item) {
            $t_channel_ids = explode(',', $item['channel_ids']);
            foreach ($t_channel_ids as $c_id) {
                if (!isset($channel_config[$c_id])) {
                    return returnJson(-1, '请选择有效渠道');
                }
            }
            if (count($t_channel_ids) != count(array_unique($t_channel_ids))) {
                return returnJson(-1, '渠道重复');
            }

            $select_channel_ids = array_merge($select_channel_ids, $t_channel_ids);

            // 判断国家是否有效
            $t_country_arr = explode(',', $item['country']);

            foreach ($t_country_arr as $tc) {
                if (!in_array($tc, $allCountryMap)) {
                    return returnJson(-1, '请选择有效国家');
                }
            }

            // 判断国家不能重复
            if (count($t_country_arr) != count(array_unique($t_country_arr))) {
                return returnJson(-1, '国家重复');
            }
        }
        if (count($select_channel_ids) != count(array_unique($select_channel_ids))) {
            return returnJson(-1, '渠道配置重复');
        }

        // 当前登录用户
        $currentUser = $this->getCurrentUser();

        // 只能代理去配置自己的用户价格
        $user = Db::table('user')->where('id', $user_id)->find();
        if ($user['top_uid'] > 0 && $user['top_uid'] != $currentUser['id'] && $user['top_uid'] != $user_id) {
            return returnJson(-1, 'Please contact the administrator to configure');
        }
        // 超管下的用户
        if ($user['top_uid'] == 0 && $currentUser['role_id'] != 1) {
            return returnJson(-1, 'Please contact the super administrator to configure');
        }
        // 自己不能给自己设置
        if ($user_id == $currentUser['id'] && $currentUser['role_id'] != 1) {
            return returnJson(-1, 'Please contact the administrator to configure the project');
        }

        // 组装数据
        $chn_cfg = [];
        foreach ($decodeConfig as $key => $value) {
            $chn_cfg[$value['channel_ids']] = $value['country'];
        }

        Db::table('user_products_price')
            ->where('user_id', $user_id)
            ->where('product_id', $product_id)
            ->update([
                'chn_cfg' => json_encode($chn_cfg),
            ]);

        // 同步redis数据
        $this->syncRedisUserProductsPriceOne($user_id, $product_id);

        return returnJson(0, 'success');
    }


}



