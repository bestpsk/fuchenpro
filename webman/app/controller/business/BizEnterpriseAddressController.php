<?php

namespace app\controller\business;

use support\Request;
use app\service\BizEnterpriseAddressService;
use app\service\PermissionService;
use app\common\AjaxResult;
use app\common\TableDataInfo;

/**
 * 企业收货地址控制器
 *
 * 负责企业收货地址池的增删改查与默认地址设置，供出库物流发货选择收货信息
 */
class BizEnterpriseAddressController
{
    // 分页查询收货地址，支持按企业、关键字筛选
    public function list(Request $request)
    {
        $service = new BizEnterpriseAddressService();
        $params = convert_to_snake_case($request->all());
        $result = $service->selectAddressList($params);
        return TableDataInfo::result($result->items(), $result->total());
    }

    // 根据ID获取地址详情
    public function getInfo(Request $request)
    {
        $parts = explode('/', $request->path());
        $addressId = intval(end($parts));
        $service = new BizEnterpriseAddressService();
        $address = $service->selectAddressById($addressId);
        if (!$address) return AjaxResult::error('收货地址不存在');
        return AjaxResult::success($address);
    }

    // 新增收货地址
    public function add(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:address:add')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $data = convert_to_snake_case($request->post());
        if (empty($data['enterprise_id'])) return AjaxResult::error('请选择所属企业');
        if (empty($data['receiver_name'])) return AjaxResult::error('请填写收货人');
        if (empty($data['receiver_address'])) return AjaxResult::error('请填写收货地址');
        $data['create_by'] = $request->loginUser->user->user_name ?? '';
        $service = new BizEnterpriseAddressService();
        $result = $service->insertAddress($data);
        return AjaxResult::toAjax($result ? 1 : 0);
    }

    // 修改收货地址
    public function edit(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:address:edit')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $data = convert_to_snake_case($request->post());
        if (empty($data['address_id'])) return AjaxResult::error('地址ID不能为空');
        $data['update_by'] = $request->loginUser->user->user_name ?? '';
        $service = new BizEnterpriseAddressService();
        $result = $service->updateAddress($data);
        return AjaxResult::toAjax($result ? 1 : 0);
    }

    // 批量删除收货地址
    public function remove(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:address:remove')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $addressIds = explode(',', $request->input('addressIds', ''));
        $addressIds = array_map('intval', array_filter($addressIds));
        if (empty($addressIds)) return AjaxResult::error('请选择要删除的地址');
        $service = new BizEnterpriseAddressService();
        $result = $service->deleteAddressByIds($addressIds);
        return AjaxResult::toAjax($result ? 1 : 0);
    }

    // 设为默认地址
    public function setDefault(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:address:edit')) {
            return json(['code' => 403, 'msg' => '没有操作权限']);
        }
        $addressId = intval($request->post('addressId', 0));
        if (!$addressId) return AjaxResult::error('地址ID不能为空');
        $service = new BizEnterpriseAddressService();
        $result = $service->setDefault($addressId);
        return AjaxResult::toAjax($result ? 1 : 0);
    }
}
