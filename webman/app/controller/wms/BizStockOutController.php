<?php

namespace app\controller\wms;

use support\Request;
use app\service\BizStockOutService;
use app\service\PermissionService;
use app\common\AjaxResult;
use app\common\ExcelUtil;
use app\common\TableDataInfo;
use app\model\BizStockOut;

/**
 * 出库管理控制器
 *
 * 负责出库单的增删改查、确认出库和取消确认等功能，
 * 确认出库时自动扣减库存数量，已确认的出库单不可修改或删除
 */
class BizStockOutController
{
    // 分页查询出库单列表
    public function list(Request $request)
    {
        $service = new BizStockOutService();
        $params = convert_to_snake_case($request->all());
        $params['login_user'] = $request->loginUser;
        $result = $service->selectStockOutList($params);
        return TableDataInfo::result($result->items(), $result->total());
    }

    // 根据ID获取出库单详情
    public function getInfo(Request $request)
    {
        $parts = explode('/', $request->path());
        $stockOutId = intval(end($parts));
        $service = new BizStockOutService();
        $params['login_user'] = $request->loginUser;
        $stockOut = $service->selectStockOutById($stockOutId, $params);
        if (!$stockOut) return AjaxResult::error('出库单不存在');
        return AjaxResult::success($stockOut);
    }

    // 创建方案出货出库单（对企业出货）
    public function createFromPlan(Request $request)
    {
        // 出货权限：有出货权限，或为方案相关人（生成方案相关订单的销售人/管理人、企业服务人、方案归属销售人/管理人）即使无权限也可对企业出货
        if (PermissionService::lacksPermi($request->loginUser, 'wms:stockOut:add')) {
            $planId = intval($request->post('planId', $request->post('plan_id', 0)));
            $planService = new \app\service\BizPlanService();
            if (!$planService->isPlanRelatedUser($request->loginUser, $planId)) {
                return json(['code' => 403, 'msg' => '没有操作权限']);
            }
        }
        try {
            $data = convert_to_snake_case($request->post());
            $items = $data['items'] ?? [];
            if (isset($items)) {
                $items = convert_to_snake_case($items);
            }
            $shipData = $data['ship_data'] ?? [];
            if (isset($shipData)) {
                $shipData = convert_to_snake_case($shipData);
            }
            $service = new BizStockOutService();
            $result = $service->createFromPlan(
                intval($data['plan_id'] ?? 0),
                $items,
                intval($data['warehouse_id'] ?? 0) ?: null,
                $request->loginUser,
                $shipData
            );
            if (!$result['success']) return AjaxResult::error($result['msg']);
            return AjaxResult::success($result['data']);
        } catch (\Throwable $e) {
            \support\Log::error('方案出货失败: ' . $e->getMessage());
            return AjaxResult::error($e->getMessage());
        }
    }

    // 新增出库单，含出库明细项，自动填充操作人信息
    public function add(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'wms:stockOut:add')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        try {
            $data = convert_to_snake_case($request->post());
            $realName = trim($request->loginUser->user->nick_name ?? '');
            $userName = trim($request->loginUser->user->user_name ?? '');
            $data['create_by'] = $realName ?: $userName;
            $data['responsible_id'] = $request->loginUser->user->user_id;
            $data['responsible_name'] = $realName ?: $userName;
            // 归属字段兜底：未传时部门=登录人部门、销售人=登录人（方案直出的出库单在服务层按方案带入）
            \app\common\AttributionDefaults::fill($data, $request->loginUser);
            $data['login_user'] = $request->loginUser;
            if (isset($data['items'])) {
                $data['items'] = convert_to_snake_case($data['items']);
            }
            $service = new BizStockOutService();
            $result = $service->insertStockOut($data);
            return AjaxResult::toAjax($result ? 1 : 0);
        } catch (\Throwable $e) {
            \support\Log::error('出库操作失败: ' . $e->getMessage());
            return AjaxResult::error($e->getMessage() ?: '操作失败，请稍后重试');
        }
    }

    // 修改出库单及明细项，已确认的出库单不可修改
    public function edit(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'wms:stockOut:edit')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $data = convert_to_snake_case($request->post());
        $data['update_by'] = $request->loginUser->user->user_name ?? '';
        $data['login_user'] = $request->loginUser;
        if (isset($data['items'])) {
            $data['items'] = convert_to_snake_case($data['items']);
        }
        $service = new BizStockOutService();
        try {
            $result = $service->updateStockOut($data);
        } catch (\Throwable $e) {
            return AjaxResult::error($e->getMessage());
        }
        if (!$result) return AjaxResult::error('修改失败，出库单不存在或已确认');
        return AjaxResult::success();
    }

    // 批量删除出库单，已确认的出库单不可删除
    public function remove(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'wms:stockOut:remove')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $stockOutIds = $request->input('stockOutIds', '');
        if (!is_array($stockOutIds)) {
            $stockOutIds = explode(',', $stockOutIds);
        }
        $stockOutIds = array_map('intval', array_filter($stockOutIds));
        $params['login_user'] = $request->loginUser;
        $service = new BizStockOutService();
        $result = $service->deleteStockOutByIds($stockOutIds, $params);
        if (is_array($result) && empty($result['success'])) return AjaxResult::error($result['msg'] ?? '删除失败');
        if (!$result) return AjaxResult::error('删除失败，已确认的出库单不可删除');
        return AjaxResult::success();
    }

    // 确认出库，从库存中扣减出库数量
    public function confirm(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'wms:stockOut:confirm')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $parts = explode('/', $request->path());
        $id = intval(end($parts));
        $params['login_user'] = $request->loginUser;
        $params['warehouse_id'] = $request->post('warehouseId') ?: ($request->input('warehouseId') ?: null);
        $service = new BizStockOutService();
        $result = $service->confirmStockOut($id, $params);
        if (!$result['success']) return AjaxResult::error($result['msg']);
        return AjaxResult::success($result['msg']);
    }

    // 取消发货，已发货/自提完成的出库单撤回到待发货（不动库存）
    public function cancelShip(Request $request)
    {
        try {
            if (PermissionService::lacksPermi($request->loginUser, 'wms:stockOut:ship')) {
                return json(['code' => 403, 'msg' => '没有操作权限']);
            }
            $parts = explode('/', $request->path());
            $id = intval(end($parts));
            $params['login_user'] = $request->loginUser;
            $service = new BizStockOutService();
            $result = $service->cancelShipStockOut($id, $params);
            if (!$result['success']) return AjaxResult::error($result['msg']);
            return AjaxResult::success($result['msg']);
        } catch (\Throwable $e) {
            \support\Log::error('取消发货失败: ' . $e->getMessage());
            return AjaxResult::error($e->getMessage() ?: '操作失败，请稍后重试');
        }
    }

    // 出货财务审核（预付方案累计出货超预付款的出货单）：action=pass 通过 / reject 驳回，通过后方可确认出库
    public function financeAudit(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'wms:stockOut:financeAudit')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $parts = explode('/', $request->path());
        $id = intval(end($parts));
        $action = $request->post('action') ?: ($request->input('action') ?? '');
        if (!in_array($action, ['pass', 'reject'], true)) {
            return AjaxResult::error('参数错误');
        }
        $service = new BizStockOutService();
        $result = $service->financeAuditStockOut($id, $action, $request->loginUser, $request->post('remark') ?: null);
        if (!$result['success']) return AjaxResult::error($result['msg']);
        return AjaxResult::success($result['msg']);
    }

    // 取消确认出库，将已扣减的数量归还库存
    public function cancelConfirm(Request $request)
    {
        try {
            if (PermissionService::lacksPermi($request->loginUser, 'wms:stockOut:confirm')) {
                return json(['code' => 403, 'msg' => '没有操作权限']);
            }
            $parts = explode('/', $request->path());
            $id = intval(end($parts));
            $params['login_user'] = $request->loginUser;
            $service = new BizStockOutService();
            $result = $service->cancelConfirmStockOut($id, $params);
            if (!$result['success']) return AjaxResult::error($result['msg']);
            return AjaxResult::success($result['msg']);
        } catch (\Throwable $e) {
            \support\Log::error('出库操作失败: ' . $e->getMessage());
            return AjaxResult::error('操作失败，请稍后重试');
        }
    }

    public function ship(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'wms:stockOut:ship')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $parts = explode('/', $request->path());
        $id = intval(end($parts));
        $data = convert_to_snake_case($request->post());
        $data['login_user'] = $request->loginUser;
        $service = new BizStockOutService();
        $result = $service->shipStockOut($id, $data);
        if (!$result['success']) return AjaxResult::error($result['msg']);
        return AjaxResult::success($result['msg']);
    }

    public function confirmReceipt(Request $request)
    {
        try {
            if (PermissionService::lacksPermi($request->loginUser, 'wms:stockOut:receipt')) {
                return json(['code' => 403, 'msg' => '没有操作权限']);
            }
            $parts = explode('/', $request->path());
            $id = intval(end($parts));
            $params['login_user'] = $request->loginUser;
            $service = new BizStockOutService();
            $result = $service->confirmReceipt($id, $params);
            if (!$result['success']) return AjaxResult::error($result['msg']);
            return AjaxResult::success($result['msg']);
        } catch (\Throwable $e) {
            \support\Log::error('出库操作失败: ' . $e->getMessage());
            return AjaxResult::error('操作失败，请稍后重试');
        }
    }

    // 服务出库明细手动核销（登记各明细累计核销数量，重算整单核销状态）
    public function writeOff(Request $request)
    {
        try {
            if (PermissionService::lacksPermi($request->loginUser, 'wms:stockOut:confirm')) {
                return json(['code' => 403, 'msg' => '没有操作权限']);
            }
            $parts = explode('/', $request->path());
            $id = intval(end($parts));
            $data = convert_to_snake_case($request->post());
            $items = $data['items'] ?? [];
            if (isset($items)) {
                $items = convert_to_snake_case($items);
            }
            $service = new BizStockOutService();
            $result = $service->writeOffStockOut($id, $items, $request->loginUser);
            if (!$result['success']) return AjaxResult::error($result['msg']);
            return AjaxResult::success($result['msg']);
        } catch (\Throwable $e) {
            \support\Log::error('服务出库核销失败: ' . $e->getMessage());
            return AjaxResult::error('操作失败，请稍后重试');
        }
    }

    // 导出出库数据
    public function export(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'wms:stockOut:export')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $service = new BizStockOutService();
        $params = convert_to_snake_case($request->all());
        $params['login_user'] = $request->loginUser;
        // 循环分页取全量，避免单页上限导致导出截断
        $list = [];
        $pageNum = 1;
        while (true) {
            $params['page_num'] = $pageNum;
            $params['page_size'] = 1000;
            $result = $service->selectStockOutList($params);
            $items = $result->items();
            if (empty($items)) break;
            foreach ($items as $item) {
                $list[] = $item;
            }
            if (count($list) >= $result->total()) break;
            $pageNum++;
        }
        // 批量查询warehouse_name（避免N+1查询）
        $warehouseIds = [];
        foreach ($list as $item) {
            if (!empty($item->warehouse_id)) {
                $warehouseIds[] = $item->warehouse_id;
            }
        }
        $warehouseIds = array_values(array_unique($warehouseIds));
        $warehouses = \app\model\BizWarehouse::whereIn('warehouse_id', $warehouseIds)->get()->keyBy('warehouse_id');
        foreach ($list as $item) {
            if (!empty($item->warehouse_id)) {
                $warehouse = $warehouses->get($item->warehouse_id);
                $item->warehouse_name = $warehouse ? $warehouse->warehouse_name : '';
            } else {
                $item->warehouse_name = '';
            }
        }
        $excelUtil = new ExcelUtil(BizStockOut::class);
        return $excelUtil->exportExcel($list, '出库数据');
    }
}
