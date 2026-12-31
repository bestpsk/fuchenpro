<?php

namespace app\service;

use app\model\BizGoal;
use app\model\BizGoalDaily;
use app\model\BizStore;
use app\model\BizEnterprise;
use app\model\SysUser;
use app\service\DataScopeService;
use support\Db;

/**
 * 目标进度计算服务
 * 按 metric_type 聚合对应数据源，计算核心行动指标
 */
class BizGoalProgressService
{
    /**
     * 计算单个目标的完整进度
     */
    public function calculateProgress($goal)
    {
        if (!$goal) return null;

        $completed = $this->aggregateCompleted($goal);
        $targetValue = floatval($goal->target_value);

        // 日目标统计
        $today = date('Y-m-d');
        $dailyStats = $this->getDailyStats($goal, $today);

        $completionRate = $targetValue > 0 ? round($completed / $targetValue, 4) : 0;
        $diff = round($targetValue - $completed, 2);

        // 当前日均产出
        $passedDays = intval($dailyStats['passed_work_days']);
        $remainDays = intval($dailyStats['remain_work_days']);
        $currentDaily = $passedDays > 0 ? round($completed / $passedDays, 2) : 0;

        // 剩余日均需完成
        $remainDailyNeed = $remainDays > 0 ? round(($targetValue - $completed) / $remainDays, 2) : 0;

        // 月末预测完成率 = (已完成 + 剩余天数 * 当前日均) / 目标
        $forecastTotal = $completed + $remainDays * $currentDaily;
        $forecastRate = $targetValue > 0 ? round($forecastTotal / $targetValue, 4) : 0;

        // 预计达成日（按当前日均线性推算）
        $expectedAchieveDate = null;
        if ($currentDaily > 0 && $completed < $targetValue) {
            $daysNeeded = ceil(($targetValue - $completed) / $currentDaily);
            $expectedAchieveDate = date('Y-m-d', strtotime("+{$daysNeeded} days"));
        } elseif ($completed >= $targetValue && $targetValue > 0) {
            $expectedAchieveDate = $today;
        }

        return [
            'goal_id' => $goal->goal_id,
            'goal_name' => $goal->goal_name,
            'owner_type' => $goal->owner_type,
            'owner_id' => $goal->owner_id,
            'owner_name' => $goal->owner_name,
            'metric_type' => $goal->metric_type,
            'unit' => $goal->unit,
            'period_type' => $goal->period_type,
            'start_date' => $goal->start_date,
            'end_date' => $goal->end_date,
            'target_value' => $targetValue,
            'completed' => round($completed, 2),
            'diff' => $diff,
            'completion_rate' => $completionRate,
            'completion_rate_text' => round($completionRate * 100, 1) . '%',
            'passed_work_days' => $passedDays,
            'remain_work_days' => $remainDays,
            'current_daily' => $currentDaily,
            'remain_daily_need' => $remainDailyNeed,
            'expected_achieve_date' => $expectedAchieveDate,
            'forecast_rate' => $forecastRate,
            'forecast_rate_text' => round($forecastRate * 100, 1) . '%',
            'today_target' => $dailyStats['today_target'],
            // 今日已完成：仅当今天落在目标周期内才计算（周期外免聚合，省一次重查询）
            'today_completed' => ($today >= $goal->start_date && $today <= $goal->end_date)
                ? $this->aggregateCompleted($goal, $today, $today)
                : 0.0,
        ];
    }

    /**
     * 聚合已完成值
     * @param BizGoal $goal
     * @param string|null $startDate 起始日期（null用目标周期）
     * @param string|null $endDate 结束日期
     */
    public function aggregateCompleted($goal, $startDate = null, $endDate = null)
    {
        $startDate = $startDate ?: $goal->start_date;
        $endDate = $endDate ?: $goal->end_date;

        $ownerFilter = $this->getOwnerFilter($goal);

        // 个人目标：金额按销售人均摊、计数按参与人（销售人+管理人）均摊，保证任意维度求和=真实总数（不多出）
        if ($ownerFilter['type'] === 'user') {
            $shared = $this->aggregateOwnerShare($goal, $ownerFilter['value'], $startDate, $endDate);
            if ($shared !== null) {
                return $shared;
            }
        }

        switch ($goal->metric_type) {
            case '1': // 实收业绩
                $q = Db::table('biz_sales_order')
                    ->where('order_status', '2')
                    ->whereBetween('create_time', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
                $this->applyOwnerFilter($q, $ownerFilter, 'biz_sales_order');
                return floatval($q->sum('paid_amount'));

            case '2': // 消耗业绩
                $q = Db::table('biz_operation_record')
                    ->whereBetween('operation_date', [$startDate, $endDate]);
                $this->applyOwnerFilter($q, $ownerFilter, 'biz_operation_record');
                return floatval($q->sum('consume_amount'));

            case '3': // 出货金额（销售出库+方案出库同口径计入）
                $q = Db::table('biz_stock_out')
                    ->where('status', '1')
                    ->whereIn('stock_out_type', ['1', '4'])
                    ->whereBetween('stock_out_date', [$startDate, $endDate]);
                $this->applyOwnerFilter($q, $ownerFilter, 'biz_stock_out');
                return floatval($q->sum('total_amount'));

            case '4': // 品项件数
                $q = Db::table('biz_order_item as oi')
                    ->join('biz_sales_order as o', 'oi.order_id', '=', 'o.order_id')
                    ->where('o.order_status', '2')
                    ->where('oi.card_item_id', $goal->card_item_id)
                    ->whereBetween('o.create_time', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
                $this->applyOwnerFilter($q, $ownerFilter, 'o');
                return floatval($q->sum('oi.quantity'));

            case '5': // 品项金额
                $q = Db::table('biz_order_item as oi')
                    ->join('biz_sales_order as o', 'oi.order_id', '=', 'o.order_id')
                    ->where('o.order_status', '2')
                    ->where('oi.card_item_id', $goal->card_item_id)
                    ->whereBetween('o.create_time', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
                $this->applyOwnerFilter($q, $ownerFilter, 'o');
                return floatval($q->sum('oi.paid_amount'));

            case '6': // 到店客数（去重客户数，口径已与产品确认）
                $q = Db::table('biz_sales_order')
                    ->where('order_status', '2')
                    ->whereBetween('create_time', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
                $this->applyOwnerFilter($q, $ownerFilter, 'biz_sales_order');
                return floatval($q->distinct()->count('customer_id'));

            case '7': // 新客数
                $q = Db::table('biz_customer')
                    ->whereBetween('create_time', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
                $this->applyOwnerFilter($q, $ownerFilter, 'biz_customer');
                return floatval($q->count());

            case '8': // 活跃门店数
                $orderStores = Db::table('biz_sales_order')
                    ->where('order_status', '2')
                    ->whereBetween('create_time', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
                    ->whereNotNull('store_id');
                $this->applyOwnerFilter($orderStores, $ownerFilter, 'biz_sales_order');
                $storeCount = $orderStores->distinct()->count('store_id');
                $opStores = Db::table('biz_operation_record')
                    ->whereBetween('operation_date', [$startDate, $endDate])
                    ->whereNotNull('store_id');
                $this->applyOwnerFilter($opStores, $ownerFilter, 'biz_operation_record');
                $opCount = $opStores->distinct()->count('store_id');
                return floatval($storeCount + $opCount - $this->countCommonStores($goal, $startDate, $endDate));

            default:
                return 0.0;
        }
    }

    // 活跃门店数去重：订单门店与操作记录门店交集
    private function countCommonStores($goal, $startDate, $endDate)
    {
        $ownerFilter = $this->getOwnerFilter($goal);
        $orderQ = Db::table('biz_sales_order')->where('order_status', '2')
            ->whereBetween('create_time', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])->whereNotNull('store_id');
        $this->applyOwnerFilter($orderQ, $ownerFilter, 'biz_sales_order');
        $orderStores = $orderQ->distinct()->pluck('store_id')->toArray();

        $opQ = Db::table('biz_operation_record')->whereBetween('operation_date', [$startDate, $endDate])->whereNotNull('store_id');
        $this->applyOwnerFilter($opQ, $ownerFilter, 'biz_operation_record');
        $opStores = $opQ->distinct()->pluck('store_id')->toArray();

        return count(array_intersect($orderStores, $opStores));
    }

    /**
     * 根据归属层级生成过滤条件
     * @return array ['type'=>'store/enterprise/user/all', 'value'=>...]
     */
    private function getOwnerFilter($goal)
    {
        switch ($goal->owner_type) {
            case '3': // 门店
                return ['type' => 'store', 'value' => $goal->owner_id];
            case '2': // 部门，取该部门及子部门（业绩按单据「所属部门」dept_id 归集）
                $deptIds = Db::table('sys_dept')
                    ->where('dept_id', $goal->owner_id)
                    ->orWhereRaw('FIND_IN_SET(?, ancestors)', [$goal->owner_id])
                    ->pluck('dept_id')->toArray();
                return ['type' => 'depts', 'value' => $deptIds];
            case '4': // 个人
                return ['type' => 'user', 'value' => $goal->owner_id];
            case '1': // 公司
            default:
                return ['type' => 'all', 'value' => null];
        }
    }

    // 应用归属过滤到查询
    private function applyOwnerFilter($query, $filter, $tableAlias)
    {
        switch ($filter['type']) {
            case 'store':
                if ($tableAlias === 'biz_stock_out') {
                    // 出库单无 store_id 列：按门店服务人员（销售人/管理人/负责人）归属
                    $staffIds = BizStore::where('store_id', $filter['value'])->value('server_user_id');
                    $this->applyStaffFilter($query, $tableAlias, explode(',', (string)$staffIds));
                } else {
                    $query->where($tableAlias . '.store_id', $filter['value']);
                }
                break;
            case 'enterprise':
                if (!empty($filter['value'])) {
                    $query->whereIn($tableAlias . '.enterprise_id', $filter['value']);
                }
                break;
            case 'depts':
                if (!empty($filter['value'])) {
                    if (in_array($tableAlias, ['biz_sales_order', 'o', 'biz_operation_record', 'biz_stock_out'], true)) {
                        // 单据按「所属部门」归集（开单/操作/还款/出库单据的 dept_id）
                        $query->whereIn($tableAlias . '.dept_id', $filter['value']);
                    } else {
                        // biz_customer 无部门/用户ID列，按建档人（create_by=user_name）回退归集
                        $userIds = Db::table('sys_user')
                            ->whereIn('dept_id', $filter['value'])
                            ->where('del_flag', '0')
                            ->pluck('user_id')->toArray();
                        $userNames = $this->getUserNames($userIds);
                        if (!empty($userNames)) {
                            $query->whereIn($tableAlias . '.create_by', $userNames);
                        } else {
                            // 部门下无用户时，不应统计任何数据
                            $query->whereRaw('1 = 0');
                        }
                    }
                } else {
                    // 部门（含子部门）不存在时，不应统计任何数据
                    $query->whereRaw('1 = 0');
                }
                break;
            case 'users':
                if (!empty($filter['value'])) {
                    if ($tableAlias === 'biz_customer') {
                        $userNames = $this->getUserNames($filter['value']);
                        if (!empty($userNames)) {
                            $query->whereIn($tableAlias . '.create_by', $userNames);
                        } else {
                            $query->whereRaw('1 = 0');
                        }
                    } elseif ($tableAlias === 'biz_stock_out') {
                        $this->applyStaffFilter($query, $tableAlias, $filter['value']);
                    } else {
                        $userField = ($tableAlias === 'biz_operation_record') ? 'operator_user_id' : 'creator_user_id';
                        $query->whereIn($tableAlias . '.' . $userField, $filter['value']);
                    }
                } else {
                    // 部门下无用户时，不应统计任何数据（否则会误统计全部数据）
                    $query->whereRaw('1 = 0');
                }
                break;
            case 'user':
                if ($tableAlias === 'biz_customer') {
                    // biz_customer 无用户ID列，按建档人（create_by=user_name）归属
                    $userName = SysUser::where('user_id', $filter['value'])->value('user_name');
                    if ($userName) {
                        $query->where($tableAlias . '.create_by', $userName);
                    } else {
                        $query->whereRaw('1 = 0');
                    }
                } elseif ($tableAlias === 'biz_stock_out') {
                    // 出库单无用户ID列：按销售人/管理人/负责人归属
                    $this->applyStaffFilter($query, $tableAlias, [$filter['value']]);
                } else {
                    // 订单表用 creator_user_id，操作记录用 operator_user_id
                    $userField = ($tableAlias === 'biz_operation_record') ? 'operator_user_id' : 'creator_user_id';
                    $query->where($tableAlias . '.' . $userField, $filter['value']);
                }
                break;
            case 'all':
            default:
                break;
        }
    }

    // 出库单按人员归属：销售人/管理人 FIND_IN_SET 或 负责人
    private function applyStaffFilter($query, $tableAlias, $userIds)
    {
        $ids = array_values(array_filter(array_map('intval', (array)$userIds)));
        if (empty($ids)) {
            $query->whereRaw('1 = 0');
            return;
        }
        $query->where(function ($q) use ($tableAlias, $ids) {
            foreach ($ids as $uid) {
                $q->orWhereRaw("FIND_IN_SET(?, {$tableAlias}.salesperson_ids)", [$uid])
                  ->orWhereRaw("FIND_IN_SET(?, {$tableAlias}.manager_ids)", [$uid])
                  ->orWhere("{$tableAlias}.responsible_id", $uid);
            }
        });
    }

    // 批量解析用户ID为用户名列表（biz_customer 按建档人归集用）
    private function getUserNames($userIds)
    {
        if (empty($userIds)) return [];
        return SysUser::whereIn('user_id', $userIds)->where('del_flag', '0')
            ->pluck('user_name')->filter()->values()->toArray();
    }

    /**
     * 个人目标份额计算（PHP 均摊，保证任意维度求和=真实总数，不多出）
     * 金额类（实收/消耗/出货/品项金额）÷ 销售人数均摊给销售人；
     * 计数类（品项件数/到店客数/活跃门店数）按参与人（销售人+管理人）均摊；
     * 新客数无用户归属列（建档人为用户名），返回 null 走 SQL 按建档人归集
     * @return float|null
     */
    private function aggregateOwnerShare($goal, $ownerId, $startDate, $endDate)
    {
        switch ($goal->metric_type) {
            case '1': // 实收业绩（金额，按销售人均摊）
                $rows = Db::table('biz_sales_order')
                    ->where('order_status', '2')
                    ->whereBetween('create_time', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
                    ->get(['paid_amount', 'salesperson_ids', 'manager_ids', 'creator_user_id']);
                return $this->sumSalespersonShare($rows, $ownerId, 'paid_amount');

            case '2': // 消耗业绩（金额，按销售人均摊）
                $rows = Db::table('biz_operation_record')
                    ->whereBetween('operation_date', [$startDate, $endDate])
                    ->get(['consume_amount', 'salesperson_ids', 'manager_ids', 'operator_user_id']);
                return $this->sumSalespersonShare($rows, $ownerId, 'consume_amount');

            case '3': // 出货金额（金额，按销售人均摊）
                $rows = Db::table('biz_stock_out')
                    ->where('status', '1')
                    ->whereIn('stock_out_type', ['1', '4'])
                    ->whereBetween('stock_out_date', [$startDate, $endDate])
                    ->get(['total_amount', 'salesperson_ids', 'manager_ids', 'responsible_id']);
                return $this->sumSalespersonShare($rows, $ownerId, 'total_amount');

            case '4': // 品项件数（计数，按参与人均摊）
                $rows = Db::table('biz_order_item as oi')
                    ->join('biz_sales_order as o', 'oi.order_id', '=', 'o.order_id')
                    ->where('o.order_status', '2')
                    ->where('oi.card_item_id', $goal->card_item_id)
                    ->whereBetween('o.create_time', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
                    ->get(['oi.quantity', 'o.salesperson_ids', 'o.manager_ids', 'o.creator_user_id']);
                return $this->sumParticipantShare($rows, $ownerId, 'quantity');

            case '5': // 品项金额（金额，按销售人均摊）
                $rows = Db::table('biz_order_item as oi')
                    ->join('biz_sales_order as o', 'oi.order_id', '=', 'o.order_id')
                    ->where('o.order_status', '2')
                    ->where('oi.card_item_id', $goal->card_item_id)
                    ->whereBetween('o.create_time', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
                    ->get(['oi.paid_amount', 'o.salesperson_ids', 'o.manager_ids', 'o.creator_user_id']);
                return $this->sumSalespersonShare($rows, $ownerId, 'paid_amount');

            case '6': // 到店客数（客户维度，按参与人均摊）
                $rows = Db::table('biz_sales_order')
                    ->where('order_status', '2')
                    ->whereBetween('create_time', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
                    ->get(['customer_id', 'salesperson_ids', 'manager_ids', 'creator_user_id']);
                return $this->sumDistinctShare($rows, $ownerId, 'customer_id');

            case '8': // 活跃门店数（门店维度，按参与人均摊）
                $orderRows = Db::table('biz_sales_order')
                    ->where('order_status', '2')
                    ->whereBetween('create_time', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
                    ->whereNotNull('store_id')
                    ->get(['store_id', 'salesperson_ids', 'manager_ids', 'creator_user_id']);
                $opRows = Db::table('biz_operation_record')
                    ->whereBetween('operation_date', [$startDate, $endDate])
                    ->whereNotNull('store_id')
                    ->get(['store_id', 'salesperson_ids', 'manager_ids', 'operator_user_id']);
                return $this->sumDistinctShare($orderRows->concat($opRows), $ownerId, 'store_id');

            default:
                return null;
        }
    }

    // 金额类份额：按销售人均摊（销售人为空回退 创建人/操作人）
    private function sumSalespersonShare($rows, $ownerId, $valueField)
    {
        $ownerId = (int)$ownerId;
        $total = 0.0;
        foreach ($rows as $row) {
            $uids = $this->parseSalespersonIds($row);
            $n = count($uids);
            if ($n === 0 || !in_array($ownerId, $uids, true)) continue;
            $total += floatval($row->$valueField) / $n;
        }
        return $total;
    }

    // 计数类份额：按参与人（销售人+管理人）均摊
    private function sumParticipantShare($rows, $ownerId, $valueField)
    {
        $ownerId = (int)$ownerId;
        $total = 0.0;
        foreach ($rows as $row) {
            $uids = $this->parseParticipantIds($row);
            $n = count($uids);
            if ($n === 0 || !in_array($ownerId, $uids, true)) continue;
            $total += floatval($row->$valueField) / $n;
        }
        return $total;
    }

    // 客数/门店数份额：按去重维度均摊（该维度下所有单据参与人并集 N 人各 1/N）
    private function sumDistinctShare($rows, $ownerId, $distinctField)
    {
        $ownerId = (int)$ownerId;
        $groups = [];
        foreach ($rows as $row) {
            $key = $row->$distinctField ?? null;
            if ($key === null || $key === '') continue;
            foreach ($this->parseParticipantIds($row) as $uid) {
                $groups[$key][$uid] = true;
            }
        }
        $total = 0.0;
        foreach ($groups as $map) {
            $uids = array_keys($map);
            if (in_array($ownerId, $uids, true)) {
                $total += 1 / count($uids);
            }
        }
        return $total;
    }

    // 销售人IDs（去重、去0），为空回退 创建人/操作人
    private function parseSalespersonIds($row)
    {
        return $this->parseShareIds($row->salesperson_ids ?? '', $this->shareFallbackId($row));
    }

    // 计数类参与人：销售人+管理人（去重、去0），均为空回退 创建人/操作人
    private function parseParticipantIds($row)
    {
        $ids = array_values(array_unique(array_merge(
            $this->parseShareIds($row->salesperson_ids ?? ''),
            $this->parseShareIds($row->manager_ids ?? '')
        )));
        if (empty($ids)) {
            $fallback = $this->shareFallbackId($row);
            return $fallback > 0 ? [$fallback] : [];
        }
        return $ids;
    }

    // 解析逗号分隔IDs为去重整型数组，为空时回退单个ID
    private function parseShareIds($idsStr, $fallbackId = 0)
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', (string)$idsStr)))));
        if (empty($ids) && (int)$fallbackId > 0) {
            return [(int)$fallbackId];
        }
        return $ids;
    }

    // 归属兜底ID：创建人/操作人/出库负责人
    private function shareFallbackId($row)
    {
        return (int)($row->creator_user_id ?? $row->operator_user_id ?? $row->responsible_id ?? 0);
    }

    /**
     * 获取日目标统计（已过工作日、剩余工作日、今日目标）
     */
    private function getDailyStats($goal, $today)
    {
        $totalWorkDays = BizGoalDaily::where('goal_id', $goal->goal_id)->where('is_rest_day', 0)->count();
        $passedWorkDays = BizGoalDaily::where('goal_id', $goal->goal_id)
            ->where('is_rest_day', 0)
            ->where('target_date', '<=', $today)
            ->count();
        $remainWorkDays = max(0, $totalWorkDays - $passedWorkDays);

        $todayRecord = BizGoalDaily::where('goal_id', $goal->goal_id)
            ->where('target_date', $today)
            ->first();
        $todayTarget = $todayRecord ? floatval($todayRecord->target_value) : 0;

        // 如果今天还没生成日目标，按日均估算
        if (!$todayRecord && $totalWorkDays > 0) {
            $todayTarget = round(floatval($goal->target_value) / $totalWorkDays, 2);
        }

        return [
            'total_work_days' => $totalWorkDays,
            'passed_work_days' => $passedWorkDays,
            'remain_work_days' => $remainWorkDays,
            'today_target' => $todayTarget,
        ];
    }

    /**
     * 批量计算多个目标的进度（用于看板/排名）
     */
    public function batchProgress($goals)
    {
        $result = [];
        foreach ($goals as $goal) {
            try {
                $result[] = $this->calculateProgress($goal);
            } catch (\Throwable $e) {
                // 单个目标进度计算异常不应影响其他目标（降级对象补齐字段，避免前端渲染 undefined）
                $result[] = [
                    'goal_id' => $goal->goal_id,
                    'goal_name' => $goal->goal_name,
                    'owner_type' => $goal->owner_type,
                    'owner_id' => $goal->owner_id,
                    'owner_name' => $goal->owner_name,
                    'metric_type' => $goal->metric_type,
                    'unit' => $goal->unit,
                    'period_type' => $goal->period_type,
                    'start_date' => $goal->start_date,
                    'end_date' => $goal->end_date,
                    'target_value' => floatval($goal->target_value),
                    'completed' => 0,
                    'diff' => floatval($goal->target_value),
                    'completion_rate' => 0,
                    'completion_rate_text' => '0%',
                    'passed_work_days' => 0,
                    'remain_work_days' => 0,
                    'current_daily' => 0,
                    'remain_daily_need' => 0,
                    'expected_achieve_date' => null,
                    'forecast_rate' => 0,
                    'forecast_rate_text' => '0%',
                    'today_target' => 0,
                    'today_completed' => 0,
                    'error' => $e->getMessage(),
                ];
            }
        }
        return $result;
    }

    /**
     * 获取用户全部个人目标进度（PC端"我的目标"用）
     * @param int $userId 当前用户ID
     * @param string|null $periodType 周期类型筛选（1年度2季度3月度4自定义）
     * @return array 进度列表
     */
    public function getMyGoalsProgress($loginUser, $periodType = null)
    {
        $query = BizGoal::where('owner_type', '4')
            ->where('status', '0')
            ->orderBy('goal_id', 'desc');

        // admin 查所有个人目标，非 admin 查数据权限下的个人目标
        if (!$loginUser->isAdmin()) {
            $visibleUserIds = DataScopeService::getVisibleUserIds($loginUser);
            $query->whereIn('owner_id', $visibleUserIds);
        }

        if ($periodType !== null && $periodType !== '') {
            $query->where('period_type', $periodType);
        }

        $goals = $query->get();
        return $this->batchProgress($goals);
    }

    /**
     * 降级：仅查询当前用户自己的个人目标（绕过数据权限，用于getMyGoalsProgress异常时兜底）
     */
    public function getMyGoalsProgressFallback($loginUser, $periodType = null)
    {
        $query = BizGoal::where('owner_type', '4')
            ->where('status', '0')
            ->where('owner_id', $loginUser->userId)
            ->orderBy('goal_id', 'desc');

        if ($periodType !== null && $periodType !== '') {
            $query->where('period_type', $periodType);
        }

        $goals = $query->get();
        return $this->batchProgress($goals);
    }

    /**
     * 获取当前用户可见部门的团队目标进度（部门负责人视角）
     * 团队目标值 = 部门目标.target_value（拆解时已含员工份额）
     * 团队完成值 = 部门目标.completed（getOwnerFilter case '2' 已聚合部门+子部门所有用户业绩）
     * 员工子目标作为下钻明细，不参与团队汇总累加（避免重复计算）
     * @param mixed $loginUser 登录用户
     * @param string|null $periodType 周期筛选
     * @return array 部门目标进度列表，每项含 children 字段（子目标进度）
     */
    public function getTeamGoalsProgress($loginUser, $periodType = null, $topLevelOnly = false)
    {
        $visibleDeptIds = DataScopeService::getVisibleDeptIds($loginUser);
        if (empty($visibleDeptIds)) {
            return [];
        }

        $query = BizGoal::where('owner_type', '2')
            ->whereIn('owner_id', $visibleDeptIds)
            ->where('status', '0')
            ->orderBy('goal_id', 'desc');

        // 有 periodType 时，过滤"周期覆盖今天"的目标（年度/季度目标 start_date 在月初范围之外，不能用当月过滤）
        // periodType 为空时不过滤周期类型（兼容 Web 端"全部"Tab）
        if ($periodType !== null && $periodType !== '') {
            $today = date('Y-m-d');
            $query->where('period_type', $periodType)
                  ->where('start_date', '<=', $today)
                  ->where('end_date', '>=', $today);
        }

        $deptGoals = $query->get();
        if ($deptGoals->isEmpty()) {
            return [];
        }

        // 仅在 $topLevelOnly=true 时做顶层过滤（AppV3首页汇总避免翻倍）
        // "我的目标-团队目标"Tab 传 false，显示所有可见部门
        if ($topLevelOnly) {
            $deptIdsWithGoals = $deptGoals->pluck('owner_id')->unique()->toArray();
            $visibleSet = array_flip($visibleDeptIds);
            $depts = \app\model\SysDept::whereIn('dept_id', $deptIdsWithGoals)
                ->get(['dept_id', 'ancestors']);

            $topLevelDeptIds = [];
            foreach ($depts as $dept) {
                $ancestorIds = explode(',', $dept->ancestors);
                $hasAncestorWithGoalInVisible = false;
                foreach ($ancestorIds as $ancestorId) {
                    if ($ancestorId !== '0'
                        && isset($visibleSet[$ancestorId])
                        && in_array((int)$ancestorId, $deptIdsWithGoals)) {
                        $hasAncestorWithGoalInVisible = true;
                        break;
                    }
                }
                if (!$hasAncestorWithGoalInVisible) {
                    $topLevelDeptIds[] = $dept->dept_id;
                }
            }
            $deptGoals = $deptGoals->whereIn('owner_id', $topLevelDeptIds);
        }

        $result = [];
        foreach ($deptGoals as $goal) {
            $progress = $this->calculateProgress($goal);

            // 下钻明细：该部门目标下拆解的子目标（员工目标 + 子部门目标）
            $children = BizGoal::where('parent_goal_id', $goal->goal_id)
                ->where('status', '0')
                ->orderBy('goal_id', 'asc')
                ->get();
            $progress['children'] = $this->batchProgress($children);

            $result[] = $progress;
        }
        return $result;
    }

    /**
     * 获取个人今日视图（AppV3 用）
     */
    public function getPersonalDailyView($userId)
    {
        $today = date('Y-m-d');
        $monthStart = date('Y-m-01');
        $monthEnd = date('Y-m-t');
        $yearStart = date('Y-01-01');
        $yearEnd = date('Y-12-31');

        // 1. 优先查本月月度个人目标
        $goal = BizGoal::where('owner_type', '4')
            ->where('owner_id', $userId)
            ->where('period_type', '3')
            ->where('status', '0')
            ->whereBetween('start_date', [$monthStart, $monthEnd])
            ->orderBy('goal_id', 'desc')
            ->first();

        // 2. 没有月度目标则查本年度年度个人目标
        if (!$goal) {
            $goal = BizGoal::where('owner_type', '4')
                ->where('owner_id', $userId)
                ->where('period_type', '1')
                ->where('status', '0')
                ->whereBetween('start_date', [$yearStart, $yearEnd])
                ->orderBy('goal_id', 'desc')
                ->first();
        }

        // 3. 仍没有则查任何当前生效的个人目标
        if (!$goal) {
            $goal = BizGoal::where('owner_type', '4')
                ->where('owner_id', $userId)
                ->where('status', '0')
                ->where('start_date', '<=', $today)
                ->where('end_date', '>=', $today)
                ->orderBy('goal_id', 'desc')
                ->first();
        }

        if (!$goal) {
            return ['has_goal' => false];
        }

        $progress = $this->calculateProgress($goal);
        $progress['has_goal'] = true;
        return $progress;
    }
}
