-- ============================================================
-- 迁移：删除只写不读的冗余字段（退单方案核查清理）
-- 计划：.trae/documents/退单方案进度核查与数据库冗余字段清理计划.md
-- 影响范围：biz_sales_order(删2列)、biz_order_refund(删2列)、biz_repayment_record(删1列)
-- 执行方式：php run_migration.php sql_migration_drop_redundant_fields.sql（webman 目录）
-- 回滚：ALTER TABLE biz_sales_order ADD COLUMN payment_method VARCHAR(50) DEFAULT 'cash' COMMENT '付款方式',
--              ADD COLUMN operation_batch_id VARCHAR(32) DEFAULT NULL COMMENT '操作批次ID（来源为操作时关联）';
--       ALTER TABLE biz_order_refund ADD COLUMN order_no VARCHAR(64) DEFAULT NULL COMMENT '订单号(冗余)',
--              ADD COLUMN source_type CHAR(1) DEFAULT '0' COMMENT '订单类型:0=开单,1=操作,2=还款(快照)';
--       ALTER TABLE biz_repayment_record ADD COLUMN repayment_order_no VARCHAR(50) DEFAULT NULL COMMENT '还款订单编号';
-- ============================================================
-- 冗余依据（全库 grep 确认只写不读）：
--   biz_sales_order.payment_method    写于 insertOrder/updateOrder 派生；统计走 biz_order_item_payment，展示用品项级
--   biz_sales_order.operation_batch_id 写于操作订单创建；反向关联走 operation_record.order_id
--   biz_order_refund.order_no          写于 applyRefund 快照；前端取 order.orderNo
--   biz_order_refund.source_type       写于 applyRefund 快照；重构后退单仅限开单，恒为 '0'
--   biz_repayment_record.repayment_order_no 写于 insertRepayment；关联走 repayment_order_id

-- 1. biz_sales_order 删除 payment_method
SET @has_col = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_sales_order' AND COLUMN_NAME = 'payment_method');
SET @ddl = IF(@has_col = 1,
  'ALTER TABLE biz_sales_order DROP COLUMN payment_method',
  'SELECT ''biz_sales_order.payment_method not exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2. biz_sales_order 删除 operation_batch_id
SET @has_col = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_sales_order' AND COLUMN_NAME = 'operation_batch_id');
SET @ddl = IF(@has_col = 1,
  'ALTER TABLE biz_sales_order DROP COLUMN operation_batch_id',
  'SELECT ''biz_sales_order.operation_batch_id not exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 3. biz_order_refund 删除 order_no
SET @has_col = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_order_refund' AND COLUMN_NAME = 'order_no');
SET @ddl = IF(@has_col = 1,
  'ALTER TABLE biz_order_refund DROP COLUMN order_no',
  'SELECT ''biz_order_refund.order_no not exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 4. biz_order_refund 删除 source_type
SET @has_col = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_order_refund' AND COLUMN_NAME = 'source_type');
SET @ddl = IF(@has_col = 1,
  'ALTER TABLE biz_order_refund DROP COLUMN source_type',
  'SELECT ''biz_order_refund.source_type not exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 5. biz_repayment_record 删除 repayment_order_no
SET @has_col = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_repayment_record' AND COLUMN_NAME = 'repayment_order_no');
SET @ddl = IF(@has_col = 1,
  'ALTER TABLE biz_repayment_record DROP COLUMN repayment_order_no',
  'SELECT ''biz_repayment_record.repayment_order_no not exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 验证：
-- SHOW COLUMNS FROM biz_sales_order LIKE 'payment_method';         -- 空
-- SHOW COLUMNS FROM biz_sales_order LIKE 'operation_batch_id';     -- 空
-- SHOW COLUMNS FROM biz_order_refund LIKE 'order_no';              -- 空
-- SHOW COLUMNS FROM biz_order_refund LIKE 'source_type';           -- 空
-- SHOW COLUMNS FROM biz_repayment_record LIKE 'repayment_order_no'; -- 空
