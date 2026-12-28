<?php

namespace app\service\import;

use app\service\BizCardItemService;

/**
 * 卡项数据导入处理器
 *
 * 默认单次价在 建议成交价+默认次数 齐全时由 BizCardItemService::insertCardItem 自动换算
 * （与卡项管理页面新增一致），仅填默认单次价时按填写值入库。
 */
class CardItemImportHandler implements ImportHandlerInterface
{
    public function save(array $row, array $refs, array $ctx): void
    {
        (new BizCardItemService())->insertCardItem([
            'card_item_code' => $row['card_item_code'],
            'card_item_name' => $row['card_item_name'],
            // category 为 NOT NULL 列，留空时取库默认类别 '1'
            'category' => $row['category'] ?: '1',
            'default_quantity' => $row['default_quantity'] === '' ? 0 : intval($row['default_quantity']),
            'suggested_price' => $row['suggested_price'] === '' ? 0 : round(floatval($row['suggested_price']), 2),
            'default_unit_price' => $row['default_unit_price'] === '' ? 0 : round(floatval($row['default_unit_price']), 2),
            'status' => $row['status'] ?: '0',
            'remark' => $row['remark'] ?: null,
            'create_by' => $ctx['oper_name'] ?? '',
        ]);
    }
}
