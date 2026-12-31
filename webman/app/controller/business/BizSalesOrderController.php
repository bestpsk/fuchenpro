<?php

namespace app\controller\business;

use support\Request;
use app\service\BizSalesOrderService;
use app\service\PermissionService;
use app\service\DataScopeService;
use app\common\AjaxResult;
use app\common\TableDataInfo;
use app\common\ExcelUtil;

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
            // 归属字段兜底：未传时部门=登录人部门、销售人=登录人（兼容旧客户端）
            \app\common\AttributionDefaults::fill($data, $request->loginUser);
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
            // 操作订单扣减方案余存透支等提示信息随审核结果返回
            if (is_array($result) && !empty($result['msg'])) {
                return AjaxResult::success($result['msg']);
            }
            return AjaxResult::toAjax(is_array($result) ? ($result['result'] ? 1 : 0) : ($result ? 1 : 0));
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

    // 导出订单数据（按品项展开：每个品项一行，含现金/耗卡/赠送付款明细列）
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
        $excelUtil = new ExcelUtil();
        $excelUtil->setFields($this->getExportFields());
        return $excelUtil->exportExcel($this->buildExportRows($list), '订单数据');
    }

    // 导出字段定义：订单级字段 + 品项级付款明细字段
    private function getExportFields(): array
    {
        return [
            'order_no' => ['name' => '订单编号', 'sort' => 1],
            'source_type' => ['name' => '类别', 'readConverterExp' => '0=开单,1=操作,2=还款,3=手动', 'sort' => 2],
            'customer_name' => ['name' => '客户姓名', 'sort' => 3],
            'enterprise_name' => ['name' => '企业名称', 'sort' => 4],
            'store_name' => ['name' => '门店名称', 'sort' => 5],
            'store_dealer' => ['name' => '门店成交人', 'sort' => 6],
            'dept_name' => ['name' => '所属部门', 'sort' => 7],
            'salesperson_names' => ['name' => '销售人', 'sort' => 8],
            'manager_names' => ['name' => '管理人', 'sort' => 9],
            'package_name' => ['name' => '套餐名称', 'sort' => 10],
            'product_name' => ['name' => '品项名称', 'sort' => 11],
            'quantity' => ['name' => '次数', 'sort' => 12],
            'unit_price' => ['name' => '单次价', 'cellType' => 'numeric', 'sort' => 13],
            'item_deal_amount' => ['name' => '品项成交金额', 'cellType' => 'numeric', 'sort' => 14],
            'item_cash_amount' => ['name' => '现金金额', 'cellType' => 'numeric', 'sort' => 15],
            'item_card_amount1' => ['name' => '耗卡1', 'cellType' => 'numeric', 'sort' => 16],
            'item_card_amount2' => ['name' => '耗卡2', 'cellType' => 'numeric', 'sort' => 17],
            'item_card_amount3' => ['name' => '耗卡3', 'cellType' => 'numeric', 'sort' => 18],
            'item_gift_amount' => ['name' => '赠送金额', 'cellType' => 'numeric', 'sort' => 19],
            'item_paid_amount' => ['name' => '品项实付金额', 'cellType' => 'numeric', 'sort' => 20],
            'item_owed_amount' => ['name' => '品项欠款金额', 'cellType' => 'numeric', 'sort' => 21],
            'deal_amount' => ['name' => '订单成交金额', 'cellType' => 'numeric', 'sort' => 22],
            'paid_amount' => ['name' => '订单实付金额', 'cellType' => 'numeric', 'sort' => 23],
            'owed_amount' => ['name' => '订单欠款金额', 'cellType' => 'numeric', 'sort' => 24],
            'order_status' => ['name' => '订单状态', 'readConverterExp' => '0=待确认,1=企业已审,2=财务已审,4=已取消,5=已退款', 'sort' => 25],
            'enterprise_audit_status' => ['name' => '企业审核', 'readConverterExp' => '0=待审核,1=已审核,2=已驳回', 'sort' => 26],
            'finance_audit_status' => ['name' => '财务审核', 'readConverterExp' => '0=待审核,1=已审核,2=已驳回', 'sort' => 27],
            'refund_status' => ['name' => '退单状态', 'readConverterExp' => '0=无,1=申请中,2=企业已审,3=已生效,4=部分退款', 'sort' => 28],
            'refund_amount' => ['name' => '退款金额', 'cellType' => 'numeric', 'sort' => 29],
            'remark' => ['name' => '备注', 'sort' => 30],
            'creator_user_name' => ['name' => '开单员工', 'sort' => 31],
            'create_time' => ['name' => '创建时间', 'dateFormat' => 'Y-m-d H:i:s', 'sort' => 32],
        ];
    }

    // 订单按品项展开为导出行，每个品项携带现金/耗卡/赠送拆分金额
    private function buildExportRows(array $orders): array
    {
        $rows = [];
        foreach ($orders as $order) {
            $orderArr = is_object($order) ? $order->toArray() : $order;
            $items = $orderArr['items'] ?? [];
            if (empty($items)) {
                $rows[] = $orderArr;
                continue;
            }
            foreach ($items as $item) {
                [$cash, $card1, $card2, $card3, $gift] = $this->sumItemMethodAmounts($item);
                $rows[] = array_merge($orderArr, [
                    'product_name' => $item['product_name'] ?? '',
                    'quantity' => $item['quantity'] ?? 1,
                    'unit_price' => $item['unit_price'] ?? 0,
                    'item_deal_amount' => $item['deal_amount'] ?? 0,
                    'item_cash_amount' => $cash,
                    'item_card_amount1' => $card1,
                    'item_card_amount2' => $card2,
                    'item_card_amount3' => $card3,
                    'item_gift_amount' => $gift,
                    'item_paid_amount' => $item['paid_amount'] ?? 0,
                    'item_owed_amount' => $item['owed_amount'] ?? 0,
                ]);
            }
        }
        return $rows;
    }

    // 汇总单品项的现金/赠送金额；耗卡按固定槽位拆分为耗卡1/耗卡2/耗卡3三列（空槽位导出空单元格，旧数据无槽位按出现顺序对位）；兼容无拆分明细的旧数据（按主付款方式归类实付金额）
    private function sumItemMethodAmounts(array $item): array
    {
        $cash = 0;
        $cards = [1 => '', 2 => '', 3 => ''];
        $gift = 0;
        $details = [];
        if (!empty($item['payment_details'])) {
            $decoded = json_decode($item['payment_details'], true);
            if (is_array($decoded)) $details = $decoded;
        }
        if (!empty($details)) {
            $usedSlots = [];
            foreach ($details as $d) {
                $method = $d['method'] ?? '';
                $amount = floatval($d['amount'] ?? 0);
                if ($method === 'cash') {
                    $cash += $amount;
                } elseif ($method === 'gift') {
                    $gift += $amount;
                } elseif ($method === 'card') {
                    $slot = intval($d['slot'] ?? 0);
                    if ($slot < 1 || $slot > 3 || isset($usedSlots[$slot])) {
                        // 无槽位的旧数据按出现顺序对位到最小空闲槽位
                        $slot = 1;
                        while ($slot <= 3 && isset($usedSlots[$slot])) {
                            $slot++;
                        }
                    }
                    if ($slot >= 1 && $slot <= 3) {
                        $usedSlots[$slot] = true;
                        $cards[$slot] = number_format($amount, 2, '.', '');
                    }
                }
            }
        } elseif (!empty($item['payment_method'])) {
            $amount = floatval($item['paid_amount'] ?? 0);
            if ($item['payment_method'] === 'cash') $cash = $amount;
            elseif ($item['payment_method'] === 'card') $cards[1] = number_format($amount, 2, '.', '');
            elseif ($item['payment_method'] === 'gift') $gift = $amount;
        }
        return [round($cash, 2), $cards[1], $cards[2], $cards[3], round($gift, 2)];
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
            $status = $service->refundFinanceAudit($refundId, $auditBy, $finalAmount);
            // 部分退=订单继续生效（减量使用）；整单退=订单终结
            return AjaxResult::success($status === '5' ? '退款已生效，订单已终结' : '退款已生效，订单扣减对应数量后继续生效');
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
