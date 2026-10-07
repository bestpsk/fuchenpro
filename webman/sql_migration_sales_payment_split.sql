-- ============================================================
-- 销售开单付款拆分功能数据库迁移
-- 包含：biz_order_item 新增 payment_details JSON 字段 + sys_config 新增允许欠款开关
-- 执行前请确认字段名和配置键名未被占用
-- ============================================================

-- ============================================
-- 一、biz_order_item 表新增付款拆分明细字段
-- ============================================
-- 存储格式：JSON 数组，如 [{"method":"cash","amount":1000},{"method":"card","amount":1000}]
-- 兼容旧数据：字段为 NULL 时表示使用单一 payment_method + paid_amount 逻辑
ALTER TABLE `biz_order_item`
  ADD COLUMN `payment_details` text NULL
  COMMENT '付款拆分明细JSON，如[{"method":"cash","amount":1000},{"method":"card","amount":1000}]'
  AFTER `payment_method`;

-- ============================================
-- 二、sys_config 表新增允许欠款开关
-- ============================================
-- 默认 true（允许欠款），与现有业务逻辑一致
-- 关闭后开单时实付金额必须等于成交金额
INSERT INTO `sys_config` (`config_name`, `config_key`, `config_value`, `config_type`, `remark`, `create_by`, `create_time`)
SELECT '销售开单是否允许欠款', 'biz.sales.allowOwed', 'true', 'Y', '关闭后开单时实付金额必须等于成交金额', 'admin', NOW()
WHERE NOT EXISTS (
  SELECT 1 FROM `sys_config` WHERE `config_key` = 'biz.sales.allowOwed'
);
