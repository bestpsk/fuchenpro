-- 销售订单表增加销售人/管理人字段（幂等：列已存在时跳过）
SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_sales_order' AND COLUMN_NAME = 'salesperson_ids');
SET @sql := IF(@exist = 0,
  'ALTER TABLE `biz_sales_order` ADD COLUMN `salesperson_ids` varchar(500) DEFAULT NULL COMMENT ''销售人IDs(逗号分隔)'' AFTER `store_dealer`',
  'SELECT ''salesperson_ids already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_sales_order' AND COLUMN_NAME = 'salesperson_names');
SET @sql := IF(@exist = 0,
  'ALTER TABLE `biz_sales_order` ADD COLUMN `salesperson_names` varchar(500) DEFAULT NULL COMMENT ''销售人姓名(逗号分隔)'' AFTER `salesperson_ids`',
  'SELECT ''salesperson_names already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_sales_order' AND COLUMN_NAME = 'manager_ids');
SET @sql := IF(@exist = 0,
  'ALTER TABLE `biz_sales_order` ADD COLUMN `manager_ids` varchar(500) DEFAULT NULL COMMENT ''管理人IDs(逗号分隔)'' AFTER `salesperson_names`',
  'SELECT ''manager_ids already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_sales_order' AND COLUMN_NAME = 'manager_names');
SET @sql := IF(@exist = 0,
  'ALTER TABLE `biz_sales_order` ADD COLUMN `manager_names` varchar(500) DEFAULT NULL COMMENT ''管理人姓名(逗号分隔)'' AFTER `manager_ids`',
  'SELECT ''manager_names already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
