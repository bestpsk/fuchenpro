<?php

namespace app\controller\business;

use support\Request;
use app\service\BizAttendanceStatsService;
use app\service\PermissionService;
use app\common\AjaxResult;
use app\common\ExcelUtil;

/**
 * 考勤统计控制器
 */
class BizAttendanceStatsController
{
    /**
     * 按员工+日期范围统计考勤汇总
     */
    public function list(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:attendance:stats:list')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        try {
            $service = new BizAttendanceStatsService();
            $params = convert_to_snake_case($request->all());
            $params['login_user'] = $request->loginUser;
            $result = $service->selectStatsList($params);
            return AjaxResult::success($result);
        } catch (\Throwable $e) {
            return AjaxResult::error('查询考勤统计失败');
        }
    }

    /**
     * 日历视图统计：返回每个员工每天的考勤状态
     */
    public function calendar(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:attendance:stats:list')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        try {
            $service = new BizAttendanceStatsService();
            $params = convert_to_snake_case($request->all());
            $params['login_user'] = $request->loginUser;
            $result = $service->selectCalendarStats($params);
            return AjaxResult::success($result);
        } catch (\Throwable $e) {
            return AjaxResult::error('查询考勤日历统计失败');
        }
    }

    /**
     * 导出统计报表
     */
    public function export(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:attendance:stats:export')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        try {
            $service = new BizAttendanceStatsService();
            $params = convert_to_snake_case($request->all());
            $params['login_user'] = $request->loginUser;
            $result = $service->selectStatsList($params);
            $list = $result['list'] ?? [];

            $excelUtil = new ExcelUtil();
            $excelUtil->setFields($this->getStatsExportFields());
            return $excelUtil->exportExcel($list, '考勤统计');
        } catch (\Throwable $e) {
            return AjaxResult::error('导出考勤统计失败：' . $e->getMessage());
        }
    }

    /**
     * 考勤统计导出字段配置（聚合数据，无模型，直接指定字段）
     */
    protected function getStatsExportFields()
    {
        return [
            'user_name'          => ['name' => '员工',      'sort' => 1,  'width' => 14],
            'dept_name'          => ['name' => '部门',      'sort' => 2,  'width' => 14],
            'should_attend_days' => ['name' => '应出勤',    'sort' => 3,  'width' => 10],
            'normal_days'        => ['name' => '正常',      'sort' => 4,  'width' => 8],
            'late_days'          => ['name' => '迟到',      'sort' => 5,  'width' => 8],
            'early_leave_days'   => ['name' => '早退',      'sort' => 6,  'width' => 8],
            'late_early_days'    => ['name' => '迟到+早退', 'sort' => 7,  'width' => 12],
            'absent_days'        => ['name' => '缺勤',      'sort' => 8,  'width' => 8],
            'rest_days'          => ['name' => '休息日',    'sort' => 9,  'width' => 10],
            'leave_days'         => ['name' => '请假',      'sort' => 10, 'width' => 8],
            'holiday_days'       => ['name' => '公共假期',  'sort' => 11, 'width' => 12],
            'attendance_rate'    => ['name' => '出勤率(%)', 'sort' => 12, 'width' => 12],
        ];
    }
}
