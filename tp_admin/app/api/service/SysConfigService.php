<?php

namespace app\api\service;


use think\facade\Db;

/**
 * 全局配置
 */
class SysConfigService extends BaseService
{


    /**
     * 列表
     * @param $param
     */
    public function list($param)
    {
        $config_name = isset($param['config_name']) ? trim($param['config_name']) : '';
        $config_key = isset($param['config_key']) ? trim($param['config_key']) : '';
        $config_type = isset($param['config_type']) ? $param['config_type'] : '';
        $begin_time = isset($param['begin_time']) ? $param['begin_time'] : '';
        $end_time = isset($param['end_time']) ? $param['end_time'] : '';
        $page = isset($param['page']) ? $param['page'] : 1;
        $size = isset($param['size']) ? $param['size'] : 10;

        $where = [];
        if ($config_name) {
            $where['config_name'] = ['like', "%{$config_name}%"];
        }
        if ($config_key) {
            $where['config_key'] = ['=', $config_key];
        }
        if (strlen($config_type) > 0) {
            $where['config_type'] = ['=', $config_type];
        }
        if ($begin_time && $end_time) {
            $where['create_time'] = ['between', [$begin_time, $end_time]];
        }

        $total = Db::table('sys_config')->where($where)->count();
        $data = Db::table('sys_config')->where($where)->page($page, $size)->select()->toArray();

        foreach ($data as $key => &$value) {
            $value['create_time'] = $value['update_time'] ? $value['update_time'] : $value['create_time'];
            $value['create_time'] = date('Y-m-d H:i:s', $value['create_time']);
        }

        $returnData = [
            'total' => $total,
            'current_page' => $page,
            'data' => $data
        ];
        return returnJson(0, 'success', $returnData);
    }


    /**
     * 添加/修改，ID为空添加，否则修改
     * @param $param
     */
    public function add($param)
    {
        $config_id = isset($param['config_id']) ? $param['config_id'] : '';
        $config_name = $param['config_name'] ?? '';
        $config_key = $param['config_key'] ?? '';
        $config_value = isset($param['config_value']) ? trim($param['config_value']) : '';
        $config_type = $param['config_type'] ?? 0;
        $remark = $param['remark'] ?? '';

        if (!$config_name || !$config_key) {
            return returnJson(-1, "wrong parameter");
        }

        // 强制数字
        if (in_array($config_key, ['countryAaLimit', 'countryOtherLimit'])) {
            $config_value = (int)$config_value;
        }

        if (empty($config_id)) {    // 添加

            // 判断key是否重复
            $is_exist = Db::table('sys_config')->where('config_key', $config_key)->find();
            if ($is_exist) {
                return returnJson(-1, "config_key repeat");
            }

            $insertData = [
                'config_name' => $config_name,
                'config_key' => $config_key,
                'config_value' => $config_value,
                'config_type' => $config_type,
                'remark' => $remark,
                'create_time' => time(),
            ];
            $rs = Db::table('sys_config')->insert($insertData);

        } else {      // 修改

            // 判断key是否重复
            $is_exist = Db::table('sys_config')
                ->where('config_key', $config_key)
                ->where('config_id', '<>', $config_id)
                ->find();
            if ($is_exist) {
                return returnJson(-1, "config_key repeat");
            }

            $updateData = [
                'config_name' => $config_name,
                'config_key' => $config_key,
                'config_value' => $config_value,
                'config_type' => $config_type,
                'remark' => $remark,
                'update_time' => time(),
            ];

            $rs = Db::table('sys_config')
                ->where('config_id', $config_id)
                ->update($updateData);

        }

        if ($config_key == 'smsWsSwitch') {
            // 需要同步redis数据
            $this->syncRedisPoolSwitch($config_value);
        } elseif ($config_key == 'countryAaLimit') {
            $this->syncRedisPoolLimit('country_aa_limit_key', $config_value);
        } elseif ($config_key == 'countryOtherLimit') {
            $this->syncRedisPoolLimit('country_other_limit_key', $config_value);
        } elseif ($config_key == 'smsWsWhiteUser') {
            $this->syncRedisWhiteUser($config_value);
        }

        if ($rs) {
            return returnJson();
        } else {
            return returnJson(-1, "fail");
        }
    }


    /**
     * 删除
     * @param $param
     */
    public function delete($param)
    {
        // 多个用逗号隔开
        $config_ids = isset($param['config_ids']) ? $param['config_ids'] : '';

        if (!$config_ids) {
            return returnJson(-1, "wrong parameter");
        }

        $rs = Db::table('sys_config')->where('config_id', 'in', explode(',', $config_ids))->delete();

        if ($rs) {
            return returnJson();
        } else {
            return returnJson(-1, "fail");
        }
    }


    /**
     * 一键重置
     * @param $param
     */
    public function reset($param)
    {
        $type = isset($param['type']) ? $param['type'] : '';
        if (!in_array($type, ['exchangeRate'])) {
            return returnJson(-1, "wrong parameter");
        }

        //$currentUser = $this->getCurrentUser();

        if ($type == 'exchangeRate') {
            $rs = Db::table('user')
                ->where('id', '>', 0)
                ->update([
                    'exchange_rate' => '',
                    'update_time' => time(),
                ]);
        }

        if ($rs) {
            return returnJson();
        } else {
            return returnJson(-1, "fail");
        }
    }

}



