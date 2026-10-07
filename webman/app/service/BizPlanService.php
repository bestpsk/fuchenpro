<?php

namespace app\service;

use app\model\BizPlan;
use app\model\BizPlanItem;
use app\model\BizStockPrepare;
use app\model\BizEnterprise;
use app\service\DataScopeService;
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

        return $result;
    }

    /** 补充预付款口径计算字段（剩余预付款/已消耗预付款） */
    private function fillPrepaidFields($plan)
    {
        $rate = floatval($plan->commission_rate) / 100;
        $plan->remaining_prepaid = round(floatval($plan->remaining_amount) * $rate, 2);
        $plan->used_prepaid = round(floatval($plan->shipped_amount) * $rate, 2);
    }

    // 根据ID查询方案详情，含明细列表
    public function selectPlanById($planId)
    {
        $plan = BizPlan::with(['items.product', 'enterprise'])->find($planId);
        if ($plan) {
            $plan->enterprise_name = $plan->enterprise ? $plan->enterprise->enterprise_name : null;
            $this->fillPrepaidFields($plan);
        }
        return $plan;
    }

    /**
     * 剩余额度处理：方案剩余配货额度不再备货时选择处理方式
     * - REFUND 退款完结：记录退款金额 = 剩余额度 × 折扣率，方案标记已完成
     * - WRITE_OFF 核销完结：剩余额度作废（对应预付款不退），方案标记已完成
     * 保留（KEEP）为默认行为无需显式处理；有备货中单据时拒绝操作
     */
    public function handleRemaining($planId, $action, $remark = '', $loginUser = null)
    {
        if (!in_array($action, ['REFUND', 'WRITE_OFF'])) {
            throw new \Exception('无效的处理方式');
        }

        return Db::transaction(function () use ($planId, $action, $remark, $loginUser) {
            // 行锁重读方案，防止与并发备货/出库确认产生竞态（如清零剩余的同时另一单备货通过额度校验）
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

            // 有备货中的单据时额度被占用，拒绝处理
            $activePrepared = $this->getActivePreparedAmount($planId);
            if ($activePrepared > 0) {
                throw new \Exception('该方案存在备货中的单据（金额' . $activePrepared . '），请先处理后再操作');
            }

            $rate = floatval($plan->commission_rate) / 100;
            $refundAmount = $action === 'REFUND'
                ? round(floatval($plan->remaining_amount) * $rate, 2)
                : 0;

            $plan->remaining_action = $action;
            $plan->refund_amount = $refundAmount;
            $plan->remaining_action_time = date('Y-m-d H:i:s');
            $plan->remaining_action_by = $loginUser ? ($loginUser->user->user_name ?? ($loginUser->user->nick_name ?? '')) : '';
            $plan->remaining_action_remark = mb_substr($remark, 0, 500);
            $plan->remaining_amount = 0;
            $plan->audit_status = '3';
            $plan->update_time = date('Y-m-d H:i:s');
            $plan->save();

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

    // 新增方案，生成方案编号并计算金额

    public function insertPlan($data)
    {
        return Db::transaction(function () use ($data) {
            $data['plan_no'] = $this->generatePlanNo();
            $data['remaining_amount'] = $data['gift_amount'] ?? 0;
            $data['shipped_amount'] = 0;
            $data['audit_status'] = '0';
            $data['create_time'] = date('Y-m-d H:i:s');

            $items = $data['items'] ?? [];
            unset($data['items']);

            $plan = BizPlan::create($data);

            if (!empty($items)) {
                $this->syncPlanItems($plan->plan_id, $items);
            }

            return $plan;
        });
    }

    // 更新方案信息

    public function updatePlan($data)
    {
        return Db::transaction(function () use ($data) {
            $plan = BizPlan::find($data['plan_id']);
            if (!$plan) {
                return false;
            }

            if (in_array($plan->audit_status, ['2', '3'])) {
                return false;
            }

            $items = $data['items'] ?? [];
            unset($data['items']);

            $data['remaining_amount'] = ($data['gift_amount'] ?? $plan->gift_amount) - $plan->shipped_amount;
            if ($data['remaining_amount'] < 0) {
                throw new \Exception('赠送金额不能小于已发货金额');
            }
            $data['update_time'] = date('Y-m-d H:i:s');

            $fillable = [
                'plan_name', 'commission_rate', 'plan_amount', 'gift_amount',
                'remaining_amount', 'effective_date', 'expiry_date',
                'status', 'remark', 'update_by', 'update_time'
            ];

            $plan = BizPlan::find($data['plan_id']);
            if (!$plan) {
                throw new \Exception('计划不存在');
            }
            $plan->fill(array_intersect_key($data, array_flip($fillable)))->save();
            $result = true;

            if (!empty($items)) {
                $this->syncPlanItems($data['plan_id'], $items);
            }

            return $result;
        });
    }

    private function syncPlanItems($planId, $items)
    {
        BizPlanItem::where('plan_id', $planId)->delete();

        foreach ($items as $item) {
            $item['plan_id'] = $planId;
            $unitType = $item['unit_type'] ?? ($item['unitType'] ?? '1');
            $packQty = intval($item['pack_qty'] ?? ($item['packQty'] ?? 1));
            $quantity = intval($item['quantity'] ?? 0);
            $salePrice = floatval($item['sale_price'] ?? ($item['salePrice'] ?? 0));

            // 统一转为副单位（最小单位）存储，与备货/出库逻辑一致
            if ($unitType === '1' && $packQty > 1) {
                $quantity = $quantity * $packQty;
                $salePrice = $salePrice / $packQty;
            }
            $item['quantity'] = $quantity;
            $item['sale_price'] = $salePrice;
            $item['remaining_quantity'] = $quantity;
            $item['shipped_quantity'] = 0;
            if (isset($item['amount']) === false) {
                $item['amount'] = bcmul($quantity, $salePrice, 2);
            }
            BizPlanItem::create($item);
        }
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
     * 获取方案下活跃备货的总金额（已备货未出库金额）
     * 活跃备货 = status IN (0,1) 的备货记录
     * @param int $planId 方案ID
     * @return float 已备货未出库金额
     */
    public function getActivePreparedAmount($planId)
    {
        return BizStockPrepare::where('plan_id', $planId)
            ->whereIn('status', [0, 1])
            ->selectRaw('COALESCE(SUM(total_amount - shipped_amount), 0) as active_amount')
            ->value('active_amount');
    }
}
