<?php

namespace app\model;

use support\Model;

/**
 * 订单退单记录模型，记录退单申请、双审流程与退款金额
 */
class BizOrderRefund extends Model
{
    protected $table = 'biz_order_refund';
    protected $primaryKey = 'refund_id';
    public $timestamps = false;

    protected $fillable = [
        'order_id',
        'received_amount', 'consumed_amount', 'calc_amount', 'refund_amount', 'refund_reason',
        'status', 'apply_by', 'apply_time',
        'enterprise_audit_by', 'enterprise_audit_time',
        'finance_audit_by', 'finance_audit_time',
        'create_time', 'update_time'
    ];

    // 关联退单换算明细
    public function items()
    {
        return $this->hasMany(BizOrderRefundItem::class, 'refund_id', 'refund_id');
    }
}
