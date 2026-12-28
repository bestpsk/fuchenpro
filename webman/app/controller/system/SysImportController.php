<?php

namespace app\controller\system;

use app\common\AjaxResult;
use app\common\TableDataInfo;
use app\service\import\TableImportService;
use app\service\PermissionService;
use support\Request;

/**
 * 数据导入中心控制器
 *
 * 导入分两步、两个工作簿：① 综合导入模板（使用说明+部门/岗位/用户/企业/门店/卡项 6 张数据工作表，
 * 按顺序批量导入）；② 订单历史数据导入模板（1 张工作表）。
 * 流程：下载模板 → 填写数据 → 上传校验预览 → 确认导入（每表独立事务，逐表返回结果）。
 * 另提供错误报告下载、导入记录查询。
 */
class SysImportController
{
    // 可导入数据表列表（前端卡片展示）
    public function tables(Request $request)
    {
        if ($denied = $this->checkPermi($request, 'system:import:list')) {
            return $denied;
        }
        return AjaxResult::success('查询成功', (new TableImportService())->getTables());
    }

    // 下载导入模板：workbook=combined 综合导入模板（默认）/ order 订单历史数据导入模板
    public function template(Request $request)
    {
        if ($denied = $this->checkPermi($request, 'system:import:download')) {
            return $denied;
        }
        $service = new TableImportService();
        $workbook = $request->post('workbook', 'combined');
        return $workbook === 'order' ? $service->buildOrderTemplate() : $service->buildCombinedTemplate();
    }

    // 上传文件校验预览（不写入数据，返回统计、错误明细和数据样例）
    public function preview(Request $request)
    {
        if ($denied = $this->checkPermi($request, 'system:import:import')) {
            return $denied;
        }
        try {
            $result = (new TableImportService())->preview($request->post('table', ''), $request->file('file'));
            return AjaxResult::success('校验完成', $result);
        } catch (\Throwable $e) {
            return AjaxResult::error($e->getMessage());
        }
    }

    // 确认导入（全部校验通过才写入，单文件单事务）
    public function execute(Request $request)
    {
        if ($denied = $this->checkPermi($request, 'system:import:import')) {
            return $denied;
        }
        try {
            $operName = $request->loginUser->user->user_name ?? '';
            $result = (new TableImportService())->execute($request->post('table', ''), $request->file('file'), $operName);
            return AjaxResult::success($result['message'] ?? '导入完成', $result);
        } catch (\Throwable $e) {
            return AjaxResult::error($e->getMessage());
        }
    }

    // 批量校验预览（综合模板/订单模板整本工作簿，不写入数据，逐表返回统计、错误明细和数据样例）
    public function previewBatch(Request $request)
    {
        if ($denied = $this->checkPermi($request, 'system:import:import')) {
            return $denied;
        }
        try {
            $result = (new TableImportService())->previewBatch($request->file('file'));
            return AjaxResult::success('校验完成', $result);
        } catch (\Throwable $e) {
            return AjaxResult::error($e->getMessage());
        }
    }

    // 批量确认导入（按导入顺序逐表执行，每表独立事务，逐表返回 imported/skipped/failed 结果）
    public function executeBatch(Request $request)
    {
        if ($denied = $this->checkPermi($request, 'system:import:import')) {
            return $denied;
        }
        try {
            $operName = $request->loginUser->user->user_name ?? '';
            $result = (new TableImportService())->executeBatch($request->file('file'), $operName);
            return AjaxResult::success('导入完成', $result);
        } catch (\Throwable $e) {
            return AjaxResult::error($e->getMessage());
        }
    }

    // 下载错误报告（根据上传文件重新校验生成）
    public function errorReport(Request $request)
    {
        if ($denied = $this->checkPermi($request, 'system:import:import')) {
            return $denied;
        }
        try {
            return (new TableImportService())->buildErrorReportResponse($request->post('table', ''), $request->file('file'));
        } catch (\Throwable $e) {
            return AjaxResult::error($e->getMessage());
        }
    }

    // 导入记录分页列表
    public function recordList(Request $request)
    {
        if ($denied = $this->checkPermi($request, 'system:import:record')) {
            return $denied;
        }
        $page = (new TableImportService())->recordList([
            'table_key' => $request->get('tableKey', ''),
            'status' => $request->get('status', ''),
            'page_num' => $request->get('pageNum', 1),
            'page_size' => $request->get('pageSize', 10),
        ]);
        return TableDataInfo::result($page->items(), $page->total());
    }

    // 下载导入记录关联的错误报告文件
    public function recordErrorReport(Request $request)
    {
        if ($denied = $this->checkPermi($request, 'system:import:record')) {
            return $denied;
        }
        $recordId = intval($request->get('recordId', 0));
        $relativePath = (new TableImportService())->recordErrorFilePath($recordId);
        if (!$relativePath) {
            return AjaxResult::error('该记录没有错误报告');
        }

        // 安全防护：限制只能访问 profile/import 目录下的文件，禁止目录穿越
        $uploadDir = realpath(public_path() . '/profile/import');
        $filePath = realpath(public_path() . '/' . $relativePath);
        if ($uploadDir === false || $filePath === false || strpos($filePath, $uploadDir) !== 0 || !is_file($filePath)) {
            return AjaxResult::error('错误报告文件不存在');
        }
        return response()->download($filePath);
    }

    // 权限校验，无权限返回403响应
    private function checkPermi(Request $request, string $perm)
    {
        if (PermissionService::lacksPermi($request->loginUser, $perm)) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        return null;
    }
}
