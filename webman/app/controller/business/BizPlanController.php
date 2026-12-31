<?php

namespace app\controller\business;

use support\Request;
use app\service\BizPlanService;
use app\service\PermissionService;
use app\common\AjaxResult;
use app\common\TableDataInfo;
use app\common\ExcelUtil;

/**
 * 方案管理控制器
 *
 * 负责方案的增删改查、提交审核、审核通过/驳回、状态变更等功能，
 * 已审核的方案不可修改或删除
 */
class BizPlanController
{
    protected $planService;

    public function __construct()
    {
        $this->planService = new BizPlanService();
    }

    // 分页查询企业维度的方案列表
    public function enterpriseList(Request $request)
    {
        $params = convert_to_snake_case($request->all());
        $params['login_user'] = $request->loginUser;
        $result = $this->planService->selectEnterpriseList($params);
        return TableDataInfo::result($result->items(), $result->total());
    }

    // 分页查询方案列表，支持按企业、门店、状态等条件筛选
    public function list(Request $request)
    {
        $params = convert_to_snake_case($request->all());
        $params['login_user'] = $request->loginUser;
        $result = $this->planService->selectPlanList($params);
        return TableDataInfo::result($result->items(), $result->total());
    }

    // 根据ID获取方案详情
    public function getInfo(Request $request)
    {
        $parts = explode('/', $request->path());
        $planId = intval(end($parts));
        $plan = $this->planService->selectPlanById($planId);
        if (!$plan) return AjaxResult::error('方案不存在');
        // 方案数据权限：无查看权限（非相关人且数据范围不含）不可查看方案详情
        if (!$this->planService->canViewPlan($request->loginUser, $plan)) {
            return AjaxResult::error('无权查看该方案');
        }
        // 订单方案返回关联订单明细（快照+当前退款状态标记 refund_flag：已退款订单前端打"退单"tag 且禁选）
        if (is_object($plan) && isset($plan->plan_type) && $plan->plan_type === '2') {
            $orderRows = \app\model\BizPlanOrder::where('plan_id', $planId)->get();
            if ($orderRows->isNotEmpty()) {
                $currentOrders = \app\model\BizSalesOrder::whereIn('order_id', $orderRows->pluck('order_id'))
                    ->get()->keyBy('order_id');
                foreach ($orderRows as $row) {
                    $o = $currentOrders->get($row->order_id);
                    $row->refund_flag = ($o && (strval($o->order_status) === '5'
                        || floatval($o->refund_amount ?? 0) > 0
                        || in_array(strval($o->refund_status), ['1', '2', '3', '4']))) ? '1' : '0';
                }
            }
            $plan->orders = $orderRows->toArray();
        }
        return AjaxResult::success($plan);
    }

    // 查询方案额度变动流水（铁律2：变动走流水，剩余靠汇总，支持对账）
    public function listLedger(Request $request)
    {
        $parts = explode('/', $request->path());
        $planId = intval($request->get('planId', end($parts)));
        $plan = $this->planService->selectPlanById($planId);
        if (!$plan) return AjaxResult::error('方案不存在');
        // 方案数据权限：无查看权限不可查看方案流水
        if (!$this->planService->canViewPlan($request->loginUser, $plan)) {
            return AjaxResult::error('无权查看该方案流水');
        }
        $rows = \app\model\BizPlanLedger::where('plan_id', $planId)->orderBy('ledger_id', 'desc')->limit(200)->get();
        return AjaxResult::success($rows);
    }

    // 订单方案可选用的销售订单列表（财务审核通过且未被占用）
    public function listOrdersForPlan(Request $request)
    {        if (PermissionService::lacksPermi($request->loginUser, 'business:plan:add')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $params = convert_to_snake_case($request->all());
        $result = $this->planService->selectOrdersForPlan($params, $request->loginUser ?? null);
        return TableDataInfo::result($result->items(), $result->total());
    }

    // 订单方案预出货货品汇总（订单品项→卡项货品展开），供勾选/调整数量后写入方案明细
    public function orderItemsForPlan(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:plan:add')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $orderIds = $request->get('orderIds', []);
        if (is_string($orderIds)) {
            $orderIds = $orderIds === '' ? [] : explode(',', $orderIds);
        }
        $orderIds = array_filter(array_map('intval', (array)$orderIds));
        try {
            $rows = $this->planService->selectOrderItemsForPlan($orderIds);
            return AjaxResult::success($rows);
        } catch (\Throwable $e) {
            return AjaxResult::error($e->getMessage());
        }
    }

    // 新增方案，含方案明细项
    public function add(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:plan:add')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $data = convert_to_snake_case($request->post());
        $data['create_by'] = $request->loginUser->user->user_name ?? '';
        // 归属字段兜底：未传时部门=登录人部门、销售人=登录人（订单方案归属在服务层按关联订单带入）
        \app\common\AttributionDefaults::fill($data, $request->loginUser);
        try {
            $result = $this->planService->insertPlan($data, $request->loginUser);
            if (isset($result['error'])) {
                return AjaxResult::error($result['error']);
            }
            return AjaxResult::success($result, '新增成功');
        } catch (\Throwable $e) {
            return AjaxResult::error($e->getMessage() ?: '新增失败');
        }
    }

    // 剩余额度处理：退款完结（记录退款金额=剩余额度×折扣率）/ 核销完结
    public function handleRemaining(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:plan:edit')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $planId = intval($request->post('planId', 0));
        $action = (string) $request->post('action', '');
        $remark = (string) $request->post('remark', '');
        if ($planId <= 0) {
            return AjaxResult::error('参数错误');
        }
        try {
            $result = $this->planService->handleRemaining($planId, $action, $remark, $request->loginUser);
            $msg = $action === 'REFUND'
                ? '退款完结成功，退款金额' . $result['refund_amount'] . '元'
                : '核销完结成功，剩余额度已作废';
            return AjaxResult::success($result, $msg);
        } catch (\Exception $e) {
            return AjaxResult::error($e->getMessage());
        }
    }

    // 查询方案在途出库金额（已创建出库单、尚未确认出库的金额），供出货表单做额度校验
    public function inFlightAmount(Request $request)
    {
        try {
            $planId = intval($request->get('planId', $request->get('plan_id', 0)));
            if ($planId <= 0) {
                return AjaxResult::error('参数错误');
            }
            return AjaxResult::success([
                'in_flight_amount' => $this->planService->getInFlightAmount($planId),
            ]);
        } catch (\Exception $e) {
            return AjaxResult::error($e->getMessage());
        }
    }

    // 修改方案信息，已审核的方案不可修改
    public function edit(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:plan:edit')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $data = convert_to_snake_case($request->post());
        // 手工调整剩余金额：需单独权限（business:plan:adjustAmount），调整原因由服务层校验并留痕
        if (array_key_exists('remaining_amount', $data) && $data['remaining_amount'] !== '' && $data['remaining_amount'] !== null) {
            if (PermissionService::lacksPermi($request->loginUser, 'business:plan:adjustAmount')) {
                return json(['code' => 403, 'msg' => '没有调整剩余金额的操作权限']);
            }
        }
        $data['update_by'] = $request->loginUser->user->user_name ?? '';
        try {
            $result = $this->planService->updatePlan($data, $request->loginUser);
        } catch (\Throwable $e) {
            // 服务层业务校验异常原样返回（避免落进全局兜底成 Server internal error）
            return AjaxResult::error($e->getMessage() ?: '修改失败');
        }
        if (!$result) {
            return AjaxResult::error('修改失败，方案已审核不可修改');
        }
        return AjaxResult::success(null, '修改成功');
    }

    // 批量删除方案，已审核的方案不可删除
    public function remove(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:plan:remove')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $planIds = $request->input('planIds', '');
        if (!is_array($planIds)) {
            $planIds = explode(',', $planIds);
        }
        $planIds = array_map('intval', array_filter($planIds));
        $result = $this->planService->deletePlanByIds($planIds);
        if (!$result) {
            return AjaxResult::error('删除失败，已审核的方案不可删除');
        }
        return AjaxResult::success(null, '删除成功');
    }

    // 提交方案审核
    public function submitAudit(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:plan:audit')) { return json(['code' => 403, 'msg' => '没有操作权限']); }
        $parts = explode('/', $request->path());
        $planId = intval(end($parts));
        $submitBy = $request->loginUser->user->user_name ?? '';
        $result = $this->planService->submitAudit($planId, $submitBy);
        if (!$result) {
            return AjaxResult::error('提交审核失败');
        }
        return AjaxResult::success(null, '提交审核成功');
    }

    // 审核方案（通过或驳回）
    public function audit(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:plan:audit')) { return json(['code' => 403, 'msg' => '没有操作权限']); }
        $data = convert_to_snake_case($request->post());
        $data['audit_by'] = $request->loginUser->user->user_name ?? '';
        $result = $this->planService->audit($data);
        if (!$result) {
            return AjaxResult::error('审核失败');
        }
        return AjaxResult::success(null, '审核成功');
    }

    // 财务关闭审核：已审核方案回已驳回，可修改后重新提交审核
    public function closeAudit(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:plan:closeAudit')) { return json(['code' => 403, 'msg' => '没有操作权限']); }
        $parts = explode('/', $request->path());
        $planId = intval(end($parts));
        try {
            $result = $this->planService->closeAuditPlan($planId, $request->loginUser);
            return $result ? AjaxResult::success(null, '已关闭审核，方案可修改后重新提交') : AjaxResult::error('关闭审核失败');
        } catch (\Throwable $e) {
            return AjaxResult::error($e->getMessage());
        }
    }

    // 变更方案状态
    public function changeStatus(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:plan:edit')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $data = convert_to_snake_case($request->post());
        $planId = intval($data['plan_id'] ?? 0);
        $status = $data['status'] ?? '';
        $statusChangeBy = $request->loginUser->user->user_name ?? '';
        $result = $this->planService->changeStatus($planId, $status, $statusChangeBy);
        return AjaxResult::toAjax($result ? 1 : 0);
    }

    // 导出方案数据：一个工作簿两个分表（方案汇总 + 配赠明细），便于与合作企业核对对账
    public function export(Request $request)
    {
        $params = convert_to_snake_case($request->all());
        $params['login_user'] = $request->loginUser;
        $params['pageSize'] = 10000;
        $result = $this->planService->selectPlanList($params);
        $plans = $result->items();

        // 分表一：方案汇总
        $summaryFields = [
            'plan_no' => ['name' => '方案编号', 'sort' => 1],
            'plan_name' => ['name' => '方案名称', 'sort' => 2],
            'enterprise_name' => ['name' => '企业名称', 'sort' => 3],
            'plan_type' => ['name' => '方案类型', 'readConverterExp' => '1=预付方案,2=订单方案', 'sort' => 4],
            'commission_rate' => ['name' => '分成比例(%)', 'sort' => 5],
            'plan_amount' => ['name' => '方案金额', 'sort' => 6],
            'gift_amount' => ['name' => '配赠金额', 'sort' => 7],
            'shipped_amount' => ['name' => '已出金额', 'sort' => 8],
            'remaining_amount' => ['name' => '剩余金额', 'sort' => 9],
            'audit_status' => ['name' => '审核状态', 'readConverterExp' => '0=草稿,1=待审核,2=已审核,3=已完成,4=已驳回', 'sort' => 10],
            'create_time' => ['name' => '创建时间', 'dateFormat' => 'Y-m-d H:i:s', 'sort' => 11],
        ];

        // 分表二：方案配赠明细（按方案货品逐行展开）
        $planMap = [];
        foreach ($plans as $plan) {
            $planMap[$plan->plan_id] = $plan;
        }
        $itemRows = [];
        if (!empty($planMap)) {
            $items = \app\model\BizPlanItem::whereIn('plan_id', array_keys($planMap))->orderBy('item_id')->get();
            foreach ($items as $item) {
                $plan = $planMap[$item->plan_id];
                $itemRows[] = [
                    'plan_no' => $plan->plan_no,
                    'plan_name' => $plan->plan_name,
                    'enterprise_name' => $plan->enterprise_name,
                    'product_name' => $item->product_name,
                    'supplier_name' => $item->supplier_name,
                    'unit_type' => $item->unit_type,
                    'spec' => $item->spec,
                    'quantity' => $item->quantity,
                    'sale_price' => $item->sale_price,
                    'amount' => $item->amount,
                    'shipped_quantity' => $item->shipped_quantity,
                    'remaining_quantity' => $item->remaining_quantity,
                ];
            }
        }
        $itemFields = [
            'plan_no' => ['name' => '方案编号', 'sort' => 1],
            'plan_name' => ['name' => '方案名称', 'sort' => 2],
            'enterprise_name' => ['name' => '企业名称', 'sort' => 3],
            'product_name' => ['name' => '货品名称', 'sort' => 4],
            'supplier_name' => ['name' => '供货商', 'sort' => 5],
            'unit_type' => ['name' => '单位类型', 'readConverterExp' => '1=主单位(整),2=副单位(拆)', 'sort' => 6],
            'spec' => ['name' => '规格', 'dictType' => 'biz_product_spec', 'sort' => 7],
            'quantity' => ['name' => '数量(最小单位)', 'sort' => 8],
            'sale_price' => ['name' => '单价', 'sort' => 9],
            'amount' => ['name' => '金额', 'sort' => 10],
            'shipped_quantity' => ['name' => '已出数量', 'sort' => 11],
            'remaining_quantity' => ['name' => '剩余数量', 'sort' => 12],
        ];

        $excelUtil = new ExcelUtil();
        return $excelUtil->exportMultiSheets([
            ['name' => '方案汇总', 'title' => '方案汇总', 'fields' => $summaryFields, 'list' => $plans],
            ['name' => '配赠明细', 'title' => '方案配赠明细', 'fields' => $itemFields, 'list' => $itemRows],
        ], '方案数据');
    }
}
