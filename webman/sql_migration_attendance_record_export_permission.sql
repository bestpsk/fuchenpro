-- ============================================================
-- 迁移：考勤记录菜单新增「记录导出」按钮权限
-- 方案：.trae/documents/attendance-audit-fixes-20260929.md
-- 影响范围：sys_menu（可选 sys_role_menu）
-- 执行方式：php run_migration.php sql_migration_attendance_record_export_permission.sql（webman 目录）
-- 回滚：DELETE FROM sys_menu WHERE menu_id = 9022;
-- 说明：原考勤记录(2013)下仅有「记录查询」「记录详情」按钮，缺「记录导出」，
--       导致后端已实现的导出接口(business:attendance:record:export)对非超管永远不可见/不可授权。
-- ============================================================

-- 1. sys_menu：考勤记录(2013)下新增「记录导出」F按钮
--    注意：sys_menu 当前最大 menu_id=9021，此处使用 9022
INSERT INTO sys_menu (menu_id, menu_name, parent_id, order_num, path, component, query, route_name, is_frame, is_cache, menu_type, visible, status, client_type, perms, icon, create_by, create_time, update_by, update_time, remark)
SELECT 9022, '记录导出', 2013, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:attendance:record:export', '#', 'admin', NOW(), '', NULL, '考勤记录导出'
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 9022);

-- 2.（可选）角色授权：若有角色已拥有考勤记录菜单(2013)，取消注释以下语句即可批量授予「记录导出」。
--    也可在 Web 端「系统管理-角色管理」中手动勾选「记录导出」。
-- INSERT INTO sys_role_menu (role_id, menu_id)
-- SELECT rm.role_id, 9022 FROM sys_role_menu rm WHERE rm.menu_id = 2013
--   AND NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = rm.role_id AND menu_id = 9022);

-- 验证：
-- SELECT menu_id, menu_name, parent_id, perms, order_num FROM sys_menu WHERE menu_id = 9022;
-- SELECT role_id, menu_id FROM sys_role_menu WHERE menu_id = 9022;