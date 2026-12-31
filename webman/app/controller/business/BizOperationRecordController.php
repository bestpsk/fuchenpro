<?php

namespace app\controller\business;

use support\Request;
use app\service\BizOperationRecordService;
use app\service\PermissionService;
use app\common\AjaxResult;
use app\common\TableDataInfo;

/**
 * 操作记录控制器
 *
 * 负责客户操作记录的增删查功能，包括按条件分页查询操作记录列表、
 * 新增操作记录（自动扣减套餐次数并写入客户档案）、
 * 批量删除操作记录、获取操作记录详情（含批次内所有项目）
 */
class BizOperationRecordController
{
    // 分页查询操作记录列表，支持按客户、企业、门店、套餐、日期范围等条件筛选
    public function list(Request $request)
    {
        $service = new BizOperationRecordService();
        $params = convert_to_snake_case($request->all());
        $params['login_user'] = $request->loginUser;
        $result = $service->selectRecordList($params);
        return TableDataInfo::result($result->items(), $result->total());
    }

    // 新增操作记录，自动填充操作人信息，套餐消费类型时扣减套餐次数并写入客户档案
    public function add(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:sales:operation')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        try {
            $data = convert_to_snake_case($request->post());
            $data['create_by'] = $request->loginUser->user->user_name ?? '';
            if (empty($data['operator_user_id'])) {
                $data['operator_user_id'] = $request->loginUser->user->user_id ?? 0;
            }
            if (empty($data['operator_user_name'])) {
                $data['operator_user_name'] = $request->loginUser->user->nick_name ?? $request->loginUser->user->user_name ?? '';
            }
            // 归属字段兜底：未传时部门=登录人部门、销售人=登录人（兼容旧客户端）
            \app\common\AttributionDefaults::fill($data, $request->loginUser);
            $service = new BizOperationRecordService();
            $result = $service->insertRecord($data);
            return AjaxResult::toAjax($result ? 1 : 0);
        } catch (\Exception $e) {
            // 业务异常（如退单审核中冻结操作、套餐次数不足）返回具体提示，避免 500 空体
            return AjaxResult::error($e->getMessage());
        }
    }

    // 批量删除操作记录（按ID逗号分隔）
    public function remove(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:sales:operationRemove')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $recordIds = $request->input('recordIds', '');
        if (!is_array($recordIds)) {
            $recordIds = explode(',', $recordIds);
        }
        $recordIds = array_map('intval', array_filter($recordIds));
        $service = new BizOperationRecordService();
        try {
            $result = $service->deleteRecordByIds($recordIds);
        } catch (\Throwable $e) {
            return AjaxResult::error($e->getMessage());
        }
        return AjaxResult::toAjax($result ? 1 : 0);
    }

    // 获取操作记录详情，包含同一批次的所有操作项目及关联的企业/门店名称
    public function getInfo(Request $request, $id)
    {
        // 详情查询权限与列表入口对应（销售开单/操作记录列表/订单管理/首页最近订单），任一权限通过即可
        if (PermissionService::lacksPermi($request->loginUser, 'business:sales:operationList')
            && PermissionService::lacksPermi($request->loginUser, 'business:sales:query')
            && PermissionService::lacksPermi($request->loginUser, 'business:order:query')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $service = new BizOperationRecordService();
        $result = $service->getRecordDetailById(intval($id));
        if (!$result) {
            return AjaxResult::error('操作记录不存在');
        }
        return AjaxResult::success($result);
    }
}
