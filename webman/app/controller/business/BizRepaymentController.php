<?php

namespace app\controller\business;

use support\Request;
use app\service\BizRepaymentService;
use app\service\PermissionService;
use app\common\AjaxResult;
use app\common\TableDataInfo;

/**
 * 还款管理控制器
 *
 * 负责客户还款记录的查询、新增、审核和取消等功能，
 * 还款关联客户套餐，支持自动审核和手动审核两种模式
 */
class BizRepaymentController
{
    // 分页查询还款记录列表
    public function list(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:sales:repayment')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $service = new BizRepaymentService();
        $params = convert_to_snake_case($request->all());
        $params['login_user'] = $request->loginUser;
        $result = $service->selectRepaymentList($params);
        return TableDataInfo::result($result->items(), $result->total());
    }

    // 根据ID获取还款记录详情
    public function getInfo(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:sales:repayment')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $parts = explode('/', $request->path());
        $repaymentId = intval(end($parts));
        $service = new BizRepaymentService();
        $record = $service->selectRepaymentById($repaymentId);
        if (!$record) {
            return AjaxResult::error('还款记录不存在');
        }
        return AjaxResult::success($record);
    }

    // 查询指定客户的欠款套餐列表（用于还款时选择套餐）
    public function owedPackages(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:sales:repayment')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $customerId = $request->get('customerId') ?? $request->get('customer_id');
        if (!$customerId) {
            return AjaxResult::error('客户ID不能为空');
        }
        $service = new BizRepaymentService();
        $list = $service->selectOwedPackageList($customerId, $request->loginUser);
        return AjaxResult::success($list);
    }

    // 新增还款记录，支持自动审核模式，需指定客户、套餐和还款金额
    public function add(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:sales:repayment')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $data = convert_to_snake_case($request->post());

        if (empty($data['customer_id'])) {
            return AjaxResult::error('客户ID不能为空');
        }
        if (empty($data['package_id'])) {
            return AjaxResult::error('套餐ID不能为空');
        }
        if (empty($data['repayment_amount']) || $data['repayment_amount'] <= 0) {
            return AjaxResult::error('还款金额必须大于0');
        }
        
        $data['create_by'] = $request->loginUser->user->user_name ?? '';
        $data['creator_user_id'] = $request->loginUser->user->user_id ?? 0;
        $data['creator_user_name'] = $request->loginUser->user->nick_name ?? $request->loginUser->user->user_name ?? '';

        // 归属字段兜底：优先沿用欠款订单的部门/销售人/管理人（还款默认关联原订单，可修改），其次登录人
        $sourceOrderId = $data['order_id'] ?? 0;
        if (empty($sourceOrderId) && !empty($data['package_id'])) {
            $sourceOrderId = \app\model\BizCustomerPackage::where('package_id', $data['package_id'])->value('order_id');
        }
        $sourceOrder = !empty($sourceOrderId) ? \app\model\BizSalesOrder::find($sourceOrderId) : null;
        \app\common\AttributionDefaults::fill($data, $request->loginUser, $sourceOrder);

        $service = new BizRepaymentService();
        
        $autoAudit = !empty($data['auto_audit']) || !empty($data['autoAudit']);
        
        try {
            $result = $service->insertRepayment($data, $autoAudit);
            return AjaxResult::success($result);
        } catch (\Throwable $e) {
            return AjaxResult::error('添加还款记录失败，请稍后重试');
        }
    }

    // 审核还款记录，审核通过后更新套餐还款状态
    public function audit(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:sales:repaymentAudit')) { return json(['code' => 403, 'msg' => '没有操作权限']); }
        $repaymentId = $request->post('repaymentId') ?? $request->post('repayment_id');
        if (!$repaymentId) {
            return AjaxResult::error('还款ID不能为空');
        }
        
        $auditBy = $request->loginUser->user->nick_name ?? $request->loginUser->user->user_name ?? '';
        $service = new BizRepaymentService();
        
        try {
            $result = $service->auditRepayment($repaymentId, $auditBy);
            if ($result) {
                return AjaxResult::success('审核成功');
            } else {
                return AjaxResult::error('审核失败，该记录可能已被审核或不存在');
            }
        } catch (\Throwable $e) {
            return AjaxResult::error('审核失败，请稍后重试');
        }
    }

    // 取消还款记录（待审核/已审核均可取消，已审核的会级联回滚套餐欠款并取消还款订单）
    public function cancel(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:sales:repaymentCancel')) { return json(['code' => 403, 'msg' => '没有操作权限']); }
        $repaymentId = $request->post('repaymentId') ?? $request->post('repayment_id');
        if (!$repaymentId) {
            return AjaxResult::error('还款ID不能为空');
        }

        $service = new BizRepaymentService();
        try {
            $result = $service->cancelRepayment($repaymentId);
        } catch (\Throwable $e) {
            return AjaxResult::error('取消失败：' . $e->getMessage());
        }

        if ($result) {
            return AjaxResult::success('取消成功');
        } else {
            return AjaxResult::error('取消失败，该记录可能已被取消或不存在');
        }
    }
}
