-- =====================================================================
-- 老师下店操作货品与方案业务闭环 —— 数据库变更脚本（阶段一/二）
-- 执行日期：2026-12-26
-- 说明：
--   1. 卡项新增服务类型（1店家服务-发货 / 2下店操作-老师下店）
--   2. 方案新增操作消耗累计（企业余存 = 配赠 - 发货消耗 - 操作消耗）
--   3. 操作记录/销售订单(操作订单)新增关联方案ID
--   4. 出库类型字典新增「服务出库」（老师/销售带货下店，无发货收货流转）
--   5. 出库单/明细新增核销状态（服务出库明细核销，一期手动）
-- 本脚本可重复执行（幂等），不会重复添加字段/字典。
-- =====================================================================

-- 1. 卡项服务类型
SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_card_item' AND COLUMN_NAME = 'service_type');
SET @sql := IF(@exist = 0,
    "ALTER TABLE `biz_card_item` ADD COLUMN `service_type` char(1) NOT NULL DEFAULT '1' COMMENT '服务类型(1店家服务 2下店操作)' AFTER `category`",
    "SELECT 'biz_card_item.service_type 已存在，跳过'");
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2. 方案操作消耗累计
SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_plan' AND COLUMN_NAME = 'operation_consumed_amount');
SET @sql := IF(@exist = 0,
    "ALTER TABLE `biz_plan` ADD COLUMN `operation_consumed_amount` decimal(12,2) NOT NULL DEFAULT '0.00' COMMENT '操作消耗累计(下店操作订单双审通过后扣减)' AFTER `shipped_amount`",
    "SELECT 'biz_plan.operation_consumed_amount 已存在，跳过'");
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 3a. 操作记录关联方案
SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_operation_record' AND COLUMN_NAME = 'plan_id');
SET @sql := IF(@exist = 0,
    "ALTER TABLE `biz_operation_record` ADD COLUMN `plan_id` bigint(20) DEFAULT NULL COMMENT '关联方案ID(操作消耗扣减企业余存归属)' AFTER `order_id`, ADD KEY `idx_plan_id` (`plan_id`)",
    "SELECT 'biz_operation_record.plan_id 已存在，跳过'");
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 3b. 销售订单(操作订单)关联方案
SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_sales_order' AND COLUMN_NAME = 'plan_id');
SET @sql := IF(@exist = 0,
    "ALTER TABLE `biz_sales_order` ADD COLUMN `plan_id` bigint(20) DEFAULT NULL COMMENT '关联方案ID(source_type=1操作订单扣减企业余存归属)' AFTER `store_id`",
    "SELECT 'biz_sales_order.plan_id 已存在，跳过'");
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 4. 出库类型字典新增「服务出库」
INSERT INTO `sys_dict_data`
    (`dict_sort`, `dict_label`, `dict_value`, `dict_type`, `css_class`, `list_class`, `is_default`, `status`, `create_by`, `create_time`, `update_by`, `update_time`, `remark`)
SELECT 5, '服务出库', '5', 'biz_stock_out_type', '', 'info', 'N', '0', 'admin', NOW(), '', NULL, '服务出库（老师/销售带货下店，出库给销售，出库确认即完成，无发货收货流转）'
WHERE NOT EXISTS (SELECT 1 FROM `sys_dict_data` WHERE `dict_type` = 'biz_stock_out_type' AND `dict_value` = '5');

-- 5a. 出库明细核销字段
SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_out_item' AND COLUMN_NAME = 'writeoff_quantity');
SET @sql := IF(@exist = 0,
    "ALTER TABLE `biz_stock_out_item` ADD COLUMN `writeoff_quantity` int(11) NOT NULL DEFAULT '0' COMMENT '已核销数量(服务出库用)' AFTER `quantity`, ADD COLUMN `writeoff_time` datetime DEFAULT NULL COMMENT '核销时间', ADD COLUMN `writeoff_by` varchar(64) DEFAULT NULL COMMENT '核销人'",
    "SELECT 'biz_stock_out_item.writeoff_quantity 已存在，跳过'");
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 5b. 出库单核销状态
SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_out' AND COLUMN_NAME = 'writeoff_status');
SET @sql := IF(@exist = 0,
    "ALTER TABLE `biz_stock_out` ADD COLUMN `writeoff_status` char(1) NOT NULL DEFAULT '0' COMMENT '核销状态(0未核销 1部分核销 2已核销，服务出库用)' AFTER `ship_status`",
    "SELECT 'biz_stock_out.writeoff_status 已存在，跳过'");
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
