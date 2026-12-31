<?php

namespace app\service;

use app\model\BizPlan;
use app\model\BizPlanItem;
use app\model\BizPlanLedger;
use app\model\BizPlanOrder;
use app\model\BizSalesOrder;
use app\model\BizStockOut;
use app\model\BizStockOutItem;
use app\model\BizEnterprise;
use app\model\BizOrderItem;
use app\model\BizCardItem;
use app\model\BizCardItemProduct;
use app\model\BizProduct;
use app\model\SysUser;
use app\service\DataScopeService;
use app\service\PermissionService;
use app\common\AttributionDefaults;
use support\Db;

/**
 * 方案服务层，处理方案的增删改查、审核流程、金额管理和出货关联
 */
class BizPlanService
{
    public function selectEnterpriseList($params = [])
    {
        $query = BizEnterprise::where('status', '0');

        if (!empty($params['enterprise_name'])) {
            $query->where('enterprise_name', 'like', '%' . $params['enterprise_name'] . '%');
        }

        $pageNum = intval($params['page_num'] ?? 1);
        $pageSize = intval($params['page_size'] ?? 10);
        return $query->orderBy('enterprise_id', 'desc')->paginate($pageSize, ['*'], 'page', $pageNum);
    }

    // 按条件分页查询方案列表，含企业名称和发货进度

    public function selectPlanList($params = [])
    {
        $query = BizPlan::with(['enterprise']);

        if (!empty($params['enterprise_id'])) {
            $query->where('enterprise_id', $params['enterprise_id']);
        }
        // 企业多选过滤（列表勾选企业/导出勾选企业对账），支持数组或逗号分隔字符串
        if (!empty($params['enterprise_ids'])) {
            $ids = is_array($params['enterprise_ids']) ? $params['enterprise_ids'] : explode(',', $params['enterprise_ids']);
            $ids = array_filter(array_map('intval', $ids));
            if (!empty($ids)) {
                $query->whereIn('enterprise_id', $ids);
            }
        }
        // 勾选导出：仅导出所选方案，支持数组或逗号分隔字符串
        if (!empty($params['plan_ids'])) {
            $ids = is_array($params['plan_ids']) ? $params['plan_ids'] : explode(',', $params['plan_ids']);
            $ids = array_filter(array_map('intval', $ids));
            if (!empty($ids)) {
                $query->whereIn('plan_id', $ids);
            }
        }
        if (!empty($params['enterprise_name'])) {
            $query->whereHas('enterprise', function ($q) use ($params) {
                $q->where('enterprise_name', 'like', '%' . $params['enterprise_name'] . '%');
            });
        }
        if (!empty($params['plan_name'])) {
            $query->where('plan_name', 'like', '%' . $params['plan_name'] . '%');
        }
        if (!empty($params['keyword'])) {
            $kw = $params['keyword'];
            $query->where(function ($q) use ($kw) {
                $q->where('plan_name', 'like', '%' . $kw . '%')
                  ->orWhereHas('enterprise', function ($eq) use ($kw) {
                      $eq->where('enterprise_name', 'like', '%' . $kw . '%');
                  });
            });
        }
        if (isset($params['audit_status']) && $params['audit_status'] !== '') {
            $query->where('audit_status', $params['audit_status']);
        }
        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }

        // 方案数据权限：按角色数据范围过滤（创建人/销售人/管理人命中可见用户），
        // 生成方案相关订单的销售人、管理人与企业服务人即使没有数据权限也始终可见（可对企业出货）
        if (!empty($params['login_user'])) {
            $this->applyPlanVisibilityScope($query, $params['login_user']);
        }

        $pageNum = intval($params['page_num'] ?? 1);
        $pageSize = intval($params['page_size'] ?? 10);

        // 方案审核场景：按审核状态优先级排序（待审核→已驳回→已审核→已完成→草稿）
        if (!empty($params['audit_priority_sort'])) {
            $query->orderByRaw("CASE audit_status
                WHEN '1' THEN 0
                WHEN '4' THEN 1
                WHEN '2' THEN 2
                WHEN '3' THEN 3
                WHEN '0' THEN 4
                ELSE 5 END");
        }
        $result = $query->orderBy('plan_id', 'desc')->paginate($pageSize, ['*'], 'page', $pageNum);
        
        foreach ($result as $plan) {
            $plan->enterprise_name = $plan->enterprise ? $plan->enterprise->enterprise_name : null;
            $this->fillPrepaidFields($plan);
        }
        // 出货权限标记（前端出货按钮显隐）：有出货权限，或为方案相关人
        $this->fillShipFlags($result->items(), $params['login_user'] ?? null);

        return $result;
    }

    /**
     * 方案可见范围过滤（方案数据权限）：
     * 1. 数据权限：方案归属（创建人/销售人/管理人）命中登录人的可见用户范围
     * 2. 放行人群（即使没有数据权限也可见）：生成方案相关订单的销售人、管理人；方案所属企业的服务人；方案归属销售人、管理人
     */
    private function applyPlanVisibilityScope($query, $loginUser)
    {
        if ($loginUser->isAdmin()) {
            return;
        }
        $uid = intval($loginUser->userId);
        $visibleUserIds = array_map('intval', DataScopeService::getVisibleUserIds($loginUser));
        if (empty($visibleUserIds)) {
            $visibleUserIds = [$uid];
        }
        $visibleUserNames = SysUser::whereIn('user_id', $visibleUserIds)->pluck('user_name')->all();
        $pattern = ',(' . implode('|', $visibleUserIds) . '),';

        $query->where(function ($q) use ($uid, $pattern, $visibleUserNames) {
            // 数据权限：创建人/销售人/管理人命中可见用户
            $q->where(function ($q2) use ($pattern, $visibleUserNames) {
                if (!empty($visibleUserNames)) {
                    $q2->whereIn('create_by', $visibleUserNames);
                }
                foreach (['salesperson_ids', 'manager_ids'] as $field) {
                    $q2->orWhereRaw("CONCAT(',', IFNULL($field, ''), ',') REGEXP ?", [$pattern]);
                }
            });
            // 放行①：生成方案相关订单（操作订单 plan_id 挂方案）的销售人、管理人
            $q->orWhereExists(function ($sub) use ($uid) {
                $sub->select(Db::raw(1))->from('biz_sales_order')
                    ->whereColumn('biz_sales_order.plan_id', 'biz_plan.plan_id')
                    ->where(function ($s) use ($uid) {
                        $s->whereRaw('FIND_IN_SET(?, biz_sales_order.salesperson_ids)', [$uid])
                          ->orWhereRaw('FIND_IN_SET(?, biz_sales_order.manager_ids)', [$uid]);
                    });
            });
            // 放行①：订单方案关联订单（biz_plan_order）的销售人、管理人
            $q->orWhereExists(function ($sub) use ($uid) {
                $sub->select(Db::raw(1))->from('biz_plan_order')
                    ->join('biz_sales_order', 'biz_sales_order.order_id', '=', 'biz_plan_order.order_id')
                    ->whereColumn('biz_plan_order.plan_id', 'biz_plan.plan_id')
                    ->where(function ($s) use ($uid) {
                        $s->whereRaw('FIND_IN_SET(?, biz_sales_order.salesperson_ids)', [$uid])
                          ->orWhereRaw('FIND_IN_SET(?, biz_sales_order.manager_ids)', [$uid]);
                    });
            });
            // 放行②：方案所属企业的服务人
            $q->orWhereExists(function ($sub) use ($uid) {
                $sub->select(Db::raw(1))->from('biz_enterprise')
                    ->whereColumn('biz_enterprise.enterprise_id', 'biz_plan.enterprise_id')
                    ->whereRaw('FIND_IN_SET(?, biz_enterprise.server_user_id)', [$uid]);
            });
            // 放行③：方案归属销售人、管理人（预付方案等无关联订单场景的归属兜底）
            foreach (['salesperson_ids', 'manager_ids'] as $field) {
                $q->orWhereRaw("FIND_IN_SET(?, $field)", [$uid]);
            }
        });
    }

    /**
     * 批量计算方案出货权限标记 can_ship：
     * 有出货权限（wms:stockOut:add）或为方案相关人（生成方案相关订单的销售人/管理人、企业服务人、方案归属销售人/管理人）即可对企业出货
     */
    private function fillShipFlags($plans, $loginUser)
    {
        if (empty($loginUser) || empty($plans)) {
            return;
        }
        if (!PermissionService::lacksPermi($loginUser, 'wms:stockOut:add')) {
            foreach ($plans as $plan) {
                $plan->can_ship = true;
            }
            return;
        }
        $uid = intval($loginUser->userId);
        $planIds = [];
        $enterpriseIds = [];
        foreach ($plans as $plan) {
            $planIds[] = intval($plan->plan_id);
            if (!empty($plan->enterprise_id)) {
                $enterpriseIds[] = intval($plan->enterprise_id);
            }
        }
        $participant = function ($q) use ($uid) {
            $q->whereRaw('FIND_IN_SET(?, salesperson_ids)', [$uid])
              ->orWhereRaw('FIND_IN_SET(?, manager_ids)', [$uid]);
        };
        // 生成方案相关订单的销售人、管理人（操作订单 plan_id 挂方案 + 订单方案关联订单）
        $relatedPlanIds = BizSalesOrder::whereIn('plan_id', $planIds)->where($participant)->pluck('plan_id')->all();
        $linkedPlanIds = BizPlanOrder::whereIn('plan_id', $planIds)
            ->whereIn('order_id', BizSalesOrder::where($participant)->select('order_id'))
            ->pluck('plan_id')->all();
        $relatedPlanIds = array_unique(array_map('intval', array_merge($relatedPlanIds, $linkedPlanIds)));
        // 企业服务人
        $serverIdsMap = [];
        if (!empty($enterpriseIds)) {
            foreach (BizEnterprise::whereIn('enterprise_id', $enterpriseIds)->get(['enterprise_id', 'server_user_id']) as $enterprise) {
                $serverIdsMap[intval($enterprise->enterprise_id)] = array_filter(array_map('intval', explode(',', strval($enterprise->server_user_id))));
            }
        }
        foreach ($plans as $plan) {
            $isRelated = in_array(intval($plan->plan_id), $relatedPlanIds);
            if (!$isRelated) {
                foreach (['salesperson_ids', 'manager_ids'] as $field) {
                    if (in_array($uid, array_filter(array_map('intval', explode(',', strval($plan->$field ?? '')))))) {
                        $isRelated = true;
                        break;
                    }
                }
            }
            if (!$isRelated) {
                $isRelated = in_array($uid, $serverIdsMap[intval($plan->enterprise_id)] ?? []);
            }
            $plan->can_ship = $isRelated;
        }
    }

    /**
     * 方案相关人判定（数据权限放行人群）：
     * ① 生成方案相关订单的销售人、管理人 ② 企业服务人 ③ 方案归属销售人、管理人
     * 支持传方案模型或方案ID
     */
    public function isPlanRelatedUser($loginUser, $plan): bool
    {
        if (empty($loginUser) || empty($plan)) {
            return false;
        }
        if (is_numeric($plan)) {
            $plan = BizPlan::find(intval($plan));
            if (!$plan) {
                return false;
            }
        }
        if ($loginUser->isAdmin()) {
            return true;
        }
        $uid = intval($loginUser->userId);
        if ($uid <= 0) {
            return false;
        }
        // ③ 方案归属销售人、管理人
        foreach (['salesperson_ids', 'manager_ids'] as $field) {
            if (in_array($uid, array_filter(array_map('intval', explode(',', strval($plan->$field ?? '')))))) {
                return true;
            }
        }
        // ① 生成方案相关订单的销售人、管理人
        $participant = function ($q) use ($uid) {
            $q->whereRaw('FIND_IN_SET(?, salesperson_ids)', [$uid])
              ->orWhereRaw('FIND_IN_SET(?, manager_ids)', [$uid]);
        };
        if (BizSalesOrder::where('plan_id', $plan->plan_id)->where($participant)->exists()) {
            return true;
        }
        if (BizPlanOrder::where('plan_id', $plan->plan_id)
            ->whereIn('order_id', BizSalesOrder::where($participant)->select('order_id'))
            ->exists()) {
            return true;
        }
        // ② 企业服务人
        return BizEnterprise::where('enterprise_id', $plan->enterprise_id)
            ->whereRaw('FIND_IN_SET(?, server_user_id)', [$uid])
            ->exists();
    }

    /**
     * 方案查看权限：管理员 / 数据权限命中（创建人/销售人/管理人）/ 方案相关人
     */
    public function canViewPlan($loginUser, $plan): bool
    {
        if (empty($loginUser) || empty($plan)) {
            return false;
        }
        if ($loginUser->isAdmin()) {
            return true;
        }
        if ($this->isPlanRelatedUser($loginUser, $plan)) {
            return true;
        }
        $visibleUserIds = array_map('intval', DataScopeService::getVisibleUserIds($loginUser));
        $visibleUserNames = SysUser::whereIn('user_id', $visibleUserIds)->pluck('user_name')->all();
        if (!empty($visibleUserNames) && in_array(strval($plan->create_by), $visibleUserNames, true)) {
            return true;
        }
        foreach (['salesperson_ids', 'manager_ids'] as $field) {
            $ids = array_filter(array_map('intval', explode(',', strval($plan->$field ?? ''))));
            if (array_intersect($visibleUserIds, $ids)) {
                return true;
            }
        }
        return false;
    }

    /** 补充预付款口径计算字段（剩余预付款/已消耗预付款） */
    private function fillPrepaidFields($plan)
    {
        // 预付款仅预付方案口径（配赠金额=方案金额÷回款比例，预付款=额度×回款比例）；
        // 订单方案的回款比例仅登记、不参与任何计算，不派生预付款
        if (strval($plan->plan_type) !== '1') {
            $plan->remaining_prepaid = null;
            $plan->used_prepaid = null;
            return;
        }
        $rate = floatval($plan->commission_rate) / 100;
        $plan->remaining_prepaid = round(floatval($plan->remaining_amount) * $rate, 2);
        $plan->used_prepaid = round((floatval($plan->shipped_amount) + floatval($plan->operation_consumed_amount)) * $rate, 2);
    }

    /**
     * 操作消耗扣减（操作订单双审通过后调用）：
     * operation_consumed_amount 累加、remaining_amount 扣减（允余存透支，remaining 可为负，透支仅返回提示不拦截）
     */
    public function consumeOperationAmount($planId, $amount, $orderId = null)
    {
        $amount = round(floatval($amount), 2);
        if ($amount <= 0) {
            return ['success' => true, 'overdraft' => false];
        }
        $plan = BizPlan::where('plan_id', $planId)->lockForUpdate()->first();
        if (!$plan) {
            throw new \Exception('关联方案不存在，无法扣减操作消耗');
        }
        $newConsumed = round(floatval($plan->operation_consumed_amount) + $amount, 2);
        $newRemaining = round(floatval($plan->remaining_amount) - $amount, 2);
        $update = [
            'operation_consumed_amount' => $newConsumed,
            'remaining_amount' => $newRemaining,
            'update_time' => date('Y-m-d H:i:s'),
        ];
        // 与发货口径一致：额度用尽标记方案已完成（透支保留负数剩余金额）
        if ($newRemaining <= 0 && $plan->audit_status === '2') {
            $update['audit_status'] = '3';
        }
        BizPlan::where('plan_id', $planId)->update($update);
        // 流水留痕（铁律2）：操作消耗扣减（正=剩余减少）
        $this->recordLedgerOnly($plan, '2', $amount, 'operation', $orderId, '操作消耗', null, floatval($plan->remaining_amount), $newRemaining);
        return ['success' => true, 'overdraft' => $newRemaining < 0];
    }

    /**
     * 操作消耗回滚（关闭财务审核/取消操作订单时调用）：与扣减对称，完成后还原方案审核状态
     */
    public function rollbackOperationAmount($planId, $amount)
    {
        $amount = round(floatval($amount), 2);
        if ($amount <= 0) {
            return true;
        }
        $plan = BizPlan::where('plan_id', $planId)->lockForUpdate()->first();
        if (!$plan) {
            return false;
        }
        $newConsumed = max(0, round(floatval($plan->operation_consumed_amount) - $amount, 2));
        $newRemaining = round(floatval($plan->remaining_amount) + $amount, 2);
        $update = [
            'operation_consumed_amount' => $newConsumed,
            'remaining_amount' => $newRemaining,
            'update_time' => date('Y-m-d H:i:s'),
        ];
        if ($plan->audit_status === '3' && $newRemaining > 0) {
            $update['audit_status'] = '2';
        }
        BizPlan::where('plan_id', $planId)->update($update);
        // 流水留痕（铁律2）：操作消耗回滚（负=剩余增加）
        $this->recordLedgerOnly($plan, '4', -$amount, 'operation', null, '操作消耗回滚', null, floatval($plan->remaining_amount), $newRemaining);
        return true;
    }

    /**
     * 方案额度变动统一记账（铁律2：所有变动走流水，剩余靠汇总，禁止多处直接 UPDATE remaining）
     * - change_type：1=发货消耗 2=操作消耗 3=出库回滚 4=操作回滚 5=退款回收 6=手工调整 7=剩余额度处理
     * - amount：正=消耗/回收（剩余减少），负=回滚/返还（剩余增加）；退款回收固定为正（额度被回收）
     * - 返回变动后 remaining，透支返回负数（仅提示不拦截，与发货/操作口径一致）
     *
     * @param int $planId 方案ID
     * @param string $changeType 变动类型
     * @param float $amount 变动金额（正=消耗/回收）
     * @param string|null $relatedType 关联单据类型：stockOut/operation/orderRefund/manual/remaining
     * @param int|null $relatedId 关联单据ID
     * @param string $remark 备注
     * @param string|null $createBy 操作人
     * @param string|null $summaryField 汇总字段：shipped_amount/operation_consumed_amount/refund_recycled_amount（null=只动剩余）
     * @return float 变动后剩余金额
     */
    public function recordPlanChange($planId, $changeType, $amount, $relatedType = null, $relatedId = null, $remark = '', $createBy = null, $summaryField = null)
    {
        $amount = round(floatval($amount), 2);
        if ($amount == 0.0) {
            return 0.0;
        }
        $plan = BizPlan::where('plan_id', $planId)->lockForUpdate()->first();
        if (!$plan) {
            throw new \Exception('方案不存在，无法记账');
        }
        $before = floatval($plan->remaining_amount);
        $after = round($before - $amount, 2);
        $update = ['remaining_amount' => $after, 'update_time' => date('Y-m-d H:i:s')];
        if ($summaryField === 'shipped_amount') {
            $update['shipped_amount'] = round(floatval($plan->shipped_amount) + $amount, 2);
        } elseif ($summaryField === 'operation_consumed_amount') {
            $update['operation_consumed_amount'] = round(floatval($plan->operation_consumed_amount) + $amount, 2);
        } elseif ($summaryField === 'refund_recycled_amount') {
            $update['refund_recycled_amount'] = round(floatval($plan->refund_recycled_amount) + $amount, 2);
        }
        // 与发货/操作口径一致：额度用尽标记方案已完成（透支保留负数剩余）；回滚后恢复
        if ($after <= 0 && $plan->audit_status === '2') {
            $update['audit_status'] = '3';
        } elseif ($after > 0 && $plan->audit_status === '3') {
            $update['audit_status'] = '2';
        }
        BizPlan::where('plan_id', $planId)->update($update);
        $this->recordLedgerOnly($plan, $changeType, $amount, $relatedType, $relatedId, $remark, $createBy, $before, $after);
        return $after;
    }

    /**
     * 只写流水不动汇总（调用方已自行更新 remaining 的场景），保证流水完整可对账
     */
    private function recordLedgerOnly($plan, $changeType, $amount, $relatedType = null, $relatedId = null, $remark = '', $createBy = null, $before = null, $after = null)
    {
        BizPlanLedger::create([
            'plan_id' => $plan->plan_id,
            'plan_no' => $plan->plan_no,
            'change_type' => strval($changeType),
            'amount' => round(floatval($amount), 2),
            'related_type' => $relatedType,
            'related_id' => $relatedId,
            'before_amount' => $before !== null ? round(floatval($before), 2) : null,
            'after_amount' => $after !== null ? round(floatval($after), 2) : null,
            'remark' => mb_substr(strval($remark), 0, 500),
            'create_by' => $createBy,
            'create_time' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * 供出货服务等外部调用：只写流水不动汇总（调用方已自行 increment/decrement remaining 的场景）
     * amount 口径同 recordPlanChange：正=剩余减少，负=剩余增加；before/after 按当前剩余推算
     */
    public function recordPlanLedgerFor($plan, $changeType, $amount, $relatedType = null, $relatedId = null, $remark = '', $createBy = null)
    {
        $amount = round(floatval($amount), 2);
        $after = floatval($plan->remaining_amount);
        $before = round($after + $amount, 2);
        $this->recordLedgerOnly($plan, $changeType, $amount, $relatedType, $relatedId, $remark, $createBy, $before, $after);
    }

    /**
     * 退款回收（订单退款生效时调用，铁律4：与退款金额同一套口径）：
     * refund_recycled_amount 累加、remaining_amount 扣减（允透支，与发货/操作一致）
     */
    public function recycleRefundAmount($planId, $amount, $refundId = null, $remark = '', $createBy = null)
    {
        $amount = round(floatval($amount), 2);
        if ($amount <= 0) {
            return ['success' => true, 'overdraft' => false];
        }
        $plan = BizPlan::where('plan_id', $planId)->lockForUpdate()->first();
        if (!$plan) {
            // 订单未挂方案（或方案已删除）时无处回收，返回成功不拦截退款
            return ['success' => true, 'overdraft' => false];
        }
        $newRemaining = $this->recordPlanChange($planId, '5', $amount, 'orderRefund', $refundId,
            $remark ?: '订单退款回收额度', $createBy, 'refund_recycled_amount');
        return ['success' => true, 'overdraft' => $newRemaining < 0];
    }

    /**
     * 查找企业当前有效方案（操作开单自动带出用）：
     * 已审核(2)/已完成(3)、启用中、在有效期内；多方案时取最近创建的一个
     */
    public function findActivePlanForEnterprise($enterpriseId)    {
        if (empty($enterpriseId)) {
            return null;
        }
        $today = date('Y-m-d');
        return BizPlan::where('enterprise_id', $enterpriseId)
            ->where('status', '0')
            ->whereIn('audit_status', ['2', '3'])
            ->where(function ($query) use ($today) {
                $query->whereNull('effective_date')->orWhere('effective_date', '<=', $today);
            })
            ->where(function ($query) use ($today) {
                $query->whereNull('expiry_date')->orWhere('expiry_date', '>=', $today);
            })
            ->orderBy('plan_id', 'desc')
            ->first();
    }

    // 根据ID查询方案详情，含明细列表
    public function selectPlanById($planId)
    {
        $plan = BizPlan::with(['items.product', 'enterprise'])->find($planId);
        if ($plan) {
            $plan->enterprise_name = $plan->enterprise ? $plan->enterprise->enterprise_name : null;
            $this->fillPrepaidFields($plan);
            $this->fillInFlightFields($plan);
            // 对账展示：让利差额只计货品侧（=货值合计−货品实付），驻店/服务卡额度单列（进操作消耗，不是让利）
            // 让利仅展示：不占配赠额度、不扣减预付款（预付款=额度×折扣率的派生值）
            $goodsAmount = round(floatval($plan->items->sum('amount')), 2);
            $goodsPaid = floatval($plan->gift_amount);
            $serviceQuota = 0.0;
            $orderIds = BizPlanOrder::where('plan_id', $plan->plan_id)->pluck('order_id')->filter()->all();
            if ($orderIds) {
                $goodsPaid = 0.0;
                $orderItems = BizOrderItem::whereIn('order_id', $orderIds)->get();
                $serviceMap = collect();
                $cardIds = $orderItems->pluck('card_item_id')->filter()->unique();
                if (!$cardIds->isEmpty()) {
                    $serviceMap = BizCardItem::whereIn('card_item_id', $cardIds)->pluck('service_type', 'card_item_id');
                }
                foreach ($orderItems as $orderItem) {
                    if (!$orderItem->card_item_id) {
                        continue;
                    }
                    $paid = ($orderItem->paid_amount !== null && $orderItem->paid_amount !== '')
                        ? floatval($orderItem->paid_amount)
                        : floatval($orderItem->deal_amount);
                    if (strval($serviceMap[$orderItem->card_item_id] ?? '') === '2') {
                        $serviceQuota += $paid;
                    } else {
                        $goodsPaid += $paid;
                    }
                }
            }
            $plan->goods_amount = $goodsAmount;
            $plan->service_quota = round($serviceQuota, 2);
            $plan->goods_paid_amount = round($goodsPaid, 2);
            $plan->discount_diff = round($goodsAmount - $goodsPaid, 2);
        }
        return $plan;
    }

    /**
     * 剩余额度处理：方案剩余配货额度不再出货时选择处理方式
     * - REFUND 退款完结：记录退款金额 = 剩余额度 × 折扣率，方案标记已完成
     * - WRITE_OFF 核销完结：剩余额度作废（对应预付款不退），方案标记已完成
     * 保留（KEEP）为默认行为无需显式处理；有在途出库单时拒绝操作
     */
    public function handleRemaining($planId, $action, $remark = '', $loginUser = null)
    {
        if (!in_array($action, ['REFUND', 'WRITE_OFF'])) {
            throw new \Exception('无效的处理方式');
        }

        return Db::transaction(function () use ($planId, $action, $remark, $loginUser) {
            // 行锁重读方案，防止与并发出货/出库确认产生竞态（如清零剩余的同时另一单出货通过额度校验）
            $plan = BizPlan::where('plan_id', $planId)->lockForUpdate()->first();
            if (!$plan) {
                throw new \Exception('方案不存在');
            }
            if ($plan->audit_status != 2) {
                throw new \Exception('仅审核通过的方案可处理剩余额度');
            }
            if (floatval($plan->remaining_amount) <= 0) {
                throw new \Exception('方案无剩余额度，无需处理');
            }

            // 有在途出库单时额度被占用，拒绝处理
            $inFlightAmount = $this->getInFlightAmount($planId);
            if ($inFlightAmount > 0) {
                throw new \Exception('该方案存在待确认的出库单（金额' . $inFlightAmount . '），请先处理后再操作');
            }

            // 退款金额：预付方案=剩余额度×回款比例（未消耗的预付款）；订单方案回款比例仅登记，按剩余额度全额退
            $refundAmount = 0;
            if ($action === 'REFUND') {
                $remaining = floatval($plan->remaining_amount);
                $refundAmount = strval($plan->plan_type) === '1'
                    ? round($remaining * floatval($plan->commission_rate) / 100, 2)
                    : round($remaining, 2);
            }

            $plan->remaining_action = $action;
            $plan->refund_amount = $refundAmount;
            $plan->remaining_action_time = date('Y-m-d H:i:s');
            $plan->remaining_action_by = $loginUser ? ($loginUser->user->user_name ?? ($loginUser->user->nick_name ?? '')) : '';
            $plan->remaining_action_remark = mb_substr($remark, 0, 500);
            $beforeRemaining = floatval($plan->remaining_amount);
            $plan->remaining_amount = 0;
            $plan->audit_status = '3';
            $plan->update_time = date('Y-m-d H:i:s');
            $plan->save();

            // 流水留痕（铁律2）：剩余额度处理清零
            $this->recordLedgerOnly($plan, '7', $beforeRemaining, 'remaining', null,
                '剩余额度处理：' . $action . ($remark ? '，' . $remark : ''),
                $plan->remaining_action_by, $beforeRemaining, 0);

            return [
                'action' => $action,
                'refund_amount' => $refundAmount,
                'remaining_quota' => 0,
            ];
        });
    }

    public function generatePlanNo()
    {
        $date = date('Ymd');
        $key = 'plan_no:' . $date;
        $seq = \support\Redis::incr($key);
        \support\Redis::expire($key, 86400);
        return 'PL' . $date . str_pad($seq, 3, '0', STR_PAD_LEFT);
    }

    // 新增方案，生成方案编号并计算金额；plan_type=2 订单方案时按所选订单自动计算金额并落关联表

    /**
     * 校验订单并构建关联快照行（新增/编辑订单方案共用）
     * @param array $orderIds 订单ID列表
     * @param int|null $excludePlanId 编辑时排除本方案自身的占用记录
     * @return array ['rows' => 快照行, 'total' => 成交金额合计]
     */
    /**
     * 已退款/退单中订单判定：整单退、部分退、退单审核中均算（不可新加入订单方案）
     * 与 selectOrdersForPlan 的 refund_flag 口径一致
     */
    private function isRefundedOrder($order): bool
    {
        return strval($order->order_status) === '5'
            || floatval($order->refund_amount ?? 0) > 0
            || in_array(strval($order->refund_status), ['1', '2', '3', '4']);
    }

    private function buildOrderRows(array $orderIds, ?int $excludePlanId = null): array
    {
        $totalDealAmount = 0;
        $orderRows = [];
        foreach (array_unique($orderIds) as $orderId) {
            $order = BizSalesOrder::where('order_id', $orderId)->first();
            if (!$order) {
                throw new \Exception('订单不存在：' . $orderId);
            }
            if ($order->finance_audit_status != '1') {
                throw new \Exception('订单 ' . $order->order_no . ' 财务未审核通过，不可生成方案');
            }
            // 体验/操作订单不参与订单方案（防双重消耗）：仅开单订单（source_type='0'）可生成方案
            if (strval($order->source_type) !== '0' || \app\model\BizOperationRecord::where('order_id', $order->order_id)->exists()) {
                throw new \Exception('订单 ' . $order->order_no . ' 为体验/操作订单，不能加入订单方案');
            }
            // 不可生成订单方案（历史导入订单默认不可：多数已发货给门店，导入时可按「可生成订单方案」列放开）
            if (strval($order->plan_selectable ?? '1') !== '1') {
                throw new \Exception('订单 ' . $order->order_no . ' 已标记不可生成订单方案（历史导入订单已发货），不能加入订单方案');
            }
            if (in_array($order->order_status, ['4', '5'])) {
                throw new \Exception('订单 ' . $order->order_no . ' 已取消/已退款，不可生成方案');
            }
            // 已退款/退单中订单不可新加入方案（部分退/退单审核中也拦，展示走 refund_flag）
            if ($this->isRefundedOrder($order)) {
                throw new \Exception('订单 ' . $order->order_no . ' 已退款/退单中，不可加入订单方案');
            }
            // 防重复占用：已被其他订单方案选中（编辑时排除自身）
            $planOrderQuery = BizPlanOrder::where('order_id', $orderId);
            if ($excludePlanId) {
                $planOrderQuery->where('plan_id', '!=', $excludePlanId);
            }
            if ($planOrderQuery->exists()) {
                throw new \Exception('订单 ' . $order->order_no . ' 已生成出货方案，不可重复生成');
            }
            $dealAmount = floatval($order->deal_amount ?? 0);
            $totalDealAmount += $dealAmount;
            $orderRows[] = [
                'order_id' => $order->order_id,
                'order_no' => $order->order_no,
                'customer_id' => $order->customer_id,
                'customer_name' => $order->customer_name,
                'store_id' => $order->store_id,
                'store_name' => $order->store_name,
                'package_name' => $order->package_name,
                'order_amount' => $dealAmount,
                'paid_amount' => floatval($order->paid_amount ?? 0),
                'owed_amount' => floatval($order->owed_amount ?? 0),
                'order_status_snapshot' => $order->order_status,
            ];
        }
        return ['rows' => $orderRows, 'total' => $totalDealAmount];
    }

    public function insertPlan($data, $loginUser = null)
    {
        return Db::transaction(function () use ($data, $loginUser) {
            $data['plan_no'] = $this->generatePlanNo();
            $data['shipped_amount'] = 0;
            $data['audit_status'] = '0';
            $data['create_time'] = date('Y-m-d H:i:s');

            $items = $data['items'] ?? [];
            unset($data['items']);
            // 配货金额是否显式传入（未传时兜底=关联订单实付合计，保证旧调用不破）
            $giftProvided = $this->hasGiftAmount($data);

            if (($data['plan_type'] ?? '1') === '2') {
                // 订单方案：订单实付总额仅登记展示；配货金额以前端传入为准（与实付不必一致），回款比例仅登记
                $orderIds = $data['order_ids'] ?? [];
                unset($data['order_ids']);
                if (empty($orderIds)) {
                    throw new \Exception('订单方案必须选择至少一个销售订单');
                }
                $orderResult = $this->buildOrderRows($orderIds);
                $data['plan_amount'] = round($orderResult['total'], 2);
                if (!$giftProvided) {
                    unset($data['gift_amount']);
                }
                $orderRows = $orderResult['rows'];
                // 归属跟随关联订单（多订单归属不一致时回退创建人兜底）
                $data = array_merge($data, AttributionDefaults::fromSources(
                    BizSalesOrder::whereIn('order_id', $orderIds)->get(), $loginUser
                ));
            }

            $data['remaining_amount'] = $data['gift_amount'] ?? 0;

            $plan = BizPlan::create($data);

            if (!empty($items)) {
                $this->syncPlanItems($plan->plan_id, $items);
            }

            // 写入订单方案-订单关联快照
            if (($data['plan_type'] ?? '1') === '2' && !empty($orderRows)) {
                foreach ($orderRows as $row) {
                    $row['plan_id'] = $plan->plan_id;
                    $row['plan_no'] = $plan->plan_no;
                    $row['create_time'] = date('Y-m-d H:i:s');
                    BizPlanOrder::create($row);
                }
            }

            // 订单方案：配货金额未显式传入时兜底=关联订单实付合计（统一实付口径，可手工调整）
            if (($data['plan_type'] ?? '1') === '2' && !$giftProvided) {
                $paidTotal = $this->calcOrderPaidTotal($orderIds);
                BizPlan::where('plan_id', $plan->plan_id)->update([
                    'gift_amount' => $paidTotal,
                    'remaining_amount' => $paidTotal,
                    'update_time' => date('Y-m-d H:i:s'),
                ]);
            }

            return $plan;
        });
    }

    /** 前端是否显式传入配货金额（空字符串/null 视为未传） */
    private function hasGiftAmount($data)
    {
        return array_key_exists('gift_amount', $data) && $data['gift_amount'] !== '' && $data['gift_amount'] !== null;
    }

    /** 关联订单实付合计（统一实付口径：未填实付的明细回退成交额；合计<=0 时回退成交合计） */
    private function calcOrderPaidTotal($orderIds)
    {
        $items = BizOrderItem::whereIn('order_id', $orderIds)->get(['paid_amount', 'deal_amount']);
        $paid = 0.0;
        $deal = 0.0;
        foreach ($items as $it) {
            $paid += ($it->paid_amount !== null && $it->paid_amount !== '') ? floatval($it->paid_amount) : floatval($it->deal_amount);
            $deal += floatval($it->deal_amount);
        }
        return round($paid > 0 ? $paid : $deal, 2);
    }

    // 更新方案信息

    public function updatePlan($data, $loginUser = null)
    {
        return Db::transaction(function () use ($data, $loginUser) {
            $plan = BizPlan::find($data['plan_id']);
            if (!$plan) {
                return false;
            }

            // 仅草稿/已驳回可修改，提交审核后不允许修改
            if (!in_array($plan->audit_status, ['0', '4'])) {
                throw new \Exception('方案已提交审核，不允许修改');
            }

            $items = $data['items'] ?? [];
            unset($data['items']);
            $orderIds = $data['order_ids'] ?? null;
            unset($data['order_ids']);
            // 配货金额是否显式传入（未传时兜底=关联订单实付合计）
            $giftProvided = $this->hasGiftAmount($data);
            // 手工调整剩余金额：显式传入时以传入为准（需权限，由控制器校验），必须填写调整原因并留痕
            $remainingProvided = array_key_exists('remaining_amount', $data) && $data['remaining_amount'] !== '' && $data['remaining_amount'] !== null;
            $adjustReason = trim((string)($data['adjust_reason'] ?? ''));
            unset($data['adjust_reason']);
            if ($remainingProvided && $adjustReason === '') {
                throw new \Exception('手工调整剩余金额必须填写调整原因');
            }

            if ($plan->plan_type === '2') {
                // 订单方案：同步关联订单，实付总额按成交合计登记；配货金额以前端传入为准（与实付不必一致）
                // 既有已关联的已退款/退单中订单：保留关联与配货基准（退款冲减已走 refund_recycled_amount 流水，
                // 若此时剔除关联，基准二次缩水、平账对不上——与"退款不回写订单实付"不变量同源），跳过可选校验
                $preservedIds = [];
                $existingRows = BizPlanOrder::where('plan_id', $plan->plan_id)->get();
                if ($existingRows->isNotEmpty()) {
                    $existOrders = BizSalesOrder::whereIn('order_id', $existingRows->pluck('order_id'))->get()->keyBy('order_id');
                    foreach ($existingRows as $er) {
                        $o = $existOrders->get($er->order_id);
                        if ($o && $this->isRefundedOrder($o)) {
                            $preservedIds[] = intval($er->order_id);
                        }
                    }
                }
                $selectedIds = array_values(array_diff(array_map('intval', (array)$orderIds), $preservedIds));
                if (empty($selectedIds) && empty($preservedIds)) {
                    throw new \Exception('订单方案必须选择至少一个销售订单');
                }
                $orderResult = $this->buildOrderRows($selectedIds, intval($plan->plan_id));
                // 同步订单关联（保留已退款订单关联、删除不在新列表的、补新增的）
                $newIds = array_merge(array_column($orderResult['rows'], 'order_id'), $preservedIds);
                BizPlanOrder::where('plan_id', $plan->plan_id)
                    ->whereNotIn('order_id', $newIds)->delete();
                $existIds = BizPlanOrder::where('plan_id', $plan->plan_id)->pluck('order_id')->all();
                foreach ($orderResult['rows'] as $row) {
                    if (!in_array($row['order_id'], $existIds)) {
                        $row['plan_id'] = $plan->plan_id;
                        $row['plan_no'] = $plan->plan_no;
                        $row['create_time'] = date('Y-m-d H:i:s');
                        BizPlanOrder::create($row);
                    }
                }
                // 金额登记口径：实付总额=成交合计（含保留的已退款订单，与关联集合一致）；配货额度=配货金额（允许剩余为负）；手工调整剩余金额优先
                $preservedDeal = !empty($preservedIds)
                    ? floatval(BizSalesOrder::whereIn('order_id', $preservedIds)->sum('deal_amount'))
                    : 0;
                $data['plan_amount'] = round($orderResult['total'] + $preservedDeal, 2);
                if (!$remainingProvided && $giftProvided) {
                    // 剩余额度 = 配货额度 - 发货消耗 - 操作消耗 - 退款回收（允余存透支，可为负）
                    $data['remaining_amount'] = floatval($data['gift_amount']) - floatval($plan->shipped_amount) - floatval($plan->operation_consumed_amount) - floatval($plan->refund_recycled_amount ?? 0);
                } elseif (!$remainingProvided) {
                    unset($data['gift_amount']);
                }
                // 归属按新关联订单集合重算（归属不一致时回退创建人兜底）
                $data = array_merge($data, AttributionDefaults::fromSources(
                    BizSalesOrder::whereIn('order_id', $newIds)->get(), $loginUser
                ));
            } else {
                if (!$remainingProvided) {
                    $data['remaining_amount'] = ($data['gift_amount'] ?? $plan->gift_amount) - $plan->shipped_amount - floatval($plan->operation_consumed_amount) - floatval($plan->refund_recycled_amount ?? 0);
                    if ($data['remaining_amount'] < 0) {
                        throw new \Exception('赠送金额不能小于已消耗金额（发货消耗+操作消耗+退款回收）');
                    }
                }
            }
            // 手工调整剩余金额留痕（audit_remark 追加，含前后值与原因）
            if ($remainingProvided) {
                $log = '[' . date('Y-m-d H:i:s') . '] 手工调整剩余金额：' . floatval($plan->remaining_amount) . ' → ' . floatval($data['remaining_amount']) . '，原因：' . $adjustReason;
                $data['audit_remark'] = trim(($plan->audit_remark ? $plan->audit_remark . '；' : '') . $log);
                $manualBeforeRemaining = floatval($plan->remaining_amount);
            }
            $data['update_time'] = date('Y-m-d H:i:s');

            $fillable = [
                'plan_name', 'commission_rate', 'plan_amount', 'gift_amount',
                'remaining_amount', 'effective_date', 'expiry_date',
                'status', 'remark', 'update_by', 'update_time', 'audit_remark',
                'dept_id', 'dept_name', 'salesperson_ids', 'salesperson_names', 'manager_ids', 'manager_names'
            ];

            $plan->fill(array_intersect_key($data, array_flip($fillable)))->save();
            $result = true;

            // 流水留痕（铁律2）：手工调整剩余金额（正=调减，负=调增）
            if ($remainingProvided) {
                $beforeRemaining = floatval($manualBeforeRemaining ?? 0);
                $afterRemaining = floatval($plan->remaining_amount);
                if (bccomp((string)$beforeRemaining, (string)$afterRemaining, 2) !== 0) {
                    $this->recordLedgerOnly($plan, '6', round($beforeRemaining - $afterRemaining, 2), 'manual', null,
                        '手工调整剩余金额：' . $beforeRemaining . ' → ' . $afterRemaining . '，原因：' . $adjustReason,
                        $data['update_by'] ?? null, $beforeRemaining, $afterRemaining);
                }
            }

            if (!empty($items)) {
                $this->syncPlanItems($data['plan_id'], $items);
            }

            // 订单方案：配货金额未显式传入时兜底=关联订单实付合计（统一实付口径，回款比例仅登记）；手工调整剩余金额不覆盖
            // 口径=全部关联订单（含保留的已退款订单：其实付仍在基准内，退款冲减走 refund_recycled_amount 流水）
            if ($plan->plan_type === '2' && !$giftProvided) {
                $paidTotal = $this->calcOrderPaidTotal($newIds);
                $fallback = [
                    'gift_amount' => $paidTotal,
                    'update_time' => date('Y-m-d H:i:s'),
                ];
                if (!$remainingProvided) {
                    $fallback['remaining_amount'] = $paidTotal - floatval($plan->shipped_amount) - floatval($plan->operation_consumed_amount) - floatval($plan->refund_recycled_amount ?? 0);
                }
                BizPlan::where('plan_id', $plan->plan_id)->update($fallback);
            }

            return $result;
        });
    }

    private function syncPlanItems($planId, $items)
    {
        $existing = BizPlanItem::where('plan_id', $planId)->get()->keyBy('item_id');
        $keepIds = [];

        foreach ($items as $item) {
            $unitType = $item['unit_type'] ?? ($item['unitType'] ?? '1');
            // pack_qty 优先取产品表权威值（防客户端回传被篡改/缺失），查不到再用入参，<=0 兜底 1
            $packQty = 0;
            if (!empty($item['product_id'])) {
                $packQty = intval(BizProduct::where('product_id', $item['product_id'])->value('pack_qty') ?? 0);
            }
            if ($packQty <= 0) {
                $packQty = intval($item['pack_qty'] ?? ($item['packQty'] ?? 0));
            }
            if ($packQty <= 0) {
                $packQty = 1;
            }
            $quantity = intval($item['quantity'] ?? 0);
            if ($quantity <= 0) {
                throw new \Exception('数量必须大于0');
            }
            $salePrice = floatval($item['sale_price'] ?? ($item['salePrice'] ?? 0));
            // 实付分摊单价（发货消耗扣减用）：未传/空保持 NULL（按货值价扣减，兼容历史）
            $consumeUnitPrice = $item['consume_unit_price'] ?? ($item['consumeUnitPrice'] ?? null);
            unset($item['consume_unit_price'], $item['consumeUnitPrice']);
            if ($consumeUnitPrice !== null && $consumeUnitPrice !== '') {
                $consumeUnitPrice = floatval($consumeUnitPrice);
            } else {
                $consumeUnitPrice = null;
            }

            // 统一转为副单位（最小单位）存储，与出库逻辑一致
            if ($unitType === '1' && $packQty > 1) {
                $quantity = $quantity * $packQty;
                $salePrice = $salePrice / $packQty;
                if ($consumeUnitPrice !== null) {
                    $consumeUnitPrice = $consumeUnitPrice / $packQty;
                }
            }
            $item['quantity'] = $quantity;
            $item['sale_price'] = $salePrice;
            if ($consumeUnitPrice !== null) {
                $item['consume_unit_price'] = round($consumeUnitPrice, 2);
            }
            if (isset($item['amount']) === false) {
                $item['amount'] = bcmul($quantity, $salePrice, 2);
            }

            $itemId = intval($item['item_id'] ?? ($item['itemId'] ?? 0));
            unset($item['item_id'], $item['itemId'], $item['prepared_quantity']); // prepared_quantity 为已下线历史字段，忽略入参
            if ($itemId > 0 && $existing->has($itemId)) {
                // 更新既有明细：保留已出货数量，剩余数量 = 新总量 - 已出货
                $keepIds[] = $itemId;
                $shippedQty = floatval($existing->get($itemId)->shipped_quantity);
                $item['remaining_quantity'] = $quantity - $shippedQty;
                $item['update_time'] = date('Y-m-d H:i:s');
                // 敏感字段保护：不覆盖回传的 item_id/plan_id/create_time/出货进度等由流程维护的字段
                unset($item['item_id'], $item['itemId'], $item['plan_id'], $item['create_time'],
                    $item['shipped_quantity']);
                BizPlanItem::where('item_id', $itemId)->update($item);
            } else {
                $item['plan_id'] = $planId;
                $item['remaining_quantity'] = $quantity;
                $item['shipped_quantity'] = 0;
                BizPlanItem::create($item);
            }
        }

        // 删除保护：已有出货记录或被出库单占用的明细不允许删除
        $removeIds = collect(array_keys($existing->all()))->map(function ($v) { return intval($v); })
            ->diff($keepIds)->values()->all();
        if (!empty($removeIds)) {
            $hasShipped = BizPlanItem::whereIn('item_id', $removeIds)->where('shipped_quantity', '>', 0)->count();
            if ($hasShipped > 0) {
                throw new \Exception('存在已有出货记录的配赠明细，不能删除');
            }
            $hasOutItem = \app\model\BizStockOutItem::whereIn('plan_item_id', $removeIds)->exists();
            if ($hasOutItem) {
                throw new \Exception('存在已被出库单占用的配赠明细，不能删除');
            }
            BizPlanItem::whereIn('item_id', $removeIds)->delete();
        }
    }

    /**
     * 查询订单方案可选用订单列表
     * 范围：企业下财务审核通过、未取消/未退款的开单订单，排除已被订单方案占用（biz_plan_order）的订单
     * 已退款/退单中的订单打 refund_flag='1'（前端展示"退单"tag 且禁选）；整单退订单仅编辑模式返回本方案已关联的（展示用）
     */
    public function selectOrdersForPlan($params, $loginUser = null)
    {
        $query = BizSalesOrder::where('finance_audit_status', '1')
            ->where('source_type', '0')
            // 仅可生成订单方案的订单可选（历史导入订单默认不可：多数已发货给门店，导入时按「可生成订单方案」列放开）
            ->where('plan_selectable', '1');
        // 整单退订单（order_status='5'）无可选意义：仅编辑模式返回本方案已关联的（打"退单"tag 展示、禁选），避免列表被无关退单订单污染
        $excludePlanId = intval($params['exclude_plan_id'] ?? 0);
        $query->where(function ($q) use ($excludePlanId) {
            $q->where('order_status', '2');
            if ($excludePlanId) {
                $q->orWhere(function ($q2) use ($excludePlanId) {
                    $q2->where('order_status', '5')
                        ->whereExists(function ($q3) use ($excludePlanId) {
                            $q3->select(Db::raw(1))
                                ->from('biz_plan_order')
                                ->whereColumn('biz_plan_order.order_id', 'biz_sales_order.order_id')
                                ->where('biz_plan_order.plan_id', $excludePlanId);
                        });
                });
            }
        });
        // 体验/操作订单不进订单方案（防双重消耗）：显式排除关联操作记录的订单（source_type 过滤的双保险）
        $query->whereNotExists(function ($q) {
            $q->select(Db::raw(1))
                ->from('biz_operation_record')
                ->whereColumn('biz_operation_record.order_id', 'biz_sales_order.order_id');
        });

        if (empty($params['enterprise_id'])) {
            throw new \Exception('缺少企业参数');
        }
        $query->where('enterprise_id', $params['enterprise_id']);

        // 排除已被占用的订单（编辑时 exclude_plan_id 排除本方案自身占用，保留可选）
        $excludePlanId = intval($params['exclude_plan_id'] ?? 0);
        $query->whereNotExists(function ($q) use ($excludePlanId) {
            $q->select(Db::raw(1))
                ->from('biz_plan_order')
                ->whereColumn('biz_plan_order.order_id', 'biz_sales_order.order_id');
            if ($excludePlanId) {
                $q->where('biz_plan_order.plan_id', '!=', $excludePlanId);
            }
        });

        if (!empty($params['keyword'])) {
            $kw = $params['keyword'];
            $query->where(function ($q) use ($kw) {
                $q->where('order_no', 'like', '%' . $kw . '%')
                    ->orWhere('customer_name', 'like', '%' . $kw . '%')
                    ->orWhere('store_name', 'like', '%' . $kw . '%');
            });
        }
        if (!empty($params['store_id'])) {
            $query->where('store_id', $params['store_id']);
        }
        if (!empty($params['begin_time'])) {
            $query->where('create_time', '>=', $params['begin_time'] . ' 00:00:00');
        }
        if (!empty($params['end_time'])) {
            $query->where('create_time', '<=', $params['end_time'] . ' 23:59:59');
        }

        // 数据权限过滤
        if ($loginUser && !$loginUser->isAdmin()) {
            $visibleUserIds = DataScopeService::getVisibleUserIds($loginUser);
            $query->whereIn('creator_user_id', $visibleUserIds);
        }

        $query->orderByDesc('create_time');
        $pageSize = intval($params['page_size'] ?? 10);
        $pageNum = intval($params['page_num'] ?? 1);
        $result = $query->paginate($pageSize, ['*'], 'page', $pageNum);

        // 当前页订单标记方案占用状态（供前端展示）
        $collection = $result->getCollection();
        $orderIds = $collection->pluck('order_id')->filter()->toArray();
        $planOrderIds = [];
        if (!empty($orderIds)) {
            $planOrderIds = BizPlanOrder::whereIn('order_id', $orderIds)->pluck('order_id')->toArray();
        }
        $planOrderIds = array_flip($planOrderIds);
        foreach ($collection as $item) {
            $item->plan_flag = isset($planOrderIds[$item->order_id]) ? '1' : '0';
            // 已退款/退单中（含部分退、整单退、退单审核中）打 refund_flag='1'：前端展示"退单"tag 且禁选
            $item->refund_flag = ($item->order_status === '5'
                || floatval($item->refund_amount ?? 0) > 0
                || in_array($item->refund_status, ['1', '2', '3', '4'])) ? '1' : '0';
        }

        return $result;
    }

    /**
     * 订单方案预出货货品汇总：订单品项(卡项)→卡项货品(biz_card_item_product)展开为货品与数量
     * 供前端勾选/调整数量后写入方案配赠明细；仅返回可映射到货品的行（服务类卡项不备货出货）
     * 下店操作（service_type='2'）卡项货品不进方案配赠明细（走服务出库轨道），防止发货+操作重复扣减
     * @param array $orderIds 订单ID列表
     * @return array 每行：productId/productName/spec/unit/packQty/quantity(副单位)/salePrice/consumeUnitPrice/definedQty/diffQty/unitType/sourceNames
     */
    public function selectOrderItemsForPlan($orderIds)
    {
        if (empty($orderIds)) {
            throw new \Exception('请先选择销售订单');
        }
        // 订单品项按卡项汇总次数与实付（订单品项 quantity = 卡项次数）
        $orderItems = BizOrderItem::whereIn('order_id', $orderIds)->get();
        $cardQty = [];   // card_item_id => 总次数
        $cardPaid = [];  // card_item_id => 实付合计（未填实付回退成交额）
        foreach ($orderItems as $oi) {
            if (!$oi->card_item_id) {
                continue;
            }
            $cardQty[$oi->card_item_id] = ($cardQty[$oi->card_item_id] ?? 0) + floatval($oi->quantity);
            $paid = ($oi->paid_amount !== null && $oi->paid_amount !== '') ? floatval($oi->paid_amount) : floatval($oi->deal_amount);
            $cardPaid[$oi->card_item_id] = ($cardPaid[$oi->card_item_id] ?? 0) + $paid;
        }
        if (empty($cardQty)) {
            return [];
        }

        // 卡项→货品展开，按 product_id 汇总（统一为副单位/最小单位数量）
        $cardProducts = BizCardItemProduct::whereIn('card_item_id', array_keys($cardQty))->get();
        $cardItemMap = BizCardItem::whereIn('card_item_id', array_keys($cardQty))->get()->keyBy('card_item_id');

        // 第一遍：计算各行展开量/整套配量与卡项展开货值（实付分摊基数）
        $rowsCache = [];
        $cardExpandValue = []; // card_item_id => 按次数展开货值合计
        foreach ($cardProducts as $cp) {
            $productId = $cp->product_id;
            if (!$productId) {
                continue;
            }
            $cardItem = $cardItemMap->get($cp->card_item_id);
            // 服务类型分流：驻店操作('2')货品不进方案配赠明细（走服务出库轨道）；'1'/空=门店操作
            if ($cardItem && strval($cardItem->service_type) === '2') {
                continue;
            }
            $product = BizProduct::find($productId);
            if (!$product) {
                continue;
            }
            // 单次出货量 = 产品总量 ÷ 卡项总次数（与备货明细汇总口径一致）
            $defaultQty = $cardItem ? intval($cardItem->default_quantity) : 1;
            $perCard = floatval($cp->quantity) / max(1, $defaultQty);
            // 换算为副单位（最小单位）
            if (($cp->unit_type ?? '1') === '1') {
                $perCard = $perCard * intval($cp->pack_qty ?: ($product->pack_qty ?: 1));
            }
            $times = floatval($cardQty[$cp->card_item_id] ?? 0);
            $totalQty = $perCard * $times;
            if ($totalQty <= 0) {
                continue;
            }
            // 卡项整套配量（按整套计，零头次数无整套货品）：与按次数展开量的差额即零头（需拆套/补货）
            $bundleQty = floatval($cp->quantity);
            if (($cp->unit_type ?? '1') === '1') {
                $bundleQty = $bundleQty * intval($cp->pack_qty ?: ($product->pack_qty ?: 1));
            }
            $sets = $defaultQty > 0 ? floor($times / $defaultQty) : 0.0;
            $definedQty = $bundleQty * $sets;
            $specPrice = floatval($product->sale_price_spec ?: 0);
            $rowsCache[] = [
                'cardItemId' => intval($cp->card_item_id),
                'productId' => $product->product_id,
                'productName' => $product->product_name,
                'spec' => $product->spec,       // 字典值（biz_product_spec），前端转文本
                'unit' => $product->unit,        // 字典值（biz_product_unit），前端转文本
                'packQty' => intval($product->pack_qty ?: 1),
                'totalQty' => $totalQty,
                'definedQty' => $definedQty,
                'salePrice' => $specPrice,       // 副单位价（口径基准）
                'mainPrice' => floatval($product->sale_price ?: 0),
                'specPrice' => $specPrice,
            ];
            $cardExpandValue[$cp->card_item_id] = ($cardExpandValue[$cp->card_item_id] ?? 0) + $totalQty * $specPrice;
        }

        // 第二遍：实付分摊单价 = 货值价 × 卡项折扣率（实付合计 ÷ 展开货值合计），保证全出=实付合计
        $grouped = []; // product_id => 汇总行
        foreach ($rowsCache as $row) {
            $paid = floatval($cardPaid[$row['cardItemId']] ?? 0);
            $expandValue = floatval($cardExpandValue[$row['cardItemId']] ?? 0);
            $rate = ($paid > 0 && $expandValue > 0) ? $paid / $expandValue : 1;
            $consumePrice = $row['salePrice'] * $rate;
            $productId = $row['productId'];
            if (!isset($grouped[$productId])) {
                $grouped[$productId] = [
                    'productId' => $row['productId'],
                    'productName' => $row['productName'],
                    'spec' => $row['spec'],
                    'unit' => $row['unit'],
                    'packQty' => $row['packQty'],
                    'quantity' => 0,
                    'definedQty' => 0,
                    'consumeAmount' => 0,
                    'salePrice' => $row['salePrice'],
                    'mainPrice' => $row['mainPrice'],
                    'specPrice' => $row['specPrice'],
                    'unitType' => '2', // 数量已统一为副单位（最小单位）
                    'sourceNames' => [],
                ];
            }
            $grouped[$productId]['quantity'] += $row['totalQty'];
            $grouped[$productId]['definedQty'] += $row['definedQty'];
            $grouped[$productId]['consumeAmount'] += $row['totalQty'] * $consumePrice;
        }

        $rows = array_values($grouped);
        foreach ($rows as &$row) {
            // 数量向上取整到整件（最小单位），金额按取整后计算
            $row['quantity'] = intval(ceil($row['quantity']));
            $row['amount'] = round($row['quantity'] * $row['salePrice'], 2);
            // 实付分摊单价（发货消耗扣减用）与零头差额（>0 需拆套/补货，可手工调整数量）
            $row['consumeUnitPrice'] = $row['quantity'] > 0 ? round($row['consumeAmount'] / $row['quantity'], 2) : 0;
            $row['definedQty'] = round($row['definedQty'], 2);
            $row['diffQty'] = round($row['quantity'] - $row['definedQty'], 2);
            unset($row['consumeAmount']);
        }
        return $rows;
    }

    // 批量删除方案，同时删除关联明细和发货单

    public function deletePlanByIds($planIds)
    {
        return Db::transaction(function () use ($planIds) {
            foreach ($planIds as $planId) {
                $plan = BizPlan::find($planId);
                if ($plan && !in_array($plan->audit_status, ['0', '4'])) {
                    throw new \Exception('方案"' . $plan->plan_name . '"不可删除');
                }
            }
            BizPlanItem::whereIn('plan_id', $planIds)->delete();
            BizPlanOrder::whereIn('plan_id', $planIds)->delete();
            return BizPlan::whereIn('plan_id', $planIds)->delete();
        });
    }

    public function submitAudit($planId, $submitBy = '')
    {
        $plan = BizPlan::find($planId);
        if (!$plan || !in_array($plan->audit_status, ['0', '4'])) {
            return false;
        }
        return BizPlan::where('plan_id', $planId)->update([
            'audit_status' => '1',
            'submit_by' => $submitBy,
            'submit_time' => date('Y-m-d H:i:s'),
            'update_time' => date('Y-m-d H:i:s')
        ]);
    }

    public function audit($data)
    {
        $planId = $data['plan_id'];
        $passed = $data['passed'] ?? true;
        $auditRemark = $data['audit_remark'] ?? '';

        return Db::transaction(function () use ($planId, $passed, $auditRemark, $data) {
            $plan = BizPlan::where('plan_id', $planId)->lockForUpdate()->first();
            if (!$plan || $plan->audit_status !== '1') {
                return false;
            }

            $plan->fill([
                'audit_by' => $data['audit_by'] ?? '',
                'audit_time' => date('Y-m-d H:i:s'),
                'audit_remark' => $auditRemark,
                'audit_status' => $passed ? '2' : '4',
                'update_time' => date('Y-m-d H:i:s')
            ]);
            return $plan->save();
        });
    }

    /**
     * 财务关闭审核：已审核(2)/已完成(3)的方案回已驳回(4)，可修改后重新提交审核
     * 关闭痕迹记录在方案的审核备注中
     */
    public function closeAuditPlan($planId, $loginUser = null)
    {
        $plan = BizPlan::find($planId);
        if (!$plan) {
            throw new \Exception('方案不存在');
        }
        if (!in_array($plan->audit_status, ['2', '3'])) {
            throw new \Exception('仅已审核/已完成的方案可关闭审核');
        }
        $by = $loginUser ? ($loginUser->user->user_name ?? '') : '';
        return BizPlan::where('plan_id', $planId)->update([
            'audit_status' => '4',
            'audit_by' => $by,
            'audit_time' => date('Y-m-d H:i:s'),
            'audit_remark' => '财务关闭审核，可修改后重新提交审核',
            'update_time' => date('Y-m-d H:i:s'),
        ]);
    }

    // 修改方案状态

    public function changeStatus($planId, $status, $statusChangeBy = '')
    {
        return BizPlan::where('plan_id', $planId)->update([
            'status' => $status,
            'status_change_by' => $statusChangeBy,
            'status_change_time' => date('Y-m-d H:i:s'),
            'update_time' => date('Y-m-d H:i:s')
        ]);
    }

    public function updateShippedAmount($planId, $amount)
    {
        $plan = BizPlan::find($planId);
        if (!$plan) {
            return false;
        }

        BizPlan::where('plan_id', $planId)->increment('shipped_amount', $amount);
        BizPlan::where('plan_id', $planId)->decrement('remaining_amount', $amount);

        // 刷新后检查是否需要更新状态
        $plan->refresh();
        if (bccomp($plan->remaining_amount, 0, 2) <= 0) {
            // 保留负数剩余金额（超支记录），便于查阅超支多少与后续充值抵扣；仅标记方案已完成
            BizPlan::where('plan_id', $planId)->update([
                'audit_status' => '3',
                'update_time' => date('Y-m-d H:i:s')
            ]);
        }

        return true;
    }

    public function updateItemShippedQuantity($planItemId, $quantity)
    {
        BizPlanItem::where('item_id', $planItemId)->increment('shipped_quantity', $quantity);
        return true;
    }

    /**
     * 获取方案下在途出库金额（已创建出库单、尚未确认出库的金额）
     * 在途 = 出库单 status='0'（待确认）
     * @param int $planId 方案ID
     * @return float 在途出库金额
     */
    public function getInFlightAmount($planId)
    {
        // 服务出库（stock_out_type='5'）只减实物库存不占方案出货额度，不计入在途
        // 在途按消耗口径换算：方案明细行按实付分摊单价（NULL 回退货值价），方案外货品按货值价
        $rows = BizStockOutItem::query()
            ->join('biz_stock_out as so', 'so.stock_out_id', '=', 'biz_stock_out_item.stock_out_id')
            ->where('so.status', '0')
            ->where('so.stock_out_type', '!=', '5')
            ->where('so.plan_id', $planId)
            ->get(['biz_stock_out_item.plan_item_id', 'biz_stock_out_item.quantity', 'biz_stock_out_item.sale_price']);
        if ($rows->isEmpty()) {
            return 0.0;
        }
        $planItemPrices = [];
        $planItemIds = array_values(array_filter(array_unique($rows->pluck('plan_item_id')->all())));
        if (!empty($planItemIds)) {
            foreach (BizPlanItem::whereIn('item_id', $planItemIds)->get(['item_id', 'sale_price', 'consume_unit_price']) as $pi) {
                $planItemPrices[$pi->item_id] = $pi->consume_unit_price !== null ? floatval($pi->consume_unit_price) : floatval($pi->sale_price);
            }
        }
        $total = 0.0;
        foreach ($rows as $row) {
            $price = ($row->plan_item_id && isset($planItemPrices[$row->plan_item_id]))
                ? $planItemPrices[$row->plan_item_id]
                : floatval($row->sale_price);
            $total += intval($row->quantity) * $price;
        }
        return round($total, 2);
    }

    /** 补充在途出库口径字段：方案在途金额/可出金额、明细在途数量/可出数量（可出=方案数量-已出货-在途） */
    private function fillInFlightFields($plan)
    {
        $inFlightMap = [];
        $rows = BizStockOutItem::query()
            ->join('biz_stock_out as so', 'so.stock_out_id', '=', 'biz_stock_out_item.stock_out_id')
            ->where('so.status', '0')
            ->where('so.stock_out_type', '!=', '5')
            ->where('so.plan_id', $plan->plan_id)
            ->get(['biz_stock_out_item.plan_item_id', 'biz_stock_out_item.quantity']);
        foreach ($rows as $row) {
            $inFlightMap[$row->plan_item_id] = ($inFlightMap[$row->plan_item_id] ?? 0) + intval($row->quantity);
        }
        $inFlightAmount = $this->getInFlightAmount($plan->plan_id);
        $plan->in_flight_amount = round($inFlightAmount, 2);
        $plan->available_ship_amount = round(floatval($plan->remaining_amount) - $inFlightAmount, 2);
        foreach ($plan->items as $item) {
            $item->in_flight_quantity = $inFlightMap[$item->item_id] ?? 0;
            $item->available_quantity = intval($item->quantity) - intval($item->shipped_quantity) - ($inFlightMap[$item->item_id] ?? 0);
        }
    }
}
