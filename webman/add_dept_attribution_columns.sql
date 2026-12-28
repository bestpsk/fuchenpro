-- 部门/销售人/管理人归属字段迁移（幂等：列已存在时跳过，回填只更新空值行，可安全重跑）
-- 依据：.trae/documents/部门销售人管理人联动优化规划.md 第三节

-- ============ biz_sales_order：补 dept_id/dept_name ============
SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_sales_order' AND COLUMN_NAME = 'dept_id');
SET @sql := IF(@exist = 0,
  'ALTER TABLE `biz_sales_order` ADD COLUMN `dept_id` bigint(20) DEFAULT NULL COMMENT ''所属部门ID'' AFTER `manager_names`',
  'SELECT ''biz_sales_order.dept_id already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_sales_order' AND COLUMN_NAME = 'dept_name');
SET @sql := IF(@exist = 0,
  'ALTER TABLE `biz_sales_order` ADD COLUMN `dept_name` varchar(64) DEFAULT NULL COMMENT ''所属部门名称'' AFTER `dept_id`',
  'SELECT ''biz_sales_order.dept_name already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============ biz_operation_record：补归属六字段 ============
SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_operation_record' AND COLUMN_NAME = 'dept_id');
SET @sql := IF(@exist = 0,
  'ALTER TABLE `biz_operation_record` ADD COLUMN `dept_id` bigint(20) DEFAULT NULL COMMENT ''所属部门ID'' AFTER `operator_user_name`',
  'SELECT ''biz_operation_record.dept_id already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_operation_record' AND COLUMN_NAME = 'dept_name');
SET @sql := IF(@exist = 0,
  'ALTER TABLE `biz_operation_record` ADD COLUMN `dept_name` varchar(64) DEFAULT NULL COMMENT ''所属部门名称'' AFTER `dept_id`',
  'SELECT ''biz_operation_record.dept_name already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_operation_record' AND COLUMN_NAME = 'salesperson_ids');
SET @sql := IF(@exist = 0,
  'ALTER TABLE `biz_operation_record` ADD COLUMN `salesperson_ids` varchar(500) DEFAULT NULL COMMENT ''销售人IDs(逗号分隔)'' AFTER `dept_name`',
  'SELECT ''biz_operation_record.salesperson_ids already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_operation_record' AND COLUMN_NAME = 'salesperson_names');
SET @sql := IF(@exist = 0,
  'ALTER TABLE `biz_operation_record` ADD COLUMN `salesperson_names` varchar(500) DEFAULT NULL COMMENT ''销售人姓名(逗号分隔)'' AFTER `salesperson_ids`',
  'SELECT ''biz_operation_record.salesperson_names already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_operation_record' AND COLUMN_NAME = 'manager_ids');
SET @sql := IF(@exist = 0,
  'ALTER TABLE `biz_operation_record` ADD COLUMN `manager_ids` varchar(500) DEFAULT NULL COMMENT ''管理人IDs(逗号分隔)'' AFTER `salesperson_names`',
  'SELECT ''biz_operation_record.manager_ids already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_operation_record' AND COLUMN_NAME = 'manager_names');
SET @sql := IF(@exist = 0,
  'ALTER TABLE `biz_operation_record` ADD COLUMN `manager_names` varchar(500) DEFAULT NULL COMMENT ''管理人姓名(逗号分隔)'' AFTER `manager_ids`',
  'SELECT ''biz_operation_record.manager_names already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============ biz_repayment_record：补归属六字段 ============
SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_repayment_record' AND COLUMN_NAME = 'dept_id');
SET @sql := IF(@exist = 0,
  'ALTER TABLE `biz_repayment_record` ADD COLUMN `dept_id` bigint(20) DEFAULT NULL COMMENT ''所属部门ID'' AFTER `creator_user_name`',
  'SELECT ''biz_repayment_record.dept_id already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_repayment_record' AND COLUMN_NAME = 'dept_name');
SET @sql := IF(@exist = 0,
  'ALTER TABLE `biz_repayment_record` ADD COLUMN `dept_name` varchar(64) DEFAULT NULL COMMENT ''所属部门名称'' AFTER `dept_id`',
  'SELECT ''biz_repayment_record.dept_name already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_repayment_record' AND COLUMN_NAME = 'salesperson_ids');
SET @sql := IF(@exist = 0,
  'ALTER TABLE `biz_repayment_record` ADD COLUMN `salesperson_ids` varchar(500) DEFAULT NULL COMMENT ''销售人IDs(逗号分隔)'' AFTER `dept_name`',
  'SELECT ''biz_repayment_record.salesperson_ids already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_repayment_record' AND COLUMN_NAME = 'salesperson_names');
SET @sql := IF(@exist = 0,
  'ALTER TABLE `biz_repayment_record` ADD COLUMN `salesperson_names` varchar(500) DEFAULT NULL COMMENT ''销售人姓名(逗号分隔)'' AFTER `salesperson_ids`',
  'SELECT ''biz_repayment_record.salesperson_names already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_repayment_record' AND COLUMN_NAME = 'manager_ids');
SET @sql := IF(@exist = 0,
  'ALTER TABLE `biz_repayment_record` ADD COLUMN `manager_ids` varchar(500) DEFAULT NULL COMMENT ''管理人IDs(逗号分隔)'' AFTER `salesperson_names`',
  'SELECT ''biz_repayment_record.manager_ids already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_repayment_record' AND COLUMN_NAME = 'manager_names');
SET @sql := IF(@exist = 0,
  'ALTER TABLE `biz_repayment_record` ADD COLUMN `manager_names` varchar(500) DEFAULT NULL COMMENT ''管理人姓名(逗号分隔)'' AFTER `manager_ids`',
  'SELECT ''biz_repayment_record.manager_names already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============ 存量数据一次性回填（幂等：只更新空值行） ============
-- biz_sales_order：销售人空 ← 开单人；部门空 ← 开单人部门
UPDATE `biz_sales_order`
SET `salesperson_ids` = CAST(`creator_user_id` AS CHAR),
    `salesperson_names` = `creator_user_name`
WHERE (`salesperson_ids` IS NULL OR `salesperson_ids` = '')
  AND `creator_user_id` IS NOT NULL AND `creator_user_id` > 0;

UPDATE `biz_sales_order` o
JOIN `sys_user` u ON u.`user_id` = o.`creator_user_id`
JOIN `sys_dept` d ON d.`dept_id` = u.`dept_id`
SET o.`dept_id` = u.`dept_id`, o.`dept_name` = d.`dept_name`
WHERE o.`dept_id` IS NULL;

UPDATE `biz_sales_order` SET `dept_id` = 0, `dept_name` = '未知部门' WHERE `dept_id` IS NULL;

-- biz_operation_record：销售人空 ← 操作人；部门空 ← 操作人部门
UPDATE `biz_operation_record`
SET `salesperson_ids` = CAST(`operator_user_id` AS CHAR),
    `salesperson_names` = `operator_user_name`
WHERE (`salesperson_ids` IS NULL OR `salesperson_ids` = '')
  AND `operator_user_id` IS NOT NULL AND `operator_user_id` > 0;

UPDATE `biz_operation_record` r
JOIN `sys_user` u ON u.`user_id` = r.`operator_user_id`
JOIN `sys_dept` d ON d.`dept_id` = u.`dept_id`
SET r.`dept_id` = u.`dept_id`, r.`dept_name` = d.`dept_name`
WHERE r.`dept_id` IS NULL;

UPDATE `biz_operation_record` SET `dept_id` = 0, `dept_name` = '未知部门' WHERE `dept_id` IS NULL;

-- biz_repayment_record：销售人空 ← 创建人；部门空 ← 创建人部门
UPDATE `biz_repayment_record`
SET `salesperson_ids` = CAST(`creator_user_id` AS CHAR),
    `salesperson_names` = `creator_user_name`
WHERE (`salesperson_ids` IS NULL OR `salesperson_ids` = '')
  AND `creator_user_id` IS NOT NULL AND `creator_user_id` > 0;

UPDATE `biz_repayment_record` r
JOIN `sys_user` u ON u.`user_id` = r.`creator_user_id`
JOIN `sys_dept` d ON d.`dept_id` = u.`dept_id`
SET r.`dept_id` = u.`dept_id`, r.`dept_name` = d.`dept_name`
WHERE r.`dept_id` IS NULL;

UPDATE `biz_repayment_record` SET `dept_id` = 0, `dept_name` = '未知部门' WHERE `dept_id` IS NULL;
