<?php

namespace app\model;

use support\Model;

/**
 * 方案额度变动流水模型（铁律2：所有变动走流水，剩余靠汇总）
 * change_type：1=发货消耗 2=操作消耗 3=出库回滚 4=操作回滚 5=退款回收 6=手工调整 7=剩余额度处理
 * amount：正=消耗/回收（剩余减少），负=回滚/返还（剩余增加）
 */
class BizPlanLedger extends Model
{
    protected $table = 'biz_plan_ledger';
    protected $primaryKey = 'ledger_id';
    public $timestamps = false;

    protected $fillable = [
        'plan_id', 'plan_no', 'change_type', 'amount',
        'related_type', 'related_id', 'before_amount', 'after_amount',
        'remark', 'create_by', 'create_time',
    ];
}
