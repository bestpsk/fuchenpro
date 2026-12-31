<?php

namespace app\model;

use support\Model;

/**
 * 订单退单换算明细模型，快照申请时的品项购买/消耗情况作为退款换算依据
 */
class BizOrderRefundItem extends Model
{
    protected $table = 'biz_order_refund_item';
    protected $primaryKey = 'refund_item_id';
    public $timestamps = false;

    protected $fillable = [
        'refund_id', 'order_item_id', 'card_item_id', 'product_name',
        'unit_price', 'quantity', 'used_quantity', 'consumed_amount',
        'refund_quantity', 'refund_amount',
    ];
}
