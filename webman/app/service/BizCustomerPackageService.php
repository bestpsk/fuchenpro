<?php

namespace app\service;

use app\model\BizCustomerPackage;
use app\model\BizPackageItem;
use app\service\DataScopeService;


/**
 * 客户套餐服务层
 *
 * 处理客户已购套餐的查询
 */
class BizCustomerPackageService
{
    // 按条件分页查询客户套餐列表，关联查询套餐明细
    public function selectPackageList($params = [])
    {
        $query = BizCustomerPackage::query();
        if (!empty($params['customer_id'])) $query->where('customer_id', $params['customer_id']);
        if (!empty($params['enterprise_id'])) $query->where('enterprise_id', $params['enterprise_id']);
        if (!empty($params['store_id'])) $query->where('store_id', $params['store_id']);
        if (isset($params['status']) && $params['status'] !== '') $query->where('status', $params['status']);
        DataScopeService::applyUserScope($query, $params['login_user'], 'enterprise_id', 'enterprise');
        $pageNum = intval($params['page_num'] ?? 1);
        $pageSize = intval($params['page_size'] ?? 10);
        return $query->with('items')->orderBy('package_id', 'desc')->paginate($pageSize, ['*'], 'page', $pageNum);
    }

    // 客户卡管理：按卡项（品项）粒度分页查询客户卡与卡余，供查账与对接（企业/门店维度）
    public function selectCustomerCardList($params = [])
    {
        $query = BizPackageItem::query()
            ->from('biz_package_item as i')
            ->join('biz_customer_package as p', 'p.package_id', '=', 'i.package_id')
            ->leftJoin('biz_card_item as c', 'c.card_item_id', '=', 'i.card_item_id')
            ->selectRaw('p.package_id, p.package_no, p.customer_id, p.customer_name, p.enterprise_id, p.enterprise_name, p.store_id, p.store_name, p.package_name, p.total_amount, p.paid_amount as package_paid_amount, p.owed_amount as package_owed_amount, p.status, p.expire_date, p.create_time, i.package_item_id, i.card_item_id, i.product_name, i.unit_price, i.plan_price, i.deal_price, i.paid_amount, i.owed_amount, i.total_quantity, i.used_quantity, i.remaining_quantity, c.card_item_name, c.service_type');
        if (!empty($params['customer_id'])) $query->where('p.customer_id', $params['customer_id']);
        if (!empty($params['enterprise_id'])) $query->where('p.enterprise_id', $params['enterprise_id']);
        if (!empty($params['store_id'])) $query->where('p.store_id', $params['store_id']);
        if (!empty($params['card_item_id'])) $query->where('i.card_item_id', $params['card_item_id']);
        if (isset($params['status']) && $params['status'] !== '') $query->where('p.status', $params['status']);
        if (isset($params['remaining']) && $params['remaining'] !== '') {
            // 1=有卡余，0=已用完
            $query->where('i.remaining_quantity', $params['remaining'] === '1' ? '>' : '=', 0);
        }
        if (!empty($params['keyword'])) {
            $kw = $params['keyword'];
            $query->where(function ($q) use ($kw) {
                $q->where('p.customer_name', 'like', "%{$kw}%")
                    ->orWhere('p.package_no', 'like', "%{$kw}%")
                    ->orWhere('i.product_name', 'like', "%{$kw}%");
            });
        }
        DataScopeService::applyUserScope($query, $params['login_user'], 'enterprise_id', 'enterprise');
        $pageNum = intval($params['page_num'] ?? 1);
        $pageSize = intval($params['page_size'] ?? 10);
        return $query->orderBy('p.create_time', 'desc')->orderBy('i.package_item_id', 'desc')
            ->paginate($pageSize, ['*'], 'page', $pageNum);
    }

    // 根据ID查询套餐及明细
    public function selectPackageById($packageId)
    {
        return BizCustomerPackage::with('items')->find($packageId);
    }

    // 查询指定客户的所有套餐，可按状态筛选（0=未使用 1=使用中 2=已用完）
    public function selectPackagesByCustomer($customerId, $status = null, $params = [])
    {
        $query = BizCustomerPackage::query();
        $query->where('customer_id', $customerId);
        if ($status !== null && $status !== '') {
            $query->where('status', $status);
        } else {
            $query->whereIn('status', ['1', '2']);
        }
        // 客户套餐为公共数据，不做数据权限过滤：选卡列表需显示该客户全部卡项，仅可操作类型（驻店操作）可被选中
        $packages = $query->with('items')->orderBy('package_id', 'desc')->get();
        // 附带卡项服务类型（'1'=门店操作，'2'=驻店操作，缺省'1'）：持卡明细展示类别；两类卡均可操作，门店操作卡只扣持卡次数/金额不扣方案服务额度
        $cardIds = collect();
        foreach ($packages as $package) {
            foreach ($package->items as $item) {
                if (!empty($item->card_item_id)) {
                    $cardIds->push($item->card_item_id);
                }
            }
        }
        $serviceMap = $cardIds->isEmpty() ? collect() : \app\model\BizCardItem::whereIn('card_item_id', $cardIds->unique()->values())->pluck('service_type', 'card_item_id');
        foreach ($packages as $package) {
            foreach ($package->items as $item) {
                $item->service_type = strval($serviceMap[$item->card_item_id] ?? '') === '2' ? '2' : '1';
            }
        }
        return $packages;
    }
}
