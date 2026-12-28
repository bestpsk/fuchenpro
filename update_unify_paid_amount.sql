-- 统一实付口径改造：方案明细新增实付分摊单价
-- 发货消耗扣减用：实付分摊单价 = 卡项实付合计 ÷ 按次数展开总数量
-- NULL = 按货值价扣减（兼容历史数据，行为不变）
ALTER TABLE biz_plan_item
  ADD COLUMN consume_unit_price DECIMAL(10,2) NULL DEFAULT NULL
  COMMENT '实付分摊单价（发货消耗扣减用）；NULL按货值价扣减' AFTER sale_price;
