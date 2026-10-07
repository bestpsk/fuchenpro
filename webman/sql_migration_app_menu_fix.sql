-- ============================================================
-- 迁移：修复 AppV3「系统管理」分组下两个菜单项
-- 原因：
--   1. 「参数设置」(id=21) 的 path 为空，移动端页面 pages/system/config/index
--      已存在但无法从菜单进入；
--   2. 「菜单管理」(id=17) 的 path 为空且移动端本身无对应页面，点击无响应。
-- 影响范围：app_menu_config 表
-- 执行方式：手动执行
-- 回滚：
--   id=21：UPDATE app_menu_config SET path='' WHERE id=21;
--   id=17：INSERT INTO app_menu_config
--          (id, group_name, group_key, group_sort, title, icon, path, perms,
--           icon_color, bg_color, sort_order, visible, status, create_by, create_time, update_by, update_time, remark)
--          VALUES
--          (17, '系统管理', 'system', 6, '菜单管理', 'list', '', 'system:menu:list',
--           '#fff', '#3D6DF7', 3, 1, '0', '', NULL, '', NULL, '');
-- ============================================================

-- 1. 补齐「参数设置」跳转路径
UPDATE `app_menu_config` SET `path` = '/pages/system/config/index' WHERE `id` = 21;

-- 2. 移除移动端无对应页面的「菜单管理」
DELETE FROM `app_menu_config` WHERE `id` = 17;

-- 验证：执行后查询应返回 0
-- SELECT COUNT(*) FROM app_menu_config WHERE id = 17;
-- SELECT id, title, path FROM app_menu_config WHERE group_key = 'system' ORDER BY sort_order;