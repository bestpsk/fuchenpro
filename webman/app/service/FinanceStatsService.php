<?php

namespace app\service;

use app\model\BizSalesOrder;
use app\model\BizOrderItem;
use support\Db;

/**
 * 财务统计服务
 *
 * 提供应收账款、账龄分析、支付方式占比、回款率统计
 * 所有方法统一支持 $filter 参数（enterprise_id/store_id/creator_user_id/date_start/date_end）
 */
class FinanceStatsService
{
    /**
     * 应收账款统计（按企业/门店分组）
     *
     * @param array $filter 筛选条件
     * @return array 含 list（明细）和 total（合计）
     */
    public static function getReceivableStats($filter = [])
    {
        $query = BizSalesOrder::where('owed_amount', '>', 0)
            ->whereIn('order_status', ['1', '2', '3'])
            ->whereIn('source_type', ['0', '2']);

        self::applyFilter($query, $filter);

        $orders = $query->select(['order_id', 'enterprise_id', 'enterprise_name', 'store_id', 'store_name',
                                   'creator_user_id', 'creator_user_name', 'salesperson_ids', 'salesperson_names',
                                   'owed_amount', 'deal_amount', 'paid_amount', 'create_time'])
            ->orderBy('create_time', 'asc')
            ->get();

        // 按销售人均摊（多销售人时金额与单数各 1/N，保证求和=真实总数不多出）
        $rows = [];
        foreach ($orders as $order) {
            // 销售人ID与姓名按位置对应、按ID去重
            $ids = array_map('intval', explode(',', (string)$order->salesperson_ids));
            $names = array_map('trim', explode(',', (string)$order->salesperson_names));
            $salespersons = [];
            foreach ($ids as $i => $spId) {
                if ($spId <= 0) continue;
                if (!isset($salespersons[$spId])) {
                    $salespersons[$spId] = $names[$i] ?? (string)$order->creator_user_name;
                }
            }
            if (empty($salespersons)) {
                $salespersons = [(int)$order->creator_user_id => (string)$order->creator_user_name];
            }
            $n = count($salespersons);
            foreach ($salespersons as $spId => $spName) {
                if ($spId <= 0) continue;
                $key = $order->enterprise_id . '_' . $order->store_id . '_' . $spId;
                if (!isset($rows[$key])) {
                    $rows[$key] = [
                        'enterprise_id' => $order->enterprise_id,
                        'enterprise_name' => $order->enterprise_name,
                        'store_id' => $order->store_id,
                        'store_name' => $order->store_name,
                        'salesperson_id' => $spId,
                        'salesperson_name' => $spName,
                        'owed_amount' => 0.0,
                        'deal_amount' => 0.0,
                        'paid_amount' => 0.0,
                        'order_count' => 0.0,
                        'last_order_time' => $order->create_time,
                    ];
                }
                $rows[$key]['owed_amount'] += (float)$order->owed_amount / $n;
                $rows[$key]['deal_amount'] += (float)$order->deal_amount / $n;
                $rows[$key]['paid_amount'] += (float)$order->paid_amount / $n;
                $rows[$key]['order_count'] += 1 / $n;
                if ((string)$order->create_time > (string)$rows[$key]['last_order_time']) {
                    $rows[$key]['last_order_time'] = $order->create_time;
                }
            }
        }

        $list = array_values($rows);
        foreach ($list as &$item) {
            $item['owed_amount'] = round($item['owed_amount'], 2);
            $item['deal_amount'] = round($item['deal_amount'], 2);
            $item['paid_amount'] = round($item['paid_amount'], 2);
            $item['order_count'] = round($item['order_count'], 2);
        }
        unset($item);

        usort($list, function ($a, $b) {
            return $b['owed_amount'] <=> $a['owed_amount'];
        });

        $totalOwed = 0;
        $totalDeal = 0;
        $totalPaid = 0;
        foreach ($list as $item) {
            $totalOwed += floatval($item['owed_amount']);
            $totalDeal += floatval($item['deal_amount']);
            $totalPaid += floatval($item['paid_amount']);
        }

        return [
            'list' => $list,
            'total' => [
                'owed_amount' => round($totalOwed, 2),
                'deal_amount' => round($totalDeal, 2),
                'paid_amount' => round($totalPaid, 2),
                'order_count' => $orders->count(),
            ],
        ];
    }

    /**
     * 账龄分析（30/60/90/90+天）
     *
     * @param array $filter 筛选条件
     * @return array 含分布统计和明细列表
     */
    public static function getAgingAnalysis($filter = [])
    {
        $query = BizSalesOrder::where('owed_amount', '>', 0)
            ->whereIn('order_status', ['1', '2', '3'])
            ->whereIn('source_type', ['0', '2']);

        self::applyFilter($query, $filter);

        $list = $query->selectRaw('order_id, order_no, customer_id, customer_name, enterprise_name, store_name,
                                   dept_name, creator_user_name, salesperson_names, manager_names,
                                   owed_amount, deal_amount, paid_amount, create_time')
            ->orderBy('create_time', 'asc')
            ->get()
            ->toArray();

        $now = time();
        $buckets = [
            ['range' => '30天内', 'min' => 0, 'max' => 30, 'count' => 0, 'amount' => 0],
            ['range' => '30-60天', 'min' => 30, 'max' => 60, 'count' => 0, 'amount' => 0],
            ['range' => '60-90天', 'min' => 60, 'max' => 90, 'count' => 0, 'amount' => 0],
            ['range' => '90天以上', 'min' => 90, 'max' => 9999, 'count' => 0, 'amount' => 0],
        ];

        foreach ($list as &$item) {
            $days = (int) floor(($now - strtotime($item['create_time'])) / 86400);
            $item['aging_days'] = $days;
            foreach ($buckets as &$bucket) {
                if ($days >= $bucket['min'] && $days < $bucket['max']) {
                    $bucket['count']++;
                    $bucket['amount'] += floatval($item['owed_amount']);
                    break;
                }
            }
        }

        foreach ($buckets as &$bucket) {
            $bucket['amount'] = round($bucket['amount'], 2);
        }

        return [
            'distribution' => $buckets,
            'list' => $list,
        ];
    }

    /**
     * 支付方式统计（现金/耗卡/赠送占比）
     *
     * @param array $filter 筛选条件
     * @return array 含分布统计
     */
    public static function getPaymentMethodStats($filter = [])
    {
        $query = BizOrderItem::join('biz_sales_order', 'biz_order_item.order_id', '=', 'biz_sales_order.order_id')
            ->join('biz_order_item_payment as p', 'p.item_id', '=', 'biz_order_item.item_id')
            ->whereIn('biz_sales_order.order_status', ['1', '2', '3'])
            ->whereIn('biz_sales_order.source_type', ['0', '2']);

        self::applyFilter($query, $filter, 'biz_sales_order');

        $list = $query->selectRaw('p.method as payment_method,
                                    SUM(p.amount) as paid_amount,
                                    COUNT(DISTINCT biz_order_item.item_id) as item_count')
            ->groupBy('p.method')
            ->get()
            ->toArray();

        $methodLabels = [
            'cash' => '现金',
            'card' => '耗卡',
            'gift' => '赠送',
        ];

        $result = [];
        $totalAmount = 0;
        foreach ($list as $item) {
            $method = $item['payment_method'] ?: 'cash';
            $paidAmount = round(floatval($item['paid_amount']), 2);
            $result[] = [
                'method' => $method,
                'label' => $methodLabels[$method] ?? $method,
                'deal_amount' => $paidAmount,
                'paid_amount' => $paidAmount,
                'item_count' => (int) $item['item_count'],
            ];
            $totalAmount += $paidAmount;
        }

        // 计算占比
        foreach ($result as &$item) {
            $item['rate'] = $totalAmount > 0 ? round(($item['deal_amount'] / $totalAmount) * 100, 2) : 0;
        }

        return [
            'list' => $result,
            'total_amount' => round($totalAmount, 2),
        ];
    }

    /**
     * 回款率统计（实付/成交）
     *
     * @param array $filter 筛选条件
     * @return array 含总体回款率和按企业分组列表
     */
    public static function getCollectionRate($filter = [])
    {
        $query = BizSalesOrder::whereIn('order_status', ['1', '2', '3'])
            ->whereIn('source_type', ['0', '2']);

        self::applyFilter($query, $filter);

        // 按企业分组
        $list = $query->selectRaw('enterprise_id, enterprise_name,
                                    SUM(deal_amount) as deal_amount,
                                    SUM(paid_amount) as paid_amount,
                                    SUM(owed_amount) as owed_amount,
                                    COUNT(*) as order_count')
            ->groupBy('enterprise_id', 'enterprise_name')
            ->orderBy('deal_amount', 'desc')
            ->get()
            ->toArray();

        $totalDeal = 0;
        $totalPaid = 0;
        $totalOwed = 0;
        foreach ($list as &$item) {
            $deal = floatval($item['deal_amount']);
            $paid = floatval($item['paid_amount']);
            $item['collection_rate'] = $deal > 0 ? round(($paid / $deal) * 100, 2) : 0;
            $item['deal_amount'] = round($deal, 2);
            $item['paid_amount'] = round($paid, 2);
            $item['owed_amount'] = round(floatval($item['owed_amount']), 2);
            $totalDeal += $deal;
            $totalPaid += $paid;
            $totalOwed += floatval($item['owed_amount']);
        }

        return [
            'list' => $list,
            'total' => [
                'deal_amount' => round($totalDeal, 2),
                'paid_amount' => round($totalPaid, 2),
                'owed_amount' => round($totalOwed, 2),
                'collection_rate' => $totalDeal > 0 ? round(($totalPaid / $totalDeal) * 100, 2) : 0,
            ],
        ];
    }

    /**
     * 应用筛选条件（私有方法，复用）
     *
     * @param mixed $query 查询构造器
     * @param array $filter 筛选条件
     * @param string $prefix 表前缀（join 时使用）
     */
    private static function applyFilter($query, $filter, $prefix = '')
    {
        $field = function ($name) use ($prefix) {
            return $prefix ? "{$prefix}.{$name}" : $name;
        };

        if (!empty($filter['enterprise_id'])) {
            $query->where($field('enterprise_id'), $filter['enterprise_id']);
        }
        if (!empty($filter['store_id'])) {
            $query->where($field('store_id'), $filter['store_id']);
        }
        if (!empty($filter['creator_user_id'])) {
            // 人员筛选按「销售人」归属（salesperson_ids 逗号分隔，支持多销售人单据）
            $query->whereRaw('FIND_IN_SET(?, ' . $field('salesperson_ids') . ')', [$filter['creator_user_id']]);
        }
        if (!empty($filter['date_start'])) {
            $query->where($field('create_time'), '>=', $filter['date_start'] . ' 00:00:00');
        }
        if (!empty($filter['date_end'])) {
            $query->where($field('create_time'), '<=', $filter['date_end'] . ' 23:59:59');
        }
        // 数据范围过滤：非管理员按参与人（创建人/销售人/管理人任一命中可见用户）取行
        if (!empty($filter['login_user']) && !$filter['login_user']->isAdmin()) {
            DataScopeService::applyParticipantScope($query, $filter['login_user'], $field('creator_user_id'), $field('salesperson_ids'), $field('manager_ids'));
        }
    }
}
