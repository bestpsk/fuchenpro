<?php

namespace app\controller\business;

use support\Request;
use app\service\BizSalesOrderService;
use app\service\PermissionService;
use app\service\DataScopeService;
use app\common\AjaxResult;
use app\common\TableDataInfo;
use app\common\ExcelUtil;
use app\model\BizSalesOrder;

/**
 * 销售订单控制器
 *
 * 负责销售订单的增删改查、企业审核和财务审核等功能，
 * 订单创建时自动关联客户套餐并生成操作记录
 */
class BizSalesOrderController
{
    // 分页查询销售订单列表，支持按客户、企业、门店、状态等条件筛选
    public function list(Request $request)
    {
        // 订单列表接口被销售开单/订单管理/财务退单审核三个菜单入口共用，任一权限通过即可
        if (PermissionService::lacksPermi($request->loginUser, 'business:sales:list') && PermissionService::lacksPermi($request->loginUser, 'business:order:list') && PermissionService::lacksPermi($request->loginUser, 'finance:refundAudit:list')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $service = new BizSalesOrderService();
        $params = convert_to_snake_case($request->all());
        $params['login_user'] = $request->loginUser;
        $result = $service->selectOrderList($params);
        return TableDataInfo::result($result->items(), $result->total());
    }

    // 根据ID获取订单详情，还款/操作订单附带关联记录（编辑表单回显用）
    public function getInfo(Request $request)
    {
        // 详情查询权限与列表入口对应（销售开单/订单管理/财务退单审核），任一权限通过即可
        if (PermissionService::lacksPermi($request->loginUser, 'business:sales:query') && PermissionService::lacksPermi($request->loginUser, 'business:order:query') && PermissionService::lacksPermi($request->loginUser, 'finance:refundAudit:list')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $parts = explode('/', $request->path());
        $orderId = intval(end($parts));
        $service = new BizSalesOrderService();
        $order = $service->selectOrderById($orderId);
        if (!$order) return AjaxResult::error('订单不存在');

        // 行级数据范围：非管理员仅可查看可见用户创建的订单（与列表口径一致）
        $loginUser = $request->loginUser;
        if (!$loginUser->isAdmin()) {
            $visibleUserIds = DataScopeService::getVisibleUserIds($loginUser);
            if (!in_array(intval($order->creator_user_id), array_map('intval', $visibleUserIds))) {
                return AjaxResult::error('没有权限查看该订单');
            }
        }

        if ($order->source_type === '2') {
            $order->repayment = \app\model\BizRepaymentRecord::where('repayment_order_id', $orderId)->first();
        } elseif ($order->source_type === '1') {
            $order->operation_record = \app\model\BizOperationRecord::where('order_id', $orderId)->first();
        }
        // 附带最近一次退单记录与换算明细（详情/退单审核对话框共用）
        if ($order->refund_status && $order->refund_status !== '0') {
            $order->refund = \app\model\BizOrderRefund::with('items')
                ->where('order_id', $orderId)
                ->whereIn('status', ['0', '1', '2'])
                ->orderBy('refund_id', 'desc')
                ->first();
        }
        return AjaxResult::success($order);
    }

    // 新增销售订单，包含订单明细项，自动填充创建人信息并记录错误日志
    public function add(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:sales:add')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        try {
            $data = convert_to_snake_case($request->post());
            $items = $data['items'] ?? [];
            unset($data['items']);
            $data['create_by'] = $request->loginUser->user->user_name ?? '';
            $data['creator_user_id'] = $request->loginUser->user->user_id ?? 0;
            $data['creator_user_name'] = $request->loginUser->user->nick_name ?? $request->loginUser->user->user_name ?? '';
            $service = new BizSalesOrderService();
            $result = $service->insertOrder($data, $items);
            return AjaxResult::toAjax($result ? 1 : 0);
        } catch (\Throwable $e) {
            \support\Log::error('销售开单失败', [
                'message' => $e->getMessage(),
                'code' => $e->getCode(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
                'post_data' => $request->post()
            ]);
            return AjaxResult::error('开单失败，请稍后重试', 500);
        }
    }

    // 修改销售订单及明细项，自动填充更新人信息
    public function edit(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:sales:edit')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        try {
            $data = convert_to_snake_case($request->post());
            $items = $data['items'] ?? [];
            unset($data['items']);
            $data['update_by'] = $request->loginUser->user->user_name ?? '';
            $service = new BizSalesOrderService();
            $result = $service->updateOrder($data, $items);
            return AjaxResult::toAjax($result ? 1 : 0);
        } catch (\Throwable $e) {
            return AjaxResult::error($e->getMessage());
        }
    }

    // 批量删除销售订单
    public function remove(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:sales:remove')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $orderIds = $request->input('orderIds');
        if (empty($orderIds)) {
            $parts = explode('/', $request->path());
            $orderIds = end($parts);
        }
        $orderIds = explode(',', $orderIds);
        $orderIds = array_map('intval', array_filter($orderIds));
        $service = new BizSalesOrderService();
        $result = $service->deleteOrderByIds($orderIds, $request->loginUser);
        return AjaxResult::toAjax($result ? 1 : 0);
    }

    // 企业审核销售订单
    public function enterpriseAudit(Request $request)
    {
        try {
            if (PermissionService::lacksPermi($request->loginUser, 'business:sales:enterpriseAudit') && PermissionService::lacksPermi($request->loginUser, 'business:order:enterpriseAudit')) { return json(['code' => 403, 'msg' => '没有操作权限']); }
            $orderId = $request->post('orderId');
            $action = $request->post('action', 'open');
            $auditBy = $request->loginUser->user->nick_name ?? $request->loginUser->user->user_name ?? '';
            $service = new BizSalesOrderService();
            $result = $service->enterpriseAudit($orderId, $auditBy, $action);
            return AjaxResult::toAjax($result ? 1 : 0);
        } catch (\Throwable $e) {
            return AjaxResult::error($e->getMessage());
        }
    }

    // 财务审核销售订单
    public function financeAudit(Request $request)
    {
        try {
            if (PermissionService::lacksPermi($request->loginUser, 'business:sales:financeAudit') && PermissionService::lacksPermi($request->loginUser, 'business:order:financeAudit')) { return json(['code' => 403, 'msg' => '没有操作权限']); }
            $orderId = $request->post('orderId');
            $action = $request->post('action', 'open');
            $auditBy = $request->loginUser->user->nick_name ?? $request->loginUser->user->user_name ?? '';
            $service = new BizSalesOrderService();
            $result = $service->financeAudit($orderId, $auditBy, $action);
            return AjaxResult::toAjax($result ? 1 : 0);
        } catch (\Throwable $e) {
            return AjaxResult::error($e->getMessage());
        }
    }

    public function cancel(Request $request)
    {
        try {
            if (PermissionService::lacksPermi($request->loginUser, 'business:sales:cancel') && PermissionService::lacksPermi($request->loginUser, 'business:order:cancel')) { return json(['code' => 403, 'msg' => '没有操作权限']); }
            $orderId = $request->post('orderId');
            $service = new BizSalesOrderService();
            $result = $service->cancelOrder($orderId);
            if (!$result) return AjaxResult::error('取消失败，仅待确认订单可取消');
            return AjaxResult::success('取消成功');
        } catch (\Throwable $e) {
            return AjaxResult::error($e->getMessage());
        }
    }

    // 导出订单数据
    public function export(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:order:export')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $params = convert_to_snake_case($request->all());
        $params['login_user'] = $request->loginUser;
        $service = new BizSalesOrderService();
        // 导出总量上限，防止大数据量导出导致内存溢出或接口超时
        $maxExport = 5000;
        $params['page_num'] = 1;
        $params['page_size'] = 1;
        if ($service->selectOrderList($params)->total() > $maxExport) {
            return AjaxResult::error('导出数据量过大，请缩小筛选范围后重试（单次最多导出 ' . $maxExport . ' 条）');
        }
        // 覆盖前端带入的分页参数，循环分页取全量，避免导出截断
        $list = [];
        $pageNum = 1;
        while (true) {
            $params['page_num'] = $pageNum;
            $params['page_size'] = 1000;
            $result = $service->selectOrderList($params);
            $items = $result->items();
            if (empty($items)) break;
            foreach ($items as $item) {
                $list[] = $item;
            }
            if (count($list) >= $result->total()) break;
            $pageNum++;
        }
        $excelUtil = new ExcelUtil(BizSalesOrder::class);
        return $excelUtil->exportExcel($list, '订单数据');
    }

    // ==================== 退单流程 ====================

    // 重新开单：基于已退款终结的开单订单复制生成新订单（单号-R{n}，based_return_id 关联退单）
    public function reorder(Request $request)
    {
        try {
            if (PermissionService::lacksPermi($request->loginUser, 'business:sales:add')) { return json(['code' => 403, 'msg' => '没有操作权限']); }
            $orderId = intval($request->post('orderId') ?: 0);
            $operator = $request->loginUser->user->nick_name ?? $request->loginUser->user->user_name ?? '';
            $service = new BizSalesOrderService();
            $newOrderNo = $service->reorder($orderId, $operator);
            return AjaxResult::success('重新开单成功', $newOrderNo);
        } catch (\Throwable $e) {
            return AjaxResult::error($e->getMessage());
        }
    }

    // 退单换算预览：已收金额/已消耗价值/默认退款额与品项消耗明细（申请对话框打开时调用）
    public function refundCalc(Request $request)
    {
        try {
            if (PermissionService::lacksPermi($request->loginUser, 'business:order:refund')) { return json(['code' => 403, 'msg' => '没有操作权限']); }
            $orderId = $request->input('orderId') ?: $request->get('orderId');
            $service = new BizSalesOrderService();
            return AjaxResult::success($service->calcRefundAmount($orderId));
        } catch (\Throwable $e) {
            return AjaxResult::error($e->getMessage());
        }
    }

    // 申请退单：服务端重新换算并校验金额上限，创建退单记录与明细快照
    public function refundApply(Request $request)
    {
        try {
            if (PermissionService::lacksPermi($request->loginUser, 'business:order:refund')) { return json(['code' => 403, 'msg' => '没有操作权限']); }
            $data = convert_to_snake_case($request->post());
            $orderId = intval($data['order_id'] ?? 0);
            $applyBy = $request->loginUser->user->nick_name ?? $request->loginUser->user->user_name ?? '';
            $service = new BizSalesOrderService();
            $refundId = $service->applyRefund($orderId, $data, $applyBy);
            return AjaxResult::success('退单申请已提交', $refundId);
        } catch (\Throwable $e) {
            return AjaxResult::error($e->getMessage());
        }
    }

    // 退单企业审核（一审）
    public function refundEnterpriseAudit(Request $request)
    {
        try {
            if (PermissionService::lacksPermi($request->loginUser, 'business:order:refundAudit')) { return json(['code' => 403, 'msg' => '没有操作权限']); }
            $refundId = $request->post('refundId');
            $auditBy = $request->loginUser->user->nick_name ?? $request->loginUser->user->user_name ?? '';
            $service = new BizSalesOrderService();
            $service->refundEnterpriseAudit($refundId, $auditBy);
            return AjaxResult::success('企业审核已通过');
        } catch (\Throwable $e) {
            return AjaxResult::error($e->getMessage());
        }
    }

    // 退单财务审核（终审）：执行级联回滚并终结订单，支持最终退款额微调
    public function refundFinanceAudit(Request $request)
    {
        try {
            if (PermissionService::lacksPermi($request->loginUser, 'business:order:refundAudit')) { return json(['code' => 403, 'msg' => '没有操作权限']); }
            $refundId = $request->post('refundId');
            $finalAmount = $request->post('finalAmount');
            $auditBy = $request->loginUser->user->nick_name ?? $request->loginUser->user->user_name ?? '';
            $service = new BizSalesOrderService();
            $service->refundFinanceAudit($refundId, $auditBy, $finalAmount);
            return AjaxResult::success('退款已生效，订单已终结');
        } catch (\Throwable $e) {
            return AjaxResult::error($e->getMessage());
        }
    }

    // 撤回退单申请（申请中/企业已审可撤回）
    public function refundCancel(Request $request)
    {
        try {
            if (PermissionService::lacksPermi($request->loginUser, 'business:order:refund')) { return json(['code' => 403, 'msg' => '没有操作权限']); }
            $refundId = $request->post('refundId');
            $service = new BizSalesOrderService();
            $service->refundCancel($refundId);
            return AjaxResult::success('退单已撤回');
        } catch (\Throwable $e) {
            return AjaxResult::error($e->getMessage());
        }
    }
}
