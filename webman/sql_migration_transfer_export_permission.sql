-- ============================================================
-- 迁移：调拨管理菜单新增「调拨导出」按钮权限
-- 影响范围：sys_menu、sys_role_menu
-- 执行方式：php run_migration.php sql_migration_transfer_export_permission.sql（webman 目录）
-- 回滚：DELETE FROM sys_menu WHERE menu_id = 9023;
--       DELETE FROM sys_role_menu WHERE menu_id = 9023;
-- 说明：调拨管理(3072)下仅有 查询/新增/修改/删除/确认 按钮，缺「导出」，
--       而后端 /wms/stockTransfer/export 接口已实现且此前无权限校验，
--       导致导出能力无法授权、对所有登录用户敞开。
-- ============================================================

-- 1. sys_menu：调拨管理(3072)下新增「调拨导出」F按钮
--    注意：sys_menu 当前最大 menu_id=9022（考勤记录导出），此处使用 9023
INSERT INTO sys_menu (menu_id, menu_name, parent_id, order_num, path, component, query, route_name, is_frame, is_cache, menu_type, visible, status, client_type, perms, icon, create_by, create_time, update_by, update_time, remark)
SELECT 9023, '调拨导出', 3072, 6, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:transfer:export', '#', 'admin', NOW(), '', NULL, '调拨数据导出'
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 9023);

-- 2. 角色授权：将「调拨导出」授予已拥有调拨管理菜单(3072)的角色，保持原有可导出能力
INSERT INTO sys_role_menu (role_id, menu_id)
SELECT rm.role_id, 9023 FROM sys_role_menu rm WHERE rm.menu_id = 3072
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = rm.role_id AND menu_id = 9023);

-- 验证：
-- SELECT menu_id, menu_name, parent_id, perms, order_num FROM sys_menu WHERE menu_id = 9023;
-- SELECT role_id, menu_id FROM sys_role_menu WHERE menu_id = 9023;