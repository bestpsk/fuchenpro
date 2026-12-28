-- 方案管理与备货出库物流发货 改造数据库迁移
-- 1. 企业收货地址池表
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='企业收货地址池';

-- 2. 出库单记录来源收货地址（收货人/电话/地址复用现有 contact_person/contact_phone/shipping_address 列）
ALTER TABLE `biz_stock_out`
  ADD COLUMN `address_id` bigint(20) DEFAULT NULL COMMENT '收货地址ID(来源地址池，可空)' AFTER `shipping_address`;

-- 3. 菜单权限：业务管理下新增"收货地址"菜单 + 方案"关闭审核"按钮
INSERT INTO `sys_menu` (`menu_id`, `menu_name`, `parent_id`, `order_num`, `path`, `component`, `query`, `route_name`, `is_frame`, `is_cache`, `menu_type`, `visible`, `status`, `client_type`, `perms`, `icon`, `create_by`, `create_time`, `remark`)
VALUES
  (5012, '收货地址', 2000, 10, 'address', 'business/address/index', '', '', 1, 0, 'C', '0', '0', 'all', 'business:address:list', '#', 'admin', NOW(), '企业收货地址池'),
  (5013, '地址查询', 5012, 1, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'business:address:query', '#', 'admin', NOW(), ''),
  (5014, '地址新增', 5012, 2, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'business:address:add', '#', 'admin', NOW(), ''),
  (5015, '地址修改', 5012, 3, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'business:address:edit', '#', 'admin', NOW(), ''),
  (5016, '地址删除', 5012, 4, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'business:address:remove', '#', 'admin', NOW(), ''),
  (5017, '关闭审核', 2076, 7, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'business:plan:closeAudit', '#', 'admin', NOW(), '财务关闭审核，方案回已驳回可修改'),
  (5018, '额度调整', 2076, 8, '', '', '', '', 1, 0, 'F', '0', '0', 'all', 'business:plan:adjustAmount', '#', 'admin', NOW(), '手工调整剩余金额（需填写调整原因）');

-- 4. AppV3 工作台菜单：业务管理-收货地址
INSERT INTO `app_menu_config` (`group_name`, `group_key`, `group_sort`, `title`, `icon`, `path`, `perms`, `icon_color`, `bg_color`, `sort_order`, `visible`, `status`, `create_by`, `create_time`, `remark`)
VALUES ('业务管理', 'business', 2, '收货地址', 'map', '/pages/business/address/index', 'business:address:list', '#fff', '#FF6B35', 10, 1, '0', 'admin', NOW(), '企业收货地址池（物流发货用）');

-- 5. 数据修正：订单方案预出货展开漏除卡项总次数(biz_card_item.default_quantity)导致数量/金额放大（PL20261223003，未备货/出货）
UPDATE `biz_plan_item` SET `quantity` = 40, `amount` = 10320.00, `remaining_quantity` = 40 WHERE `item_id` = 25;
UPDATE `biz_plan_item` SET `quantity` = 40, `amount` = 27200.00, `remaining_quantity` = 40 WHERE `item_id` = 26;
UPDATE `biz_plan_item` SET `quantity` = 40, `amount` = 23200.00, `remaining_quantity` = 40 WHERE `item_id` = 27;
UPDATE `biz_plan` SET `gift_amount` = 60720.00, `remaining_amount` = 60720.00 WHERE `plan_id` = 18;
