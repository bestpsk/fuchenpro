-- ============================================================
-- 迁移：财务管理新增「退单审核」子菜单（front PC + AppV3）
-- 方案：.trae/documents/finance-refund-audit-menu-plan.md
-- 影响范围：sys_menu、sys_role_menu、sys_app_menu
-- 执行方式：php run_migration.php sql_migration_refund_audit_menu.sql（webman 目录）
-- 回滚：DELETE FROM sys_menu WHERE menu_id IN (9020, 9021);
--       DELETE FROM sys_role_menu WHERE menu_id IN (9020, 9021);
--       DELETE FROM sys_app_menu WHERE menu_id = 9020;
-- ============================================================

-- 1. front 菜单：财务管理(3000)下新增退单审核(C) + 审核按钮(F)
--    注意：sys_menu 当前最大 menu_id=9019，此处使用 9020/9021
INSERT INTO sys_menu (menu_id, menu_name, parent_id, order_num, path, component, query, route_name, is_frame, is_cache, menu_type, visible, status, client_type, perms, icon, create_by, create_time, update_by, update_time, remark)
SELECT 9020, '退单审核', 3000, 5, 'refundAudit', 'finance/refundAudit/index', NULL, NULL, 1, 0, 'C', '0', '0', 'all', 'finance:refundAudit:list', 'money', 'admin', NOW(), '', NULL, '退单订单财务审核'
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 9020);

INSERT INTO sys_menu (menu_id, menu_name, parent_id, order_num, path, component, query, route_name, is_frame, is_cache, menu_type, visible, status, client_type, perms, icon, create_by, create_time, update_by, update_time, remark)
SELECT 9021, '退单审核操作', 9020, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:order:refundAudit', '#', 'admin', NOW(), '', NULL, '企业一审与财务终审'
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 9021);

-- 2. 角色授权：沿用拥有订单管理-退单审核按钮(9011)的角色
INSERT INTO sys_role_menu (role_id, menu_id)
SELECT rm.role_id, 9020 FROM sys_role_menu rm WHERE rm.menu_id = 9011
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = rm.role_id AND menu_id = 9020);

INSERT INTO sys_role_menu (role_id, menu_id)
SELECT rm.role_id, 9021 FROM sys_role_menu rm WHERE rm.menu_id = 9011
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = rm.role_id AND menu_id = 9021);

-- 3. AppV3 菜单：sys_app_menu 表（web端「系统管理-App菜单配置」操作的表，AppV3 通过 /system/appMenu/grouped 加载）
--    关联 sys_menu.menu_id=9020；财务分组(父菜单3000)分组色 #8B5CF6；现有排序1-3，退单审核排第4
INSERT INTO sys_app_menu (menu_id, app_path, app_icon, bg_color, icon_color, sort_order, visible, create_by, create_time)
SELECT 9020, '/pages/finance/refundAudit/index', 'close-circle', '#8B5CF6', '#fff', 4, 1, 'admin', NOW()
WHERE NOT EXISTS (SELECT 1 FROM sys_app_menu WHERE menu_id = 9020);

-- 验证：
-- SELECT menu_id, menu_name, perms FROM sys_menu WHERE menu_id IN (9020, 9021);
-- SELECT COUNT(*) FROM sys_role_menu WHERE menu_id IN (9020, 9021);
-- SELECT app_menu_id, menu_id, app_path, app_icon, visible FROM sys_app_menu WHERE menu_id = 9020;
