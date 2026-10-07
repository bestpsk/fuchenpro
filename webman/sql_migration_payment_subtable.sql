-- ============================================================
-- 销售开单付款拆分：数据库规范化改造（新增子表）
-- 包含：建表 + 数据迁移（JSON 解析 + 旧数据兜底）
-- ============================================================

-- ============================================
-- 一、新建 biz_order_item_payment 子表
-- ============================================
CREATE TABLE IF NOT EXISTS `biz_order_item_payment` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `item_id` bigint NOT NULL COMMENT '订单明细ID',
  `method` varchar(20) NOT NULL COMMENT '付款方式: cash/card/gift',
  `amount` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT '该方式实付金额',
  `create_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_item_id` (`item_id`),
  KEY `idx_method` (`method`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='订单明细付款方式拆分表';

-- ============================================
-- 二、数据迁移：有 payment_details JSON 的记录
-- ============================================
-- 从 JSON 解析每条付款方式写入子表
INSERT INTO `biz_order_item_payment` (`item_id`, `method`, `amount`, `create_time`)
SELECT i.item_id, jt.method, jt.amount, NOW()
FROM `biz_order_item` i
JOIN JSON_TABLE(i.payment_details, '$[*]' COLUMNS (
  method VARCHAR(20) PATH '$.method',
  amount DECIMAL(10,2) PATH '$.amount'
)) jt ON 1=1
WHERE i.payment_details IS NOT NULL
  AND i.payment_details != ''
  AND JSON_VALID(i.payment_details);

-- ============================================
-- 三、数据迁移：无 payment_details 的旧记录
-- ============================================
-- 用 payment_method + paid_amount 兜底写入子表
INSERT INTO `biz_order_item_payment` (`item_id`, `method`, `amount`, `create_time`)
SELECT i.item_id, i.payment_method,
  CASE WHEN i.payment_method = 'gift' THEN 0 ELSE COALESCE(i.paid_amount, 0) END,
  NOW()
FROM `biz_order_item` i
WHERE (i.payment_details IS NULL OR i.payment_details = '')
  AND i.payment_method IS NOT NULL
  AND i.payment_method != '';
