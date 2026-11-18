-- 任务管理菜单（幂等，可重复执行）
-- 107 挂在「配置管理」(id=4) 下；108-111 为按钮权限
INSERT IGNORE INTO `menus` (`id`,`name`,`pid`,`purview_route`,`weigh`,`menu_type`,`is_hide`,`is_inherit`,`is_white`,`create_time`,`update_time`) VALUES
(107,'任务管理',4,'api/task',0,1,1,1,0,1793330670,1793330670),
(108,'任务列表',107,'',0,2,1,1,0,1793330670,1793330670),
(109,'任务编辑',107,'',0,2,1,1,0,1793330670,1793330670),
(110,'手动触发任务',107,'',0,2,1,1,0,1793330670,1793330670),
(111,'任务运行记录',107,'',0,2,1,1,0,1793330670,1793330670);

-- 非超管角色（role_id != 1）需要把菜单 id 追加到角色的 purview 字段。
-- 先查 michel 的角色：
--   SELECT id,username,role_id FROM `user` WHERE username='michel';
-- 如果 role_id 不是 1，执行下面这条（把 2 换成实际角色 id）：
-- UPDATE `roles` SET `purview` = CONCAT(`purview`, ',107,108,109,110,111'), `update_time` = UNIX_TIMESTAMP() WHERE `id` = 2;
