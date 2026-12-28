<?php

namespace app\controller\statistics;

use support\Request;
use app\service\StockPrepareStatsService;
use app\service\PermissionService;
use app\common\AjaxResult;
use app\common\ExcelUtil;

/**
 * 方案执行统计控制器（原备货统计，备货单下线后按方案直出口径统计）
 */
class StockPrepareStatsController
{
    // 方案执行统计
    public function planExecution(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'statistics:prepare:list')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $params = convert_to_snake_case($request->all());
        $result = StockPrepareStatsService::getPlanExecutionStats($params);
        return AjaxResult::success($result);
    }

    // 出库率统计（按企业）
    public function shipmentRate(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'statistics:prepare:list')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $params = convert_to_snake_case($request->all());
        $result = StockPrepareStatsService::getShipmentRate($params);
        return AjaxResult::success($result);
    }

    // 导出方案执行统计
    public function exportPlanExecution(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'statistics:prepare:list')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $params = convert_to_snake_case($request->all());
        $list = StockPrepareStatsService::getPlanExecutionStats($params);

        $fields = [
            'plan_no' => ['name' => '方案编号', 'sort' => 1],
            'plan_name' => ['name' => '方案名称', 'sort' => 2],
            'enterprise_name' => ['name' => '企业名称', 'sort' => 3],
            'dept_name' => ['name' => '所属部门', 'sort' => 4],
            'salesperson_names' => ['name' => '销售人', 'sort' => 5],
            'gift_amount' => ['name' => '配赠金额', 'cellType' => 'numeric', 'sort' => 6],
            'in_flight_amount' => ['name' => '在途出库金额', 'cellType' => 'numeric', 'sort' => 7],
            'shipped_amount' => ['name' => '已出金额', 'cellType' => 'numeric', 'sort' => 8],
            'remaining_available' => ['name' => '剩余可出', 'cellType' => 'numeric', 'sort' => 9],
            'execution_rate' => ['name' => '执行率(%)', 'cellType' => 'numeric', 'sort' => 10],
        ];
        $excelUtil = new ExcelUtil();
        $excelUtil->setFields($fields);
        return $excelUtil->exportExcel($list, '方案执行统计');
    }
}
