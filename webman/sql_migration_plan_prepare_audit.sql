-- ============================================================
-- 迁移：方案备货纳入双审流程（草稿可编辑 + 提交审核 + 企业/财务审核 + 出库校验）
-- 方案：.trae/documents/方案备货草稿编辑与双审流程计划.md
-- 说明：备货单级 adjust_reason 列已存在（欠款处理迁移添加），方案备货复用该列
--       记录超配货额度调整原因（单据类型互斥，无冲突）
-- 执行方式：php run_migration.php sql_migration_plan_prepare_audit.sql（webman 目录）
-- ============================================================

-- 1. 更新列注释以覆盖两种语义
ALTER TABLE biz_stock_prepare MODIFY COLUMN adjust_reason VARCHAR(500) DEFAULT NULL COMMENT '调整原因(订单备货:欠款处理决策/方案备货:超配货额度)';

-- 2. 存量回填：方案备货明细 theory/actual 与 quantity 对齐（防止财务审核同步清零）
UPDATE biz_stock_prepare_item i JOIN biz_stock_prepare p ON p.prepare_id = i.prepare_id
SET i.theory_quantity = i.quantity, i.actual_quantity = i.quantity
WHERE p.plan_id IS NOT NULL AND i.theory_quantity = 0;

-- 3. 存量回填：进行中的方案备货置为财务已审('4')，避免在途单被新流程卡住出库
UPDATE biz_stock_prepare SET audit_status = '4'
WHERE plan_id IS NOT NULL AND status IN ('0','1') AND audit_status = '0';
