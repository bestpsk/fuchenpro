-- ============================================================
-- 迁移：留言板功能（AppV3「在线客服」入口改造）
-- 方案：.trae/documents/留言板功能计划.md
-- 影响范围：biz_message_board(新表)、biz_message_board_reply(新表)、
--           sys_menu、sys_role_menu
-- 执行方式：php run_migration.php sql_migration_message_board.sql（webman 目录）
-- 回滚：DROP TABLE biz_message_board_reply/biz_message_board;
--       DELETE FROM sys_menu WHERE menu_id IN (9016,9017,9018,9019);
--       DELETE FROM sys_role_menu WHERE menu_id IN (9016,9017,9018,9019);
-- 注意：菜单 ID 使用 9016-9019（9010/9011 被退单、9012-9015 被备货按钮占用）
-- ============================================================

-- 1. 留言板帖子表（全公司可见的留言帖）
CREATE TABLE IF NOT EXISTS biz_message_board (
  message_id BIGINT NOT NULL AUTO_INCREMENT COMMENT '留言ID',
  title VARCHAR(200) NOT NULL COMMENT '留言标题',
  content TEXT NOT NULL COMMENT '留言内容',
  create_by VARCHAR(64) DEFAULT NULL COMMENT '发布人',
  create_time DATETIME DEFAULT NULL COMMENT '发布时间',
  update_by VARCHAR(64) DEFAULT NULL COMMENT '更新人',
  update_time DATETIME DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (message_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='留言板帖子表';

-- 2. 留言板回复表（帖子下的评论）
CREATE TABLE IF NOT EXISTS biz_message_board_reply (
  reply_id BIGINT NOT NULL AUTO_INCREMENT COMMENT '回复ID',
  message_id BIGINT NOT NULL COMMENT '关联留言ID',
  content VARCHAR(1000) NOT NULL COMMENT '回复内容',
  create_by VARCHAR(64) DEFAULT NULL COMMENT '回复人',
  create_time DATETIME DEFAULT NULL COMMENT '回复时间',
  PRIMARY KEY (reply_id),
  KEY idx_message_id (message_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='留言板回复表';

-- 3. 修复首轮误授权（首轮误用 9012-9015 授权所有角色；备货按钮原始授权=拥有 3046 备货出库的角色）
DELETE FROM sys_role_menu WHERE menu_id IN (9012, 9013, 9014, 9015)
  AND role_id NOT IN (SELECT role_id FROM (SELECT role_id FROM sys_role_menu WHERE menu_id = 3046) t);

-- 4. 菜单（行政管理 3023 下：留言板 9016 + 查询/新增/删除按钮 9017-9019）
INSERT INTO sys_menu (menu_id, menu_name, parent_id, order_num, path, component, query, route_name, is_frame, is_cache, menu_type, visible, status, client_type, perms, icon, create_by, create_time, update_by, update_time, remark)
SELECT 9016, '留言板', 3023, 2, 'messageBoard', 'admin/messageBoard/index', NULL, 'AdminMessageBoard', 1, 0, 'C', '0', '0', 'all', 'admin:messageBoard:list', 'message', 'admin', NOW(), '', NULL, '留言板管理（全公司留言）'
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 9016);

INSERT INTO sys_menu (menu_id, menu_name, parent_id, order_num, path, component, query, route_name, is_frame, is_cache, menu_type, visible, status, client_type, perms, icon, create_by, create_time, update_by, update_time, remark)
SELECT 9017, '留言查询', 9016, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'admin:messageBoard:query', '#', 'admin', NOW(), '', NULL, '留言详情查询'
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 9017);

INSERT INTO sys_menu (menu_id, menu_name, parent_id, order_num, path, component, query, route_name, is_frame, is_cache, menu_type, visible, status, client_type, perms, icon, create_by, create_time, update_by, update_time, remark)
SELECT 9018, '留言新增', 9016, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'admin:messageBoard:add', '#', 'admin', NOW(), '', NULL, '发帖与回帖（含删除自己的帖子）'
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 9018);

INSERT INTO sys_menu (menu_id, menu_name, parent_id, order_num, path, component, query, route_name, is_frame, is_cache, menu_type, visible, status, client_type, perms, icon, create_by, create_time, update_by, update_time, remark)
SELECT 9019, '留言删除', 9016, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'admin:messageBoard:remove', '#', 'admin', NOW(), '', NULL, '管理删除任意留言'
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 9019);

-- 5. 授权所有现有启用角色（实现"全公司可见"，AppV3 全员可浏览/发帖/回帖）
INSERT INTO sys_role_menu (role_id, menu_id)
SELECT r.role_id, 9016 FROM sys_role r WHERE r.status = '0'
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = r.role_id AND menu_id = 9016);

INSERT INTO sys_role_menu (role_id, menu_id)
SELECT r.role_id, 9017 FROM sys_role r WHERE r.status = '0'
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = r.role_id AND menu_id = 9017);

INSERT INTO sys_role_menu (role_id, menu_id)
SELECT r.role_id, 9018 FROM sys_role r WHERE r.status = '0'
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = r.role_id AND menu_id = 9018);

INSERT INTO sys_role_menu (role_id, menu_id)
SELECT r.role_id, 9019 FROM sys_role r WHERE r.status = '0'
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = r.role_id AND menu_id = 9019);

-- 验证：
-- SHOW TABLES LIKE 'biz_message_board%';                       -- 2 张表
-- SELECT menu_id, menu_name, perms FROM sys_menu WHERE menu_id IN (9016,9017,9018,9019);
-- SELECT menu_id, COUNT(*) FROM sys_role_menu WHERE menu_id IN (9016,9017,9018,9019) GROUP BY menu_id;  -- 每个菜单 = 启用角色数
-- SELECT menu_id, GROUP_CONCAT(role_id) FROM sys_role_menu WHERE menu_id IN (9012,9013,9014,9015) GROUP BY menu_id;  -- 仅拥有 3046 的角色
