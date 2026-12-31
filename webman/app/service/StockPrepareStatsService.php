<?php

namespace app\service;

use app\model\BizStockOut;
use app\model\BizStockOutItem;
use app\model\BizPlan;

/**
 * 方案执行统计服务（原备货统计，备货单下线后按方案直出口径统计）
 *
 * 提供方案执行统计、出库率统计等功能
 */
class StockPrepareStatsService
{
    /**
     * 方案执行统计
     *
     * 统计各方案的配赠金额、已出金额、在途出库金额、剩余可出金额
     * 在途 = 已创建出库单、尚未确认出库（biz_stock_out status='0'）
     *
     * @param array $params 筛选参数：dept_id（所属部门）/ salesperson_id（销售人）
     * @return array 方案执行统计列表
     */
    public static function getPlanExecutionStats($params = [])
    {
        $query = BizPlan::leftJoin('biz_enterprise', 'biz_plan.enterprise_id', '=', 'biz_enterprise.enterprise_id')
            ->selectRaw('
                biz_plan.plan_id,
                biz_plan.plan_name,
                biz_plan.plan_no,
                biz_enterprise.enterprise_name,
                biz_plan.dept_name,
                biz_plan.salesperson_names,
                biz_plan.gift_amount,
                biz_plan.shipped_amount
            ')
            ->whereIn('biz_plan.audit_status', ['2', '3'])
            ->orderBy('biz_plan.create_time', 'desc')
            ->limit(50);

        // 归属维度筛选：部门精确匹配、销售人按多值列 FIND_IN_SET 匹配
        if (!empty($params['dept_id'])) {
            $query->where('biz_plan.dept_id', $params['dept_id']);
        }
        if (!empty($params['salesperson_id'])) {
            $query->whereRaw('FIND_IN_SET(?, biz_plan.salesperson_ids)', [$params['salesperson_id']]);
        }

        $list = $query->get()->toArray();

        // 批量取在途出库金额（未确认出库单，按方案汇总）
        // 口径与出货额度一致：消耗口径（实付分摊单价），服务出库不占方案额度故排除
        $inFlightMap = [];
        $planIds = array_values(array_filter(array_column($list, 'plan_id')));
        if (!empty($planIds)) {
            $outService = new \app\service\BizStockOutService();
            $rows = BizStockOutItem::query()
                ->join('biz_stock_out as so', 'so.stock_out_id', '=', 'biz_stock_out_item.stock_out_id')
                ->where('so.status', '0')
                ->where('so.stock_out_type', '!=', '5')
                ->whereIn('so.plan_id', $planIds)
                ->get(['so.plan_id', 'biz_stock_out_item.plan_item_id', 'biz_stock_out_item.quantity', 'biz_stock_out_item.sale_price']);
            foreach ($rows->groupBy('plan_id') as $pid => $group) {
                $inFlightMap[$pid] = $outService->calcItemsConsumeAmount($group);
            }
        }

        // 剩余可出金额 = 配赠金额 - 已出金额 - 在途出库金额；执行率 = 已出金额 / 配赠金额
        foreach ($list as &$item) {
            $giftAmount = floatval($item['gift_amount']);
            $shippedAmount = floatval($item['shipped_amount']);
            $inFlight = $inFlightMap[$item['plan_id']] ?? 0;
            $item['shipped_amount'] = round($shippedAmount, 2);
            $item['in_flight_amount'] = round($inFlight, 2);
            $item['remaining_available'] = round($giftAmount - $shippedAmount - $inFlight, 2);
            $item['execution_rate'] = $giftAmount > 0 ? round(($shippedAmount / $giftAmount) * 100, 2) : 0;
        }

        return $list;
    }

    /**
     * 出库率统计（按企业分组，保持企业维度聚合结构）
     *
     * 基于方案口径统计：企业下各方案的配赠金额、已出金额、剩余金额，出库率 = 已出/配赠
     *
     * @param array $params 筛选参数：start_date/end_date（日期范围）、dept_id（所属部门）、salesperson_id（销售人）
     * @return array 各企业的出库率
     */
    public static function getShipmentRate($params = [])
    {
        $startDate = $params['start_date'] ?? null;
        $endDate = $params['end_date'] ?? null;

        // 企业维度聚合不变，归属列以去重合并方式带出（一个企业可能涉及多个部门/销售人）
        $query = BizPlan::leftJoin('biz_enterprise', 'biz_plan.enterprise_id', '=', 'biz_enterprise.enterprise_id')
            ->selectRaw('
                biz_plan.enterprise_id,
                biz_enterprise.enterprise_name,
                GROUP_CONCAT(DISTINCT biz_plan.dept_name) as dept_name,
                GROUP_CONCAT(DISTINCT biz_plan.salesperson_names) as salesperson_names,
                COUNT(*) as plan_count,
                COALESCE(SUM(biz_plan.gift_amount), 0) as total_amount,
                COALESCE(SUM(biz_plan.shipped_amount), 0) as shipped_amount,
                COALESCE(SUM(biz_plan.remaining_amount), 0) as remaining_amount
            ')
            ->whereIn('biz_plan.audit_status', ['2', '3'])
            ->groupBy('biz_plan.enterprise_id', 'biz_enterprise.enterprise_name')
            ->orderBy('total_amount', 'desc');

        if ($startDate && $endDate) {
            $query->where('biz_plan.create_time', '>=', $startDate . ' 00:00:00')
                  ->where('biz_plan.create_time', '<=', $endDate . ' 23:59:59');
        }
        // 归属维度筛选：部门精确匹配、销售人按多值列 FIND_IN_SET 匹配
        if (!empty($params['dept_id'])) {
            $query->where('biz_plan.dept_id', $params['dept_id']);
        }
        if (!empty($params['salesperson_id'])) {
            $query->whereRaw('FIND_IN_SET(?, biz_plan.salesperson_ids)', [$params['salesperson_id']]);
        }

        $list = $query->get()->toArray();

        foreach ($list as &$item) {
            $item['shipment_rate'] = $item['total_amount'] > 0 ? round($item['shipped_amount'] / $item['total_amount'], 4) : 0;
        }

        return $list;
    }
}
