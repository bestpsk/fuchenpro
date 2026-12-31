<?php

namespace app\service;

use app\model\BizSalesOrder;
use app\model\BizOrderItem;
use app\model\BizOperationRecord;
use app\model\BizEnterprise;
use app\model\BizStore;
use app\model\BizCardItem;
use app\model\SysUser;
use app\model\SysDept;

class PerformanceStatsService
{
    /**
     * 按部门统计业绩
     * 部门维度按单据「所属部门」全额归集（单据单部门，合计不多出）
     */
    public static function getDeptPerformance($loginUser, $startDate, $endDate)
    {
        $userIds = DataScopeService::getVisibleUserIds($loginUser);

        // 可见用户ID对应的部门（行集与历史一致，另补数据中出现的部门避免丢数）
        $userDeptMap = SysUser::whereIn('user_id', $userIds)
            ->where('del_flag', '0')
            ->pluck('dept_id', 'user_id')
            ->toArray();

        if (empty($userDeptMap)) {
            return [];
        }

        // 销售统计 - 按单据所属部门分组
        $dealQuery = BizSalesOrder::whereIn('order_status', ['1', '2', '3'])
            ->whereIn('source_type', ['0', '2'])
            ->where('create_time', '>=', $startDate . ' 00:00:00')
            ->where('create_time', '<=', $endDate . ' 23:59:59');
        DataScopeService::applyParticipantScope($dealQuery, $loginUser, 'creator_user_id', 'salesperson_ids', 'manager_ids');
        $dealStats = $dealQuery
            ->selectRaw('COALESCE(dept_id, 0) as dept_id, COUNT(DISTINCT customer_id) as deal_customer_count, COALESCE(SUM(deal_amount), 0) as deal_amount, COALESCE(SUM(paid_amount), 0) as paid_amount, COALESCE(SUM(owed_amount), 0) as owed_amount')
            ->groupBy('dept_id')
            ->get()
            ->keyBy('dept_id');

        // 支付方式统计 - 按单据所属部门分组
        $paymentQuery = BizOrderItem::join('biz_sales_order', 'biz_order_item.order_id', '=', 'biz_sales_order.order_id')
            ->whereIn('biz_sales_order.order_status', ['1', '2', '3'])
            ->whereIn('biz_sales_order.source_type', ['0', '2'])
            ->join('biz_order_item_payment as p', 'p.item_id', '=', 'biz_order_item.item_id')
            ->where('biz_sales_order.create_time', '>=', $startDate . ' 00:00:00')
            ->where('biz_sales_order.create_time', '<=', $endDate . ' 23:59:59');
        DataScopeService::applyParticipantScope($paymentQuery, $loginUser, 'biz_sales_order.creator_user_id', 'biz_sales_order.salesperson_ids', 'biz_sales_order.manager_ids');
        $paymentStats = $paymentQuery
            ->selectRaw('COALESCE(biz_sales_order.dept_id, 0) as dept_id, p.method as payment_method, COALESCE(SUM(p.amount), 0) as amount')
            ->groupBy('biz_sales_order.dept_id', 'p.method')
            ->get();

        // 赠送金额统计 - 按单据所属部门分组
        $giftQuery = BizOrderItem::join('biz_sales_order', 'biz_order_item.order_id', '=', 'biz_sales_order.order_id')
            ->whereIn('biz_sales_order.order_status', ['1', '2', '3'])
            ->whereIn('biz_sales_order.source_type', ['0', '2'])
            ->join('biz_order_item_payment as p', function($join) {
                $join->on('p.item_id', '=', 'biz_order_item.item_id')->where('p.method', '=', 'gift');
            })
            ->where('biz_sales_order.create_time', '>=', $startDate . ' 00:00:00')
            ->where('biz_sales_order.create_time', '<=', $endDate . ' 23:59:59');
        DataScopeService::applyParticipantScope($giftQuery, $loginUser, 'biz_sales_order.creator_user_id', 'biz_sales_order.salesperson_ids', 'biz_sales_order.manager_ids');
        $giftAmountStats = $giftQuery
            ->selectRaw('COALESCE(biz_sales_order.dept_id, 0) as dept_id, COALESCE(SUM(p.amount), 0) as gift_amount')
            ->groupBy('biz_sales_order.dept_id')
            ->get()
            ->keyBy('dept_id');

        // 操作记录统计 - 按记录所属部门分组
        $opQuery = BizOperationRecord::where('operation_date', '>=', $startDate)
            ->where('operation_date', '<=', $endDate);
        DataScopeService::applyParticipantScope($opQuery, $loginUser, 'operator_user_id', 'salesperson_ids', 'manager_ids');
        $operationStats = $opQuery
            ->selectRaw('COALESCE(dept_id, 0) as dept_id, COUNT(DISTINCT customer_id) as operation_customer_count')
            ->groupBy('dept_id')
            ->get()
            ->keyBy('dept_id');

        // 按部门汇总
        $deptData = [];
        $ensureDept = function ($deptId) use (&$deptData) {
            if (!isset($deptData[$deptId])) {
                $deptData[$deptId] = [
                    'deal_customer_count' => 0,
                    'deal_amount' => 0,
                    'paid_amount' => 0,
                    'owed_amount' => 0,
                    'cash_amount' => 0,
                    'card_amount' => 0,
                    'gift_amount' => 0.0,
                    'operation_customer_count' => 0,
                ];
            }
        };

        foreach (array_unique(array_values($userDeptMap)) as $deptId) {
            $ensureDept($deptId);
        }
        foreach ($dealStats as $deptId => $deal) {
            $ensureDept($deptId);
            $deptData[$deptId]['deal_customer_count'] += (int)$deal->deal_customer_count;
            $deptData[$deptId]['deal_amount'] += round((float)$deal->deal_amount, 2);
            $deptData[$deptId]['paid_amount'] += round((float)$deal->paid_amount, 2);
            $deptData[$deptId]['owed_amount'] += round((float)$deal->owed_amount, 2);
        }
        foreach ($paymentStats as $ps) {
            $deptId = $ps->dept_id;
            $ensureDept($deptId);
            if ($ps->payment_method === 'cash') {
                $deptData[$deptId]['cash_amount'] += round((float)$ps->amount, 2);
            } elseif ($ps->payment_method === 'card') {
                $deptData[$deptId]['card_amount'] += round((float)$ps->amount, 2);
            }
        }
        foreach ($giftAmountStats as $deptId => $gift) {
            $ensureDept($deptId);
            $deptData[$deptId]['gift_amount'] += (float)$gift->gift_amount;
        }
        foreach ($operationStats as $deptId => $op) {
            $ensureDept($deptId);
            $deptData[$deptId]['operation_customer_count'] += (int)$op->operation_customer_count;
        }

        // 查询部门名称
        $depts = SysDept::whereIn('dept_id', array_keys($deptData))->pluck('dept_name', 'dept_id')->toArray();

        $result = [];
        foreach ($deptData as $deptId => $data) {
            $result[] = [
                'deptId' => $deptId,
                'deptName' => $depts[$deptId] ?? '未知部门',
                'dealCustomerCount' => $data['deal_customer_count'],
                'dealAmount' => round($data['deal_amount'], 2),
                'paidAmount' => round($data['paid_amount'], 2),
                'owedAmount' => round($data['owed_amount'], 2),
                'cashAmount' => round($data['cash_amount'], 2),
                'cardAmount' => round($data['card_amount'], 2),
                'giftAmount' => round($data['gift_amount'], 2),
                'operationCustomerCount' => $data['operation_customer_count'],
            ];
        }

        usort($result, function ($a, $b) {
            return $b['dealAmount'] <=> $a['dealAmount'];
        });

        return $result;
    }

    /**
     * 按个人统计业绩
     * 金额类（成交/实收/欠款/现金/耗卡/赠送）按销售人均摊；计数类（成交客数/操作客数）按参与人（销售人+管理人）均摊；
     * 客数按「客户」维度均摊——该客户统计期内单据的参与人合并去重为 N 人，每人 1/N，保证任何维度求和=真实总数（不多出）
     */
    public static function getUserPerformance($loginUser, $startDate, $endDate)
    {
        $userIds = DataScopeService::getVisibleUserIds($loginUser);

        // 订单明细（参与人行级范围）
        $orderQuery = BizSalesOrder::whereIn('order_status', ['1', '2', '3'])
            ->whereIn('source_type', ['0', '2'])
            ->where('create_time', '>=', $startDate . ' 00:00:00')
            ->where('create_time', '<=', $endDate . ' 23:59:59');
        DataScopeService::applyParticipantScope($orderQuery, $loginUser, 'creator_user_id', 'salesperson_ids', 'manager_ids');
        $orders = $orderQuery
            ->select(['order_id', 'customer_id', 'creator_user_id', 'salesperson_ids', 'manager_ids', 'deal_amount', 'paid_amount', 'owed_amount'])
            ->get();

        // 订单归属人映射：金额归销售人、计数归参与人（销售人+管理人）
        $salesMap = [];
        $participantMap = [];
        foreach ($orders as $order) {
            $salesMap[$order->order_id] = self::salesIds($order, 'creator_user_id');
            $participantMap[$order->order_id] = self::participantIds($order, 'creator_user_id');
        }

        // 支付方式按订单聚合（现金/耗卡金额按销售人均摊）
        $paymentQuery = BizOrderItem::join('biz_sales_order', 'biz_order_item.order_id', '=', 'biz_sales_order.order_id')
            ->join('biz_order_item_payment as p', 'p.item_id', '=', 'biz_order_item.item_id')
            ->whereIn('biz_sales_order.order_status', ['1', '2', '3'])
            ->whereIn('biz_sales_order.source_type', ['0', '2'])
            ->where('biz_sales_order.create_time', '>=', $startDate . ' 00:00:00')
            ->where('biz_sales_order.create_time', '<=', $endDate . ' 23:59:59')
            ->whereIn('p.method', ['cash', 'card']);
        DataScopeService::applyParticipantScope($paymentQuery, $loginUser, 'biz_sales_order.creator_user_id', 'biz_sales_order.salesperson_ids', 'biz_sales_order.manager_ids');
        $paymentStats = $paymentQuery
            ->selectRaw('biz_sales_order.order_id, p.method as payment_method, COALESCE(SUM(p.amount), 0) as amount')
            ->groupBy('biz_sales_order.order_id', 'p.method')
            ->get();

        // 赠送金额按订单聚合（每条赠送明细金额 1/N 均摊给销售人）
        $giftQuery = BizOrderItem::join('biz_sales_order', 'biz_order_item.order_id', '=', 'biz_sales_order.order_id')
            ->whereIn('biz_sales_order.order_status', ['1', '2', '3'])
            ->whereIn('biz_sales_order.source_type', ['0', '2'])
            ->join('biz_order_item_payment as p', function($join) {
                $join->on('p.item_id', '=', 'biz_order_item.item_id')->where('p.method', '=', 'gift');
            })
            ->where('biz_sales_order.create_time', '>=', $startDate . ' 00:00:00')
            ->where('biz_sales_order.create_time', '<=', $endDate . ' 23:59:59');
        DataScopeService::applyParticipantScope($giftQuery, $loginUser, 'biz_sales_order.creator_user_id', 'biz_sales_order.salesperson_ids', 'biz_sales_order.manager_ids');
        $giftStats = $giftQuery
            ->selectRaw('biz_sales_order.order_id, COALESCE(SUM(p.amount), 0) as gift_amount')
            ->groupBy('biz_sales_order.order_id')
            ->get();

        // 操作记录明细（操作客数按客户维度均摊给参与人）
        $opQuery = BizOperationRecord::where('operation_date', '>=', $startDate)
            ->where('operation_date', '<=', $endDate);
        DataScopeService::applyParticipantScope($opQuery, $loginUser, 'operator_user_id', 'salesperson_ids', 'manager_ids');
        $opRecords = $opQuery
            ->select(['customer_id', 'operator_user_id', 'salesperson_ids', 'manager_ids'])
            ->get();

        // 份额累计
        $stats = [];
        $ensure = function ($uid) use (&$stats) {
            $uid = (int)$uid;
            if ($uid <= 0) return;
            if (!isset($stats[$uid])) {
                $stats[$uid] = [
                    'deal_customer_count' => 0.0,
                    'deal_amount' => 0.0,
                    'paid_amount' => 0.0,
                    'owed_amount' => 0.0,
                    'cash_amount' => 0.0,
                    'card_amount' => 0.0,
                    'gift_amount' => 0.0,
                    'operation_customer_count' => 0.0,
                ];
            }
        };

        // 金额按销售人均摊
        foreach ($orders as $order) {
            $sp = $salesMap[$order->order_id];
            $n = count($sp);
            if ($n === 0) continue;
            foreach ($sp as $uid) {
                $ensure($uid);
                $stats[(int)$uid]['deal_amount'] += (float)$order->deal_amount / $n;
                $stats[(int)$uid]['paid_amount'] += (float)$order->paid_amount / $n;
                $stats[(int)$uid]['owed_amount'] += (float)$order->owed_amount / $n;
            }
        }
        foreach ($paymentStats as $ps) {
            $sp = $salesMap[$ps->order_id] ?? [];
            $n = count($sp);
            if ($n === 0) continue;
            $key = $ps->payment_method === 'cash' ? 'cash_amount' : 'card_amount';
            foreach ($sp as $uid) {
                $ensure($uid);
                $stats[(int)$uid][$key] += (float)$ps->amount / $n;
            }
        }

        // 赠送金额按销售人均摊（与现金/耗卡金额同口径，保证 现金+耗卡+赠送=实付）
        foreach ($giftStats as $gs) {
            $sp = $salesMap[$gs->order_id] ?? [];
            $n = count($sp);
            if ($n === 0) continue;
            foreach ($sp as $uid) {
                $ensure($uid);
                $stats[(int)$uid]['gift_amount'] += (float)$gs->gift_amount / $n;
            }
        }

        // 成交客数按客户维度均摊（该客户所有单据参与人并集 N 人各 1/N）
        $customerParts = [];
        foreach ($orders as $order) {
            if (empty($order->customer_id)) continue;
            foreach ($participantMap[$order->order_id] as $uid) {
                $customerParts[$order->customer_id][(int)$uid] = true;
            }
        }
        foreach ($customerParts as $map) {
            $uids = array_keys($map);
            $n = count($uids);
            foreach ($uids as $uid) {
                $ensure($uid);
                $stats[$uid]['deal_customer_count'] += 1 / $n;
            }
        }

        // 操作客数按客户维度均摊
        $opCustomerParts = [];
        foreach ($opRecords as $op) {
            if (empty($op->customer_id)) continue;
            foreach (self::participantIds($op, 'operator_user_id') as $uid) {
                $opCustomerParts[$op->customer_id][(int)$uid] = true;
            }
        }
        foreach ($opCustomerParts as $map) {
            $uids = array_keys($map);
            $n = count($uids);
            foreach ($uids as $uid) {
                $ensure($uid);
                $stats[$uid]['operation_customer_count'] += 1 / $n;
            }
        }

        // 查询用户信息（显示行=可见用户集）
        $users = SysUser::whereIn('user_id', $userIds)
            ->where('del_flag', '0')
            ->select(['user_id', 'nick_name', 'dept_id'])
            ->get()
            ->keyBy('user_id');

        $deptIds = $users->pluck('dept_id')->unique()->filter()->toArray();
        $depts = SysDept::whereIn('dept_id', $deptIds)->pluck('dept_name', 'dept_id')->toArray();

        $result = [];
        foreach ($userIds as $uid) {
            $uid = (int)$uid;
            if (!isset($stats[$uid])) continue;
            $user = $users->get($uid);
            if (!$user) continue;
            $s = $stats[$uid];

            $result[] = [
                'userId' => $uid,
                'userName' => $user->nick_name,
                'deptName' => $depts[$user->dept_id] ?? '',
                'dealCustomerCount' => round($s['deal_customer_count'], 2),
                'dealAmount' => round($s['deal_amount'], 2),
                'paidAmount' => round($s['paid_amount'], 2),
                'owedAmount' => round($s['owed_amount'], 2),
                'cashAmount' => round($s['cash_amount'], 2),
                'cardAmount' => round($s['card_amount'], 2),
                'giftAmount' => round($s['gift_amount'], 2),
                'operationCustomerCount' => round($s['operation_customer_count'], 2),
            ];
        }

        usort($result, function ($a, $b) {
            return $b['dealAmount'] <=> $a['dealAmount'];
        });

        return $result;
    }

    /**
     * 按企业统计业绩（企业维度全额，仅行级范围切参与人）
     */
    public static function getEnterprisePerformance($loginUser, $startDate, $endDate)
    {
        $dealQuery = BizSalesOrder::whereIn('order_status', ['1', '2', '3'])
            ->whereIn('source_type', ['0', '2'])
            ->where('create_time', '>=', $startDate . ' 00:00:00')
            ->where('create_time', '<=', $endDate . ' 23:59:59');
        DataScopeService::applyParticipantScope($dealQuery, $loginUser, 'creator_user_id', 'salesperson_ids', 'manager_ids');
        $dealStats = $dealQuery
            ->selectRaw('enterprise_id, COUNT(DISTINCT customer_id) as deal_customer_count, COALESCE(SUM(deal_amount), 0) as deal_amount, COALESCE(SUM(paid_amount), 0) as paid_amount, COALESCE(SUM(owed_amount), 0) as owed_amount')
            ->groupBy('enterprise_id')
            ->get()
            ->keyBy('enterprise_id');

        $paymentQuery = BizOrderItem::join('biz_sales_order', 'biz_order_item.order_id', '=', 'biz_sales_order.order_id')
            ->whereIn('biz_sales_order.order_status', ['1', '2', '3'])
            ->whereIn('biz_sales_order.source_type', ['0', '2'])
            ->join('biz_order_item_payment as p', 'p.item_id', '=', 'biz_order_item.item_id')
            ->where('biz_sales_order.create_time', '>=', $startDate . ' 00:00:00')
            ->where('biz_sales_order.create_time', '<=', $endDate . ' 23:59:59');
        DataScopeService::applyParticipantScope($paymentQuery, $loginUser, 'biz_sales_order.creator_user_id', 'biz_sales_order.salesperson_ids', 'biz_sales_order.manager_ids');
        $paymentStats = $paymentQuery
            ->selectRaw('biz_sales_order.enterprise_id, p.method as payment_method, COALESCE(SUM(p.amount), 0) as amount')
            ->groupBy('biz_sales_order.enterprise_id', 'p.method')
            ->get();

        $giftQuery = BizOrderItem::join('biz_sales_order', 'biz_order_item.order_id', '=', 'biz_sales_order.order_id')
            ->whereIn('biz_sales_order.order_status', ['1', '2', '3'])
            ->whereIn('biz_sales_order.source_type', ['0', '2'])
            ->join('biz_order_item_payment as p', function($join) {
                $join->on('p.item_id', '=', 'biz_order_item.item_id')->where('p.method', '=', 'gift');
            })
            ->where('biz_sales_order.create_time', '>=', $startDate . ' 00:00:00')
            ->where('biz_sales_order.create_time', '<=', $endDate . ' 23:59:59');
        DataScopeService::applyParticipantScope($giftQuery, $loginUser, 'biz_sales_order.creator_user_id', 'biz_sales_order.salesperson_ids', 'biz_sales_order.manager_ids');
        $giftAmountStats = $giftQuery
            ->selectRaw('biz_sales_order.enterprise_id, COALESCE(SUM(p.amount), 0) as gift_amount')
            ->groupBy('biz_sales_order.enterprise_id')
            ->get()
            ->keyBy('enterprise_id');

        $paymentByEnterprise = [];
        foreach ($paymentStats as $ps) {
            $eid = $ps->enterprise_id;
            if (!isset($paymentByEnterprise[$eid])) {
                $paymentByEnterprise[$eid] = ['cash' => 0, 'card' => 0];
            }
            if ($ps->payment_method === 'cash') {
                $paymentByEnterprise[$eid]['cash'] = round((float)$ps->amount, 2);
            } elseif ($ps->payment_method === 'card') {
                $paymentByEnterprise[$eid]['card'] = round((float)$ps->amount, 2);
            }
        }

        $opQuery = BizOperationRecord::where('operation_date', '>=', $startDate)
            ->where('operation_date', '<=', $endDate);
        DataScopeService::applyParticipantScope($opQuery, $loginUser, 'operator_user_id', 'salesperson_ids', 'manager_ids');
        $operationStats = $opQuery
            ->selectRaw('enterprise_id, COUNT(DISTINCT customer_id) as operation_customer_count')
            ->groupBy('enterprise_id')
            ->get()
            ->keyBy('enterprise_id');

        $allEnterpriseIds = $dealStats->keys()
            ->merge($operationStats->keys())
            ->unique()
            ->values()
            ->toArray();

        if (empty($allEnterpriseIds)) {
            return [];
        }

        $enterprises = BizEnterprise::whereIn('enterprise_id', $allEnterpriseIds)
            ->select(['enterprise_id', 'enterprise_name'])
            ->get()
            ->keyBy('enterprise_id');

        $result = [];
        foreach ($allEnterpriseIds as $eid) {
            $deal = $dealStats->get($eid);
            $op = $operationStats->get($eid);
            $enterprise = $enterprises->get($eid);
            $payment = $paymentByEnterprise[$eid] ?? ['cash' => 0, 'card' => 0];
            $giftAmountItem = $giftAmountStats->get($eid);

            $result[] = [
                'enterpriseId' => $eid,
                'enterpriseName' => $enterprise ? $enterprise->enterprise_name : ($deal ? ($deal->enterprise_name ?? '未知企业') : '未知企业'),
                'dealCustomerCount' => $deal ? (int)$deal->deal_customer_count : 0,
                'dealAmount' => $deal ? round((float)$deal->deal_amount, 2) : 0,
                'paidAmount' => $deal ? round((float)$deal->paid_amount, 2) : 0,
                'owedAmount' => $deal ? round((float)$deal->owed_amount, 2) : 0,
                'cashAmount' => $payment['cash'],
                'cardAmount' => $payment['card'],
                'giftAmount' => $giftAmountItem ? round((float)$giftAmountItem->gift_amount, 2) : 0,
                'operationCustomerCount' => $op ? (int)$op->operation_customer_count : 0,
            ];
        }

        usort($result, function ($a, $b) {
            return $b['dealAmount'] <=> $a['dealAmount'];
        });

        return $result;
    }

    /**
     * 按门店统计业绩（门店维度全额，仅行级范围切参与人）
     */
    public static function getStorePerformance($loginUser, $startDate, $endDate)
    {
        $dealQuery = BizSalesOrder::whereIn('order_status', ['1', '2', '3'])
            ->whereIn('source_type', ['0', '2'])
            ->where('create_time', '>=', $startDate . ' 00:00:00')
            ->where('create_time', '<=', $endDate . ' 23:59:59');
        DataScopeService::applyParticipantScope($dealQuery, $loginUser, 'creator_user_id', 'salesperson_ids', 'manager_ids');
        $dealStats = $dealQuery
            ->selectRaw('store_id, enterprise_id, COUNT(DISTINCT customer_id) as deal_customer_count, COALESCE(SUM(deal_amount), 0) as deal_amount, COALESCE(SUM(paid_amount), 0) as paid_amount, COALESCE(SUM(owed_amount), 0) as owed_amount')
            ->groupBy('store_id', 'enterprise_id')
            ->get();

        $paymentQuery = BizOrderItem::join('biz_sales_order', 'biz_order_item.order_id', '=', 'biz_sales_order.order_id')
            ->whereIn('biz_sales_order.order_status', ['1', '2', '3'])
            ->whereIn('biz_sales_order.source_type', ['0', '2'])
            ->join('biz_order_item_payment as p', 'p.item_id', '=', 'biz_order_item.item_id')
            ->where('biz_sales_order.create_time', '>=', $startDate . ' 00:00:00')
            ->where('biz_sales_order.create_time', '<=', $endDate . ' 23:59:59');
        DataScopeService::applyParticipantScope($paymentQuery, $loginUser, 'biz_sales_order.creator_user_id', 'biz_sales_order.salesperson_ids', 'biz_sales_order.manager_ids');
        $paymentStats = $paymentQuery
            ->selectRaw('biz_sales_order.store_id, p.method as payment_method, COALESCE(SUM(p.amount), 0) as amount')
            ->groupBy('biz_sales_order.store_id', 'p.method')
            ->get();

        $giftQuery = BizOrderItem::join('biz_sales_order', 'biz_order_item.order_id', '=', 'biz_sales_order.order_id')
            ->whereIn('biz_sales_order.order_status', ['1', '2', '3'])
            ->whereIn('biz_sales_order.source_type', ['0', '2'])
            ->join('biz_order_item_payment as p', function($join) {
                $join->on('p.item_id', '=', 'biz_order_item.item_id')->where('p.method', '=', 'gift');
            })
            ->where('biz_sales_order.create_time', '>=', $startDate . ' 00:00:00')
            ->where('biz_sales_order.create_time', '<=', $endDate . ' 23:59:59');
        DataScopeService::applyParticipantScope($giftQuery, $loginUser, 'biz_sales_order.creator_user_id', 'biz_sales_order.salesperson_ids', 'biz_sales_order.manager_ids');
        $giftAmountStats = $giftQuery
            ->selectRaw('biz_sales_order.store_id, COALESCE(SUM(p.amount), 0) as gift_amount')
            ->groupBy('biz_sales_order.store_id')
            ->get()
            ->keyBy('store_id');

        $paymentByStore = [];
        foreach ($paymentStats as $ps) {
            $sid = $ps->store_id;
            if (!isset($paymentByStore[$sid])) {
                $paymentByStore[$sid] = ['cash' => 0, 'card' => 0];
            }
            if ($ps->payment_method === 'cash') {
                $paymentByStore[$sid]['cash'] = round((float)$ps->amount, 2);
            } elseif ($ps->payment_method === 'card') {
                $paymentByStore[$sid]['card'] = round((float)$ps->amount, 2);
            }
        }

        $opQuery = BizOperationRecord::where('operation_date', '>=', $startDate)
            ->where('operation_date', '<=', $endDate);
        DataScopeService::applyParticipantScope($opQuery, $loginUser, 'operator_user_id', 'salesperson_ids', 'manager_ids');
        $operationStats = $opQuery
            ->selectRaw('store_id, COUNT(DISTINCT customer_id) as operation_customer_count')
            ->groupBy('store_id')
            ->get()
            ->keyBy('store_id');

        // 汇总门店数据
        $storeData = [];
        foreach ($dealStats as $ds) {
            $sid = $ds->store_id;
            if (!isset($storeData[$sid])) {
                $storeData[$sid] = [
                    'enterprise_id' => $ds->enterprise_id,
                    'deal_customer_count' => 0,
                    'deal_amount' => 0,
                    'paid_amount' => 0,
                    'owed_amount' => 0,
                ];
            }
            $storeData[$sid]['deal_customer_count'] += (int)$ds->deal_customer_count;
            $storeData[$sid]['deal_amount'] += round((float)$ds->deal_amount, 2);
            $storeData[$sid]['paid_amount'] += round((float)$ds->paid_amount, 2);
            $storeData[$sid]['owed_amount'] += round((float)$ds->owed_amount, 2);
        }

        $allStoreIds = array_keys($storeData);
        // 也加入操作记录中的门店
        foreach ($operationStats as $sid => $op) {
            if (!in_array($sid, $allStoreIds)) {
                $allStoreIds[] = $sid;
                $storeData[$sid] = [
                    'enterprise_id' => null,
                    'deal_customer_count' => 0,
                    'deal_amount' => 0,
                    'paid_amount' => 0,
                    'owed_amount' => 0,
                ];
            }
        }

        if (empty($allStoreIds)) {
            return [];
        }

        $stores = BizStore::whereIn('store_id', $allStoreIds)
            ->select(['store_id', 'store_name', 'enterprise_name'])
            ->get()
            ->keyBy('store_id');

        $result = [];
        foreach ($allStoreIds as $sid) {
            $data = $storeData[$sid] ?? null;
            $store = $stores->get($sid);
            $payment = $paymentByStore[$sid] ?? ['cash' => 0, 'card' => 0];
            $giftAmount = $giftAmountStats->get($sid);
            $op = $operationStats->get($sid);

            $result[] = [
                'storeId' => $sid,
                'storeName' => $store ? $store->store_name : '未知门店',
                'enterpriseName' => $store ? $store->enterprise_name : '',
                'dealCustomerCount' => $data ? $data['deal_customer_count'] : 0,
                'dealAmount' => $data ? round($data['deal_amount'], 2) : 0,
                'paidAmount' => $data ? round($data['paid_amount'], 2) : 0,
                'owedAmount' => $data ? round($data['owed_amount'], 2) : 0,
                'cashAmount' => $payment['cash'],
                'cardAmount' => $payment['card'],
                'giftAmount' => $giftAmount ? round((float)$giftAmount->gift_amount, 2) : 0,
                'operationCustomerCount' => $op ? (int)$op->operation_customer_count : 0,
            ];
        }

        usort($result, function ($a, $b) {
            return $b['dealAmount'] <=> $a['dealAmount'];
        });

        return $result;
    }

    /**
     * 按卡项统计业绩（卡项维度全额，仅行级范围切参与人）
     * 注：biz_operation_record 无 card_item_id 字段，operationCustomerCount 固定为 0
     */
    public static function getCardItemPerformance($loginUser, $startDate, $endDate)
    {
        // 销售统计 - 按卡项分组
        $dealQuery = BizOrderItem::join('biz_sales_order', 'biz_order_item.order_id', '=', 'biz_sales_order.order_id')
            ->whereIn('biz_sales_order.order_status', ['1', '2', '3'])
            ->whereIn('biz_sales_order.source_type', ['0', '2'])
            ->where('biz_sales_order.create_time', '>=', $startDate . ' 00:00:00')
            ->where('biz_sales_order.create_time', '<=', $endDate . ' 23:59:59')
            ->whereNotNull('biz_order_item.card_item_id')
            ->where('biz_order_item.card_item_id', '>', 0);
        DataScopeService::applyParticipantScope($dealQuery, $loginUser, 'biz_sales_order.creator_user_id', 'biz_sales_order.salesperson_ids', 'biz_sales_order.manager_ids');
        $dealStats = $dealQuery
            ->selectRaw('biz_order_item.card_item_id, COUNT(DISTINCT biz_sales_order.customer_id) as deal_customer_count, COALESCE(SUM(biz_order_item.deal_amount), 0) as deal_amount, COALESCE(SUM(biz_order_item.paid_amount), 0) as paid_amount, COALESCE(SUM(biz_order_item.owed_amount), 0) as owed_amount')
            ->groupBy('biz_order_item.card_item_id')
            ->get()
            ->keyBy('card_item_id');

        // 支付方式统计 - 按卡项分组
        $paymentQuery = BizOrderItem::join('biz_sales_order', 'biz_order_item.order_id', '=', 'biz_sales_order.order_id')
            ->whereIn('biz_sales_order.order_status', ['1', '2', '3'])
            ->whereIn('biz_sales_order.source_type', ['0', '2'])
            ->join('biz_order_item_payment as p', 'p.item_id', '=', 'biz_order_item.item_id')
            ->where('biz_sales_order.create_time', '>=', $startDate . ' 00:00:00')
            ->where('biz_sales_order.create_time', '<=', $endDate . ' 23:59:59')
            ->whereNotNull('biz_order_item.card_item_id')
            ->where('biz_order_item.card_item_id', '>', 0);
        DataScopeService::applyParticipantScope($paymentQuery, $loginUser, 'biz_sales_order.creator_user_id', 'biz_sales_order.salesperson_ids', 'biz_sales_order.manager_ids');
        $paymentStats = $paymentQuery
            ->selectRaw('biz_order_item.card_item_id, p.method as payment_method, COALESCE(SUM(p.amount), 0) as amount')
            ->groupBy('biz_order_item.card_item_id', 'p.method')
            ->get();

        // 赠送金额统计 - 按卡项分组
        $giftQuery = BizOrderItem::join('biz_sales_order', 'biz_order_item.order_id', '=', 'biz_sales_order.order_id')
            ->whereIn('biz_sales_order.order_status', ['1', '2', '3'])
            ->whereIn('biz_sales_order.source_type', ['0', '2'])
            ->join('biz_order_item_payment as p', function($join) {
                $join->on('p.item_id', '=', 'biz_order_item.item_id')->where('p.method', '=', 'gift');
            })
            ->where('biz_sales_order.create_time', '>=', $startDate . ' 00:00:00')
            ->where('biz_sales_order.create_time', '<=', $endDate . ' 23:59:59')
            ->whereNotNull('biz_order_item.card_item_id')
            ->where('biz_order_item.card_item_id', '>', 0);
        DataScopeService::applyParticipantScope($giftQuery, $loginUser, 'biz_sales_order.creator_user_id', 'biz_sales_order.salesperson_ids', 'biz_sales_order.manager_ids');
        $giftAmountStats = $giftQuery
            ->selectRaw('biz_order_item.card_item_id, COALESCE(SUM(p.amount), 0) as gift_amount')
            ->groupBy('biz_order_item.card_item_id')
            ->get()
            ->keyBy('card_item_id');

        // 汇总支付方式
        $paymentByCardItem = [];
        foreach ($paymentStats as $ps) {
            $cid = $ps->card_item_id;
            if (!isset($paymentByCardItem[$cid])) {
                $paymentByCardItem[$cid] = ['cash' => 0, 'card' => 0];
            }
            if ($ps->payment_method === 'cash') {
                $paymentByCardItem[$cid]['cash'] = round((float)$ps->amount, 2);
            } elseif ($ps->payment_method === 'card') {
                $paymentByCardItem[$cid]['card'] = round((float)$ps->amount, 2);
            }
        }

        $allCardItemIds = $dealStats->keys()->toArray();
        if (empty($allCardItemIds)) {
            return [];
        }

        // 查询卡项名称
        $cardItems = BizCardItem::whereIn('card_item_id', $allCardItemIds)
            ->select(['card_item_id', 'card_item_name'])
            ->get()
            ->keyBy('card_item_id');

        $result = [];
        foreach ($allCardItemIds as $cid) {
            $deal = $dealStats->get($cid);
            $cardItem = $cardItems->get($cid);
            $payment = $paymentByCardItem[$cid] ?? ['cash' => 0, 'card' => 0];
            $giftAmount = $giftAmountStats->get($cid);

            $result[] = [
                'cardItemId' => $cid,
                'cardItemName' => $cardItem ? $cardItem->card_item_name : '未知卡项',
                'dealCustomerCount' => $deal ? (int)$deal->deal_customer_count : 0,
                'dealAmount' => $deal ? round((float)$deal->deal_amount, 2) : 0,
                'paidAmount' => $deal ? round((float)$deal->paid_amount, 2) : 0,
                'owedAmount' => $deal ? round((float)$deal->owed_amount, 2) : 0,
                'cashAmount' => $payment['cash'],
                'cardAmount' => $payment['card'],
                'giftAmount' => $giftAmount ? round((float)$giftAmount->gift_amount, 2) : 0,
                'operationCustomerCount' => 0, // 操作记录无 card_item_id 关联，设为0
            ];
        }

        usort($result, function ($a, $b) {
            return $b['dealAmount'] <=> $a['dealAmount'];
        });

        return $result;
    }

    // 解析逗号分隔IDs字段为去重整型数组
    private static function parseIds($idsStr)
    {
        return array_values(array_unique(array_filter(array_map('intval', explode(',', (string)$idsStr)))));
    }

    // 金额类归属人：销售人（均为空回退 创建人/操作人）
    private static function salesIds($row, $fallbackField)
    {
        $ids = self::parseIds($row->salesperson_ids ?? '');
        if (empty($ids)) {
            $fallback = (int)($row->$fallbackField ?? 0);
            return $fallback > 0 ? [$fallback] : [];
        }
        return $ids;
    }

    // 计数类参与人：销售人+管理人（去重），均为空回退 创建人/操作人
    private static function participantIds($row, $fallbackField)
    {
        $ids = array_unique(array_merge(self::parseIds($row->salesperson_ids ?? ''), self::parseIds($row->manager_ids ?? '')));
        if (empty($ids)) {
            $fallback = (int)($row->$fallbackField ?? 0);
            return $fallback > 0 ? [$fallback] : [];
        }
        return array_values($ids);
    }
}
