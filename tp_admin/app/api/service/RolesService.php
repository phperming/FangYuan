<?php

namespace app\api\service;


use think\facade\Db;
use think\Validate;

/**
 * 角色管理
 */
class RolesService extends BaseService
{


    /**
     * 列表
     * @param $param
     */
    public function list($param)
    {
        $rolename = isset($param['rolename']) ? trim($param['rolename']) : '';
        $status = isset($param['status']) ? $param['status'] : '';
        $is_self = isset($param['is_self']) ? $param['is_self'] : true;     // 是否展示自己的角色
        $page = isset($param['page']) ? $param['page'] : 1;
        $size = isset($param['size']) ? $param['size'] : 10;
        $statusSearch = isset($param['statusSearch']) ? $param['statusSearch'] : '';

        // 当前用户信息
        $user = $this->getCurrentUser();

        if ($statusSearch) {
            $where = "status in ({$statusSearch})";
        } else {
            $where = 'status in (1, 2)';
        }
        if ($rolename) {
            $where .= " and rolename like '%{$rolename}%'";
        }
        if ($status) {
            $where .= " and status = {$status}";
        }

        if ($is_self) {
            // 列表只展示当前用户的角色以及当前用户添加的角色以及客户角色（公共的默认ID为2）
            $where .= "  and (id = 2 or id = {$user['role_id']} or pid = {$user['role_id']})";
        } else {
            // 列表只展示当前用户的角色以及当前用户添加的角色以及客户角色（公共的默认ID为2）
            $where .= "  and (id = 2 or pid = {$user['role_id']})";
        }

        $query = Db::table('roles')
            ->where($where);
        $totalQuery = clone $query;

        $total = $totalQuery->count();
        $data = $query->page($page, $size)->order('id DESC')->select()->toArray();

        foreach ($data as $key => &$value) {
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
     * 添加/编辑
     * @param $param
     */
    public function add($param)
    {
        $validate = new Validate([
            'role_id' => 'number',
            'rolename' => 'require|max:255',
            'remark' => 'max:255',
            'status' => 'require|number|in:1,2',
            'is_admin' => 'require|number|in:0,1',
            'purview' => 'require',
        ]);
        if (!$validate->check($param)) {
            return returnJson(-1, $validate->getError());
        }

        $role_id = isset($param['role_id']) ? $param['role_id'] : '';
        $rolename = isset($param['rolename']) ? trim($param['rolename']) : '';
        $remark = isset($param['remark']) ? $param['remark'] : '';
        $status = isset($param['status']) ? $param['status'] : '';
        $purview = isset($param['purview']) ? $param['purview'] : '';
        $is_admin = $param['is_admin'];

        // 当前登录用户
        $currentUser = $this->getCurrentUser();

        // 权限判断
        if ($currentUser['role_id'] != 1) {
            // 需要判断当前权限是否是上级已经拥有的权限
            $cur_purview = Db::table('roles')->where('id', $currentUser['role_id'])->value('purview');
            // 排除不能被继承的权限
            $cur_purview_use = Db::table('menus')
                ->where('id', 'in', explode(',', $cur_purview))
                ->where('is_inherit', 1)
                ->column('id');

            $purview_arr = explode(',', $purview);
            $is_true = false;
            foreach ($purview_arr as $item) {
                if (!in_array($item, $cur_purview_use)) {
                    $is_true = true;
                    break;
                }
            }
            if ($is_true) {
                return returnJson(-1, "fail");
            }
        }

        $data = [
            'pid' => $currentUser['role_id'],
            'rolename' => $rolename,
            'remark' => $remark,
            'purview' => $purview,
            'status' => $status,
            'is_admin' => $is_admin,
        ];

        if ($rolename == '超级管理员') {
            return returnJson(-1, "role already exists");
        }

        if ($role_id) {     // 编辑

            // 超级管理员不能编辑
            if ($role_id <= 1) {
                return returnJson(-1, "System built-in roles, cannot be edited");
            }
            // 自己不能修改自己的权限
            if ($currentUser['role_id'] == $role_id) {
                return returnJson(-1, "Please contact the administrator to modify");
            }

            $updateData = $data;
            $updateData['update_time'] = time();
            $rs = Db::table('roles')->where('id', $role_id)->update($updateData);
            $handle_role_id = $role_id;

        } else {    // 添加

            $insertData = $data;
            $insertData['create_time'] = time();
            $handle_role_id = Db::table('roles')->insertGetId($insertData);

        }

        // 顶级角色ID，记录超级管理员的直属下级角色ID，即代理（管理员）
        $parentRoleData = Db::table('roles')->where('id', $currentUser['role_id'])->find();
        $parentRoleIsAdmin = $parentRoleData['is_admin'];

        if ($parentRoleIsAdmin) {    // 后台管理人员添加

            if ($is_admin) {    // 超管添加后台管理人员
                $top_id = 0;
            } else {       // 超管添加代理或普通用户
                $top_id = $handle_role_id;
            }

        } else {
            $top_id = $parentRoleData['top_id'];
        }

        Db::table('roles')->where('id', $handle_role_id)->update(['top_id' => $top_id]);

        return returnJson(0, 'success');
    }


    /**
     * 角色删除
     * @param $param
     */
    public function del($param)
    {
        $role_id = isset($param['role_id']) ? $param['role_id'] : '';

        if (!$role_id) {
            return returnJson(-1, "wrong parameter");
        }

        // 系统内置角色不能删除
        if ($role_id <= 3) {
            return returnJson(-1, "System built-in roles cannot be deleted");
        }

        // 判断角色下是否存在可用用户
        $userNum = Db::table('user')->where('role_id', $role_id)->where('status', 1)->count();
        if ($userNum) {
            return returnJson(-1, "Users exist under the current role and cannot be deleted");
        }

        $rs = Db::table('roles')->where('id', $role_id)->update(['status' => 3]);
        if ($rs) {
            return returnJson(0, 'success');
        } else {
            return returnJson(-1, 'fail');
        }
    }


    /**
     * 添加角色时查询菜单权限信息
     */
    public function searchMenusList($param)
    {
        $role_id = isset($param['role_id']) ? $param['role_id'] : '';
        if (!$role_id) {
            return returnJson(-1, "wrong parameter");
        }

        // 当前用户信息
        $user = $this->getCurrentUser();
        $current_role_id = $user['role_id'];

        // 查询当前登录用户可操作权限
        $userAllMenus = $this->userMenus($current_role_id, ['0', '1', '2'], 1);

        // 查询已经勾选的权限
        $selectPurview = Db::table('roles')->where('id', $role_id)->value('purview');
        $selectPurviewArr = explode(',', $selectPurview);

        $returnData = [
            'allMenus' => $userAllMenus,
            'selected' => $selectPurviewArr,
        ];

        return returnJson(0, 'success', $returnData);
    }

}



