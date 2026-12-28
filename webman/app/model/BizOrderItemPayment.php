<?php

namespace app\model;

use support\Model;

/**
 * 订单明细付款方式拆分模型
 * 存储每个品项的多种付款方式（现金/耗卡/赠送）及对应金额
 * 欠款不记录在此表，通过 deal_amount - SUM(amount) 计算
 */
class BizOrderItemPayment extends Model
{
    protected $table = 'biz_order_item_payment';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = [
        'item_id', 'method', 'slot', 'amount', 'create_time'
    ];
}
