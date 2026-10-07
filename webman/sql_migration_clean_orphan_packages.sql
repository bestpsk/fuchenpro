-- ============================================================
-- 迁移：清理无对应订单的孤儿套餐数据
-- 原因：订单已被删除，但 biz_customer_package 和 biz_package_item 未级联清理，
--       导致销售开单"操作"标签页显示了已不存在的订单生成的套餐品项。
-- 影响范围：biz_package_item、biz_customer_package
-- 执行方式：手动执行
-- 调查结果（2026-08-19）：
--   套餐总数 4，有对应订单的 1，孤儿套餐 3（package_id=1,2,3）
--   孤儿套餐关联品项 16 条，关联操作记录 0 条
-- 回滚：清理前已做备份，可从备份恢复
-- ============================================================

-- 开启事务保护
START TRANSACTION;

-- 1. 删除孤儿套餐关联的品项明细（biz_package_item）
DELETE pi FROM biz_package_item pi
INNER JOIN biz_customer_package p ON pi.package_id = p.package_id
LEFT JOIN biz_sales_order o ON p.order_id = o.order_id
WHERE o.order_id IS NULL;

-- 2. 删除孤儿套餐记录（biz_customer_package）
DELETE p FROM biz_customer_package p
LEFT JOIN biz_sales_order o ON p.order_id = o.order_id
WHERE o.order_id IS NULL;

-- 提交事务
COMMIT;

-- 验证：执行后查询应返回：
-- biz_customer_package 总数 = 1（只剩有订单的套餐）
-- biz_package_item 中孤儿数据 = 0
-- SELECT COUNT(*) FROM biz_customer_package p LEFT JOIN biz_sales_order o ON p.order_id = o.order_id WHERE o.order_id IS NULL;
-- 应返回 0
