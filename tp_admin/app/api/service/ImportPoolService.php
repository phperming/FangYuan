<?php

namespace app\api\service;


use think\facade\Db;
use think\Request;
use think\Validate;

/**
 * 号码池
 */
class ImportPoolService extends BaseService
{


    /**
     * @param $param
     */
    public function phoneList($param)
    {
        $country_code = isset($param['country_code']) ? trim($param['country_code']) : '';
        $status = isset($param['status']) ? $param['status'] : '';
        $product_id = isset($param['product_id']) ? $param['product_id'] : 2;
        $page = isset($param['page']) ? $param['page'] : 1;
        $size = isset($param['size']) ? $param['size'] : 10;

        $where = [];

        // 当前用户信息
        $user = $this->getCurrentUser();

        // 列表权限，1：普通用户只能看到自己的数据，2：超级管理员看到所有数据，3：代理能看到名下所有用户数据
        if ($user['is_admin'] != 1) {      // 不是后台角色
            $where[] = ['user_id', '=', $user['id']];
        }

        if ($country_code) {
            $where[] = ['country_code', '=', $country_code];
        }

        if (strlen($status) > 0) {
            $where[] = ['status', '=', $status];
        }

        $table_name = $this->getPoolTableName($product_id);
        $total = Db::table($table_name)->where($where)->count();
        $data = Db::table($table_name)->where($where)->page($page, $size)->order('id DESC')->select()->toArray();

        // 查询所有用户信息
        $userData = Db::table('user')->column('username', 'id');

        foreach ($data as $key => &$value) {
            $value['create_time'] = date('Y-m-d H:i:s', $value['create_time']);
            $value['used1_name'] = $userData[$value['used1']] ?? '';
            $value['used2_name'] = $value['used2'] ? $userData[$value['used2']] : '';
            $value['used3_name'] = $value['used3'] ? $userData[$value['used3']] : '';
        }

        $returnData = [
            'total' => $total,
            'current_page' => $page,
            'data' => $data
        ];
        return returnJson(0, 'success', $returnData);
    }


    /**
     * 号码池——号码导入
     * @param $param
     */
    public function import($param)
    {
        $product_id = $param['product_id'] ?? '';
        $file_url = $param['file_url'] ?? '';
        if (!$file_url) {
            return returnJson(-1, '请先上传文件');
        }
        if (!$product_id) {
            return returnJson(-1, '请选择产品');
        }

        // 读取文件内容
        $fileData = getFileData($file_url);

        if (!$fileData) {
            return returnJson(-1, '文件为空');
        }

        // 当前登录用户
        $currentUser = $this->getCurrentUser();
        $user_id = $currentUser['id'];

        // 查询国家对应表
        $countryMap = Db::table('country')
            ->where('ccode', 'not null')
            ->where('abbr', 'not in', ['CA', 'RU'])
            ->column('abbr', 'ccode');

        // 特殊处理俄罗斯, 79开头
        $countryMap['79'] = 'RU';

        // 注：因为要记录哪些成功或失败，所以不能批量添加
        $total_num = 0;       // 导入总数量
        $success_num = 0;     // 导入成功数量
        $fail_url = subStrToPoint($file_url) . '_fail.txt';       // 失败文件路径
        $fail_str = '';       // 失败数据

        // 先记录日志
        $logParam['user_id'] = $user_id;
        $logParam['file_url'] = $file_url;
        $logParam['product_id'] = $product_id;
        $logParam['create_time'] = time();

        $log_id = Db::table('import_pool_log')->insertGetId($logParam);
        if (!$log_id) {
            return returnJson(-1, '记录添加失败');
        }

        foreach ($fileData as $key => $value) {

            try {

                $total_num++;

                // 格式：9898639341----https://attsms.com/sms.php?token=wdzv9o8dlzo5xrwra3dsmdn8z6wlbgd1nrnc1j1educvp6q53x23e9h2
                $lineArr = explode('----', $value);
                if (count($lineArr) != 2) {
                    // 加入失败文件
                    $fail_str .= $value . PHP_EOL;
                    continue;
                }

                // 通过手机号前缀匹配国家
                $country_code = getCountryByPhone($lineArr[0], $countryMap);
                if (!$country_code) {
                    // 加入失败文件
                    $fail_str .= $value . PHP_EOL;
                    continue;
                }

                $insertParam = [
                    'log_id' => $log_id,
                    'user_id' => $user_id,
                    'country_code' => $country_code,
                    'phone' => trim($lineArr[0], '+'),      // 不存储+号
                    'code_url' => $lineArr[1],
                    'create_time' => time(),
                ];

                $table_name = $this->getPoolTableName($product_id);
                $rs = Db::table($table_name)->insert($insertParam);
                if (!$rs) {
                    // 添加失败
                    $fail_str .= $value . PHP_EOL;
                    continue;
                }

                $success_num++;

            } catch (\Exception $e) {
                // 可能是手机号重复等原因
                $fail_str .= $value . PHP_EOL;
                continue;
            }
        }

        // 日志记录更新
        // 如果存在失败数据
        if ($fail_str) {
            // 写入失败文件
            writeFile($fail_url, $fail_str);

            $logUpParam['fail_url'] = $fail_url;
        }

        $logUpParam['total_num'] = $total_num;
        $logUpParam['success_num'] = $success_num;
        $logUpParam['update_time'] = time();

        $logrs = Db::table('import_pool_log')->where('id', $log_id)->update($logUpParam);

        $message = "导入号码{$total_num}个，其中成功{$success_num}个";
        return returnJson(0, $message);
    }


    /**
     * 导入记录——列表
     * @param $param
     */
    public function importLogList($param)
    {
        $page = isset($param['page']) ? $param['page'] : 1;
        $size = isset($param['size']) ? $param['size'] : 10;

        $where = "status = 0";

        // 当前用户信息
        $user = $this->getCurrentUser();

        // 列表权限，1：普通用户只能看到自己的数据，2：超级管理员看到所有数据，3：代理能看到名下所有用户数据
        if ($user['is_admin'] != 1) {      // 不是后台角色
            $where .= " and user_id = {$user['id']}";
        }

        $total = Db::table('import_pool_log')->where($where)->count();
        $data = Db::table('import_pool_log')->where($where)->page($page, $size)->order('id DESC')->select()->toArray();

        // 查询所有用户信息
        $userData = Db::table('user')->column('username', 'id');

        foreach ($data as $key => &$value) {
            $value['create_time'] = date('Y-m-d H:i:s', $value['create_time']);
            $value['username'] = $userData[$value['user_id']] ?? '';
        }

        $returnData = [
            'total' => $total,
            'current_page' => $page,
            'data' => $data
        ];
        return returnJson(0, 'success', $returnData);
    }


    /**
     * 获取产品列表
     * @param $param
     */
    public function getProductList($param)
    {
        $productData = $this->getPoolProductList();

        $returnData = [];
        foreach ($productData as $product_id => $product_name) {
            // 不要重复计算wa
            if (in_array($product_id, $this->getRepeatProductList())) {
                continue;
            }
            $returnData[] = [
                'id' => $product_id,
                'name' => $product_name,
            ];
        }

        return returnJson(0, 'success', $returnData);
    }


    /**
     * 国家计数列表
     * @param $param
     */
    public function countryStatsList($param)
    {
        $country_code = isset($param['country_code']) ? trim($param['country_code']) : '';
        $product_id = isset($param['product_id']) && $param['product_id'] ? $param['product_id'] : 2;
        $page = isset($param['page']) ? $param['page'] : 1;
        $size = isset($param['size']) ? $param['size'] : 10;

        $where = [];

        // 当前用户信息
        $user = $this->getCurrentUser();

        // 列表权限，1：普通用户只能看到自己的数据，2：超级管理员看到所有数据，3：代理能看到名下所有用户数据
        if ($user['is_admin'] != 1) {      // 不是后台角色
            $where[] = ['user_id', '=', $user['id']];
        }

        $where[] = ['status', 'in', [0, 1]];

        if ($country_code) {
            $where[] = ['country_code', '=', $country_code];
        }

        $table_name = $this->getPoolTableName($product_id);
        $total = Db::table($table_name)->where($where)->group('country_code')->count();
        $data = Db::table($table_name)
            ->where($where)
            ->field('country_code, count(*) as num')
            ->group('country_code')
            ->page($page, $size)
            ->order('country_code ASC')
            ->select()->toArray();

        // 查询所有国家
        $countryData = Db::table('country')->column('name', 'abbr');

        foreach ($data as $key => &$value) {
            $value['country_name'] = $value['country_code'] ? $countryData[$value['country_code']] : '';
        }

        $returnData = [
            'total' => $total,
            'current_page' => $page,
            'data' => $data
        ];
        return returnJson(0, 'success', $returnData);
    }


    /**
     * 产品计数列表
     * @param $param
     */
    public function productStatsList($param)
    {
        // 查询所有产品
        $productData = $this->getPoolProductList();

        $data = [];
        foreach ($productData as $product_id => $product_name) {

            // 不要重复计算wa
            if (in_array($product_id, $this->getRepeatProductList())) {
                continue;
            }

            $table_name = $this->getPoolTableName($product_id);

            $num = Db::table($table_name)
                ->where('status', 'in', [0, 1])
                ->count();

            $data[] = [
                'product_id' => $product_id,
                'product_name' => $product_name,
                'num' => $num,
            ];
        }

        $returnData = [
            'total' => count($productData),
            'current_page' => 1,
            'data' => $data
        ];
        return returnJson(0, 'success', $returnData);
    }


    /**
     * 删除号码池数据
     * @param $param
     */
    public function delImportPhone($param)
    {
        $id = $param['id'] ?? '';
        if (!$id) {
            return returnJson(-1, '参数错误');
        }

        // 查询记录
        $log = Db::table('import_pool_log')->where('id', $id)->find();
        if (!$log) {
            return returnJson(-1, '记录不存在');
        }

        $product_id = $log['product_id'];
        $success_num = $log['success_num'];

        $table_name = $this->getPoolTableName($product_id);

        // 更新import_pool_log表状态
        $rs = Db::table('import_pool_log')
            ->where('id', $id)
            ->update(['status' => 1, 'update_time' => time()]);

        $del_num = Db::table($table_name)
            ->where('log_id', $id)
            ->where('status', 0)
            ->delete();

        $message = "需要删除号码{$success_num}个，其中成功删除{$del_num}个";
        return returnJson(0, $message);
    }


}



