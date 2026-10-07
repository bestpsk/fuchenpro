-- ============================================================
-- 迁移：上线前清理测试交易数据（保留基础数据与系统配置）
-- 方案：.trae/documents/上线前测试数据清理与销售开单阻断bug修复计划.md
-- 影响范围：21 张交易表 TRUNCATE（订单/明细/付款/套餐/操作/还款/备货/方案/档案/出入库/盘点/库存）
-- 保留：企业/门店/客户/卡项/货品/仓库/sys_*/goal/visit/schedule
-- 执行方式：先 mysqldump 全库备份！然后 php run_migration.php sql_migration_cleanup_test_data.sql（webman 目录）
-- 注意：TRUNCATE 会同时重置 AUTO_INCREMENT 为 1；操作/档案图片文件不清理
-- （本脚本不含 SELECT：run_migration 的 PDO 非缓冲模式，未 fetch 的 SELECT 会阻塞后续语句）
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

-- 1. 订单及明细（含还款单/操作单，均在 biz_sales_order）
TRUNCATE TABLE biz_order_item_payment;
TRUNCATE TABLE biz_order_item;
TRUNCATE TABLE biz_sales_order;

-- 2. 开卡（客户套餐）及品项
TRUNCATE TABLE biz_package_item;
TRUNCATE TABLE biz_customer_package;

-- 3. 操作记录 / 还款记录 / 客户档案
TRUNCATE TABLE biz_operation_record;
TRUNCATE TABLE biz_repayment_record;
TRUNCATE TABLE biz_customer_archive;

-- 4. 备货 + 方案
TRUNCATE TABLE biz_stock_prepare_item;
TRUNCATE TABLE biz_stock_prepare_order;
TRUNCATE TABLE biz_stock_prepare;
TRUNCATE TABLE biz_plan_item;
TRUNCATE TABLE biz_plan;

-- 5. 出库 / 入库 / 盘点 / 库存
TRUNCATE TABLE biz_stock_out_item;
TRUNCATE TABLE biz_stock_out;
TRUNCATE TABLE biz_stock_in_item;
TRUNCATE TABLE biz_stock_in;
TRUNCATE TABLE biz_stock_check_item;
TRUNCATE TABLE biz_stock_check;
TRUNCATE TABLE biz_inventory;

SET FOREIGN_KEY_CHECKS = 1;
