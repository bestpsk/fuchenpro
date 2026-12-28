<?php

namespace app\model;

use support\Model;

/**
 * 企业收货地址池模型，维护企业物流发货的收货人/电话/地址
 */
class BizEnterpriseAddress extends Model
{
    protected $table = 'biz_enterprise_address';
    protected $primaryKey = 'address_id';
    public $timestamps = false;

    protected $fillable = [
        'enterprise_id', 'receiver_name', 'receiver_phone', 'receiver_address',
        'is_default', 'status', 'remark', 'create_by', 'create_time', 'update_by', 'update_time'
    ];
}
