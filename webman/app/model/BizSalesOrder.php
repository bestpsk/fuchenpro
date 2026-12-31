<?php

namespace app\model;

use support\Model;

/**
 * 销售订单模型，记录客户订单金额、审核状态及关联套餐
 */
class BizSalesOrder extends Model
{
    protected $table = 'biz_sales_order';
    protected $primaryKey = 'order_id';
    public $timestamps = false;

    protected $fillable = [
        'order_no', 'customer_id', 'customer_name', 'enterprise_id', 'enterprise_name',
        'store_id', 'store_name', 'store_dealer', 'plan_id', 'salesperson_ids', 'salesperson_names', 'manager_ids', 'manager_names',
        'dept_id', 'dept_name',
        'deal_amount', 'paid_amount', 'owed_amount', 'order_status', 'source_type', 'package_name',
        'enterprise_audit_status', 'finance_audit_status',
        'enterprise_audit_by', 'enterprise_audit_time', 'finance_audit_by', 'finance_audit_time',
        'creator_user_id', 'creator_user_name', 'customer_feedback', 'remark',
        'refund_status', 'refund_amount',
        'based_return_id',
        'plan_selectable',
        'create_by', 'create_time', 'update_by', 'update_time'
    ];

    // 关联订单下的所有产品明细
    public function items()
    {
        return $this->hasMany(BizOrderItem::class, 'order_id', 'order_id');
    }

    public static function getExcelFields(): array
    {
        return [
            'order_no' => ['name' => '订单编号', 'sort' => 1],
            'source_type' => ['name' => '类别', 'readConverterExp' => '0=开单,1=操作,2=还款,3=手动', 'sort' => 2],
            'customer_name' => ['name' => '客户姓名', 'sort' => 3],
            'enterprise_name' => ['name' => '企业名称', 'sort' => 4],
            'store_name' => ['name' => '门店名称', 'sort' => 5],
            'dept_name' => ['name' => '所属部门', 'sort' => 6],
            'salesperson_names' => ['name' => '销售人', 'sort' => 7],
            'manager_names' => ['name' => '管理人', 'sort' => 8],
            'store_dealer' => ['name' => '门店成交人', 'sort' => 9],
            'package_name' => ['name' => '套餐名称', 'sort' => 10],
            'deal_amount' => ['name' => '成交金额', 'cellType' => 'numeric', 'sort' => 11],
            'paid_amount' => ['name' => '实付金额', 'cellType' => 'numeric', 'sort' => 12],
            'owed_amount' => ['name' => '欠款金额', 'cellType' => 'numeric', 'sort' => 13],
            'order_status' => ['name' => '订单状态', 'readConverterExp' => '0=待确认,1=企业已审,2=财务已审,4=已取消,5=已退款', 'sort' => 14],
            'enterprise_audit_status' => ['name' => '企业审核', 'readConverterExp' => '0=待审核,1=已审核,2=已驳回', 'sort' => 15],
            'finance_audit_status' => ['name' => '财务审核', 'readConverterExp' => '0=待审核,1=已审核,2=已驳回', 'sort' => 16],
            'refund_status' => ['name' => '退单状态', 'readConverterExp' => '0=无,1=申请中,2=企业已审,3=已生效', 'sort' => 17],
            'refund_amount' => ['name' => '退款金额', 'cellType' => 'numeric', 'sort' => 18],
            'creator_user_name' => ['name' => '开单员工', 'sort' => 19],
            'create_time' => ['name' => '创建时间', 'dateFormat' => 'Y-m-d H:i:s', 'sort' => 20],
        ];
    }
}
