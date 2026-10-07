-- ============================================================
-- 迁移：退单方案重构与订单取消重开改造
-- 方案：.trae/documents/退单方案重构与订单取消重开改造方案.md
-- 影响范围：biz_operation_record(加字段)、biz_sales_order(加字段)
-- 执行方式：php run_migration.php sql_migration_refund_rework.sql（webman 目录）
-- 回滚：ALTER TABLE biz_operation_record DROP COLUMN return_order_id;
--       ALTER TABLE biz_sales_order DROP COLUMN based_return_id;
-- ============================================================

-- 1. 操作记录增加退单关联标记（主订单退单生效后快照留痕）
SET @has_return_order_id = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_operation_record' AND COLUMN_NAME = 'return_order_id');
SET @ddl = IF(@has_return_order_id = 0,
  'ALTER TABLE biz_operation_record ADD COLUMN return_order_id BIGINT DEFAULT NULL COMMENT ''退单关联的订单ID（主订单退单生效后标记）''',
  'SELECT ''return_order_id already exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2. 销售订单增加重新开单来源（关联退单ID）
SET @has_based_return_id = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_sales_order' AND COLUMN_NAME = 'based_return_id');
SET @ddl = IF(@has_based_return_id = 0,
  'ALTER TABLE biz_sales_order ADD COLUMN based_return_id BIGINT DEFAULT NULL COMMENT ''重新开单来源退单ID''',
  'SELECT ''based_return_id already exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 验证：
-- SHOW COLUMNS FROM biz_operation_record LIKE 'return_order_id';
-- SHOW COLUMNS FROM biz_sales_order LIKE 'based_return_id';
