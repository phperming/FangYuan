<?php

namespace app\api\service;


use think\facade\Db;
use think\Request;
use think\facade\Validate;

/**
 * 渠道管理
 */
class ChannelConfigService extends BaseService
{


    /**
     * 渠道列表
     * @param $param
     */
    public function channelList($param)
    {
        $name = isset($param['name']) ? trim($param['name']) : '';
        $status = isset($param['status']) ? $param['status'] : '';
        $page = isset($param['page']) ? $param['page'] : 1;
        $size = isset($param['size']) ? $param['size'] : 10;

        $where = "status <= 2";
        if ($name) {
            $where .= " and name like '%{$name}%'";
        }
        if ($status) {
            $where .= " and status = {$status}";
        }


        $total = Db::table('channel_config')->where($where)->count();
        $data = Db::table('channel_config')->where($where)->page($page, $size)->select()->toArray();

        // 查询限制配置
        $channel_ids = array_column($data, 'id');

        $channelLimitData = Db::table('channel_config_limit')
            ->where('channel_id', 'in', $channel_ids)
            ->where('status', 1)
            ->field('channel_id, product_id, channel_limit')
            ->select()->toArray();

        $channelLimitMapData = [];
        foreach ($channelLimitData as $datum) {
            $channelLimitMapData[$datum['channel_id']][] = $datum;
        }

        // 查询产品名称
        $productMap = Db::table('products')->column('name', 'product_id');

        // 资源方名称
        $sourceMap = $this->sourceTypeMap();

        foreach ($data as $key => &$value) {
            $value['create_time'] = date('Y-m-d H:i:s', $value['create_time']);

            $value['source_name'] = $sourceMap[$value['source_type']] ?? $value['source_type'];

            // 限制配置
            $value['limit_config'] = $channelLimitMapData[$value['id']] ?? [];

            // 已经限制拿号的产品
            $limit_pids_arr = $value['limit_pids'] ? explode(',', $value['limit_pids']) : [];

            if ($limit_pids_arr) {
                $limit_product_name_arr = [];
                foreach ($limit_pids_arr as $product_id) {
                    $limit_product_name_arr[] = isset($productMap[$product_id]) ? $product_id . '-' . $productMap[$product_id] : '';
                }
                $limit_product_name = implode(',', $limit_product_name_arr);
            } else {
                $limit_product_name = '未限制';
            }
            $value['limit_product_name'] = $limit_product_name;

            $cp = $value['cp'] ? json_decode($value['cp'], true) : [];
            $config = [];
            foreach ($cp as $k => $v) {
                $config[] = [
                    'country' => $k,
                    'price' => $v,
                ];
            }
            $value['config'] = $config;
        }

        $returnData = [
            'total' => $total,
            'current_page' => $page,
            'data' => $data
        ];
        return returnJson(0, 'success', $returnData);
    }


    /**
     * 添加/编辑渠道
     * @param $param
     */
    public function channelAdd($param)
    {
        $validate = Validate::rule([
            'name' => 'require|max:255',
            'channel' => 'require|max:255',
            'secretkey' => 'require|max:512',
            'status' => 'require|number|in:1,2',
            'source_type' => 'require|number',
            'req_rate' => 'require|number',
            'id' => 'number',
            'remark' => 'max:255'
        ]);
        if (!$validate->check($param)) {
            return returnJson(-1, $validate->getError());
        }

        $id = $param['id'] ?? '';
        $name = trim($param['name']);
        $channel = trim($param['channel']);
        $secretkey = trim($param['secretkey']);
        $status = $param['status'];
        $source_type = $param['source_type'];
        $remark = $param['remark'] ?? '';
        $curl_ip = isset($param['curl_ip']) && $param['curl_ip'] ? trim($param['curl_ip']) : '';
        $currency = $param['currency'] ?? '';
        $req_rate = $param['req_rate'] ?? 100;

        if ($req_rate < 0 || $req_rate > 100) {
            return returnJson(-1, "请求转发率请输入0 ~ 100的数字");
        }

        $changeParam = [
            'name' => $name,
            'channel' => $channel,
            'secretkey' => $secretkey,
            'status' => $status,
            'remark' => $remark,
            'source_type' => $source_type,
            'curl_ip' => $curl_ip,
            'currency' => $currency,
            'req_rate' => $req_rate,
        ];
        if ($id) {      // 更新

            // 判断数据是否存在
            $old_data = Db::table('channel_config')->where('id', $id)->find();
            if (!$old_data) {
                return returnJson(-1, "Data not found");
            }

            // 渠道号、渠道名称不能重复
            $is_exist = Db::table('channel_config')
                ->where('id', '<>', $id)
                ->where('status', '<=', 2)
                ->where("name = '{$name}' or (channel = '{$channel}' and source_type = {$source_type})")
                ->find();
            if ($is_exist) {
                return returnJson(-1, "data duplication");
            }

            // 更新操作
            $changeParam['update_time'] = time();
            $rs = Db::table('channel_config')->where('id', $id)->update($changeParam);

            $updateId = $id;

        } else {       // 编辑
            // 渠道号、渠道名称不能重复
            $is_exist = Db::table('channel_config')
                ->where('status', '<=', 2)
                ->where("name = '{$name}' or (channel = '{$channel}' and source_type = {$source_type})")
                ->find();
            if ($is_exist) {
                return returnJson(-1, "data duplication");
            }

            // 添加操作
            $changeParam['create_time'] = time();
            $rs = Db::table('channel_config')->insertGetId($changeParam);

            $updateId = $rs;
        }

        // 同步redis渠道数据
        $this->syncRedisChannelConfig();
        $this->syncRedisChannelConfigByChannelId($updateId);
        if (in_array($source_type, $this->getBeforeSourceType())) {
            // 更新提前拿号redis数据
            $this->syncRedisChannelHash();
            $this->syncRedisBeforeChannelConfig();
        }

        if ($rs) {
            return returnJson();
        } else {
            return returnJson(-1, "fail");
        }
    }


    /**
     * 渠道删除
     * @param $param
     */
    public function channelDel($param)
    {
        $validate = Validate::rule([
            'id' => 'require|number',
        ]);
        if (!$validate->check($param)) {
            return returnJson(-1, $validate->getError());
        }

        $id = $param['id'];

        // 判断数据是否存在
        $is_exist = Db::table('channel_config')->where('id', $id)->find();
        if (!$is_exist) {
            return returnJson(-1, "Data not found");
        }
        $source_type = $is_exist['source_type'];

        // 数据删除
        $rs = Db::table('channel_config')
            ->where('id', $id)
            ->update([
                'status' => 3,
                'update_time' => time()
            ]);

        // 同步redis渠道数据
        $this->syncRedisChannelConfig();
        $this->syncRedisChannelConfigByChannelId($id);
        if (in_array($source_type, $this->getBeforeSourceType())) {
            // 更新提前拿号redis数据
            $this->syncRedisChannelHash();
            $this->syncRedisBeforeChannelConfig();
        }

        if ($rs) {
            return returnJson();
        } else {
            return returnJson(-1, "fail");
        }
    }


    /**
     * 渠道管理——渠道限制配置
     * @param $param
     */
    public function setChannelLimit($param)
    {
        $channel_id = isset($param['channel_id']) ? $param['channel_id'] : '';
        $config = isset($param['config']) ? $param['config'] : '';

        // 参数校验
        if (!$channel_id) {
            return returnJson(-1, 'wrong parameter');
        }

        // 查询渠道是否可用
        $channel_config = Db::table('channel_config')
            ->where('id', $channel_id)->find();
        $channel_status = $channel_config['status'] ?? 0;
        if ($channel_status != 1) {
            return returnJson(-1, '渠道不可用');
        }

        $source_type = $channel_config['source_type'];

        // 这个可能为空，可能删除所有配置
        $decodeConfig = json_decode($config, true);

        // 校验config格式
        $decodeConfig = $decodeConfig ?? [];
        $is_valid = true;
        foreach ($decodeConfig as $v1) {
            $valid_product_id = $v1['product_id'] ?? '';
            $valid_channel_limit = $v1['channel_limit'] ?? '';
            if (!$valid_product_id || !$valid_channel_limit) {
                $is_valid = false;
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

        // 当前登录用户
        //$currentUser = $this->getCurrentUser();

        // 先删除原有数据
        Db::table('channel_config_limit')
            ->where('channel_id', $channel_id)
            ->update(['status' => 2, 'update_time' => time()]);

        // 循环添加或更新
        foreach ($decodeConfig as $key => $value) {

            $product_id = $value['product_id'];
            $channel_limit = $value['channel_limit'] ?? 0;

            if (!$product_id || !$channel_limit) {
                continue;
            }

            $tempData = [
                'channel_id' => $channel_id,
                'product_id' => $product_id,
                'channel_limit' => $channel_limit,
                'status' => 1,
            ];

            $channel_config_limit = Db::table('channel_config_limit')
                ->where('channel_id', $channel_id)
                ->where('product_id', $product_id)
                ->find();

            if ($channel_config_limit) {
                // 更新
                $updateData = $tempData;
                $updateData['update_time'] = time();
                $rs = Db::table('channel_config_limit')->where('id', $channel_config_limit['id'])->update($updateData);

            } else {
                // 添加
                $insertData = $tempData;
                $insertData['create_time'] = time();
                $rs = Db::table('channel_config_limit')->insert($insertData);

            }
        }

        // 同步redis渠道数据
        $this->syncRedisChannelConfigByChannelId($channel_id);
        if (in_array($source_type, $this->getBeforeSourceType())) {
            // 更新提前拿号redis数据
            $this->syncRedisChannelHash();
            $this->syncRedisBeforeChannelConfig();
        }

        return returnJson(0, 'success');
    }


    /**
     * 获取所有渠道
     * @param $param
     */
    public function getAllSourceType($param)
    {
        $sourceMap = $this->sourceTypeMap();

        $returnData = [];
        foreach ($sourceMap as $id => $name) {
            $returnData[] = [
                'source_type' => $id,
                'name' => $name,
            ];
        }

        return returnJson(0, 'success', $returnData);
    }


    /**
     * 渠道管理—国家价格配置
     * @param $param
     */
    public function setCountryPrice($param)
    {
        $channel_id = isset($param['channel_id']) ? $param['channel_id'] : '';
        $config = isset($param['config']) ? $param['config'] : '';

        // 参数校验
        if (!$channel_id) {
            return returnJson(-1, '参数错误');
        }

        // 查询渠道是否可用
        $channel_config = Db::table('channel_config')
            ->where('id', $channel_id)->find();
        $channel_status = $channel_config['status'] ?? 0;
        if ($channel_status != 1) {
            return returnJson(-1, '渠道不可用');
        }

        $source_type = $channel_config['source_type'];

        if (!in_array($source_type, [14, 23])) {
            return returnJson(-1, '目前只支持资源方14、23配置');
        }

        // 这个可能为空，可能删除所有配置
        $decodeConfig = json_decode($config, true);

        // 校验config格式
        $decodeConfig = $decodeConfig ?? [];
        $is_valid = true;
        // 新格式，格式：国家编码 => 价格
        $newConfig = [];
        foreach ($decodeConfig as $v1) {
            $valid_country = $v1['country'] ?? '';
            $valid_price = $v1['price'] ?? '';
            if (!$valid_country || !$valid_price) {
                $is_valid = false;
            } else {
                $newConfig[$valid_country] = $valid_price;
            }
        }
        if (!$is_valid) {
            return returnJson(-1, '配置数据错误');
        }

        // 检测国家是否重复
        $temp_country_codes = array_column($decodeConfig, 'country');
        if (count($temp_country_codes) != count(array_unique($temp_country_codes))) {
            return returnJson(-1, '国家数据重复');
        }

        // 当前登录用户
        //$currentUser = $this->getCurrentUser();

        // 数据修改
        $rs = Db::table('channel_config')
            ->where('id', $channel_id)
            ->update([
                'cp' => json_encode($newConfig),
            ]);

        $updateId = $channel_id;

        // 同步redis渠道数据
        $this->syncRedisChannelConfig();
        $this->syncRedisChannelConfigByChannelId($updateId);
        if (in_array($source_type, $this->getBeforeSourceType())) {
            // 更新提前拿号redis数据
            $this->syncRedisChannelHash();
            $this->syncRedisBeforeChannelConfig();
        }

        return returnJson(0, 'success');
    }


    /**
     * 渠道管理—渠道国家配置
     * @param $param
     */
    public function setCountry($param)
    {
        $channel_id = isset($param['channel_id']) ? $param['channel_id'] : '';
        $country = isset($param['country']) ? $param['country'] : '';

        // 参数校验
        if (!$channel_id) {
            return returnJson(-1, '参数错误');
        }

        // 查询渠道是否可用
        $channel_config = Db::table('channel_config')
            ->where('id', $channel_id)->find();
        $channel_status = $channel_config['status'] ?? 0;
        if ($channel_status != 1) {
            return returnJson(-1, '渠道不可用');
        }

        $source_type = $channel_config['source_type'];

        if (in_array($source_type, $this->getBeforeSourceType())) {
            return returnJson(-1, '提前拿号资源方暂不支持配置');
        }

        // 检测国家是否重复
        $country_arr = $country ? explode(',', $country) : [];
        if ($country_arr && count($country_arr) != count(array_unique($country_arr))) {
            return returnJson(-1, '国家数据重复');
        }

        // 检测是否有效国家
        $allCountryMap = Db::table('country')->column('abbr');
        foreach ($country_arr as $c) {
            if (!in_array($c, $allCountryMap)) {
                return returnJson(-1, '请选择可用国家');
            }
        }

        // 数据修改
        $rs = Db::table('channel_config')
            ->where('id', $channel_id)
            ->update([
                'chn' => $country,
            ]);

        $updateId = $channel_id;

        // 同步redis渠道数据
        $this->syncRedisChannelConfigByChannelId($updateId);

        return returnJson(0, 'success');
    }


}



