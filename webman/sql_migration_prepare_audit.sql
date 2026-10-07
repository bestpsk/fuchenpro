-- ============================================================
-- 迁移：备货单模块重构（双审流程：企业审核+财务审核）
-- 方案：.trae/documents/备货单模块重构与报表异常修复计划.md
-- 影响范围：biz_stock_prepare(加字段)、biz_stock_prepare_item(加字段)、
--           biz_stock_prepare_order(加字段)、biz_sales_order(加字段)、
--           sys_dict_type、sys_dict_data、sys_menu、sys_role_menu
-- 执行方式：php run_migration.php sql_migration_prepare_audit.sql（webman 目录）
-- 回滚：ALTER TABLE 各表 DROP 新增列；DELETE 字典/菜单数据
-- ============================================================

-- 1. 备货主表：双审状态机字段（带存在性检查防重复执行报错）
SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_prepare' AND COLUMN_NAME = 'audit_status');
SET @ddl = IF(@c = 0,
  'ALTER TABLE biz_stock_prepare ADD COLUMN audit_status CHAR(1) NOT NULL DEFAULT ''0'' COMMENT ''审核状态(订单备货):0草稿,1待企业审,2企业已审,3待财务审,4财务已审'' AFTER status',
  'SELECT ''audit_status already exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_prepare' AND COLUMN_NAME = 'enterprise_approver_id');
SET @ddl = IF(@c = 0,
  'ALTER TABLE biz_stock_prepare ADD COLUMN enterprise_approver_id BIGINT DEFAULT NULL COMMENT ''企业审核人ID''',
  'SELECT ''enterprise_approver_id already exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_prepare' AND COLUMN_NAME = 'enterprise_approved_at');
SET @ddl = IF(@c = 0,
  'ALTER TABLE biz_stock_prepare ADD COLUMN enterprise_approved_at DATETIME DEFAULT NULL COMMENT ''企业审核时间''',
  'SELECT ''enterprise_approved_at already exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_prepare' AND COLUMN_NAME = 'enterprise_reject_reason');
SET @ddl = IF(@c = 0,
  'ALTER TABLE biz_stock_prepare ADD COLUMN enterprise_reject_reason VARCHAR(500) DEFAULT NULL COMMENT ''企业审核驳回原因''',
  'SELECT ''enterprise_reject_reason already exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_prepare' AND COLUMN_NAME = 'finance_approver_id');
SET @ddl = IF(@c = 0,
  'ALTER TABLE biz_stock_prepare ADD COLUMN finance_approver_id BIGINT DEFAULT NULL COMMENT ''财务审核人ID''',
  'SELECT ''finance_approver_id already exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_prepare' AND COLUMN_NAME = 'finance_approved_at');
SET @ddl = IF(@c = 0,
  'ALTER TABLE biz_stock_prepare ADD COLUMN finance_approved_at DATETIME DEFAULT NULL COMMENT ''财务审核时间''',
  'SELECT ''finance_approved_at already exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_prepare' AND COLUMN_NAME = 'finance_reject_reason');
SET @ddl = IF(@c = 0,
  'ALTER TABLE biz_stock_prepare ADD COLUMN finance_reject_reason VARCHAR(500) DEFAULT NULL COMMENT ''财务审核驳回原因''',
  'SELECT ''finance_reject_reason already exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_prepare' AND COLUMN_NAME = 'store_count');
SET @ddl = IF(@c = 0,
  'ALTER TABLE biz_stock_prepare ADD COLUMN store_count INT NOT NULL DEFAULT 0 COMMENT ''涉及门店数''',
  'SELECT ''store_count already exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_prepare' AND COLUMN_NAME = 'order_count');
SET @ddl = IF(@c = 0,
  'ALTER TABLE biz_stock_prepare ADD COLUMN order_count INT NOT NULL DEFAULT 0 COMMENT ''涉及订单数''',
  'SELECT ''order_count already exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_prepare' AND COLUMN_NAME = 'total_actual_quantity');
SET @ddl = IF(@c = 0,
  'ALTER TABLE biz_stock_prepare ADD COLUMN total_actual_quantity INT NOT NULL DEFAULT 0 COMMENT ''实际发货总数量''',
  'SELECT ''total_actual_quantity already exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c = (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_prepare' AND INDEX_NAME = 'idx_audit_status');
SET @ddl = IF(@c = 0,
  'ALTER TABLE biz_stock_prepare ADD INDEX idx_audit_status (audit_status)',
  'SELECT ''idx_audit_status already exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2. 备货货品明细表：理论/实际数量 + 调整原因
SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_prepare_item' AND COLUMN_NAME = 'theory_quantity');
SET @ddl = IF(@c = 0,
  'ALTER TABLE biz_stock_prepare_item ADD COLUMN theory_quantity INT NOT NULL DEFAULT 0 COMMENT ''理论数量(订单带出只读)''',
  'SELECT ''theory_quantity already exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_prepare_item' AND COLUMN_NAME = 'actual_quantity');
SET @ddl = IF(@c = 0,
  'ALTER TABLE biz_stock_prepare_item ADD COLUMN actual_quantity INT NOT NULL DEFAULT 0 COMMENT ''实际发货数量(可编辑)''',
  'SELECT ''actual_quantity already exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_prepare_item' AND COLUMN_NAME = 'adjust_reason');
SET @ddl = IF(@c = 0,
  'ALTER TABLE biz_stock_prepare_item ADD COLUMN adjust_reason VARCHAR(500) DEFAULT NULL COMMENT ''调整原因''',
  'SELECT ''adjust_reason already exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 存量明细回填：理论=实际=原数量
UPDATE biz_stock_prepare_item SET theory_quantity = quantity, actual_quantity = quantity WHERE theory_quantity = 0;

-- 3. 备货订单关联表：订单金额构成快照
SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_prepare_order' AND COLUMN_NAME = 'package_name');
SET @ddl = IF(@c = 0,
  'ALTER TABLE biz_stock_prepare_order ADD COLUMN package_name VARCHAR(200) DEFAULT NULL COMMENT ''套餐名称''',
  'SELECT ''package_name already exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_prepare_order' AND COLUMN_NAME = 'order_amount');
SET @ddl = IF(@c = 0,
  'ALTER TABLE biz_stock_prepare_order ADD COLUMN order_amount DECIMAL(12,2) DEFAULT 0 COMMENT ''订单金额''',
  'SELECT ''order_amount already exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_prepare_order' AND COLUMN_NAME = 'cash_amount');
SET @ddl = IF(@c = 0,
  'ALTER TABLE biz_stock_prepare_order ADD COLUMN cash_amount DECIMAL(12,2) DEFAULT 0 COMMENT ''现金(首付现金+已审核还款)''',
  'SELECT ''cash_amount already exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_prepare_order' AND COLUMN_NAME = 'consumed_amount');
SET @ddl = IF(@c = 0,
  'ALTER TABLE biz_stock_prepare_order ADD COLUMN consumed_amount DECIMAL(12,2) DEFAULT 0 COMMENT ''消耗(已消耗次数x单价)''',
  'SELECT ''consumed_amount already exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_prepare_order' AND COLUMN_NAME = 'debt_amount');
SET @ddl = IF(@c = 0,
  'ALTER TABLE biz_stock_prepare_order ADD COLUMN debt_amount DECIMAL(12,2) DEFAULT 0 COMMENT ''欠款''',
  'SELECT ''debt_amount already exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_prepare_order' AND COLUMN_NAME = 'gift_amount');
SET @ddl = IF(@c = 0,
  'ALTER TABLE biz_stock_prepare_order ADD COLUMN gift_amount DECIMAL(12,2) DEFAULT 0 COMMENT ''赠送金额''',
  'SELECT ''gift_amount already exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_prepare_order' AND COLUMN_NAME = 'order_status_snapshot');
SET @ddl = IF(@c = 0,
  'ALTER TABLE biz_stock_prepare_order ADD COLUMN order_status_snapshot CHAR(1) DEFAULT ''0'' COMMENT ''订单状态快照(5=已退单)''',
  'SELECT ''order_status_snapshot already exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 4. 订单表：备货状态字段
SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_sales_order' AND COLUMN_NAME = 'prep_status');
SET @ddl = IF(@c = 0,
  'ALTER TABLE biz_sales_order ADD COLUMN prep_status CHAR(1) NOT NULL DEFAULT ''0'' COMMENT ''备货状态:0未备货,1备货中,2已出库'' AFTER refund_status',
  'SELECT ''prep_status already exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c = (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_sales_order' AND INDEX_NAME = 'idx_prep_status');
SET @ddl = IF(@c = 0,
  'ALTER TABLE biz_sales_order ADD INDEX idx_prep_status (prep_status)',
  'SELECT ''idx_prep_status already exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 5. 存量数据回填：已关联未取消备货单的订单 prep_status
UPDATE biz_sales_order o JOIN biz_stock_prepare_order po ON po.order_id = o.order_id
  JOIN biz_stock_prepare p ON p.prepare_id = po.prepare_id
  SET o.prep_status = IF(p.status = '2', '2', '1')
  WHERE p.status != '3';

-- 6. 新字典：备货审核状态 biz_prepare_audit_status
INSERT INTO sys_dict_type (dict_name, dict_type, status, create_by, create_time, remark)
SELECT '备货审核状态', 'biz_prepare_audit_status', '0', 'admin', NOW(), '订单备货双审流程状态'
WHERE NOT EXISTS (SELECT 1 FROM sys_dict_type WHERE dict_type = 'biz_prepare_audit_status');

INSERT INTO sys_dict_data (dict_sort, dict_label, dict_value, dict_type, list_class, is_default, status, create_by, create_time)
SELECT 1, '草稿', '0', 'biz_prepare_audit_status', 'info', 'Y', '0', 'admin', NOW()
WHERE NOT EXISTS (SELECT 1 FROM sys_dict_data WHERE dict_type = 'biz_prepare_audit_status' AND dict_value = '0');

INSERT INTO sys_dict_data (dict_sort, dict_label, dict_value, dict_type, list_class, is_default, status, create_by, create_time)
SELECT 2, '待企业审核', '1', 'biz_prepare_audit_status', 'warning', 'N', '0', 'admin', NOW()
WHERE NOT EXISTS (SELECT 1 FROM sys_dict_data WHERE dict_type = 'biz_prepare_audit_status' AND dict_value = '1');

INSERT INTO sys_dict_data (dict_sort, dict_label, dict_value, dict_type, list_class, is_default, status, create_by, create_time)
SELECT 3, '企业已审核', '2', 'biz_prepare_audit_status', 'primary', 'N', '0', 'admin', NOW()
WHERE NOT EXISTS (SELECT 1 FROM sys_dict_data WHERE dict_type = 'biz_prepare_audit_status' AND dict_value = '2');

INSERT INTO sys_dict_data (dict_sort, dict_label, dict_value, dict_type, list_class, is_default, status, create_by, create_time)
SELECT 4, '待财务审核', '3', 'biz_prepare_audit_status', 'warning', 'N', '0', 'admin', NOW()
WHERE NOT EXISTS (SELECT 1 FROM sys_dict_data WHERE dict_type = 'biz_prepare_audit_status' AND dict_value = '3');

INSERT INTO sys_dict_data (dict_sort, dict_label, dict_value, dict_type, list_class, is_default, status, create_by, create_time)
SELECT 5, '财务已审核', '4', 'biz_prepare_audit_status', 'success', 'N', '0', 'admin', NOW()
WHERE NOT EXISTS (SELECT 1 FROM sys_dict_data WHERE dict_type = 'biz_prepare_audit_status' AND dict_value = '4');

-- 7. 菜单按钮（企业备货 3044 下；max menu_id=9011，从 9012 开始）
INSERT INTO sys_menu (menu_id, menu_name, parent_id, order_num, path, component, query, route_name, is_frame, is_cache, menu_type, visible, status, client_type, perms, icon, create_by, create_time, update_by, update_time, remark)
SELECT 9012, '生成备货单', 3044, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:stockPrepare:generate', '#', 'admin', NOW(), '', NULL, '批量勾选订单生成备货单'
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 9012);

INSERT INTO sys_menu (menu_id, menu_name, parent_id, order_num, path, component, query, route_name, is_frame, is_cache, menu_type, visible, status, client_type, perms, icon, create_by, create_time, update_by, update_time, remark)
SELECT 9013, '编辑备货', 3044, 4, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:stockPrepare:edit', '#', 'admin', NOW(), '', NULL, '草稿状态编辑货品数量与关联订单'
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 9013);

INSERT INTO sys_menu (menu_id, menu_name, parent_id, order_num, path, component, query, route_name, is_frame, is_cache, menu_type, visible, status, client_type, perms, icon, create_by, create_time, update_by, update_time, remark)
SELECT 9014, '备货企业审核', 3044, 5, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:stockPrepare:enterpriseAudit', '#', 'admin', NOW(), '', NULL, '备货单企业审核通过/驳回'
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 9014);

INSERT INTO sys_menu (menu_id, menu_name, parent_id, order_num, path, component, query, route_name, is_frame, is_cache, menu_type, visible, status, client_type, perms, icon, create_by, create_time, update_by, update_time, remark)
SELECT 9015, '备货财务审核', 3044, 6, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:stockPrepare:financeAudit', '#', 'admin', NOW(), '', NULL, '备货单财务审核通过/驳回'
WHERE NOT EXISTS (SELECT 1 FROM sys_menu WHERE menu_id = 9015);

-- 8. 角色授权：沿用拥有"备货出库(3046)"的角色
INSERT INTO sys_role_menu (role_id, menu_id)
SELECT rm.role_id, 9012 FROM sys_role_menu rm WHERE rm.menu_id = 3046
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = rm.role_id AND menu_id = 9012);

INSERT INTO sys_role_menu (role_id, menu_id)
SELECT rm.role_id, 9013 FROM sys_role_menu rm WHERE rm.menu_id = 3046
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = rm.role_id AND menu_id = 9013);

INSERT INTO sys_role_menu (role_id, menu_id)
SELECT rm.role_id, 9014 FROM sys_role_menu rm WHERE rm.menu_id = 3046
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = rm.role_id AND menu_id = 9014);

INSERT INTO sys_role_menu (role_id, menu_id)
SELECT rm.role_id, 9015 FROM sys_role_menu rm WHERE rm.menu_id = 3046
  AND NOT EXISTS (SELECT 1 FROM sys_role_menu WHERE role_id = rm.role_id AND menu_id = 9015);
