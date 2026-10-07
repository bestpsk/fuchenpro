-- 方案剩余额度处理功能：biz_plan 新增剩余处理相关字段
ALTER TABLE biz_plan ADD COLUMN remaining_action VARCHAR(20) DEFAULT NULL COMMENT '剩余额度处理方式(REFUND退款/WRITE_OFF核销,NULL未处理)',
  ADD COLUMN refund_amount DECIMAL(12,2) DEFAULT 0 COMMENT '退款金额(剩余额度×折扣率)',
  ADD COLUMN remaining_action_time DATETIME DEFAULT NULL COMMENT '处理时间',
  ADD COLUMN remaining_action_by VARCHAR(64) DEFAULT NULL COMMENT '处理人',
  ADD COLUMN remaining_action_remark VARCHAR(500) DEFAULT NULL COMMENT '处理说明';
