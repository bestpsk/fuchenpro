<?php

namespace app\controller\business;

use support\Request;
use app\service\BizStockPrepareService;
use app\service\PermissionService;
use app\common\AjaxResult;
use app\common\TableDataInfo;
use app\common\ExcelUtil;
use app\model\BizStockPrepare;

class BizStockPrepareController
{
    public function list(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:stockPrepare:list')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $service = new BizStockPrepareService();
        $params = convert_to_snake_case($request->all());
        $params['login_user'] = $request->loginUser;
        $result = $service->selectPrepareList($params);
        return TableDataInfo::result($result->items(), $result->total());
    }

    public function getInfo(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:stockPrepare:query')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $parts = explode('/', $request->path());
        $prepareId = intval(end($parts));
        $service = new BizStockPrepareService();
        $prepare = $service->selectPrepareById($prepareId);
        if (!$prepare) return AjaxResult::error('备货记录不存在');
        return AjaxResult::success($prepare);
    }

    public function createStockOut(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:stockPrepare:createStockOut')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $prepareId = intval($request->input('prepareId', 0));
        $items = $request->input('items', []);
        // 统一转 snake_case，与 BizStockTransferController 约定一致
        $items = convert_to_snake_case($items);
        $warehouseId = $request->input('warehouseId');
        if (!$prepareId) return AjaxResult::error('备货ID不能为空');
        if (empty($items)) return AjaxResult::error('出库明细不能为空');
        $service = new BizStockPrepareService();
        $result = $service->createStockOutFromPrepare($prepareId, $items, $warehouseId, $request->loginUser);
        if (!$result['success']) return AjaxResult::error($result['msg']);
        return AjaxResult::success($result['data']);
    }

    /**
     * 获取方案活跃备货金额
     */
    public function getActivePreparedAmount(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:stockPrepare:query')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $planId = $request->get('planId');
        if (empty($planId)) {
            return AjaxResult::error('方案ID不能为空');
        }
        $planService = new \app\service\BizPlanService();
        $amount = $planService->getActivePreparedAmount($planId);
        return AjaxResult::success(['activePreparedAmount' => $amount]);
    }

    /**
     * 查询可备货订单列表（已财务审核且未备货）
     */
    public function orderListForPrepare(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:stockPrepare:query')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $params = convert_to_snake_case($request->all());
        $loginUser = $request->loginUser;
        $service = new BizStockPrepareService();
        $result = $service->selectOrderListForPrepare($params, $loginUser);
        return TableDataInfo::result($result->items(), $result->total());
    }

    /**
     * 根据订单创建备货
     */
    public function createFromOrder(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:stockPrepare:edit')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $orderId = $request->post('orderId');
        if (empty($orderId)) {
            return AjaxResult::error('订单ID不能为空');
        }
        $service = new BizStockPrepareService();
        try {
            $result = $service->createFromOrder($orderId, $request->loginUser);
            return AjaxResult::success($result);
        } catch (\Throwable $e) {
            return AjaxResult::error($e->getMessage());
        }
    }

    /**
     * 批量根据订单创建备货
     */
    public function batchCreateFromOrder(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:stockPrepare:edit')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $orderIds = $request->post('orderIds');
        if (empty($orderIds) || !is_array($orderIds)) {
            return AjaxResult::error('请选择订单');
        }
        $service = new BizStockPrepareService();
        $result = $service->batchCreateFromOrder($orderIds, $request->loginUser);
        return AjaxResult::success($result);
    }

    /**
     * 从方案创建备货记录
     */
    public function createFromPlan(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:plan:edit')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $planId = $request->post('planId');
        $items = $request->post('items');

        if (empty($planId)) {
            return AjaxResult::error('方案ID不能为空');
        }
        if (empty($items) || !is_array($items)) {
            return AjaxResult::error('备货明细不能为空');
        }

        // 校验每个 item
        foreach ($items as $item) {
            if (empty($item['productId'])) {
                return AjaxResult::error('货品ID不能为空');
            }
            if (empty($item['quantity']) || $item['quantity'] <= 0) {
                return AjaxResult::error('备货数量必须大于0');
            }
        }

        $service = new BizStockPrepareService();
        try {
            $result = $service->createFromPlan($planId, $items, $request->loginUser);
            return $result ? AjaxResult::success('方案备货创建成功') : AjaxResult::error('方案备货创建失败');
        } catch (\Throwable $e) {
            return AjaxResult::error($e->getMessage());
        }
    }

    // 导出备货数据
    public function export(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:stockPrepare:export')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $params = convert_to_snake_case($request->all());
        $params['login_user'] = $request->loginUser;
        $service = new BizStockPrepareService();
        // 循环分页取全量，避免单页上限导致导出截断
        $list = [];
        $pageNum = 1;
        while (true) {
            $params['page_num'] = $pageNum;
            $params['page_size'] = 1000;
            $result = $service->selectPrepareList($params);
            $items = $result->items();
            if (empty($items)) break;
            foreach ($items as $item) {
                $list[] = $item;
            }
            if (count($list) >= $result->total()) break;
            $pageNum++;
        }
        $excelUtil = new ExcelUtil(BizStockPrepare::class);
        return $excelUtil->exportExcel($list, '备货数据');
    }

    // 取消备货（仅未出库可取消）
    public function cancel(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:stockPrepare:edit')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $prepareId = $request->input('prepareId');
        if (!$prepareId) {
            return AjaxResult::error('缺少备货ID');
        }
        $service = new BizStockPrepareService();
        $result = $service->cancelPrepare($prepareId, $request->loginUser);
        return $result['success'] ? AjaxResult::success($result['msg']) : AjaxResult::error($result['msg']);
    }

    // 提交审核（草稿→待企业审）
    public function submit(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:stockPrepare:edit')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $prepareId = $request->input('prepareId');
        if (!$prepareId) {
            return AjaxResult::error('缺少备货ID');
        }
        $service = new BizStockPrepareService();
        $result = $service->submitPrepare($prepareId, $request->loginUser);
        return $result['success'] ? AjaxResult::success($result['msg']) : AjaxResult::error($result['msg']);
    }

    // 企业审核（通过→待财务审；驳回→草稿）
    public function enterpriseAudit(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:stockPrepare:enterpriseAudit')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $prepareId = $request->input('prepareId');
        $action = $request->input('action', 'approve');
        $reason = $request->input('reason', '');
        if (!$prepareId) {
            return AjaxResult::error('缺少备货ID');
        }
        if (!in_array($action, ['approve', 'reject'])) {
            return AjaxResult::error('审核动作参数错误');
        }
        $service = new BizStockPrepareService();
        $result = $service->enterpriseAuditPrepare($prepareId, $action, $reason, $request->loginUser);
        return $result['success'] ? AjaxResult::success($result['msg']) : AjaxResult::error($result['msg']);
    }

    // 财务审核（通过→可出库；驳回→草稿）
    public function financeAudit(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:stockPrepare:financeAudit')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $prepareId = $request->input('prepareId');
        $action = $request->input('action', 'approve');
        $reason = $request->input('reason', '');
        if (!$prepareId) {
            return AjaxResult::error('缺少备货ID');
        }
        if (!in_array($action, ['approve', 'reject'])) {
            return AjaxResult::error('审核动作参数错误');
        }
        $service = new BizStockPrepareService();
        $result = $service->financeAuditPrepare($prepareId, $action, $reason, $request->loginUser);
        return $result['success'] ? AjaxResult::success($result['msg']) : AjaxResult::error($result['msg']);
    }

    // 编辑备货货品实际数量（仅草稿状态）
    public function updateProducts(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:stockPrepare:edit')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $prepareId = $request->input('prepareId');
        $items = $request->input('items', []);
        $items = convert_to_snake_case($items);
        if (!$prepareId) {
            return AjaxResult::error('缺少备货ID');
        }
        $service = new BizStockPrepareService();
        $result = $service->updatePrepareProducts($prepareId, $items, $request->loginUser);
        return $result['success'] ? AjaxResult::success($result['msg']) : AjaxResult::error($result['msg']);
    }

    // 编辑方案备货明细（仅草稿状态；总额超剩余配货额度时需填调整原因）
    // 注意：明细键名与 createFromPlan 一致使用 camelCase（productId/planItemId/unitType/quantity），
    // 不做 snake_case 转换，否则 buildPlanPrepareItems 取不到键
    public function updatePlanItems(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:stockPrepare:edit')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $prepareId = $request->input('prepareId');
        $items = $request->input('items', []);
        $adjustReason = (string) $request->input('adjustReason', '');
        if (!$prepareId) {
            return AjaxResult::error('缺少备货ID');
        }
        $service = new BizStockPrepareService();
        $result = $service->updatePlanPrepareItems($prepareId, $items, $adjustReason, $request->loginUser);
        return $result['success'] ? AjaxResult::success($result['msg']) : AjaxResult::error($result['msg']);
    }

    // 编辑关联订单（仅草稿状态，全量替换后重新汇总）
    public function updateOrders(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:stockPrepare:edit')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $prepareId = $request->input('prepareId');
        $orderIds = $request->input('orderIds', []);
        if (!$prepareId) {
            return AjaxResult::error('缺少备货ID');
        }
        if (empty($orderIds) || !is_array($orderIds)) {
            return AjaxResult::error('请选择关联订单');
        }
        $service = new BizStockPrepareService();
        $result = $service->updatePrepareOrders($prepareId, $orderIds, $request->loginUser);
        return $result['success'] ? AjaxResult::success($result['msg']) : AjaxResult::error($result['msg']);
    }

    // 欠款快捷处理（仅草稿状态：ratio=按欠款比例扣减 no_ship=欠款订单整单不发 ship_all=忽略全部照发）
    public function debtQuickAdjust(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:stockPrepare:edit')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $prepareId = $request->input('prepareId');
        $action = $request->input('action');
        $reason = $request->input('reason', '');
        if (!$prepareId) {
            return AjaxResult::error('缺少备货ID');
        }
        if (!in_array($action, ['ratio', 'no_ship', 'ship_all'])) {
            return AjaxResult::error('操作类型参数错误');
        }
        $service = new BizStockPrepareService();
        $result = $service->debtQuickAdjust($prepareId, $action, $reason, $request->loginUser);
        return $result['success'] ? AjaxResult::success($result['msg']) : AjaxResult::error($result['msg']);
    }

    // 删除备货（仅已取消状态可删除）
    public function delete(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:stockPrepare:remove')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $parts = explode('/', $request->path());
        $prepareId = intval(end($parts));
        if (!$prepareId) return AjaxResult::error('缺少备货ID');
        $service = new BizStockPrepareService();
        $result = $service->deletePrepareByIds([$prepareId]);
        return $result['success'] ? AjaxResult::success($result['msg']) : AjaxResult::error($result['msg']);
    }
}
