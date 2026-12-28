<?php

namespace app\model;

use support\Model;

/**
 * 订单方案-订单关联模型，记录订单方案来源的销售订单快照
 * uk_order_id 唯一键保证一个订单只能被一个订单方案选中
 */
class BizPlanOrder extends Model
{
    protected $table = 'biz_plan_order';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = [
        'plan_id', 'plan_no', 'order_id', 'order_no',
        'customer_id', 'customer_name', 'store_id', 'store_name',
        'package_name', 'order_amount', 'paid_amount', 'owed_amount',
        'order_status_snapshot', 'create_time'
    ];

    // 关联所属方案
    public function plan()
    {
        return $this->belongsTo(BizPlan::class, 'plan_id', 'plan_id');
    }

    // 关联销售订单
    public function order()
    {
        return $this->belongsTo(BizSalesOrder::class, 'order_id', 'order_id');
    }
}
