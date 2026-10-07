-- 销售开单：新增"允许修改开单时间"系统配置
-- 配置键：biz.sales.allowTimeModify
-- 默认值：true（允许修改开单时间）

INSERT INTO `sys_config` (`config_name`, `config_key`, `config_value`, `config_type`, `remark`, `create_by`, `create_time`)
SELECT '销售开单是否允许修改开单时间', 'biz.sales.allowTimeModify', 'true', 'Y', '关闭后开单时不允许修改开单时间，强制使用当前时间', 'admin', NOW()
WHERE NOT EXISTS (SELECT 1 FROM `sys_config` WHERE `config_key` = 'biz.sales.allowTimeModify');
