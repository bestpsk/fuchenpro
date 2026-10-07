-- ============================================================
-- 迁移：备货单欠款处理（生成时计算欠款汇总/影响货品数 + 主表处理决策）
-- 方案：.trae/documents/备货单欠款处理计划.md
-- 影响范围：biz_stock_prepare(加3列) + 存量 total_debt_amount 回填
-- 执行方式：php run_migration.php sql_migration_prepare_debt.sql（webman 目录）
-- 回滚：ALTER TABLE biz_stock_prepare DROP 新增列
-- ============================================================

-- 1. 备货主表：欠款汇总金额
SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_prepare' AND COLUMN_NAME = 'total_debt_amount');
SET @ddl = IF(@c = 0,
  'ALTER TABLE biz_stock_prepare ADD COLUMN total_debt_amount DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT ''欠款汇总金额(勾选订单欠款合计)'' AFTER total_actual_quantity',
  'SELECT ''total_debt_amount already exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2. 备货主表：欠款对应货品数
SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_prepare' AND COLUMN_NAME = 'debt_affect_quantity');
SET @ddl = IF(@c = 0,
  'ALTER TABLE biz_stock_prepare ADD COLUMN debt_affect_quantity INT NOT NULL DEFAULT 0 COMMENT ''欠款对应货品数(欠款/订单金额x理论货品总数,取整求和)'' AFTER total_debt_amount',
  'SELECT ''debt_affect_quantity already exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 3. 备货主表：欠款处理决策原因
SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_prepare' AND COLUMN_NAME = 'adjust_reason');
SET @ddl = IF(@c = 0,
  'ALTER TABLE biz_stock_prepare ADD COLUMN adjust_reason VARCHAR(500) DEFAULT NULL COMMENT ''欠款处理决策原因'' AFTER debt_affect_quantity',
  'SELECT ''adjust_reason already exists'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 4. 存量回填：订单备货单欠款汇总（按生成时快照求和）
UPDATE biz_stock_prepare p SET p.total_debt_amount = COALESCE((
  SELECT SUM(po.debt_amount) FROM biz_stock_prepare_order po
  WHERE po.prepare_id = p.prepare_id AND po.debt_amount > 0), 0)
WHERE p.total_debt_amount = 0
  AND EXISTS (SELECT 1 FROM biz_stock_prepare_order po2 WHERE po2.prepare_id = p.prepare_id);
