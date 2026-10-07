-- ============================================================
-- 迁移：删除冗余的「企业业绩」菜单（menu_id=3082）
-- 原因：业绩统计与企业业绩功能在后端共用 PerformanceStatsController，
--       且权限标识错位（菜单配 statistics:enterprise:list，后端校验 statistics:performance:list）。
--       现已将企业/门店 Tab 合并到 statistics/performance/index.vue，统一权限标识。
-- 影响范围：sys_menu、sys_role_menu
-- 执行方式：手动执行
-- 回滚：如需恢复，可从 fuchen.sql 第 5345 行恢复 INSERT 语句
-- ============================================================

-- 1. 删除角色-菜单关联（3 条记录：role_id IN 1, 2, 100）
DELETE FROM sys_role_menu WHERE menu_id = 3082;

-- 2. 删除菜单本身
DELETE FROM sys_menu WHERE menu_id = 3082;

-- 验证：执行后查询应返回 0
-- SELECT COUNT(*) FROM sys_menu WHERE menu_id = 3082;
-- SELECT COUNT(*) FROM sys_role_menu WHERE menu_id = 3082;

-- 备注：权限标识 statistics:enterprise:list 不再被任何菜单引用，
--       原拥有此权限的角色需由管理员重新分配 statistics:performance:list 才能访问业绩统计页面。
