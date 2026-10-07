-- ============================================================
-- 迁移：订单退单流程（痕迹拦截 + 退单双审终结）
-- 方案：.trae/documents/订单退单流程与痕迹拦截方案.md
-- 影响范围：biz_order_refund(新表)、biz_order_refund_item(新表)、
--           biz_sales_order(加字段)、sys_menu、sys_role_menu
-- 执行方式：php run_migration.php sql_migration_order_refund.sql（webman 目录）
-- 回滚：DROP TABLE biz_order_refund_item/biz_order_refund;
--       ALTER TABLE biz_sales_order DROP COLUMN refund_status, DROP COLUMN refund_amount;
--       DELETE FROM sys_menu WHERE menu_id IN (3090,3091);
--       DELETE FROM sys_role_menu WHERE menu_id IN (3090,3091);
-- ============================================================

-- 1. 退单记录主表（审计追溯：谁申请/谁审/退多少/为什么）
CREATE TABLE IF NOT EXISTS biz_order_refund (
  refund_id BIGINT NOT NULL AUTO_INCREMENT COMMENT '退单ID',
  order_id BIGINT NOT NULL COMMENT '关联订单ID',
  order_no VARCHAR(64) DEFAULT NULL COMMENT '订单号(冗余)',
  source_type CHAR(1) DEFAULT '0' COMMENT '订单类型:0=开单,1=操作,2=还款(快照)',
  received_amount DECIMAL(12,2) DEFAULT 0 COMMENT '已收金额(换算依据)',
  consumed_amount DECIMAL(12,2) DEFAULT 0 COMMENT '已消耗价值(换算依据)',
  calc_amount DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT '默认换算退款额',
  refund_amount DECIMAL(12,2) NOT NULL COMMENT '实际退款金额(微调后)',
  refund_reason VARCHAR(500) NOT NULL COMMENT '退单原因',
  status CHAR(1) NOT NULL DEFAULT '0' COMMENT '状态:0=申请中,1=企业已审,2=已生效,3=已撤回',
  apply_by VARCHAR(64) DEFAULT NULL COMMENT '申请人',
  apply_time DATETIME DEFAULT NULL COMMENT '申请时间',
  enterprise_audit_by VARCHAR(64) DEFAULT NULL COMMENT '企业审核人',
  enterprise_audit_time DATETIME DEFAULT NULL COMMENT '企业审核时间',
  finance_audit_by VARCHAR(64) DEFAULT NULL COMMENT '财务审核人',
  finance_audit_time DATETIME DEFAULT NULL COMMENT '财务审核时间',
  create_time DATETIME DEFAULT NULL COMMENT '创建时间',
  update_time DATETIME DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (refund_id),
  KEY idx_order_id (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='订单退单记录';

-- 2. 退单换算明细表（申请时的品项消耗快照，换算依据留档）
CREATE TABLE IF NOT EXISTS biz_order_refund_item (
  refund_item_id BIGINT NOT NULL AUTO_INCREMENT COMMENT '明细ID',
  refund_id BIGINT NOT NULL COMMENT '关联退单ID',
  order_item_id BIGINT NOT NULL COMMENT '关联订单品项ID',
  card_item_id BIGINT DEFAULT NULL COMMENT '卡项ID(快照)',
  product_name VARCHAR(255) DEFAULT NULL COMMENT '品项名称(快照)',
  unit_price DECIMAL(12,2) DEFAULT NULL COMMENT '单价(快照)',
  quantity INT DEFAULT 0 COMMENT '购买数量(快照)',
  used_quantity INT DEFAULT 0 COMMENT '已消耗次数(快照)',
  consumed_amount DECIMAL(12,2) DEFAULT 0 COMMENT '已消耗价值(快照)',
  PRIMARY KEY (refund_item_id),
  KEY idx_refund_id (refund_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='订单退单换算明细';

-- 3. 订单表加退单字段（带存在性检查防重复执行报错）
SET @has_refund_status = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_sales_order' AND COLUMN_NAME = 'refund_status');
SET @ddl = IF(@has_refund_status = 0,
  'ALTER TABLE biz_sales_order ADD COLUMN refund_status CHAR(1) DEFAULT ''0'' COMMENT ''退单状态:0=无,1=申请中,2=企业已审,3=已生效''',
  'SELECT ''refund_status already exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_refund_amount = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_sales_order' AND COLUMN_NAME = 'refund_amount');
SET @ddl = IF(@has_refund_amount = 0,
  'ALTER TABLE biz_sales_order ADD COLUMN refund_amount DECIMAL(12,2) DEFAULT NULL COMMENT ''退款金额(生效后)''',
  'SELECT ''refund_amount already exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 4. 菜单按钮（订单管理 2072 下：退单申请 9010 / 退单审核 9011）
--    注意：3090/3091 已被"备份下载/行程导出"占用，不可复用；当前系统 max menu_id=9009
INSERT INTO sys_menu (menu_id, menu_name, parent_id, order_num, path, component, query, route_name, is_frame, is_cache, menu_type, visible, status, client_type, perms, icon, create_by, create_time, update_by, update_time, remark)
SELECT 9010, '退单申请', 2072, 5, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:order:refund', '#', 'admin', NOW(), '', NULL, '订单退单申请'
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 9010);

INSERT INTO sys_menu (menu_id, menu_name, parent_id, order_num, path, component, query, route_name, is_frame, is_cache, menu_type, visible, status, client_type, perms, icon, create_by, create_time, update_by, update_time, remark)
SELECT 9011, '退单审核', 2072, 6, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:order:refundAudit', '#', 'admin', NOW(), '', NULL, '订单退单双审核'
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 9011);

-- 5. 角色授权：沿用拥有"订单取消(3088)"的角色
INSERT INTO sys_role_menu (role_id, menu_id)
SELECT rm.role_id, 9010 FROM sys_role_menu rm WHERE rm.menu_id = 3088
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = rm.role_id AND menu_id = 9010);

INSERT INTO sys_role_menu (role_id, menu_id)
SELECT rm.role_id, 9011 FROM sys_role_menu rm WHERE rm.menu_id = 3088
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = rm.role_id AND menu_id = 9011);

-- 6. 修正：回滚首轮误插的授权（首轮误将 3088 的角色授权到已占用的 3090/3091，
--    基线 fuchen.sql 中 3090/3091 仅授权 role 1，删除 role 2/100 的错误记录）
DELETE FROM sys_role_menu WHERE menu_id IN (3090, 3091) AND role_id IN (2, 100);

-- 验证：
-- SELECT COUNT(*) FROM biz_order_refund;            -- 表存在
-- SHOW COLUMNS FROM biz_sales_order LIKE 'refund_%'; -- 2 个字段
-- SELECT menu_id, menu_name, perms FROM sys_menu WHERE menu_id IN (9010, 9011);
-- SELECT COUNT(*) FROM sys_role_menu WHERE menu_id IN (9010, 9011);  -- 应为 6（3角色×2菜单）
-- SELECT role_id FROM sys_role_menu WHERE menu_id IN (3090, 3091);   -- 应仅剩 role 1
