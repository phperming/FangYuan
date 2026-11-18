<?php

namespace app\api\service;


use app\api\service\export\DownloadCsv;
use app\api\service\export\DownloadExcel;
use think\facade\Db;
use think\Request;

/**
 * 订单管理
 */
class OrderService extends BaseService
{


    /**
     * 订单列表
     * @param $param
     */
    public function orderList($param)
    {
        $username = isset($param['username']) ? trim($param['username']) : '';
        $channelname = isset($param['channelname']) ? trim($param['channelname']) : '';
        $productid = isset($param['productid']) ? $param['productid'] : '';
        $productname = isset($param['productname']) ? $param['productname'] : '';
        $status = isset($param['status']) ? $param['status'] : '';
        $begin_time = isset($param['begin_time']) ? $param['begin_time'] : '';
        $end_time = isset($param['end_time']) ? $param['end_time'] : '';
        $page = isset($param['page']) ? $param['page'] : 1;
        $size = isset($param['size']) ? $param['size'] : 10;

        $table_mark = date('Ym');

        // 查询时间跨度，不能超过一个月
        if ($begin_time && $end_time) {
            $search_interval = getMonthByInterval($begin_time, $end_time);
            if (count($search_interval) > 1) {
                // 如果时间跨度跨月了，默认查询最新一天的数据
                $begin_time = strtotime(date('Y-m-d'));
                $end_time = time();
                $search_interval = getMonthByInterval($begin_time, $end_time);
                //return returnJson(-1, "时间筛选不能跨月");
            }
            $table_mark = $search_interval[0] ?? date('Ym');
        }

        //$where = "status < 4";
        $where = "1=1";
        // 时间放在最前面，联合索引
        if ($begin_time) {
            $where .= " and create_time >= {$begin_time}";
        }
        if ($end_time) {
            $where .= " and create_time <= {$end_time}";
        }
        if ($username) {
            // 通过姓名查询用户uid
            $search_user_ids_str = $this->getUserIdsByUserName($username);
            $where .= " and user_id in ({$search_user_ids_str})";
        }
        // 列表权限，1：普通用户只能看到自己的数据，2：超级管理员看到所有数据，3：代理能看到名下所有用户数据
        $currentUser = $this->getCurrentUser();
        if ($currentUser['is_admin'] != 1) {      // 不是后台用户
            // 查询名下用户
            $auth_user_ids_str = $this->getChildIdsByUserId($currentUser['id']);
            $where .= " and user_id in ({$auth_user_ids_str})";
        }
        if ($channelname) {
            $search_channel_ids_str = $this->getChannelIdsByChannelName($channelname);
            $where .= " and channel_id in ($search_channel_ids_str)";
        }
        if ($productname) {
            $search_product_ids_str = $this->getProductIdsByProductName($productname);
            $where .= " and product_id in ($search_product_ids_str)";
        }
        if ($productid) {
            $where .= " and product_id = {$productid}";
        }
        if (strlen($status) > 0) {
            $where .= " and status = {$status}";
        }

        $query = Db::table('order_' . $table_mark)
            ->where($where);

        $totalQuery = clone $query;
        $total = $totalQuery->count();
        // 2024.3.21优化设置，当数据不满一页时，查询很慢
        if ($total < $size) {
            $data = $query->page($page, $size)->order('create_time DESC')->select()->toArray();
        } else {
            // 判断是否是最后一页
            $total_page = ceil($total / $size);
            // 如果是最后一页，也按不满一页逻辑来处理
            if ($page >= $total_page) {
                $data = $query->page($page, $size)->order('create_time DESC')->select()->toArray();
            } else {
                $data = $query->page($page, $size)->order('id DESC')->select()->toArray();
            }
        }

        // 查询所有用户信息
        $userData = Db::table('user')->column('username', 'id');
        // 查询所有渠道信息
        $channelData = Db::table('channel_config')->column('name', 'id');
        // 查询所有产品
        $productData = Db::table('products')->column('name', 'product_id');

        foreach ($data as $key => &$value) {
            $value['create_time'] = $value['create_time'] ? date('Y-m-d H:i:s', $value['create_time']) : '';
            $value['username'] = $userData[$value['user_id']] ?? '';
            $value['channelname'] = $channelData[$value['channel_id']] ?? '';
            $value['productname'] = $productData[$value['product_id']] ?? '';

            // 积分要减去已经退回的
            $value['integral'] = $value['integral'] - $value['return_integral'];
            if ($value['status'] >= 2) {
                $value['before_integral'] = 0;
                $value['after_integral'] = 0;
            }

            $value['status'] = (int)$value['status'];

            if (isset($value['real_country_code'])) {
                $value['country_code'] = $value['real_country_code'];
            }
        }

        $returnData = [
            'total' => $total,
            'current_page' => $page,
            'data' => $data
        ];
        return returnJson(0, 'success', $returnData);
    }


    /**
     * 订单统计列表
     * @param $param
     */
    public function orderStatList($param)
    {
        $username = isset($param['username']) ? trim($param['username']) : '';
        $productname = isset($param['productname']) ? trim($param['productname']) : '';
        $channelname = isset($param['channelname']) ? trim($param['channelname']) : '';
        $begin_time = isset($param['begin_time']) ? $param['begin_time'] : '';
        $end_time = isset($param['end_time']) ? $param['end_time'] : '';
        $page = isset($param['page']) ? $param['page'] : 1;
        $size = isset($param['size']) ? $param['size'] : 10;
        $export = isset($param['export']) ? $param['export'] : '';

        $where = "1=1";
        if ($username) {
            // 通过姓名查询用户uid
            $search_user_ids_str = $this->getUserIdsByUserName($username);
            $where .= " and user_id in ({$search_user_ids_str})";
        }
        if ($productname) {
            $search_product_ids_str = $this->getProductIdsByProductName($productname);
            $where .= " and product_id in ($search_product_ids_str)";
        }
        if ($channelname) {
            $search_channel_ids_str = $this->getChannelIdsByChannelName($channelname);
            $where .= " and channel_id in ($search_channel_ids_str)";
        }
        if ($begin_time) {
            $begin_date = date('Ymd', $begin_time);
            $where .= " and period >= '{$begin_date}'";
        }
        if ($end_time) {
            $end_date = date('Ymd', $end_time);
            $where .= " and period <= '{$end_date}'";
        }

        // 列表权限，1：普通用户只能看到自己的数据，2：超级管理员看到所有数据，3：代理能看到名下所有用户数据
        $currentUser = $this->getCurrentUser();
        if ($currentUser['is_admin'] != 1) {      // 不是后台用户
            // 查询名下用户
            $auth_user_ids_str = $this->getChildIdsByUserId($currentUser['id']);
            $where .= " and user_id in ({$auth_user_ids_str})";
        }

        $query = Db::table('order_stat')
            ->where($where)
            ->field('period, user_id, product_id, channel_id, sum(request_num) as request_num, sum(request_error_num) as request_error_num, sum(request_ok_num) as request_ok_num, sum(order_num) as order_num, sum(success_num) as success_num, sum(fail_num) as fail_num, sum(total_integral) as total_integral')
            ->group('period, user_id, product_id, channel_id');

        if (!$export) {
            $totalQuery = clone $query;
            $total = $totalQuery->count();
            $data = $query->page($page, $size)->order('period DESC')->select()->toArray();
        } else {
            $data = $query->order('period DESC')->select()->toArray();
        }

        // 查询所有用户信息
        $userData = Db::table('user')->column('username', 'id');
        // 查询所有产品
        $productData = Db::table('products')->column('name', 'product_id');
        // 查询所有渠道
        $channelData = Db::table('channel_config')->column('name', 'id');

        foreach ($data as $key => &$value) {
            //$value['create_time'] = isset($value['create_time']) ? date('Y-m-d H:i:s', $value['create_time']) : '';
            $value['username'] = $userData[$value['user_id']] ?? '';
            $value['productname'] = $productData[$value['product_id']] ?? '';
            $value['channelname'] = $channelData[$value['channel_id']] ?? '';

            // 请求成功率 请求成功率 = 生成订单数/请求响应数
            $request_ratio = $value['request_ok_num'] > 0 ? bcmul(bcdiv($value['order_num'], $value['request_ok_num'], 4), 100, 2) . '%' : '0%';
            $value['request_ratio'] = $request_ratio;

            // 响应请求率 = 响应请求数/请求数
            $request_ok_ratio = $value['request_num'] > 0 ? bcmul(bcdiv($value['request_ok_num'], $value['request_num'], 4), 100, 2) . '%' : '0%';
            $value['request_ok_ratio'] = $request_ok_ratio;

            // 下码率
            $success_ratio = $value['order_num'] > 0 ? bcmul(bcdiv($value['success_num'], $value['order_num'], 4), 100, 2) . '%' : '0%';
            $value['success_ratio'] = $success_ratio;

            // 数字类型字段强制转换
            $value['request_num'] = (int)$value['request_num'];
            $value['request_ok_num'] = (int)$value['request_ok_num'];
            $value['order_num'] = (int)$value['order_num'];
            $value['success_num'] = (int)$value['success_num'];
            $value['fail_num'] = (int)$value['fail_num'];
            $value['total_integral'] = (int)$value['total_integral'];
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
     * 订单统计列表导出
     * @param $param
     */
    public function orderStatListExport($param)
    {
        $data = $this->orderStatList($param);

        $title = ["日期", "客户ID", "客户名称", "产品ID", "产品名称", "渠道名称", "请求数", "响应请求数", "响应请求率", "生成订单数", "成功订单数", "未成功订单数", "获码成功率", "请求成功率", "消费积分"];

        $exportData = [];
        foreach ($data as $key => $value) {
            $exportData[] = [
                $value['period'],
                $value['user_id'],
                $value['username'],
                $value['product_id'],
                $value['productname'],
                $value['channelname'],
                $value['request_num'],
                $value['request_ok_num'],
                $value['request_ok_ratio'],
                $value['order_num'],
                $value['success_num'],
                $value['fail_num'],
                $value['success_ratio'],
                $value['request_ratio'],
                $value['total_integral'],
            ];
        }

        $downloadExcel = new DownloadExcel();
        $downloadExcel->export($title, $exportData, "记录导出.xlsx");
    }


    /**
     * 渠道统计列表
     * @param $param
     */
    public function channelStatList($param)
    {
        $product_id = isset($param['product_id']) ? trim($param['product_id']) : '';
        $channelname = isset($param['channelname']) ? trim($param['channelname']) : '';
        $begin_time = isset($param['begin_time']) ? $param['begin_time'] : '';
        $end_time = isset($param['end_time']) ? $param['end_time'] : '';
        $page = isset($param['page']) ? $param['page'] : 1;
        $size = isset($param['size']) ? $param['size'] : 10;
        $export = isset($param['export']) ? $param['export'] : '';

        $where = "1=1";
        if ($channelname) {
            $search_channel_ids_str = $this->getChannelIdsByChannelName($channelname);
            $where .= " and channel_id in ($search_channel_ids_str)";
        }
        if ($product_id) {
            $where .= " and product_id = {$product_id}";
        }
        if ($begin_time) {
            $begin_date = date('Ymd', $begin_time);
            $where .= " and period >= '{$begin_date}'";
        }
        if ($end_time) {
            $end_date = date('Ymd', $end_time);
            $where .= " and period <= '{$end_date}'";
        }

        // 列表权限，1：普通用户只能看到自己的数据，2：超级管理员看到所有数据，3：代理能看到名下所有用户数据
        $currentUser = $this->getCurrentUser();
        if ($currentUser['is_admin'] != 1) {      // 不是后台用户
            // 查询名下用户
            $auth_user_ids_str = $this->getChildIdsByUserId($currentUser['id']);
            $where .= " and user_id in ({$auth_user_ids_str})";
        }

        $query = Db::table('order_stat')
            ->where($where)
            ->field('period, channel_id, sum(request_num) as request_num, sum(order_num) as order_num, sum(request_error_num) as request_error_num, sum(request_ok_num) as request_ok_num, sum(success_num) as success_num, sum(fail_num) as fail_num')
            ->group('period, channel_id');

        //echo $query->fetchSql()->select();exit;
        if (!$export) {
            $totalQuery = clone $query;
            $total = $totalQuery->count();
            $data = $query->page($page, $size)->order('period DESC')->select()->toArray();
        } else {
            $data = $query->order('period DESC')->select()->toArray();
        }

        // 查询所有渠道
        $channelData = Db::table('channel_config')->column('name', 'id');

        foreach ($data as $key => &$value) {
            $value['channelname'] = $channelData[$value['channel_id']] ?? '';

            // 请求成功率 请求成功率 = 生成订单数/请求响应数
            $request_ratio = $value['request_ok_num'] > 0 ? bcmul(bcdiv($value['order_num'], $value['request_ok_num'], 4), 100, 2) . '%' : '0%';
            $value['request_ratio'] = $request_ratio;

            // 响应请求率 = 响应请求数/请求数
            $request_ok_ratio = $value['request_num'] > 0 ? bcmul(bcdiv($value['request_ok_num'], $value['request_num'], 4), 100, 2) . '%' : '0%';
            $value['request_ok_ratio'] = $request_ok_ratio;

            // 下码率
            $success_ratio = $value['order_num'] > 0 ? bcmul(bcdiv($value['success_num'], $value['order_num'], 4), 100, 2) . '%' : '0%';
            $value['success_ratio'] = $success_ratio;

            // 数字类型字段强制转换
            $value['request_num'] = (int)$value['request_num'];
            $value['request_ok_num'] = (int)$value['request_ok_num'];
            $value['order_num'] = (int)$value['order_num'];
            $value['success_num'] = (int)$value['success_num'];
            $value['fail_num'] = (int)$value['fail_num'];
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
     * 渠道统计列表-导出
     * @param $param
     */
    public function channelStatListExport($param)
    {
        $data = $this->channelStatList($param);

        $title = ["日期", "渠道名称", "请求数", "响应请求数", "响应请求率", "生成订单数", "成功订单数", "未成功订单数", "获码成功率", "请求成功率"];

        $exportData = [];
        foreach ($data as $key => $value) {
            $exportData[] = [
                $value['period'],
                $value['channelname'],
                $value['request_num'],
                $value['request_ok_num'],
                $value['request_ok_ratio'],
                $value['order_num'],
                $value['success_num'],
                $value['fail_num'],
                $value['success_ratio'],
                $value['request_ratio'],
            ];
        }

        $downloadExcel = new DownloadExcel();
        $downloadExcel->export($title, $exportData, "记录导出.xlsx");
    }


    /**
     * 获取正在使用的产品
     * @param $param
     */
    public function getUsedProductList($param)
    {
        // 查询一个月的数据
        $begin_period = date('Ymd', strtotime('-1 month'));
        //$end_period = date('Ymd');

        $data = Db::table('order_stat')
            ->field('product_id')
            ->where('period', '>=', $begin_period)
            ->group('product_id')
            ->select()->toArray();

        // 查询所有产品
        $productData = Db::table('products')->column('name', 'product_id');

        foreach ($data as $key => &$value) {
            $value['productname'] = $productData[$value['product_id']] ?? '';
        }

        return returnJson(0, 'success', $data);
    }


    /**
     * 项目国家统计列表
     * @param $param
     */
    public function productCountryStatList($param)
    {
        $username = isset($param['username']) ? trim($param['username']) : '';
        $channelname = isset($param['channelname']) ? trim($param['channelname']) : '';
        $product_id = isset($param['product_id']) ? trim($param['product_id']) : '';
        $country_code = isset($param['country_code']) ? trim($param['country_code']) : '';
        $begin_time = isset($param['begin_time']) ? $param['begin_time'] : '';
        $end_time = isset($param['end_time']) ? $param['end_time'] : '';
        $page = isset($param['page']) ? $param['page'] : 1;
        $size = isset($param['size']) ? $param['size'] : 10;
        $export = isset($param['export']) ? $param['export'] : '';
        $type = isset($param['type']) ? $param['type'] : 1;      // 类型：1：指定国家订单、2：混合国家订单

        $where = "1=1";
        if ($username) {
            // 通过姓名查询用户uid
            $search_user_ids_str = $this->getUserIdsByUserName($username);
            $where .= " and user_id in ({$search_user_ids_str})";
        }
        if ($channelname) {
            $search_channel_ids_str = $this->getChannelIdsByChannelName($channelname);
            $where .= " and channel_id in ($search_channel_ids_str)";
        }
        if ($product_id) {
            $where .= " and product_id = {$product_id}";
        }
        if ($country_code) {
            $where .= " and country_code = '{$country_code}'";
        }
        if ($begin_time) {
            $begin_date = date('Ymd', $begin_time);
            $where .= " and period >= '{$begin_date}'";
        }
        if ($end_time) {
            $end_date = date('Ymd', $end_time);
            $where .= " and period <= '{$end_date}'";
        }

        // 列表权限，1：普通用户只能看到自己的数据，2：超级管理员看到所有数据，3：代理能看到名下所有用户数据
        $currentUser = $this->getCurrentUser();
        if ($currentUser['is_admin'] != 1) {      // 不是后台用户
            // 查询名下用户
            $auth_user_ids_str = $this->getChildIdsByUserId($currentUser['id']);
            $where .= " and user_id in ({$auth_user_ids_str})";
        }

        if ($type == 1) {    // 获取实际国家数据
            $table_name = 'order_aa_stat';
        } else {
            // 只获取AA数据
            $table_name = 'order_stat';
            $where .= " and country_code = 'AA'";
        }

        $query = Db::table($table_name)
            ->where($where)
            ->field('period, user_id, product_id, channel_id, country_code, sum(request_num) as request_num, sum(request_error_num) as request_error_num, sum(request_ok_num) as request_ok_num, sum(order_num) as order_num, sum(success_num) as success_num, sum(fail_num) as fail_num')
            ->group('period, user_id, product_id, channel_id, country_code');

        //echo $query->fetchSql()->select();exit;
        if (!$export) {
            $totalQuery = clone $query;
            $total = $totalQuery->count();
            $data = $query->page($page, $size)->order('period DESC')->select()->toArray();
        } else {
            $data = $query->order('period DESC')->select()->toArray();
        }

        // 查询所有产品
        $productData = Db::table('products')->column('name', 'product_id');
        // 查询所有国家
        $countryData = Db::table('country')->column('name', 'abbr');
        // 查询所有用户信息
        $userData = Db::table('user')->column('username', 'id');
        // 查询所有渠道
        $channelData = Db::table('channel_config')->column('name', 'id');

        foreach ($data as $key => &$value) {
            $value['username'] = $userData[$value['user_id']] ?? '';
            $value['channelname'] = $channelData[$value['channel_id']] ?? '';
            $value['productname'] = $productData[$value['product_id']] ?? '';
            $value['country_name'] = $countryData[$value['country_code']] ?? '';

            // 请求成功率 请求成功率 = 生成订单数/请求响应数
            $request_ratio = $value['request_ok_num'] > 0 ? bcmul(bcdiv($value['order_num'], $value['request_ok_num'], 4), 100, 2) . '%' : '0%';
            $value['request_ratio'] = $request_ratio;

            // 响应请求率 = 响应请求数/请求数
            $request_ok_ratio = $value['request_num'] > 0 ? bcmul(bcdiv($value['request_ok_num'], $value['request_num'], 4), 100, 2) . '%' : '0%';
            $value['request_ok_ratio'] = $request_ok_ratio;

            // 下码率
            $success_ratio = $value['order_num'] > 0 ? bcmul(bcdiv($value['success_num'], $value['order_num'], 4), 100, 2) . '%' : '0%';
            $value['success_ratio'] = $success_ratio;

            // 数字类型字段强制转换
            $value['request_num'] = (int)$value['request_num'];
            $value['request_ok_num'] = (int)$value['request_ok_num'];
            $value['order_num'] = (int)$value['order_num'];
            $value['success_num'] = (int)$value['success_num'];
            $value['fail_num'] = (int)$value['fail_num'];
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
     * 项目国家统计列表-导出
     * @param $param
     */
    public function productCountryStatListExport($param)
    {
        $data = $this->productCountryStatList($param);

        $title = ["日期", "客户名称", "产品名称", "渠道名称", "国家编码", "国家", "请求数", "响应请求数", "响应请求率", "生成订单数", "成功订单数", "未成功订单数", "获码成功率", "请求成功率"];

        $exportData = [];
        foreach ($data as $key => $value) {
            $exportData[] = [
                $value['period'],
                $value['username'],
                $value['productname'],
                $value['channelname'],
                $value['country_code'],
                $value['country_name'],
                $value['request_num'],
                $value['request_ok_num'],
                $value['request_ok_ratio'],
                $value['order_num'],
                $value['success_num'],
                $value['fail_num'],
                $value['success_ratio'],
                $value['request_ratio'],
            ];
        }

        //$downloadExcel = new DownloadExcel();
        //$downloadExcel->export($title, $exportData, "记录导出.xlsx");

        $downloadCsv = new DownloadCsv();
        $downloadCsv->setHeader('记录导出');
        $downloadCsv->setTitle($title);
        $downloadCsv->dataToCsv($exportData);
        $downloadCsv->csvFlush();
        $downloadCsv->closeHandle();
        $downloadCsv->notHtml();
    }


    /**
     * 订单管理-渠道放量统计-生成订单数分析图表
     * @param $param
     */
    public function orderStatHourChart($param)
    {
        // 列表权限，管理员才能看
        $currentUser = $this->getCurrentUser();
        if ($currentUser['is_admin'] != 1) {      // 不是后台用户
            return returnJson(0, 'success', []);
        }

        $source_type = $param['source_type'] ?? '';
        $product_id = $param['product_id'] ?? '';
        $search_day = $param['day'] ?? '';

        // 如果没有传时间，默认当天
        if (!$search_day) {
            $search_day = date('Y-m-d');
        }

        // 格式转换
        $day_time = strtotime($search_day);

        // 获取当天、昨天、7天前
        $day = date('Ymd', $day_time);
        $day_1 = date('Ymd', strtotime('-1 day', $day_time));
        $day_7 = date('Ymd', strtotime('-7 day', $day_time));

        $stat_day = [$day_7, $day_1, $day];

        $query = Db::table('order_stat_hour')->where('day', 'in', $stat_day);
        if ($product_id) {
            $query = $query->where("product_id", $product_id);
        }
        if ($source_type) {
            $query = $query->where("source_type", $source_type);
        }
        $data = $query->field('period, sum(order_num) as order_num')
            ->group('period')
            ->select()->toArray();
        $dataMap = [];
        foreach ($data as $item) {
            $dataMap[$item['period']] = $item['order_num'];
        }

        // 数据组装
        $hourData = [];

        $hourArr = getHoursOfDay();

        $show_stat_day = [];
        foreach ($stat_day as $_day) {
            foreach ($hourArr as $_hour) {

                $mark = $_day . $_hour;
                $order_num = $dataMap[$mark] ?? 0;

                $hourData[$_day][] = $order_num;
            }
            $show_stat_day[] = date('Y-m-d', strtotime($_day));
        }

        $returnData = [
            'dayData' => $show_stat_day,
            'hourData' => $hourArr,
            'numData' => $hourData,
        ];

        return returnJson(0, 'success', $returnData);
    }


    /**
     * 订单管理-渠道放量统计-请求响应数分析图表
     * @param $param
     */
    public function orderStatRequestNumChart($param)
    {
        // 列表权限，管理员才能看
        $currentUser = $this->getCurrentUser();
        if ($currentUser['is_admin'] != 1) {      // 不是后台用户
            return returnJson(0, 'success', []);
        }

        $source_type = $param['source_type'] ?? '';
        $product_id = $param['product_id'] ?? '';
        $search_day = $param['day'] ?? '';

        // 如果没有传时间，默认当天
        if (!$search_day) {
            $search_day = date('Y-m-d');
        }

        // 格式转换
        $day_time = strtotime($search_day);

        // 获取当天、昨天、7天前
        $day = date('Ymd', $day_time);
        $day_1 = date('Ymd', strtotime('-1 day', $day_time));
        $day_7 = date('Ymd', strtotime('-7 day', $day_time));

        $stat_day = [$day_7, $day_1, $day];

        $query = Db::table('order_stat_hour')->where('day', 'in', $stat_day);
        if ($product_id) {
            $query = $query->where("product_id", $product_id);
        }
        if ($source_type) {
            $query = $query->where("source_type", $source_type);
        }
        $data = $query->field('period, sum(request_ok_num) as request_ok_num')
            ->group('period')
            ->select()->toArray();
        $dataMap = [];
        foreach ($data as $item) {
            $dataMap[$item['period']] = $item['request_ok_num'];
        }

        // 数据组装
        $hourData = [];

        $hourArr = getHoursOfDay();

        $show_stat_day = [];
        foreach ($stat_day as $_day) {
            foreach ($hourArr as $_hour) {

                $mark = $_day . $_hour;
                $order_num = $dataMap[$mark] ?? 0;

                $hourData[$_day][] = $order_num;
            }
            $show_stat_day[] = date('Y-m-d', strtotime($_day));
        }

        $returnData = [
            'dayData' => $show_stat_day,
            'hourData' => $hourArr,
            'numData' => $hourData,
        ];

        return returnJson(0, 'success', $returnData);
    }


    /**
     * 订单管理-渠道放量统计-渠道来源统计列表
     * @param $param
     */
    public function orderStatSourceType($param)
    {
        // 列表权限，管理员才能看
        $currentUser = $this->getCurrentUser();
        if ($currentUser['is_admin'] != 1) {    // 不是后台用户
            return returnJson(0, 'success', []);
        }

        $source_type = $param['source_type'] ?? 0;
        $product_id = $param['product_id'] ?? '';
        $channel_id = $param['channel_id'] ?? -1;
        $begin_time = $param['begin_time'] ?? 0;
        $end_time = $param['end_time'] ?? 0;
        $page = $param['page'] ?? 1;
        $size = $param['size'] ?? 10;
        $export = isset($param['export']) ? $param['export'] : '';

        // 时间没传，默认7天
        if (!$begin_time || !$end_time) {
            $begin_time = strtotime("-7 day");
            $end_time = strtotime("-1 day");
        }

        $begin_date = date('Ymd', $begin_time);
        $end_date = date('Ymd', $end_time);

        $query = Db::table('order_stat')
            ->where('period', '>=', $begin_date)
            ->where('period', '<=', $end_date);

        if ($product_id) {
            $query = $query->where('product_id', $product_id);
        }

        if ($channel_id > 0) {
            $query = $query->where('channel_id', $channel_id);
        }

        if ($source_type) {
            $query = $query->where('source_type', $source_type);
        }

        // 数据按资源方分类
        if ($channel_id == -1) {
            $query = $query->field('period, product_id, source_type, 0 as channel_id, sum(request_num) as request_num, sum(request_error_num) as request_error_num, sum(request_ok_num) as request_ok_num, sum(order_num) as order_num, sum(success_num) as success_num, sum(fail_num) as fail_num, sum(total_integral) as total_integral')
                ->group('period, product_id, source_type');

            if (!$export) {
                $totalQuery = clone $query;
                $total = $totalQuery->count();
                $data = $query->page($page, $size)
                    ->order('period DESC')
                    ->select()->toArray();
            } else {
                $data = $query->order('period DESC')->select()->toArray();
            }
        } else {    // 数据按渠道分类
            $query = $query->field('period, product_id, source_type, channel_id, sum(request_num) as request_num, sum(request_error_num) as request_error_num, sum(request_ok_num) as request_ok_num, sum(order_num) as order_num, sum(success_num) as success_num, sum(fail_num) as fail_num, sum(total_integral) as total_integral')
                ->group('period, product_id, source_type, channel_id');

            if (!$export) {
                $totalQuery = clone $query;
                $total = $totalQuery->count();
                $data = $query->page($page, $size)
                    ->order('period DESC')
                    ->select()->toArray();
            } else {
                $data = $query->order('period DESC')->select()->toArray();
            }
        }

        // 查询所有产品
        $productData = Db::table('products')->column('name', 'product_id');
        // 查询所有渠道
        $channelData = Db::table('channel_config')->column('name', 'id');
        // 查询所有资源方
        $sourceTypeData = $this->sourceTypeMap();

        foreach ($data as &$value) {
            // 资源方名称
            $value['sourcename'] = $sourceTypeData[$value['source_type']] ?? '-';
            $value['productname'] = $productData[$value['product_id']] ?? '';
            $value['channelname'] = $channelData[$value['channel_id']] ?? '';

            // 请求成功率 请求成功率 = 生成订单数/请求响应数
            $request_ratio = $value['request_ok_num'] > 0 ? bcmul(bcdiv($value['order_num'], $value['request_ok_num'], 4), 100, 2) . '%' : '0%';
            $value['request_ratio'] = $request_ratio;

            // 响应请求率 = 响应请求数/请求数
            $request_ok_ratio = $value['request_num'] > 0 ? bcmul(bcdiv($value['request_ok_num'], $value['request_num'], 4), 100, 2) . '%' : '0%';
            $value['request_ok_ratio'] = $request_ok_ratio;

            // 下码率
            $success_ratio = $value['order_num'] > 0 ? bcmul(bcdiv($value['success_num'], $value['order_num'], 4), 100, 2) . '%' : '0%';
            $value['success_ratio'] = $success_ratio;

            // 数字类型字段强制转换
            $value['request_num'] = (int)$value['request_num'];
            $value['request_ok_num'] = (int)$value['request_ok_num'];
            $value['order_num'] = (int)$value['order_num'];
            $value['success_num'] = (int)$value['success_num'];
            $value['fail_num'] = (int)$value['fail_num'];
            $value['total_integral'] = (int)$value['total_integral'];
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
     * 订单管理-渠道放量统计-渠道来源统计列表-导出
     * @param $param
     */
    public function orderStatSourceTypeExport($param)
    {
        $data = $this->orderStatSourceType($param);

        $title = ["日期", "资源方", "渠道名称", "产品名称", "请求数", "响应请求数", "响应请求率", "生成订单数", "成功订单数", "获码成功率", "请求成功率", "消费积分"];

        $exportData = [];
        foreach ($data as $key => $value) {
            $exportData[] = [
                $value['period'],
                $value['sourcename'],
                $value['channelname'],
                $value['productname'],
                $value['request_num'],
                $value['request_ok_num'],
                $value['request_ok_ratio'],
                $value['order_num'],
                $value['success_num'],
                $value['success_ratio'],
                $value['request_ratio'],
                $value['total_integral'],
            ];
        }

        $downloadExcel = new DownloadExcel();
        $downloadExcel->export($title, $exportData, "记录导出.xlsx");
    }


}



