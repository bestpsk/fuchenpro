<?php

namespace app\service;

use app\model\BizLeave;
use app\model\BizLeaveType;
use app\service\DataScopeService;
use support\Db;

/**
 * 休假记录/请假单服务层
 * 处理请假CRUD、审批流程、日历查询（供行程安排集成使用）
 */
class BizLeaveService
{
    /**
     * 分页查询请假单列表
     */
    public function selectList($params = [])
    {
        $query = BizLeave::query()->with('leaveType');

        if (!empty($params['keyword'])) {
            // 关键词搜索：单号 / 申请人 / 休假类型
            $kw = trim($params['keyword']);
            $query->where(function ($q) use ($kw) {
                $q->where('leave_no', 'like', '%' . $kw . '%')
                  ->orWhere('user_name', 'like', '%' . $kw . '%')
                  ->orWhereHas('leaveType', function ($q2) use ($kw) {
                      $q2->where('type_name', 'like', '%' . $kw . '%');
                  });
            });
        }
        if (!empty($params['user_name'])) {
            $query->where('user_name', 'like', '%' . $params['user_name'] . '%');
        }
        if (!empty($params['user_id'])) {
            $query->where('user_id', $params['user_id']);
        }
        if (!empty($params['leave_type_id'])) {
            $query->where('leave_type_id', $params['leave_type_id']);
        }
        if (isset($params['status']) && $params['status'] !== '') {
            // 支持多状态查询（如 1,2,3 表示已处理）
            if (strpos($params['status'], ',') !== false) {
                $query->whereIn('status', array_filter(explode(',', $params['status']), 'strlen'));
            } else {
                $query->where('status', $params['status']);
            }
        }
        if (!empty($params['start_date']) && !empty($params['end_date'])) {
            $query->where(function ($q) use ($params) {
                $q->whereBetween('start_date', [$params['start_date'], $params['end_date']])
                  ->orWhereBetween('end_date', [$params['start_date'], $params['end_date']])
                  ->orWhere(function ($q2) use ($params) {
                      $q2->where('start_date', '<=', $params['start_date'])
                         ->where('end_date', '>=', $params['end_date']);
                  });
            });
        }

        // 数据权限过滤
        if (!empty($params['login_user'])) {
            $loginUser = $params['login_user'];
            if (!$loginUser->isAdmin()) {
                // 普通用户只看自己的请假单
                $query->where('user_id', $loginUser->user->user_id);
            }
        }

        $query->orderBy('create_time', 'desc');

        $pageNum = intval($params['page_num'] ?? 1);
        $pageSize = intval($params['page_size'] ?? 10);
        $result = $query->paginate($pageSize, ['*'], 'page', $pageNum);

        // 附加类型信息
        foreach ($result->items() as $item) {
            if ($item->leaveType) {
                $item->type_name = $item->leaveType->type_name;
                $item->type_code = $item->leaveType->type_code;
                $item->type_color = $item->leaveType->color;
                $item->need_approval = $item->leaveType->need_approval;
            }
        }

        return $result;
    }

    public function selectById($leaveId)
    {
        $leave = BizLeave::with('leaveType')->find($leaveId);
        if ($leave && $leave->leaveType) {
            $leave->type_name = $leave->leaveType->type_name;
            $leave->type_code = $leave->leaveType->type_code;
            $leave->type_color = $leave->leaveType->color;
        }
        return $leave;
    }

    /**
     * 生成请假单号（使用 MAX 提取当天最大序号 +1，避免删除记录后序号重复）
     */
    private function generateLeaveNo()
    {
        $date = date('Ymd');
        $prefix = 'LV' . $date;
        $maxNo = BizLeave::where('leave_no', 'like', $prefix . '%')
            ->orderByRaw('LENGTH(leave_no) DESC, leave_no DESC')
            ->value('leave_no');
        $seq = 1;
        if ($maxNo) {
            $seq = intval(substr($maxNo, -4)) + 1;
        }
        return $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * 计算休假天数
     */
    private function calculateLeaveDays($data)
    {
        $startDate = strtotime($data['start_date']);
        $endDate = strtotime($data['end_date']);
        $days = ($endDate - $startDate) / 86400 + 1;

        // 字典: 0=全天, 1=上午, 2=下午
        $startTimeType = $data['start_time_type'] ?? '0';
        $endTimeType = $data['end_time_type'] ?? '0';

        if ($days == 1) {
            // 同一天
            if ($startTimeType == '0' || $endTimeType == '0') {
                return 1.0;  // 任一时段为全天，算1天
            }
            if ($startTimeType == $endTimeType) {
                return 0.5;  // 同为上午或同为下午，算0.5天
            }
            return 1.0;  // 上午到下午，算1天
        }

        // 跨天：第一天下午开始扣0.5天，最后一天上午结束扣0.5天
        $totalDays = $days;
        if ($startTimeType == '2') {
            $totalDays -= 0.5;  // 第一天下午开始
        }
        if ($endTimeType == '1') {
            $totalDays -= 0.5;  // 最后一天上午结束
        }
        return $totalDays;
    }

    /**
     * 新增请假单
     */
    public function insert($data)
    {
        $leaveTypeId = $data['leave_type_id'] ?? 0;
        $leaveType = BizLeaveType::find($leaveTypeId);
        if (!$leaveType) {
            throw new \Exception('休假类型不存在');
        }

        // 日期校验：起止日期必填且结束不早于开始（防止负数天数并绕过重复请假检查）
        if (empty($data['start_date']) || empty($data['end_date'])) {
            throw new \Exception('请选择请假起止日期');
        }
        if ($data['end_date'] < $data['start_date']) {
            throw new \Exception('结束日期不能早于开始日期');
        }

        // 验证重复请假（排除已撤销 status=3 和已拒绝 status=2）
        $overlapping = BizLeave::where('user_id', $data['user_id'])
            ->whereIn('status', ['0', '1'])
            ->where(function ($q) use ($data) {
                $q->whereBetween('start_date', [$data['start_date'], $data['end_date']])
                  ->orWhereBetween('end_date', [$data['start_date'], $data['end_date']])
                  ->orWhere(function ($q2) use ($data) {
                      $q2->where('start_date', '<=', $data['start_date'])
                         ->where('end_date', '>=', $data['end_date']);
                  });
            })
            ->first();
        if ($overlapping) {
            throw new \Exception('该日期范围已有请假记录（' . $overlapping->leave_no . '），不能重复请假');
        }

        // 冲突预检（与审批通过时校验一致）：未取消行程 + 其他来源休息日，提前拦截避免"提交成功却永远无法审批"
        $conflictDates = [];
        for ($d = strtotime($data['start_date']); $d <= strtotime($data['end_date']); $d += 86400) {
            $conflictDates[] = date('Y-m-d', $d);
        }
        $restDayService = new \app\service\BizRestDayService();
        $conflicts = $restDayService->checkConflicts($data['user_id'], $conflictDates, 'leave');
        if (!empty($conflicts)) {
            $messages = array_map(fn($c) => $c['date'] . '(' . $c['reason'] . ')', $conflicts);
            throw new \Exception('请假日期存在冲突：' . implode('、', $messages) . '。请先处理冲突行程或休息日');
        }

        // 重试机制：处理并发情况下 leave_no 唯一键冲突
        $maxRetries = 3;
        for ($i = 0; $i < $maxRetries; $i++) {
            $data['leave_no'] = $this->generateLeaveNo();
            $data['leave_days'] = $this->calculateLeaveDays($data);
            // 根据休假类型决定是否需要审批
            if ($leaveType->need_approval == 0) {
                $data['status'] = '1';
                $data['approver_id'] = null;
                $data['approver_name'] = '系统自动';
                $data['approve_time'] = date('Y-m-d H:i:s');
                $data['approve_remark'] = '免审批类型，自动通过';
            } else {
                $data['status'] = '0';
            }
            $data['create_time'] = date('Y-m-d H:i:s');
            try {
                $needApproval = $leaveType->need_approval == 0;
                // 免审批类型：create + generateLeaveRestDates 在同一事务中
                // 需审批类型：仅 create，审批通过后再生成休息日
                if ($needApproval) {
                    $leave = Db::transaction(function () use ($data) {
                        $leave = BizLeave::create($data);
                        $restDayService = new BizRestDayService();
                        $restDayService->generateLeaveRestDates($leave->leave_id);
                        return $leave;
                    });
                } else {
                    $leave = BizLeave::create($data);
                }
                return $leave;
            } catch (\Throwable $e) {
                if ($i === $maxRetries - 1) {
                    throw $e;
                }
                // 仅唯一键冲突才重试，其他异常（如冲突检查失败）直接抛出
                if (strpos($e->getMessage(), 'Duplicate') === false) {
                    throw $e;
                }
                continue;
            }
        }
    }

    /**
     * 审核通过
     */
    public function approve($leaveId, $approverId, $approverName, $remark = '')
    {
        $leave = BizLeave::find($leaveId);
        if (!$leave) {
            throw new \Exception('请假单不存在');
        }
        if ($leave->status != '0') {
            throw new \Exception('该请假单不在待审核状态');
        }

        Db::transaction(function () use ($leave, $leaveId, $approverId, $approverName, $remark) {
            $leave->status = '1';
            $leave->approver_id = $approverId;
            $leave->approver_name = $approverName;
            $leave->approve_time = date('Y-m-d H:i:s');
            $leave->approve_remark = $remark;
            $leave->save();

            // 审批通过 → 自动生成 biz_rest_day 记录（source='leave'）
            $restDayService = new BizRestDayService();
            $restDayService->generateLeaveRestDates($leaveId);
        });

        return true;
    }

    /**
     * 审核驳回
     */
    public function reject($leaveId, $approverId, $approverName, $remark = '')
    {
        $leave = BizLeave::find($leaveId);
        if (!$leave) {
            throw new \Exception('请假单不存在');
        }
        if ($leave->status != '0') {
            throw new \Exception('该请假单不在待审核状态');
        }

        $leave->status = '2';
        $leave->approver_id = $approverId;
        $leave->approver_name = $approverName;
        $leave->approve_time = date('Y-m-d H:i:s');
        $leave->approve_remark = $remark;
        $leave->save();
        return true;
    }

    /**
     * 撤销请假单（待审核或已通过状态可撤销）
     */
    public function cancel($leaveId, $userId)
    {
        $leave = BizLeave::find($leaveId);
        if (!$leave) {
            throw new \Exception('请假单不存在');
        }
        if ($leave->user_id != $userId) {
            throw new \Exception('只能撤销自己的请假单');
        }
        if (!in_array($leave->status, ['0', '1'])) {
            throw new \Exception('只能撤销待审核或已通过的请假单');
        }

        // 如果是已通过的请假单，需要删除对应的 biz_rest_day 记录（与状态变更同事务，避免只删一半）
        Db::transaction(function () use ($leave, $leaveId) {
            if ($leave->status == '1') {
                $restDayService = new BizRestDayService();
                $restDayService->removeLeaveRestDates($leaveId);
            }
            $leave->status = '3';
            $leave->save();
        });
        return true;
    }

    /**
     * 删除请假单（同时删除关联的 biz_rest_day 记录）
     */
    public function deleteByIds($leaveIds)
    {
        // 删除关联的休息日记录与请假单同事务
        return Db::transaction(function () use ($leaveIds) {
            $restDayService = new BizRestDayService();
            foreach ($leaveIds as $leaveId) {
                $restDayService->removeLeaveRestDates($leaveId);
            }
            return BizLeave::whereIn('leave_id', $leaveIds)->delete();
        });
    }

    /**
     * 获取员工某月的休假日期列表（供行程安排日历集成使用）
     * 返回格式: {userId: [{date, label, color, type}]}
     */
    public function getLeaveCalendar($userIds, $yearMonth)
    {
        $startDate = $yearMonth . '-01';
        $endDate = date('Y-m-t', strtotime($startDate));

        $leaves = BizLeave::with('leaveType')
            ->whereIn('user_id', $userIds)
            ->where('status', '1') // 已通过
            ->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('start_date', [$startDate, $endDate])
                  ->orWhereBetween('end_date', [$startDate, $endDate])
                  ->orWhere(function ($q2) use ($startDate, $endDate) {
                      $q2->where('start_date', '<=', $startDate)
                         ->where('end_date', '>=', $endDate);
                  });
            })
            ->get();

        $result = [];
        foreach ($userIds as $userId) {
            $result[$userId] = [];
        }

        foreach ($leaves as $leave) {
            $userId = $leave->user_id;
            if (!isset($result[$userId])) {
                $result[$userId] = [];
            }

            // 展开日期范围
            $start = max(strtotime($leave->start_date), strtotime($startDate));
            $end = min(strtotime($leave->end_date), strtotime($endDate));

            for ($date = $start; $date <= $end; $date += 86400) {
                $dateStr = date('Y-m-d', $date);
                $result[$userId][] = [
                    'date' => $dateStr,
                    'label' => $leave->leaveType->type_name ?? '休假',
                    'color' => $leave->leaveType->color ?? '#3D6DF7',
                    'type' => $leave->leaveType->type_code ?? 'leave',
                ];
            }
        }

        return $result;
    }

    /**
     * 检查某员工某天是否有已通过休假
     */
    public function hasLeaveOnDate($userId, $date)
    {
        return BizLeave::where('user_id', $userId)
            ->where('status', '1')
            ->where('start_date', '<=', $date)
            ->where('end_date', '>=', $date)
            ->exists();
    }

    /**
     * 获取某员工某天的休假信息
     */
    public function getLeaveOnDate($userId, $date)
    {
        return BizLeave::with('leaveType')
            ->where('user_id', $userId)
            ->where('status', '1')
            ->where('start_date', '<=', $date)
            ->where('end_date', '>=', $date)
            ->first();
    }
}
