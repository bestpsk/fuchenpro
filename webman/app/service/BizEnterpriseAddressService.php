<?php

namespace app\service;

use app\model\BizEnterpriseAddress;
use app\model\BizEnterprise;

/**
 * 企业收货地址池服务层，处理地址的增删改查与默认地址设置
 */
class BizEnterpriseAddressService
{
    // 按条件分页查询收货地址，支持按企业筛选与关键字搜索
    public function selectAddressList($params = [])
    {
        $query = BizEnterpriseAddress::query();

        if (!empty($params['enterprise_id'])) {
            $query->where('enterprise_id', $params['enterprise_id']);
        }
        if (!empty($params['enterprise_ids'])) {
            $ids = is_array($params['enterprise_ids']) ? $params['enterprise_ids'] : explode(',', $params['enterprise_ids']);
            $ids = array_filter(array_map('intval', $ids));
            if (!empty($ids)) {
                $query->whereIn('enterprise_id', $ids);
            }
        }
        if (!empty($params['keyword'])) {
            $kw = $params['keyword'];
            $query->where(function ($q) use ($kw) {
                $q->where('receiver_name', 'like', '%' . $kw . '%')
                  ->orWhere('receiver_phone', 'like', '%' . $kw . '%')
                  ->orWhere('receiver_address', 'like', '%' . $kw . '%');
            });
        }
        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }

        $pageNum = intval($params['page_num'] ?? 1);
        $pageSize = intval($params['page_size'] ?? 10);
        $result = $query->orderBy('is_default', 'desc')->orderBy('address_id', 'desc')
            ->paginate($pageSize, ['*'], 'page', $pageNum);

        // 补充企业名称
        $enterpriseIds = collect($result->items())->pluck('enterprise_id')->filter()->unique();
        $enterprises = BizEnterprise::whereIn('enterprise_id', $enterpriseIds)->get()->keyBy('enterprise_id');
        foreach ($result->items() as $item) {
            $enterprise = $enterprises->get($item->enterprise_id);
            $item->enterprise_name = $enterprise ? $enterprise->enterprise_name : null;
        }

        return $result;
    }

    // 根据ID查询地址详情
    public function selectAddressById($addressId)
    {
        $address = BizEnterpriseAddress::find($addressId);
        if ($address) {
            $enterprise = BizEnterprise::find($address->enterprise_id);
            $address->enterprise_name = $enterprise ? $enterprise->enterprise_name : null;
        }
        return $address;
    }

    // 新增收货地址；同企业同姓名+电话+地址视为重复直接返回成功（出库弹窗"保存为收货地址"去重）
    public function insertAddress($data)
    {
        $exists = BizEnterpriseAddress::where('enterprise_id', $data['enterprise_id'] ?? 0)
            ->where('receiver_name', $data['receiver_name'] ?? '')
            ->where('receiver_phone', $data['receiver_phone'] ?? '')
            ->where('receiver_address', $data['receiver_address'] ?? '')
            ->first();
        if ($exists) {
            return true;
        }

        // 首条地址自动设为默认，保证每个企业至少有默认地址
        $count = BizEnterpriseAddress::where('enterprise_id', $data['enterprise_id'] ?? 0)->count();
        if (($data['is_default'] ?? '0') === '1' || $count === 0) {
            $data['is_default'] = '1';
        } else {
            $data['is_default'] = '0';
        }

        $data['create_time'] = date('Y-m-d H:i:s');
        $created = BizEnterpriseAddress::create($data);

        if (($data['is_default'] ?? '0') === '1') {
            $this->applyDefault(intval($data['enterprise_id']), $created->address_id);
        }
        return true;
    }

    // 修改收货地址
    public function updateAddress($data)
    {
        $addressId = $data['address_id'] ?? 0;
        $address = BizEnterpriseAddress::find($addressId);
        if (!$address) {
            return false;
        }
        $data['update_time'] = date('Y-m-d H:i:s');
        BizEnterpriseAddress::where('address_id', $addressId)->update(
            array_intersect_key($data, array_flip((new BizEnterpriseAddress())->getFillable()))
        );

        if (($data['is_default'] ?? '0') === '1') {
            $this->applyDefault(intval($address->enterprise_id), $addressId);
        }
        return true;
    }

    // 批量删除收货地址
    public function deleteAddressByIds($addressIds)
    {
        return BizEnterpriseAddress::whereIn('address_id', $addressIds)->delete() > 0;
    }

    // 设为默认地址（同企业其余地址取消默认）
    public function setDefault($addressId)
    {
        $address = BizEnterpriseAddress::find($addressId);
        if (!$address) {
            return false;
        }
        BizEnterpriseAddress::where('address_id', $addressId)->update(['is_default' => '1', 'update_time' => date('Y-m-d H:i:s')]);
        $this->applyDefault(intval($address->enterprise_id), $addressId);
        return true;
    }

    // 同企业内仅保留指定地址为默认，其余取消默认
    private function applyDefault($enterpriseId, $keepAddressId)
    {
        $query = BizEnterpriseAddress::where('enterprise_id', $enterpriseId);
        if ($keepAddressId) {
            $query->where('address_id', '!=', $keepAddressId);
        }
        $query->update(['is_default' => '0']);
    }
}
