-- =============================================
-- 一键下线功能：sys_config 初始化数据
-- 复用已有 sys_config 表，插入两条记录（防重复执行）
-- =============================================

-- 系统在线状态开关（true在线 / false离线）
INSERT INTO `sys_config` (`config_name`, `config_key`, `config_value`, `config_type`, `remark`, `create_by`, `create_time`)
SELECT '系统在线状态', 'system_online', 'true', 'Y', '一键下线开关 true在线/false离线', 'admin', NOW()
WHERE NOT EXISTS (SELECT 1 FROM `sys_config` WHERE `config_key` = 'system_online');

-- 心跳DB同步间隔（秒），范围[60,86400]，控制各进程查DB刷新状态的频率
INSERT INTO `sys_config` (`config_name`, `config_key`, `config_value`, `config_type`, `remark`, `create_by`, `create_time`)
SELECT '系统状态同步间隔', 'system_online_sync_interval', '300', 'Y', '离线状态DB同步间隔秒数 60-86400', 'admin', NOW()
WHERE NOT EXISTS (SELECT 1 FROM `sys_config` WHERE `config_key` = 'system_online_sync_interval');
