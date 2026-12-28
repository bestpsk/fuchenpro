-- 方案类型与订单方案业务重构迁移
-- 1) 方案类型：1=预付方案（存量默认） 2=订单方案
ALTER TABLE `biz_plan`
  ADD COLUMN `plan_type` char(1) NOT NULL DEFAULT '1' COMMENT '方案类型(1预付方案 2订单方案)' AFTER `plan_name`;

-- 2) 订单方案-订单关联表（uk_order_id 保证一个订单只能进一个方案）
CREATE TABLE `biz_plan_order` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `plan_id` bigint(20) NOT NULL COMMENT '方案ID',
  `plan_no` varchar(30) DEFAULT NULL COMMENT '方案编号',
  `order_id` bigint(20) NOT NULL COMMENT '订单ID',
  `order_no` varchar(30) DEFAULT NULL COMMENT '订单编号',
  `customer_id` bigint(20) DEFAULT NULL COMMENT '客户ID',
  `customer_name` varchar(50) DEFAULT NULL COMMENT '客户姓名',
  `store_id` bigint(20) DEFAULT NULL COMMENT '门店ID',
  `store_name` varchar(100) DEFAULT NULL COMMENT '门店名称',
  `package_name` varchar(200) DEFAULT NULL COMMENT '套餐名称',
  `order_amount` decimal(12,2) DEFAULT '0.00' COMMENT '订单成交金额快照',
  `paid_amount` decimal(12,2) DEFAULT '0.00' COMMENT '实付金额快照',
  `owed_amount` decimal(12,2) DEFAULT '0.00' COMMENT '欠款金额快照',
  `order_status_snapshot` char(1) DEFAULT '0' COMMENT '订单状态快照',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_order_id` (`order_id`),
  KEY `idx_plan_id` (`plan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='订单方案-订单关联表';
