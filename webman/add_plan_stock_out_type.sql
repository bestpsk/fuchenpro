-- 方案出货链路：biz_stock_out_type 字典新增「方案出库」(value=4)
-- 方案管理出货提交后生成的出库单使用该类型，与手动创建的销售出库(1)区分
-- 注意：本文件需手工执行

INSERT INTO `sys_dict_data` (`dict_sort`, `dict_label`, `dict_value`, `dict_type`, `css_class`, `list_class`, `is_default`, `status`, `create_by`, `create_time`, `remark`)
SELECT 4, '方案出库', '4', 'biz_stock_out_type', '', 'primary', 'N', '0', 'admin', NOW(), '方案出货生成的出库单'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `sys_dict_data` WHERE `dict_type` = 'biz_stock_out_type' AND `dict_value` = '4'
);

-- 存量数据回填：已挂方案的出库单类型同步为「方案出库」
UPDATE `biz_stock_out` SET `stock_out_type` = '4' WHERE `plan_id` IS NOT NULL AND `plan_id` > 0 AND `stock_out_type` = '1';
