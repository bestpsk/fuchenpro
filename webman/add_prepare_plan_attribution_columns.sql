-- 备货/方案/出库归属字段迁移（幂等：列已存在时跳过，回填带字段级 IFNULL 只补空值，可安全重跑）
-- 依据：.trae/documents/订单导出部门列与业务链完整性优化规划.md 里程碑2
-- 归属口径：跟随关联开单订单（多订单归属不一致时回退创建人兜底：部门=创建人所属部门、销售人=创建人本人）

-- ============ biz_stock_prepare：补归属六字段 ============
SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_prepare' AND COLUMN_NAME = 'dept_id');
SET @sql := IF(@exist = 0, 'ALTER TABLE `biz_stock_prepare` ADD COLUMN `dept_id` bigint(20) DEFAULT NULL COMMENT ''所属部门ID''', 'SELECT ''biz_stock_prepare.dept_id already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_prepare' AND COLUMN_NAME = 'dept_name');
SET @sql := IF(@exist = 0, 'ALTER TABLE `biz_stock_prepare` ADD COLUMN `dept_name` varchar(64) DEFAULT NULL COMMENT ''所属部门名称''', 'SELECT ''biz_stock_prepare.dept_name already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_prepare' AND COLUMN_NAME = 'salesperson_ids');
SET @sql := IF(@exist = 0, 'ALTER TABLE `biz_stock_prepare` ADD COLUMN `salesperson_ids` varchar(500) DEFAULT NULL COMMENT ''销售人IDs(逗号分隔)''', 'SELECT ''biz_stock_prepare.salesperson_ids already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_prepare' AND COLUMN_NAME = 'salesperson_names');
SET @sql := IF(@exist = 0, 'ALTER TABLE `biz_stock_prepare` ADD COLUMN `salesperson_names` varchar(500) DEFAULT NULL COMMENT ''销售人姓名(逗号分隔)''', 'SELECT ''biz_stock_prepare.salesperson_names already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_prepare' AND COLUMN_NAME = 'manager_ids');
SET @sql := IF(@exist = 0, 'ALTER TABLE `biz_stock_prepare` ADD COLUMN `manager_ids` varchar(500) DEFAULT NULL COMMENT ''管理人IDs(逗号分隔)''', 'SELECT ''biz_stock_prepare.manager_ids already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_prepare' AND COLUMN_NAME = 'manager_names');
SET @sql := IF(@exist = 0, 'ALTER TABLE `biz_stock_prepare` ADD COLUMN `manager_names` varchar(500) DEFAULT NULL COMMENT ''管理人姓名(逗号分隔)''', 'SELECT ''biz_stock_prepare.manager_names already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============ biz_plan：补归属六字段 ============
SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_plan' AND COLUMN_NAME = 'dept_id');
SET @sql := IF(@exist = 0, 'ALTER TABLE `biz_plan` ADD COLUMN `dept_id` bigint(20) DEFAULT NULL COMMENT ''所属部门ID''', 'SELECT ''biz_plan.dept_id already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_plan' AND COLUMN_NAME = 'dept_name');
SET @sql := IF(@exist = 0, 'ALTER TABLE `biz_plan` ADD COLUMN `dept_name` varchar(64) DEFAULT NULL COMMENT ''所属部门名称''', 'SELECT ''biz_plan.dept_name already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_plan' AND COLUMN_NAME = 'salesperson_ids');
SET @sql := IF(@exist = 0, 'ALTER TABLE `biz_plan` ADD COLUMN `salesperson_ids` varchar(500) DEFAULT NULL COMMENT ''销售人IDs(逗号分隔)''', 'SELECT ''biz_plan.salesperson_ids already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_plan' AND COLUMN_NAME = 'salesperson_names');
SET @sql := IF(@exist = 0, 'ALTER TABLE `biz_plan` ADD COLUMN `salesperson_names` varchar(500) DEFAULT NULL COMMENT ''销售人姓名(逗号分隔)''', 'SELECT ''biz_plan.salesperson_names already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_plan' AND COLUMN_NAME = 'manager_ids');
SET @sql := IF(@exist = 0, 'ALTER TABLE `biz_plan` ADD COLUMN `manager_ids` varchar(500) DEFAULT NULL COMMENT ''管理人IDs(逗号分隔)''', 'SELECT ''biz_plan.manager_ids already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_plan' AND COLUMN_NAME = 'manager_names');
SET @sql := IF(@exist = 0, 'ALTER TABLE `biz_plan` ADD COLUMN `manager_names` varchar(500) DEFAULT NULL COMMENT ''管理人姓名(逗号分隔)''', 'SELECT ''biz_plan.manager_names already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============ biz_stock_out：补归属六字段 ============
SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_out' AND COLUMN_NAME = 'dept_id');
SET @sql := IF(@exist = 0, 'ALTER TABLE `biz_stock_out` ADD COLUMN `dept_id` bigint(20) DEFAULT NULL COMMENT ''所属部门ID''', 'SELECT ''biz_stock_out.dept_id already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_out' AND COLUMN_NAME = 'dept_name');
SET @sql := IF(@exist = 0, 'ALTER TABLE `biz_stock_out` ADD COLUMN `dept_name` varchar(64) DEFAULT NULL COMMENT ''所属部门名称''', 'SELECT ''biz_stock_out.dept_name already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_out' AND COLUMN_NAME = 'salesperson_ids');
SET @sql := IF(@exist = 0, 'ALTER TABLE `biz_stock_out` ADD COLUMN `salesperson_ids` varchar(500) DEFAULT NULL COMMENT ''销售人IDs(逗号分隔)''', 'SELECT ''biz_stock_out.salesperson_ids already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_out' AND COLUMN_NAME = 'salesperson_names');
SET @sql := IF(@exist = 0, 'ALTER TABLE `biz_stock_out` ADD COLUMN `salesperson_names` varchar(500) DEFAULT NULL COMMENT ''销售人姓名(逗号分隔)''', 'SELECT ''biz_stock_out.salesperson_names already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_out' AND COLUMN_NAME = 'manager_ids');
SET @sql := IF(@exist = 0, 'ALTER TABLE `biz_stock_out` ADD COLUMN `manager_ids` varchar(500) DEFAULT NULL COMMENT ''管理人IDs(逗号分隔)''', 'SELECT ''biz_stock_out.manager_ids already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_stock_out' AND COLUMN_NAME = 'manager_names');
SET @sql := IF(@exist = 0, 'ALTER TABLE `biz_stock_out` ADD COLUMN `manager_names` varchar(500) DEFAULT NULL COMMENT ''管理人姓名(逗号分隔)''', 'SELECT ''biz_stock_out.manager_names already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============ 存量回填 ============
-- 1) biz_stock_prepare：归属跟随关联开单订单（仅关联订单归属完全一致时带入，字段级 IFNULL 只补空值）
UPDATE `biz_stock_prepare` p
JOIN (
    SELECT spo.`prepare_id`,
           MAX(o.`dept_id`) AS dept_id,
           MAX(o.`dept_name`) AS dept_name,
           MAX(o.`salesperson_ids`) AS salesperson_ids,
           MAX(o.`salesperson_names`) AS salesperson_names,
           MAX(o.`manager_ids`) AS manager_ids,
           MAX(o.`manager_names`) AS manager_names,
           COUNT(DISTINCT CONCAT_WS('|', IFNULL(o.`dept_id`, 0), IFNULL(o.`dept_name`, ''), IFNULL(o.`salesperson_ids`, ''), IFNULL(o.`salesperson_names`, ''), IFNULL(o.`manager_ids`, ''), IFNULL(o.`manager_names`, ''))) AS attr_kinds
    FROM `biz_stock_prepare_order` spo
    JOIN `biz_sales_order` o ON o.`order_id` = spo.`order_id`
    GROUP BY spo.`prepare_id`
    HAVING attr_kinds = 1
) a ON a.`prepare_id` = p.`prepare_id`
SET p.`dept_id` = IFNULL(p.`dept_id`, a.`dept_id`),
    p.`dept_name` = IFNULL(p.`dept_name`, a.`dept_name`),
    p.`salesperson_ids` = IFNULL(p.`salesperson_ids`, a.`salesperson_ids`),
    p.`salesperson_names` = IFNULL(p.`salesperson_names`, a.`salesperson_names`),
    p.`manager_ids` = IFNULL(p.`manager_ids`, a.`manager_ids`),
    p.`manager_names` = IFNULL(p.`manager_names`, a.`manager_names`)
WHERE p.`dept_id` IS NULL OR p.`salesperson_ids` IS NULL;

-- 2) biz_stock_prepare：创建人兜底（订单归属不一致/无关联订单时：部门=创建人所属部门、销售人=创建人本人）
UPDATE `biz_stock_prepare` p
JOIN `sys_user` u ON u.`user_id` = p.`creator_user_id`
LEFT JOIN `sys_dept` d ON d.`dept_id` = u.`dept_id`
SET p.`dept_id` = IFNULL(p.`dept_id`, IFNULL(u.`dept_id`, 0)),
    p.`dept_name` = IFNULL(p.`dept_name`, IFNULL(d.`dept_name`, '未知部门')),
    p.`salesperson_ids` = IFNULL(p.`salesperson_ids`, CAST(u.`user_id` AS CHAR)),
    p.`salesperson_names` = IFNULL(p.`salesperson_names`, IFNULL(NULLIF(u.`nick_name`, ''), u.`user_name`))
WHERE (p.`dept_id` IS NULL OR p.`salesperson_ids` IS NULL)
  AND p.`creator_user_id` IS NOT NULL AND p.`creator_user_id` > 0;

-- 3) biz_plan：订单方案（plan_type=2）归属跟随关联订单（仅关联订单归属完全一致时带入）
UPDATE `biz_plan` pl
JOIN (
    SELECT po.`plan_id`,
           MAX(o.`dept_id`) AS dept_id,
           MAX(o.`dept_name`) AS dept_name,
           MAX(o.`salesperson_ids`) AS salesperson_ids,
           MAX(o.`salesperson_names`) AS salesperson_names,
           MAX(o.`manager_ids`) AS manager_ids,
           MAX(o.`manager_names`) AS manager_names,
           COUNT(DISTINCT CONCAT_WS('|', IFNULL(o.`dept_id`, 0), IFNULL(o.`dept_name`, ''), IFNULL(o.`salesperson_ids`, ''), IFNULL(o.`salesperson_names`, ''), IFNULL(o.`manager_ids`, ''), IFNULL(o.`manager_names`, ''))) AS attr_kinds
    FROM `biz_plan_order` po
    JOIN `biz_sales_order` o ON o.`order_id` = po.`order_id`
    GROUP BY po.`plan_id`
    HAVING attr_kinds = 1
) a ON a.`plan_id` = pl.`plan_id`
SET pl.`dept_id` = IFNULL(pl.`dept_id`, a.`dept_id`),
    pl.`dept_name` = IFNULL(pl.`dept_name`, a.`dept_name`),
    pl.`salesperson_ids` = IFNULL(pl.`salesperson_ids`, a.`salesperson_ids`),
    pl.`salesperson_names` = IFNULL(pl.`salesperson_names`, a.`salesperson_names`),
    pl.`manager_ids` = IFNULL(pl.`manager_ids`, a.`manager_ids`),
    pl.`manager_names` = IFNULL(pl.`manager_names`, a.`manager_names`)
WHERE pl.`dept_id` IS NULL OR pl.`salesperson_ids` IS NULL;

-- 4) biz_plan：创建人兜底（预付方案/归属不一致的订单方案）
UPDATE `biz_plan` pl
JOIN `sys_user` u ON u.`user_name` = pl.`create_by`
LEFT JOIN `sys_dept` d ON d.`dept_id` = u.`dept_id`
SET pl.`dept_id` = IFNULL(pl.`dept_id`, IFNULL(u.`dept_id`, 0)),
    pl.`dept_name` = IFNULL(pl.`dept_name`, IFNULL(d.`dept_name`, '未知部门')),
    pl.`salesperson_ids` = IFNULL(pl.`salesperson_ids`, CAST(u.`user_id` AS CHAR)),
    pl.`salesperson_names` = IFNULL(pl.`salesperson_names`, IFNULL(NULLIF(u.`nick_name`, ''), u.`user_name`))
WHERE pl.`dept_id` IS NULL OR pl.`salesperson_ids` IS NULL;

-- 5) biz_stock_out：归属跟随备货单（备货单归属已按订单口径回填）
UPDATE `biz_stock_out` so
JOIN `biz_stock_prepare` p ON p.`prepare_id` = so.`prepare_id`
SET so.`dept_id` = IFNULL(so.`dept_id`, p.`dept_id`),
    so.`dept_name` = IFNULL(so.`dept_name`, p.`dept_name`),
    so.`salesperson_ids` = IFNULL(so.`salesperson_ids`, p.`salesperson_ids`),
    so.`salesperson_names` = IFNULL(so.`salesperson_names`, p.`salesperson_names`),
    so.`manager_ids` = IFNULL(so.`manager_ids`, p.`manager_ids`),
    so.`manager_names` = IFNULL(so.`manager_names`, p.`manager_names`)
WHERE so.`dept_id` IS NULL OR so.`salesperson_ids` IS NULL;

-- 6) biz_stock_out：创建人兜底（无备货来源的手工出库：按出库员工）
UPDATE `biz_stock_out` so
JOIN `sys_user` u ON u.`user_id` = so.`responsible_id`
LEFT JOIN `sys_dept` d ON d.`dept_id` = u.`dept_id`
SET so.`dept_id` = IFNULL(so.`dept_id`, IFNULL(u.`dept_id`, 0)),
    so.`dept_name` = IFNULL(so.`dept_name`, IFNULL(d.`dept_name`, '未知部门')),
    so.`salesperson_ids` = IFNULL(so.`salesperson_ids`, CAST(u.`user_id` AS CHAR)),
    so.`salesperson_names` = IFNULL(so.`salesperson_names`, IFNULL(NULLIF(u.`nick_name`, ''), u.`user_name`))
WHERE (so.`dept_id` IS NULL OR so.`salesperson_ids` IS NULL)
  AND so.`responsible_id` IS NOT NULL AND so.`responsible_id` > 0;

-- 7) 兜底收尾：仍无部门的行标记未知部门（与既有归属迁移口径一致）
UPDATE `biz_stock_prepare` SET `dept_id` = 0, `dept_name` = '未知部门' WHERE `dept_id` IS NULL;
UPDATE `biz_plan` SET `dept_id` = 0, `dept_name` = '未知部门' WHERE `dept_id` IS NULL;
UPDATE `biz_stock_out` SET `dept_id` = 0, `dept_name` = '未知部门' WHERE `dept_id` IS NULL;
