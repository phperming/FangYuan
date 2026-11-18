<?php

namespace app\api\service;


use app\api\service\export\DownloadExcel;
use think\facade\Db;


/**
 * 消费管理
 */
class RechargeService extends BaseService
{


    /**
     * 列表
     * @param $param
     */
    public function list($param)
    {
        $username = isset($param['username']) ? trim($param['username']) : '';
        $begin_time = isset($param['begin_time']) ? $param['begin_time'] : '';
        $end_time = isset($param['end_time']) ? $param['end_time'] : '';
        $page = isset($param['page']) ? $param['page'] : 1;
        $size = isset($param['size']) ? $param['size'] : 10;
        $export = isset($param['export']) ? $param['export'] : 0;

        $where = "1=1";
        if ($username) {
            // 通过姓名查询用户uid
            $search_user_ids_str = $this->getUserIdsByUserName($username);
            $where .= " and user_id in ({$search_user_ids_str})";
        }
        if ($begin_time) {
            $where .= " and create_time >= {$begin_time}";
        }
        if ($end_time) {
            $where .= " and create_time <= {$end_time}";
        }

        // 列表权限，1：普通用户只能看到自己的数据，2：超级管理员看到所有数据，3：代理能看到名下所有用户数据
        $currentUser = $this->getCurrentUser();
        if ($currentUser['is_admin'] != 1) {      // 不是后台用户
            // 查询名下用户
            $auth_user_ids_str = $this->getChildIdsByUserId($currentUser['id']);
            $where .= " and user_id in ({$auth_user_ids_str})";
        }

        $query = Db::table('user_recharge_alone')
            ->where($where);

        if ($export) {
            // 导出
            $data = $query->order('id DESC')->select()->toArray();
        } else {
            $totalQuery = clone $query;
            $total = $totalQuery->count();
            $data = $query->page($page, $size)->order('id DESC')->select()->toArray();
        }

        // 查询所有用户信息
        $userData = Db::table('user')->column('username', 'id');

        foreach ($data as $key => &$value) {
            $value['create_time'] = date('Y-m-d H:i:s', $value['create_time']);
            $value['username'] = $userData[$value['user_id']] ?? '';

            // 2024.2.23 如果不是管理员，则不用展示备注
            if ($currentUser['is_admin'] != 1) {
                $value['remark'] = '';
            }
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
     * 导出
     * @param $param
     */
    public function listExport($param)
    {
        $data = $this->list($param);

        // 当前用户
        //$user = $this->getCurrentUser();

        $title = ["用户ID", "用户名", "类型", "充值金额(usdt)", "积分明细", "消费前积分", "消费后积分", "充值备注", "创建时间"];

        $exportData = [];
        foreach ($data as $key => $value) {
            $exportData[] = [
                $value['user_id'],
                $value['username'],
                $this->getTypeName($value['type']),
                $value['money'],
                $value['integral'],
                $value['before_integral'],
                $value['after_integral'],
                $value['remark'],
                $value['create_time'],
            ];
        }

        $downloadExcel = new DownloadExcel();
        $downloadExcel->export($title, $exportData, "记录导出.xlsx");
    }


    /**
     * 用户消费列表
     * @param $param
     */
    public function userConsumeList($param)
    {
        $username = isset($param['username']) ? trim($param['username']) : '';
        $begin_time = isset($param['begin_time']) ? $param['begin_time'] : '';
        $end_time = isset($param['end_time']) ? $param['end_time'] : '';
        $page = isset($param['page']) ? $param['page'] : 1;
        $size = isset($param['size']) ? $param['size'] : 10;
        $export = isset($param['export']) ? $param['export'] : 0;

        $where = "b.type in (2, 3)";
        $user_where = 'a.id > 0';
        if ($username) {
            $search_user_ids_str = $this->getUserIdsByUserName($username);
            $user_where .= " and a.id in ({$search_user_ids_str})";
        }

        if ($begin_time) {
            $where .= " and b.create_time >= {$begin_time}";
        }
        if ($end_time) {
            $where .= " and b.create_time < {$end_time}";
        }

        // 列表权限，1：普通用户只能看到自己的数据，2：超级管理员看到所有数据，3：代理能看到名下所有用户数据
        $currentUser = $this->getCurrentUser();
        if ($currentUser['is_admin'] != 1) {      // 不是后台用户
            // 查询名下用户
            $auth_user_ids_str = $this->getChildIdsByUserId($currentUser['id']);
            $user_where .= " and a.id in ({$auth_user_ids_str})";
        }

        $query = Db::table('user' . ' a')
            ->join("user_recharge" . " b", "a.id = b.user_id and {$where}", "left")
            ->where($user_where)
            ->field('a.id as user_id, ABS(sum(b.integral)) as total_integral, a.username')
            ->group('a.id');

        if ($export) {
            // 导出
            $data = $query->order('total_integral DESC, a.id DESC')->select()->toArray();
        } else {
            $totalQuery = clone $query;
            $total = $totalQuery->count();
            $data = $query->page($page, $size)->order('total_integral DESC, a.id DESC')->select()->toArray();
        }

        // 查询所有用户信息
        //$userData = Db::table('user')->column('username', 'id');

        foreach ($data as $key => &$value) {
            $value['type'] = 3;
            if (!$value['total_integral']) {
                $value['total_integral'] = 0;
            }
            //$value['username'] = $userData[$value['user_id']] ?? '';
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
     * 用户消费列表导出
     * @param $param
     */
    public function userConsumeListExport($param)
    {
        $data = $this->userConsumeList($param);

        $title = ["用户ID", "用户名", "类型", "积分"];

        $exportData = [];
        foreach ($data as $key => $value) {
            $exportData[] = [
                $value['user_id'],
                $value['username'],
                $this->getTypeName($value['type']),
                $value['total_integral']
            ];
        }

        $downloadExcel = new DownloadExcel();
        $downloadExcel->export($title, $exportData, "记录导出.xlsx");
    }


    /**
     * 渠道消费列表
     * @param $param
     */
    public function channelConsumeList($param)
    {
        $channelname = isset($param['channelname']) ? trim($param['channelname']) : '';
        $begin_time = isset($param['begin_time']) ? $param['begin_time'] : '';
        $end_time = isset($param['end_time']) ? $param['end_time'] : '';
        $page = isset($param['page']) ? $param['page'] : 1;
        $size = isset($param['size']) ? $param['size'] : 10;
        $export = isset($param['export']) ? $param['export'] : 0;

        $where = "type in (2, 3)";
        if ($channelname) {
            $search_channel_ids_str = $this->getChannelIdsByChannelName($channelname);
            $where .= " and channel_id in ($search_channel_ids_str)";
        }

        if ($begin_time) {
            $where .= " and create_time >= {$begin_time}";
        }
        if ($end_time) {
            $where .= " and create_time < {$end_time}";
        }

        // 列表权限，1：普通用户只能看到自己的数据，2：超级管理员看到所有数据，3：代理能看到名下所有用户数据
        $currentUser = $this->getCurrentUser();
        if ($currentUser['is_admin'] != 1) {      // 不是后台用户
            // 查询名下用户
            $auth_user_ids_str = $this->getChildIdsByUserId($currentUser['id']);
            $where .= " and user_id in ({$auth_user_ids_str})";
        }

        $query = Db::table('user_recharge')
            ->where($where)
            ->field("channel_id, ABS(sum(integral)) as total_integral, DATE_FORMAT(FROM_UNIXTIME(create_time), '%Y-%m-%d') AS days")
            ->group('days, channel_id');

        if ($export) {
            // 导出
            $data = $query->order('days DESC, channel_id ASC')->select()->toArray();
        } else {
            $totalQuery = clone $query;
            $total = $totalQuery->count();
            $data = $query->page($page, $size)->order('days DESC, channel_id ASC')->select()->toArray();
        }

        // 查询所有渠道信息
        $channelData = Db::table('channel_config')->column('name', 'id');

        foreach ($data as $key => &$value) {
            $value['type'] = 3;
            $value['channelname'] = $channelData[$value['channel_id']] ?? '';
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
     * 渠道消费列表导出
     * @param $param
     */
    public function channelConsumeListExport($param)
    {
        $data = $this->channelConsumeList($param);

        $title = ["渠道ID", "渠道名称", "类型", "积分", "消费时间"];

        $exportData = [];
        foreach ($data as $key => $value) {
            $exportData[] = [
                $value['channel_id'],
                $value['channelname'],
                $this->getTypeName($value['type']),
                $value['total_integral'],
                $value['days'],
            ];
        }

        $downloadExcel = new DownloadExcel();
        $downloadExcel->export($title, $exportData, "记录导出.xlsx");
    }


    /**
     * 项目消费列表
     * @param $param
     */
    public function productList($param)
    {
        $username = isset($param['username']) ? trim($param['username']) : '';
        $channelname = isset($param['channelname']) ? trim($param['channelname']) : '';
        $productname = isset($param['productname']) ? trim($param['productname']) : '';
        $begin_time = isset($param['begin_time']) ? $param['begin_time'] : '';
        $end_time = isset($param['end_time']) ? $param['end_time'] : '';
        $page = isset($param['page']) ? $param['page'] : 1;
        $size = isset($param['size']) ? $param['size'] : 10;
        $export = isset($param['export']) ? $param['export'] : 0;

        $where = "type in (2, 3)";

        if ($username) {
            $search_user_ids_str = $this->getUserIdsByUserName($username);
            $where .= " and user_id in ({$search_user_ids_str})";
        }

        if ($channelname) {
            $search_channel_ids_str = $this->getChannelIdsByChannelName($channelname);
            $where .= " and channel_id in ($search_channel_ids_str)";
        }

        if ($productname) {
            $search_product_ids_str = $this->getProductIdsByProductName($productname);
            $where .= " and product_id in ($search_product_ids_str)";
        }

        if ($begin_time) {
            $where .= " and create_time >= {$begin_time}";
        }
        if ($end_time) {
            $where .= " and create_time < {$end_time}";
        }

        // 列表权限，1：普通用户只能看到自己的数据，2：超级管理员看到所有数据，3：代理能看到名下所有用户数据
        $currentUser = $this->getCurrentUser();
        if ($currentUser['is_admin'] != 1) {      // 不是后台用户
            // 查询名下用户
            $auth_user_ids_str = $this->getChildIdsByUserId($currentUser['id']);
            $where .= " and user_id in ({$auth_user_ids_str})";
        }

        $query = Db::table('user_recharge')
            ->where($where)
            ->field("user_id, product_id, channel_id, ABS(sum(integral)) as total_integral, DATE_FORMAT(FROM_UNIXTIME(create_time), '%Y-%m-%d') AS days")
            ->group('days, user_id, product_id, channel_id');

        if ($export) {
            // 导出
            $data = $query->order('days DESC, channel_id ASC')->select()->toArray();
        } else {
            $totalQuery = clone $query;
            $total = $totalQuery->count();
            $data = $query->page($page, $size)->order('days DESC, channel_id ASC')->select()->toArray();
        }

        // 查询所有用户信息
        $userData = Db::table('user')->column('username', 'id');
        // 查询所有渠道信息
        $channelData = Db::table('channel_config')->column('name', 'id');
        // 查询所有产品
        $productData = Db::table('products')->column('name', 'product_id');

        foreach ($data as $key => &$value) {
            $value['type'] = 3;
            $value['username'] = $userData[$value['user_id']] ?? '';
            $value['channelname'] = $channelData[$value['channel_id']] ?? '';
            $value['productname'] = $productData[$value['product_id']] ?? '';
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
     * 项目消费列表-导出
     * @param $param
     */
    public function productListExport($param)
    {
        $data = $this->productList($param);

        $title = ["用户ID", "产品", "渠道", "类型", "积分", "消费时间"];

        $exportData = [];
        foreach ($data as $key => $value) {
            $exportData[] = [
                $value['user_id'],
                $value['productname'],
                $value['channelname'],
                $this->getTypeName($value['type']),
                $value['total_integral'],
                $value['days'],
            ];
        }

        $downloadExcel = new DownloadExcel();
        $downloadExcel->export($title, $exportData, "记录导出.xlsx");
    }


    /**
     * 获取类型名称
     * @param int $type 类型 1、充值 2、退还 3、支出
     * @return string
     */
    private function getTypeName($type)
    {
        switch ($type) {
            case 1:
                $name = "充值";
                break;
            case 2:
                $name = "退还";
                break;
            case 3:
                $name = "支出";
                break;
            default:
                $name = "";
        }

        return $name;
    }


    /**
     * 客户剩余积分列表
     * @param $param
     */
    public function remainIntegralList($param)
    {
        $username = isset($param['username']) ? trim($param['username']) : '';
        $begin_time = isset($param['begin_time']) ? $param['begin_time'] : '';
        $end_time = isset($param['end_time']) ? $param['end_time'] : '';
        $page = isset($param['page']) ? $param['page'] : 1;
        $size = isset($param['size']) ? $param['size'] : 10;
        $export = isset($param['export']) ? $param['export'] : 0;

        // 只展示有变动的数据
        $where = '(a.total_integral > 0 or a.before_integral <> a.after_integral)';
        if ($username) {
            $where .= " and b.username like '%{$username}%'";
        }

        // 列表权限，1：普通用户只能看到自己的数据，2：超级管理员看到所有数据，3：代理能看到名下所有用户数据
        $user = $this->getCurrentUser();
        if ($user['is_admin'] != 1) {      // 不是后台用户
            $where .= " and (b.top_uid = {$user['id']} or b.p_uid = {$user['id']})";
        }

        if ($begin_time) {
            $begin_date = date('Y-m-d', $begin_time);
            $where .= " and a.period >= '{$begin_date}'";
        }
        if ($end_time) {
            $end_date = date('Y-m-d', $end_time);
            $where .= " and a.period <= '{$end_date}'";
        }

        $query = Db::table('user_consume_stat' . ' a')
            ->join('user' . ' b', 'a.user_id = b.id', 'left')
            ->field('a.*, b.username')
            ->where($where);

        if ($export) {

            $data = $query->select()->toArray();

            return $data;
        } else {

            $totalQuery = clone $query;
            $total = $totalQuery->count();
            $data = $query->page($page, $size)->order('a.period DESC, a.user_id DESC')->select()->toArray();

            $returnData = [
                'total' => $total,
                'current_page' => $page,
                'data' => $data
            ];
            return returnJson(0, 'success', $returnData);
        }
    }


    /**
     * 客户剩余积分列表导出
     * @param $param
     */
    public function remainIntegralListExport($param)
    {
        $search_date = isset($param['begin_time']) && $param['begin_time'] ? date('Y-m-d', $param['begin_time']) : '';
        $data = $this->remainIntegralList($param);

        $title = ["日期", "用户ID", "用户名", "前一天剩余积分", "当天消费积分", "当天剩余积分"];

        $exportData = [];
        foreach ($data as $key => $value) {

            $exportData[] = [
                $value['period'],
                $value['user_id'],
                $value['username'],
                $value['before_integral'],
                $value['total_integral'],
                $value['after_integral'],
            ];

        }

        $downloadExcel = new DownloadExcel();
        $downloadExcel->export($title, $exportData, "记录导出.xlsx");
    }


}



