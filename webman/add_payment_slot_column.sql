-- 付款子表耗卡槽位迁移（幂等：列已存在时跳过，可安全重跑）
-- 依据：耗卡多卡种付款改造（耗卡固定槽位1-3，导出按槽位拆三列）
-- biz_order_item_payment.slot：耗卡槽位(1-3)，仅 method=card 时有值；赠送/现金为 NULL

SET @exist := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'biz_order_item_payment' AND COLUMN_NAME = 'slot');
SET @sql := IF(@exist = 0,
  'ALTER TABLE `biz_order_item_payment` ADD COLUMN `slot` tinyint DEFAULT NULL COMMENT ''耗卡槽位(1-3)，仅method=card时有值'' AFTER `method`',
  'SELECT ''biz_order_item_payment.slot already exists''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 存量耗卡记录按明细出现顺序补槽位（幂等：只更新空值行；同一 item_id 内按 id 升序=录入顺序）
UPDATE `biz_order_item_payment` p
JOIN (
    SELECT `id`, `item_id`,
           ROW_NUMBER() OVER (PARTITION BY `item_id` ORDER BY `id`) AS rn
    FROM `biz_order_item_payment`
    WHERE `method` = 'card'
) t ON t.`id` = p.`id`
SET p.`slot` = t.`rn`
WHERE p.`method` = 'card' AND p.`slot` IS NULL AND t.`rn` <= 3;
