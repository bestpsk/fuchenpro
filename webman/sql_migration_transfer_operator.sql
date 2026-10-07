-- 调拨单操作人字段迁移
-- 背景：模型 BizStockTransfer 的 fillable 已包含 operator_id/operator_name，
--       控制器 add() 写入这两个字段，但 biz_stock_transfer 表缺少对应列，
--       导致新增调拨报 SQLSTATE[42S22] Unknown column 'operator_id'。
-- 用途：记录调拨操作人，便于追溯。
-- 执行：需手动在数据库执行本文件。

ALTER TABLE biz_stock_transfer
    ADD COLUMN operator_id bigint(20) DEFAULT NULL COMMENT '操作人ID' AFTER transfer_date,
    ADD COLUMN operator_name varchar(64) DEFAULT NULL COMMENT '操作人名称' AFTER operator_id;
