-- ============================================================
-- 迁移：修正存量操作订单欠款金额（操作订单无欠款概念）
-- 计划：.trae/documents/订单管理五项问题修复计划.md
-- 说明：createOperationOrder 已改为 owed_amount=0（订单级+明细级），
--       本脚本同步修正存量数据；同时修正欠款统计口径（SUM owed_amount）
-- 执行方式：php run_migration.php sql_migration_operation_order_fix.sql（webman 目录）
-- 回滚：UPDATE biz_sales_order SET owed_amount = deal_amount - paid_amount WHERE source_type = '1';
--       UPDATE biz_order_item oi JOIN biz_sales_order so ON oi.order_id = so.order_id
--         SET oi.owed_amount = oi.deal_amount - oi.paid_amount WHERE so.source_type = '1';
-- ============================================================

-- 1. 订单级：操作订单欠款清零
UPDATE biz_sales_order SET owed_amount = 0, update_time = NOW()
WHERE source_type = '1' AND owed_amount <> 0;

-- 2. 明细级：操作订单明细欠款清零
UPDATE biz_order_item oi
  JOIN biz_sales_order so ON oi.order_id = so.order_id
  SET oi.owed_amount = 0
  WHERE so.source_type = '1' AND oi.owed_amount <> 0;

-- 验证：
-- SELECT COUNT(*) FROM biz_sales_order WHERE source_type = '1' AND owed_amount <> 0;  -- 0
-- SELECT COUNT(*) FROM biz_order_item oi JOIN biz_sales_order so ON oi.order_id = so.order_id WHERE so.source_type = '1' AND oi.owed_amount <> 0;  -- 0
