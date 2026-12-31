-- --------------------------------------------------------
-- 主机:                           127.0.0.1
-- 服务器版本:                        8.0.12 - MySQL Community Server - GPL
-- 服务器操作系统:                      Win64
-- HeidiSQL 版本:                  11.0.0.5919
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;


-- 导出 fuchenpro 的数据库结构
DROP DATABASE IF EXISTS `fuchenpro`;
CREATE DATABASE IF NOT EXISTS `fuchenpro` /*!40100 DEFAULT CHARACTER SET utf8 */;
USE `fuchenpro`;

-- 导出  表 fuchenpro.app_menu_config 结构
DROP TABLE IF EXISTS `app_menu_config`;
CREATE TABLE IF NOT EXISTS `app_menu_config` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `group_name` varchar(50) NOT NULL DEFAULT '' COMMENT '分组名称',
  `group_key` varchar(50) NOT NULL DEFAULT '' COMMENT '分组标识',
  `group_sort` int(11) NOT NULL DEFAULT '0' COMMENT '分组排序',
  `title` varchar(50) NOT NULL COMMENT '菜单标题',
  `icon` varchar(100) NOT NULL DEFAULT '' COMMENT '图标名称',
  `path` varchar(255) NOT NULL DEFAULT '' COMMENT '跳转路径',
  `perms` varchar(100) DEFAULT '' COMMENT '权限标识',
  `icon_color` varchar(20) NOT NULL DEFAULT '#3D6DF7' COMMENT '图标颜色',
  `bg_color` varchar(20) NOT NULL DEFAULT '#E8F0FE' COMMENT '图标背景色',
  `sort_order` int(11) NOT NULL DEFAULT '0' COMMENT '组内排序',
  `visible` tinyint(4) NOT NULL DEFAULT '1' COMMENT '是否显示（1显示 0隐藏）',
  `status` char(1) NOT NULL DEFAULT '0' COMMENT '状态（0正常 1停用）',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `remark` varchar(500) DEFAULT '' COMMENT '备注',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=65 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='App移动端菜单配置表';

-- 正在导出表  fuchenpro.app_menu_config 的数据：~45 rows (大约)
DELETE FROM `app_menu_config`;
/*!40000 ALTER TABLE `app_menu_config` DISABLE KEYS */;
INSERT INTO `app_menu_config` (`id`, `group_name`, `group_key`, `group_sort`, `title`, `icon`, `path`, `perms`, `icon_color`, `bg_color`, `sort_order`, `visible`, `status`, `create_by`, `create_time`, `update_by`, `update_time`, `remark`) VALUES
	(2, '常用功能', 'quick', 1, '开单', 'file-text', '/pages/business/sales/index', 'business:sales:list', '#3D6DF7', '#E8F0FE', 2, 1, '0', '', NULL, '', NULL, ''),
	(3, '常用功能', 'quick', 1, '行程', 'calendar', '/pages/business/schedule/index', 'business:schedule:list', '#3D6DF7', '#E8F0FE', 3, 1, '0', '', NULL, '', NULL, ''),
	(4, '常用功能', 'quick', 1, '订单', 'list', '/pages/business/order/index', 'business:order:list', '#3D6DF7', '#E8F0FE', 4, 1, '0', '', NULL, '', NULL, ''),
	(9, '业务管理', 'business', 2, '企业管理', 'home-fill', '/pages/business/enterprise/index', 'business:enterprise:list', '#fff', '#FF6B35', 1, 1, '0', '', NULL, '', NULL, ''),
	(10, '业务管理', 'business', 2, '门店管理', 'home', '/pages/business/store/index', 'business:store:list', '#fff', '#FF6B35', 2, 1, '0', '', NULL, '', NULL, ''),
	(11, '业务管理', 'business', 2, '行程安排', 'calendar', '/pages/business/schedule/index', 'business:schedule:list', '#fff', '#FF6B35', 3, 1, '0', '', NULL, '', NULL, ''),
	(12, '业务管理', 'business', 2, '销售开单', 'edit-pen', '/pages/business/sales/index', 'business:sales:list', '#fff', '#FF6B35', 4, 1, '0', '', NULL, '', NULL, ''),
	(14, '业务管理', 'business', 2, '订单管理', 'list', '/pages/business/order/index', 'business:order:list', '#fff', '#FF6B35', 6, 1, '0', '', NULL, '', NULL, ''),
	(15, '系统管理', 'system', 6, '用户管理', 'account', '/pages/system/user/index', 'system:user:list', '#fff', '#3D6DF7', 1, 1, '0', '', NULL, '', NULL, ''),
	(16, '系统管理', 'system', 6, '角色管理', 'man-add', '/pages/system/role/index', 'system:role:list', '#fff', '#3D6DF7', 2, 1, '0', '', NULL, '', NULL, ''),
	(18, '系统管理', 'system', 6, '部门管理', 'home', '/pages/system/dept/index', 'system:dept:list', '#fff', '#3D6DF7', 4, 1, '0', '', NULL, '', NULL, ''),
	(19, '系统管理', 'system', 6, '岗位管理', 'bookmark', '/pages/system/post/index', 'system:post:list', '#fff', '#3D6DF7', 5, 1, '0', '', NULL, '', NULL, ''),
	(20, '系统管理', 'system', 6, '字典管理', 'file-text', '/pages/system/dict/index', 'system:dict:list', '#fff', '#3D6DF7', 6, 1, '0', '', NULL, '', NULL, ''),
	(21, '系统管理', 'system', 6, '参数设置', 'setting', '/pages/system/config/index', 'system:config:list', '#fff', '#3D6DF7', 7, 1, '0', '', NULL, '', NULL, ''),
	(22, '系统管理', 'system', 6, '通知公告', 'chat', '/pages/system/notice/index', 'system:notice:list', '#fff', '#3D6DF7', 8, 1, '0', '', NULL, '', NULL, ''),
	(23, '快捷操作', 'mine_action', 7, '在线客服', 'chat', '', '', '#666', '#f5f5f5', 1, 0, '0', '', NULL, '', NULL, ''),
	(24, '快捷操作', 'mine_action', 7, '反馈社区', 'edit-pen', '', '', '#666', '#f5f5f5', 2, 0, '0', '', NULL, '', NULL, ''),
	(25, '快捷操作', 'mine_action', 7, '点赞我们', 'thumb-up', '', '', '#666', '#f5f5f5', 3, 0, '0', '', NULL, '', NULL, ''),
	(26, '快捷操作', 'mine_action', 7, '关于我们', 'info-circle', '/pages/mine/about/index', '', '#666', '#f5f5f5', 4, 0, '0', '', NULL, '', NULL, ''),
	(27, '个人菜单', 'mine_menu', 8, '编辑资料', 'edit-pen', '/pages/mine/info/edit', '', '#3c96f3', '#e8f2ff', 1, 0, '0', '', NULL, '', NULL, ''),
	(28, '个人菜单', 'mine_menu', 8, '常见问题', 'question-circle', '/pages/mine/help/index', '', '#3c96f3', '#e8f2ff', 2, 0, '0', '', NULL, '', NULL, ''),
	(29, '个人菜单', 'mine_menu', 8, '关于我们', 'info-circle', '/pages/mine/about/index', '', '#3c96f3', '#e8f2ff', 3, 0, '0', '', NULL, '', NULL, ''),
	(30, '个人菜单', 'mine_menu', 8, '应用设置', 'setting', '/pages/mine/setting/index', '', '#3c96f3', '#e8f2ff', 4, 0, '0', '', NULL, '', NULL, ''),
	(42, '考勤管理', 'attendance', 3, '考勤打卡', 'clock', '/pages/attendance/index', '', '#fff', '#F59E0B', 1, 1, '0', '', NULL, '', NULL, ''),
	(43, '考勤管理', 'attendance', 3, '考勤记录', 'file-text', '/pages/attendance/record', '', '#fff', '#F59E0B', 2, 1, '0', '', NULL, '', NULL, ''),
	(44, '考勤管理', 'attendance', 3, '考勤规则', 'setting', '/pages/attendance/rule', '', '#fff', '#F59E0B', 3, 1, '0', '', NULL, '', NULL, ''),
	(45, '考勤管理', 'attendance', 3, '考勤配置', 'grid', '/pages/attendance/config', '', '#fff', '#F59E0B', 4, 1, '0', '', NULL, '', NULL, ''),
	(46, '进销存管理', 'wms', 4, '供货商管理', 'account', '/pages/wms/supplier/index', '', '#fff', '#10B981', 1, 1, '0', '', NULL, '', NULL, ''),
	(47, '进销存管理', 'wms', 4, '货品管理', 'list', '/pages/wms/product/index', '', '#fff', '#10B981', 2, 1, '0', '', NULL, '', NULL, ''),
	(48, '进销存管理', 'wms', 4, '入库管理', 'arrow-down', '/pages/wms/stockIn/index', '', '#fff', '#10B981', 3, 1, '0', '', NULL, '', NULL, ''),
	(49, '进销存管理', 'wms', 4, '出库管理', 'arrow-up', '/pages/wms/shipment/index', '', '#fff', '#10B981', 4, 1, '0', '', NULL, '', NULL, ''),
	(50, '进销存管理', 'wms', 4, '库存查看', 'search', '/pages/wms/stock/index', '', '#fff', '#10B981', 5, 1, '0', '', NULL, '', NULL, ''),
	(51, '进销存管理', 'wms', 4, '库存盘点', 'checkmark-circle', '/pages/wms/stockCheck/index', '', '#fff', '#10B981', 6, 1, '0', '', NULL, '', NULL, ''),
	(52, '进销存管理', 'wms', 4, '店企业出货', 'car', '/pages/wms/shipment/index', '', '#fff', '#10B981', 7, 1, '0', '', NULL, '', NULL, ''),
	(53, '进销存管理', 'wms', 4, '进销存报表', 'list-dot', '', '', '#fff', '#10B981', 8, 1, '0', '', NULL, '', NULL, ''),
	(54, '财务管理', 'finance', 5, '方案审核', 'checkmark', '/pages/finance/planAudit/index', '', '#fff', '#8B5CF6', 1, 1, '0', '', NULL, '', NULL, ''),
	(55, '财务管理', 'finance', 5, '报销管理', 'edit-pen', '/pages/finance/reimbursement/index', '', '#fff', '#8B5CF6', 2, 1, '0', '', NULL, '', NULL, ''),
	(56, '财务管理', 'finance', 5, '报销统计', 'file-text', '/pages/finance/reimbursementReport/index', '', '#fff', '#8B5CF6', 3, 1, '0', '', NULL, '', NULL, ''),
	(57, '业务管理', 'business', 2, '方案管理', 'file-text', '/pages/business/plan/index', 'business:plan:list', '#fff', '#FF6B35', 6, 1, '0', '', NULL, '', NULL, ''),
	(58, '业务管理', 'business', 2, '卡项管理', 'star', '/pages/business/cardItem/index', 'business:cardItem:list', '#fff', '#FF6B35', 7, 1, '0', '', NULL, '', NULL, ''),
	(59, '业务管理', 'business', 2, '备货管理', 'shopping-cart', '/pages/business/stockPrepare/index', 'business:stockPrepare:list', '#fff', '#FF6B35', 8, 1, '0', '', NULL, '', NULL, ''),
	(60, '业务管理', 'business', 2, '客户管理', 'account', '/pages/business/customer/index', 'business:customer:list', '#fff', '#FF6B35', 9, 1, '0', '', NULL, '', NULL, ''),
	(61, '进销存管理', 'wms', 4, '仓库管理', 'home', '/pages/wms/warehouse/index', '', '#fff', '#10B981', 7, 1, '0', 'admin', '2026-06-20 19:59:16', '', NULL, ''),
	(62, '进销存管理', 'wms', 4, '调拨管理', 'swap', '/pages/wms/stockTransfer/index', '', '#fff', '#10B981', 9, 1, '0', 'admin', '2026-06-20 19:59:16', '', NULL, ''),
	(63, '业务管理', 'business', 2, '收货地址', 'map', '/pages/business/address/index', 'business:address:list', '#fff', '#FF6B35', 10, 1, '0', 'admin', '2026-12-23 15:59:39', '', NULL, '企业收货地址池（物流发货用）'),
	(64, '业务管理', 'business', 2, '客户卡管理', 'card', '/pages/business/customerCard/index', 'business:customerCard:list', '#fff', '#FF6B35', 8, 1, '0', '', NULL, '', NULL, '');
/*!40000 ALTER TABLE `app_menu_config` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_about 结构
DROP TABLE IF EXISTS `biz_about`;
CREATE TABLE IF NOT EXISTS `biz_about` (
  `about_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '介绍ID',
  `about_title` varchar(200) NOT NULL COMMENT '标题',
  `cover_url` varchar(500) DEFAULT '' COMMENT '封面图URL',
  `about_content` longtext COMMENT '富文本内容',
  `status` char(1) DEFAULT '0' COMMENT '状态(0正常 1关闭)',
  `sort` int(11) DEFAULT '0' COMMENT '排序',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  PRIMARY KEY (`about_id`),
  KEY `idx_status` (`status`),
  KEY `idx_sort` (`sort`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='企业介绍表';

-- 正在导出表  fuchenpro.biz_about 的数据：~1 rows (大约)
DELETE FROM `biz_about`;
/*!40000 ALTER TABLE `biz_about` DISABLE KEYS */;
INSERT INTO `biz_about` (`about_id`, `about_title`, `cover_url`, `about_content`, `status`, `sort`, `create_by`, `create_time`, `update_by`, `update_time`, `remark`) VALUES
	(1, '企业介绍', '', '', '0', 0, 'admin', '2026-07-24 19:57:53', 'admin', '2026-12-31 16:14:08', NULL);
/*!40000 ALTER TABLE `biz_about` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_attendance_clock 结构
DROP TABLE IF EXISTS `biz_attendance_clock`;
CREATE TABLE IF NOT EXISTS `biz_attendance_clock` (
  `clock_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '打卡ID',
  `record_id` bigint(20) NOT NULL COMMENT '关联考勤记录ID',
  `user_id` bigint(20) NOT NULL COMMENT '用户ID',
  `user_name` varchar(30) DEFAULT '' COMMENT '用户姓名',
  `clock_time` datetime NOT NULL COMMENT '打卡时间',
  `clock_type` char(1) NOT NULL DEFAULT '0' COMMENT '打卡类型(0上班 1下班)',
  `work_type` char(1) NOT NULL DEFAULT '0' COMMENT '工作类型(0坐班 1外勤)',
  `latitude` decimal(10,7) DEFAULT NULL COMMENT '打卡纬度',
  `longitude` decimal(10,7) DEFAULT NULL COMMENT '打卡经度',
  `address` varchar(255) DEFAULT '' COMMENT '打卡地址',
  `photo` varchar(500) DEFAULT '' COMMENT '打卡照片',
  `outside_reason` varchar(500) DEFAULT '' COMMENT '外勤事由',
  `remark` varchar(500) DEFAULT '' COMMENT '备注',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`clock_id`),
  KEY `idx_record_id` (`record_id`),
  KEY `idx_clock_time` (`clock_time`),
  KEY `idx_user_date` (`user_id`,`clock_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='打卡明细表';

-- 正在导出表  fuchenpro.biz_attendance_clock 的数据：~0 rows (大约)
DELETE FROM `biz_attendance_clock`;
/*!40000 ALTER TABLE `biz_attendance_clock` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_attendance_clock` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_attendance_config 结构
DROP TABLE IF EXISTS `biz_attendance_config`;
CREATE TABLE IF NOT EXISTS `biz_attendance_config` (
  `config_id` int(11) NOT NULL AUTO_INCREMENT COMMENT '配置ID',
  `config_name` varchar(100) DEFAULT NULL COMMENT '配置名称',
  `rule_id` int(11) NOT NULL COMMENT '考勤规则ID',
  `user_ids` varchar(500) DEFAULT NULL COMMENT '用户ID列表（逗号分隔）',
  `config_type` tinyint(1) NOT NULL DEFAULT '1' COMMENT '配置类型：1=用户级，2=部门级',
  `dept_ids` varchar(500) DEFAULT NULL COMMENT '部门ID列表（逗号分隔）',
  `status` char(1) DEFAULT '0' COMMENT '状态：0=正常，1=停用',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  `create_by` varchar(64) DEFAULT NULL COMMENT '创建者',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT NULL COMMENT '更新者',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`config_id`),
  KEY `idx_rule_id` (`rule_id`),
  KEY `idx_config_type` (`config_type`),
  KEY `idx_dept_ids` (`dept_ids`(100))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='考勤配置表';

-- 正在导出表  fuchenpro.biz_attendance_config 的数据：~3 rows (大约)
DELETE FROM `biz_attendance_config`;
/*!40000 ALTER TABLE `biz_attendance_config` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_attendance_config` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_attendance_record 结构
DROP TABLE IF EXISTS `biz_attendance_record`;
CREATE TABLE IF NOT EXISTS `biz_attendance_record` (
  `record_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '记录ID',
  `user_id` bigint(20) NOT NULL COMMENT '用户ID',
  `user_name` varchar(30) DEFAULT '' COMMENT '用户姓名',
  `attendance_date` date NOT NULL COMMENT '考勤日期',
  `clock_in_time` datetime DEFAULT NULL COMMENT '上班打卡时间',
  `clock_out_time` datetime DEFAULT NULL COMMENT '下班打卡时间',
  `clock_in_latitude` decimal(10,7) DEFAULT NULL COMMENT '上班打卡纬度',
  `clock_in_longitude` decimal(10,7) DEFAULT NULL COMMENT '上班打卡经度',
  `clock_in_address` varchar(255) DEFAULT '' COMMENT '上班打卡地址',
  `clock_in_photo` varchar(500) DEFAULT '' COMMENT '上班打卡照片',
  `clock_out_latitude` decimal(10,7) DEFAULT NULL COMMENT '下班打卡纬度',
  `clock_out_longitude` decimal(10,7) DEFAULT NULL COMMENT '下班打卡经度',
  `clock_out_address` varchar(255) DEFAULT '' COMMENT '下班打卡地址',
  `clock_out_photo` varchar(500) DEFAULT '' COMMENT '下班打卡照片',
  `attendance_status` char(1) NOT NULL DEFAULT '0' COMMENT '考勤状态(0正常 1迟到 2早退 3迟到+早退 4缺勤)',
  `clock_count` int(11) NOT NULL DEFAULT '0' COMMENT '打卡次数',
  `first_clock_time` datetime DEFAULT NULL COMMENT '首次打卡时间',
  `last_clock_time` datetime DEFAULT NULL COMMENT '最后打卡时间',
  `clock_type` char(1) NOT NULL DEFAULT '0' COMMENT '打卡类型(0坐班 1外勤)',
  `outside_reason` varchar(500) DEFAULT '' COMMENT '外勤事由',
  `rule_id` bigint(20) DEFAULT NULL COMMENT '关联考勤规则ID',
  `remark` varchar(500) DEFAULT '' COMMENT '备注',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`record_id`),
  UNIQUE KEY `uk_user_date` (`user_id`,`attendance_date`),
  KEY `idx_attendance_date` (`attendance_date`),
  KEY `idx_attendance_status` (`attendance_status`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='考勤记录表';

-- 正在导出表  fuchenpro.biz_attendance_record 的数据：~14 rows (大约)
DELETE FROM `biz_attendance_record`;
/*!40000 ALTER TABLE `biz_attendance_record` DISABLE KEYS */;
INSERT INTO `biz_attendance_record` (`record_id`, `user_id`, `user_name`, `attendance_date`, `clock_in_time`, `clock_out_time`, `clock_in_latitude`, `clock_in_longitude`, `clock_in_address`, `clock_in_photo`, `clock_out_latitude`, `clock_out_longitude`, `clock_out_address`, `clock_out_photo`, `attendance_status`, `clock_count`, `first_clock_time`, `last_clock_time`, `clock_type`, `outside_reason`, `rule_id`, `remark`, `create_by`, `create_time`, `update_by`, `update_time`) VALUES
	(1, 1, '超级管理员', '2026-12-30', NULL, NULL, NULL, NULL, '', '', NULL, NULL, '', '', '4', 0, NULL, NULL, '0', '', NULL, '系统自动补录：未打卡', 'system', '2026-12-31 17:13:52', '', '2026-12-31 17:13:52');
/*!40000 ALTER TABLE `biz_attendance_record` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_attendance_rule 结构
DROP TABLE IF EXISTS `biz_attendance_rule`;
CREATE TABLE IF NOT EXISTS `biz_attendance_rule` (
  `rule_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '规则ID',
  `rule_name` varchar(100) NOT NULL COMMENT '规则名称',
  `clock_type` char(1) NOT NULL DEFAULT '0' COMMENT '打卡类型(0坐班 1外勤)',
  `work_mode` char(1) NOT NULL DEFAULT '0' COMMENT '工作模式(0固定时间 1弹性打卡)',
  `required_work_hours` decimal(4,1) NOT NULL DEFAULT '8.0' COMMENT '弹性打卡每日所需工时(小时)',
  `work_start_time` time NOT NULL COMMENT '上班时间',
  `work_end_time` time NOT NULL COMMENT '下班时间',
  `late_threshold` int(11) NOT NULL DEFAULT '0' COMMENT '迟到容忍分钟数',
  `early_leave_threshold` int(11) NOT NULL DEFAULT '0' COMMENT '早退容忍分钟数',
  `work_latitude` decimal(10,7) DEFAULT NULL COMMENT '考勤点纬度',
  `work_longitude` decimal(10,7) DEFAULT NULL COMMENT '考勤点经度',
  `work_address` varchar(255) DEFAULT '' COMMENT '考勤点地址',
  `allowed_distance` int(11) DEFAULT '500' COMMENT '允许打卡距离(米)',
  `status` char(1) NOT NULL DEFAULT '0' COMMENT '状态(0正常 1停用)',
  `remark` varchar(500) DEFAULT '' COMMENT '备注',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`rule_id`),
  KEY `idx_status` (`status`),
  KEY `idx_clock_type` (`clock_type`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='考勤规则表';

-- 正在导出表  fuchenpro.biz_attendance_rule 的数据：~4 rows (大约)
DELETE FROM `biz_attendance_rule`;
/*!40000 ALTER TABLE `biz_attendance_rule` DISABLE KEYS */;
INSERT INTO `biz_attendance_rule` (`rule_id`, `rule_name`, `clock_type`, `work_mode`, `required_work_hours`, `work_start_time`, `work_end_time`, `late_threshold`, `early_leave_threshold`, `work_latitude`, `work_longitude`, `work_address`, `allowed_distance`, `status`, `remark`, `create_by`, `create_time`, `update_by`, `update_time`) VALUES
	(1, '标准班', '0', '1', 8.0, '10:00:00', '18:00:00', 0, 0, 31.2109990, 121.4824490, '', 500, '0', '默认考勤规则', 'admin', '2026-04-29 07:46:25', 'admin', '2026-12-22 16:15:01'),
	(3, '外勤弹性班', '1', '1', 8.0, '09:00:00', '18:00:00', 0, 0, NULL, NULL, '', 500, '0', '默认外勤弹性打卡规则', 'admin', '2026-07-19 00:44:05', '', '2026-07-19 00:44:05');
/*!40000 ALTER TABLE `biz_attendance_rule` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_card_item 结构
DROP TABLE IF EXISTS `biz_card_item`;
CREATE TABLE IF NOT EXISTS `biz_card_item` (
  `card_item_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '卡项ID',
  `card_item_name` varchar(100) NOT NULL COMMENT '卡项名称',
  `card_item_code` varchar(50) DEFAULT NULL COMMENT '卡项编码',
  `category` char(1) NOT NULL DEFAULT '1' COMMENT '类别(1面部 2身体 3仪器 4其他)',
  `service_type` char(1) NOT NULL DEFAULT '1' COMMENT '服务类型(1店家服务 2下店操作)',
  `default_quantity` int(11) NOT NULL DEFAULT '1' COMMENT '默认次数',
  `suggested_price` decimal(12,2) DEFAULT '0.00' COMMENT '建议成交价',
  `default_unit_price` decimal(12,2) DEFAULT '0.00' COMMENT '默认单次价',
  `status` char(1) NOT NULL DEFAULT '0' COMMENT '状态(0正常 1停用)',
  `remark` text COMMENT '备注',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`card_item_id`),
  UNIQUE KEY `uk_card_item_code` (`card_item_code`),
  KEY `idx_card_item_name` (`card_item_name`),
  KEY `idx_category` (`category`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='卡项目录表';

-- 正在导出表  fuchenpro.biz_card_item 的数据：~4 rows (大约)
DELETE FROM `biz_card_item`;
/*!40000 ALTER TABLE `biz_card_item` DISABLE KEYS */;
INSERT INTO `biz_card_item` (`card_item_id`, `card_item_name`, `card_item_code`, `category`, `service_type`, `default_quantity`, `suggested_price`, `default_unit_price`, `status`, `remark`, `create_by`, `create_time`, `update_by`, `update_time`) VALUES
	(7, '无货品卡', 'WHPK-20261226', '1', '2', 1, 2580.00, 2580.00, '0', NULL, 'admin', '2026-12-26 13:12:55', 'admin', '2026-12-28 17:20:25'),
	(8, 'GCS服务卡', 'FWK-20261226', '1', '2', 10, 2580.00, 258.00, '0', NULL, 'admin', '2026-12-26 16:46:57', 'admin', '2026-12-28 17:19:57'),
	(9, '身体店家服务', 'STDJFW-20261226', '2', '1', 10, 5800.00, 580.00, '0', NULL, 'admin', '2026-12-26 16:49:27', '', '2026-12-26 16:49:27');
/*!40000 ALTER TABLE `biz_card_item` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_card_item_product 结构
DROP TABLE IF EXISTS `biz_card_item_product`;
CREATE TABLE IF NOT EXISTS `biz_card_item_product` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `card_item_id` bigint(20) NOT NULL COMMENT '卡项ID',
  `product_id` bigint(20) NOT NULL COMMENT '货品ID',
  `unit_type` char(1) NOT NULL DEFAULT '1' COMMENT '单位类型(1主单位-整 2副单位-拆)',
  `pack_qty` int(11) DEFAULT '1' COMMENT '换算比例(1主单位=多少副单位)',
  `quantity` int(11) NOT NULL DEFAULT '1' COMMENT '消耗数量',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  PRIMARY KEY (`id`),
  KEY `idx_card_item_id` (`card_item_id`),
  KEY `idx_product_id` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='卡项关联货品表';

-- 正在导出表  fuchenpro.biz_card_item_product 的数据：~5 rows (大约)
DELETE FROM `biz_card_item_product`;
/*!40000 ALTER TABLE `biz_card_item_product` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_card_item_product` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_customer 结构
DROP TABLE IF EXISTS `biz_customer`;
CREATE TABLE IF NOT EXISTS `biz_customer` (
  `customer_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '客户ID',
  `enterprise_id` bigint(20) NOT NULL COMMENT '所属企业ID',
  `enterprise_name` varchar(100) DEFAULT NULL COMMENT '所属企业名称',
  `store_id` bigint(20) DEFAULT NULL COMMENT '所属门店ID',
  `store_name` varchar(100) DEFAULT NULL COMMENT '所属门店名称',
  `customer_name` varchar(50) NOT NULL COMMENT '客户姓名',
  `avatar` varchar(500) DEFAULT '' COMMENT '客户头像',
  `phone` varchar(20) DEFAULT NULL COMMENT '联系电话',
  `wechat` varchar(50) DEFAULT NULL COMMENT '微信',
  `gender` char(1) DEFAULT '2' COMMENT '性别(0男1女2未知)',
  `age` int(11) DEFAULT NULL COMMENT '年龄',
  `tag` varchar(100) DEFAULT NULL COMMENT '客户标签(字典biz_customer_tag)',
  `remark` text COMMENT '备注',
  `status` char(1) NOT NULL DEFAULT '0' COMMENT '状态(0正常1停用)',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`customer_id`),
  KEY `idx_enterprise_id` (`enterprise_id`),
  KEY `idx_store_id` (`store_id`),
  KEY `idx_customer_name` (`customer_name`),
  KEY `idx_phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='客户表';

-- 正在导出表  fuchenpro.biz_customer 的数据：~5 rows (大约)
DELETE FROM `biz_customer`;
/*!40000 ALTER TABLE `biz_customer` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_customer` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_customer_archive 结构
DROP TABLE IF EXISTS `biz_customer_archive`;
CREATE TABLE IF NOT EXISTS `biz_customer_archive` (
  `archive_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '档案ID',
  `customer_id` bigint(20) NOT NULL COMMENT '客户ID',
  `customer_name` varchar(50) DEFAULT NULL COMMENT '客户姓名',
  `enterprise_id` bigint(20) DEFAULT NULL COMMENT '企业ID',
  `enterprise_name` varchar(100) DEFAULT NULL COMMENT '企业名称',
  `store_id` bigint(20) DEFAULT NULL COMMENT '门店ID',
  `store_name` varchar(100) DEFAULT NULL COMMENT '门店名称',
  `archive_date` date DEFAULT NULL COMMENT '档案日期',
  `archive_type` varchar(50) DEFAULT NULL COMMENT '档案类型(铺垫/开方案/销售/售后/回访)',
  `source_type` char(1) NOT NULL DEFAULT '3' COMMENT '来源类型(0开单 1操作 2还款 3手动新增)',
  `source_id` bigint(20) DEFAULT NULL COMMENT '来源记录ID',
  `plan_items` text COMMENT '方案项目JSON:[{name,quantity}]',
  `amount` decimal(12,2) DEFAULT '0.00' COMMENT '金额',
  `satisfaction` tinyint(4) DEFAULT NULL COMMENT '满意度(1-5星)',
  `photos` text COMMENT '照片JSON数组',
  `customer_feedback` varchar(500) DEFAULT NULL COMMENT '顾客反馈',
  `operator_user_id` bigint(20) DEFAULT NULL COMMENT '操作人ID',
  `operator_user_name` varchar(50) DEFAULT NULL COMMENT '操作人姓名',
  `remark` text COMMENT '备注',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`archive_id`),
  KEY `idx_customer_id` (`customer_id`),
  KEY `idx_archive_date` (`archive_date`),
  KEY `idx_source_type` (`source_type`),
  KEY `idx_enterprise_id` (`enterprise_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='客户档案表';

-- 正在导出表  fuchenpro.biz_customer_archive 的数据：~6 rows (大约)
DELETE FROM `biz_customer_archive`;
/*!40000 ALTER TABLE `biz_customer_archive` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_customer_archive` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_customer_package 结构
DROP TABLE IF EXISTS `biz_customer_package`;
CREATE TABLE IF NOT EXISTS `biz_customer_package` (
  `package_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '套餐ID',
  `package_no` varchar(30) NOT NULL COMMENT '套餐编号',
  `customer_id` bigint(20) NOT NULL COMMENT '客户ID',
  `customer_name` varchar(50) DEFAULT NULL COMMENT '客户姓名',
  `order_id` bigint(20) DEFAULT NULL COMMENT '来源订单ID',
  `order_no` varchar(30) DEFAULT NULL COMMENT '来源订单编号',
  `enterprise_id` bigint(20) DEFAULT NULL COMMENT '企业ID',
  `enterprise_name` varchar(100) DEFAULT NULL COMMENT '企业名称',
  `store_id` bigint(20) DEFAULT NULL COMMENT '门店ID',
  `store_name` varchar(100) DEFAULT NULL COMMENT '门店名称',
  `package_name` varchar(100) DEFAULT NULL COMMENT '套餐名称',
  `total_amount` decimal(12,2) DEFAULT '0.00' COMMENT '套餐总金额',
  `paid_amount` decimal(12,2) DEFAULT '0.00' COMMENT '实付金额',
  `owed_amount` decimal(12,2) DEFAULT '0.00' COMMENT '欠款金额',
  `status` char(1) NOT NULL DEFAULT '0' COMMENT '状态(0有效1已用完2已过期3已退款)',
  `expire_date` date DEFAULT NULL COMMENT '过期日期',
  `remark` text COMMENT '备注',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`package_id`),
  UNIQUE KEY `uk_package_no` (`package_no`),
  KEY `idx_customer_id` (`customer_id`),
  KEY `idx_order_id` (`order_id`),
  KEY `idx_status` (`status`),
  KEY `idx_enterprise_store` (`enterprise_id`,`store_id`),
  KEY `idx_order_no` (`order_no`),
  KEY `idx_expire_date` (`expire_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='客户套餐表';

-- 正在导出表  fuchenpro.biz_customer_package 的数据：~6 rows (大约)
DELETE FROM `biz_customer_package`;
/*!40000 ALTER TABLE `biz_customer_package` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_customer_package` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_employee_config 结构
DROP TABLE IF EXISTS `biz_employee_config`;
CREATE TABLE IF NOT EXISTS `biz_employee_config` (
  `config_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '配置ID',
  `user_id` bigint(20) NOT NULL COMMENT '员工ID',
  `user_name` varchar(50) DEFAULT NULL COMMENT '员工姓名',
  `post_id` bigint(20) DEFAULT NULL COMMENT '岗位ID',
  `post_name` varchar(50) DEFAULT NULL COMMENT '岗位名称',
  `dept_id` bigint(20) DEFAULT NULL COMMENT '部门ID',
  `dept_name` varchar(50) DEFAULT NULL COMMENT '部门名称',
  `is_schedulable` char(1) NOT NULL DEFAULT '1' COMMENT '是否可排班(0否 1是)',
  `rest_dates` text COMMENT '休息日期(JSON格式)',
  `status` char(1) NOT NULL DEFAULT '0' COMMENT '状态(0正常 1停用)',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`config_id`),
  UNIQUE KEY `uk_user_id` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='员工配置表';

-- 正在导出表  fuchenpro.biz_employee_config 的数据：~7 rows (大约)
DELETE FROM `biz_employee_config`;
/*!40000 ALTER TABLE `biz_employee_config` DISABLE KEYS */;
INSERT INTO `biz_employee_config` (`config_id`, `user_id`, `user_name`, `post_id`, `post_name`, `dept_id`, `dept_name`, `is_schedulable`, `rest_dates`, `status`, `remark`, `create_by`, `create_time`, `update_by`, `update_time`) VALUES
	(1, 1, '超级管理员', 1, '董事长', 103, '事业1部', '1', NULL, '0', NULL, 'admin', '2026-04-28 17:48:51', '', '2026-12-31 16:50:32');
/*!40000 ALTER TABLE `biz_employee_config` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_enterprise 结构
DROP TABLE IF EXISTS `biz_enterprise`;
CREATE TABLE IF NOT EXISTS `biz_enterprise` (
  `enterprise_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '企业ID',
  `enterprise_name` varchar(100) NOT NULL COMMENT '企业名称',
  `pinyin` varchar(50) DEFAULT NULL COMMENT '拼音首字母',
  `boss_name` varchar(50) NOT NULL COMMENT '老板姓名',
  `phone` varchar(20) NOT NULL COMMENT '联系电话',
  `address` varchar(255) DEFAULT NULL COMMENT '地址',
  `enterprise_type` char(1) NOT NULL DEFAULT '1' COMMENT '企业类型(1直营 2加盟 3合作)',
  `store_count` int(11) DEFAULT '0' COMMENT '门店数量',
  `annual_performance` decimal(12,2) DEFAULT '0.00' COMMENT '年业绩',
  `enterprise_level` char(1) NOT NULL DEFAULT '3' COMMENT '企业级别(1A级 2B级 3C级)',
  `server_user_id` bigint(20) DEFAULT NULL COMMENT '服务人ID',
  `server_user_name` varchar(50) DEFAULT NULL COMMENT '服务人姓名',
  `cooperation_start_date` date DEFAULT NULL COMMENT '开始合作日期',
  `cooperation_end_date` date DEFAULT NULL COMMENT '结束合作日期',
  `contract_status` char(1) NOT NULL DEFAULT '0' COMMENT '合同签订(0未签约 1已签约)',
  `contract_files` text COMMENT '合同文件(逗号分隔URL)',
  `status` char(1) NOT NULL DEFAULT '0' COMMENT '状态(0正常 1停用)',
  `remark` text COMMENT '备注',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`enterprise_id`),
  KEY `idx_enterprise_name` (`enterprise_name`),
  KEY `idx_server_user_id` (`server_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='企业管理表';

-- 正在导出表  fuchenpro.biz_enterprise 的数据：~9 rows (大约)
DELETE FROM `biz_enterprise`;
/*!40000 ALTER TABLE `biz_enterprise` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_enterprise` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_enterprise_address 结构
DROP TABLE IF EXISTS `biz_enterprise_address`;
CREATE TABLE IF NOT EXISTS `biz_enterprise_address` (
  `address_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '地址ID',
  `enterprise_id` bigint(20) NOT NULL COMMENT '企业ID',
  `receiver_name` varchar(50) DEFAULT NULL COMMENT '收货人',
  `receiver_phone` varchar(50) DEFAULT NULL COMMENT '联系电话',
  `receiver_address` varchar(255) DEFAULT NULL COMMENT '收货地址',
  `is_default` char(1) DEFAULT '0' COMMENT '是否默认(0否 1是)',
  `status` char(1) DEFAULT '0' COMMENT '状态(0正常 1停用)',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  `create_by` varchar(64) DEFAULT NULL COMMENT '创建者',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT NULL COMMENT '更新者',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`address_id`),
  KEY `idx_enterprise_id` (`enterprise_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='企业收货地址池';

-- 正在导出表  fuchenpro.biz_enterprise_address 的数据：~6 rows (大约)
DELETE FROM `biz_enterprise_address`;
/*!40000 ALTER TABLE `biz_enterprise_address` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_enterprise_address` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_feedback 结构
DROP TABLE IF EXISTS `biz_feedback`;
CREATE TABLE IF NOT EXISTS `biz_feedback` (
  `feedback_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '反馈ID',
  `title` varchar(200) NOT NULL COMMENT '反馈标题',
  `content` text NOT NULL COMMENT '反馈内容',
  `feedback_type` char(1) DEFAULT '0' COMMENT '反馈类型(0功能异常 1优化建议 2其他)',
  `status` char(1) DEFAULT '0' COMMENT '处理状态(0待处理 1处理中 2已处理 3已关闭)',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`feedback_id`),
  KEY `idx_create_by` (`create_by`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='问题反馈表';

-- 正在导出表  fuchenpro.biz_feedback 的数据：~0 rows (大约)
DELETE FROM `biz_feedback`;
/*!40000 ALTER TABLE `biz_feedback` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_feedback` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_feedback_reply 结构
DROP TABLE IF EXISTS `biz_feedback_reply`;
CREATE TABLE IF NOT EXISTS `biz_feedback_reply` (
  `reply_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '回复ID',
  `feedback_id` bigint(20) NOT NULL COMMENT '反馈ID',
  `content` text NOT NULL COMMENT '回复内容',
  `create_by` varchar(64) DEFAULT '' COMMENT '回复人',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '回复时间',
  PRIMARY KEY (`reply_id`),
  KEY `idx_feedback_id` (`feedback_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='反馈回复表';

-- 正在导出表  fuchenpro.biz_feedback_reply 的数据：~0 rows (大约)
DELETE FROM `biz_feedback_reply`;
/*!40000 ALTER TABLE `biz_feedback_reply` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_feedback_reply` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_goal 结构
DROP TABLE IF EXISTS `biz_goal`;
CREATE TABLE IF NOT EXISTS `biz_goal` (
  `goal_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '目标ID',
  `goal_name` varchar(100) NOT NULL COMMENT '目标名称',
  `owner_type` char(1) NOT NULL DEFAULT '4' COMMENT '归属层级(1公司2区域3门店4个人)',
  `owner_id` bigint(20) NOT NULL DEFAULT '0' COMMENT '归属ID(公司=0,区域=督导user_id,门店=store_id,个人=user_id)',
  `owner_name` varchar(100) NOT NULL DEFAULT '' COMMENT '归属名称',
  `period_type` char(1) NOT NULL DEFAULT '3' COMMENT '周期(1年度2季度3月度4自定义)',
  `period_name` varchar(50) NOT NULL DEFAULT '' COMMENT '周期名称',
  `start_date` date NOT NULL COMMENT '起始日期',
  `end_date` date NOT NULL COMMENT '结束日期',
  `metric_type` char(1) NOT NULL DEFAULT '1' COMMENT '口径(1实收2消耗3出货4品项件数5品项金额6到店客次7新客数8活跃门店数)',
  `target_value` decimal(14,2) NOT NULL DEFAULT '0.00' COMMENT '目标值',
  `unit` varchar(10) NOT NULL DEFAULT '元' COMMENT '单位(元/件/家/人次)',
  `card_item_id` bigint(20) DEFAULT NULL COMMENT '绑定品项ID(品项目标)',
  `activity_name` varchar(100) DEFAULT NULL COMMENT '活动名称(活动专项目标)',
  `parent_goal_id` bigint(20) DEFAULT NULL COMMENT '父目标ID(拆解关系)',
  `status` char(1) NOT NULL DEFAULT '0' COMMENT '状态(0启用1停用)',
  `creator_user_id` bigint(20) DEFAULT NULL COMMENT '创建人用户ID(数据权限过滤用)',
  `remark` text COMMENT '备注',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`goal_id`),
  KEY `idx_owner` (`owner_type`,`owner_id`),
  KEY `idx_period` (`period_type`,`start_date`,`end_date`),
  KEY `idx_metric` (`metric_type`),
  KEY `idx_parent` (`parent_goal_id`),
  KEY `idx_creator` (`creator_user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='目标主表';

-- 正在导出表  fuchenpro.biz_goal 的数据：~1 rows (大约)
DELETE FROM `biz_goal`;
/*!40000 ALTER TABLE `biz_goal` DISABLE KEYS */;
INSERT INTO `biz_goal` (`goal_id`, `goal_name`, `owner_type`, `owner_id`, `owner_name`, `period_type`, `period_name`, `start_date`, `end_date`, `metric_type`, `target_value`, `unit`, `card_item_id`, `activity_name`, `parent_goal_id`, `status`, `creator_user_id`, `remark`, `create_by`, `create_time`, `update_by`, `update_time`) VALUES
	(23, '集团年度目标', '2', 100, '赛诺美生', '1', '2026年', '2026-01-01', '2026-12-31', '1', 10000000.00, '元', NULL, '冲压', NULL, '0', 1, '付费', 'admin', '2026-12-30 15:49:23', '', NULL);
/*!40000 ALTER TABLE `biz_goal` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_goal_adjust_log 结构
DROP TABLE IF EXISTS `biz_goal_adjust_log`;
CREATE TABLE IF NOT EXISTS `biz_goal_adjust_log` (
  `log_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `goal_id` bigint(20) NOT NULL COMMENT '目标ID',
  `old_value` decimal(14,2) NOT NULL DEFAULT '0.00' COMMENT '原值',
  `new_value` decimal(14,2) NOT NULL DEFAULT '0.00' COMMENT '新值',
  `reason` varchar(500) NOT NULL COMMENT '调整原因',
  `adjust_by` varchar(64) NOT NULL DEFAULT '' COMMENT '操作人',
  `adjust_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '调整时间',
  PRIMARY KEY (`log_id`),
  KEY `idx_goal` (`goal_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='目标调整日志';

-- 正在导出表  fuchenpro.biz_goal_adjust_log 的数据：~0 rows (大约)
DELETE FROM `biz_goal_adjust_log`;
/*!40000 ALTER TABLE `biz_goal_adjust_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_goal_adjust_log` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_goal_daily 结构
DROP TABLE IF EXISTS `biz_goal_daily`;
CREATE TABLE IF NOT EXISTS `biz_goal_daily` (
  `daily_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `goal_id` bigint(20) NOT NULL COMMENT '目标ID',
  `target_date` date NOT NULL COMMENT '目标日期',
  `target_value` decimal(14,2) NOT NULL DEFAULT '0.00' COMMENT '当日目标值',
  `is_rest_day` tinyint(4) NOT NULL DEFAULT '0' COMMENT '是否休息日(0否1是,休息日目标为0)',
  `remark` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`daily_id`),
  UNIQUE KEY `uk_goal_date` (`goal_id`,`target_date`),
  KEY `idx_date` (`target_date`)
) ENGINE=InnoDB AUTO_INCREMENT=1568 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='目标日明细';

-- 正在导出表  fuchenpro.biz_goal_daily 的数据：~365 rows (大约)
DELETE FROM `biz_goal_daily`;
/*!40000 ALTER TABLE `biz_goal_daily` DISABLE KEYS */;
INSERT INTO `biz_goal_daily` (`daily_id`, `goal_id`, `target_date`, `target_value`, `is_rest_day`, `remark`) VALUES
	(1203, 23, '2026-01-01', 27397.26, 0, NULL),
	(1204, 23, '2026-01-02', 27397.26, 0, NULL),
	(1205, 23, '2026-01-03', 27397.26, 0, NULL),
	(1206, 23, '2026-01-04', 27397.26, 0, NULL),
	(1207, 23, '2026-01-05', 27397.26, 0, NULL),
	(1208, 23, '2026-01-06', 27397.26, 0, NULL),
	(1209, 23, '2026-01-07', 27397.26, 0, NULL),
	(1210, 23, '2026-01-08', 27397.26, 0, NULL),
	(1211, 23, '2026-01-09', 27397.26, 0, NULL),
	(1212, 23, '2026-01-10', 27397.26, 0, NULL),
	(1213, 23, '2026-01-11', 27397.26, 0, NULL),
	(1214, 23, '2026-01-12', 27397.26, 0, NULL),
	(1215, 23, '2026-01-13', 27397.26, 0, NULL),
	(1216, 23, '2026-01-14', 27397.26, 0, NULL),
	(1217, 23, '2026-01-15', 27397.26, 0, NULL),
	(1218, 23, '2026-01-16', 27397.26, 0, NULL),
	(1219, 23, '2026-01-17', 27397.26, 0, NULL),
	(1220, 23, '2026-01-18', 27397.26, 0, NULL),
	(1221, 23, '2026-01-19', 27397.26, 0, NULL),
	(1222, 23, '2026-01-20', 27397.26, 0, NULL),
	(1223, 23, '2026-01-21', 27397.26, 0, NULL),
	(1224, 23, '2026-01-22', 27397.26, 0, NULL),
	(1225, 23, '2026-01-23', 27397.26, 0, NULL),
	(1226, 23, '2026-01-24', 27397.26, 0, NULL),
	(1227, 23, '2026-01-25', 27397.26, 0, NULL),
	(1228, 23, '2026-01-26', 27397.26, 0, NULL),
	(1229, 23, '2026-01-27', 27397.26, 0, NULL),
	(1230, 23, '2026-01-28', 27397.26, 0, NULL),
	(1231, 23, '2026-01-29', 27397.26, 0, NULL),
	(1232, 23, '2026-01-30', 27397.26, 0, NULL),
	(1233, 23, '2026-01-31', 27397.26, 0, NULL),
	(1234, 23, '2026-02-01', 27397.26, 0, NULL),
	(1235, 23, '2026-02-02', 27397.26, 0, NULL),
	(1236, 23, '2026-02-03', 27397.26, 0, NULL),
	(1237, 23, '2026-02-04', 27397.26, 0, NULL),
	(1238, 23, '2026-02-05', 27397.26, 0, NULL),
	(1239, 23, '2026-02-06', 27397.26, 0, NULL),
	(1240, 23, '2026-02-07', 27397.26, 0, NULL),
	(1241, 23, '2026-02-08', 27397.26, 0, NULL),
	(1242, 23, '2026-02-09', 27397.26, 0, NULL),
	(1243, 23, '2026-02-10', 27397.26, 0, NULL),
	(1244, 23, '2026-02-11', 27397.26, 0, NULL),
	(1245, 23, '2026-02-12', 27397.26, 0, NULL),
	(1246, 23, '2026-02-13', 27397.26, 0, NULL),
	(1247, 23, '2026-02-14', 27397.26, 0, NULL),
	(1248, 23, '2026-02-15', 27397.26, 0, NULL),
	(1249, 23, '2026-02-16', 27397.26, 0, NULL),
	(1250, 23, '2026-02-17', 27397.26, 0, NULL),
	(1251, 23, '2026-02-18', 27397.26, 0, NULL),
	(1252, 23, '2026-02-19', 27397.26, 0, NULL),
	(1253, 23, '2026-02-20', 27397.26, 0, NULL),
	(1254, 23, '2026-02-21', 27397.26, 0, NULL),
	(1255, 23, '2026-02-22', 27397.26, 0, NULL),
	(1256, 23, '2026-02-23', 27397.26, 0, NULL),
	(1257, 23, '2026-02-24', 27397.26, 0, NULL),
	(1258, 23, '2026-02-25', 27397.26, 0, NULL),
	(1259, 23, '2026-02-26', 27397.26, 0, NULL),
	(1260, 23, '2026-02-27', 27397.26, 0, NULL),
	(1261, 23, '2026-02-28', 27397.26, 0, NULL),
	(1262, 23, '2026-03-01', 27397.26, 0, NULL),
	(1263, 23, '2026-03-02', 27397.26, 0, NULL),
	(1264, 23, '2026-03-03', 27397.26, 0, NULL),
	(1265, 23, '2026-03-04', 27397.26, 0, NULL),
	(1266, 23, '2026-03-05', 27397.26, 0, NULL),
	(1267, 23, '2026-03-06', 27397.26, 0, NULL),
	(1268, 23, '2026-03-07', 27397.26, 0, NULL),
	(1269, 23, '2026-03-08', 27397.26, 0, NULL),
	(1270, 23, '2026-03-09', 27397.26, 0, NULL),
	(1271, 23, '2026-03-10', 27397.26, 0, NULL),
	(1272, 23, '2026-03-11', 27397.26, 0, NULL),
	(1273, 23, '2026-03-12', 27397.26, 0, NULL),
	(1274, 23, '2026-03-13', 27397.26, 0, NULL),
	(1275, 23, '2026-03-14', 27397.26, 0, NULL),
	(1276, 23, '2026-03-15', 27397.26, 0, NULL),
	(1277, 23, '2026-03-16', 27397.26, 0, NULL),
	(1278, 23, '2026-03-17', 27397.26, 0, NULL),
	(1279, 23, '2026-03-18', 27397.26, 0, NULL),
	(1280, 23, '2026-03-19', 27397.26, 0, NULL),
	(1281, 23, '2026-03-20', 27397.26, 0, NULL),
	(1282, 23, '2026-03-21', 27397.26, 0, NULL),
	(1283, 23, '2026-03-22', 27397.26, 0, NULL),
	(1284, 23, '2026-03-23', 27397.26, 0, NULL),
	(1285, 23, '2026-03-24', 27397.26, 0, NULL),
	(1286, 23, '2026-03-25', 27397.26, 0, NULL),
	(1287, 23, '2026-03-26', 27397.26, 0, NULL),
	(1288, 23, '2026-03-27', 27397.26, 0, NULL),
	(1289, 23, '2026-03-28', 27397.26, 0, NULL),
	(1290, 23, '2026-03-29', 27397.26, 0, NULL),
	(1291, 23, '2026-03-30', 27397.26, 0, NULL),
	(1292, 23, '2026-03-31', 27397.26, 0, NULL),
	(1293, 23, '2026-04-01', 27397.26, 0, NULL),
	(1294, 23, '2026-04-02', 27397.26, 0, NULL),
	(1295, 23, '2026-04-03', 27397.26, 0, NULL),
	(1296, 23, '2026-04-04', 27397.26, 0, NULL),
	(1297, 23, '2026-04-05', 27397.26, 0, NULL),
	(1298, 23, '2026-04-06', 27397.26, 0, NULL),
	(1299, 23, '2026-04-07', 27397.26, 0, NULL),
	(1300, 23, '2026-04-08', 27397.26, 0, NULL),
	(1301, 23, '2026-04-09', 27397.26, 0, NULL),
	(1302, 23, '2026-04-10', 27397.26, 0, NULL),
	(1303, 23, '2026-04-11', 27397.26, 0, NULL),
	(1304, 23, '2026-04-12', 27397.26, 0, NULL),
	(1305, 23, '2026-04-13', 27397.26, 0, NULL),
	(1306, 23, '2026-04-14', 27397.26, 0, NULL),
	(1307, 23, '2026-04-15', 27397.26, 0, NULL),
	(1308, 23, '2026-04-16', 27397.26, 0, NULL),
	(1309, 23, '2026-04-17', 27397.26, 0, NULL),
	(1310, 23, '2026-04-18', 27397.26, 0, NULL),
	(1311, 23, '2026-04-19', 27397.26, 0, NULL),
	(1312, 23, '2026-04-20', 27397.26, 0, NULL),
	(1313, 23, '2026-04-21', 27397.26, 0, NULL),
	(1314, 23, '2026-04-22', 27397.26, 0, NULL),
	(1315, 23, '2026-04-23', 27397.26, 0, NULL),
	(1316, 23, '2026-04-24', 27397.26, 0, NULL),
	(1317, 23, '2026-04-25', 27397.26, 0, NULL),
	(1318, 23, '2026-04-26', 27397.26, 0, NULL),
	(1319, 23, '2026-04-27', 27397.26, 0, NULL),
	(1320, 23, '2026-04-28', 27397.26, 0, NULL),
	(1321, 23, '2026-04-29', 27397.26, 0, NULL),
	(1322, 23, '2026-04-30', 27397.26, 0, NULL),
	(1323, 23, '2026-05-01', 27397.26, 0, NULL),
	(1324, 23, '2026-05-02', 27397.26, 0, NULL),
	(1325, 23, '2026-05-03', 27397.26, 0, NULL),
	(1326, 23, '2026-05-04', 27397.26, 0, NULL),
	(1327, 23, '2026-05-05', 27397.26, 0, NULL),
	(1328, 23, '2026-05-06', 27397.26, 0, NULL),
	(1329, 23, '2026-05-07', 27397.26, 0, NULL),
	(1330, 23, '2026-05-08', 27397.26, 0, NULL),
	(1331, 23, '2026-05-09', 27397.26, 0, NULL),
	(1332, 23, '2026-05-10', 27397.26, 0, NULL),
	(1333, 23, '2026-05-11', 27397.26, 0, NULL),
	(1334, 23, '2026-05-12', 27397.26, 0, NULL),
	(1335, 23, '2026-05-13', 27397.26, 0, NULL),
	(1336, 23, '2026-05-14', 27397.26, 0, NULL),
	(1337, 23, '2026-05-15', 27397.26, 0, NULL),
	(1338, 23, '2026-05-16', 27397.26, 0, NULL),
	(1339, 23, '2026-05-17', 27397.26, 0, NULL),
	(1340, 23, '2026-05-18', 27397.26, 0, NULL),
	(1341, 23, '2026-05-19', 27397.26, 0, NULL),
	(1342, 23, '2026-05-20', 27397.26, 0, NULL),
	(1343, 23, '2026-05-21', 27397.26, 0, NULL),
	(1344, 23, '2026-05-22', 27397.26, 0, NULL),
	(1345, 23, '2026-05-23', 27397.26, 0, NULL),
	(1346, 23, '2026-05-24', 27397.26, 0, NULL),
	(1347, 23, '2026-05-25', 27397.26, 0, NULL),
	(1348, 23, '2026-05-26', 27397.26, 0, NULL),
	(1349, 23, '2026-05-27', 27397.26, 0, NULL),
	(1350, 23, '2026-05-28', 27397.26, 0, NULL),
	(1351, 23, '2026-05-29', 27397.26, 0, NULL),
	(1352, 23, '2026-05-30', 27397.26, 0, NULL),
	(1353, 23, '2026-05-31', 27397.26, 0, NULL),
	(1354, 23, '2026-06-01', 27397.26, 0, NULL),
	(1355, 23, '2026-06-02', 27397.26, 0, NULL),
	(1356, 23, '2026-06-03', 27397.26, 0, NULL),
	(1357, 23, '2026-06-04', 27397.26, 0, NULL),
	(1358, 23, '2026-06-05', 27397.26, 0, NULL),
	(1359, 23, '2026-06-06', 27397.26, 0, NULL),
	(1360, 23, '2026-06-07', 27397.26, 0, NULL),
	(1361, 23, '2026-06-08', 27397.26, 0, NULL),
	(1362, 23, '2026-06-09', 27397.26, 0, NULL),
	(1363, 23, '2026-06-10', 27397.26, 0, NULL),
	(1364, 23, '2026-06-11', 27397.26, 0, NULL),
	(1365, 23, '2026-06-12', 27397.26, 0, NULL),
	(1366, 23, '2026-06-13', 27397.26, 0, NULL),
	(1367, 23, '2026-06-14', 27397.26, 0, NULL),
	(1368, 23, '2026-06-15', 27397.26, 0, NULL),
	(1369, 23, '2026-06-16', 27397.26, 0, NULL),
	(1370, 23, '2026-06-17', 27397.26, 0, NULL),
	(1371, 23, '2026-06-18', 27397.26, 0, NULL),
	(1372, 23, '2026-06-19', 27397.26, 0, NULL),
	(1373, 23, '2026-06-20', 27397.26, 0, NULL),
	(1374, 23, '2026-06-21', 27397.26, 0, NULL),
	(1375, 23, '2026-06-22', 27397.26, 0, NULL),
	(1376, 23, '2026-06-23', 27397.26, 0, NULL),
	(1377, 23, '2026-06-24', 27397.26, 0, NULL),
	(1378, 23, '2026-06-25', 27397.26, 0, NULL),
	(1379, 23, '2026-06-26', 27397.26, 0, NULL),
	(1380, 23, '2026-06-27', 27397.26, 0, NULL),
	(1381, 23, '2026-06-28', 27397.26, 0, NULL),
	(1382, 23, '2026-06-29', 27397.26, 0, NULL),
	(1383, 23, '2026-06-30', 27397.26, 0, NULL),
	(1384, 23, '2026-07-01', 27397.26, 0, NULL),
	(1385, 23, '2026-07-02', 27397.26, 0, NULL),
	(1386, 23, '2026-07-03', 27397.26, 0, NULL),
	(1387, 23, '2026-07-04', 27397.26, 0, NULL),
	(1388, 23, '2026-07-05', 27397.26, 0, NULL),
	(1389, 23, '2026-07-06', 27397.26, 0, NULL),
	(1390, 23, '2026-07-07', 27397.26, 0, NULL),
	(1391, 23, '2026-07-08', 27397.26, 0, NULL),
	(1392, 23, '2026-07-09', 27397.26, 0, NULL),
	(1393, 23, '2026-07-10', 27397.26, 0, NULL),
	(1394, 23, '2026-07-11', 27397.26, 0, NULL),
	(1395, 23, '2026-07-12', 27397.26, 0, NULL),
	(1396, 23, '2026-07-13', 27397.26, 0, NULL),
	(1397, 23, '2026-07-14', 27397.26, 0, NULL),
	(1398, 23, '2026-07-15', 27397.26, 0, NULL),
	(1399, 23, '2026-07-16', 27397.26, 0, NULL),
	(1400, 23, '2026-07-17', 27397.26, 0, NULL),
	(1401, 23, '2026-07-18', 27397.26, 0, NULL),
	(1402, 23, '2026-07-19', 27397.26, 0, NULL),
	(1403, 23, '2026-07-20', 27397.26, 0, NULL),
	(1404, 23, '2026-07-21', 27397.26, 0, NULL),
	(1405, 23, '2026-07-22', 27397.26, 0, NULL),
	(1406, 23, '2026-07-23', 27397.26, 0, NULL),
	(1407, 23, '2026-07-24', 27397.26, 0, NULL),
	(1408, 23, '2026-07-25', 27397.26, 0, NULL),
	(1409, 23, '2026-07-26', 27397.26, 0, NULL),
	(1410, 23, '2026-07-27', 27397.26, 0, NULL),
	(1411, 23, '2026-07-28', 27397.26, 0, NULL),
	(1412, 23, '2026-07-29', 27397.26, 0, NULL),
	(1413, 23, '2026-07-30', 27397.26, 0, NULL),
	(1414, 23, '2026-07-31', 27397.26, 0, NULL),
	(1415, 23, '2026-08-01', 27397.26, 0, NULL),
	(1416, 23, '2026-08-02', 27397.26, 0, NULL),
	(1417, 23, '2026-08-03', 27397.26, 0, NULL),
	(1418, 23, '2026-08-04', 27397.26, 0, NULL),
	(1419, 23, '2026-08-05', 27397.26, 0, NULL),
	(1420, 23, '2026-08-06', 27397.26, 0, NULL),
	(1421, 23, '2026-08-07', 27397.26, 0, NULL),
	(1422, 23, '2026-08-08', 27397.26, 0, NULL),
	(1423, 23, '2026-08-09', 27397.26, 0, NULL),
	(1424, 23, '2026-08-10', 27397.26, 0, NULL),
	(1425, 23, '2026-08-11', 27397.26, 0, NULL),
	(1426, 23, '2026-08-12', 27397.26, 0, NULL),
	(1427, 23, '2026-08-13', 27397.26, 0, NULL),
	(1428, 23, '2026-08-14', 27397.26, 0, NULL),
	(1429, 23, '2026-08-15', 27397.26, 0, NULL),
	(1430, 23, '2026-08-16', 27397.26, 0, NULL),
	(1431, 23, '2026-08-17', 27397.26, 0, NULL),
	(1432, 23, '2026-08-18', 27397.26, 0, NULL),
	(1433, 23, '2026-08-19', 27397.26, 0, NULL),
	(1434, 23, '2026-08-20', 27397.26, 0, NULL),
	(1435, 23, '2026-08-21', 27397.26, 0, NULL),
	(1436, 23, '2026-08-22', 27397.26, 0, NULL),
	(1437, 23, '2026-08-23', 27397.26, 0, NULL),
	(1438, 23, '2026-08-24', 27397.26, 0, NULL),
	(1439, 23, '2026-08-25', 27397.26, 0, NULL),
	(1440, 23, '2026-08-26', 27397.26, 0, NULL),
	(1441, 23, '2026-08-27', 27397.26, 0, NULL),
	(1442, 23, '2026-08-28', 27397.26, 0, NULL),
	(1443, 23, '2026-08-29', 27397.26, 0, NULL),
	(1444, 23, '2026-08-30', 27397.26, 0, NULL),
	(1445, 23, '2026-08-31', 27397.26, 0, NULL),
	(1446, 23, '2026-09-01', 27397.26, 0, NULL),
	(1447, 23, '2026-09-02', 27397.26, 0, NULL),
	(1448, 23, '2026-09-03', 27397.26, 0, NULL),
	(1449, 23, '2026-09-04', 27397.26, 0, NULL),
	(1450, 23, '2026-09-05', 27397.26, 0, NULL),
	(1451, 23, '2026-09-06', 27397.26, 0, NULL),
	(1452, 23, '2026-09-07', 27397.26, 0, NULL),
	(1453, 23, '2026-09-08', 27397.26, 0, NULL),
	(1454, 23, '2026-09-09', 27397.26, 0, NULL),
	(1455, 23, '2026-09-10', 27397.26, 0, NULL),
	(1456, 23, '2026-09-11', 27397.26, 0, NULL),
	(1457, 23, '2026-09-12', 27397.26, 0, NULL),
	(1458, 23, '2026-09-13', 27397.26, 0, NULL),
	(1459, 23, '2026-09-14', 27397.26, 0, NULL),
	(1460, 23, '2026-09-15', 27397.26, 0, NULL),
	(1461, 23, '2026-09-16', 27397.26, 0, NULL),
	(1462, 23, '2026-09-17', 27397.26, 0, NULL),
	(1463, 23, '2026-09-18', 27397.26, 0, NULL),
	(1464, 23, '2026-09-19', 27397.26, 0, NULL),
	(1465, 23, '2026-09-20', 27397.26, 0, NULL),
	(1466, 23, '2026-09-21', 27397.26, 0, NULL),
	(1467, 23, '2026-09-22', 27397.26, 0, NULL),
	(1468, 23, '2026-09-23', 27397.26, 0, NULL),
	(1469, 23, '2026-09-24', 27397.26, 0, NULL),
	(1470, 23, '2026-09-25', 27397.26, 0, NULL),
	(1471, 23, '2026-09-26', 27397.26, 0, NULL),
	(1472, 23, '2026-09-27', 27397.26, 0, NULL),
	(1473, 23, '2026-09-28', 27397.26, 0, NULL),
	(1474, 23, '2026-09-29', 27397.26, 0, NULL),
	(1475, 23, '2026-09-30', 27397.26, 0, NULL),
	(1476, 23, '2026-10-01', 27397.26, 0, NULL),
	(1477, 23, '2026-10-02', 27397.26, 0, NULL),
	(1478, 23, '2026-10-03', 27397.26, 0, NULL),
	(1479, 23, '2026-10-04', 27397.26, 0, NULL),
	(1480, 23, '2026-10-05', 27397.26, 0, NULL),
	(1481, 23, '2026-10-06', 27397.26, 0, NULL),
	(1482, 23, '2026-10-07', 27397.26, 0, NULL),
	(1483, 23, '2026-10-08', 27397.26, 0, NULL),
	(1484, 23, '2026-10-09', 27397.26, 0, NULL),
	(1485, 23, '2026-10-10', 27397.26, 0, NULL),
	(1486, 23, '2026-10-11', 27397.26, 0, NULL),
	(1487, 23, '2026-10-12', 27397.26, 0, NULL),
	(1488, 23, '2026-10-13', 27397.26, 0, NULL),
	(1489, 23, '2026-10-14', 27397.26, 0, NULL),
	(1490, 23, '2026-10-15', 27397.26, 0, NULL),
	(1491, 23, '2026-10-16', 27397.26, 0, NULL),
	(1492, 23, '2026-10-17', 27397.26, 0, NULL),
	(1493, 23, '2026-10-18', 27397.26, 0, NULL),
	(1494, 23, '2026-10-19', 27397.26, 0, NULL),
	(1495, 23, '2026-10-20', 27397.26, 0, NULL),
	(1496, 23, '2026-10-21', 27397.26, 0, NULL),
	(1497, 23, '2026-10-22', 27397.26, 0, NULL),
	(1498, 23, '2026-10-23', 27397.26, 0, NULL),
	(1499, 23, '2026-10-24', 27397.26, 0, NULL),
	(1500, 23, '2026-10-25', 27397.26, 0, NULL),
	(1501, 23, '2026-10-26', 27397.26, 0, NULL),
	(1502, 23, '2026-10-27', 27397.26, 0, NULL),
	(1503, 23, '2026-10-28', 27397.26, 0, NULL),
	(1504, 23, '2026-10-29', 27397.26, 0, NULL),
	(1505, 23, '2026-10-30', 27397.26, 0, NULL),
	(1506, 23, '2026-10-31', 27397.26, 0, NULL),
	(1507, 23, '2026-11-01', 27397.26, 0, NULL),
	(1508, 23, '2026-11-02', 27397.26, 0, NULL),
	(1509, 23, '2026-11-03', 27397.26, 0, NULL),
	(1510, 23, '2026-11-04', 27397.26, 0, NULL),
	(1511, 23, '2026-11-05', 27397.26, 0, NULL),
	(1512, 23, '2026-11-06', 27397.26, 0, NULL),
	(1513, 23, '2026-11-07', 27397.26, 0, NULL),
	(1514, 23, '2026-11-08', 27397.26, 0, NULL),
	(1515, 23, '2026-11-09', 27397.26, 0, NULL),
	(1516, 23, '2026-11-10', 27397.26, 0, NULL),
	(1517, 23, '2026-11-11', 27397.26, 0, NULL),
	(1518, 23, '2026-11-12', 27397.26, 0, NULL),
	(1519, 23, '2026-11-13', 27397.26, 0, NULL),
	(1520, 23, '2026-11-14', 27397.26, 0, NULL),
	(1521, 23, '2026-11-15', 27397.26, 0, NULL),
	(1522, 23, '2026-11-16', 27397.26, 0, NULL),
	(1523, 23, '2026-11-17', 27397.26, 0, NULL),
	(1524, 23, '2026-11-18', 27397.26, 0, NULL),
	(1525, 23, '2026-11-19', 27397.26, 0, NULL),
	(1526, 23, '2026-11-20', 27397.26, 0, NULL),
	(1527, 23, '2026-11-21', 27397.26, 0, NULL),
	(1528, 23, '2026-11-22', 27397.26, 0, NULL),
	(1529, 23, '2026-11-23', 27397.26, 0, NULL),
	(1530, 23, '2026-11-24', 27397.26, 0, NULL),
	(1531, 23, '2026-11-25', 27397.26, 0, NULL),
	(1532, 23, '2026-11-26', 27397.26, 0, NULL),
	(1533, 23, '2026-11-27', 27397.26, 0, NULL),
	(1534, 23, '2026-11-28', 27397.26, 0, NULL),
	(1535, 23, '2026-11-29', 27397.26, 0, NULL),
	(1536, 23, '2026-11-30', 27397.26, 0, NULL),
	(1537, 23, '2026-12-01', 27397.26, 0, NULL),
	(1538, 23, '2026-12-02', 27397.26, 0, NULL),
	(1539, 23, '2026-12-03', 27397.26, 0, NULL),
	(1540, 23, '2026-12-04', 27397.26, 0, NULL),
	(1541, 23, '2026-12-05', 27397.26, 0, NULL),
	(1542, 23, '2026-12-06', 27397.26, 0, NULL),
	(1543, 23, '2026-12-07', 27397.26, 0, NULL),
	(1544, 23, '2026-12-08', 27397.26, 0, NULL),
	(1545, 23, '2026-12-09', 27397.26, 0, NULL),
	(1546, 23, '2026-12-10', 27397.26, 0, NULL),
	(1547, 23, '2026-12-11', 27397.26, 0, NULL),
	(1548, 23, '2026-12-12', 27397.26, 0, NULL),
	(1549, 23, '2026-12-13', 27397.26, 0, NULL),
	(1550, 23, '2026-12-14', 27397.26, 0, NULL),
	(1551, 23, '2026-12-15', 27397.26, 0, NULL),
	(1552, 23, '2026-12-16', 27397.26, 0, NULL),
	(1553, 23, '2026-12-17', 27397.26, 0, NULL),
	(1554, 23, '2026-12-18', 27397.26, 0, NULL),
	(1555, 23, '2026-12-19', 27397.26, 0, NULL),
	(1556, 23, '2026-12-20', 27397.26, 0, NULL),
	(1557, 23, '2026-12-21', 27397.26, 0, NULL),
	(1558, 23, '2026-12-22', 27397.26, 0, NULL),
	(1559, 23, '2026-12-23', 27397.26, 0, NULL),
	(1560, 23, '2026-12-24', 27397.26, 0, NULL),
	(1561, 23, '2026-12-25', 27397.26, 0, NULL),
	(1562, 23, '2026-12-26', 27397.26, 0, NULL),
	(1563, 23, '2026-12-27', 27397.26, 0, NULL),
	(1564, 23, '2026-12-28', 27397.26, 0, NULL),
	(1565, 23, '2026-12-29', 27397.26, 0, NULL),
	(1566, 23, '2026-12-30', 27397.26, 0, NULL),
	(1567, 23, '2026-12-31', 27397.36, 0, NULL);
/*!40000 ALTER TABLE `biz_goal_daily` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_holiday 结构
DROP TABLE IF EXISTS `biz_holiday`;
CREATE TABLE IF NOT EXISTS `biz_holiday` (
  `holiday_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '假期ID',
  `holiday_name` varchar(100) NOT NULL COMMENT '假期名称(如:国庆节)',
  `start_date` date NOT NULL COMMENT '开始日期',
  `end_date` date NOT NULL COMMENT '结束日期',
  `leave_type_id` bigint(20) NOT NULL COMMENT '关联休假类型ID(法定假日/公司假期)',
  `year` int(11) NOT NULL COMMENT '年份',
  `status` char(1) NOT NULL DEFAULT '0' COMMENT '状态(0正常 1停用)',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`holiday_id`),
  KEY `idx_year` (`year`),
  KEY `idx_date` (`start_date`,`end_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='公共假期日历表';

-- 正在导出表  fuchenpro.biz_holiday 的数据：~0 rows (大约)
DELETE FROM `biz_holiday`;
/*!40000 ALTER TABLE `biz_holiday` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_holiday` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_inventory 结构
DROP TABLE IF EXISTS `biz_inventory`;
CREATE TABLE IF NOT EXISTS `biz_inventory` (
  `inventory_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '库存ID',
  `warehouse_id` bigint(20) NOT NULL DEFAULT '1' COMMENT '仓库ID',
  `product_id` bigint(20) NOT NULL COMMENT '货品ID',
  `quantity` int(11) NOT NULL DEFAULT '0' COMMENT '当前库存数量',
  `earliest_expiry` date DEFAULT NULL COMMENT '最早批次有效期至',
  `warn_qty` int(11) DEFAULT '0' COMMENT '预警数量',
  `last_stock_in_time` datetime DEFAULT NULL COMMENT '最后入库时间',
  `last_stock_out_time` datetime DEFAULT NULL COMMENT '最后出库时间',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`inventory_id`),
  UNIQUE KEY `uk_product_warehouse` (`product_id`,`warehouse_id`),
  KEY `idx_warehouse_id` (`warehouse_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='库存表';

-- 正在导出表  fuchenpro.biz_inventory 的数据：~6 rows (大约)
DELETE FROM `biz_inventory`;
/*!40000 ALTER TABLE `biz_inventory` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_inventory` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_leave 结构
DROP TABLE IF EXISTS `biz_leave`;
CREATE TABLE IF NOT EXISTS `biz_leave` (
  `leave_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '休假ID',
  `leave_no` varchar(32) NOT NULL COMMENT '休假单号(LV+YYYYMMDD+4位序号)',
  `user_id` bigint(20) NOT NULL COMMENT '员工ID',
  `user_name` varchar(50) DEFAULT '' COMMENT '员工姓名',
  `dept_id` bigint(20) DEFAULT NULL COMMENT '部门ID',
  `leave_type_id` bigint(20) NOT NULL COMMENT '休假类型ID',
  `start_date` date NOT NULL COMMENT '开始日期',
  `end_date` date NOT NULL COMMENT '结束日期',
  `start_time_type` char(1) DEFAULT '0' COMMENT '开始时段(0全天 1上午 2下午)',
  `end_time_type` char(1) DEFAULT '0' COMMENT '结束时段(0全天 1上午 2下午)',
  `leave_days` decimal(5,1) DEFAULT '1.0' COMMENT '休假天数(支持0.5天)',
  `reason` text COMMENT '事由',
  `status` char(1) NOT NULL DEFAULT '0' COMMENT '状态(0待审核 1已通过 2已拒绝 3已撤销)',
  `approver_id` bigint(20) DEFAULT NULL COMMENT '审核人ID',
  `approver_name` varchar(50) DEFAULT '' COMMENT '审核人姓名',
  `approve_time` datetime DEFAULT NULL COMMENT '审核时间',
  `approve_remark` text COMMENT '审核备注',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`leave_id`),
  UNIQUE KEY `uk_leave_no` (`leave_no`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_status` (`status`),
  KEY `idx_leave_type` (`leave_type_id`),
  KEY `idx_date_range` (`start_date`,`end_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='休假记录/请假单表';

-- 正在导出表  fuchenpro.biz_leave 的数据：~1 rows (大约)
DELETE FROM `biz_leave`;
/*!40000 ALTER TABLE `biz_leave` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_leave` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_leave_type 结构
DROP TABLE IF EXISTS `biz_leave_type`;
CREATE TABLE IF NOT EXISTS `biz_leave_type` (
  `type_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '类型ID',
  `type_name` varchar(50) NOT NULL COMMENT '类型名称',
  `type_code` varchar(50) NOT NULL COMMENT '类型代码',
  `need_approval` tinyint(1) DEFAULT '0' COMMENT '是否需审批(0否 1是)',
  `is_public` tinyint(1) DEFAULT '0' COMMENT '是否公共假期(0否 1是,影响全员)',
  `color` varchar(20) DEFAULT '#3D6DF7' COMMENT '显示颜色',
  `sort` int(11) DEFAULT '0' COMMENT '排序',
  `status` char(1) NOT NULL DEFAULT '0' COMMENT '状态(0正常 1停用)',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`type_id`),
  UNIQUE KEY `uk_type_code` (`type_code`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='休假类型配置表';

-- 正在导出表  fuchenpro.biz_leave_type 的数据：~7 rows (大约)
DELETE FROM `biz_leave_type`;
/*!40000 ALTER TABLE `biz_leave_type` DISABLE KEYS */;
INSERT INTO `biz_leave_type` (`type_id`, `type_name`, `type_code`, `need_approval`, `is_public`, `color`, `sort`, `status`, `create_by`, `create_time`, `update_by`, `update_time`) VALUES
	(1, '休息', 'rest_day', 1, 0, '#909399', 3, '0', 'admin', '2026-07-27 13:24:09', 'admin', '2026-07-27 18:18:04'),
	(2, '事假', 'personal_leave', 1, 0, '#FF9900', 0, '0', 'admin', '2026-07-27 13:24:09', 'admin', '2026-07-27 18:52:35'),
	(3, '年假', 'annual_leave', 1, 1, '#00B42A', 7, '0', 'admin', '2026-07-27 13:24:09', 'admin', '2026-07-27 18:18:47'),
	(4, '法定假日', 'statutory_holiday', 1, 1, '#F53F3F', 8, '0', 'admin', '2026-07-27 13:24:09', 'admin', '2026-07-27 18:53:16'),
	(5, '公司假期', 'company_holiday', 1, 1, '#722ED1', 4, '0', 'admin', '2026-07-27 13:24:09', 'admin', '2026-07-27 18:53:19'),
	(11, '病假', 'sick_leave', 1, 0, '#f89494', 1, '0', 'admin', '2026-07-27 18:14:40', 'admin', '2026-07-27 18:17:57'),
	(12, '丧假', 'bereavement_leave', 1, 0, '#b2caff', 5, '0', 'admin', '2026-07-27 18:15:40', 'admin', '2026-07-27 18:18:32'),
	(13, '婚假', 'marriage_leave', 1, 0, '#3D6DF7', 6, '0', 'admin', '2026-07-27 18:17:29', 'admin', '2026-07-30 21:11:49');
/*!40000 ALTER TABLE `biz_leave_type` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_message_board 结构
DROP TABLE IF EXISTS `biz_message_board`;
CREATE TABLE IF NOT EXISTS `biz_message_board` (
  `message_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '留言ID',
  `title` varchar(200) NOT NULL COMMENT '留言标题',
  `content` text NOT NULL COMMENT '留言内容',
  `create_by` varchar(64) DEFAULT NULL COMMENT '发布人',
  `create_time` datetime DEFAULT NULL COMMENT '发布时间',
  `update_by` varchar(64) DEFAULT NULL COMMENT '更新人',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`message_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='留言板帖子表';

-- 正在导出表  fuchenpro.biz_message_board 的数据：~1 rows (大约)
DELETE FROM `biz_message_board`;
/*!40000 ALTER TABLE `biz_message_board` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_message_board` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_message_board_reply 结构
DROP TABLE IF EXISTS `biz_message_board_reply`;
CREATE TABLE IF NOT EXISTS `biz_message_board_reply` (
  `reply_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '回复ID',
  `message_id` bigint(20) NOT NULL COMMENT '关联留言ID',
  `content` varchar(1000) NOT NULL COMMENT '回复内容',
  `create_by` varchar(64) DEFAULT NULL COMMENT '回复人',
  `create_time` datetime DEFAULT NULL COMMENT '回复时间',
  PRIMARY KEY (`reply_id`),
  KEY `idx_message_id` (`message_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='留言板回复表';

-- 正在导出表  fuchenpro.biz_message_board_reply 的数据：~0 rows (大约)
DELETE FROM `biz_message_board_reply`;
/*!40000 ALTER TABLE `biz_message_board_reply` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_message_board_reply` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_operation_record 结构
DROP TABLE IF EXISTS `biz_operation_record`;
CREATE TABLE IF NOT EXISTS `biz_operation_record` (
  `record_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '记录ID',
  `operation_type` char(1) NOT NULL DEFAULT '0' COMMENT '操作类型(0持卡操作1体验操作)',
  `customer_id` bigint(20) NOT NULL COMMENT '客户ID',
  `customer_name` varchar(50) DEFAULT NULL COMMENT '客户姓名',
  `package_id` bigint(20) DEFAULT NULL COMMENT '套餐ID',
  `package_no` varchar(30) DEFAULT NULL COMMENT '套餐编号',
  `operation_batch_id` varchar(32) DEFAULT NULL COMMENT '操作批次ID',
  `order_id` bigint(20) DEFAULT NULL COMMENT '关联操作订单ID',
  `plan_id` bigint(20) DEFAULT NULL COMMENT '关联方案ID(操作消耗扣减企业余存归属)',
  `package_item_id` bigint(20) DEFAULT NULL COMMENT '套餐明细ID',
  `product_name` varchar(100) DEFAULT NULL COMMENT '品项名称',
  `operation_quantity` int(11) NOT NULL DEFAULT '1' COMMENT '操作次数',
  `consume_amount` decimal(12,2) DEFAULT '0.00' COMMENT '消耗金额',
  `trial_price` decimal(12,2) DEFAULT NULL COMMENT '体验价',
  `customer_feedback` varchar(500) DEFAULT NULL COMMENT '顾客反馈',
  `satisfaction` tinyint(4) DEFAULT NULL COMMENT '满意度(1-5星)',
  `before_photo` varchar(500) DEFAULT NULL COMMENT '操作前对比照',
  `after_photo` varchar(500) DEFAULT NULL COMMENT '操作后对比照',
  `operator_user_id` bigint(20) DEFAULT NULL COMMENT '操作员工ID',
  `operator_user_name` varchar(50) DEFAULT NULL COMMENT '操作员工姓名',
  `dept_id` bigint(20) DEFAULT NULL COMMENT '所属部门ID',
  `dept_name` varchar(64) DEFAULT NULL COMMENT '所属部门名称',
  `salesperson_ids` varchar(500) DEFAULT NULL COMMENT '销售人IDs(逗号分隔)',
  `salesperson_names` varchar(500) DEFAULT NULL COMMENT '销售人姓名(逗号分隔)',
  `manager_ids` varchar(500) DEFAULT NULL COMMENT '管理人IDs(逗号分隔)',
  `manager_names` varchar(500) DEFAULT NULL COMMENT '管理人姓名(逗号分隔)',
  `operation_date` date DEFAULT NULL COMMENT '操作日期',
  `enterprise_id` bigint(20) DEFAULT NULL COMMENT '企业ID',
  `enterprise_name` varchar(100) DEFAULT NULL COMMENT '企业名称',
  `store_id` bigint(20) DEFAULT NULL COMMENT '门店ID',
  `store_name` varchar(100) DEFAULT NULL COMMENT '门店名称',
  `remark` text COMMENT '备注',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `return_order_id` bigint(20) DEFAULT NULL COMMENT '退单关联的订单ID（主订单退单生效后标记）',
  PRIMARY KEY (`record_id`),
  KEY `idx_customer_id` (`customer_id`),
  KEY `idx_package_id` (`package_id`),
  KEY `idx_operation_date` (`operation_date`),
  KEY `idx_operation_batch_id` (`operation_batch_id`),
  KEY `idx_operator_user_id` (`operator_user_id`),
  KEY `idx_plan_id` (`plan_id`),
  KEY `idx_order_id` (`order_id`),
  KEY `idx_package_item_id` (`package_item_id`),
  KEY `idx_enterprise_store` (`enterprise_id`,`store_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='操作记录表';

-- 正在导出表  fuchenpro.biz_operation_record 的数据：~0 rows (大约)
DELETE FROM `biz_operation_record`;
/*!40000 ALTER TABLE `biz_operation_record` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_operation_record` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_order_item 结构
DROP TABLE IF EXISTS `biz_order_item`;
CREATE TABLE IF NOT EXISTS `biz_order_item` (
  `item_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '明细ID',
  `order_id` bigint(20) NOT NULL COMMENT '订单ID',
  `card_item_id` bigint(20) DEFAULT NULL COMMENT '卡项ID',
  `product_name` varchar(100) NOT NULL COMMENT '品项名称',
  `quantity` int(11) NOT NULL DEFAULT '1' COMMENT '次数',
  `refunded_quantity` int(11) NOT NULL DEFAULT '0' COMMENT '累计已退数量',
  `refunded_amount` decimal(12,2) NOT NULL DEFAULT '0.00' COMMENT '累计已退金额',
  `deal_amount` decimal(12,2) DEFAULT '0.00' COMMENT '成交金额',
  `paid_amount` decimal(12,2) DEFAULT '0.00' COMMENT '实付金额',
  `unit_price` decimal(10,2) DEFAULT '0.00' COMMENT '单次价',
  `owed_amount` decimal(10,2) DEFAULT '0.00' COMMENT '欠款金额',
  `payment_method` varchar(50) DEFAULT 'cash' COMMENT '付款方式',
  `payment_details` text COMMENT '付款拆分明细JSON，如[{"method":"cash","amount":1000},{"method":"card","amount":1000}]',
  `is_our_operation` tinyint(4) NOT NULL DEFAULT '1' COMMENT '是否我们操作(0否1是)',
  `customer_feedback` varchar(500) DEFAULT NULL COMMENT '顾客反馈',
  `before_photo` varchar(500) DEFAULT NULL COMMENT '操作前对比照',
  `after_photo` varchar(500) DEFAULT NULL COMMENT '操作后对比照',
  `remark` text COMMENT '备注',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`item_id`),
  KEY `idx_order_id` (`order_id`),
  KEY `idx_card_item_id` (`card_item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='订单明细表';

-- 正在导出表  fuchenpro.biz_order_item 的数据：~9 rows (大约)
DELETE FROM `biz_order_item`;
/*!40000 ALTER TABLE `biz_order_item` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_order_item` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_order_item_payment 结构
DROP TABLE IF EXISTS `biz_order_item_payment`;
CREATE TABLE IF NOT EXISTS `biz_order_item_payment` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `item_id` bigint(20) NOT NULL COMMENT '订单明细ID',
  `method` varchar(20) NOT NULL COMMENT '付款方式: cash/card/gift',
  `slot` tinyint(4) DEFAULT NULL COMMENT 'card slot',
  `amount` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '该方式实付金额',
  `create_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_item_id` (`item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='订单明细付款方式拆分表';

-- 正在导出表  fuchenpro.biz_order_item_payment 的数据：~21 rows (大约)
DELETE FROM `biz_order_item_payment`;
/*!40000 ALTER TABLE `biz_order_item_payment` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_order_item_payment` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_order_refund 结构
DROP TABLE IF EXISTS `biz_order_refund`;
CREATE TABLE IF NOT EXISTS `biz_order_refund` (
  `refund_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '退单ID',
  `order_id` bigint(20) NOT NULL COMMENT '关联订单ID',
  `received_amount` decimal(12,2) DEFAULT '0.00' COMMENT '已收金额(换算依据)',
  `consumed_amount` decimal(12,2) DEFAULT '0.00' COMMENT '已消耗价值(换算依据)',
  `calc_amount` decimal(12,2) NOT NULL DEFAULT '0.00' COMMENT '默认换算退款额',
  `refund_amount` decimal(12,2) NOT NULL COMMENT '实际退款金额(微调后)',
  `refund_reason` varchar(500) NOT NULL COMMENT '退单原因',
  `status` char(1) NOT NULL DEFAULT '0' COMMENT '状态:0=申请中,1=企业已审,2=已生效,3=已撤回',
  `apply_by` varchar(64) DEFAULT NULL COMMENT '申请人',
  `apply_time` datetime DEFAULT NULL COMMENT '申请时间',
  `enterprise_audit_by` varchar(64) DEFAULT NULL COMMENT '企业审核人',
  `enterprise_audit_time` datetime DEFAULT NULL COMMENT '企业审核时间',
  `finance_audit_by` varchar(64) DEFAULT NULL COMMENT '财务审核人',
  `finance_audit_time` datetime DEFAULT NULL COMMENT '财务审核时间',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`refund_id`),
  KEY `idx_order_id` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='订单退单记录';

-- 正在导出表  fuchenpro.biz_order_refund 的数据：~1 rows (大约)
DELETE FROM `biz_order_refund`;
/*!40000 ALTER TABLE `biz_order_refund` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_order_refund` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_order_refund_item 结构
DROP TABLE IF EXISTS `biz_order_refund_item`;
CREATE TABLE IF NOT EXISTS `biz_order_refund_item` (
  `refund_item_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '明细ID',
  `refund_id` bigint(20) NOT NULL COMMENT '关联退单ID',
  `order_item_id` bigint(20) NOT NULL COMMENT '关联订单品项ID',
  `card_item_id` bigint(20) DEFAULT NULL COMMENT '卡项ID(快照)',
  `product_name` varchar(255) DEFAULT NULL COMMENT '品项名称(快照)',
  `unit_price` decimal(12,2) DEFAULT NULL COMMENT '单价(快照)',
  `quantity` int(11) DEFAULT '0' COMMENT '购买数量(快照)',
  `used_quantity` int(11) DEFAULT '0' COMMENT '已消耗次数(快照)',
  `refund_quantity` int(11) NOT NULL DEFAULT '0' COMMENT '本次退数量',
  `refund_amount` decimal(12,2) NOT NULL DEFAULT '0.00' COMMENT '本次退金额（退数量×实付单价）',
  `consumed_amount` decimal(12,2) DEFAULT '0.00' COMMENT '已消耗价值(快照)',
  PRIMARY KEY (`refund_item_id`),
  KEY `idx_refund_id` (`refund_id`),
  KEY `idx_order_item_id` (`order_item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='订单退单换算明细';

-- 正在导出表  fuchenpro.biz_order_refund_item 的数据：~2 rows (大约)
DELETE FROM `biz_order_refund_item`;
/*!40000 ALTER TABLE `biz_order_refund_item` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_order_refund_item` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_package_item 结构
DROP TABLE IF EXISTS `biz_package_item`;
CREATE TABLE IF NOT EXISTS `biz_package_item` (
  `package_item_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '套餐明细ID',
  `package_id` bigint(20) NOT NULL COMMENT '套餐ID',
  `card_item_id` bigint(20) DEFAULT NULL COMMENT '卡项ID',
  `product_name` varchar(100) NOT NULL COMMENT '品项名称',
  `unit_price` decimal(12,2) DEFAULT '0.00' COMMENT '单次价格',
  `plan_price` decimal(12,2) DEFAULT '0.00' COMMENT '方案总价',
  `deal_price` decimal(12,2) DEFAULT '0.00' COMMENT '成交金额',
  `paid_amount` decimal(12,2) DEFAULT '0.00' COMMENT '实付金额',
  `owed_amount` decimal(12,2) DEFAULT '0.00' COMMENT '欠款金额',
  `total_quantity` int(11) NOT NULL DEFAULT '0' COMMENT '总次数',
  `used_quantity` int(11) NOT NULL DEFAULT '0' COMMENT '已用次数',
  `remaining_quantity` int(11) NOT NULL DEFAULT '0' COMMENT '剩余次数',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  PRIMARY KEY (`package_item_id`),
  KEY `idx_package_id` (`package_id`),
  KEY `idx_card_item_id` (`card_item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='套餐明细表';

-- 正在导出表  fuchenpro.biz_package_item 的数据：~9 rows (大约)
DELETE FROM `biz_package_item`;
/*!40000 ALTER TABLE `biz_package_item` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_package_item` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_plan 结构
DROP TABLE IF EXISTS `biz_plan`;
CREATE TABLE IF NOT EXISTS `biz_plan` (
  `plan_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `plan_no` varchar(30) NOT NULL COMMENT '方案编号',
  `enterprise_id` bigint(20) NOT NULL COMMENT '企业ID',
  `plan_name` varchar(100) NOT NULL COMMENT '方案名称',
  `plan_type` char(1) NOT NULL DEFAULT '1' COMMENT '方案类型(1预付方案 2订单方案)',
  `commission_rate` decimal(5,2) DEFAULT '0.00' COMMENT '分成比例(%)',
  `plan_amount` decimal(12,2) DEFAULT '0.00' COMMENT '方案金额(店家付款)',
  `gift_amount` decimal(12,2) DEFAULT '0.00' COMMENT '配赠金额',
  `shipped_amount` decimal(12,2) DEFAULT '0.00' COMMENT '已出金额',
  `operation_consumed_amount` decimal(12,2) NOT NULL DEFAULT '0.00' COMMENT '操作消耗累计(下店操作订单双审通过后扣减)',
  `refund_recycled_amount` decimal(12,2) NOT NULL DEFAULT '0.00' COMMENT '退款回收额度（订单退款生效时回收）',
  `remaining_amount` decimal(12,2) DEFAULT '0.00' COMMENT '剩余金额',
  `effective_date` date DEFAULT NULL COMMENT '生效日期',
  `expiry_date` date DEFAULT NULL COMMENT '失效日期',
  `audit_status` char(1) DEFAULT '0' COMMENT '审核状态(0草稿 1待审核 2已审核 3已完成 4已驳回)',
  `audit_by` varchar(64) DEFAULT NULL COMMENT '审核人',
  `audit_time` datetime DEFAULT NULL COMMENT '审核时间',
  `audit_remark` varchar(500) DEFAULT NULL COMMENT '审核备注',
  `submit_by` varchar(64) DEFAULT NULL COMMENT '提交审核人',
  `submit_time` datetime DEFAULT NULL COMMENT '提交审核时间',
  `status_change_by` varchar(64) DEFAULT NULL COMMENT '状态变更人',
  `status_change_time` datetime DEFAULT NULL COMMENT '状态变更时间',
  `status` char(1) DEFAULT '0' COMMENT '启用状态(0启用 1停用)',
  `remark` text COMMENT '备注',
  `create_by` varchar(64) DEFAULT NULL COMMENT '创建者',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT NULL COMMENT '更新者',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `remaining_action` varchar(20) DEFAULT NULL COMMENT '剩余额度处理方式(REFUND退款/WRITE_OFF核销,NULL未处理)',
  `refund_amount` decimal(12,2) DEFAULT '0.00' COMMENT '退款金额(剩余额度×折扣率)',
  `remaining_action_time` datetime DEFAULT NULL COMMENT '处理时间',
  `remaining_action_by` varchar(64) DEFAULT NULL COMMENT '处理人',
  `remaining_action_remark` varchar(500) DEFAULT NULL COMMENT '处理说明',
  `dept_id` bigint(20) DEFAULT NULL COMMENT '所属部门ID',
  `dept_name` varchar(64) DEFAULT NULL COMMENT '所属部门名称',
  `salesperson_ids` varchar(500) DEFAULT NULL COMMENT '销售人IDs(逗号分隔)',
  `salesperson_names` varchar(500) DEFAULT NULL COMMENT '销售人姓名(逗号分隔)',
  `manager_ids` varchar(500) DEFAULT NULL COMMENT '管理人IDs(逗号分隔)',
  `manager_names` varchar(500) DEFAULT NULL COMMENT '管理人姓名(逗号分隔)',
  PRIMARY KEY (`plan_id`),
  UNIQUE KEY `uk_plan_no` (`plan_no`),
  KEY `idx_enterprise_id` (`enterprise_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='方案表';

-- 正在导出表  fuchenpro.biz_plan 的数据：~4 rows (大约)
DELETE FROM `biz_plan`;
/*!40000 ALTER TABLE `biz_plan` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_plan` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_plan_item 结构
DROP TABLE IF EXISTS `biz_plan_item`;
CREATE TABLE IF NOT EXISTS `biz_plan_item` (
  `item_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `plan_id` bigint(20) NOT NULL COMMENT '方案ID',
  `product_id` bigint(20) DEFAULT NULL COMMENT '货品ID',
  `product_name` varchar(100) DEFAULT NULL COMMENT '货品名称',
  `supplier_id` bigint(20) DEFAULT NULL COMMENT '供货商ID',
  `supplier_name` varchar(100) DEFAULT NULL COMMENT '供货商名称',
  `unit_type` char(1) DEFAULT '1' COMMENT '单位类型(1主单位整 2副单位拆)',
  `pack_qty` int(11) DEFAULT '1' COMMENT '换算比例',
  `quantity` int(11) DEFAULT '0' COMMENT '数量(最小单位)',
  `spec` varchar(20) DEFAULT NULL COMMENT '规格',
  `sale_price` decimal(10,2) DEFAULT '0.00' COMMENT '单价',
  `consume_unit_price` decimal(10,2) DEFAULT NULL COMMENT '实付分摊单价（发货消耗扣减用）；NULL按货值价扣减',
  `amount` decimal(12,2) DEFAULT '0.00' COMMENT '总金额',
  `shipped_quantity` int(11) DEFAULT '0' COMMENT '已出数量',
  `remaining_quantity` int(11) DEFAULT '0' COMMENT '剩余数量',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  PRIMARY KEY (`item_id`),
  KEY `idx_plan_id` (`plan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='方案配赠明细表';

-- 正在导出表  fuchenpro.biz_plan_item 的数据：~1 rows (大约)
DELETE FROM `biz_plan_item`;
/*!40000 ALTER TABLE `biz_plan_item` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_plan_item` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_plan_ledger 结构
DROP TABLE IF EXISTS `biz_plan_ledger`;
CREATE TABLE IF NOT EXISTS `biz_plan_ledger` (
  `ledger_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '流水ID',
  `plan_id` bigint(20) NOT NULL COMMENT '方案ID',
  `plan_no` varchar(30) DEFAULT NULL COMMENT '方案编号',
  `change_type` char(1) NOT NULL COMMENT '1=发货消耗 2=操作消耗 3=出库回滚 4=操作回滚 5=退款回收 6=手工调整 7=剩余额度处理',
  `amount` decimal(12,2) NOT NULL DEFAULT '0.00' COMMENT '变动金额：正=消耗/回收，负=回滚/返还',
  `related_type` varchar(20) DEFAULT NULL COMMENT '关联单据类型：stockOut/operation/orderRefund/manual/remaining',
  `related_id` bigint(20) DEFAULT NULL COMMENT '关联单据ID',
  `before_amount` decimal(12,2) DEFAULT NULL COMMENT '变动前剩余',
  `after_amount` decimal(12,2) DEFAULT NULL COMMENT '变动后剩余',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  `create_by` varchar(64) DEFAULT NULL COMMENT '操作人',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`ledger_id`),
  KEY `idx_plan_id` (`plan_id`),
  KEY `idx_related` (`related_type`,`related_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='方案额度变动流水（发货消耗/操作消耗/回滚/退款回收/手工调整）';

-- 正在导出表  fuchenpro.biz_plan_ledger 的数据：~0 rows (大约)
DELETE FROM `biz_plan_ledger`;
/*!40000 ALTER TABLE `biz_plan_ledger` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_plan_ledger` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_plan_order 结构
DROP TABLE IF EXISTS `biz_plan_order`;
CREATE TABLE IF NOT EXISTS `biz_plan_order` (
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
  KEY `idx_plan_id` (`plan_id`),
  KEY `idx_order_no` (`order_no`),
  KEY `idx_customer_id` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='订单方案-订单关联表';

-- 正在导出表  fuchenpro.biz_plan_order 的数据：~0 rows (大约)
DELETE FROM `biz_plan_order`;
/*!40000 ALTER TABLE `biz_plan_order` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_plan_order` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_product 结构
DROP TABLE IF EXISTS `biz_product`;
CREATE TABLE IF NOT EXISTS `biz_product` (
  `product_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '货品ID',
  `product_name` varchar(100) NOT NULL COMMENT '品名',
  `product_code` varchar(50) NOT NULL COMMENT '货品编码',
  `supplier_id` bigint(20) DEFAULT NULL COMMENT '供货商ID',
  `spec` char(1) DEFAULT NULL COMMENT '副单位/规格(字典biz_product_spec)',
  `pack_qty` int(11) DEFAULT '1' COMMENT '换算比例(1主单位=多少副单位)',
  `category` char(1) NOT NULL DEFAULT '1' COMMENT '类别(1院装-面部 2院装-身体 3仪器-面部 4仪器-身体 5家居-面部 6家居-身体)',
  `unit` char(1) DEFAULT NULL COMMENT '主单位(字典biz_product_unit)',
  `purchase_price` decimal(10,2) DEFAULT '0.00' COMMENT '进货价',
  `sale_price` decimal(10,2) DEFAULT '0.00' COMMENT '出货价',
  `sale_price_spec` decimal(10,2) DEFAULT '0.00' COMMENT '出货价(按副单位)',
  `shelf_life_days` int(11) DEFAULT NULL COMMENT '保质期(天)',
  `has_expiry` char(1) DEFAULT '0' COMMENT '是否有有效期(0否 1是)',
  `warn_qty` int(11) DEFAULT '0' COMMENT '库存预警数量',
  `status` char(1) NOT NULL DEFAULT '0' COMMENT '状态(0正常 1停用)',
  `remark` text COMMENT '备注',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`product_id`),
  UNIQUE KEY `uk_product_code` (`product_code`),
  KEY `idx_product_name` (`product_name`),
  KEY `idx_supplier_id` (`supplier_id`),
  KEY `idx_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='货品表';

-- 正在导出表  fuchenpro.biz_product 的数据：~3 rows (大约)
DELETE FROM `biz_product`;
/*!40000 ALTER TABLE `biz_product` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_product` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_repayment_record 结构
DROP TABLE IF EXISTS `biz_repayment_record`;
CREATE TABLE IF NOT EXISTS `biz_repayment_record` (
  `repayment_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '还款ID',
  `repayment_no` varchar(50) DEFAULT NULL COMMENT '还款编号',
  `customer_id` bigint(20) DEFAULT NULL COMMENT '客户ID',
  `customer_name` varchar(100) DEFAULT NULL COMMENT '客户名称',
  `package_id` bigint(20) DEFAULT NULL COMMENT '套餐ID（还款来源）',
  `package_no` varchar(50) DEFAULT NULL COMMENT '套餐编号',
  `package_name` varchar(200) DEFAULT NULL COMMENT '套餐名称',
  `order_id` bigint(20) DEFAULT NULL COMMENT '原订单ID',
  `order_no` varchar(50) DEFAULT NULL COMMENT '原订单编号',
  `repayment_order_id` bigint(20) DEFAULT NULL COMMENT '还款订单ID',
  `repayment_amount` decimal(12,2) DEFAULT '0.00' COMMENT '还款金额',
  `repayment_type` char(1) DEFAULT '1' COMMENT '还款类型：1-套餐还款 2-订单还款',
  `payment_method` varchar(50) DEFAULT NULL COMMENT '支付方式',
  `status` char(1) DEFAULT '0' COMMENT '状态：0-待审核 1-已审核 2-已取消',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  `enterprise_id` bigint(20) DEFAULT NULL COMMENT '企业ID',
  `enterprise_name` varchar(100) DEFAULT NULL COMMENT '企业名称',
  `store_id` bigint(20) DEFAULT NULL COMMENT '门店ID',
  `store_name` varchar(100) DEFAULT NULL COMMENT '门店名称',
  `create_by` varchar(64) DEFAULT NULL COMMENT '创建者',
  `creator_user_id` bigint(20) DEFAULT NULL COMMENT '创建用户ID',
  `creator_user_name` varchar(64) DEFAULT NULL COMMENT '创建用户名称',
  `dept_id` bigint(20) DEFAULT NULL COMMENT '所属部门ID',
  `dept_name` varchar(64) DEFAULT NULL COMMENT '所属部门名称',
  `salesperson_ids` varchar(500) DEFAULT NULL COMMENT '销售人IDs(逗号分隔)',
  `salesperson_names` varchar(500) DEFAULT NULL COMMENT '销售人姓名(逗号分隔)',
  `manager_ids` varchar(500) DEFAULT NULL COMMENT '管理人IDs(逗号分隔)',
  `manager_names` varchar(500) DEFAULT NULL COMMENT '管理人姓名(逗号分隔)',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT NULL COMMENT '更新者',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `audit_by` varchar(64) DEFAULT NULL COMMENT '审核人',
  `audit_time` datetime DEFAULT NULL COMMENT '审核时间',
  PRIMARY KEY (`repayment_id`),
  KEY `idx_customer_id` (`customer_id`),
  KEY `idx_package_id` (`package_id`),
  KEY `idx_order_id` (`order_id`),
  KEY `idx_create_time` (`create_time`),
  KEY `idx_enterprise_store` (`enterprise_id`,`store_id`),
  KEY `idx_order_no` (`order_no`),
  KEY `idx_package_no` (`package_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='还款记录表';

-- 正在导出表  fuchenpro.biz_repayment_record 的数据：~0 rows (大约)
DELETE FROM `biz_repayment_record`;
/*!40000 ALTER TABLE `biz_repayment_record` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_repayment_record` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_rest_day 结构
DROP TABLE IF EXISTS `biz_rest_day`;
CREATE TABLE IF NOT EXISTS `biz_rest_day` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) NOT NULL COMMENT '员工ID',
  `rest_date` date NOT NULL COMMENT '休息日期',
  `source_type` varchar(20) NOT NULL DEFAULT 'custom' COMMENT '来源(custom自定义/plan方案/leave请假)',
  `source_id` bigint(20) DEFAULT NULL COMMENT '来源记录ID(plan_id或leave_id)',
  `type_id` bigint(20) DEFAULT NULL COMMENT '休假类型ID(关联biz_leave_type)',
  `type_name` varchar(50) DEFAULT '自定义' COMMENT '类型名称',
  `color` varchar(20) DEFAULT '#00B42A' COMMENT '显示颜色',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_date_source` (`user_id`,`rest_date`,`source_type`),
  KEY `idx_source` (`source_type`,`source_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='统一休息日表';

-- 正在导出表  fuchenpro.biz_rest_day 的数据：~0 rows (大约)
DELETE FROM `biz_rest_day`;
/*!40000 ALTER TABLE `biz_rest_day` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_rest_day` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_rest_plan 结构
DROP TABLE IF EXISTS `biz_rest_plan`;
CREATE TABLE IF NOT EXISTS `biz_rest_plan` (
  `plan_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '方案ID',
  `plan_name` varchar(100) NOT NULL COMMENT '方案名称',
  `monday` char(1) DEFAULT '0' COMMENT '周一(0上班 1休息)',
  `tuesday` char(1) DEFAULT '0',
  `wednesday` char(1) DEFAULT '0',
  `thursday` char(1) DEFAULT '0',
  `friday` char(1) DEFAULT '0',
  `saturday` char(1) DEFAULT '1',
  `sunday` char(1) DEFAULT '1',
  `effective_date` date NOT NULL COMMENT '生效日期',
  `user_ids` text COMMENT '关联员工ID(逗号分隔)',
  `user_names` text COMMENT '关联员工姓名(逗号分隔，冗余)',
  `status` char(1) NOT NULL DEFAULT '0' COMMENT '状态(0有效 1停用)',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`plan_id`),
  KEY `idx_effective_date` (`effective_date`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='休息日方案表';

-- 正在导出表  fuchenpro.biz_rest_plan 的数据：~0 rows (大约)
DELETE FROM `biz_rest_plan`;
/*!40000 ALTER TABLE `biz_rest_plan` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_rest_plan` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_sales_order 结构
DROP TABLE IF EXISTS `biz_sales_order`;
CREATE TABLE IF NOT EXISTS `biz_sales_order` (
  `order_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '订单ID',
  `order_no` varchar(30) NOT NULL COMMENT '订单编号',
  `customer_id` bigint(20) NOT NULL COMMENT '客户ID',
  `customer_name` varchar(50) DEFAULT NULL COMMENT '客户姓名',
  `enterprise_id` bigint(20) NOT NULL COMMENT '企业ID',
  `enterprise_name` varchar(100) DEFAULT NULL COMMENT '企业名称',
  `store_id` bigint(20) DEFAULT NULL COMMENT '门店ID',
  `plan_id` bigint(20) DEFAULT NULL COMMENT '关联方案ID(source_type=1操作订单扣减企业余存归属)',
  `store_name` varchar(100) DEFAULT NULL COMMENT '门店名称',
  `store_dealer` varchar(100) DEFAULT NULL COMMENT '门店成交人',
  `salesperson_ids` varchar(500) DEFAULT NULL COMMENT '销售人IDs(逗号分隔)',
  `salesperson_names` varchar(500) DEFAULT NULL COMMENT '销售人姓名(逗号分隔)',
  `manager_ids` varchar(500) DEFAULT NULL COMMENT '管理人IDs(逗号分隔)',
  `manager_names` varchar(500) DEFAULT NULL COMMENT '管理人姓名(逗号分隔)',
  `dept_id` bigint(20) DEFAULT NULL COMMENT '所属部门ID',
  `dept_name` varchar(64) DEFAULT NULL COMMENT '所属部门名称',
  `deal_amount` decimal(12,2) DEFAULT '0.00' COMMENT '成交总金额',
  `paid_amount` decimal(12,2) DEFAULT '0.00' COMMENT '实付金额',
  `owed_amount` decimal(12,2) DEFAULT '0.00' COMMENT '欠款金额',
  `order_status` char(1) NOT NULL DEFAULT '0' COMMENT '订单状态(0待确认 1企业已审 2财务已审 4已取消 5已退款)',
  `source_type` char(1) NOT NULL DEFAULT '0' COMMENT '来源类型（0开单 1操作 2还款 3手动）',
  `package_name` varchar(200) DEFAULT '' COMMENT '套餐名称',
  `enterprise_audit_status` char(1) NOT NULL DEFAULT '0' COMMENT '企业审核(0未审核1已审核)',
  `finance_audit_status` char(1) NOT NULL DEFAULT '0' COMMENT '财务审核(0未审核1已审核)',
  `enterprise_audit_by` varchar(64) DEFAULT NULL COMMENT '企业审核人',
  `enterprise_audit_time` datetime DEFAULT NULL COMMENT '企业审核时间',
  `finance_audit_by` varchar(64) DEFAULT NULL COMMENT '财务审核人',
  `finance_audit_time` datetime DEFAULT NULL COMMENT '财务审核时间',
  `creator_user_id` bigint(20) DEFAULT NULL COMMENT '开单员工ID',
  `creator_user_name` varchar(50) DEFAULT NULL COMMENT '开单员工姓名',
  `remark` text COMMENT '备注',
  `customer_feedback` varchar(500) DEFAULT NULL COMMENT '顾客反馈',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `refund_status` char(1) DEFAULT '0' COMMENT '退单状态(0无 1申请中 2企业已审 3已生效 4部分退款可再退)',
  `refund_amount` decimal(12,2) DEFAULT NULL COMMENT '退款金额(生效后)',
  `based_return_id` bigint(20) DEFAULT NULL COMMENT '重新开单来源退单ID',
  `plan_selectable` tinyint(1) NOT NULL DEFAULT '1' COMMENT '是否可生成订单方案(1=是 0=否)',
  PRIMARY KEY (`order_id`),
  UNIQUE KEY `uk_order_no` (`order_no`),
  KEY `idx_store_id` (`store_id`),
  KEY `idx_order_status` (`order_status`),
  KEY `idx_create_time` (`create_time`),
  KEY `idx_plan_id` (`plan_id`),
  KEY `idx_enterprise_create` (`enterprise_id`,`create_time`),
  KEY `idx_customer_create` (`customer_id`,`create_time`),
  KEY `idx_creator_create` (`creator_user_id`,`create_time`),
  KEY `idx_dept_id` (`dept_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='销售订单表';

-- 正在导出表  fuchenpro.biz_sales_order 的数据：~6 rows (大约)
DELETE FROM `biz_sales_order`;
/*!40000 ALTER TABLE `biz_sales_order` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_sales_order` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_schedule 结构
DROP TABLE IF EXISTS `biz_schedule`;
CREATE TABLE IF NOT EXISTS `biz_schedule` (
  `schedule_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '行程ID',
  `user_id` bigint(20) NOT NULL COMMENT '员工ID',
  `user_name` varchar(50) DEFAULT NULL COMMENT '员工姓名',
  `enterprise_id` bigint(20) NOT NULL COMMENT '企业ID',
  `enterprise_name` varchar(100) DEFAULT NULL COMMENT '企业名称',
  `schedule_date` date NOT NULL COMMENT '行程日期',
  `purpose` char(1) NOT NULL COMMENT '下店目的(1爆卡 2销售 3售后 4业务)',
  `remark` text COMMENT '备注',
  `status` char(1) NOT NULL DEFAULT '1' COMMENT '状态(1已预约 2服务中 3已完成 4已取消)',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`schedule_id`),
  KEY `idx_schedule_date` (`schedule_date`),
  KEY `idx_user_date` (`user_id`,`schedule_date`),
  KEY `idx_enterprise_date` (`enterprise_id`,`schedule_date`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='行程安排表';

-- 正在导出表  fuchenpro.biz_schedule 的数据：~0 rows (大约)
DELETE FROM `biz_schedule`;
/*!40000 ALTER TABLE `biz_schedule` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_schedule` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_stock_check 结构
DROP TABLE IF EXISTS `biz_stock_check`;
CREATE TABLE IF NOT EXISTS `biz_stock_check` (
  `stock_check_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '盘点单ID',
  `stock_check_no` varchar(30) NOT NULL COMMENT '盘点单号',
  `warehouse_id` bigint(20) DEFAULT NULL COMMENT '仓库ID',
  `check_date` date DEFAULT NULL COMMENT '盘点日期',
  `total_quantity` int(11) DEFAULT '0' COMMENT '盘点总数量',
  `total_diff_quantity` int(11) DEFAULT '0' COMMENT '差异数量合计',
  `operator_id` bigint(20) DEFAULT NULL COMMENT '操作人ID',
  `operator_name` varchar(50) DEFAULT NULL COMMENT '操作人姓名',
  `status` char(1) NOT NULL DEFAULT '0' COMMENT '状态(0待确认 1已确认)',
  `remark` text COMMENT '备注',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`stock_check_id`),
  UNIQUE KEY `uk_stock_check_no` (`stock_check_no`),
  KEY `idx_check_date` (`check_date`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='盘点单主表';

-- 正在导出表  fuchenpro.biz_stock_check 的数据：~2 rows (大约)
DELETE FROM `biz_stock_check`;
/*!40000 ALTER TABLE `biz_stock_check` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_stock_check` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_stock_check_item 结构
DROP TABLE IF EXISTS `biz_stock_check_item`;
CREATE TABLE IF NOT EXISTS `biz_stock_check_item` (
  `item_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '明细ID',
  `stock_check_id` bigint(20) NOT NULL COMMENT '盘点单ID',
  `product_id` bigint(20) NOT NULL COMMENT '货品ID',
  `product_name` varchar(100) DEFAULT NULL COMMENT '货品名称',
  `spec` varchar(100) DEFAULT NULL COMMENT '规格',
  `unit` varchar(20) DEFAULT NULL COMMENT '单位',
  `unit_type` char(1) DEFAULT '1' COMMENT '单位类型(1主单位 2副单位)',
  `pack_qty` int(11) DEFAULT '1' COMMENT '换算比例',
  `original_quantity` int(11) DEFAULT NULL COMMENT '原始数量(换算前)',
  `system_quantity` int(11) NOT NULL DEFAULT '0' COMMENT '系统库存数量',
  `actual_quantity` int(11) NOT NULL DEFAULT '0' COMMENT '实际盘点数量',
  `diff_quantity` int(11) NOT NULL DEFAULT '0' COMMENT '差异数量',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  `production_date` date DEFAULT NULL COMMENT '生产日期',
  `expiry_date` date DEFAULT NULL COMMENT '到期日期',
  PRIMARY KEY (`item_id`),
  KEY `idx_stock_check_id` (`stock_check_id`),
  KEY `idx_product_id` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='盘点单明细表';

-- 正在导出表  fuchenpro.biz_stock_check_item 的数据：~6 rows (大约)
DELETE FROM `biz_stock_check_item`;
/*!40000 ALTER TABLE `biz_stock_check_item` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_stock_check_item` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_stock_in 结构
DROP TABLE IF EXISTS `biz_stock_in`;
CREATE TABLE IF NOT EXISTS `biz_stock_in` (
  `stock_in_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '入库单ID',
  `stock_in_no` varchar(30) NOT NULL COMMENT '入库单号',
  `stock_in_type` char(1) NOT NULL DEFAULT '1' COMMENT '入库类型(1采购入库 2退货入库 3其他入库)',
  `warehouse_id` bigint(20) DEFAULT NULL COMMENT '仓库ID',
  `total_quantity` int(11) DEFAULT '0' COMMENT '总数量',
  `total_amount` decimal(12,2) DEFAULT '0.00' COMMENT '总金额',
  `stock_in_date` date DEFAULT NULL COMMENT '入库日期',
  `operator_id` bigint(20) DEFAULT NULL COMMENT '操作人ID',
  `operator_name` varchar(50) DEFAULT NULL COMMENT '操作人姓名',
  `status` char(1) NOT NULL DEFAULT '0' COMMENT '状态(0待确认 1已确认)',
  `remark` text COMMENT '备注',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`stock_in_id`),
  UNIQUE KEY `uk_stock_in_no` (`stock_in_no`),
  KEY `idx_stock_in_date` (`stock_in_date`),
  KEY `idx_status` (`status`),
  KEY `idx_warehouse_id` (`warehouse_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='入库单主表';

-- 正在导出表  fuchenpro.biz_stock_in 的数据：~0 rows (大约)
DELETE FROM `biz_stock_in`;
/*!40000 ALTER TABLE `biz_stock_in` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_stock_in` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_stock_in_item 结构
DROP TABLE IF EXISTS `biz_stock_in_item`;
CREATE TABLE IF NOT EXISTS `biz_stock_in_item` (
  `item_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '明细ID',
  `stock_in_id` bigint(20) NOT NULL COMMENT '入库单ID',
  `warehouse_id` bigint(20) DEFAULT NULL COMMENT '仓库ID',
  `product_id` bigint(20) NOT NULL COMMENT '货品ID',
  `product_name` varchar(100) DEFAULT NULL COMMENT '货品名称',
  `supplier_id` bigint(20) DEFAULT NULL COMMENT '供货商ID',
  `supplier_name` varchar(100) DEFAULT NULL COMMENT '供货商名称',
  `spec` varchar(100) DEFAULT NULL COMMENT '规格',
  `unit` varchar(20) DEFAULT NULL COMMENT '单位',
  `pack_qty` int(11) DEFAULT '1' COMMENT '换算比例',
  `unit_type` char(1) DEFAULT '1' COMMENT '单位类型(1主单位 2副单位)',
  `original_quantity` int(11) DEFAULT NULL COMMENT '原始数量(换算前)',
  `quantity` int(11) NOT NULL DEFAULT '0' COMMENT '入库数量',
  `purchase_price` decimal(10,2) DEFAULT '0.00' COMMENT '进货单价',
  `amount` decimal(12,2) DEFAULT '0.00' COMMENT '金额',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  `production_date` date DEFAULT NULL COMMENT '生产日期',
  `expiry_date` date DEFAULT NULL COMMENT '有效期至',
  `shipped_quantity` decimal(10,2) DEFAULT '0.00' COMMENT '已出库数量',
  PRIMARY KEY (`item_id`),
  KEY `idx_stock_in_id` (`stock_in_id`),
  KEY `idx_product_id` (`product_id`),
  KEY `idx_wh_product_expiry` (`warehouse_id`,`product_id`,`expiry_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='入库单明细表';

-- 正在导出表  fuchenpro.biz_stock_in_item 的数据：~0 rows (大约)
DELETE FROM `biz_stock_in_item`;
/*!40000 ALTER TABLE `biz_stock_in_item` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_stock_in_item` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_stock_out 结构
DROP TABLE IF EXISTS `biz_stock_out`;
CREATE TABLE IF NOT EXISTS `biz_stock_out` (
  `stock_out_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '出库单ID',
  `stock_out_no` varchar(30) NOT NULL COMMENT '出库单号',
  `stock_out_type` char(1) NOT NULL DEFAULT '1' COMMENT '出库类型(1销售出库 2调拨出库 3其他出库)',
  `warehouse_id` bigint(20) DEFAULT NULL COMMENT '仓库ID',
  `out_target_type` varchar(1) NOT NULL DEFAULT '1' COMMENT '出库对象类型（1-企业出库 2-员工领用）',
  `plan_id` bigint(20) DEFAULT NULL COMMENT '关联方案ID',
  `enterprise_id` bigint(20) DEFAULT NULL COMMENT '出库企业ID',
  `enterprise_name` varchar(100) DEFAULT NULL COMMENT '出库企业名称',
  `contact_person` varchar(50) DEFAULT NULL COMMENT '收货人',
  `contact_phone` varchar(50) DEFAULT NULL COMMENT '收货电话',
  `shipping_address` varchar(255) DEFAULT NULL COMMENT '收货地址',
  `address_id` bigint(20) DEFAULT NULL COMMENT '收货地址ID(来源地址池，可空)',
  `logistics_company` varchar(100) DEFAULT NULL COMMENT '物流公司',
  `logistics_no` varchar(100) DEFAULT NULL COMMENT '物流单号',
  `shipment_date` datetime DEFAULT NULL COMMENT '发货日期',
  `receipt_date` datetime DEFAULT NULL COMMENT '收货日期',
  `shipment_images` text COMMENT '发货图片(JSON数组)',
  `contact_employee_id` int(11) DEFAULT NULL COMMENT '对接员工ID',
  `contact_employee_name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT '对接员工姓名',
  `responsible_id` bigint(20) DEFAULT NULL COMMENT '负责员工ID',
  `responsible_name` varchar(50) DEFAULT NULL COMMENT '负责员工姓名',
  `total_quantity` int(11) DEFAULT '0' COMMENT '总数量',
  `total_amount` decimal(12,2) DEFAULT '0.00' COMMENT '总金额',
  `stock_out_date` date DEFAULT NULL COMMENT '出库日期',
  `status` char(1) NOT NULL DEFAULT '0' COMMENT '状态(0待确认 1已确认)',
  `ship_type` tinyint(4) DEFAULT '0' COMMENT '发货方式(0无需发货/1自提/2物流)',
  `ship_status` tinyint(4) DEFAULT '0' COMMENT '发货状态(0待发货/1已发货/2已收货)',
  `writeoff_status` char(1) NOT NULL DEFAULT '0' COMMENT '核销状态(0未核销 1部分核销 2已核销，服务出库用)',
  `remark` text COMMENT '备注',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `dept_id` bigint(20) DEFAULT NULL COMMENT '所属部门ID',
  `dept_name` varchar(64) DEFAULT NULL COMMENT '所属部门名称',
  `salesperson_ids` varchar(500) DEFAULT NULL COMMENT '销售人IDs(逗号分隔)',
  `salesperson_names` varchar(500) DEFAULT NULL COMMENT '销售人姓名(逗号分隔)',
  `manager_ids` varchar(500) DEFAULT NULL COMMENT '管理人IDs(逗号分隔)',
  `manager_names` varchar(500) DEFAULT NULL COMMENT '管理人姓名(逗号分隔)',
  `finance_audit_status` char(1) NOT NULL DEFAULT '0' COMMENT '出货财务审核：0免审 1待审 2通过 3驳回',
  `finance_audit_by` varchar(64) DEFAULT NULL COMMENT '财务审核人',
  `finance_audit_time` datetime DEFAULT NULL COMMENT '财务审核时间',
  `finance_audit_remark` varchar(500) DEFAULT NULL COMMENT '财务审核备注',
  PRIMARY KEY (`stock_out_id`),
  UNIQUE KEY `uk_stock_out_no` (`stock_out_no`),
  KEY `idx_enterprise_id` (`enterprise_id`),
  KEY `idx_responsible_id` (`responsible_id`),
  KEY `idx_stock_out_date` (`stock_out_date`),
  KEY `idx_status` (`status`),
  KEY `idx_warehouse_id` (`warehouse_id`),
  KEY `idx_plan_id` (`plan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='出库单主表';

-- 正在导出表  fuchenpro.biz_stock_out 的数据：~2 rows (大约)
DELETE FROM `biz_stock_out`;
/*!40000 ALTER TABLE `biz_stock_out` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_stock_out` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_stock_out_item 结构
DROP TABLE IF EXISTS `biz_stock_out_item`;
CREATE TABLE IF NOT EXISTS `biz_stock_out_item` (
  `item_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '明细ID',
  `stock_out_id` bigint(20) NOT NULL COMMENT '出库单ID',
  `product_id` bigint(20) NOT NULL COMMENT '货品ID',
  `plan_item_id` bigint(20) DEFAULT NULL COMMENT '关联方案明细ID',
  `supplier_id` bigint(20) DEFAULT NULL COMMENT '供货商ID',
  `supplier_name` varchar(100) DEFAULT NULL COMMENT '供货商名称',
  `product_name` varchar(100) DEFAULT NULL COMMENT '货品名称',
  `spec` varchar(100) DEFAULT NULL COMMENT '规格',
  `unit` varchar(20) DEFAULT NULL COMMENT '单位',
  `pack_qty` int(11) DEFAULT '1' COMMENT '换算比例',
  `unit_type` char(1) DEFAULT '1' COMMENT '单位类型(1主单位 2副单位)',
  `original_quantity` decimal(12,2) DEFAULT NULL COMMENT '原始数量(单位换算前，供展示)',
  `quantity` int(11) NOT NULL DEFAULT '0' COMMENT '出库数量',
  `writeoff_quantity` int(11) NOT NULL DEFAULT '0' COMMENT '已核销数量(服务出库用)',
  `sale_price` decimal(10,2) DEFAULT '0.00' COMMENT '出货单价',
  `amount` decimal(12,2) DEFAULT '0.00' COMMENT '金额',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  `writeoff_time` datetime DEFAULT NULL COMMENT '核销时间',
  `writeoff_by` varchar(64) DEFAULT NULL COMMENT '核销人',
  PRIMARY KEY (`item_id`),
  KEY `idx_stock_out_id` (`stock_out_id`),
  KEY `idx_product_id` (`product_id`),
  KEY `idx_plan_item_id` (`plan_item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='出库单明细表';

-- 正在导出表  fuchenpro.biz_stock_out_item 的数据：~2 rows (大约)
DELETE FROM `biz_stock_out_item`;
/*!40000 ALTER TABLE `biz_stock_out_item` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_stock_out_item` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_stock_transfer 结构
DROP TABLE IF EXISTS `biz_stock_transfer`;
CREATE TABLE IF NOT EXISTS `biz_stock_transfer` (
  `transfer_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '调拨ID',
  `transfer_no` varchar(30) NOT NULL COMMENT '调拨单号',
  `from_warehouse_id` bigint(20) NOT NULL COMMENT '源仓库ID',
  `from_warehouse_name` varchar(100) DEFAULT NULL COMMENT '源仓库名称',
  `to_warehouse_id` bigint(20) NOT NULL COMMENT '目标仓库ID',
  `to_warehouse_name` varchar(100) DEFAULT NULL COMMENT '目标仓库名称',
  `total_quantity` int(11) DEFAULT '0' COMMENT '总数量',
  `transfer_date` date DEFAULT NULL COMMENT '调拨日期',
  `operator_id` bigint(20) DEFAULT NULL COMMENT '操作人ID',
  `operator_name` varchar(64) DEFAULT NULL COMMENT '操作人名称',
  `status` char(1) NOT NULL DEFAULT '0' COMMENT '状态(0待确认 1已确认 2已取消)',
  `remark` text COMMENT '备注',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`transfer_id`),
  UNIQUE KEY `uk_transfer_no` (`transfer_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='调拨单主表';

-- 正在导出表  fuchenpro.biz_stock_transfer 的数据：~0 rows (大约)
DELETE FROM `biz_stock_transfer`;
/*!40000 ALTER TABLE `biz_stock_transfer` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_stock_transfer` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_stock_transfer_item 结构
DROP TABLE IF EXISTS `biz_stock_transfer_item`;
CREATE TABLE IF NOT EXISTS `biz_stock_transfer_item` (
  `item_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '明细ID',
  `transfer_id` bigint(20) NOT NULL COMMENT '调拨单ID',
  `product_id` bigint(20) NOT NULL COMMENT '货品ID',
  `product_name` varchar(100) DEFAULT NULL COMMENT '货品名称',
  `spec` char(1) DEFAULT NULL COMMENT '规格',
  `unit` char(1) DEFAULT NULL COMMENT '单位',
  `pack_qty` int(11) DEFAULT '1' COMMENT '换算比例',
  `unit_type` char(1) DEFAULT '1' COMMENT '单位类型(1主单位 2副单位)',
  `original_quantity` int(11) DEFAULT '0' COMMENT '原始数量',
  `quantity` int(11) DEFAULT '0' COMMENT '调拨数量(最小单位)',
  `remark` varchar(255) DEFAULT NULL COMMENT '备注',
  PRIMARY KEY (`item_id`),
  KEY `idx_product_id` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='调拨单明细表';

-- 正在导出表  fuchenpro.biz_stock_transfer_item 的数据：~0 rows (大约)
DELETE FROM `biz_stock_transfer_item`;
/*!40000 ALTER TABLE `biz_stock_transfer_item` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_stock_transfer_item` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_store 结构
DROP TABLE IF EXISTS `biz_store`;
CREATE TABLE IF NOT EXISTS `biz_store` (
  `store_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '门店ID',
  `enterprise_id` bigint(20) NOT NULL COMMENT '所属企业ID',
  `enterprise_name` varchar(100) DEFAULT NULL COMMENT '所属企业名称',
  `store_name` varchar(100) NOT NULL COMMENT '门店名称',
  `manager_name` varchar(50) DEFAULT NULL COMMENT '门店负责人',
  `phone` varchar(20) DEFAULT NULL COMMENT '联系电话',
  `wechat` varchar(50) DEFAULT NULL COMMENT '微信',
  `address` varchar(255) DEFAULT NULL COMMENT '地址',
  `business_hours` varchar(100) DEFAULT NULL COMMENT '营业时间',
  `annual_performance` decimal(12,2) DEFAULT '0.00' COMMENT '年业绩',
  `regular_customers` int(11) DEFAULT '0' COMMENT '常来顾客数',
  `server_user_id` bigint(20) DEFAULT NULL COMMENT '服务员工ID',
  `server_user_name` varchar(50) DEFAULT NULL COMMENT '服务员工姓名',
  `status` char(1) NOT NULL DEFAULT '0' COMMENT '状态(0正常 1停用)',
  `remark` text COMMENT '备注',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`store_id`),
  KEY `idx_enterprise_id` (`enterprise_id`),
  KEY `idx_store_name` (`store_name`),
  KEY `idx_server_user_id` (`server_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='门店管理表';

-- 正在导出表  fuchenpro.biz_store 的数据：~14 rows (大约)
DELETE FROM `biz_store`;
/*!40000 ALTER TABLE `biz_store` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_store` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_supplier 结构
DROP TABLE IF EXISTS `biz_supplier`;
CREATE TABLE IF NOT EXISTS `biz_supplier` (
  `supplier_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '供货商ID',
  `supplier_name` varchar(100) NOT NULL COMMENT '供货商名称',
  `contact_person` varchar(50) DEFAULT NULL COMMENT '联系人',
  `contact_phone` varchar(20) DEFAULT NULL COMMENT '联系电话',
  `address` varchar(255) DEFAULT NULL COMMENT '地址',
  `cooperation_start_date` date DEFAULT NULL COMMENT '合作起始日期',
  `status` char(1) NOT NULL DEFAULT '0' COMMENT '状态(0正常 1停用)',
  `remark` text COMMENT '备注',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`supplier_id`),
  KEY `idx_supplier_name` (`supplier_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='供货商表';

-- 正在导出表  fuchenpro.biz_supplier 的数据：~0 rows (大约)
DELETE FROM `biz_supplier`;
/*!40000 ALTER TABLE `biz_supplier` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_supplier` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_train_material 结构
DROP TABLE IF EXISTS `biz_train_material`;
CREATE TABLE IF NOT EXISTS `biz_train_material` (
  `material_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '材料ID',
  `title` varchar(200) NOT NULL COMMENT '材料标题',
  `category` char(2) DEFAULT '1' COMMENT '材料分类(1产品知识 2销售话术 3专业理论 4考核资料)',
  `file_type` char(2) NOT NULL COMMENT '文件类型(1图片 2PDF 3PPT 4Word 5文本)',
  `file_url` varchar(500) NOT NULL COMMENT '原始文件存储路径(fileName)',
  `file_size` bigint(20) DEFAULT '0' COMMENT '文件大小(字节)',
  `cover_url` varchar(500) DEFAULT NULL COMMENT '封面图URL',
  `description` text COMMENT '材料简介',
  `study_duration` int(11) DEFAULT '0' COMMENT '建议学习时长(秒)',
  `sort` int(11) DEFAULT '0' COMMENT '排序',
  `status` char(1) DEFAULT '0' COMMENT '状态(0正常 1停用)',
  `del_flag` char(1) DEFAULT '0' COMMENT '删除标志(0存在 2删除)',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`material_id`),
  KEY `idx_category` (`category`),
  KEY `idx_status` (`status`),
  KEY `idx_sort` (`sort`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='培训学习材料表';

-- 正在导出表  fuchenpro.biz_train_material 的数据：~4 rows (大约)
DELETE FROM `biz_train_material`;
/*!40000 ALTER TABLE `biz_train_material` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_train_material` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_train_material_auth 结构
DROP TABLE IF EXISTS `biz_train_material_auth`;
CREATE TABLE IF NOT EXISTS `biz_train_material_auth` (
  `auth_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '授权ID',
  `material_id` bigint(20) NOT NULL COMMENT '材料ID',
  `target_type` char(1) NOT NULL COMMENT '授权对象类型(1=用户 2=部门)',
  `target_id` bigint(20) NOT NULL COMMENT '用户ID或部门ID',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`auth_id`),
  UNIQUE KEY `uk_material_target` (`material_id`,`target_type`,`target_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='培训材料授权表';

-- 正在导出表  fuchenpro.biz_train_material_auth 的数据：~0 rows (大约)
DELETE FROM `biz_train_material_auth`;
/*!40000 ALTER TABLE `biz_train_material_auth` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_train_material_auth` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_train_record 结构
DROP TABLE IF EXISTS `biz_train_record`;
CREATE TABLE IF NOT EXISTS `biz_train_record` (
  `record_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '录音ID',
  `user_id` bigint(20) NOT NULL COMMENT '用户ID',
  `material_id` bigint(20) NOT NULL COMMENT '材料ID',
  `mode` char(1) DEFAULT '1' COMMENT '模式(1逐句跟读 2全文背诵 3关键词填空)',
  `file_url` varchar(500) DEFAULT NULL COMMENT '录音文件路径',
  `duration` int(11) DEFAULT '0' COMMENT '录音时长(秒)',
  `status` char(1) DEFAULT '0' COMMENT '状态(0待评分 1已评分)',
  `score` int(11) DEFAULT NULL COMMENT '评分(0-100)',
  `score_remark` varchar(500) DEFAULT NULL COMMENT '评分备注',
  `score_by` varchar(64) DEFAULT NULL COMMENT '评分人',
  `score_time` datetime DEFAULT NULL COMMENT '评分时间',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`record_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_material_id` (`material_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='背诵录音记录表';

-- 正在导出表  fuchenpro.biz_train_record 的数据：~0 rows (大约)
DELETE FROM `biz_train_record`;
/*!40000 ALTER TABLE `biz_train_record` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_train_record` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_train_review_plan 结构
DROP TABLE IF EXISTS `biz_train_review_plan`;
CREATE TABLE IF NOT EXISTS `biz_train_review_plan` (
  `plan_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '复习计划ID',
  `user_id` bigint(20) NOT NULL COMMENT '用户ID',
  `material_id` bigint(20) NOT NULL COMMENT '材料ID',
  `next_review_date` date NOT NULL COMMENT '下次复习日期',
  `review_count` int(11) DEFAULT '0' COMMENT '已复习次数',
  `ease_factor` decimal(3,2) DEFAULT '2.50' COMMENT '难度系数(Anki SM-2)',
  `interval_days` int(11) DEFAULT '1' COMMENT '复习间隔(天)',
  `status` char(1) DEFAULT '0' COMMENT '状态(0待复习 1已完成 2已过期)',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`plan_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_next_review_date` (`next_review_date`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='间隔重复复习计划表';

-- 正在导出表  fuchenpro.biz_train_review_plan 的数据：~0 rows (大约)
DELETE FROM `biz_train_review_plan`;
/*!40000 ALTER TABLE `biz_train_review_plan` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_train_review_plan` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_train_score 结构
DROP TABLE IF EXISTS `biz_train_score`;
CREATE TABLE IF NOT EXISTS `biz_train_score` (
  `score_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '评分ID',
  `user_id` bigint(20) NOT NULL COMMENT '用户ID',
  `material_id` bigint(20) NOT NULL COMMENT '材料ID',
  `record_id` bigint(20) DEFAULT NULL COMMENT '关联录音ID',
  `score_type` char(1) DEFAULT '1' COMMENT '评分类型(1背诵 2考核)',
  `score` int(11) NOT NULL COMMENT '得分(0-100)',
  `score_remark` varchar(500) DEFAULT NULL COMMENT '评分备注',
  `score_by` varchar(64) NOT NULL COMMENT '评分人',
  `score_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '评分时间',
  PRIMARY KEY (`score_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_material_id` (`material_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='培训评分表';

-- 正在导出表  fuchenpro.biz_train_score 的数据：~0 rows (大约)
DELETE FROM `biz_train_score`;
/*!40000 ALTER TABLE `biz_train_score` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_train_score` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_train_study_log 结构
DROP TABLE IF EXISTS `biz_train_study_log`;
CREATE TABLE IF NOT EXISTS `biz_train_study_log` (
  `log_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '日志ID',
  `user_id` bigint(20) NOT NULL COMMENT '学习用户ID',
  `material_id` bigint(20) NOT NULL COMMENT '材料ID',
  `session_id` varchar(64) NOT NULL COMMENT '学习会话ID(防伪造)',
  `start_time` datetime NOT NULL COMMENT '开始时间',
  `end_time` datetime DEFAULT NULL COMMENT '结束时间',
  `valid_duration` int(11) DEFAULT '0' COMMENT '有效学习时长(秒,后端校验)',
  `pause_count` int(11) DEFAULT '0' COMMENT '暂停次数',
  `switch_count` int(11) DEFAULT '0' COMMENT '切屏次数',
  `status` char(1) DEFAULT '0' COMMENT '状态(0进行中 1已结束 2异常中断)',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`log_id`),
  UNIQUE KEY `uk_session` (`session_id`),
  KEY `idx_material_id` (`material_id`),
  KEY `idx_user_material` (`user_id`,`material_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='培训学习日志表';

-- 正在导出表  fuchenpro.biz_train_study_log 的数据：~1 rows (大约)
DELETE FROM `biz_train_study_log`;
/*!40000 ALTER TABLE `biz_train_study_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_train_study_log` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_visit_answer 结构
DROP TABLE IF EXISTS `biz_visit_answer`;
CREATE TABLE IF NOT EXISTS `biz_visit_answer` (
  `answer_id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT '答案ID',
  `visit_id` int(10) unsigned NOT NULL COMMENT '关联回访任务ID',
  `item_id` int(10) unsigned NOT NULL COMMENT '关联模板题目ID',
  `question_title` varchar(200) DEFAULT '' COMMENT '冗余题目(防模板修改影响历史)',
  `question_type` char(1) DEFAULT '4' COMMENT '冗余题型',
  `answer_value` varchar(500) DEFAULT NULL COMMENT '答案值(选项/评分值，多选逗号分隔)',
  `answer_text` text COMMENT '文本答案',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`answer_id`),
  KEY `idx_visit_id` (`visit_id`),
  KEY `idx_item_id` (`item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='回访答案明细';

-- 正在导出表  fuchenpro.biz_visit_answer 的数据：~0 rows (大约)
DELETE FROM `biz_visit_answer`;
/*!40000 ALTER TABLE `biz_visit_answer` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_visit_answer` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_visit_task 结构
DROP TABLE IF EXISTS `biz_visit_task`;
CREATE TABLE IF NOT EXISTS `biz_visit_task` (
  `visit_id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT '回访任务ID',
  `template_id` int(10) unsigned NOT NULL COMMENT '关联模板ID',
  `enterprise_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '关联企业ID',
  `enterprise_name` varchar(100) DEFAULT '' COMMENT '冗余企业名称',
  `store_id` int(10) unsigned DEFAULT NULL COMMENT '关联门店ID',
  `store_name` varchar(100) DEFAULT NULL COMMENT '冗余门店名称',
  `visit_type` varchar(30) NOT NULL DEFAULT '' COMMENT '冗余模板回访类型(便于查询)',
  `visit_mode` char(1) NOT NULL DEFAULT '1' COMMENT '回访方式:1=员工填写 2=H5链接填写',
  `visit_status` char(1) NOT NULL DEFAULT '0' COMMENT '状态:0=待回访 1=已完成 2=已取消',
  `visitor_user_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '回访员工ID',
  `visitor_user_name` varchar(64) DEFAULT '' COMMENT '回访员工姓名',
  `visit_time` datetime DEFAULT NULL COMMENT '实际回访/填写时间',
  `contact_name` varchar(50) DEFAULT NULL COMMENT '企业负责人姓名(H5模式)',
  `contact_phone` varchar(20) DEFAULT NULL COMMENT '企业负责人手机(H5模式)',
  `visit_token` varchar(64) DEFAULT NULL COMMENT 'H5链接token(H5模式唯一凭证)',
  `token_expire_time` datetime DEFAULT NULL COMMENT 'token过期时间(默认7天)',
  `satisfaction_score` decimal(3,1) DEFAULT NULL COMMENT '综合满意度评分(1-5，评分题平均值)',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  `del_flag` char(1) NOT NULL DEFAULT '0' COMMENT '删除标志:0=正常 2=删除',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`visit_id`),
  UNIQUE KEY `uk_visit_token` (`visit_token`),
  KEY `idx_enterprise_id` (`enterprise_id`),
  KEY `idx_visitor_user_id` (`visitor_user_id`),
  KEY `idx_visit_type` (`visit_type`),
  KEY `idx_visit_status` (`visit_status`),
  KEY `idx_template_id` (`template_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='满意度回访任务';

-- 正在导出表  fuchenpro.biz_visit_task 的数据：~0 rows (大约)
DELETE FROM `biz_visit_task`;
/*!40000 ALTER TABLE `biz_visit_task` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_visit_task` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_visit_template 结构
DROP TABLE IF EXISTS `biz_visit_template`;
CREATE TABLE IF NOT EXISTS `biz_visit_template` (
  `template_id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT '模板ID',
  `template_name` varchar(100) NOT NULL DEFAULT '' COMMENT '模板名称',
  `visit_type` varchar(30) NOT NULL DEFAULT '' COMMENT '回访类型标识(after_service/monthly/quarterly/custom)',
  `description` varchar(500) DEFAULT NULL COMMENT '模板说明',
  `status` char(1) NOT NULL DEFAULT '0' COMMENT '状态:0=启用 1=停用',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`template_id`),
  KEY `idx_visit_type` (`visit_type`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='回访问卷模板';

-- 正在导出表  fuchenpro.biz_visit_template 的数据：~2 rows (大约)
DELETE FROM `biz_visit_template`;
/*!40000 ALTER TABLE `biz_visit_template` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_visit_template` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_visit_template_item 结构
DROP TABLE IF EXISTS `biz_visit_template_item`;
CREATE TABLE IF NOT EXISTS `biz_visit_template_item` (
  `item_id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT '题目ID',
  `template_id` int(10) unsigned NOT NULL COMMENT '关联模板ID',
  `question_title` varchar(200) NOT NULL DEFAULT '' COMMENT '题目内容',
  `question_type` char(1) NOT NULL DEFAULT '4' COMMENT '题型:1=单选 2=多选 3=评分(1-5星) 4=文本',
  `options` text COMMENT '选项JSON(如["满意","基本满意","不满意"])，评分题留空',
  `sort_order` int(11) NOT NULL DEFAULT '0' COMMENT '排序号',
  `required` char(1) NOT NULL DEFAULT '0' COMMENT '是否必填:0=是 1=否',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`item_id`),
  KEY `idx_template_id` (`template_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='回访问卷模板题目';

-- 正在导出表  fuchenpro.biz_visit_template_item 的数据：~6 rows (大约)
DELETE FROM `biz_visit_template_item`;
/*!40000 ALTER TABLE `biz_visit_template_item` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_visit_template_item` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_warehouse 结构
DROP TABLE IF EXISTS `biz_warehouse`;
CREATE TABLE IF NOT EXISTS `biz_warehouse` (
  `warehouse_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '仓库ID',
  `warehouse_name` varchar(100) NOT NULL COMMENT '仓库名称',
  `warehouse_code` varchar(30) NOT NULL COMMENT '仓库编码',
  `address` varchar(255) DEFAULT NULL COMMENT '仓库地址',
  `contact_person` varchar(50) DEFAULT NULL COMMENT '联系人',
  `contact_phone` varchar(50) DEFAULT NULL COMMENT '联系电话',
  `status` char(1) NOT NULL DEFAULT '0' COMMENT '状态(0正常 1停用)',
  `remark` text COMMENT '备注',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`warehouse_id`),
  UNIQUE KEY `uk_warehouse_code` (`warehouse_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='仓库表';

-- 正在导出表  fuchenpro.biz_warehouse 的数据：~2 rows (大约)
DELETE FROM `biz_warehouse`;
/*!40000 ALTER TABLE `biz_warehouse` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_warehouse` ENABLE KEYS */;

-- 导出  表 fuchenpro.biz_warehouse_user 结构
DROP TABLE IF EXISTS `biz_warehouse_user`;
CREATE TABLE IF NOT EXISTS `biz_warehouse_user` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `warehouse_id` bigint(20) NOT NULL COMMENT '仓库ID',
  `user_id` bigint(20) NOT NULL COMMENT '用户ID',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_warehouse_user` (`warehouse_id`,`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='仓库用户权限表';

-- 正在导出表  fuchenpro.biz_warehouse_user 的数据：~0 rows (大约)
DELETE FROM `biz_warehouse_user`;
/*!40000 ALTER TABLE `biz_warehouse_user` DISABLE KEYS */;
/*!40000 ALTER TABLE `biz_warehouse_user` ENABLE KEYS */;

-- 导出  表 fuchenpro.fin_reimbursement 结构
DROP TABLE IF EXISTS `fin_reimbursement`;
CREATE TABLE IF NOT EXISTS `fin_reimbursement` (
  `reimbursement_id` int(11) NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `reimbursement_no` varchar(32) NOT NULL COMMENT '报销单号',
  `applicant_id` int(11) NOT NULL COMMENT '申请人ID',
  `applicant_name` varchar(50) DEFAULT NULL COMMENT '申请人姓名',
  `dept_id` int(11) DEFAULT NULL COMMENT '所属部门ID',
  `dept_name` varchar(100) DEFAULT NULL COMMENT '部门名称',
  `apply_date` date DEFAULT NULL COMMENT '申请日期',
  `category` char(1) DEFAULT '4' COMMENT '分类：1行程买票 2销售费用 3行政支出 4其它',
  `income_amount` decimal(12,2) DEFAULT '0.00' COMMENT '收入金额',
  `expense_amount` decimal(12,2) DEFAULT '0.00' COMMENT '支出金额',
  `expense_type` char(1) DEFAULT '1' COMMENT '支出类型：1员工支出 2公司支出',
  `status` char(1) DEFAULT '0' COMMENT '状态：0待审核 1已审核 2已驳回 3已支付',
  `voucher_images` text COMMENT '凭证图片JSON数组',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  `audit_by` varchar(50) DEFAULT NULL COMMENT '审核人',
  `audit_time` datetime DEFAULT NULL COMMENT '审核时间',
  `audit_remark` varchar(500) DEFAULT NULL COMMENT '审核备注',
  `pay_by` varchar(50) DEFAULT NULL COMMENT '支付人',
  `pay_time` datetime DEFAULT NULL COMMENT '支付时间',
  `create_by` varchar(50) DEFAULT NULL COMMENT '创建人',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_by` varchar(50) DEFAULT NULL COMMENT '更新人',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`reimbursement_id`),
  UNIQUE KEY `uk_reimbursement_no` (`reimbursement_no`),
  KEY `idx_applicant_id` (`applicant_id`),
  KEY `idx_dept_id` (`dept_id`),
  KEY `idx_status` (`status`),
  KEY `idx_apply_date` (`apply_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='报销单表';

-- 正在导出表  fuchenpro.fin_reimbursement 的数据：~0 rows (大约)
DELETE FROM `fin_reimbursement`;
/*!40000 ALTER TABLE `fin_reimbursement` DISABLE KEYS */;
/*!40000 ALTER TABLE `fin_reimbursement` ENABLE KEYS */;

-- 导出  表 fuchenpro.fin_reimbursement_item 结构
DROP TABLE IF EXISTS `fin_reimbursement_item`;
CREATE TABLE IF NOT EXISTS `fin_reimbursement_item` (
  `item_id` int(11) NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `reimbursement_id` int(11) NOT NULL COMMENT '报销单ID',
  `item_name` varchar(100) DEFAULT NULL COMMENT '项目名称',
  `amount` decimal(12,2) DEFAULT '0.00' COMMENT '金额',
  `description` varchar(200) DEFAULT NULL COMMENT '说明',
  PRIMARY KEY (`item_id`),
  KEY `idx_reimbursement_id` (`reimbursement_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='报销明细表';

-- 正在导出表  fuchenpro.fin_reimbursement_item 的数据：~0 rows (大约)
DELETE FROM `fin_reimbursement_item`;
/*!40000 ALTER TABLE `fin_reimbursement_item` DISABLE KEYS */;
/*!40000 ALTER TABLE `fin_reimbursement_item` ENABLE KEYS */;

-- 导出  表 fuchenpro.gen_table 结构
DROP TABLE IF EXISTS `gen_table`;
CREATE TABLE IF NOT EXISTS `gen_table` (
  `table_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '编号',
  `table_name` varchar(200) DEFAULT '' COMMENT '表名称',
  `table_comment` varchar(500) DEFAULT '' COMMENT '表描述',
  `sub_table_name` varchar(64) DEFAULT NULL COMMENT '关联子表的表名',
  `sub_table_fk_name` varchar(64) DEFAULT NULL COMMENT '子表关联的外键名',
  `class_name` varchar(100) DEFAULT '' COMMENT '实体类名称',
  `tpl_category` varchar(200) DEFAULT 'crud' COMMENT '使用的模板（crud单表操作 tree树表操作）',
  `tpl_web_type` varchar(30) DEFAULT '' COMMENT '前端模板类型（element-ui模版 element-plus模版）',
  `package_name` varchar(100) DEFAULT NULL COMMENT '生成包路径',
  `module_name` varchar(30) DEFAULT NULL COMMENT '生成模块名',
  `business_name` varchar(30) DEFAULT NULL COMMENT '生成业务名',
  `function_name` varchar(50) DEFAULT NULL COMMENT '生成功能名',
  `function_author` varchar(50) DEFAULT NULL COMMENT '生成功能作者',
  `form_col_num` int(1) DEFAULT '1' COMMENT '表单布局（单列 双列 三列）',
  `gen_type` char(1) DEFAULT '0' COMMENT '生成代码方式（0zip压缩包 1自定义路径）',
  `gen_path` varchar(200) DEFAULT '/' COMMENT '生成路径（不填默认项目路径）',
  `options` varchar(1000) DEFAULT NULL COMMENT '其它生成选项',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  PRIMARY KEY (`table_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='代码生成业务表';

-- 正在导出表  fuchenpro.gen_table 的数据：~0 rows (大约)
DELETE FROM `gen_table`;
/*!40000 ALTER TABLE `gen_table` DISABLE KEYS */;
/*!40000 ALTER TABLE `gen_table` ENABLE KEYS */;

-- 导出  表 fuchenpro.gen_table_column 结构
DROP TABLE IF EXISTS `gen_table_column`;
CREATE TABLE IF NOT EXISTS `gen_table_column` (
  `column_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '编号',
  `table_id` bigint(20) DEFAULT NULL COMMENT '归属表编号',
  `column_name` varchar(200) DEFAULT NULL COMMENT '列名称',
  `column_comment` varchar(500) DEFAULT NULL COMMENT '列描述',
  `column_type` varchar(100) DEFAULT NULL COMMENT '列类型',
  `java_type` varchar(500) DEFAULT NULL COMMENT 'JAVA类型',
  `java_field` varchar(200) DEFAULT NULL COMMENT 'JAVA字段名',
  `is_pk` char(1) DEFAULT NULL COMMENT '是否主键（1是）',
  `is_increment` char(1) DEFAULT NULL COMMENT '是否自增（1是）',
  `is_required` char(1) DEFAULT NULL COMMENT '是否必填（1是）',
  `is_insert` char(1) DEFAULT NULL COMMENT '是否为插入字段（1是）',
  `is_edit` char(1) DEFAULT NULL COMMENT '是否编辑字段（1是）',
  `is_list` char(1) DEFAULT NULL COMMENT '是否列表字段（1是）',
  `is_query` char(1) DEFAULT NULL COMMENT '是否查询字段（1是）',
  `query_type` varchar(200) DEFAULT 'EQ' COMMENT '查询方式（等于、不等于、大于、小于、范围）',
  `html_type` varchar(200) DEFAULT NULL COMMENT '显示类型（文本框、文本域、下拉框、复选框、单选框、日期控件）',
  `dict_type` varchar(200) DEFAULT '' COMMENT '字典类型',
  `sort` int(11) DEFAULT NULL COMMENT '排序',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`column_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='代码生成业务表字段';

-- 正在导出表  fuchenpro.gen_table_column 的数据：~0 rows (大约)
DELETE FROM `gen_table_column`;
/*!40000 ALTER TABLE `gen_table_column` DISABLE KEYS */;
/*!40000 ALTER TABLE `gen_table_column` ENABLE KEYS */;

-- 导出  表 fuchenpro.hr_salary_tier 结构
DROP TABLE IF EXISTS `hr_salary_tier`;
CREATE TABLE IF NOT EXISTS `hr_salary_tier` (
  `tier_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '阶梯ID',
  `salary_id` bigint(20) NOT NULL COMMENT '薪资配置ID',
  `tier_level` int(11) DEFAULT '1' COMMENT '阶梯级别',
  `min_amount` decimal(12,2) DEFAULT '0.00' COMMENT '最小金额',
  `max_amount` decimal(12,2) DEFAULT NULL COMMENT '最大金额（NULL表示无上限）',
  `commission_rate` decimal(5,4) DEFAULT '0.0000' COMMENT '提成比例',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`tier_id`),
  KEY `idx_salary_id` (`salary_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='薪资阶梯配置表';

-- 正在导出表  fuchenpro.hr_salary_tier 的数据：~0 rows (大约)
DELETE FROM `hr_salary_tier`;
/*!40000 ALTER TABLE `hr_salary_tier` DISABLE KEYS */;
/*!40000 ALTER TABLE `hr_salary_tier` ENABLE KEYS */;

-- 导出  表 fuchenpro.hr_salary_type 结构
DROP TABLE IF EXISTS `hr_salary_type`;
CREATE TABLE IF NOT EXISTS `hr_salary_type` (
  `type_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '类型ID',
  `type_code` varchar(50) NOT NULL COMMENT '类型编码',
  `type_name` varchar(100) NOT NULL COMMENT '类型名称',
  `calc_formula` varchar(500) DEFAULT '' COMMENT '计算公式说明',
  `status` char(1) DEFAULT '0' COMMENT '状态（0正常 1停用）',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  PRIMARY KEY (`type_id`),
  UNIQUE KEY `uk_type_code` (`type_code`)
) ENGINE=InnoDB AUTO_INCREMENT=106 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='薪资架构类型表';

-- 正在导出表  fuchenpro.hr_salary_type 的数据：~6 rows (大约)
DELETE FROM `hr_salary_type`;
/*!40000 ALTER TABLE `hr_salary_type` DISABLE KEYS */;
INSERT INTO `hr_salary_type` (`type_id`, `type_code`, `type_name`, `calc_formula`, `status`, `create_by`, `create_time`, `update_by`, `update_time`, `remark`) VALUES
	(100, 'BASE_SALARY', '底薪', '固定金额', '0', 'admin', '2026-04-28 00:31:07', '', NULL, '每月固定发放'),
	(101, 'SALES_COMMISSION', '销售业绩提成', '销售业绩 × 提成比例', '0', 'admin', '2026-04-28 00:31:07', '', NULL, '按销售业绩计算'),
	(102, 'PAYMENT_COMMISSION', '回款业绩提成', '回款金额 × 提成比例', '0', 'admin', '2026-04-28 00:31:07', '', NULL, '按回款金额计算'),
	(103, 'PROFIT_COMMISSION', '利润提成', '(回款金额 - 成本) × 提成比例', '0', 'admin', '2026-04-28 00:31:07', '', NULL, '按利润计算'),
	(104, 'TIERED_SALES', '阶梯销售提成', '按销售业绩阶梯计算提成', '0', 'admin', '2026-04-28 00:31:07', '', NULL, '阶梯式销售提成'),
	(105, 'TIERED_PAYMENT', '阶梯回款提成', '按回款业绩阶梯计算提成', '0', 'admin', '2026-04-28 00:31:07', '', NULL, '阶梯式回款提成');
/*!40000 ALTER TABLE `hr_salary_type` ENABLE KEYS */;

-- 导出  表 fuchenpro.hr_user_salary 结构
DROP TABLE IF EXISTS `hr_user_salary`;
CREATE TABLE IF NOT EXISTS `hr_user_salary` (
  `salary_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '薪资配置ID',
  `user_id` bigint(20) NOT NULL COMMENT '用户ID',
  `type_id` bigint(20) NOT NULL COMMENT '薪资类型ID',
  `base_amount` decimal(12,2) DEFAULT '0.00' COMMENT '基础金额/底薪',
  `commission_rate` decimal(5,4) DEFAULT '0.0000' COMMENT '提成比例（如0.05表示5%）',
  `tier_config` mediumtext COMMENT '阶梯配置（JSON格式）',
  `effective_date` date DEFAULT NULL COMMENT '生效日期',
  `expire_date` date DEFAULT NULL COMMENT '失效日期',
  `status` char(1) DEFAULT '0' COMMENT '状态（0正常 1停用）',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  PRIMARY KEY (`salary_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_type_id` (`type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='用户薪资配置表';

-- 正在导出表  fuchenpro.hr_user_salary 的数据：~0 rows (大约)
DELETE FROM `hr_user_salary`;
/*!40000 ALTER TABLE `hr_user_salary` DISABLE KEYS */;
/*!40000 ALTER TABLE `hr_user_salary` ENABLE KEYS */;

-- 导出  表 fuchenpro.qrtz_blob_triggers 结构
DROP TABLE IF EXISTS `qrtz_blob_triggers`;
CREATE TABLE IF NOT EXISTS `qrtz_blob_triggers` (
  `sched_name` varchar(120) NOT NULL COMMENT '调度名称',
  `trigger_name` varchar(200) NOT NULL COMMENT 'qrtz_triggers表trigger_name的外键',
  `trigger_group` varchar(200) NOT NULL COMMENT 'qrtz_triggers表trigger_group的外键',
  `blob_data` blob COMMENT '存放持久化Trigger对象',
  PRIMARY KEY (`sched_name`,`trigger_name`,`trigger_group`),
  CONSTRAINT `qrtz_blob_triggers_ibfk_1` FOREIGN KEY (`sched_name`, `trigger_name`, `trigger_group`) REFERENCES `qrtz_triggers` (`sched_name`, `trigger_name`, `trigger_group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COMMENT='Blob类型的触发器表';

-- 正在导出表  fuchenpro.qrtz_blob_triggers 的数据：~0 rows (大约)
DELETE FROM `qrtz_blob_triggers`;
/*!40000 ALTER TABLE `qrtz_blob_triggers` DISABLE KEYS */;
/*!40000 ALTER TABLE `qrtz_blob_triggers` ENABLE KEYS */;

-- 导出  表 fuchenpro.qrtz_calendars 结构
DROP TABLE IF EXISTS `qrtz_calendars`;
CREATE TABLE IF NOT EXISTS `qrtz_calendars` (
  `sched_name` varchar(120) NOT NULL COMMENT '调度名称',
  `calendar_name` varchar(200) NOT NULL COMMENT '日历名称',
  `calendar` blob NOT NULL COMMENT '存放持久化calendar对象',
  PRIMARY KEY (`sched_name`,`calendar_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COMMENT='日历信息表';

-- 正在导出表  fuchenpro.qrtz_calendars 的数据：~0 rows (大约)
DELETE FROM `qrtz_calendars`;
/*!40000 ALTER TABLE `qrtz_calendars` DISABLE KEYS */;
/*!40000 ALTER TABLE `qrtz_calendars` ENABLE KEYS */;

-- 导出  表 fuchenpro.qrtz_cron_triggers 结构
DROP TABLE IF EXISTS `qrtz_cron_triggers`;
CREATE TABLE IF NOT EXISTS `qrtz_cron_triggers` (
  `sched_name` varchar(120) NOT NULL COMMENT '调度名称',
  `trigger_name` varchar(200) NOT NULL COMMENT 'qrtz_triggers表trigger_name的外键',
  `trigger_group` varchar(200) NOT NULL COMMENT 'qrtz_triggers表trigger_group的外键',
  `cron_expression` varchar(200) NOT NULL COMMENT 'cron表达式',
  `time_zone_id` varchar(80) DEFAULT NULL COMMENT '时区',
  PRIMARY KEY (`sched_name`,`trigger_name`,`trigger_group`),
  CONSTRAINT `qrtz_cron_triggers_ibfk_1` FOREIGN KEY (`sched_name`, `trigger_name`, `trigger_group`) REFERENCES `qrtz_triggers` (`sched_name`, `trigger_name`, `trigger_group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COMMENT='Cron类型的触发器表';

-- 正在导出表  fuchenpro.qrtz_cron_triggers 的数据：~0 rows (大约)
DELETE FROM `qrtz_cron_triggers`;
/*!40000 ALTER TABLE `qrtz_cron_triggers` DISABLE KEYS */;
/*!40000 ALTER TABLE `qrtz_cron_triggers` ENABLE KEYS */;

-- 导出  表 fuchenpro.qrtz_fired_triggers 结构
DROP TABLE IF EXISTS `qrtz_fired_triggers`;
CREATE TABLE IF NOT EXISTS `qrtz_fired_triggers` (
  `sched_name` varchar(120) NOT NULL COMMENT '调度名称',
  `entry_id` varchar(95) NOT NULL COMMENT '调度器实例id',
  `trigger_name` varchar(200) NOT NULL COMMENT 'qrtz_triggers表trigger_name的外键',
  `trigger_group` varchar(200) NOT NULL COMMENT 'qrtz_triggers表trigger_group的外键',
  `instance_name` varchar(200) NOT NULL COMMENT '调度器实例名',
  `fired_time` bigint(13) NOT NULL COMMENT '触发的时间',
  `sched_time` bigint(13) NOT NULL COMMENT '定时器制定的时间',
  `priority` int(11) NOT NULL COMMENT '优先级',
  `state` varchar(16) NOT NULL COMMENT '状态',
  `job_name` varchar(200) DEFAULT NULL COMMENT '任务名称',
  `job_group` varchar(200) DEFAULT NULL COMMENT '任务组名',
  `is_nonconcurrent` varchar(1) DEFAULT NULL COMMENT '是否并发',
  `requests_recovery` varchar(1) DEFAULT NULL COMMENT '是否接受恢复执行',
  PRIMARY KEY (`sched_name`,`entry_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COMMENT='已触发的触发器表';

-- 正在导出表  fuchenpro.qrtz_fired_triggers 的数据：~0 rows (大约)
DELETE FROM `qrtz_fired_triggers`;
/*!40000 ALTER TABLE `qrtz_fired_triggers` DISABLE KEYS */;
/*!40000 ALTER TABLE `qrtz_fired_triggers` ENABLE KEYS */;

-- 导出  表 fuchenpro.qrtz_job_details 结构
DROP TABLE IF EXISTS `qrtz_job_details`;
CREATE TABLE IF NOT EXISTS `qrtz_job_details` (
  `sched_name` varchar(120) NOT NULL COMMENT '调度名称',
  `job_name` varchar(200) NOT NULL COMMENT '任务名称',
  `job_group` varchar(200) NOT NULL COMMENT '任务组名',
  `description` varchar(250) DEFAULT NULL COMMENT '相关介绍',
  `job_class_name` varchar(250) NOT NULL COMMENT '执行任务类名称',
  `is_durable` varchar(1) NOT NULL COMMENT '是否持久化',
  `is_nonconcurrent` varchar(1) NOT NULL COMMENT '是否并发',
  `is_update_data` varchar(1) NOT NULL COMMENT '是否更新数据',
  `requests_recovery` varchar(1) NOT NULL COMMENT '是否接受恢复执行',
  `job_data` blob COMMENT '存放持久化job对象',
  PRIMARY KEY (`sched_name`,`job_name`,`job_group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COMMENT='任务详细信息表';

-- 正在导出表  fuchenpro.qrtz_job_details 的数据：~0 rows (大约)
DELETE FROM `qrtz_job_details`;
/*!40000 ALTER TABLE `qrtz_job_details` DISABLE KEYS */;
/*!40000 ALTER TABLE `qrtz_job_details` ENABLE KEYS */;

-- 导出  表 fuchenpro.qrtz_locks 结构
DROP TABLE IF EXISTS `qrtz_locks`;
CREATE TABLE IF NOT EXISTS `qrtz_locks` (
  `sched_name` varchar(120) NOT NULL COMMENT '调度名称',
  `lock_name` varchar(40) NOT NULL COMMENT '悲观锁名称',
  PRIMARY KEY (`sched_name`,`lock_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COMMENT='存储的悲观锁信息表';

-- 正在导出表  fuchenpro.qrtz_locks 的数据：~0 rows (大约)
DELETE FROM `qrtz_locks`;
/*!40000 ALTER TABLE `qrtz_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `qrtz_locks` ENABLE KEYS */;

-- 导出  表 fuchenpro.qrtz_paused_trigger_grps 结构
DROP TABLE IF EXISTS `qrtz_paused_trigger_grps`;
CREATE TABLE IF NOT EXISTS `qrtz_paused_trigger_grps` (
  `sched_name` varchar(120) NOT NULL COMMENT '调度名称',
  `trigger_group` varchar(200) NOT NULL COMMENT 'qrtz_triggers表trigger_group的外键',
  PRIMARY KEY (`sched_name`,`trigger_group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COMMENT='暂停的触发器表';

-- 正在导出表  fuchenpro.qrtz_paused_trigger_grps 的数据：~0 rows (大约)
DELETE FROM `qrtz_paused_trigger_grps`;
/*!40000 ALTER TABLE `qrtz_paused_trigger_grps` DISABLE KEYS */;
/*!40000 ALTER TABLE `qrtz_paused_trigger_grps` ENABLE KEYS */;

-- 导出  表 fuchenpro.qrtz_scheduler_state 结构
DROP TABLE IF EXISTS `qrtz_scheduler_state`;
CREATE TABLE IF NOT EXISTS `qrtz_scheduler_state` (
  `sched_name` varchar(120) NOT NULL COMMENT '调度名称',
  `instance_name` varchar(200) NOT NULL COMMENT '实例名称',
  `last_checkin_time` bigint(13) NOT NULL COMMENT '上次检查时间',
  `checkin_interval` bigint(13) NOT NULL COMMENT '检查间隔时间',
  PRIMARY KEY (`sched_name`,`instance_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COMMENT='调度器状态表';

-- 正在导出表  fuchenpro.qrtz_scheduler_state 的数据：~0 rows (大约)
DELETE FROM `qrtz_scheduler_state`;
/*!40000 ALTER TABLE `qrtz_scheduler_state` DISABLE KEYS */;
/*!40000 ALTER TABLE `qrtz_scheduler_state` ENABLE KEYS */;

-- 导出  表 fuchenpro.qrtz_simple_triggers 结构
DROP TABLE IF EXISTS `qrtz_simple_triggers`;
CREATE TABLE IF NOT EXISTS `qrtz_simple_triggers` (
  `sched_name` varchar(120) NOT NULL COMMENT '调度名称',
  `trigger_name` varchar(200) NOT NULL COMMENT 'qrtz_triggers表trigger_name的外键',
  `trigger_group` varchar(200) NOT NULL COMMENT 'qrtz_triggers表trigger_group的外键',
  `repeat_count` bigint(7) NOT NULL COMMENT '重复的次数统计',
  `repeat_interval` bigint(12) NOT NULL COMMENT '重复的间隔时间',
  `times_triggered` bigint(10) NOT NULL COMMENT '已经触发的次数',
  PRIMARY KEY (`sched_name`,`trigger_name`,`trigger_group`),
  CONSTRAINT `qrtz_simple_triggers_ibfk_1` FOREIGN KEY (`sched_name`, `trigger_name`, `trigger_group`) REFERENCES `qrtz_triggers` (`sched_name`, `trigger_name`, `trigger_group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COMMENT='简单触发器的信息表';

-- 正在导出表  fuchenpro.qrtz_simple_triggers 的数据：~0 rows (大约)
DELETE FROM `qrtz_simple_triggers`;
/*!40000 ALTER TABLE `qrtz_simple_triggers` DISABLE KEYS */;
/*!40000 ALTER TABLE `qrtz_simple_triggers` ENABLE KEYS */;

-- 导出  表 fuchenpro.qrtz_simprop_triggers 结构
DROP TABLE IF EXISTS `qrtz_simprop_triggers`;
CREATE TABLE IF NOT EXISTS `qrtz_simprop_triggers` (
  `sched_name` varchar(120) NOT NULL COMMENT '调度名称',
  `trigger_name` varchar(200) NOT NULL COMMENT 'qrtz_triggers表trigger_name的外键',
  `trigger_group` varchar(200) NOT NULL COMMENT 'qrtz_triggers表trigger_group的外键',
  `str_prop_1` varchar(512) DEFAULT NULL COMMENT 'String类型的trigger的第一个参数',
  `str_prop_2` varchar(512) DEFAULT NULL COMMENT 'String类型的trigger的第二个参数',
  `str_prop_3` varchar(512) DEFAULT NULL COMMENT 'String类型的trigger的第三个参数',
  `int_prop_1` int(11) DEFAULT NULL COMMENT 'int类型的trigger的第一个参数',
  `int_prop_2` int(11) DEFAULT NULL COMMENT 'int类型的trigger的第二个参数',
  `long_prop_1` bigint(20) DEFAULT NULL COMMENT 'long类型的trigger的第一个参数',
  `long_prop_2` bigint(20) DEFAULT NULL COMMENT 'long类型的trigger的第二个参数',
  `dec_prop_1` decimal(13,4) DEFAULT NULL COMMENT 'decimal类型的trigger的第一个参数',
  `dec_prop_2` decimal(13,4) DEFAULT NULL COMMENT 'decimal类型的trigger的第二个参数',
  `bool_prop_1` varchar(1) DEFAULT NULL COMMENT 'Boolean类型的trigger的第一个参数',
  `bool_prop_2` varchar(1) DEFAULT NULL COMMENT 'Boolean类型的trigger的第二个参数',
  PRIMARY KEY (`sched_name`,`trigger_name`,`trigger_group`),
  CONSTRAINT `qrtz_simprop_triggers_ibfk_1` FOREIGN KEY (`sched_name`, `trigger_name`, `trigger_group`) REFERENCES `qrtz_triggers` (`sched_name`, `trigger_name`, `trigger_group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COMMENT='同步机制的行锁表';

-- 正在导出表  fuchenpro.qrtz_simprop_triggers 的数据：~0 rows (大约)
DELETE FROM `qrtz_simprop_triggers`;
/*!40000 ALTER TABLE `qrtz_simprop_triggers` DISABLE KEYS */;
/*!40000 ALTER TABLE `qrtz_simprop_triggers` ENABLE KEYS */;

-- 导出  表 fuchenpro.qrtz_triggers 结构
DROP TABLE IF EXISTS `qrtz_triggers`;
CREATE TABLE IF NOT EXISTS `qrtz_triggers` (
  `sched_name` varchar(120) NOT NULL COMMENT '调度名称',
  `trigger_name` varchar(200) NOT NULL COMMENT '触发器的名字',
  `trigger_group` varchar(200) NOT NULL COMMENT '触发器所属组的名字',
  `job_name` varchar(200) NOT NULL COMMENT 'qrtz_job_details表job_name的外键',
  `job_group` varchar(200) NOT NULL COMMENT 'qrtz_job_details表job_group的外键',
  `description` varchar(250) DEFAULT NULL COMMENT '相关介绍',
  `next_fire_time` bigint(13) DEFAULT NULL COMMENT '上一次触发时间（毫秒）',
  `prev_fire_time` bigint(13) DEFAULT NULL COMMENT '下一次触发时间（默认为-1表示不触发）',
  `priority` int(11) DEFAULT NULL COMMENT '优先级',
  `trigger_state` varchar(16) NOT NULL COMMENT '触发器状态',
  `trigger_type` varchar(8) NOT NULL COMMENT '触发器的类型',
  `start_time` bigint(13) NOT NULL COMMENT '开始时间',
  `end_time` bigint(13) DEFAULT NULL COMMENT '结束时间',
  `calendar_name` varchar(200) DEFAULT NULL COMMENT '日程表名称',
  `misfire_instr` smallint(2) DEFAULT NULL COMMENT '补偿执行的策略',
  `job_data` blob COMMENT '存放持久化job对象',
  PRIMARY KEY (`sched_name`,`trigger_name`,`trigger_group`),
  KEY `sched_name` (`sched_name`,`job_name`,`job_group`),
  CONSTRAINT `qrtz_triggers_ibfk_1` FOREIGN KEY (`sched_name`, `job_name`, `job_group`) REFERENCES `qrtz_job_details` (`sched_name`, `job_name`, `job_group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COMMENT='触发器详细信息表';

-- 正在导出表  fuchenpro.qrtz_triggers 的数据：~0 rows (大约)
DELETE FROM `qrtz_triggers`;
/*!40000 ALTER TABLE `qrtz_triggers` DISABLE KEYS */;
/*!40000 ALTER TABLE `qrtz_triggers` ENABLE KEYS */;

-- 导出  表 fuchenpro.sys_app_menu 结构
DROP TABLE IF EXISTS `sys_app_menu`;
CREATE TABLE IF NOT EXISTS `sys_app_menu` (
  `app_menu_id` int(11) NOT NULL AUTO_INCREMENT COMMENT 'App菜单ID',
  `menu_id` bigint(20) NOT NULL COMMENT '关联sys_menu的menu_id',
  `app_path` varchar(200) DEFAULT '' COMMENT 'App页面路径',
  `app_icon` varchar(100) DEFAULT '' COMMENT 'App图标名称(uView图标)',
  `bg_color` varchar(20) DEFAULT '#3D6DF7' COMMENT '图标背景色',
  `icon_color` varchar(20) DEFAULT '#fff' COMMENT '图标颜色',
  `sort_order` int(11) DEFAULT '0' COMMENT '排序',
  `visible` tinyint(4) DEFAULT '1' COMMENT '是否显示(1显示 0隐藏)',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`app_menu_id`),
  UNIQUE KEY `uk_menu_id` (`menu_id`)
) ENGINE=InnoDB AUTO_INCREMENT=67 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='App菜单扩展配置表';

-- 正在导出表  fuchenpro.sys_app_menu 的数据：~55 rows (大约)
DELETE FROM `sys_app_menu`;
/*!40000 ALTER TABLE `sys_app_menu` DISABLE KEYS */;
INSERT INTO `sys_app_menu` (`app_menu_id`, `menu_id`, `app_path`, `app_icon`, `bg_color`, `icon_color`, `sort_order`, `visible`, `create_by`, `create_time`, `update_by`, `update_time`) VALUES
	(1, 2000, '', '', '#3D6DF7', '#FFFFFF', 1, 1, 'admin', '2026-05-30 15:33:05', '', '2026-12-30 23:55:45'),
	(2, 2012, '', '', '#FF7D35', '#FFFFFF', 2, 1, 'admin', '2026-05-30 15:33:05', '', '2026-12-30 23:55:45'),
	(3, 2021, '', '', '#2F9E6E', '#FFFFFF', 3, 1, 'admin', '2026-05-30 15:33:05', '', '2026-12-30 23:55:45'),
	(4, 3000, '', '', '#7C5CE7', '#FFFFFF', 4, 1, 'admin', '2026-05-30 15:33:05', '', '2026-12-30 23:55:45'),
	(5, 3023, '', '', '#2DA8A8', '#FFFFFF', 5, 1, 'admin', '2026-05-30 15:33:05', '', '2026-12-30 23:55:45'),
	(6, 1, '', '', '#5B6B8C', '#FFFFFF', 6, 1, 'admin', '2026-05-30 15:33:05', '', '2026-12-30 23:55:45'),
	(7, 2001, '/pages/business/enterprise/index', 'home-fill', '#3D6DF7', '#FFFFFF', 1, 1, 'admin', '2026-05-30 15:33:05', '', '2026-12-30 23:55:45'),
	(8, 2059, '/pages/business/store/index', 'home', '#3D6DF7', '#FFFFFF', 2, 1, 'admin', '2026-05-30 15:33:05', '', '2026-12-30 23:55:45'),
	(9, 2007, '/pages/business/schedule/index', 'calendar', '#FF7D35', '#FFFFFF', 3, 1, 'admin', '2026-05-30 15:33:05', '', '2026-12-30 23:55:45'),
	(10, 2065, '/pages/business/sales/index', 'edit-pen', '#3D6DF7', '#FFFFFF', 4, 1, 'admin', '2026-05-30 15:33:05', '', '2026-12-30 23:55:45'),
	(11, 2072, '/pages/business/order/index', 'list', '#3D6DF7', '#FFFFFF', 5, 1, 'admin', '2026-05-30 15:33:05', '', '2026-12-30 23:55:45'),
	(12, 2076, '/pages/business/plan/index', 'file-text', '#3D6DF7', '#FFFFFF', 6, 1, 'admin', '2026-05-30 15:33:05', '', '2026-12-30 23:55:45'),
	(13, 2013, '/pages/attendance/record', 'file-text', '#FF7D35', '#FFFFFF', 1, 1, 'admin', '2026-05-30 15:33:05', '', '2026-12-30 23:55:45'),
	(14, 2014, '/pages/attendance/rule', 'setting', '#FF7D35', '#FFFFFF', 2, 1, 'admin', '2026-05-30 15:33:06', '', '2026-12-30 23:55:45'),
	(15, 2080, '/pages/attendance/config', 'grid', '#FF7D35', '#FFFFFF', 3, 1, 'admin', '2026-05-30 15:33:06', '', '2026-12-30 23:55:45'),
	(16, 2022, '/pages/wms/supplier/index', 'account', '#2F9E6E', '#FFFFFF', 1, 1, 'admin', '2026-05-30 15:33:06', '', '2026-12-30 23:55:45'),
	(17, 2028, '/pages/wms/product/index', 'list', '#2F9E6E', '#FFFFFF', 2, 1, 'admin', '2026-05-30 15:33:06', '', '2026-12-30 23:55:45'),
	(18, 2034, '/pages/wms/stockIn/index', 'arrow-down', '#2F9E6E', '#FFFFFF', 3, 1, 'admin', '2026-05-30 15:33:06', '', '2026-12-30 23:55:45'),
	(19, 2041, '/pages/wms/shipment/index', 'arrow-up', '#2F9E6E', '#FFFFFF', 4, 1, 'admin', '2026-05-30 15:33:06', '', '2026-12-30 23:55:45'),
	(20, 2048, '/pages/wms/stock/index', 'search', '#2F9E6E', '#FFFFFF', 5, 1, 'admin', '2026-05-30 15:33:06', '', '2026-12-30 23:55:45'),
	(21, 2050, '/pages/wms/stockCheck/index', 'checkmark-circle', '#2F9E6E', '#FFFFFF', 6, 1, 'admin', '2026-05-30 15:33:06', '', '2026-12-30 23:55:45'),
	(23, 2057, '/pages/wms/report/index', 'list-dot', '#2F9E6E', '#FFFFFF', 8, 1, 'admin', '2026-05-30 15:33:06', '', '2026-12-30 23:55:45'),
	(24, 3001, '/pages/finance/planAudit/index', 'checkmark', '#7C5CE7', '#FFFFFF', 1, 1, 'admin', '2026-05-30 15:33:06', '', '2026-12-30 23:55:45'),
	(25, 3002, '/pages/finance/reimbursement/index', 'edit-pen', '#7C5CE7', '#FFFFFF', 2, 1, 'admin', '2026-05-30 15:33:06', '', '2026-12-30 23:55:45'),
	(26, 3003, '/pages/finance/reimbursementReport/index', 'file-text', '#7C5CE7', '#FFFFFF', 3, 1, 'admin', '2026-05-30 15:33:06', '', '2026-12-30 23:55:45'),
	(27, 100, '/pages/system/user/index', 'account', '#2DA8A8', '#FFFFFF', 1, 1, 'admin', '2026-05-30 15:33:06', '', '2026-12-30 23:55:45'),
	(28, 3024, '/pages/admin/feedback/index', 'edit-pen', '#2DA8A8', '#FFFFFF', 2, 1, 'admin', '2026-05-30 15:33:06', '', '2026-12-30 23:55:45'),
	(29, 103, '/pages/system/dept/index', 'setting', '#2DA8A8', '#FFFFFF', 3, 1, 'admin', '2026-05-30 15:33:06', 'admin', '2026-12-30 23:55:45'),
	(30, 104, '/pages/system/post/index', 'bookmark', '#2DA8A8', '#FFFFFF', 4, 1, 'admin', '2026-05-30 15:33:06', '', '2026-12-30 23:55:45'),
	(31, 107, '/pages/system/notice/index', 'chat', '#2DA8A8', '#FFFFFF', 5, 1, 'admin', '2026-05-30 15:33:06', '', '2026-12-30 23:55:45'),
	(32, 101, '', 'man-add', '#5B6B8C', '#FFFFFF', 1, 0, 'admin', '2026-05-30 15:33:06', '', '2026-12-30 23:55:45'),
	(33, 102, '', 'list', '#5B6B8C', '#FFFFFF', 2, 0, 'admin', '2026-05-30 15:33:06', '', '2026-12-30 23:55:45'),
	(34, 105, '', 'file-text', '#5B6B8C', '#FFFFFF', 3, 0, 'admin', '2026-05-30 15:33:06', '', '2026-12-30 23:55:45'),
	(35, 106, '', 'setting', '#5B6B8C', '#FFFFFF', 4, 0, 'admin', '2026-05-30 15:33:06', '', '2026-12-30 23:55:45'),
	(37, 3031, '/pages/attendance/index', 'clock', '#FF7D35', '#FFFFFF', 1, 1, 'admin', '2026-05-31 21:55:36', '', '2026-12-30 23:55:45'),
	(40, 3034, '/pages/business/cardItem/index', 'star', '#7C5CE7', '#FFFFFF', 7, 1, 'admin', '2026-06-05 23:18:59', '', '2026-12-30 23:55:45'),
	(44, 3058, '/pages/business/customer/index', 'account', '#3D6DF7', '#FFFFFF', 9, 1, 'admin', '2026-06-05 23:18:59', '', '2026-12-30 23:55:45'),
	(47, 3067, '/pages/wms/warehouse/index', 'home', '#2F9E6E', '#FFFFFF', 7, 1, 'admin', '2026-06-20 19:59:16', '', '2026-12-30 23:55:45'),
	(48, 3072, '/pages/wms/stockTransfer/index', 'swap', '#2F9E6E', '#FFFFFF', 9, 1, 'admin', '2026-06-20 19:59:16', '', '2026-12-30 23:55:45'),
	(49, 3093, '', '', '#D9821B', '#FFFFFF', 7, 1, 'admin', '2026-07-23 14:31:49', '', '2026-12-30 23:55:45'),
	(50, 3094, '/pages/train/index', 'book', '#D9821B', '#FFFFFF', 1, 1, 'admin', '2026-07-23 14:31:49', '', '2026-12-30 23:55:45'),
	(51, 3100, '/pages/train/record', 'file-text', '#D9821B', '#FFFFFF', 2, 1, 'admin', '2026-07-23 14:31:49', '', '2026-12-30 23:55:45'),
	(54, 3107, '/pages/train/index?mode=study', 'book-fill', '#D9821B', '#FFFFFF', 3, 1, 'admin', '2026-07-23 15:33:08', '', '2026-12-30 23:55:45'),
	(55, 3109, '/pages/train/stats', 'column-line', '#D9821B', '#FFFFFF', 3, 1, 'admin', '2026-07-24 14:47:45', '', '2026-12-30 23:55:45'),
	(56, 3132, '/pages/business/leave/list/index', 'edit-pen', '#FF7D35', '#FFFFFF', 4, 1, 'admin', '2026-07-27 09:04:32', '', '2026-12-30 23:55:45'),
	(57, 3142, '/pages/business/leave/myRest', 'calendar', '#FF7D35', '#FFFFFF', 5, 1, 'admin', '2026-07-27 09:04:32', '', '2026-12-30 23:55:45'),
	(59, 9007, '/pages/goal/index', 'bookmark', '#F2608C', '#FFFFFF', 7, 1, 'admin', '2026-08-15 19:16:59', '', '2026-12-30 23:55:45'),
	(60, 9001, '', '', '#F2608C', '#FFFFFF', 7, 1, 'admin', '2026-08-16 19:57:07', '', '2026-12-30 23:55:45'),
	(61, 9002, '/pages/goal/list', 'list', '#F2608C', '#FFFFFF', 1, 1, 'admin', '2026-08-16 19:57:07', '', '2026-12-30 23:55:45'),
	(62, 9003, '/pages/goal/dashboard', 'grid', '#F2608C', '#FFFFFF', 2, 1, 'admin', '2026-08-16 19:57:07', '', '2026-12-30 23:55:45'),
	(63, 9008, '/pages/goal/adjustLog', 'edit-pen', '#F2608C', '#FFFFFF', 3, 1, 'admin', '2026-08-16 19:57:07', '', '2026-12-30 23:55:45'),
	(64, 5000, '/pages/visit/index', 'chat', '#3D6DF7', '#FFFFFF', 11, 1, 'admin', '2026-08-16 19:57:07', '', '2026-12-31 14:32:21'),
	(65, 9020, '/pages/finance/refundAudit/index', 'close-circle', '#7C5CE7', '#FFFFFF', 4, 1, 'admin', '2026-08-24 08:39:00', '', '2026-12-30 23:55:45'),
	(66, 5020, '/pages/business/customerCard/index', 'tags-fill', '#3D6DF7', '#FFFFFF', 10, 1, 'admin', '2026-12-31 14:32:21', '', '2026-12-31 14:32:21');
/*!40000 ALTER TABLE `sys_app_menu` ENABLE KEYS */;

-- 导出  表 fuchenpro.sys_banner 结构
DROP TABLE IF EXISTS `sys_banner`;
CREATE TABLE IF NOT EXISTS `sys_banner` (
  `banner_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '轮播图ID',
  `title` varchar(100) DEFAULT '' COMMENT '标题',
  `image` varchar(500) NOT NULL COMMENT '图片地址',
  `link_url` varchar(500) DEFAULT '' COMMENT '跳转链接',
  `link_title` varchar(100) DEFAULT '' COMMENT '链接标题(跳转页顶部显示)',
  `sort_order` int(11) NOT NULL DEFAULT '0' COMMENT '排序号(越小越前)',
  `status` char(1) NOT NULL DEFAULT '0' COMMENT '状态(0正常 1停用)',
  `remark` varchar(500) DEFAULT '' COMMENT '备注',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`banner_id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='轮播图表';

-- 正在导出表  fuchenpro.sys_banner 的数据：~3 rows (大约)
DELETE FROM `sys_banner`;
/*!40000 ALTER TABLE `sys_banner` DISABLE KEYS */;
INSERT INTO `sys_banner` (`banner_id`, `title`, `image`, `link_url`, `link_title`, `sort_order`, `status`, `remark`, `create_by`, `create_time`, `update_by`, `update_time`) VALUES
	(1, '欢迎使用', 'https://mydream-1302682813.cos.ap-shanghai.myqcloud.com/upload/20260525/2013839df589d2c49ea8077114163d65.png', '/pages/admin/about/detail?aboutId=1', '企业介绍', 1, '0', '默认轮播图1', 'admin', '2026-05-25 12:12:44', 'admin', '2026-12-31 17:26:45'),
	(2, '高效协作', 'https://mydream-1302682813.cos.ap-shanghai.myqcloud.com/upload/20260525/dc2a7b15f1d8a42546db4ff9df042789.png', '', '', 2, '0', '默认轮播图2', 'admin', '2026-05-25 12:12:44', 'admin', '2026-05-25 12:40:25'),
	(3, '智能管理', 'https://mydream-1302682813.cos.ap-shanghai.myqcloud.com/upload/20260525/40723ad7d6817b01ad81d7fb36e3b196.png', '', '', 3, '0', '默认轮播图3', 'admin', '2026-05-25 12:12:44', 'admin', '2026-05-25 12:40:43');
/*!40000 ALTER TABLE `sys_banner` ENABLE KEYS */;

-- 导出  表 fuchenpro.sys_config 结构
DROP TABLE IF EXISTS `sys_config`;
CREATE TABLE IF NOT EXISTS `sys_config` (
  `config_id` int(5) NOT NULL AUTO_INCREMENT COMMENT '参数主键',
  `config_name` varchar(100) DEFAULT '' COMMENT '参数名称',
  `config_key` varchar(100) DEFAULT '' COMMENT '参数键名',
  `config_value` varchar(500) DEFAULT '' COMMENT '参数键值',
  `config_type` char(1) DEFAULT 'N' COMMENT '系统内置（Y是 N否）',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  PRIMARY KEY (`config_id`)
) ENGINE=InnoDB AUTO_INCREMENT=150 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='参数配置表';

-- 正在导出表  fuchenpro.sys_config 的数据：~45 rows (大约)
DELETE FROM `sys_config`;
/*!40000 ALTER TABLE `sys_config` DISABLE KEYS */;
INSERT INTO `sys_config` (`config_id`, `config_name`, `config_key`, `config_value`, `config_type`, `create_by`, `create_time`, `update_by`, `update_time`, `remark`) VALUES
	(1, '主框架页-默认皮肤样式名称', 'sys.index.skinName', 'skin-blue', 'Y', 'admin', '2026-04-25 01:10:53', '', NULL, '蓝色 skin-blue、绿色 skin-green、紫色 skin-purple、红色 skin-red、黄色 skin-yellow'),
	(2, '用户管理-账号初始密码', 'sys.user.initPassword', '123456', 'Y', 'admin', '2026-04-25 01:10:53', 'admin', '2026-09-30 00:27:41', '初始化密码 123456'),
	(3, '主框架页-侧边栏主题', 'sys.index.sideTheme', 'theme-dark', 'Y', 'admin', '2026-04-25 01:10:53', '', NULL, '深色主题theme-dark，浅色主题theme-light'),
	(4, '账号自助-验证码开关', 'sys.account.captchaEnabled', 'true', 'Y', 'admin', '2026-04-25 01:10:53', 'admin', '2026-09-30 00:27:40', '是否开启验证码功能（true开启，false关闭）'),
	(5, '账号自助-是否开启用户注册功能', 'sys.account.registerUser', 'false', 'Y', 'admin', '2026-04-25 01:10:53', 'admin', '2026-09-30 00:27:40', '是否开启注册用户功能（true开启，false关闭）'),
	(6, '用户登录-黑名单列表', 'sys.login.blackIPList', '', 'Y', 'admin', '2026-04-25 01:10:53', 'admin', '2026-09-30 00:27:40', '设置登录IP黑名单限制，多个匹配项以;分隔，支持匹配（*通配、网段）'),
	(7, '用户管理-初始密码修改策略', 'sys.account.initPasswordModify', '1', 'Y', 'admin', '2026-04-25 01:10:53', 'admin', '2026-09-30 00:27:40', '0：初始密码修改策略关闭，没有任何提示，1：提醒用户，如果未修改初始密码，则在登录时就会提醒修改密码对话框'),
	(8, '用户管理-账号密码更新周期', 'sys.account.passwordValidateDays', '0', 'Y', 'admin', '2026-04-25 01:10:53', 'admin', '2026-09-30 00:27:41', '密码更新周期（填写数字，数据初始化值为0不限制，若修改必须为大于0小于365的正整数），如果超过这个周期登录系统时，则在登录时就会提醒修改密码对话框'),
	(9, '用户管理-密码字符范围', 'sys.account.chrtype', '0', 'Y', 'admin', '2026-04-25 01:10:54', 'admin', '2026-09-30 00:27:40', '默认任意字符范围，0任意（密码可以输入任意字符），1数字（密码只能为0-9数字），2英文字母（密码只能为a-z和A-Z字母），3字母和数字（密码必须包含字母，数字）,4字母数字和特殊字符（目前支持的特殊字符包括：~!@#$%^&*()-=_+）'),
	(101, '登录过期时间', 'sys.login.expireTime', '1440', 'Y', 'admin', '2026-06-08 13:31:42', 'admin', '2026-09-30 00:27:40', 'Token有效期（分钟），影响Web端和APP端'),
	(102, '启用腾讯云COS', 'sys.cos.enabled', 'true', 'Y', 'admin', '2026-06-08 13:31:42', 'admin', '2026-09-30 00:27:45', '是否启用腾讯云对象存储'),
	(103, '腾讯云SecretId', 'sys.cos.secretId', 'REDACTED_SECRET_ID', 'Y', 'admin', '2026-06-08 13:31:42', 'admin', '2026-09-30 00:27:45', '腾讯云COS SecretId'),
	(104, '腾讯云SecretKey', 'sys.cos.secretKey', 'REDACTED_SECRET_KEY', 'Y', 'admin', '2026-06-08 13:31:42', 'admin', '2026-09-30 00:27:45', '腾讯云COS SecretKey'),
	(105, 'COS存储桶名称', 'sys.cos.bucket', 'synolife-1443627946', 'Y', 'admin', '2026-06-08 13:31:42', 'admin', '2026-09-30 00:27:45', '腾讯云COS存储桶名称'),
	(106, 'COS地域', 'sys.cos.region', 'ap-shanghai', 'Y', 'admin', '2026-06-08 13:31:42', 'admin', '2026-09-30 00:27:45', '腾讯云COS地域'),
	(107, 'COS自定义域名', 'sys.cos.domain', '', 'Y', 'admin', '2026-06-08 13:31:42', 'admin', '2026-09-30 00:27:45', '腾讯云COS自定义域名'),
	(108, '允许修改套餐次数', 'biz.sales.packageQuantityEditable', 'true', 'Y', 'admin', '2026-06-08 13:31:42', 'admin', '2026-08-22 21:41:15', '销售开单中是否允许修改套餐次数，影响Web端和APP端'),
	(109, '允许修改套餐成交金额', 'biz.sales.packageDealAmountEditable', 'true', 'Y', 'admin', '2026-06-08 13:31:42', 'admin', '2026-08-22 21:41:15', '销售开单中是否允许修改套餐成交金额，影响Web端和APP端'),
	(110, '允许修改套餐实付金额', 'biz.sales.packagePaidAmountEditable', 'true', 'Y', 'admin', '2026-06-08 13:31:42', 'admin', '2026-08-22 21:41:15', '销售开单中是否允许修改套餐实付金额，影响Web端和APP端'),
	(111, '允许手动输入打卡地址', 'biz.attendance.allowManualAddress', 'false', 'Y', '', '2026-06-20 00:14:57', 'admin', '2026-08-22 21:41:15', '控制APP端考勤打卡是否允许手动输入地址，关闭后定位失败时无法手动输入'),
	(112, '高德Web服务Key', 'sys.amap.webServiceKey', 'd184e115457658cbcf3f92ed8e3a1772', 'Y', 'admin', '2026-06-21 12:46:55', 'admin', '2026-09-30 00:27:45', '高德地图Web服务API Key，用于逆地理编码和IP定位'),
	(113, '高德JS API Key', 'sys.amap.jsKey', 'fa588d6bc9fbc9dce1f0c379e40f9faa', 'Y', 'admin', '2026-06-21 12:46:55', 'admin', '2026-06-26 02:43:04', '高德地图JS API Key，用于前端地图组件加载'),
	(114, '高德安全密钥', 'sys.amap.securityJsCode', '19ef226bdd6e4a6276d45ed1e5cb9a475', 'Y', 'admin', '2026-06-21 12:46:55', 'admin', '2026-09-30 00:27:45', '高德地图JS API安全密钥'),
	(118, '用户初始密码', 'sys.security.initPassword', '123456', 'Y', 'admin', '2026-06-21 13:20:16', 'admin', '2026-06-26 02:43:03', '新建用户和重置密码时的默认密码'),
	(119, '令牌续期阈值', 'sys.login.tokenRefreshThreshold', '20', 'Y', 'admin', '2026-06-21 13:20:16', 'admin', '2026-09-30 00:27:40', '令牌剩余有效期低于此值时自动续期（分钟）'),
	(125, '数据库备份启用', 'sys.backup.enabled', 'true', 'Y', '', '2026-06-21 23:58:36', '', NULL, NULL),
	(126, '数据库备份时间', 'sys.backup.time', '02:00', 'Y', '', '2026-06-21 23:58:36', 'pengpeng', '2026-07-01 09:01:25', NULL),
	(127, '备份保留天数', 'sys.backup.retainDays', '30', 'Y', '', '2026-06-21 23:58:36', '', NULL, NULL),
	(131, 'mysqldump路径', 'sys.backup.mysqldumpPath', 'mysqldump', 'Y', '', '2026-06-22 00:14:45', '', NULL, NULL),
	(132, '应用名称', 'app.about.name', '赛诺美生', 'Y', 'admin', '2026-07-24 20:14:15', 'admin', '2026-07-26 12:50:11', 'App关于我们页显示的应用名称'),
	(133, '官方邮箱', 'app.about.email', 'synolife@synolife.com', 'Y', 'admin', '2026-07-24 20:14:15', 'admin', '2026-07-26 12:50:11', 'App关于我们页显示的官方邮箱'),
	(134, '版权信息', 'app.about.copyright', 'Copyright © 2025 synolife.com ', 'Y', 'admin', '2026-07-24 20:14:15', 'admin', '2026-07-26 12:50:12', 'App关于我们页显示的版权信息'),
	(135, '常见问题', 'app.faq.content', '[{"title":"赛诺美生问题","childList":[{"title":"赛诺美生如何获取账号？","content":"请联系公司管理员获取员工的登录账号。"},{"title":"赛诺美生可以在不同的设备登录吗？","content":"可以，但是要注意保管好自己的账号密码，不要在不信任的设备登录。"},{"title":"赛诺美生官网地址多少？","content":"目前还没有上线官网，敬请期待。"}]},{"title":"其他问题","childList":[{"title":"如何退出登录？","content":"请点击[我的] - [应用设置] - [退出登录]即可退出登录"},{"title":"如何修改用户头像？","content":"请点击[我的] - [选择头像] - [点击提交]即可更换用户头像"},{"title":"如何修改登录密码？","content":"请点击[我的] - [应用设置] - [修改密码]即可修改登录密码"}]}]', 'Y', 'admin', '2026-07-24 20:14:15', 'admin', '2026-07-26 12:50:12', 'App常见问题页的问答数据，JSON格式：[{title,childList:[{title,content}]}]'),
	(136, 'APP首页问候语', 'sys.app.welcomeSlogan', '', 'Y', 'admin', '2026-07-26 12:49:32', 'admin', '2026-07-26 12:50:12', 'APP首页欢迎文字后缀'),
	(137, '目标预警-距周期结束天数', 'goal.warn.days', '3', 'Y', 'admin', '2026-08-15 19:16:59', '', NULL, '距周期结束N天开始检测完成率预警'),
	(138, '目标预警-完成率阈值', 'goal.warn.rate', '0.70', 'Y', 'admin', '2026-08-15 19:16:59', '', NULL, '完成率低于此阈值触发预警'),
	(140, '目标拆解-允许浮动比例', 'goal.split.tolerance', '0.05', 'Y', 'admin', '2026-08-15 19:16:59', '', NULL, '子目标之和与父级允许±浮动比例'),
	(141, '销售开单是否允许欠款', 'biz.sales.allowOwed', 'true', 'Y', 'admin', '2026-08-17 23:00:04', 'admin', '2026-08-22 21:41:15', '关闭后开单时实付金额必须等于成交金额'),
	(142, '销售开单是否允许修改开单时间', 'biz.sales.allowTimeModify', 'true', 'Y', 'admin', '2026-08-18 16:40:39', 'admin', '2026-08-22 21:41:15', '关闭后开单时不允许修改开单时间，强制使用当前时间'),
	(143, 'sys.account.captchaExpire', 'sys.account.captchaExpire', '5', 'Y', 'admin', '2026-08-21 17:57:42', 'admin', '2026-09-30 00:27:40', ''),
	(144, 'sys.account.maxRetryCount', 'sys.account.maxRetryCount', '5', 'Y', 'admin', '2026-08-21 17:57:42', 'admin', '2026-09-30 00:27:41', ''),
	(145, 'sys.account.lockTime', 'sys.account.lockTime', '10', 'Y', 'admin', '2026-08-21 17:57:42', 'admin', '2026-09-30 00:27:41', ''),
	(147, '默认周末双休', 'biz.attendance.defaultWeekendRest', 'false', 'Y', 'admin', '2026-08-22 21:41:15', '', NULL, '开启后未配置休息日方案的员工APP端默认周六日休息'),
	(148, '系统在线状态', 'system_online', 'true', 'Y', 'admin', '2026-08-23 00:29:44', '', '2026-08-24 14:25:12', '一键下线开关 true在线/false离线'),
	(149, '系统状态同步间隔', 'system_online_sync_interval', '360', 'Y', 'admin', '2026-08-23 00:29:44', '', '2026-09-30 00:27:37', '离线状态DB同步间隔秒数 60-86400');
/*!40000 ALTER TABLE `sys_config` ENABLE KEYS */;

-- 导出  表 fuchenpro.sys_db_backup 结构
DROP TABLE IF EXISTS `sys_db_backup`;
CREATE TABLE IF NOT EXISTS `sys_db_backup` (
  `backup_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '备份ID',
  `file_name` varchar(200) NOT NULL DEFAULT '' COMMENT '备份文件名',
  `file_size` bigint(20) NOT NULL DEFAULT '0' COMMENT '文件大小(字节)',
  `cos_path` varchar(500) DEFAULT '' COMMENT 'COS存储路径',
  `cos_url` varchar(500) DEFAULT '' COMMENT 'COS访问URL',
  `backup_type` varchar(20) NOT NULL DEFAULT 'auto' COMMENT '备份类型(auto自动/manual手动)',
  `status` varchar(20) NOT NULL DEFAULT 'success' COMMENT '状态(success成功/failed失败)',
  `duration` decimal(10,2) DEFAULT '0.00' COMMENT '耗时(秒)',
  `error_message` text COMMENT '错误信息',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`backup_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='数据库备份记录表';

-- 正在导出表  fuchenpro.sys_db_backup 的数据：~17 rows (大约)
DELETE FROM `sys_db_backup`;
/*!40000 ALTER TABLE `sys_db_backup` DISABLE KEYS */;
/*!40000 ALTER TABLE `sys_db_backup` ENABLE KEYS */;

-- 导出  表 fuchenpro.sys_dept 结构
DROP TABLE IF EXISTS `sys_dept`;
CREATE TABLE IF NOT EXISTS `sys_dept` (
  `dept_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '部门id',
  `parent_id` bigint(20) DEFAULT '0' COMMENT '父部门id',
  `ancestors` varchar(50) DEFAULT '' COMMENT '祖级列表',
  `dept_name` varchar(30) DEFAULT '' COMMENT '部门名称',
  `order_num` int(4) DEFAULT '0' COMMENT '显示顺序',
  `leader` varchar(20) DEFAULT NULL COMMENT '负责人',
  `phone` varchar(11) DEFAULT NULL COMMENT '联系电话',
  `email` varchar(50) DEFAULT NULL COMMENT '邮箱',
  `status` char(1) DEFAULT '0' COMMENT '部门状态（0正常 1停用）',
  `del_flag` char(1) DEFAULT '0' COMMENT '删除标志（0代表存在 2代表删除）',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`dept_id`)
) ENGINE=InnoDB AUTO_INCREMENT=211 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='部门表';

-- 正在导出表  fuchenpro.sys_dept 的数据：~13 rows (大约)
DELETE FROM `sys_dept`;
/*!40000 ALTER TABLE `sys_dept` DISABLE KEYS */;
INSERT INTO `sys_dept` (`dept_id`, `parent_id`, `ancestors`, `dept_name`, `order_num`, `leader`, `phone`, `email`, `status`, `del_flag`, `create_by`, `create_time`, `update_by`, `update_time`) VALUES
	(100, 0, '0', '赛诺美生', 0, '汪志', '15888888888', 'ry@qq.com', '0', '0', 'admin', '2026-04-25 01:10:44', 'admin', '2026-07-28 23:35:17'),
	(101, 100, '0,100', '赛诺·森品牌', 1, '若依', '15888888888', 'ry@qq.com', '0', '0', 'admin', '2026-04-25 01:10:44', 'admin', '2026-06-04 22:41:14'),
	(102, 100, '0,100', '长沙分公司', 2, '若依', '15888888888', 'ry@qq.com', '0', '2', 'admin', '2026-04-25 01:10:44', '', NULL),
	(103, 101, '0,100,101', '事业1部', 1, '若依', '15888888888', 'ry@qq.com', '0', '0', 'admin', '2026-04-25 01:10:44', 'admin', '2026-06-04 22:40:15'),
	(104, 101, '0,100,101', '事业2部', 2, '若依', '15888888888', 'ry@qq.com', '0', '0', 'admin', '2026-04-25 01:10:45', 'admin', '2026-06-04 22:40:24'),
	(105, 101, '0,100,101', '事业3部', 3, '若依', '15888888888', 'ry@qq.com', '0', '0', 'admin', '2026-04-25 01:10:45', 'admin', '2026-06-04 22:40:34'),
	(106, 101, '0,100,101', '事业5部', 4, '若依', '15888888888', 'ry@qq.com', '0', '0', 'admin', '2026-04-25 01:10:45', 'admin', '2026-06-04 22:40:42'),
	(107, 101, '0,100,101', '运维部门', 5, '若依', '15888888888', 'ry@qq.com', '0', '2', 'admin', '2026-04-25 01:10:45', '', NULL),
	(108, 102, '0,100,102', '市场部门', 1, '若依', '15888888888', 'ry@qq.com', '0', '2', 'admin', '2026-04-25 01:10:45', '', NULL),
	(109, 102, '0,100,102', '财务部门', 2, '若依', '15888888888', 'ry@qq.com', '0', '2', 'admin', '2026-04-25 01:10:45', '', NULL),
	(200, 103, '0,100,101,103', 'A组', 0, NULL, NULL, NULL, '0', '0', 'admin', '2026-08-16 00:15:06', 'admin', '2026-12-28 17:15:29'),
	(210, 103, '0,100,101,103', 'B组', 0, NULL, NULL, NULL, '0', '0', 'admin', '2026-12-28 17:15:39', '', NULL);
/*!40000 ALTER TABLE `sys_dept` ENABLE KEYS */;

-- 导出  表 fuchenpro.sys_dict_data 结构
DROP TABLE IF EXISTS `sys_dict_data`;
CREATE TABLE IF NOT EXISTS `sys_dict_data` (
  `dict_code` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '字典编码',
  `dict_sort` int(4) DEFAULT '0' COMMENT '字典排序',
  `dict_label` varchar(100) DEFAULT '' COMMENT '字典标签',
  `dict_value` varchar(100) DEFAULT '' COMMENT '字典键值',
  `dict_type` varchar(100) DEFAULT '' COMMENT '字典类型',
  `css_class` varchar(100) DEFAULT NULL COMMENT '样式属性（其他样式扩展）',
  `list_class` varchar(100) DEFAULT NULL COMMENT '表格回显样式',
  `is_default` char(1) DEFAULT 'N' COMMENT '是否默认（Y是 N否）',
  `status` char(1) DEFAULT '0' COMMENT '状态（0正常 1停用）',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  PRIMARY KEY (`dict_code`)
) ENGINE=InnoDB AUTO_INCREMENT=315 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='字典数据表';

-- 正在导出表  fuchenpro.sys_dict_data 的数据：~181 rows (大约)
DELETE FROM `sys_dict_data`;
/*!40000 ALTER TABLE `sys_dict_data` DISABLE KEYS */;
INSERT INTO `sys_dict_data` (`dict_code`, `dict_sort`, `dict_label`, `dict_value`, `dict_type`, `css_class`, `list_class`, `is_default`, `status`, `create_by`, `create_time`, `update_by`, `update_time`, `remark`) VALUES
	(1, 1, '男', '0', 'sys_user_sex', '', '', 'Y', '0', 'admin', '2026-04-25 01:10:52', '', NULL, '性别男'),
	(2, 2, '女', '1', 'sys_user_sex', '', '', 'N', '0', 'admin', '2026-04-25 01:10:52', '', NULL, '性别女'),
	(3, 3, '未知', '2', 'sys_user_sex', '', '', 'N', '0', 'admin', '2026-04-25 01:10:52', '', NULL, '性别未知'),
	(4, 1, '显示', '0', 'sys_show_hide', '', 'primary', 'Y', '0', 'admin', '2026-04-25 01:10:52', '', NULL, '显示菜单'),
	(5, 2, '隐藏', '1', 'sys_show_hide', '', 'danger', 'N', '0', 'admin', '2026-04-25 01:10:52', '', NULL, '隐藏菜单'),
	(6, 1, '正常', '0', 'sys_normal_disable', '', 'primary', 'Y', '0', 'admin', '2026-04-25 01:10:52', '', NULL, '正常状态'),
	(7, 2, '停用', '1', 'sys_normal_disable', '', 'danger', 'N', '0', 'admin', '2026-04-25 01:10:52', '', NULL, '停用状态'),
	(8, 1, '正常', '0', 'sys_job_status', '', 'primary', 'Y', '0', 'admin', '2026-04-25 01:10:52', '', NULL, '正常状态'),
	(9, 2, '暂停', '1', 'sys_job_status', '', 'danger', 'N', '0', 'admin', '2026-04-25 01:10:52', '', NULL, '停用状态'),
	(10, 1, '默认', 'DEFAULT', 'sys_job_group', '', '', 'Y', '0', 'admin', '2026-04-25 01:10:52', '', NULL, '默认分组'),
	(11, 2, '系统', 'SYSTEM', 'sys_job_group', '', '', 'N', '0', 'admin', '2026-04-25 01:10:52', '', NULL, '系统分组'),
	(12, 1, '是', 'Y', 'sys_yes_no', '', 'primary', 'Y', '0', 'admin', '2026-04-25 01:10:52', '', NULL, '系统默认是'),
	(13, 2, '否', 'N', 'sys_yes_no', '', 'danger', 'N', '0', 'admin', '2026-04-25 01:10:52', '', NULL, '系统默认否'),
	(14, 1, '通知', '1', 'sys_notice_type', '', 'warning', 'Y', '0', 'admin', '2026-04-25 01:10:52', '', NULL, '通知'),
	(15, 2, '公告', '2', 'sys_notice_type', '', 'success', 'N', '0', 'admin', '2026-04-25 01:10:52', '', NULL, '公告'),
	(16, 1, '正常', '0', 'sys_notice_status', '', 'primary', 'Y', '0', 'admin', '2026-04-25 01:10:52', '', NULL, '正常状态'),
	(17, 2, '关闭', '1', 'sys_notice_status', '', 'danger', 'N', '0', 'admin', '2026-04-25 01:10:52', '', NULL, '关闭状态'),
	(18, 99, '其他', '0', 'sys_oper_type', '', 'info', 'N', '0', 'admin', '2026-04-25 01:10:53', '', NULL, '其他操作'),
	(19, 1, '新增', '1', 'sys_oper_type', '', 'info', 'N', '0', 'admin', '2026-04-25 01:10:53', '', NULL, '新增操作'),
	(20, 2, '修改', '2', 'sys_oper_type', '', 'info', 'N', '0', 'admin', '2026-04-25 01:10:53', '', NULL, '修改操作'),
	(21, 3, '删除', '3', 'sys_oper_type', '', 'danger', 'N', '0', 'admin', '2026-04-25 01:10:53', '', NULL, '删除操作'),
	(22, 4, '其它', '4', 'sys_oper_type', '', 'primary', 'N', '0', 'admin', '2026-04-25 01:10:53', 'admin', '2026-04-27 23:37:05', '授权操作'),
	(23, 5, '导出', '5', 'sys_oper_type', '', 'warning', 'N', '0', 'admin', '2026-04-25 01:10:53', '', NULL, '导出操作'),
	(24, 6, '导入', '6', 'sys_oper_type', '', 'warning', 'N', '0', 'admin', '2026-04-25 01:10:53', '', NULL, '导入操作'),
	(25, 7, '强退', '7', 'sys_oper_type', '', 'danger', 'N', '0', 'admin', '2026-04-25 01:10:53', '', NULL, '强退操作'),
	(26, 8, '生成代码', '8', 'sys_oper_type', '', 'warning', 'N', '0', 'admin', '2026-04-25 01:10:53', '', NULL, '生成操作'),
	(27, 9, '清空数据', '9', 'sys_oper_type', '', 'danger', 'N', '0', 'admin', '2026-04-25 01:10:53', '', NULL, '清空操作'),
	(28, 1, '成功', '0', 'sys_common_status', '', 'primary', 'N', '0', 'admin', '2026-04-25 01:10:53', '', NULL, '正常状态'),
	(29, 2, '失败', '1', 'sys_common_status', '', 'danger', 'N', '0', 'admin', '2026-04-25 01:10:53', '', NULL, '停用状态'),
	(100, 1, '专业店', '1', 'biz_enterprise_type', '', 'primary', 'N', '0', 'admin', '2026-04-27 18:23:54', 'admin', '2026-05-06 16:51:58', NULL),
	(101, 2, '综合店', '2', 'biz_enterprise_type', '', 'success', 'N', '0', 'admin', '2026-04-27 18:23:54', 'admin', '2026-04-27 23:36:29', NULL),
	(102, 3, '前庭后院', '3', 'biz_enterprise_type', '', 'danger', 'N', '0', 'admin', '2026-04-27 18:23:54', 'admin', '2026-05-06 16:54:33', NULL),
	(103, 1, 'A级', '1', 'biz_enterprise_level', '', 'danger', 'N', '0', 'admin', '2026-04-27 18:23:54', '', NULL, NULL),
	(104, 2, 'B级', '2', 'biz_enterprise_level', '', 'warning', 'N', '0', 'admin', '2026-04-27 18:23:54', '', NULL, NULL),
	(105, 3, 'C级', '3', 'biz_enterprise_level', '', 'info', 'Y', '0', 'admin', '2026-04-27 18:23:54', '', NULL, NULL),
	(106, 1, '爆卡', '1', 'biz_schedule_purpose', '', 'danger', 'N', '0', 'admin', '2026-04-28 15:36:55', '', NULL, NULL),
	(107, 2, '销售', '2', 'biz_schedule_purpose', '', 'success', 'N', '0', 'admin', '2026-04-28 15:36:55', 'admin', '2026-05-02 22:48:47', NULL),
	(108, 3, '售后', '3', 'biz_schedule_purpose', '', 'warning', 'N', '0', 'admin', '2026-04-28 15:36:55', 'admin', '2026-05-02 22:48:51', NULL),
	(109, 4, '业务', '4', 'biz_schedule_purpose', '', 'primary', 'N', '0', 'admin', '2026-04-28 15:36:55', 'admin', '2026-05-02 22:49:02', NULL),
	(111, 2, '服务中', '2', 'biz_schedule_status', '', 'warning', 'N', '0', 'admin', '2026-04-28 16:25:35', '', NULL, NULL),
	(112, 3, '已完成', '3', 'biz_schedule_status', '', 'success', 'N', '0', 'admin', '2026-04-28 16:25:35', '', NULL, NULL),
	(113, 4, '已取消', '4', 'biz_schedule_status', '', 'danger', 'N', '0', 'admin', '2026-04-28 16:25:35', '', NULL, NULL),
	(114, 1, '已预约', '1', 'biz_schedule_status', '', 'primary', 'Y', '0', 'admin', '2026-04-28 17:36:58', '', NULL, NULL),
	(134, 1, '正常', '0', 'biz_attendance_status', '', 'success', 'N', '0', 'admin', '2026-04-29 07:46:25', '', NULL, NULL),
	(135, 2, '迟到', '1', 'biz_attendance_status', '', 'warning', 'N', '0', 'admin', '2026-04-29 07:46:25', '', NULL, NULL),
	(136, 3, '早退', '2', 'biz_attendance_status', '', 'warning', 'N', '0', 'admin', '2026-04-29 07:46:25', '', NULL, NULL),
	(137, 4, '迟到+早退', '3', 'biz_attendance_status', '', 'danger', 'N', '0', 'admin', '2026-04-29 07:46:25', '', NULL, NULL),
	(138, 5, '缺勤', '4', 'biz_attendance_status', '', 'danger', 'N', '0', 'admin', '2026-04-29 07:46:25', '', NULL, NULL),
	(139, 1, '院装-面部', '1', 'biz_product_category', '', 'primary', 'N', '0', 'admin', '2026-04-29 07:51:27', '', NULL, NULL),
	(140, 2, '院装-身体', '2', 'biz_product_category', '', 'success', 'N', '0', 'admin', '2026-04-29 07:51:27', '', NULL, NULL),
	(141, 3, '仪器-面部', '3', 'biz_product_category', '', 'warning', 'N', '0', 'admin', '2026-04-29 07:51:27', '', NULL, NULL),
	(142, 4, '仪器-身体', '4', 'biz_product_category', '', 'danger', 'N', '0', 'admin', '2026-04-29 07:51:27', '', NULL, NULL),
	(143, 5, '家居-面部', '5', 'biz_product_category', '', 'info', 'N', '0', 'admin', '2026-04-29 07:51:27', '', NULL, NULL),
	(144, 6, '家居-身体', '6', 'biz_product_category', '', 'default', 'N', '0', 'admin', '2026-04-29 07:51:27', '', NULL, NULL),
	(145, 1, '采购入库', '1', 'biz_stock_in_type', '', 'primary', 'Y', '0', 'admin', '2026-04-29 07:51:27', '', NULL, NULL),
	(146, 2, '退货入库', '2', 'biz_stock_in_type', '', 'warning', 'N', '0', 'admin', '2026-04-29 07:51:27', '', NULL, NULL),
	(147, 3, '其他入库', '3', 'biz_stock_in_type', '', 'info', 'N', '0', 'admin', '2026-04-29 07:51:27', '', NULL, NULL),
	(148, 1, '销售出库', '1', 'biz_stock_out_type', '', 'primary', 'Y', '0', 'admin', '2026-04-29 07:51:27', '', NULL, NULL),
	(149, 2, '调拨出库', '2', 'biz_stock_out_type', '', 'warning', 'N', '0', 'admin', '2026-04-29 07:51:27', '', NULL, NULL),
	(150, 3, '其他出库', '3', 'biz_stock_out_type', '', 'info', 'N', '0', 'admin', '2026-04-29 07:51:27', '', NULL, NULL),
	(151, 1, '待确认', '0', 'biz_doc_status', '', 'warning', 'Y', '0', 'admin', '2026-04-29 07:51:27', '', NULL, NULL),
	(152, 2, '已确认', '1', 'biz_doc_status', '', 'success', 'N', '0', 'admin', '2026-04-29 07:51:27', '', NULL, NULL),
	(153, 1, '箱', '1', 'biz_product_unit', '', '', 'N', '0', 'admin', '2026-04-29 14:08:25', '', NULL, NULL),
	(154, 2, '件', '2', 'biz_product_unit', '', '', 'N', '0', 'admin', '2026-04-29 14:08:25', '', NULL, NULL),
	(155, 3, '套', '3', 'biz_product_unit', '', '', 'N', '0', 'admin', '2026-04-29 14:08:25', '', NULL, NULL),
	(156, 4, '罐', '4', 'biz_product_unit', '', '', 'N', '0', 'admin', '2026-04-29 14:08:25', '', NULL, NULL),
	(157, 5, '盒', '5', 'biz_product_unit', '', '', 'Y', '0', 'admin', '2026-04-29 14:08:25', '', NULL, NULL),
	(158, 6, '袋', '6', 'biz_product_unit', '', '', 'N', '0', 'admin', '2026-04-29 14:08:25', '', NULL, NULL),
	(159, 7, '包', '7', 'biz_product_unit', '', '', 'N', '0', 'admin', '2026-04-29 14:08:25', '', NULL, NULL),
	(160, 1, '支', '1', 'biz_product_spec', '', '', 'Y', '0', 'admin', '2026-04-29 14:08:25', '', NULL, NULL),
	(161, 2, '瓶', '2', 'biz_product_spec', '', '', 'N', '0', 'admin', '2026-04-29 14:08:25', '', NULL, NULL),
	(162, 3, '件', '3', 'biz_product_spec', '', '', 'N', '0', 'admin', '2026-04-29 14:08:25', '', NULL, NULL),
	(163, 4, '套', '4', 'biz_product_spec', '', '', 'N', '0', 'admin', '2026-04-29 14:08:25', '', NULL, NULL),
	(164, 5, '片', '5', 'biz_product_spec', '', '', 'N', '0', 'admin', '2026-04-29 14:08:25', '', NULL, NULL),
	(165, 6, '个', '6', 'biz_product_spec', '', '', 'N', '0', 'admin', '2026-04-29 14:08:25', '', NULL, NULL),
	(166, 1, 'VIP', 'vip', 'biz_customer_tag', NULL, NULL, 'N', '0', 'admin', '2026-04-30 23:50:25', '', NULL, NULL),
	(167, 2, '普通', 'normal', 'biz_customer_tag', NULL, NULL, 'N', '0', 'admin', '2026-04-30 23:50:25', '', NULL, NULL),
	(168, 3, '重点客户', 'important', 'biz_customer_tag', NULL, NULL, 'N', '0', 'admin', '2026-04-30 23:50:25', '', NULL, NULL),
	(169, 4, '新客户', 'new', 'biz_customer_tag', NULL, NULL, 'N', '0', 'admin', '2026-04-30 23:50:25', '', NULL, NULL),
	(170, 5, '待跟进', 'follow', 'biz_customer_tag', NULL, NULL, 'N', '0', 'admin', '2026-04-30 23:50:25', '', NULL, NULL),
	(181, 1, '未成交', '0', 'biz_package_status', NULL, NULL, 'N', '0', 'admin', '2026-05-03 08:56:46', '', NULL, NULL),
	(182, 2, '已成交', '1', 'biz_package_status', NULL, NULL, 'N', '0', 'admin', '2026-05-03 08:56:46', '', NULL, NULL),
	(183, 3, '已用完', '2', 'biz_package_status', NULL, NULL, 'N', '0', 'admin', '2026-05-03 08:56:46', '', NULL, NULL),
	(184, 4, '足浴养生', '4', 'biz_enterprise_type', NULL, 'success', 'N', '0', 'admin', '2026-05-06 16:53:09', 'admin', '2026-05-06 16:53:22', NULL),
	(185, 5, '产后修复', '5', 'biz_enterprise_type', NULL, 'danger', 'N', '0', 'admin', '2026-05-06 16:54:14', 'admin', '2026-05-06 16:54:24', NULL),
	(186, 1, '铺垫', 'preparation', 'biz_archive_type', NULL, NULL, 'N', '0', 'admin', '2026-05-08 15:43:54', '', NULL, NULL),
	(187, 2, '开方案', 'plan', 'biz_archive_type', NULL, NULL, 'N', '0', 'admin', '2026-05-08 15:43:54', '', NULL, NULL),
	(188, 3, '销售', 'sales', 'biz_archive_type', NULL, NULL, 'N', '0', 'admin', '2026-05-08 15:43:54', '', NULL, NULL),
	(189, 4, '售后', 'after_sales', 'biz_archive_type', NULL, NULL, 'N', '0', 'admin', '2026-05-08 15:43:54', '', NULL, NULL),
	(190, 5, '回访', 'follow_up', 'biz_archive_type', NULL, NULL, 'N', '0', 'admin', '2026-05-08 15:43:54', '', NULL, NULL),
	(191, 1, '员工支出', '1', 'fin_reimbursement_expense_type', '', 'primary', 'Y', '0', 'admin', '2026-05-18 18:01:58', '', NULL, '个人先垫付，公司后报销'),
	(192, 2, '公司支出', '2', 'fin_reimbursement_expense_type', '', 'success', 'N', '0', 'admin', '2026-05-18 18:01:58', '', NULL, '公司直接支付'),
	(193, 0, '待审核', '0', 'fin_reimbursement_status', '', 'warning', 'Y', '0', 'admin', '2026-05-18 18:01:58', '', NULL, NULL),
	(194, 1, '已审核', '1', 'fin_reimbursement_status', '', 'success', 'N', '0', 'admin', '2026-05-18 18:01:58', '', NULL, NULL),
	(195, 2, '已驳回', '2', 'fin_reimbursement_status', '', 'danger', 'N', '0', 'admin', '2026-05-18 18:01:58', '', NULL, NULL),
	(196, 3, '已支付', '3', 'fin_reimbursement_status', '', 'info', 'N', '0', 'admin', '2026-05-18 18:01:58', '', NULL, NULL),
	(197, 1, '行程买票', '1', 'fin_reimbursement_category', '', 'primary', 'N', '0', 'admin', '2026-05-18 18:03:48', '', NULL, NULL),
	(198, 2, '销售费用', '2', 'fin_reimbursement_category', '', 'success', 'N', '0', 'admin', '2026-05-18 18:03:48', '', NULL, NULL),
	(199, 3, '行政支出', '3', 'fin_reimbursement_category', '', 'warning', 'N', '0', 'admin', '2026-05-18 18:03:48', '', NULL, NULL),
	(200, 4, '其它', '4', 'fin_reimbursement_category', '', 'info', 'Y', '0', 'admin', '2026-05-18 18:03:48', '', NULL, NULL),
	(207, 1, '开单', '0', 'biz_source_type', '', 'primary', 'Y', '0', 'admin', '2026-05-21 23:28:34', '', NULL, '销售开单'),
	(208, 2, '操作', '1', 'biz_source_type', '', 'success', 'N', '0', 'admin', '2026-05-21 23:28:34', '', NULL, '项目操作'),
	(209, 3, '还款', '2', 'biz_source_type', '', 'warning', 'N', '0', 'admin', '2026-05-21 23:28:34', '', NULL, '客户还款'),
	(210, 4, '手动', '3', 'biz_source_type', '', 'info', 'N', '0', 'admin', '2026-05-21 23:28:34', '', NULL, '手动建档'),
	(211, 1, '待确认', '0', 'biz_order_status', NULL, NULL, 'N', '0', 'admin', '2026-05-22 14:22:22', '', NULL, NULL),
	(212, 2, '企业已审', '1', 'biz_order_status', NULL, NULL, 'N', '0', 'admin', '2026-05-22 14:22:22', '', NULL, NULL),
	(213, 3, '财务已审', '2', 'biz_order_status', NULL, NULL, 'N', '0', 'admin', '2026-05-22 14:22:22', '', NULL, NULL),
	(214, 5, '已取消', '4', 'biz_order_status', NULL, NULL, 'N', '0', 'admin', '2026-05-22 14:22:22', '', NULL, NULL),
	(215, 1, '现金', 'cash', 'biz_payment_method', '', 'primary', 'Y', '0', 'admin', '2026-05-26 18:51:09', '', NULL, '现金支付'),
	(216, 2, '耗卡', 'card', 'biz_payment_method', '', 'success', 'N', '0', 'admin', '2026-05-26 18:51:09', '', NULL, '耗卡支付'),
	(218, 3, '赠送', 'gift', 'biz_payment_method', '', 'danger', 'N', '0', 'admin', '2026-05-26 18:51:09', '', NULL, '赠送（成交0实付0）'),
	(219, 1, '工作问题', '0', 'biz_feedback_type', '', 'danger', 'Y', '0', 'admin', '2026-05-30 13:09:54', '', NULL, NULL),
	(220, 2, '优化建议', '1', 'biz_feedback_type', '', 'warning', 'N', '0', 'admin', '2026-05-30 13:09:54', '', NULL, NULL),
	(221, 3, '其他', '2', 'biz_feedback_type', '', 'info', 'N', '0', 'admin', '2026-05-30 13:09:54', '', NULL, NULL),
	(222, 1, '待处理', '0', 'biz_feedback_status', '', 'info', 'Y', '0', 'admin', '2026-05-30 13:09:54', '', NULL, NULL),
	(223, 2, '处理中', '1', 'biz_feedback_status', '', 'warning', 'N', '0', 'admin', '2026-05-30 13:09:54', '', NULL, NULL),
	(224, 3, '已处理', '2', 'biz_feedback_status', '', 'success', 'N', '0', 'admin', '2026-05-30 13:09:54', '', NULL, NULL),
	(225, 4, '已关闭', '3', 'biz_feedback_status', '', 'info', 'N', '0', 'admin', '2026-05-30 13:09:54', '', NULL, NULL),
	(238, 1, '面部', '1', 'biz_card_item_category', '', 'primary', 'Y', '0', 'admin', '2026-06-01 19:06:44', '', NULL, NULL),
	(239, 2, '身体', '2', 'biz_card_item_category', '', 'success', 'N', '0', 'admin', '2026-06-01 19:06:44', '', NULL, NULL),
	(240, 3, '仪器', '3', 'biz_card_item_category', '', 'warning', 'N', '0', 'admin', '2026-06-01 19:06:44', '', NULL, NULL),
	(241, 4, '其他', '4', 'biz_card_item_category', '', 'info', 'N', '0', 'admin', '2026-06-01 19:06:44', '', NULL, NULL),
	(242, 1, '顺丰速运', 'shunfeng', 'logistics_company', '', 'primary', 'N', '0', 'admin', '2026-06-19 22:16:07', '', NULL, NULL),
	(243, 2, '中通快递', 'zhongtong', 'logistics_company', '', 'primary', 'N', '0', 'admin', '2026-06-19 22:16:07', '', NULL, NULL),
	(244, 3, '圆通速递', 'yuantong', 'logistics_company', '', 'primary', 'N', '0', 'admin', '2026-06-19 22:16:07', '', NULL, NULL),
	(245, 4, '申通快递', 'shentong', 'logistics_company', '', 'primary', 'N', '0', 'admin', '2026-06-19 22:16:07', '', NULL, NULL),
	(246, 5, '韵达快递', 'yunda', 'logistics_company', '', 'primary', 'N', '0', 'admin', '2026-06-19 22:16:07', '', NULL, NULL),
	(247, 6, '百世快递', 'baishi', 'logistics_company', '', 'primary', 'N', '0', 'admin', '2026-06-19 22:16:07', '', NULL, NULL),
	(248, 7, '极兔速递', 'jitu', 'logistics_company', '', 'primary', 'N', '0', 'admin', '2026-06-19 22:16:07', '', NULL, NULL),
	(249, 8, '邮政EMS', 'ems', 'logistics_company', '', 'primary', 'N', '0', 'admin', '2026-06-19 22:16:07', '', NULL, NULL),
	(250, 9, '德邦快递', 'debang', 'logistics_company', '', 'primary', 'N', '0', 'admin', '2026-06-19 22:16:07', '', NULL, NULL),
	(251, 10, '京东物流', 'jd', 'logistics_company', '', 'primary', 'N', '0', 'admin', '2026-06-19 22:16:07', '', NULL, NULL),
	(252, 11, '天天快递', 'tiantian', 'logistics_company', '', 'primary', 'N', '0', 'admin', '2026-06-19 22:16:08', '', NULL, NULL),
	(253, 12, '宅急送', 'zhaijisong', 'logistics_company', '', 'primary', 'N', '0', 'admin', '2026-06-19 22:16:08', '', NULL, NULL),
	(254, 1, '未签约', '0', 'biz_contract_status', '', 'info', 'Y', '0', 'admin', '2026-07-19 00:13:34', '', NULL, NULL),
	(255, 2, '已签约', '1', 'biz_contract_status', '', 'success', 'N', '0', 'admin', '2026-07-19 00:13:34', '', NULL, NULL),
	(256, 1, '固定时间', '0', 'biz_work_mode', '', 'primary', 'Y', '0', 'admin', '2026-07-19 00:44:05', '', NULL, NULL),
	(257, 2, '弹性打卡', '1', 'biz_work_mode', '', 'success', 'N', '0', 'admin', '2026-07-19 00:44:05', '', NULL, NULL),
	(258, 1, '专业知识', '1', 'biz_train_material_category', '', 'primary', 'Y', '0', 'admin', '2026-07-23 14:31:49', 'admin', '2026-07-24 17:20:41', NULL),
	(259, 2, '销售运营', '2', 'biz_train_material_category', '', 'success', 'N', '0', 'admin', '2026-07-23 14:31:49', 'admin', '2026-07-24 17:21:22', NULL),
	(260, 3, '操作流程', '3', 'biz_train_material_category', '', 'warning', 'N', '0', 'admin', '2026-07-23 14:31:49', 'admin', '2026-07-24 17:20:54', NULL),
	(261, 4, '考核资料', '4', 'biz_train_material_category', '', 'danger', 'N', '0', 'admin', '2026-07-23 14:31:49', '', NULL, NULL),
	(262, 1, '图片', '1', 'biz_train_material_file_type', '', 'primary', 'N', '0', 'admin', '2026-07-23 14:31:49', '', NULL, NULL),
	(263, 2, 'PDF', '2', 'biz_train_material_file_type', '', 'success', 'N', '0', 'admin', '2026-07-23 14:31:49', '', NULL, NULL),
	(264, 3, 'PPT', '3', 'biz_train_material_file_type', '', 'warning', 'N', '0', 'admin', '2026-07-23 14:31:49', '', NULL, NULL),
	(265, 4, 'Word', '4', 'biz_train_material_file_type', '', 'info', 'N', '0', 'admin', '2026-07-23 14:31:49', '', NULL, NULL),
	(266, 5, '文本', '5', 'biz_train_material_file_type', '', '', 'N', '0', 'admin', '2026-07-23 14:31:49', '', NULL, NULL),
	(267, 1, '进行中', '0', 'biz_train_study_status', '', 'primary', 'N', '0', 'admin', '2026-07-23 14:31:49', '', NULL, NULL),
	(268, 2, '已结束', '1', 'biz_train_study_status', '', 'success', 'N', '0', 'admin', '2026-07-23 14:31:49', '', NULL, NULL),
	(269, 3, '异常中断', '2', 'biz_train_study_status', '', 'danger', 'N', '0', 'admin', '2026-07-23 14:31:49', '', NULL, NULL),
	(270, 1, '待审核', '0', 'biz_leave_status', '', 'info', 'N', '0', 'admin', '2026-07-26 22:44:02', '', NULL, NULL),
	(271, 2, '已通过', '1', 'biz_leave_status', '', 'success', 'N', '0', 'admin', '2026-07-26 22:44:02', '', NULL, NULL),
	(272, 3, '已拒绝', '2', 'biz_leave_status', '', 'danger', 'N', '0', 'admin', '2026-07-26 22:44:02', '', NULL, NULL),
	(273, 4, '已撤销', '3', 'biz_leave_status', '', 'warning', 'N', '0', 'admin', '2026-07-26 22:44:02', '', NULL, NULL),
	(274, 1, '全天', '0', 'biz_leave_time_type', '', 'primary', 'Y', '0', 'admin', '2026-07-26 22:44:02', '', NULL, NULL),
	(275, 2, '上午', '1', 'biz_leave_time_type', '', 'info', 'N', '0', 'admin', '2026-07-26 22:44:02', '', NULL, NULL),
	(276, 3, '下午', '2', 'biz_leave_time_type', '', 'info', 'N', '0', 'admin', '2026-07-26 22:44:02', '', NULL, NULL),
	(277, 6, '公共假期', '5', 'biz_attendance_status', '', 'primary', 'N', '0', 'admin', '2026-07-26 22:44:02', '', NULL, NULL),
	(278, 7, '休息日', '6', 'biz_attendance_status', '', 'info', 'N', '0', 'admin', '2026-07-26 22:44:02', '', NULL, NULL),
	(279, 8, '请假休假', '7', 'biz_attendance_status', '', 'success', 'N', '0', 'admin', '2026-07-26 22:44:02', '', NULL, NULL),
	(300, 1, '服务后回访', 'after_service', 'biz_visit_type', '', 'primary', 'Y', '0', 'admin', '2026-08-16 08:07:03', '', NULL, '服务完成后回访'),
	(301, 2, '月度回访', 'monthly', 'biz_visit_type', '', 'success', 'N', '0', 'admin', '2026-08-16 08:07:03', '', NULL, '月度例行回访'),
	(302, 3, '季度回访', 'quarterly', 'biz_visit_type', '', 'warning', 'N', '0', 'admin', '2026-08-16 08:07:03', '', NULL, '季度例行回访'),
	(303, 4, '自定义', 'custom', 'biz_visit_type', '', 'info', 'N', '0', 'admin', '2026-08-16 08:07:03', '', NULL, '自定义回访'),
	(313, 4, '方案出库', '4', 'biz_stock_out_type', '', 'primary', 'N', '0', 'admin', '2026-12-25 18:55:55', '', NULL, '方案出货生成的出库单'),
	(314, 5, '服务出库', '5', 'biz_stock_out_type', '', 'info', 'N', '0', 'admin', '2026-12-26 14:16:20', '', NULL, '服务出库（老师/销售带货下店，出库给销售，出库确认即完成，无发货收货流转）');
/*!40000 ALTER TABLE `sys_dict_data` ENABLE KEYS */;

-- 导出  表 fuchenpro.sys_dict_type 结构
DROP TABLE IF EXISTS `sys_dict_type`;
CREATE TABLE IF NOT EXISTS `sys_dict_type` (
  `dict_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '字典主键',
  `dict_name` varchar(100) DEFAULT '' COMMENT '字典名称',
  `dict_type` varchar(100) DEFAULT '' COMMENT '字典类型',
  `status` char(1) DEFAULT '0' COMMENT '状态（0正常 1停用）',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  PRIMARY KEY (`dict_id`),
  UNIQUE KEY `dict_type` (`dict_type`)
) ENGINE=InnoDB AUTO_INCREMENT=216 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='字典类型表';

-- 正在导出表  fuchenpro.sys_dict_type 的数据：~35 rows (大约)
DELETE FROM `sys_dict_type`;
/*!40000 ALTER TABLE `sys_dict_type` DISABLE KEYS */;
INSERT INTO `sys_dict_type` (`dict_id`, `dict_name`, `dict_type`, `status`, `create_by`, `create_time`, `update_by`, `update_time`, `remark`) VALUES
	(1, '用户性别', 'sys_user_sex', '0', 'admin', '2026-04-25 01:10:51', '', NULL, '用户性别列表'),
	(2, '菜单状态', 'sys_show_hide', '0', 'admin', '2026-04-25 01:10:51', '', NULL, '菜单状态列表'),
	(3, '系统开关', 'sys_normal_disable', '0', 'admin', '2026-04-25 01:10:52', '', NULL, '系统开关列表'),
	(4, '任务状态', 'sys_job_status', '0', 'admin', '2026-04-25 01:10:52', '', NULL, '任务状态列表'),
	(5, '任务分组', 'sys_job_group', '0', 'admin', '2026-04-25 01:10:52', '', NULL, '任务分组列表'),
	(6, '系统是否', 'sys_yes_no', '0', 'admin', '2026-04-25 01:10:52', '', NULL, '系统是否列表'),
	(7, '通知类型', 'sys_notice_type', '0', 'admin', '2026-04-25 01:10:52', '', NULL, '通知类型列表'),
	(8, '通知状态', 'sys_notice_status', '0', 'admin', '2026-04-25 01:10:52', '', NULL, '通知状态列表'),
	(9, '操作类型', 'sys_oper_type', '0', 'admin', '2026-04-25 01:10:52', '', NULL, '操作类型列表'),
	(10, '系统状态', 'sys_common_status', '0', 'admin', '2026-04-25 01:10:52', '', NULL, '登录状态列表'),
	(100, '企业类型', 'biz_enterprise_type', '0', 'admin', '2026-04-27 18:23:54', '', NULL, '企业类型列表'),
	(101, '企业级别', 'biz_enterprise_level', '0', 'admin', '2026-04-27 18:23:54', '', NULL, '企业级别列表'),
	(102, '下店目的', 'biz_schedule_purpose', '0', 'admin', '2026-04-28 15:36:55', '', NULL, '下店目的列表'),
	(103, '行程状态', 'biz_schedule_status', '0', 'admin', '2026-04-28 16:25:34', '', NULL, '行程状态列表'),
	(110, '考勤状态', 'biz_attendance_status', '0', 'admin', '2026-04-29 07:46:25', '', NULL, '考勤状态列表'),
	(111, '货品类别', 'biz_product_category', '0', 'admin', '2026-04-29 07:51:27', '', NULL, '货品类别列表'),
	(112, '入库类型', 'biz_stock_in_type', '0', 'admin', '2026-04-29 07:51:27', '', NULL, '入库类型列表'),
	(113, '出库类型', 'biz_stock_out_type', '0', 'admin', '2026-04-29 07:51:27', '', NULL, '出库类型列表'),
	(114, '单据确认状态', 'biz_doc_status', '0', 'admin', '2026-04-29 07:51:27', '', NULL, '单据确认状态列表'),
	(115, '货品规格', 'biz_product_spec', '0', 'admin', '2026-04-29 12:41:01', '', NULL, '货品规格列表'),
	(117, '货品单位', 'biz_product_unit', '0', 'admin', '2026-04-29 14:08:25', '', NULL, '货品单位列表'),
	(119, '客户标签', 'biz_customer_tag', '0', 'admin', '2026-04-30 23:50:25', '', NULL, '客户标签列表'),
	(120, '订单状态', 'biz_order_status', '0', 'admin', '2026-04-30 23:50:25', '', NULL, '销售订单状态'),
	(121, '套餐状态', 'biz_package_status', '0', 'admin', '2026-04-30 23:50:25', '', NULL, '客户套餐状态'),
	(122, '档案类型', 'biz_archive_type', '0', 'admin', '2026-05-08 15:43:54', '', NULL, '客户档案类型'),
	(123, '报销分类', 'fin_reimbursement_category', '0', 'admin', '2026-05-18 18:03:48', '', NULL, '报销单分类'),
	(124, '支出类型', 'fin_reimbursement_expense_type', '0', 'admin', '2026-05-18 18:03:48', '', NULL, '报销支出类型'),
	(125, '报销状态', 'fin_reimbursement_status', '0', 'admin', '2026-05-18 18:03:48', '', NULL, '报销单状态'),
	(126, '订单来源类型', 'biz_source_type', '0', 'admin', '2026-05-21 23:28:34', '', NULL, '订单来源类型字典（开单/操作/还款/手动）'),
	(127, '付款方式', 'biz_payment_method', '0', 'admin', '2026-05-26 18:51:09', '', NULL, '销售开单付款方式'),
	(128, '反馈类型', 'biz_feedback_type', '0', 'admin', '2026-05-30 13:09:54', '', NULL, '反馈类型列表'),
	(129, '反馈状态', 'biz_feedback_status', '0', 'admin', '2026-05-30 13:09:54', '', NULL, '反馈处理状态列表'),
	(130, '卡项类别', 'biz_card_item_category', '0', 'admin', '2026-06-01 08:51:00', '', NULL, '卡项类别列表'),
	(133, '物流公司', 'logistics_company', '0', 'admin', '2026-06-19 22:16:07', '', NULL, '物流公司列表'),
	(200, '合同签订状态', 'biz_contract_status', '0', 'admin', '2026-07-19 00:09:25', '', NULL, NULL),
	(201, '工作模式', 'biz_work_mode', '0', 'admin', '2026-07-19 00:44:05', '', NULL, '考勤工作模式'),
	(202, '材料分类', 'biz_train_material_category', '0', 'admin', '2026-07-23 14:31:49', '', NULL, '培训材料分类列表'),
	(203, '材料文件类型', 'biz_train_material_file_type', '0', 'admin', '2026-07-23 14:31:49', '', NULL, '培训材料文件类型列表'),
	(204, '学习状态', 'biz_train_study_status', '0', 'admin', '2026-07-23 14:31:49', '', NULL, '培训学习会话状态'),
	(205, '休假单状态', 'biz_leave_status', '0', 'admin', '2026-07-26 22:44:02', '', NULL, '休假单状态列表'),
	(206, '休假时段', 'biz_leave_time_type', '0', 'admin', '2026-07-26 22:44:02', '', NULL, '休假时段列表'),
	(213, '回访类型', 'biz_visit_type', '0', 'admin', '2026-08-16 08:07:03', '', NULL, '满意度回访类型');
/*!40000 ALTER TABLE `sys_dict_type` ENABLE KEYS */;

-- 导出  表 fuchenpro.sys_import_record 结构
DROP TABLE IF EXISTS `sys_import_record`;
CREATE TABLE IF NOT EXISTS `sys_import_record` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '记录ID',
  `table_key` varchar(50) NOT NULL COMMENT '导入表标识',
  `table_name` varchar(100) NOT NULL DEFAULT '' COMMENT '导入表名称',
  `file_name` varchar(255) NOT NULL DEFAULT '' COMMENT '上传文件名',
  `fingerprint` varchar(64) NOT NULL DEFAULT '' COMMENT '文件内容指纹（防重复导入）',
  `total_count` int(11) NOT NULL DEFAULT '0' COMMENT '总行数',
  `success_count` int(11) NOT NULL DEFAULT '0' COMMENT '成功行数',
  `fail_count` int(11) NOT NULL DEFAULT '0' COMMENT '失败行数',
  `status` char(1) NOT NULL DEFAULT '1' COMMENT '状态（1成功 2失败）',
  `error_file` varchar(255) NOT NULL DEFAULT '' COMMENT '错误报告文件相对路径',
  `error_summary` varchar(1000) NOT NULL DEFAULT '' COMMENT '错误摘要',
  `oper_name` varchar(64) NOT NULL DEFAULT '' COMMENT '操作人',
  `create_time` datetime DEFAULT NULL COMMENT '导入时间',
  PRIMARY KEY (`id`),
  KEY `idx_table_key` (`table_key`),
  KEY `idx_fingerprint` (`fingerprint`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='数据导入记录表';

-- 正在导出表  fuchenpro.sys_import_record 的数据：~11 rows (大约)
DELETE FROM `sys_import_record`;
/*!40000 ALTER TABLE `sys_import_record` DISABLE KEYS */;
/*!40000 ALTER TABLE `sys_import_record` ENABLE KEYS */;

-- 导出  表 fuchenpro.sys_job 结构
DROP TABLE IF EXISTS `sys_job`;
CREATE TABLE IF NOT EXISTS `sys_job` (
  `job_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '任务ID',
  `job_name` varchar(64) NOT NULL DEFAULT '' COMMENT '任务名称',
  `job_group` varchar(64) NOT NULL DEFAULT 'DEFAULT' COMMENT '任务组名',
  `invoke_target` varchar(500) NOT NULL COMMENT '调用目标字符串',
  `cron_expression` varchar(255) DEFAULT '' COMMENT 'cron执行表达式',
  `misfire_policy` varchar(20) DEFAULT '3' COMMENT '计划执行错误策略（1立即执行 2执行一次 3放弃执行）',
  `concurrent` char(1) DEFAULT '1' COMMENT '是否并发执行（0允许 1禁止）',
  `status` char(1) DEFAULT '0' COMMENT '状态（0正常 1暂停）',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `remark` varchar(500) DEFAULT '' COMMENT '备注信息',
  PRIMARY KEY (`job_id`,`job_name`,`job_group`)
) ENGINE=InnoDB AUTO_INCREMENT=100 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='定时任务调度表';

-- 正在导出表  fuchenpro.sys_job 的数据：~3 rows (大约)
DELETE FROM `sys_job`;
/*!40000 ALTER TABLE `sys_job` DISABLE KEYS */;
INSERT INTO `sys_job` (`job_id`, `job_name`, `job_group`, `invoke_target`, `cron_expression`, `misfire_policy`, `concurrent`, `status`, `create_by`, `create_time`, `update_by`, `update_time`, `remark`) VALUES
	(1, '系统默认（无参）', 'DEFAULT', 'ryTask.ryNoParams', '0/10 * * * * ?', '3', '1', '1', 'admin', '2026-04-25 01:10:54', '', NULL, ''),
	(2, '系统默认（有参）', 'DEFAULT', 'ryTask.ryParams(\'ry\')', '0/15 * * * * ?', '3', '1', '1', 'admin', '2026-04-25 01:10:54', '', NULL, ''),
	(3, '系统默认（多参）', 'DEFAULT', 'ryTask.ryMultipleParams(\'ry\', true, 2000L, 316.50D, 100)', '0/20 * * * * ?', '3', '1', '1', 'admin', '2026-04-25 01:10:54', '', NULL, '');
/*!40000 ALTER TABLE `sys_job` ENABLE KEYS */;

-- 导出  表 fuchenpro.sys_job_log 结构
DROP TABLE IF EXISTS `sys_job_log`;
CREATE TABLE IF NOT EXISTS `sys_job_log` (
  `job_log_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '任务日志ID',
  `job_name` varchar(64) NOT NULL COMMENT '任务名称',
  `job_group` varchar(64) NOT NULL COMMENT '任务组名',
  `invoke_target` varchar(500) NOT NULL COMMENT '调用目标字符串',
  `job_message` varchar(500) DEFAULT NULL COMMENT '日志信息',
  `status` char(1) DEFAULT '0' COMMENT '执行状态（0正常 1失败）',
  `exception_info` varchar(2000) DEFAULT '' COMMENT '异常信息',
  `start_time` datetime DEFAULT NULL COMMENT '执行开始时间',
  `end_time` datetime DEFAULT NULL COMMENT '执行结束时间',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`job_log_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='定时任务调度日志表';

-- 正在导出表  fuchenpro.sys_job_log 的数据：~0 rows (大约)
DELETE FROM `sys_job_log`;
/*!40000 ALTER TABLE `sys_job_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `sys_job_log` ENABLE KEYS */;

-- 导出  表 fuchenpro.sys_logininfor 结构
DROP TABLE IF EXISTS `sys_logininfor`;
CREATE TABLE IF NOT EXISTS `sys_logininfor` (
  `info_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '访问ID',
  `user_name` varchar(50) DEFAULT '' COMMENT '用户账号',
  `ipaddr` varchar(128) DEFAULT '' COMMENT '登录IP地址',
  `login_location` varchar(255) DEFAULT '' COMMENT '登录地点',
  `browser` varchar(50) DEFAULT '' COMMENT '浏览器类型',
  `os` varchar(50) DEFAULT '' COMMENT '操作系统',
  `status` char(1) DEFAULT '0' COMMENT '登录状态（0成功 1失败）',
  `msg` varchar(255) DEFAULT '' COMMENT '提示消息',
  `login_time` datetime DEFAULT NULL COMMENT '访问时间',
  `login_source` varchar(20) DEFAULT 'web' COMMENT '登录来源（web端/app端）',
  PRIMARY KEY (`info_id`),
  KEY `idx_sys_logininfor_s` (`status`),
  KEY `idx_sys_logininfor_lt` (`login_time`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='系统访问记录';

-- 正在导出表  fuchenpro.sys_logininfor 的数据：~37 rows (大约)
DELETE FROM `sys_logininfor`;
/*!40000 ALTER TABLE `sys_logininfor` DISABLE KEYS */;
INSERT INTO `sys_logininfor` (`info_id`, `user_name`, `ipaddr`, `login_location`, `browser`, `os`, `status`, `msg`, `login_time`, `login_source`) VALUES
	(1, 'admin', '127.0.0.1', '内网IP', 'Unknown', 'Windows 10', '0', '登录成功', '2026-12-31 16:14:36', 'web'),
	(2, 'admin', '127.0.0.1', '内网IP', 'Unknown', 'Windows 10', '0', '登录成功', '2026-12-31 16:50:53', 'web'),
	(3, 'admin', '127.0.0.1', '内网IP', 'Chrome', 'Android', '0', '登录成功', '2026-12-31 16:57:25', 'app'),
	(4, 'admin', '127.0.0.1', '内网IP', 'Unknown', 'Windows 10', '0', '登录成功', '2026-12-31 17:04:02', 'web'),
	(5, 'admin', '127.0.0.1', '内网IP', 'Chrome', 'Android', '0', '登录成功', '2026-12-31 17:09:36', 'app'),
	(6, 'admin', '127.0.0.1', '内网IP', 'Unknown', 'Windows 10', '0', '登录成功', '2026-12-31 17:24:15', 'web'),
	(7, 'admin', '127.0.0.1', '内网IP', 'Unknown', 'Windows 10', '0', '登录成功', '2026-12-31 17:24:46', 'web'),
	(8, 'admin', '127.0.0.1', '内网IP', 'Unknown', 'Windows 10', '0', '登录成功', '2026-12-31 17:25:03', 'web');
/*!40000 ALTER TABLE `sys_logininfor` ENABLE KEYS */;

-- 导出  表 fuchenpro.sys_menu 结构
DROP TABLE IF EXISTS `sys_menu`;
CREATE TABLE IF NOT EXISTS `sys_menu` (
  `menu_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '菜单ID',
  `menu_name` varchar(50) NOT NULL COMMENT '菜单名称',
  `parent_id` bigint(20) DEFAULT '0' COMMENT '父菜单ID',
  `order_num` int(4) DEFAULT '0' COMMENT '显示顺序',
  `path` varchar(200) DEFAULT '' COMMENT '路由地址',
  `component` varchar(255) DEFAULT NULL COMMENT '组件路径',
  `query` varchar(255) DEFAULT NULL COMMENT '路由参数',
  `route_name` varchar(50) DEFAULT '' COMMENT '路由名称',
  `is_frame` int(1) DEFAULT '1' COMMENT '是否为外链（0是 1否）',
  `is_cache` int(1) DEFAULT '0' COMMENT '是否缓存（0缓存 1不缓存）',
  `menu_type` char(1) DEFAULT '' COMMENT '菜单类型（M目录 C菜单 F按钮）',
  `visible` char(1) DEFAULT '0' COMMENT '菜单状态（0显示 1隐藏）',
  `status` char(1) DEFAULT '0' COMMENT '菜单状态（0正常 1停用）',
  `client_type` varchar(10) NOT NULL DEFAULT 'all' COMMENT '客户端类型(all-全端 web-仅Web app-仅App)',
  `perms` varchar(100) DEFAULT NULL COMMENT '权限标识',
  `icon` varchar(100) DEFAULT '#' COMMENT '菜单图标',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `remark` varchar(500) DEFAULT '' COMMENT '备注',
  PRIMARY KEY (`menu_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9029 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='菜单权限表';

-- 正在导出表  fuchenpro.sys_menu 的数据：~330 rows (大约)
DELETE FROM `sys_menu`;
/*!40000 ALTER TABLE `sys_menu` DISABLE KEYS */;
INSERT INTO `sys_menu` (`menu_id`, `menu_name`, `parent_id`, `order_num`, `path`, `component`, `query`, `route_name`, `is_frame`, `is_cache`, `menu_type`, `visible`, `status`, `client_type`, `perms`, `icon`, `create_by`, `create_time`, `update_by`, `update_time`, `remark`) VALUES
	(1, '系统管理', 0, 7, 'system', NULL, '', '', 1, 0, 'M', '0', '0', 'all', '', 'system', 'admin', '2026-04-25 01:10:46', 'admin', '2026-04-28 21:49:00', '系统管理目录'),
	(2, '系统监控', 0, 8, 'monitor', NULL, '', '', 1, 0, 'M', '0', '0', 'all', '', 'monitor', 'admin', '2026-04-25 01:10:46', '', NULL, '系统监控目录'),
	(3, '系统工具', 0, 8, 'tool', NULL, '', '', 1, 0, 'M', '0', '0', 'all', '', 'tool', 'admin', '2026-04-25 01:10:46', '', NULL, '系统工具目录'),
	(4, '公司官网', 0, 9, 'https://baidu.com', NULL, '', '', 0, 0, 'M', '0', '0', 'all', '', 'guide', 'admin', '2026-04-25 01:10:46', 'admin', '2026-05-08 09:30:04', '若依官网地址'),
	(100, '用户管理', 3023, 1, 'user', 'system/user/index', '', '', 1, 0, 'C', '0', '0', 'all', 'system:user:list', 'user', 'admin', '2026-04-25 01:10:46', 'admin', '2026-05-30 14:04:30', '用户管理菜单'),
	(101, '角色管理', 1, 2, 'role', 'system/role/index', '', '', 1, 0, 'C', '0', '0', 'all', 'system:role:list', 'peoples', 'admin', '2026-04-25 01:10:46', '', NULL, '角色管理菜单'),
	(102, '菜单管理', 1, 3, 'menu', 'system/menu/index', '', '', 1, 0, 'C', '0', '0', 'all', 'system:menu:list', 'tree-table', 'admin', '2026-04-25 01:10:46', '', NULL, '菜单管理菜单'),
	(103, '部门管理', 3023, 4, 'dept', 'system/dept/index', '', '', 1, 0, 'C', '0', '0', 'all', 'system:dept:list', 'tree', 'admin', '2026-04-25 01:10:46', 'admin', '2026-05-30 14:05:36', '部门管理菜单'),
	(104, '岗位管理', 3023, 5, 'post', 'system/post/index', '', '', 1, 0, 'C', '0', '0', 'all', 'system:post:list', 'post', 'admin', '2026-04-25 01:10:46', 'admin', '2026-05-30 14:05:48', '岗位管理菜单'),
	(105, '字典管理', 1, 6, 'dict', 'system/dict/index', '', '', 1, 0, 'C', '0', '0', 'all', 'system:dict:list', 'dict', 'admin', '2026-04-25 01:10:46', '', NULL, '字典管理菜单'),
	(106, '参数设置', 1, 7, 'config', 'system/config/index', '', '', 1, 0, 'C', '0', '0', 'all', 'system:config:list', 'edit', 'admin', '2026-04-25 01:10:46', '', NULL, '参数设置菜单'),
	(107, '通知公告', 3023, 8, 'notice', 'system/notice/index', '', '', 1, 0, 'C', '0', '0', 'all', 'system:notice:list', 'message', 'admin', '2026-04-25 01:10:46', 'admin', '2026-05-30 14:08:38', '通知公告菜单'),
	(108, '日志管理', 1, 9, 'log', '', '', '', 1, 0, 'M', '0', '0', 'all', '', 'log', 'admin', '2026-04-25 01:10:46', '', NULL, '日志管理菜单'),
	(109, '在线用户', 2, 1, 'online', 'monitor/online/index', '', '', 1, 0, 'C', '0', '0', 'all', 'monitor:online:list', 'online', 'admin', '2026-04-25 01:10:46', '', NULL, '在线用户菜单'),
	(110, '定时任务', 2, 2, 'job', 'monitor/job/index', '', '', 1, 0, 'C', '0', '0', 'all', 'monitor:job:list', 'job', 'admin', '2026-04-25 01:10:46', '', NULL, '定时任务菜单'),
	(111, '数据监控', 2, 3, 'druid', 'monitor/druid/index', '', '', 1, 0, 'C', '0', '0', 'all', 'monitor:druid:list', 'druid', 'admin', '2026-04-25 01:10:46', '', NULL, '数据监控菜单'),
	(112, '服务监控', 2, 4, 'server', 'monitor/server/index', '', '', 1, 0, 'C', '0', '0', 'all', 'monitor:server:list', 'server', 'admin', '2026-04-25 01:10:46', '', NULL, '服务监控菜单'),
	(113, '缓存监控', 2, 5, 'cache', 'monitor/cache/index', '', '', 1, 0, 'C', '0', '0', 'all', 'monitor:cache:list', 'redis', 'admin', '2026-04-25 01:10:46', '', NULL, '缓存监控菜单'),
	(114, '缓存列表', 2, 6, 'cacheList', 'monitor/cache/list', '', '', 1, 0, 'C', '0', '0', 'all', 'monitor:cache:list', 'redis-list', 'admin', '2026-04-25 01:10:47', '', NULL, '缓存列表菜单'),
	(115, '表单构建', 3, 1, 'build', 'tool/build/index', '', '', 1, 0, 'C', '0', '0', 'all', 'tool:build:list', 'build', 'admin', '2026-04-25 01:10:47', '', NULL, '表单构建菜单'),
	(116, '代码生成', 3, 2, 'gen', 'tool/gen/index', '', '', 1, 0, 'C', '0', '0', 'all', 'tool:gen:list', 'code', 'admin', '2026-04-25 01:10:47', '', NULL, '代码生成菜单'),
	(500, '操作日志', 108, 1, 'operlog', 'monitor/operlog/index', '', '', 1, 0, 'C', '0', '0', 'all', 'monitor:operlog:list', 'form', 'admin', '2026-04-25 01:10:47', '', NULL, '操作日志菜单'),
	(501, '登录日志', 108, 2, 'logininfor', 'monitor/logininfor/index', '', '', 1, 0, 'C', '0', '0', 'all', 'monitor:logininfor:list', 'logininfor', 'admin', '2026-04-25 01:10:47', '', NULL, '登录日志菜单'),
	(1000, '用户查询', 100, 1, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:user:query', '#', 'admin', '2026-04-25 01:10:47', '', NULL, ''),
	(1001, '用户新增', 100, 2, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:user:add', '#', 'admin', '2026-04-25 01:10:47', '', NULL, ''),
	(1002, '用户修改', 100, 3, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:user:edit', '#', 'admin', '2026-04-25 01:10:47', '', NULL, ''),
	(1003, '用户删除', 100, 4, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:user:remove', '#', 'admin', '2026-04-25 01:10:47', '', NULL, ''),
	(1004, '用户导出', 100, 5, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:user:export', '#', 'admin', '2026-04-25 01:10:47', '', NULL, ''),
	(1005, '用户导入', 100, 6, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:user:import', '#', 'admin', '2026-04-25 01:10:47', '', NULL, ''),
	(1006, '重置密码', 100, 7, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:user:resetPwd', '#', 'admin', '2026-04-25 01:10:47', '', NULL, ''),
	(1007, '角色查询', 101, 1, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:role:query', '#', 'admin', '2026-04-25 01:10:47', '', NULL, ''),
	(1008, '角色新增', 101, 2, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:role:add', '#', 'admin', '2026-04-25 01:10:47', '', NULL, ''),
	(1009, '角色修改', 101, 3, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:role:edit', '#', 'admin', '2026-04-25 01:10:47', '', NULL, ''),
	(1010, '角色删除', 101, 4, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:role:remove', '#', 'admin', '2026-04-25 01:10:47', '', NULL, ''),
	(1011, '角色导出', 101, 5, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:role:export', '#', 'admin', '2026-04-25 01:10:47', '', NULL, ''),
	(1012, '菜单查询', 102, 1, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:menu:query', '#', 'admin', '2026-04-25 01:10:47', '', NULL, ''),
	(1013, '菜单新增', 102, 2, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:menu:add', '#', 'admin', '2026-04-25 01:10:47', '', NULL, ''),
	(1014, '菜单修改', 102, 3, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:menu:edit', '#', 'admin', '2026-04-25 01:10:47', '', NULL, ''),
	(1015, '菜单删除', 102, 4, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:menu:remove', '#', 'admin', '2026-04-25 01:10:47', '', NULL, ''),
	(1016, '部门查询', 103, 1, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:dept:query', '#', 'admin', '2026-04-25 01:10:47', '', NULL, ''),
	(1017, '部门新增', 103, 2, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:dept:add', '#', 'admin', '2026-04-25 01:10:47', '', NULL, ''),
	(1018, '部门修改', 103, 3, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:dept:edit', '#', 'admin', '2026-04-25 01:10:47', '', NULL, ''),
	(1019, '部门删除', 103, 4, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:dept:remove', '#', 'admin', '2026-04-25 01:10:47', '', NULL, ''),
	(1020, '岗位查询', 104, 1, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:post:query', '#', 'admin', '2026-04-25 01:10:47', '', NULL, ''),
	(1021, '岗位新增', 104, 2, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:post:add', '#', 'admin', '2026-04-25 01:10:48', '', NULL, ''),
	(1022, '岗位修改', 104, 3, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:post:edit', '#', 'admin', '2026-04-25 01:10:48', '', NULL, ''),
	(1023, '岗位删除', 104, 4, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:post:remove', '#', 'admin', '2026-04-25 01:10:48', '', NULL, ''),
	(1024, '岗位导出', 104, 5, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:post:export', '#', 'admin', '2026-04-25 01:10:48', '', NULL, ''),
	(1025, '字典查询', 105, 1, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:dict:query', '#', 'admin', '2026-04-25 01:10:48', '', NULL, ''),
	(1026, '字典新增', 105, 2, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:dict:add', '#', 'admin', '2026-04-25 01:10:48', '', NULL, ''),
	(1027, '字典修改', 105, 3, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:dict:edit', '#', 'admin', '2026-04-25 01:10:48', '', NULL, ''),
	(1028, '字典删除', 105, 4, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:dict:remove', '#', 'admin', '2026-04-25 01:10:48', '', NULL, ''),
	(1029, '字典导出', 105, 5, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:dict:export', '#', 'admin', '2026-04-25 01:10:48', '', NULL, ''),
	(1030, '参数查询', 106, 1, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:config:query', '#', 'admin', '2026-04-25 01:10:48', '', NULL, ''),
	(1031, '参数新增', 106, 2, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:config:add', '#', 'admin', '2026-04-25 01:10:48', '', NULL, ''),
	(1032, '参数修改', 106, 3, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:config:edit', '#', 'admin', '2026-04-25 01:10:48', '', NULL, ''),
	(1033, '参数删除', 106, 4, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:config:remove', '#', 'admin', '2026-04-25 01:10:48', '', NULL, ''),
	(1034, '参数导出', 106, 5, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:config:export', '#', 'admin', '2026-04-25 01:10:48', '', NULL, ''),
	(1035, '公告查询', 107, 1, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:notice:query', '#', 'admin', '2026-04-25 01:10:48', '', NULL, ''),
	(1036, '公告新增', 107, 2, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:notice:add', '#', 'admin', '2026-04-25 01:10:48', '', NULL, ''),
	(1037, '公告修改', 107, 3, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:notice:edit', '#', 'admin', '2026-04-25 01:10:48', '', NULL, ''),
	(1038, '公告删除', 107, 4, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'system:notice:remove', '#', 'admin', '2026-04-25 01:10:48', '', NULL, ''),
	(1039, '操作查询', 500, 1, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'monitor:operlog:query', '#', 'admin', '2026-04-25 01:10:48', '', NULL, ''),
	(1040, '操作删除', 500, 2, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'monitor:operlog:remove', '#', 'admin', '2026-04-25 01:10:48', '', NULL, ''),
	(1041, '日志导出', 500, 3, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'monitor:operlog:export', '#', 'admin', '2026-04-25 01:10:48', '', NULL, ''),
	(1042, '登录查询', 501, 1, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'monitor:logininfor:query', '#', 'admin', '2026-04-25 01:10:48', '', NULL, ''),
	(1043, '登录删除', 501, 2, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'monitor:logininfor:remove', '#', 'admin', '2026-04-25 01:10:48', '', NULL, ''),
	(1044, '日志导出', 501, 3, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'monitor:logininfor:export', '#', 'admin', '2026-04-25 01:10:48', '', NULL, ''),
	(1045, '账户解锁', 501, 4, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'monitor:logininfor:unlock', '#', 'admin', '2026-04-25 01:10:48', '', NULL, ''),
	(1046, '在线查询', 109, 1, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'monitor:online:query', '#', 'admin', '2026-04-25 01:10:48', '', NULL, ''),
	(1047, '批量强退', 109, 2, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'monitor:online:batchLogout', '#', 'admin', '2026-04-25 01:10:48', '', NULL, ''),
	(1048, '单条强退', 109, 3, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'monitor:online:forceLogout', '#', 'admin', '2026-04-25 01:10:48', '', NULL, ''),
	(1049, '任务查询', 110, 1, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'monitor:job:query', '#', 'admin', '2026-04-25 01:10:49', '', NULL, ''),
	(1050, '任务新增', 110, 2, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'monitor:job:add', '#', 'admin', '2026-04-25 01:10:49', '', NULL, ''),
	(1051, '任务修改', 110, 3, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'monitor:job:edit', '#', 'admin', '2026-04-25 01:10:49', '', NULL, ''),
	(1052, '任务删除', 110, 4, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'monitor:job:remove', '#', 'admin', '2026-04-25 01:10:49', '', NULL, ''),
	(1053, '状态修改', 110, 5, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'monitor:job:changeStatus', '#', 'admin', '2026-04-25 01:10:49', '', NULL, ''),
	(1054, '任务导出', 110, 6, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'monitor:job:export', '#', 'admin', '2026-04-25 01:10:49', '', NULL, ''),
	(1055, '生成查询', 116, 1, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'tool:gen:query', '#', 'admin', '2026-04-25 01:10:49', '', NULL, ''),
	(1056, '生成修改', 116, 2, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'tool:gen:edit', '#', 'admin', '2026-04-25 01:10:49', '', NULL, ''),
	(1057, '生成删除', 116, 3, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'tool:gen:remove', '#', 'admin', '2026-04-25 01:10:49', '', NULL, ''),
	(1058, '导入代码', 116, 4, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'tool:gen:import', '#', 'admin', '2026-04-25 01:10:49', '', NULL, ''),
	(1059, '预览代码', 116, 5, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'tool:gen:preview', '#', 'admin', '2026-04-25 01:10:49', '', NULL, ''),
	(1060, '生成代码', 116, 6, '#', '', '', '', 1, 0, 'F', '0', '0', 'all', 'tool:gen:code', '#', 'admin', '2026-04-25 01:10:49', '', NULL, ''),
	(2000, '业务管理', 0, 1, 'business', NULL, NULL, NULL, 1, 0, 'M', '0', '0', 'all', '', 'peoples', 'admin', '2026-04-27 18:23:54', 'admin', '2026-04-28 21:48:20', ''),
	(2001, '企业管理', 2000, 1, 'enterprise', 'business/enterprise/index', NULL, 'Enterprise', 1, 0, 'C', '0', '0', 'all', 'business:enterprise:list', 'chart', 'admin', '2026-04-27 18:23:54', 'admin', '2026-04-27 23:27:44', ''),
	(2002, '企业查询', 2001, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:enterprise:query', '#', 'admin', '2026-04-27 18:23:54', '', NULL, ''),
	(2003, '企业新增', 2001, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:enterprise:add', '#', 'admin', '2026-04-27 18:23:54', '', NULL, ''),
	(2004, '企业修改', 2001, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:enterprise:edit', '#', 'admin', '2026-04-27 18:23:54', '', NULL, ''),
	(2005, '企业删除', 2001, 4, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:enterprise:remove', '#', 'admin', '2026-04-27 18:23:54', '', NULL, ''),
	(2006, '企业导出', 2001, 5, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:enterprise:export', '#', 'admin', '2026-04-27 18:23:54', '', NULL, ''),
	(2007, '行程安排', 2012, 4, 'schedule', 'business/schedule/index', NULL, 'Schedule', 1, 0, 'C', '0', '0', 'all', 'business:schedule:list', 'date', 'admin', '2026-04-28 15:36:55', '', NULL, ''),
	(2008, '行程查询', 2007, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:schedule:query', '#', 'admin', '2026-04-28 15:36:55', '', NULL, ''),
	(2009, '行程新增', 2007, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:schedule:add', '#', 'admin', '2026-04-28 15:36:55', '', NULL, ''),
	(2010, '行程修改', 2007, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:schedule:edit', '#', 'admin', '2026-04-28 15:36:55', '', NULL, ''),
	(2011, '行程删除', 2007, 4, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:schedule:remove', '#', 'admin', '2026-04-28 15:36:55', '', NULL, ''),
	(2012, '考勤管理', 0, 2, 'attendance', NULL, NULL, NULL, 1, 0, 'M', '0', '0', 'all', '', 'time', 'admin', '2026-04-29 07:46:25', '', NULL, ''),
	(2013, '考勤记录', 2012, 1, 'record', 'business/attendance/record', NULL, 'AttendanceRecord', 1, 0, 'C', '0', '0', 'all', 'business:attendance:record:list', 'log', 'admin', '2026-04-29 07:46:25', '', NULL, ''),
	(2014, '考勤规则', 2012, 2, 'rule', 'business/attendance/rule', NULL, 'AttendanceRule', 1, 0, 'C', '0', '0', 'all', 'business:attendance:rule:list', 'edit', 'admin', '2026-04-29 07:46:25', '', NULL, ''),
	(2015, '记录查询', 2013, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:attendance:record:query', '#', 'admin', '2026-04-29 07:46:25', '', NULL, ''),
	(2016, '记录详情', 2013, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:attendance:record:detail', '#', 'admin', '2026-04-29 07:46:25', '', NULL, ''),
	(2017, '规则查询', 2014, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:attendance:rule:query', '#', 'admin', '2026-04-29 07:46:25', '', NULL, ''),
	(2018, '规则新增', 2014, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:attendance:rule:add', '#', 'admin', '2026-04-29 07:46:25', '', NULL, ''),
	(2019, '规则修改', 2014, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:attendance:rule:edit', '#', 'admin', '2026-04-29 07:46:25', '', NULL, ''),
	(2020, '规则删除', 2014, 4, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:attendance:rule:remove', '#', 'admin', '2026-04-29 07:46:25', '', NULL, ''),
	(2021, '进销存管理', 0, 3, 'wms', NULL, NULL, NULL, 1, 0, 'M', '0', '0', 'all', '', 'shopping', 'admin', '2026-04-29 07:51:27', '', NULL, ''),
	(2022, '供货商管理', 2021, 1, 'supplier', 'wms/supplier/index', NULL, 'WmsSupplier', 1, 0, 'C', '0', '0', 'all', 'wms:supplier:list', 'peoples', 'admin', '2026-04-29 07:51:27', '', NULL, ''),
	(2023, '供货商查询', 2022, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:supplier:query', '#', 'admin', '2026-04-29 07:51:27', '', NULL, ''),
	(2024, '供货商新增', 2022, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:supplier:add', '#', 'admin', '2026-04-29 07:51:27', '', NULL, ''),
	(2025, '供货商修改', 2022, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:supplier:edit', '#', 'admin', '2026-04-29 07:51:27', '', NULL, ''),
	(2026, '供货商删除', 2022, 4, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:supplier:remove', '#', 'admin', '2026-04-29 07:51:27', '', NULL, ''),
	(2027, '供货商导出', 2022, 5, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:supplier:export', '#', 'admin', '2026-04-29 07:51:27', '', NULL, ''),
	(2028, '货品管理', 2021, 2, 'product', 'wms/product/index', NULL, 'WmsProduct', 1, 0, 'C', '0', '0', 'all', 'wms:product:list', 'component', 'admin', '2026-04-29 07:51:27', '', NULL, ''),
	(2029, '货品查询', 2028, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:product:query', '#', 'admin', '2026-04-29 07:51:27', '', NULL, ''),
	(2030, '货品新增', 2028, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:product:add', '#', 'admin', '2026-04-29 07:51:27', '', NULL, ''),
	(2031, '货品修改', 2028, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:product:edit', '#', 'admin', '2026-04-29 07:51:27', '', NULL, ''),
	(2032, '货品删除', 2028, 4, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:product:remove', '#', 'admin', '2026-04-29 07:51:27', '', NULL, ''),
	(2033, '货品导出', 2028, 5, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:product:export', '#', 'admin', '2026-04-29 07:51:27', '', NULL, ''),
	(2034, '入库管理', 2021, 3, 'stockIn', 'wms/stockIn/index', NULL, 'WmsStockIn', 1, 0, 'C', '0', '0', 'all', 'wms:stockIn:list', 'monitor', 'admin', '2026-04-29 07:51:27', 'admin', '2026-04-30 16:52:46', ''),
	(2035, '入库查询', 2034, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:stockIn:query', '#', 'admin', '2026-04-29 07:51:27', '', NULL, ''),
	(2036, '入康新增', 2034, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:stockIn:add', '#', 'admin', '2026-04-29 07:51:27', '', NULL, ''),
	(2037, '入库修改', 2034, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:stockIn:edit', '#', 'admin', '2026-04-29 07:51:27', '', NULL, ''),
	(2038, '入库删除', 2034, 4, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:stockIn:remove', '#', 'admin', '2026-04-29 07:51:27', '', NULL, ''),
	(2039, '入库确认', 2034, 5, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:stockIn:confirm', '#', 'admin', '2026-04-29 07:51:27', '', NULL, ''),
	(2040, '入库导出', 2034, 6, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:stockIn:export', '#', 'admin', '2026-04-29 07:51:27', '', NULL, ''),
	(2041, '出库管理', 2021, 4, 'stockOut', 'wms/stockOut/index', NULL, 'WmsStockOut', 1, 0, 'C', '0', '0', 'all', 'wms:stockOut:list', 'upload', 'admin', '2026-04-29 07:51:27', '', NULL, ''),
	(2042, '出库查询', 2041, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:stockOut:query', '#', 'admin', '2026-04-29 07:51:27', '', NULL, ''),
	(2043, '出库新增', 2041, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:stockOut:add', '#', 'admin', '2026-04-29 07:51:27', '', NULL, ''),
	(2044, '出库修改', 2041, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:stockOut:edit', '#', 'admin', '2026-04-29 07:51:27', '', NULL, ''),
	(2045, '出库删除', 2041, 4, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:stockOut:remove', '#', 'admin', '2026-04-29 07:51:27', '', NULL, ''),
	(2046, '出库确认', 2041, 5, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:stockOut:confirm', '#', 'admin', '2026-04-29 07:51:27', '', NULL, ''),
	(2047, '出库导出', 2041, 6, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:stockOut:export', '#', 'admin', '2026-04-29 07:51:27', '', NULL, ''),
	(2048, '库存查看', 2021, 5, 'inventory', 'wms/inventory/index', NULL, 'WmsInventory', 1, 0, 'C', '0', '0', 'all', 'wms:inventory:list', 'list', 'admin', '2026-04-29 07:51:27', '', NULL, ''),
	(2049, '库存导出', 2048, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:inventory:export', '#', 'admin', '2026-04-29 07:51:27', '', NULL, ''),
	(2050, '库存盘点', 2021, 6, 'stockCheck', 'wms/stockCheck/index', NULL, 'WmsStockCheck', 1, 0, 'C', '0', '0', 'all', 'wms:stockCheck:list', 'clipboard', 'admin', '2026-04-29 07:51:28', '', NULL, ''),
	(2051, '盘点查询', 2050, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:stockCheck:query', '#', 'admin', '2026-04-29 07:51:28', '', NULL, ''),
	(2052, '盘點新增', 2050, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:stockCheck:add', '#', 'admin', '2026-04-29 07:51:28', '', NULL, ''),
	(2053, '盘点修改', 2050, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:stockCheck:edit', '#', 'admin', '2026-04-29 07:51:28', '', NULL, ''),
	(2054, '盘点删除', 2050, 4, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:stockCheck:remove', '#', 'admin', '2026-04-29 07:51:28', '', NULL, ''),
	(2055, '盘点确认', 2050, 5, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:stockCheck:confirm', '#', 'admin', '2026-04-29 07:51:28', '', NULL, ''),
	(2056, '盘点导出', 2050, 6, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:stockCheck:export', '#', 'admin', '2026-04-29 07:51:28', '', NULL, ''),
	(2057, '进销存报表', 2021, 7, 'report', 'wms/report/index', NULL, 'WmsReport', 1, 0, 'C', '0', '0', 'all', 'wms:report:list', 'chart', 'admin', '2026-04-29 07:51:28', '', NULL, ''),
	(2058, '报表导出', 2057, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:report:export', '#', 'admin', '2026-04-29 07:51:28', '', NULL, ''),
	(2059, '门店管理', 2000, 2, 'store', 'business/store/index', NULL, 'Store', 1, 0, 'C', '0', '0', 'all', 'business:store:list', 'tree-table', 'admin', '2026-04-30 17:58:01', 'admin', '2026-12-30 15:37:19', ''),
	(2060, '门店查询', 2059, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:store:query', '#', 'admin', '2026-04-30 17:58:01', '', NULL, ''),
	(2061, '门店新增', 2059, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:store:add', '#', 'admin', '2026-04-30 17:58:01', '', NULL, ''),
	(2062, '门店修改', 2059, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:store:edit', '#', 'admin', '2026-04-30 17:58:01', '', NULL, ''),
	(2063, '门店删除', 2059, 4, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:store:remove', '#', 'admin', '2026-04-30 17:58:01', '', NULL, ''),
	(2064, '门店导出', 2059, 5, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:store:export', '#', 'admin', '2026-04-30 17:58:01', '', NULL, ''),
	(2065, '销售开单', 2000, 3, 'sales', 'business/sales/index', NULL, 'Sales', 1, 0, 'C', '0', '0', 'all', 'business:sales:list', 'log', 'admin', '2026-04-30 23:50:25', 'admin', '2026-12-30 15:36:24', ''),
	(2066, '销售开单查询', 2065, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:sales:query', '#', 'admin', '2026-04-30 23:50:25', '', NULL, ''),
	(2067, '销售开单新增', 2065, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:sales:add', '#', 'admin', '2026-04-30 23:50:25', '', NULL, ''),
	(2068, '销售开单修改', 2065, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:sales:edit', '#', 'admin', '2026-04-30 23:50:25', '', NULL, ''),
	(2069, '销售开单删除', 2065, 4, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:sales:remove', '#', 'admin', '2026-04-30 23:50:25', '', NULL, ''),
	(2070, '企业审核', 2065, 5, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:sales:enterpriseAudit', '#', 'admin', '2026-04-30 23:50:25', '', NULL, ''),
	(2071, '财务审核', 2065, 6, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:sales:financeAudit', '#', 'admin', '2026-04-30 23:50:25', '', NULL, ''),
	(2072, '订单管理', 2000, 4, 'order', 'business/order/index', NULL, 'Order', 1, 0, 'C', '0', '0', 'all', 'business:order:list', 'list', 'admin', '2026-05-02 23:19:33', '', NULL, ''),
	(2073, '订单查询', 2072, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:order:query', '#', 'admin', '2026-05-02 23:19:33', '', NULL, ''),
	(2074, '企业审核', 2072, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:order:enterpriseAudit', '#', 'admin', '2026-05-02 23:19:33', '', NULL, ''),
	(2075, '财务审核', 2072, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:order:financeAudit', '#', 'admin', '2026-05-02 23:19:33', '', NULL, ''),
	(2076, '方案管理', 2000, 5, 'plan', 'business/planList/index', NULL, 'Plan', 1, 0, 'C', '0', '0', 'all', 'business:plan:list', 'dict', 'admin', '2026-05-03 19:40:18', 'admin', '2026-12-30 15:36:03', ''),
	(2077, '方案查询', 2076, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:plan:query', '#', 'admin', '2026-05-03 19:40:18', '', NULL, ''),
	(2078, '方案新增', 2076, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:plan:add', '#', 'admin', '2026-05-03 19:40:18', '', NULL, ''),
	(2079, '方案审核', 2076, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:plan:audit', '#', 'admin', '2026-05-03 19:40:18', '', NULL, ''),
	(2080, '考勤配置', 2012, 3, 'config', 'business/attendance/config', NULL, 'AttendanceConfig', 1, 0, 'C', '0', '0', 'all', 'business:attendance:config:list', 'form', 'admin', '2026-05-06 00:00:32', 'admin', '2026-05-06 17:24:35', '考勤配置菜单'),
	(2081, '配置查询', 2080, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:attendance:config:query', '#', 'admin', '2026-05-06 00:00:32', '', NULL, ''),
	(2082, '配置新增', 2080, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:attendance:config:add', '#', 'admin', '2026-05-06 00:00:32', '', NULL, ''),
	(2083, '配置修改', 2080, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:attendance:config:edit', '#', 'admin', '2026-05-06 00:00:32', '', NULL, ''),
	(2084, '配置删除', 2080, 4, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:attendance:config:remove', '#', 'admin', '2026-05-06 00:00:32', '', NULL, ''),
	(2085, '方案修改', 2076, 4, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:plan:edit', '#', 'admin', '2026-05-06 23:01:44', '', NULL, ''),
	(2086, '方案删除', 2076, 5, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:plan:remove', '#', 'admin', '2026-05-06 23:01:44', '', NULL, ''),
	(2087, '提交审核', 2076, 6, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:plan:submitAudit', '#', 'admin', '2026-05-06 23:01:44', '', NULL, ''),
	(2088, '操作提交', 2065, 7, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:sales:operation', '#', 'admin', '2026-06-28 22:32:10', '', NULL, ''),
	(2089, '还款', 2065, 8, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:sales:repayment', '#', 'admin', '2026-06-28 22:32:10', '', NULL, ''),
	(2090, '还款审核', 2065, 9, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:sales:repaymentAudit', '#', 'admin', '2026-06-28 22:32:10', '', NULL, ''),
	(2091, '档案新增', 2065, 10, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:sales:archiveAdd', '#', 'admin', '2026-06-28 22:32:10', '', NULL, ''),
	(2092, '档案删除', 2065, 11, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:sales:archiveRemove', '#', 'admin', '2026-06-28 22:32:10', '', NULL, ''),
	(2093, '订单取消', 2065, 12, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:sales:cancel', '#', 'admin', '2026-06-28 22:32:10', '', NULL, ''),
	(3000, '财务管理', 0, 3, 'finance', NULL, NULL, NULL, 1, 0, 'M', '0', '0', 'all', '', 'money', 'admin', '2026-05-18 18:03:48', NULL, NULL, '财务管理目录'),
	(3001, '方案审核', 3000, 1, 'planAudit', 'finance/planAudit/index', NULL, NULL, 1, 0, 'C', '0', '0', 'all', 'finance:planAudit:list', 'edit', 'admin', '2026-05-18 18:03:48', NULL, NULL, '方案审核菜单'),
	(3002, '报销管理', 3000, 2, 'reimbursement', 'finance/reimbursement/index', NULL, NULL, 1, 0, 'C', '0', '0', 'all', 'finance:reimbursement:list', 'form', 'admin', '2026-05-18 18:03:48', NULL, NULL, '报销管理菜单'),
	(3003, '报销统计', 3000, 3, 'reimbursementReport', 'finance/reimbursementReport/index', NULL, NULL, 1, 0, 'C', '0', '0', 'all', 'finance:reimbursementReport:list', 'chart', 'admin', '2026-05-18 18:03:48', NULL, NULL, '报销统计菜单'),
	(3004, '方案审核查询', 3001, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'finance:planAudit:query', '#', 'admin', '2026-05-18 18:03:48', NULL, NULL, ''),
	(3005, '方案审核操作', 3001, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'finance:planAudit:audit', '#', 'admin', '2026-05-18 18:03:48', NULL, NULL, ''),
	(3006, '报销查询', 3002, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'finance:reimbursement:query', '#', 'admin', '2026-05-18 18:03:48', NULL, NULL, ''),
	(3007, '报销新增', 3002, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'finance:reimbursement:add', '#', 'admin', '2026-05-18 18:03:48', NULL, NULL, ''),
	(3008, '报销编辑', 3002, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'finance:reimbursement:edit', '#', 'admin', '2026-05-18 18:03:48', NULL, NULL, ''),
	(3009, '报销删除', 3002, 4, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'finance:reimbursement:remove', '#', 'admin', '2026-05-18 18:03:48', NULL, NULL, ''),
	(3010, '报销审核', 3002, 5, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'finance:reimbursement:audit', '#', 'admin', '2026-05-18 18:03:48', NULL, NULL, ''),
	(3011, '报销支付', 3002, 6, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'finance:reimbursement:pay', '#', 'admin', '2026-05-18 18:03:48', NULL, NULL, ''),
	(3012, '报销导出', 3002, 7, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'finance:reimbursement:export', '#', 'admin', '2026-05-18 18:03:48', NULL, NULL, ''),
	(3013, 'App菜单配置', 1, 9, 'appMenu', 'system/appMenu/index', NULL, 'AppMenu', 1, 0, 'C', '0', '0', 'all', 'system:appMenu:list', 'phone', 'admin', '2026-05-20 22:41:43', '', NULL, 'App移动端菜单配置菜单'),
	(3014, 'App菜单查询', 3013, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'system:appMenu:query', '#', 'admin', '2026-05-20 22:41:43', '', NULL, ''),
	(3015, 'App菜单新增', 3013, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'system:appMenu:add', '#', 'admin', '2026-05-20 22:41:43', '', NULL, ''),
	(3016, 'App菜单修改', 3013, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'system:appMenu:edit', '#', 'admin', '2026-05-20 22:41:43', '', NULL, ''),
	(3017, 'App菜单删除', 3013, 4, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'system:appMenu:remove', '#', 'admin', '2026-05-20 22:41:43', '', NULL, ''),
	(3018, '轮播图管理', 1, 8, 'banner', 'system/banner/index', NULL, 'Banner', 1, 0, 'C', '0', '0', 'all', 'system:banner:list', 'swagger', 'admin', '2026-05-25 12:12:44', '', NULL, ''),
	(3019, '轮播图查询', 3018, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'system:banner:query', '#', 'admin', '2026-05-25 12:12:44', '', NULL, ''),
	(3020, '轮播图新增', 3018, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'system:banner:add', '#', 'admin', '2026-05-25 12:12:44', '', NULL, ''),
	(3021, '轮播图修改', 3018, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'system:banner:edit', '#', 'admin', '2026-05-25 12:12:44', '', NULL, ''),
	(3022, '轮播图删除', 3018, 4, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'system:banner:remove', '#', 'admin', '2026-05-25 12:12:44', '', NULL, ''),
	(3023, '行政管理', 0, 4, 'admin', NULL, NULL, NULL, 1, 0, 'M', '0', '0', 'all', '', 'clipboard', 'admin', '2026-05-30 13:09:54', '', NULL, ''),
	(3024, '问题反馈', 3023, 1, 'feedback', 'admin/feedback/index', NULL, 'AdminFeedback', 1, 0, 'C', '0', '0', 'all', 'admin:feedback:list', 'message', 'admin', '2026-05-30 13:09:54', '', NULL, ''),
	(3025, '反馈查询', 3024, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'admin:feedback:query', '#', 'admin', '2026-05-30 13:09:54', '', NULL, ''),
	(3026, '反馈新增', 3024, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'admin:feedback:add', '#', 'admin', '2026-05-30 13:09:54', '', NULL, ''),
	(3027, '反馈修改', 3024, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'admin:feedback:edit', '#', 'admin', '2026-05-30 13:09:54', '', NULL, ''),
	(3028, '反馈删除', 3024, 4, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'admin:feedback:remove', '#', 'admin', '2026-05-30 13:09:54', '', NULL, ''),
	(3029, '反馈处理', 3024, 5, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'admin:feedback:handle', '#', 'admin', '2026-05-30 13:09:54', '', NULL, ''),
	(3031, '考勤打卡', 2012, 1, 'attendanceClock', NULL, NULL, NULL, 1, 0, 'C', '0', '0', 'app', 'business:attendance:clock', 'clock', 'admin', '2026-05-31 21:55:35', 'admin', '2026-06-01 17:49:00', ''),
	(3034, '卡项管理', 3000, 4, 'cardItem', 'business/cardItem/index', NULL, 'CardItem', 1, 0, 'C', '0', '0', 'all', 'business:cardItem:list', 'component', 'admin', '2026-06-01 08:51:00', 'admin', '2026-06-01 17:53:01', ''),
	(3035, '卡项查询', 3034, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:cardItem:query', '#', 'admin', '2026-06-01 08:51:00', '', NULL, ''),
	(3036, '卡项新增', 3034, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:cardItem:add', '#', 'admin', '2026-06-01 08:51:00', '', NULL, ''),
	(3037, '卡项修改', 3034, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:cardItem:edit', '#', 'admin', '2026-06-01 08:51:00', '', NULL, ''),
	(3038, '卡项删除', 3034, 4, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:cardItem:remove', '#', 'admin', '2026-06-01 08:51:00', '', NULL, ''),
	(3058, '客户管理', 2000, 9, 'customer', 'business/customer/index', NULL, 'AppCustomer', 1, 0, 'C', '0', '0', 'all', 'business:customer:list', 'peoples', 'admin', '2026-06-05 23:18:57', 'admin', '2026-12-30 15:34:37', ''),
	(3059, '客户新增', 3058, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:customer:add', '#', 'admin', '2026-06-05 23:18:57', '', NULL, ''),
	(3060, '客户修改', 3058, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:customer:edit', '#', 'admin', '2026-06-05 23:18:58', '', NULL, ''),
	(3061, '客户删除', 3058, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:customer:remove', '#', 'admin', '2026-06-05 23:18:58', '', NULL, ''),
	(3066, '系统配置', 1, 9, 'sysConfig', 'system/sysConfig/index', NULL, 'SysConfig', 1, 0, 'C', '0', '0', 'all', 'system:sysConfig:list', 'edit', 'admin', '2026-06-08 13:31:42', '', NULL, ''),
	(3067, '仓库管理', 2021, 8, 'warehouse', 'wms/warehouse/index', NULL, 'WmsWarehouse', 1, 0, 'C', '0', '0', 'all', 'wms:warehouse:list', 'build', 'admin', '2026-06-19 13:14:30', '', NULL, ''),
	(3068, '仓库查询', 3067, 1, '', '', NULL, '', 1, 0, 'F', '0', '0', 'all', 'wms:warehouse:query', '#', 'admin', '2026-06-19 13:14:30', '', NULL, ''),
	(3069, '仓库新增', 3067, 2, '', '', NULL, '', 1, 0, 'F', '0', '0', 'all', 'wms:warehouse:add', '#', 'admin', '2026-06-19 13:14:30', '', NULL, ''),
	(3070, '仓库修改', 3067, 3, '', '', NULL, '', 1, 0, 'F', '0', '0', 'all', 'wms:warehouse:edit', '#', 'admin', '2026-06-19 13:14:30', '', NULL, ''),
	(3071, '仓库删除', 3067, 4, '', '', NULL, '', 1, 0, 'F', '0', '0', 'all', 'wms:warehouse:remove', '#', 'admin', '2026-06-19 13:14:30', '', NULL, ''),
	(3072, '调拨管理', 2021, 9, 'stockTransfer', 'wms/stockTransfer/index', NULL, 'WmsStockTransfer', 1, 0, 'C', '0', '0', 'all', 'wms:transfer:list', 'switch', 'admin', '2026-06-19 13:14:30', '', NULL, ''),
	(3073, '调拨查询', 3072, 1, '', '', NULL, '', 1, 0, 'F', '0', '0', 'all', 'wms:transfer:query', '#', 'admin', '2026-06-19 13:14:30', '', NULL, ''),
	(3074, '调拨新增', 3072, 2, '', '', NULL, '', 1, 0, 'F', '0', '0', 'all', 'wms:transfer:add', '#', 'admin', '2026-06-19 13:14:30', '', NULL, ''),
	(3075, '调拨修改', 3072, 3, '', '', NULL, '', 1, 0, 'F', '0', '0', 'all', 'wms:transfer:edit', '#', 'admin', '2026-06-19 13:14:30', '', NULL, ''),
	(3076, '调拨删除', 3072, 4, '', '', NULL, '', 1, 0, 'F', '0', '0', 'all', 'wms:transfer:remove', '#', 'admin', '2026-06-19 13:14:30', '', NULL, ''),
	(3077, '调拨确认', 3072, 5, '', '', NULL, '', 1, 0, 'F', '0', '0', 'all', 'wms:transfer:confirm', '#', 'admin', '2026-06-19 13:14:30', '', NULL, ''),
	(3078, '出库发货', 2041, 7, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:stockOut:ship', '#', 'admin', '2026-07-30 23:33:06', NULL, NULL, ''),
	(3079, '确认收货', 2041, 8, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'wms:stockOut:receipt', '#', 'admin', '2026-07-30 23:33:06', NULL, NULL, ''),
	(3080, '数据统计', 0, 3, 'statistics', NULL, NULL, NULL, 1, 0, 'M', '0', '0', 'all', '', 'chart', 'admin', '2026-06-21 23:19:49', '', NULL, '数据统计目录'),
	(3081, '业绩统计', 3080, 1, 'performance', 'statistics/performance/index', NULL, 'PerformanceStats', 1, 0, 'C', '0', '0', 'all', 'statistics:performance:list', 'peoples', 'admin', '2026-06-21 23:19:49', '', NULL, '业绩统计菜单'),
	(3083, '数据库备份', 1, 10, 'dbBackup', 'system/backup/index', NULL, 'DbBackup', 1, 0, 'C', '0', '0', 'all', 'system:backup:list', 'upload', 'admin', '2026-06-21 23:58:36', '', NULL, '数据库备份菜单'),
	(3084, '员工配置列表', 2007, 10, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:employeeConfig:list', '#', 'admin', '2026-06-27 01:03:16', '', NULL, '员工配置查询（行程安排页内嵌功能）'),
	(3085, '员工配置修改', 2007, 11, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:employeeConfig:edit', '#', 'admin', '2026-06-27 01:03:16', '', NULL, '员工配置修改（可排班/休息日期）'),
	(3086, '还款取消', 2065, 13, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:sales:repaymentCancel', '#', 'admin', '2026-06-28 23:47:17', '', NULL, ''),
	(3087, '操作记录删除', 2065, 14, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:sales:operationRemove', '#', 'admin', '2026-06-28 23:47:17', '', NULL, ''),
	(3088, '订单取消', 2072, 4, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:order:cancel', '#', 'admin', '2026-06-28 23:47:17', '', NULL, ''),
	(3089, '订单导出', 2072, 5, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:order:export', '#', 'admin', '2026-06-28 23:47:17', '', NULL, ''),
	(3090, '备份下载', 3083, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'system:backup:download', '#', 'admin', '2026-07-01 11:13:16', NULL, NULL, ''),
	(3091, '行程导出', 2007, 5, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:schedule:export', '#', 'admin', '2026-07-22 01:33:03', '', NULL, ''),
	(3092, '卡项导出', 3034, 5, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:cardItem:export', '#', 'admin', '2026-07-22 02:06:36', '', NULL, ''),
	(3093, '培训管理', 0, 5, 'train', NULL, NULL, NULL, 1, 0, 'M', '0', '0', 'all', 'train:list', 'education', 'admin', '2026-07-23 14:31:49', '', NULL, ''),
	(3094, '学习材料', 3093, 1, 'material', 'train/material/index', NULL, 'TrainMaterial', 1, 0, 'C', '0', '0', 'all', 'train:material:list', 'documentation', 'admin', '2026-07-23 14:31:49', '', NULL, ''),
	(3095, '材料查询', 3094, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'train:material:query', '#', 'admin', '2026-07-23 14:31:49', '', NULL, ''),
	(3096, '材料新增', 3094, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'train:material:add', '#', 'admin', '2026-07-23 14:31:49', '', NULL, ''),
	(3097, '材料修改', 3094, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'train:material:edit', '#', 'admin', '2026-07-23 14:31:49', '', NULL, ''),
	(3098, '材料删除', 3094, 4, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'train:material:remove', '#', 'admin', '2026-07-23 14:31:49', '', NULL, ''),
	(3099, '材料导出', 3094, 5, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'train:material:export', '#', 'admin', '2026-07-23 14:31:49', '', NULL, ''),
	(3100, '学习记录', 3093, 2, 'studyLog', 'train/studyLog/index', NULL, 'TrainStudyLog', 1, 0, 'C', '0', '0', 'all', 'train:studyLog:list', 'log', 'admin', '2026-07-23 14:31:49', '', NULL, ''),
	(3101, '记录查询', 3100, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'train:studyLog:query', '#', 'admin', '2026-07-23 14:31:49', '', NULL, ''),
	(3107, '在线学习', 3093, 3, 'online', 'train/online/index', NULL, 'TrainOnline', 1, 0, 'C', '0', '0', 'all', 'train:study:list', 'education', 'admin', '2026-07-23 15:33:08', '', NULL, ''),
	(3108, '材料预览', 3093, 4, 'preview', 'train/preview/index', NULL, 'TrainPreview', 1, 0, 'C', '1', '0', 'all', 'train:study:preview', 'view', 'admin', '2026-07-23 15:33:08', '', NULL, ''),
	(3109, '学习统计', 3093, 3, 'stats', 'train/stats/index', NULL, 'TrainStats', 1, 0, 'C', '0', '0', 'all', 'train:stats:list', 'chart', 'admin', '2026-07-24 14:47:44', '', NULL, ''),
	(3110, '统计查询', 3109, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'train:stats:query', '#', 'admin', '2026-07-24 14:47:44', '', NULL, ''),
	(3111, '统计导出', 3109, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'train:stats:export', '#', 'admin', '2026-07-24 14:47:44', '', NULL, ''),
	(3112, '材料授权', 3094, 6, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'train:material:auth', '#', 'admin', '2026-07-24 14:47:44', '', NULL, ''),
	(3113, '企业介绍', 3023, 2, 'about', 'admin/about/index', NULL, 'AdminAbout', 1, 0, 'C', '0', '0', 'all', 'admin:about:list', 'build', 'admin', '2026-07-24 19:56:31', '', NULL, ''),
	(3114, '介绍查询', 3113, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'admin:about:query', '#', 'admin', '2026-07-24 19:56:31', '', NULL, ''),
	(3115, '介绍新增', 3113, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'admin:about:add', '#', 'admin', '2026-07-24 19:56:31', '', NULL, ''),
	(3116, '介绍修改', 3113, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'admin:about:edit', '#', 'admin', '2026-07-24 19:56:31', '', NULL, ''),
	(3117, '介绍删除', 3113, 4, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'admin:about:remove', '#', 'admin', '2026-07-24 19:56:31', '', NULL, ''),
	(3118, '考勤统计', 2012, 2, 'stats', 'business/attendance/stats', NULL, 'AttendanceStats', 1, 0, 'C', '0', '0', 'all', 'business:attendance:stats:list', 'chart', 'admin', '2026-07-26 22:44:03', '', NULL, ''),
	(3119, '统计查询', 3118, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:attendance:stats:query', '#', 'admin', '2026-07-26 22:44:03', '', NULL, ''),
	(3120, '统计导出', 3118, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:attendance:stats:export', '#', 'admin', '2026-07-26 22:44:03', '', NULL, ''),
	(3121, '休假管理', 2012, 5, 'leave', 'business/leave/main', NULL, 'LeaveMain', 1, 0, 'C', '0', '0', 'all', '', 'date', 'admin', '2026-07-26 22:44:03', 'admin', '2026-07-27 07:28:50', ''),
	(3132, '请假管理', 2012, 3, 'index', 'business/leave/index', NULL, 'LeaveIndex', 1, 0, 'C', '0', '0', 'all', 'business:leave:list', 'edit', 'admin', '2026-07-26 22:44:03', '', NULL, ''),
	(3133, '请假查询', 3132, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:leave:query', '#', 'admin', '2026-07-26 22:44:03', '', NULL, ''),
	(3134, '请假新增', 3132, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:leave:add', '#', 'admin', '2026-07-26 22:44:03', '', NULL, ''),
	(3135, '请假审核', 3132, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:leave:approve', '#', 'admin', '2026-07-26 22:44:03', '', NULL, ''),
	(3136, '请假删除', 3132, 4, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:leave:remove', '#', 'admin', '2026-07-26 22:44:03', '', NULL, ''),
	(3142, '我的休息日', 2012, 10, 'myRest', NULL, NULL, 'AppMyRest', 1, 0, 'C', '0', '0', 'app', 'business:leave:restPlan:myPlan', 'calendar', 'admin', '2026-07-27 09:04:32', '', NULL, ''),
	(3143, '材料查询', 3107, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'train:study:query', '#', 'admin', '2026-07-27 13:23:38', '', NULL, ''),
	(3167, '休假类型', 3121, 1, 'type', 'business/leave/type', NULL, 'LeaveType', 1, 0, 'C', '0', '0', 'all', 'business:leave:type:list', 'tree-table', 'admin', '2026-07-27 15:24:03', '', NULL, ''),
	(3168, '类型查询', 3167, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:leave:type:query', '#', 'admin', '2026-07-27 15:24:03', '', NULL, ''),
	(3169, '类型新增', 3167, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:leave:type:add', '#', 'admin', '2026-07-27 15:24:03', '', NULL, ''),
	(3170, '类型修改', 3167, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:leave:type:edit', '#', 'admin', '2026-07-27 15:24:03', '', NULL, ''),
	(3171, '类型删除', 3167, 4, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:leave:type:remove', '#', 'admin', '2026-07-27 15:24:03', '', NULL, ''),
	(3172, '休息日配置', 3121, 2, 'restDay', 'business/leave/restDay', NULL, 'LeaveRestDay', 1, 0, 'C', '0', '0', 'all', 'business:leave:rest:list', 'time-range', 'admin', '2026-07-27 15:24:03', '', NULL, ''),
	(3173, '休息日查询', 3172, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:leave:rest:query', '#', 'admin', '2026-07-27 15:24:03', '', NULL, ''),
	(3174, '休息日配置', 3172, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:leave:rest:add', '#', 'admin', '2026-07-27 15:24:03', '', NULL, ''),
	(3175, '休息日修改', 3172, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:leave:rest:edit', '#', 'admin', '2026-07-27 15:24:03', '', NULL, ''),
	(3176, '休息日删除', 3172, 4, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:leave:rest:remove', '#', 'admin', '2026-07-27 15:24:03', '', NULL, ''),
	(3181, '假期日历', 3121, 4, 'holiday', 'business/leave/holiday', NULL, 'LeaveHoliday', 1, 0, 'C', '0', '0', 'all', 'business:leave:holiday:list', 'date', 'admin', '2026-07-27 15:24:03', '', NULL, ''),
	(3182, '假期查询', 3181, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:leave:holiday:query', '#', 'admin', '2026-07-27 15:24:03', '', NULL, ''),
	(3183, '假期新增', 3181, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:leave:holiday:add', '#', 'admin', '2026-07-27 15:24:03', '', NULL, ''),
	(3184, '假期修改', 3181, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:leave:holiday:edit', '#', 'admin', '2026-07-27 15:24:03', '', NULL, ''),
	(3185, '假期删除', 3181, 4, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:leave:holiday:remove', '#', 'admin', '2026-07-27 15:24:03', '', NULL, ''),
	(4001, '执行一次', 110, 7, '#', '', '', NULL, 1, 0, 'F', '0', '0', 'all', 'monitor:job:run', '#', 'admin', '2026-07-29 17:17:55', '', NULL, ''),
	(4002, '清除缓存', 113, 1, '#', '', '', NULL, 1, 0, 'F', '0', '0', 'all', 'monitor:cache:remove', '#', 'admin', '2026-07-29 17:17:55', '', NULL, ''),
	(4003, '日志查询', 110, 8, '#', '', '', NULL, 1, 0, 'F', '0', '0', 'all', 'monitor:jobLog:list', '#', 'admin', '2026-07-29 17:17:55', '', NULL, ''),
	(4004, '日志删除', 110, 9, '#', '', '', NULL, 1, 0, 'F', '0', '0', 'all', 'monitor:jobLog:remove', '#', 'admin', '2026-07-29 17:17:55', '', NULL, ''),
	(4005, '日志导出', 110, 10, '#', '', '', NULL, 1, 0, 'F', '0', '0', 'all', 'monitor:jobLog:export', '#', 'admin', '2026-07-29 17:17:55', '', NULL, ''),
	(4006, '薪资查询', 100, 8, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'system:userSalary:list', '#', 'admin', '2026-07-29 12:52:17', '', NULL, ''),
	(4007, '薪资新增', 100, 9, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'system:userSalary:add', '#', 'admin', '2026-07-29 12:52:17', '', NULL, ''),
	(4008, '薪资修改', 100, 10, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'system:userSalary:edit', '#', 'admin', '2026-07-29 12:52:17', '', NULL, ''),
	(4009, '薪资删除', 100, 11, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'system:userSalary:remove', '#', 'admin', '2026-07-29 12:52:17', '', NULL, ''),
	(4010, '库存统计', 3080, 3, 'inventory', 'statistics/inventory/index', NULL, 'InventoryStats', 1, 0, 'C', '0', '0', 'all', 'statistics:inventory:list', 'chart', 'admin', '2026-07-29 17:11:03', '', NULL, '库存统计菜单'),
	(4011, '方案执行统计', 3080, 4, 'prepare', 'statistics/prepare/index', NULL, 'PrepareStats', 1, 0, 'C', '0', '0', 'all', 'statistics:prepare:list', 'chart', 'admin', '2026-07-29 17:11:03', '', NULL, '备货统计菜单'),
	(4012, '客户统计', 3080, 5, 'customer', 'statistics/customer/index', NULL, 'CustomerStats', 1, 0, 'C', '0', '0', 'all', 'statistics:customer:list', 'chart', 'admin', '2026-07-29 17:11:03', '', NULL, '客户统计菜单'),
	(4013, '财务统计', 3080, 6, 'finance', 'statistics/finance/index', NULL, 'FinanceStats', 1, 0, 'C', '0', '0', 'all', 'statistics:finance:list', 'chart', 'admin', '2026-07-29 17:11:03', '', NULL, '财务统计菜单'),
	(4014, '货品统计', 3080, 7, 'product', 'statistics/product/index', NULL, 'ProductStats', 1, 0, 'C', '0', '0', 'all', 'statistics:product:list', 'chart', 'admin', '2026-07-29 17:11:03', '', NULL, '货品统计菜单'),
	(5000, '回访管理', 2000, 6, 'visit', 'business/visit/index', '', '', 1, 0, 'C', '0', '0', 'all', 'business:visit:list', 'message', 'admin', '2026-08-16 08:07:03', '', NULL, '满意度回访管理'),
	(5001, '回访问卷', 2000, 7, 'visitTemplate', 'business/visit/template', '', '', 1, 0, 'C', '0', '0', 'all', 'business:visit:template:list', 'edit', 'admin', '2026-08-16 08:07:03', '', NULL, '回访问卷模板管理'),
	(5002, '回访查询', 5000, 1, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'business:visit:query', '#', 'admin', '2026-08-16 08:07:03', '', NULL, ''),
	(5003, '回访新增', 5000, 2, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'business:visit:add', '#', 'admin', '2026-08-16 08:07:03', '', NULL, ''),
	(5004, '回访修改', 5000, 3, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'business:visit:edit', '#', 'admin', '2026-08-16 08:07:03', '', NULL, ''),
	(5005, '回访删除', 5000, 4, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'business:visit:remove', '#', 'admin', '2026-08-16 08:07:03', '', NULL, ''),
	(5006, '回访导出', 5000, 5, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'business:visit:export', '#', 'admin', '2026-08-16 08:07:03', '', NULL, ''),
	(5007, '生成链接', 5000, 6, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'business:visit:generateLink', '#', 'admin', '2026-08-16 08:07:03', '', NULL, ''),
	(5008, '模板查询', 5001, 1, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'business:visit:template:query', '#', 'admin', '2026-08-16 08:07:03', '', NULL, ''),
	(5009, '模板新增', 5001, 2, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'business:visit:template:add', '#', 'admin', '2026-08-16 08:07:03', '', NULL, ''),
	(5010, '模板修改', 5001, 3, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'business:visit:template:edit', '#', 'admin', '2026-08-16 08:07:03', '', NULL, ''),
	(5011, '模板删除', 5001, 4, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'business:visit:template:remove', '#', 'admin', '2026-08-16 08:07:03', '', NULL, ''),
	(5012, '收货地址', 2000, 10, 'address', 'business/address/index', '', '', 1, 0, 'C', '0', '0', 'all', 'business:address:list', 'shopping', 'admin', '2026-12-23 15:38:04', 'admin', '2026-12-28 16:56:57', '企业收货地址池'),
	(5013, '地址查询', 5012, 1, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'business:address:query', '#', 'admin', '2026-12-23 15:38:04', '', NULL, ''),
	(5014, '地址新增', 5012, 2, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'business:address:add', '#', 'admin', '2026-12-23 15:38:04', '', NULL, ''),
	(5015, '地址修改', 5012, 3, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'business:address:edit', '#', 'admin', '2026-12-23 15:38:04', '', NULL, ''),
	(5016, '地址删除', 5012, 4, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'business:address:remove', '#', 'admin', '2026-12-23 15:38:04', '', NULL, ''),
	(5017, '关闭审核', 2076, 7, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'business:plan:closeAudit', '#', 'admin', '2026-12-23 15:38:04', '', NULL, '财务关闭审核，方案回已驳回可修改'),
	(5018, '额度调整', 2076, 8, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'business:plan:adjustAmount', '', 'all', '2026-12-23 18:27:02', '', NULL, '手工调整剩余金额（需填写调整原因）'),
	(5020, '客户卡管理', 2000, 11, 'customerCard', 'business/customerCard/index', NULL, '', 1, 0, 'C', '0', '0', 'all', 'business:customerCard:list', 'clipboard', 'admin', '2026-12-26 20:32:20', 'admin', '2026-12-30 15:35:37', ''),
	(5021, '客户卡查询', 5020, 1, '', NULL, NULL, '', 1, 0, 'F', '0', '0', 'all', 'business:customerCard:query', '#', 'admin', '2026-12-26 20:32:20', '', NULL, ''),
	(5022, '客户卡导出', 5020, 2, '', NULL, NULL, '', 1, 0, 'F', '0', '0', 'all', 'business:customerCard:export', '#', 'admin', '2026-12-26 20:32:20', '', NULL, ''),
	(9001, '目标管理', 0, 6, 'goal', NULL, '', '', 1, 0, 'M', '0', '0', 'all', '', 'peoples', 'admin', '2026-08-15 19:16:59', '', NULL, '目标管理目录'),
	(9002, '目标列表', 9001, 1, 'index', 'goal/index', '', 'GoalIndex', 1, 0, 'C', '0', '0', 'all', 'goal:list', 'list', 'admin', '2026-08-15 19:16:59', '', NULL, '目标列表'),
	(9003, '目标看板', 9001, 2, 'dashboard', 'goal/dashboard', '', '', 1, 0, 'C', '0', '0', 'all', 'goal:dashboard', 'dashboard', 'admin', '2026-08-15 19:16:59', '', NULL, '目标进度看板'),
	(9004, '目标新增', 9002, 1, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'goal:add', '#', 'admin', '2026-08-15 19:16:59', '', NULL, ''),
	(9005, '目标修改', 9002, 2, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'goal:edit', '#', 'admin', '2026-08-15 19:16:59', '', NULL, ''),
	(9006, '目标删除', 9002, 3, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'goal:remove', '#', 'admin', '2026-08-15 19:16:59', '', NULL, ''),
	(9007, '我的目标', 9001, 3, 'myGoal', 'goal/myGoal', '', '', 1, 0, 'C', '0', '0', 'all', 'goal:my:list', 'user', 'admin', '2026-08-15 19:16:59', '', NULL, 'AppV3个人目标视图'),
	(9008, '调整记录', 9001, 4, 'adjustLog', 'goal/adjustLog', '', '', 1, 0, 'C', '0', '0', 'all', 'goal:adjust:list', 'edit', 'admin', '2026-08-15 19:44:24', '', NULL, '目标调整记录'),
	(9009, '目标导出', 9002, 4, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'goal:export', 'download', 'admin', '2026-08-15 20:51:14', '', NULL, '目标导出权限'),
	(9010, '退单申请', 2072, 5, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:order:refund', '#', 'admin', '2026-08-21 00:53:16', '', NULL, '订单退单申请'),
	(9011, '退单审核', 2072, 6, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:order:refundAudit', '#', 'admin', '2026-08-21 00:53:16', '', NULL, '订单退单双审核'),
	(9016, '留言板', 3023, 2, 'messageBoard', 'admin/messageBoard/index', NULL, 'AdminMessageBoard', 1, 0, 'C', '0', '0', 'all', 'admin:messageBoard:list', 'message', 'admin', '2026-08-22 23:15:22', '', NULL, '留言板管理（全公司留言）'),
	(9017, '留言查询', 9016, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'admin:messageBoard:query', '#', 'admin', '2026-08-22 23:15:22', '', NULL, '留言详情查询'),
	(9018, '留言新增', 9016, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'admin:messageBoard:add', '#', 'admin', '2026-08-22 23:15:22', '', NULL, '发帖与回帖（含删除自己的帖子）'),
	(9019, '留言删除', 9016, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'admin:messageBoard:remove', '#', 'admin', '2026-08-22 23:15:22', '', NULL, '管理删除任意留言'),
	(9020, '退单审核', 3000, 5, 'refundAudit', 'finance/refundAudit/index', NULL, NULL, 1, 0, 'C', '0', '0', 'all', 'finance:refundAudit:list', 'money', 'admin', '2026-08-24 08:18:18', '', NULL, '退单订单财务审核'),
	(9021, '退单审核操作', 9020, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:order:refundAudit', '#', 'admin', '2026-08-24 08:18:19', '', NULL, '企业一审与财务终审'),
	(9022, '记录导出', 2013, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:attendance:record:export', '#', 'admin', '2026-09-29 23:19:26', '', NULL, '考勤记录导出'),
	(9023, '数据导入中心', 1, 10, 'import', 'system/import/index', '', '', 1, 0, 'C', '0', '0', 'all', 'system:import:list', 'upload', 'admin', '2026-12-16 10:00:00', '', NULL, '历史数据模板导入中心（下载模板→填写数据→上传校验→确认导入）'),
	(9024, '模板下载', 9023, 1, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'system:import:download', '#', 'admin', '2026-12-16 10:00:00', '', NULL, '下载数据导入模板'),
	(9025, '数据导入', 9023, 2, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'system:import:import', '#', 'admin', '2026-12-16 10:00:00', '', NULL, '上传校验并确认导入数据'),
	(9026, '导入记录查询', 9023, 3, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'system:import:record', '#', 'admin', '2026-12-16 10:00:00', '', NULL, '导入记录与错误报告查询'),
	(9027, '出库财务审核', 2041, 9, '', NULL, NULL, '', 1, 0, 'F', '0', '0', 'all', 'wms:stockOut:financeAudit', '#', 'admin', '2026-12-26 20:02:12', '', NULL, '预付方案超预付款出货单审核'),
	(9028, '客户导出', 3058, 4, '', NULL, NULL, NULL, 1, 0, 'F', '0', '0', 'all', 'business:customer:export', '#', 'admin', '2026-12-30 15:25:02', '', NULL, '');
/*!40000 ALTER TABLE `sys_menu` ENABLE KEYS */;

-- 导出  表 fuchenpro.sys_notice 结构
DROP TABLE IF EXISTS `sys_notice`;
CREATE TABLE IF NOT EXISTS `sys_notice` (
  `notice_id` int(4) NOT NULL AUTO_INCREMENT COMMENT '公告ID',
  `notice_title` varchar(50) NOT NULL COMMENT '公告标题',
  `notice_type` char(1) NOT NULL COMMENT '公告类型（1通知 2公告）',
  `notice_content` longblob COMMENT '公告内容',
  `status` char(1) DEFAULT '0' COMMENT '公告状态（0正常 1关闭）',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `remark` varchar(255) DEFAULT NULL COMMENT '备注',
  PRIMARY KEY (`notice_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='通知公告表';

-- 正在导出表  fuchenpro.sys_notice 的数据：~2 rows (大约)
DELETE FROM `sys_notice`;
/*!40000 ALTER TABLE `sys_notice` DISABLE KEYS */;
/*!40000 ALTER TABLE `sys_notice` ENABLE KEYS */;

-- 导出  表 fuchenpro.sys_notice_read 结构
DROP TABLE IF EXISTS `sys_notice_read`;
CREATE TABLE IF NOT EXISTS `sys_notice_read` (
  `read_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '已读主键',
  `notice_id` int(4) NOT NULL COMMENT '公告id',
  `user_id` bigint(20) NOT NULL COMMENT '用户id',
  `read_time` datetime NOT NULL COMMENT '阅读时间',
  PRIMARY KEY (`read_id`),
  UNIQUE KEY `uk_user_notice` (`user_id`,`notice_id`) COMMENT '同一用户同一公告只记录一次'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='公告已读记录表';

-- 正在导出表  fuchenpro.sys_notice_read 的数据：~2 rows (大约)
DELETE FROM `sys_notice_read`;
/*!40000 ALTER TABLE `sys_notice_read` DISABLE KEYS */;
/*!40000 ALTER TABLE `sys_notice_read` ENABLE KEYS */;

-- 导出  表 fuchenpro.sys_oper_log 结构
DROP TABLE IF EXISTS `sys_oper_log`;
CREATE TABLE IF NOT EXISTS `sys_oper_log` (
  `oper_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '日志主键',
  `title` varchar(50) DEFAULT '' COMMENT '模块标题',
  `business_type` int(2) DEFAULT '0' COMMENT '业务类型（0其它 1新增 2修改 3删除）',
  `method` varchar(200) DEFAULT '' COMMENT '方法名称',
  `request_method` varchar(10) DEFAULT '' COMMENT '请求方式',
  `operator_type` int(1) DEFAULT '0' COMMENT '操作类别（0其它 1后台用户 2手机端用户）',
  `oper_name` varchar(50) DEFAULT '' COMMENT '操作人员',
  `dept_name` varchar(50) DEFAULT '' COMMENT '部门名称',
  `oper_url` varchar(255) DEFAULT '' COMMENT '请求URL',
  `oper_ip` varchar(128) DEFAULT '' COMMENT '主机地址',
  `oper_location` varchar(255) DEFAULT '' COMMENT '操作地点',
  `oper_param` varchar(2000) DEFAULT '' COMMENT '请求参数',
  `json_result` varchar(2000) DEFAULT '' COMMENT '返回参数',
  `status` int(1) DEFAULT '0' COMMENT '操作状态（0正常 1异常）',
  `error_msg` varchar(2000) DEFAULT '' COMMENT '错误消息',
  `oper_time` datetime DEFAULT NULL COMMENT '操作时间',
  `cost_time` bigint(20) DEFAULT '0' COMMENT '消耗时间',
  PRIMARY KEY (`oper_id`),
  KEY `idx_sys_oper_log_bt` (`business_type`),
  KEY `idx_sys_oper_log_s` (`status`),
  KEY `idx_sys_oper_log_ot` (`oper_time`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='操作日志记录';

-- 正在导出表  fuchenpro.sys_oper_log 的数据：~202 rows (大约)
DELETE FROM `sys_oper_log`;
/*!40000 ALTER TABLE `sys_oper_log` DISABLE KEYS */;
INSERT INTO `sys_oper_log` (`oper_id`, `title`, `business_type`, `method`, `request_method`, `operator_type`, `oper_name`, `dept_name`, `oper_url`, `oper_ip`, `oper_location`, `oper_param`, `json_result`, `status`, `error_msg`, `oper_time`, `cost_time`) VALUES
	(1, '参数管理', 3, '/system/config/refreshCache', 'DELETE', 1, 'admin', '', '//127.0.0.1:8787/system/config/refreshCache', '127.0.0.1', '内网IP', '[]', '{"code":200,"msg":"操作成功"}', 0, '', '2026-12-31 16:19:37', 19),
	(2, '轮播图管理', 2, '/system/banner', 'PUT', 1, 'admin', '', '//localhost:8787/system/banner', '127.0.0.1', '内网IP', '{"bannerId":1,"title":"欢迎使用","image":"https:\\/\\/mydream-1302682813.cos.ap-shanghai.myqcloud.com\\/upload\\/20260525\\/2013839df589d2c49ea8077114163d65.png","linkUrl":"http:\\/\\/192.168.2.74:9091\\/#\\/pages\\/admin\\/about\\/detail?aboutId=1","sortOrder":1,"status":"0","remark":"默认轮播图1","createBy":"admin","createTime":"2026-05-25 12:12:44","updateBy":"pengpeng","updateTime":"2026-07-01 09:01:11"}', '{"code":200,"msg":"操作成功"}', 0, '', '2026-12-31 17:09:22', 104),
	(3, '轮播图管理', 1, '/system/banner', 'POST', 1, 'admin', '', '//127.0.0.1:8787/system/banner', '127.0.0.1', '内网IP', '{"status":"1","linkTitle":"????","sortOrder":99,"remark":"????","image":"","title":"????","linkUrl":"\\/pages\\/admin\\/about\\/detail?aboutId=1"}', '{"code":200,"msg":"操作成功"}', 0, '', '2026-12-31 17:24:15', 10),
	(4, '轮播图管理', 1, '/system/banner', 'POST', 1, 'admin', '', '//127.0.0.1:8787/system/banner', '127.0.0.1', '内网IP', '{"title":"linktest","image":"","linkUrl":"https:\\/\\/example.com\\/x","linkTitle":"MyTitle","sortOrder":99,"status":"1","remark":"t"}', '{"code":200,"msg":"操作成功"}', 0, '', '2026-12-31 17:24:47', 8),
	(5, '轮播图管理', 1, '/system/banner', 'POST', 1, 'admin', '', '//127.0.0.1:8787/system/banner', '127.0.0.1', '内网IP', '{"title":"linktest2","image":"","linkUrl":"https:\\/\\/example.com\\/x","linkTitle":"MyTitle","sortOrder":99,"status":"0","remark":"t"}', '{"code":200,"msg":"操作成功"}', 0, '', '2026-12-31 17:25:03', 11),
	(6, '轮播图管理', 2, '/system/banner', 'PUT', 1, 'admin', '', '//localhost:8787/system/banner', '127.0.0.1', '内网IP', '{"bannerId":1,"title":"欢迎使用","image":"https:\\/\\/mydream-1302682813.cos.ap-shanghai.myqcloud.com\\/upload\\/20260525\\/2013839df589d2c49ea8077114163d65.png","linkUrl":"\\/pages\\/admin\\/about\\/detail?aboutId=1","linkTitle":"企业介绍","sortOrder":1,"status":"0","remark":"默认轮播图1","createBy":"admin","createTime":"2026-05-25 12:12:44","updateBy":"admin","updateTime":"2026-12-31 17:09:22"}', '{"code":200,"msg":"操作成功"}', 0, '', '2026-12-31 17:26:45', 111);
/*!40000 ALTER TABLE `sys_oper_log` ENABLE KEYS */;

-- 导出  表 fuchenpro.sys_post 结构
DROP TABLE IF EXISTS `sys_post`;
CREATE TABLE IF NOT EXISTS `sys_post` (
  `post_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '岗位ID',
  `post_code` varchar(64) NOT NULL COMMENT '岗位编码',
  `post_name` varchar(50) NOT NULL COMMENT '岗位名称',
  `post_sort` int(4) NOT NULL COMMENT '显示顺序',
  `status` char(1) NOT NULL COMMENT '状态（0正常 1停用）',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  PRIMARY KEY (`post_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='岗位信息表';

-- 正在导出表  fuchenpro.sys_post 的数据：~4 rows (大约)
DELETE FROM `sys_post`;
/*!40000 ALTER TABLE `sys_post` DISABLE KEYS */;
INSERT INTO `sys_post` (`post_id`, `post_code`, `post_name`, `post_sort`, `status`, `create_by`, `create_time`, `update_by`, `update_time`, `remark`) VALUES
	(1, 'ceo', '董事长', 1, '0', 'admin', '2026-04-25 01:10:45', '', NULL, ''),
	(2, 'se', '项目经理', 2, '0', 'admin', '2026-04-25 01:10:45', '', NULL, ''),
	(3, 'hr', '人力资源', 3, '0', 'admin', '2026-04-25 01:10:45', '', NULL, ''),
	(4, 'user', '普通员工', 4, '0', 'admin', '2026-04-25 01:10:45', '', NULL, '');
/*!40000 ALTER TABLE `sys_post` ENABLE KEYS */;

-- 导出  表 fuchenpro.sys_role 结构
DROP TABLE IF EXISTS `sys_role`;
CREATE TABLE IF NOT EXISTS `sys_role` (
  `role_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '角色ID',
  `role_name` varchar(30) NOT NULL COMMENT '角色名称',
  `role_key` varchar(100) NOT NULL COMMENT '角色权限字符串',
  `role_sort` int(4) NOT NULL COMMENT '显示顺序',
  `data_scope` char(1) DEFAULT '1' COMMENT '数据范围（1：全部数据权限 2：自定数据权限 3：本部门数据权限 4：本部门及以下数据权限）',
  `menu_check_strictly` tinyint(1) DEFAULT '1' COMMENT '菜单树选择项是否关联显示',
  `dept_check_strictly` tinyint(1) DEFAULT '1' COMMENT '部门树选择项是否关联显示',
  `status` char(1) NOT NULL COMMENT '角色状态（0正常 1停用）',
  `del_flag` char(1) DEFAULT '0' COMMENT '删除标志（0代表存在 2代表删除）',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  PRIMARY KEY (`role_id`)
) ENGINE=InnoDB AUTO_INCREMENT=101 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='角色信息表';

-- 正在导出表  fuchenpro.sys_role 的数据：~3 rows (大约)
DELETE FROM `sys_role`;
/*!40000 ALTER TABLE `sys_role` DISABLE KEYS */;
INSERT INTO `sys_role` (`role_id`, `role_name`, `role_key`, `role_sort`, `data_scope`, `menu_check_strictly`, `dept_check_strictly`, `status`, `del_flag`, `create_by`, `create_time`, `update_by`, `update_time`, `remark`) VALUES
	(1, '超级管理员', 'admin', 1, '1', 1, 1, '0', '0', 'admin', '2026-04-25 01:10:45', '', NULL, '超级管理员'),
	(2, '大区经理', 'common', 2, '4', 1, 1, '0', '0', 'admin', '2026-04-25 01:10:45', 'admin', '2026-12-28 17:17:44', '普通角色'),
	(100, '市场老师', '1', 3, '5', 1, 1, '0', '0', 'admin', '2026-06-03 07:08:47', 'admin', '2026-12-28 17:17:48', NULL);
/*!40000 ALTER TABLE `sys_role` ENABLE KEYS */;

-- 导出  表 fuchenpro.sys_role_dept 结构
DROP TABLE IF EXISTS `sys_role_dept`;
CREATE TABLE IF NOT EXISTS `sys_role_dept` (
  `role_id` bigint(20) NOT NULL COMMENT '角色ID',
  `dept_id` bigint(20) NOT NULL COMMENT '部门ID',
  PRIMARY KEY (`role_id`,`dept_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='角色和部门关联表';

-- 正在导出表  fuchenpro.sys_role_dept 的数据：~0 rows (大约)
DELETE FROM `sys_role_dept`;
/*!40000 ALTER TABLE `sys_role_dept` DISABLE KEYS */;
/*!40000 ALTER TABLE `sys_role_dept` ENABLE KEYS */;

-- 导出  表 fuchenpro.sys_role_menu 结构
DROP TABLE IF EXISTS `sys_role_menu`;
CREATE TABLE IF NOT EXISTS `sys_role_menu` (
  `role_id` bigint(20) NOT NULL COMMENT '角色ID',
  `menu_id` bigint(20) NOT NULL COMMENT '菜单ID',
  PRIMARY KEY (`role_id`,`menu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='角色和菜单关联表';

-- 正在导出表  fuchenpro.sys_role_menu 的数据：~600 rows (大约)
DELETE FROM `sys_role_menu`;
/*!40000 ALTER TABLE `sys_role_menu` DISABLE KEYS */;
INSERT INTO `sys_role_menu` (`role_id`, `menu_id`) VALUES
	(1, 1),
	(1, 101),
	(1, 103),
	(1, 104),
	(1, 105),
	(1, 1007),
	(1, 1008),
	(1, 1009),
	(1, 1010),
	(1, 1011),
	(1, 1016),
	(1, 1017),
	(1, 1018),
	(1, 1019),
	(1, 1020),
	(1, 1021),
	(1, 1022),
	(1, 1023),
	(1, 1024),
	(1, 1025),
	(1, 1026),
	(1, 1027),
	(1, 1028),
	(1, 1029),
	(1, 2000),
	(1, 2001),
	(1, 2002),
	(1, 2003),
	(1, 2004),
	(1, 2005),
	(1, 2006),
	(1, 2007),
	(1, 2008),
	(1, 2009),
	(1, 2010),
	(1, 2011),
	(1, 2012),
	(1, 2013),
	(1, 2014),
	(1, 2015),
	(1, 2016),
	(1, 2017),
	(1, 2018),
	(1, 2019),
	(1, 2020),
	(1, 2021),
	(1, 2022),
	(1, 2023),
	(1, 2024),
	(1, 2025),
	(1, 2026),
	(1, 2027),
	(1, 2028),
	(1, 2029),
	(1, 2030),
	(1, 2031),
	(1, 2032),
	(1, 2033),
	(1, 2034),
	(1, 2035),
	(1, 2036),
	(1, 2037),
	(1, 2038),
	(1, 2039),
	(1, 2040),
	(1, 2041),
	(1, 2042),
	(1, 2043),
	(1, 2044),
	(1, 2045),
	(1, 2046),
	(1, 2047),
	(1, 2048),
	(1, 2049),
	(1, 2050),
	(1, 2051),
	(1, 2052),
	(1, 2053),
	(1, 2054),
	(1, 2055),
	(1, 2056),
	(1, 2057),
	(1, 2058),
	(1, 2059),
	(1, 2060),
	(1, 2061),
	(1, 2062),
	(1, 2063),
	(1, 2064),
	(1, 2065),
	(1, 2066),
	(1, 2067),
	(1, 2068),
	(1, 2069),
	(1, 2070),
	(1, 2071),
	(1, 2072),
	(1, 2073),
	(1, 2074),
	(1, 2075),
	(1, 2076),
	(1, 2077),
	(1, 2078),
	(1, 2079),
	(1, 2080),
	(1, 2081),
	(1, 2082),
	(1, 2083),
	(1, 2084),
	(1, 2085),
	(1, 2086),
	(1, 2087),
	(1, 2088),
	(1, 2089),
	(1, 2090),
	(1, 2091),
	(1, 2092),
	(1, 2093),
	(1, 3000),
	(1, 3001),
	(1, 3002),
	(1, 3003),
	(1, 3004),
	(1, 3005),
	(1, 3006),
	(1, 3007),
	(1, 3008),
	(1, 3009),
	(1, 3010),
	(1, 3011),
	(1, 3012),
	(1, 3018),
	(1, 3019),
	(1, 3020),
	(1, 3021),
	(1, 3022),
	(1, 3023),
	(1, 3024),
	(1, 3025),
	(1, 3026),
	(1, 3027),
	(1, 3028),
	(1, 3029),
	(1, 3031),
	(1, 3034),
	(1, 3035),
	(1, 3036),
	(1, 3037),
	(1, 3038),
	(1, 3058),
	(1, 3059),
	(1, 3060),
	(1, 3061),
	(1, 3067),
	(1, 3068),
	(1, 3069),
	(1, 3070),
	(1, 3071),
	(1, 3072),
	(1, 3073),
	(1, 3074),
	(1, 3075),
	(1, 3076),
	(1, 3077),
	(1, 3080),
	(1, 3081),
	(1, 3083),
	(1, 3084),
	(1, 3085),
	(1, 3086),
	(1, 3087),
	(1, 3088),
	(1, 3089),
	(1, 3090),
	(1, 3091),
	(1, 3092),
	(1, 3093),
	(1, 3094),
	(1, 3095),
	(1, 3096),
	(1, 3097),
	(1, 3098),
	(1, 3099),
	(1, 3100),
	(1, 3101),
	(1, 3107),
	(1, 3109),
	(1, 3110),
	(1, 3111),
	(1, 3112),
	(1, 3113),
	(1, 3114),
	(1, 3115),
	(1, 3116),
	(1, 3117),
	(1, 3118),
	(1, 3119),
	(1, 3120),
	(1, 3121),
	(1, 3122),
	(1, 3123),
	(1, 3124),
	(1, 3125),
	(1, 3126),
	(1, 3127),
	(1, 3128),
	(1, 3129),
	(1, 3130),
	(1, 3131),
	(1, 3132),
	(1, 3133),
	(1, 3134),
	(1, 3135),
	(1, 3136),
	(1, 3137),
	(1, 3138),
	(1, 3139),
	(1, 3140),
	(1, 3141),
	(1, 3142),
	(1, 3143),
	(1, 3146),
	(1, 3147),
	(1, 3148),
	(1, 3149),
	(1, 3150),
	(1, 3151),
	(1, 3152),
	(1, 3153),
	(1, 3154),
	(1, 3155),
	(1, 3160),
	(1, 3161),
	(1, 3162),
	(1, 3163),
	(1, 3164),
	(1, 3167),
	(1, 3168),
	(1, 3169),
	(1, 3170),
	(1, 3171),
	(1, 3172),
	(1, 3173),
	(1, 3174),
	(1, 3175),
	(1, 3176),
	(1, 3181),
	(1, 3182),
	(1, 3183),
	(1, 3184),
	(1, 3185),
	(1, 4001),
	(1, 4002),
	(1, 4003),
	(1, 4004),
	(1, 4005),
	(1, 5000),
	(1, 5001),
	(1, 5002),
	(1, 5003),
	(1, 5004),
	(1, 5005),
	(1, 5006),
	(1, 5007),
	(1, 5008),
	(1, 5009),
	(1, 5010),
	(1, 5011),
	(1, 5020),
	(1, 5021),
	(1, 5022),
	(1, 9001),
	(1, 9002),
	(1, 9003),
	(1, 9004),
	(1, 9005),
	(1, 9006),
	(1, 9007),
	(1, 9008),
	(1, 9009),
	(1, 9010),
	(1, 9011),
	(1, 9016),
	(1, 9017),
	(1, 9018),
	(1, 9019),
	(1, 9020),
	(1, 9021),
	(1, 9022),
	(1, 9023),
	(1, 9024),
	(1, 9025),
	(1, 9026),
	(1, 9027),
	(2, 100),
	(2, 107),
	(2, 1000),
	(2, 1006),
	(2, 1007),
	(2, 1008),
	(2, 1009),
	(2, 1010),
	(2, 1011),
	(2, 1012),
	(2, 1013),
	(2, 1014),
	(2, 1015),
	(2, 1016),
	(2, 1017),
	(2, 1018),
	(2, 1019),
	(2, 1020),
	(2, 1021),
	(2, 1022),
	(2, 1023),
	(2, 1024),
	(2, 1025),
	(2, 1026),
	(2, 1027),
	(2, 1028),
	(2, 1029),
	(2, 1030),
	(2, 1031),
	(2, 1032),
	(2, 1033),
	(2, 1034),
	(2, 1035),
	(2, 1039),
	(2, 1040),
	(2, 1041),
	(2, 1042),
	(2, 1043),
	(2, 1044),
	(2, 1045),
	(2, 1046),
	(2, 1047),
	(2, 1048),
	(2, 1049),
	(2, 1050),
	(2, 1051),
	(2, 1052),
	(2, 1053),
	(2, 1054),
	(2, 1055),
	(2, 1056),
	(2, 1057),
	(2, 1058),
	(2, 1059),
	(2, 1060),
	(2, 2000),
	(2, 2001),
	(2, 2002),
	(2, 2003),
	(2, 2004),
	(2, 2005),
	(2, 2006),
	(2, 2007),
	(2, 2008),
	(2, 2009),
	(2, 2010),
	(2, 2011),
	(2, 2012),
	(2, 2013),
	(2, 2014),
	(2, 2015),
	(2, 2016),
	(2, 2017),
	(2, 2018),
	(2, 2019),
	(2, 2020),
	(2, 2023),
	(2, 2024),
	(2, 2025),
	(2, 2026),
	(2, 2027),
	(2, 2029),
	(2, 2030),
	(2, 2031),
	(2, 2032),
	(2, 2033),
	(2, 2035),
	(2, 2036),
	(2, 2037),
	(2, 2038),
	(2, 2039),
	(2, 2040),
	(2, 2042),
	(2, 2043),
	(2, 2044),
	(2, 2045),
	(2, 2046),
	(2, 2047),
	(2, 2049),
	(2, 2051),
	(2, 2052),
	(2, 2053),
	(2, 2054),
	(2, 2055),
	(2, 2056),
	(2, 2058),
	(2, 2059),
	(2, 2060),
	(2, 2061),
	(2, 2062),
	(2, 2063),
	(2, 2064),
	(2, 2065),
	(2, 2066),
	(2, 2067),
	(2, 2068),
	(2, 2069),
	(2, 2070),
	(2, 2071),
	(2, 2072),
	(2, 2073),
	(2, 2074),
	(2, 2075),
	(2, 2076),
	(2, 2077),
	(2, 2078),
	(2, 2079),
	(2, 2080),
	(2, 2081),
	(2, 2082),
	(2, 2083),
	(2, 2084),
	(2, 2085),
	(2, 2086),
	(2, 2087),
	(2, 2088),
	(2, 2089),
	(2, 2090),
	(2, 2091),
	(2, 2092),
	(2, 2093),
	(2, 3004),
	(2, 3005),
	(2, 3006),
	(2, 3007),
	(2, 3008),
	(2, 3009),
	(2, 3010),
	(2, 3011),
	(2, 3012),
	(2, 3019),
	(2, 3020),
	(2, 3021),
	(2, 3022),
	(2, 3023),
	(2, 3024),
	(2, 3025),
	(2, 3026),
	(2, 3027),
	(2, 3029),
	(2, 3031),
	(2, 3035),
	(2, 3036),
	(2, 3037),
	(2, 3038),
	(2, 3058),
	(2, 3059),
	(2, 3060),
	(2, 3061),
	(2, 3068),
	(2, 3069),
	(2, 3070),
	(2, 3071),
	(2, 3073),
	(2, 3074),
	(2, 3075),
	(2, 3076),
	(2, 3077),
	(2, 3080),
	(2, 3081),
	(2, 3084),
	(2, 3085),
	(2, 3086),
	(2, 3087),
	(2, 3088),
	(2, 3089),
	(2, 3093),
	(2, 3094),
	(2, 3095),
	(2, 3100),
	(2, 3101),
	(2, 3107),
	(2, 3108),
	(2, 3109),
	(2, 3110),
	(2, 3114),
	(2, 3115),
	(2, 3116),
	(2, 3143),
	(2, 4011),
	(2, 4012),
	(2, 5000),
	(2, 5001),
	(2, 5002),
	(2, 5003),
	(2, 5004),
	(2, 5005),
	(2, 5006),
	(2, 5007),
	(2, 5008),
	(2, 5020),
	(2, 5021),
	(2, 5022),
	(2, 9001),
	(2, 9002),
	(2, 9003),
	(2, 9004),
	(2, 9007),
	(2, 9008),
	(2, 9009),
	(2, 9010),
	(2, 9011),
	(2, 9016),
	(2, 9017),
	(2, 9018),
	(2, 9019),
	(2, 9020),
	(2, 9021),
	(2, 9022),
	(2, 9023),
	(2, 9024),
	(2, 9025),
	(2, 9026),
	(2, 9027),
	(100, 100),
	(100, 103),
	(100, 104),
	(100, 107),
	(100, 1000),
	(100, 1016),
	(100, 1020),
	(100, 1035),
	(100, 2000),
	(100, 2001),
	(100, 2002),
	(100, 2003),
	(100, 2007),
	(100, 2008),
	(100, 2009),
	(100, 2010),
	(100, 2011),
	(100, 2012),
	(100, 2013),
	(100, 2014),
	(100, 2015),
	(100, 2016),
	(100, 2017),
	(100, 2059),
	(100, 2060),
	(100, 2061),
	(100, 2062),
	(100, 2065),
	(100, 2066),
	(100, 2067),
	(100, 2068),
	(100, 2069),
	(100, 2070),
	(100, 2072),
	(100, 2073),
	(100, 2074),
	(100, 2076),
	(100, 2077),
	(100, 2078),
	(100, 2087),
	(100, 2088),
	(100, 2089),
	(100, 2091),
	(100, 2093),
	(100, 3023),
	(100, 3024),
	(100, 3025),
	(100, 3026),
	(100, 3031),
	(100, 3034),
	(100, 3035),
	(100, 3058),
	(100, 3059),
	(100, 3060),
	(100, 3080),
	(100, 3081),
	(100, 3084),
	(100, 3085),
	(100, 3086),
	(100, 3088),
	(100, 3093),
	(100, 3094),
	(100, 3095),
	(100, 3100),
	(100, 3101),
	(100, 3107),
	(100, 3109),
	(100, 3110),
	(100, 3113),
	(100, 3114),
	(100, 3118),
	(100, 3119),
	(100, 3132),
	(100, 3133),
	(100, 3134),
	(100, 3143),
	(100, 5000),
	(100, 5001),
	(100, 5002),
	(100, 5003),
	(100, 5004),
	(100, 5005),
	(100, 5006),
	(100, 5007),
	(100, 5008),
	(100, 5009),
	(100, 5010),
	(100, 5011),
	(100, 5020),
	(100, 5021),
	(100, 5022),
	(100, 9001),
	(100, 9002),
	(100, 9003),
	(100, 9004),
	(100, 9005),
	(100, 9007),
	(100, 9008),
	(100, 9010),
	(100, 9011),
	(100, 9016),
	(100, 9017),
	(100, 9018),
	(100, 9019),
	(100, 9020),
	(100, 9021),
	(100, 9022),
	(100, 9023),
	(100, 9024),
	(100, 9025),
	(100, 9026);
/*!40000 ALTER TABLE `sys_role_menu` ENABLE KEYS */;

-- 导出  表 fuchenpro.sys_user 结构
DROP TABLE IF EXISTS `sys_user`;
CREATE TABLE IF NOT EXISTS `sys_user` (
  `user_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '用户ID',
  `dept_id` bigint(20) DEFAULT NULL COMMENT '部门ID',
  `user_name` varchar(30) NOT NULL COMMENT '用户账号',
  `nick_name` varchar(30) NOT NULL COMMENT '用户昵称',
  `user_type` varchar(2) DEFAULT '00' COMMENT '用户类型（00系统用户）',
  `email` varchar(50) DEFAULT '' COMMENT '用户邮箱',
  `phonenumber` varchar(11) DEFAULT '' COMMENT '手机号码',
  `sex` char(1) DEFAULT '0' COMMENT '用户性别（0男 1女 2未知）',
  `avatar` varchar(100) DEFAULT '' COMMENT '头像地址',
  `password` varchar(100) DEFAULT '' COMMENT '密码',
  `status` char(1) DEFAULT '0' COMMENT '账号状态（0正常 1停用）',
  `del_flag` char(1) DEFAULT '0' COMMENT '删除标志（0代表存在 2代表删除）',
  `login_ip` varchar(128) DEFAULT '' COMMENT '最后登录IP',
  `login_date` datetime DEFAULT NULL COMMENT '最后登录时间',
  `pwd_update_date` datetime DEFAULT NULL COMMENT '密码最后更新时间',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  PRIMARY KEY (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=118 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='用户信息表';

-- 正在导出表  fuchenpro.sys_user 的数据：~13 rows (大约)
DELETE FROM `sys_user`;
/*!40000 ALTER TABLE `sys_user` DISABLE KEYS */;
INSERT INTO `sys_user` (`user_id`, `dept_id`, `user_name`, `nick_name`, `user_type`, `email`, `phonenumber`, `sex`, `avatar`, `password`, `status`, `del_flag`, `login_ip`, `login_date`, `pwd_update_date`, `create_by`, `create_time`, `update_by`, `update_time`, `remark`) VALUES
	(1, 103, 'admin', '超级管理员', '00', 'ry@163.com', '15888888888', '1', 'https://mydream-1302682813.cos.ap-shanghai.myqcloud.com/avatar/a66467cde77a863b9a21bff37f912c67.png', '$2a$10$7JB720yubVSZvUI0rEqK/.VqGOZTH.ulu33dHOiBE8ByOhJIrdAu2', '0', '0', '127.0.0.1', '2026-12-31 17:25:03', '2026-04-25 01:10:45', 'admin', '2026-04-25 01:10:45', '', NULL, '管理员');
/*!40000 ALTER TABLE `sys_user` ENABLE KEYS */;

-- 导出  表 fuchenpro.sys_user_detail 结构
DROP TABLE IF EXISTS `sys_user_detail`;
CREATE TABLE IF NOT EXISTS `sys_user_detail` (
  `detail_id` bigint(20) NOT NULL AUTO_INCREMENT COMMENT '详情ID',
  `user_id` bigint(20) NOT NULL COMMENT '用户ID',
  `wechat` varchar(50) DEFAULT '' COMMENT '微信号',
  `birthday` date DEFAULT NULL COMMENT '生日',
  `id_card` varchar(18) DEFAULT '' COMMENT '身份证号',
  `address` varchar(200) DEFAULT '' COMMENT '住址',
  `welcome_slogan` varchar(50) DEFAULT NULL COMMENT '首页问候语',
  `hire_date` date DEFAULT NULL COMMENT '入职日期',
  `employment_status` char(1) DEFAULT '0' COMMENT '在职状态（0在职 1离职）',
  `resign_date` date DEFAULT NULL COMMENT '离职日期',
  `create_by` varchar(64) DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `update_by` varchar(64) DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `remark` varchar(500) DEFAULT NULL COMMENT '备注',
  PRIMARY KEY (`detail_id`),
  UNIQUE KEY `uk_user_id` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='员工详情表';

-- 正在导出表  fuchenpro.sys_user_detail 的数据：~4 rows (大约)
DELETE FROM `sys_user_detail`;
/*!40000 ALTER TABLE `sys_user_detail` DISABLE KEYS */;
INSERT INTO `sys_user_detail` (`detail_id`, `user_id`, `wechat`, `birthday`, `id_card`, `address`, `welcome_slogan`, `hire_date`, `employment_status`, `resign_date`, `create_by`, `create_time`, `update_by`, `update_time`, `remark`) VALUES
	(2, 1, '', NULL, '', '', '永远相信美好的事情即将发生！', NULL, '0', NULL, '', '2026-05-24 22:33:34', '', NULL, NULL);
/*!40000 ALTER TABLE `sys_user_detail` ENABLE KEYS */;

-- 导出  表 fuchenpro.sys_user_post 结构
DROP TABLE IF EXISTS `sys_user_post`;
CREATE TABLE IF NOT EXISTS `sys_user_post` (
  `user_id` bigint(20) NOT NULL COMMENT '用户ID',
  `post_id` bigint(20) NOT NULL COMMENT '岗位ID',
  PRIMARY KEY (`user_id`,`post_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='用户与岗位关联表';

-- 正在导出表  fuchenpro.sys_user_post 的数据：~9 rows (大约)
DELETE FROM `sys_user_post`;
/*!40000 ALTER TABLE `sys_user_post` DISABLE KEYS */;
INSERT INTO `sys_user_post` (`user_id`, `post_id`) VALUES
	(1, 1);
/*!40000 ALTER TABLE `sys_user_post` ENABLE KEYS */;

-- 导出  表 fuchenpro.sys_user_role 结构
DROP TABLE IF EXISTS `sys_user_role`;
CREATE TABLE IF NOT EXISTS `sys_user_role` (
  `user_id` bigint(20) NOT NULL COMMENT '用户ID',
  `role_id` bigint(20) NOT NULL COMMENT '角色ID',
  PRIMARY KEY (`user_id`,`role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='用户和角色关联表';

-- 正在导出表  fuchenpro.sys_user_role 的数据：~11 rows (大约)
DELETE FROM `sys_user_role`;
/*!40000 ALTER TABLE `sys_user_role` DISABLE KEYS */;
INSERT INTO `sys_user_role` (`user_id`, `role_id`) VALUES
	(1, 1);
/*!40000 ALTER TABLE `sys_user_role` ENABLE KEYS */;

/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IF(@OLD_FOREIGN_KEY_CHECKS IS NULL, 1, @OLD_FOREIGN_KEY_CHECKS) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
