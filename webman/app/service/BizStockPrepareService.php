<?php

namespace app\service;

use app\model\BizStockPrepare;
use app\model\BizStockPrepareItem;
use app\model\BizStockPrepareOrder;
use app\model\BizCardItem;
use app\model\BizCardItemProduct;
use app\model\BizStockOut;
use app\model\BizStockOutItem;
use app\model\BizProduct;
use app\model\BizPlan;
use app\model\BizPlanItem;
use app\model\BizSalesOrder;
use app\model\BizOrderItem;
use app\model\BizRepaymentRecord;
use app\service\DataScopeService;
use app\service\SysDictTypeService;
use support\Db;


class BizStockPrepareService
{
    public function selectPrepareList($params = [])
    {
        $query = BizStockPrepare::query();
        if (!empty($params['enterprise_id'])) {
            $query->where('enterprise_id', $params['enterprise_id']);
        }
        if (!empty($params['store_id'])) {
            $query->where('store_id', $params['store_id']);
        }
        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }
        // 审核状态筛选（订单备货双审流程：0草稿/1待企业审/3待财务审/4财务通过）
        if (isset($params['audit_status']) && $params['audit_status'] !== '') {
            $query->where('audit_status', $params['audit_status']);
        }
        if (!empty($params['order_no'])) {
            $query->where('order_no', 'like', '%' . $params['order_no'] . '%');
        }
        if (!empty($params['prepare_no'])) {
            $query->where('prepare_no', 'like', '%' . $params['prepare_no'] . '%');
        }
        if (!empty($params['warehouse_id'])) {
            $query->where('warehouse_id', $params['warehouse_id']);
        }
        // 来源筛选：order=订单备货, plan=方案备货
        $prepareType = $params['prepare_type'] ?? '';
        if ($prepareType === 'order') {
            // 多订单合并后 order_id 为 null，通过关联表 biz_stock_prepare_order 判断
            $query->whereExists(function ($q) {
                $q->select(Db::raw(1))
                  ->from('biz_stock_prepare_order')
                  ->whereColumn('biz_stock_prepare_order.prepare_id', 'biz_stock_prepare.prepare_id');
            });
        } else if ($prepareType === 'plan') {
            $query->whereNotNull('plan_id');
        }
        // 按具体方案ID过滤（方案详情页调用时传入）
        if (!empty($params['plan_id'])) {
            $query->where('plan_id', $params['plan_id']);
        }

        // 数据权限过滤：与 selectOrderListForPrepare 保持一致（仅非管理员生效）
        $loginUser = $params['login_user'] ?? null;
        if ($loginUser && method_exists($loginUser, 'isAdmin') && !$loginUser->isAdmin()) {
            $visibleUserIds = DataScopeService::getVisibleUserIds($loginUser);
            if (!empty($visibleUserIds)) {
                $query->whereIn('creator_user_id', $visibleUserIds);
            } else {
                // 无任何可见范围：直接给空结果
                $query->whereRaw('1=0');
            }
        }

        $pageNum = intval($params['page_num'] ?? 1);
        $pageSize = intval($params['page_size'] ?? 10);
        $result = $query->with('items.product', 'orders')->orderBy('prepare_id', 'desc')->paginate($pageSize, ['*'], 'page', $pageNum);

        // 补全字段
        // 批量获取方案信息，避免N+1查询
        $planIds = $result->pluck('plan_id')->filter()->unique()->toArray();
        $plans = BizPlan::whereIn('plan_id', $planIds)->get()->keyBy('plan_id');

        // 批量查询企业维度的备货进度（仅对订单备货类型的备货单有意义）
        $enterpriseIds = [];
        foreach ($result as $item) {
            if ($item->orders && $item->orders->count() > 0) {
                $enterpriseIds[] = $item->enterprise_id;
            }
        }
        $enterpriseIds = array_unique($enterpriseIds);

        $totalOrdersMap = [];
        $preparedOrdersMap = [];
        if (!empty($enterpriseIds)) {
            // 查询每个企业的可备货总订单数（已财务审核且订单状态为已完成）
            $totalOrdersMap = BizSalesOrder::whereIn('enterprise_id', $enterpriseIds)
                ->where('finance_audit_status', '1')
                ->where('order_status', '2')
                ->selectRaw('enterprise_id, COUNT(*) as cnt')
                ->groupBy('enterprise_id')
                ->pluck('cnt', 'enterprise_id')
                ->toArray();

            // 查询每个企业的已备货订单数（通过关联表 join 备货主表按企业统计）
            $preparedOrdersMap = Db::table('biz_stock_prepare_order')
                ->join('biz_stock_prepare', 'biz_stock_prepare_order.prepare_id', '=', 'biz_stock_prepare.prepare_id')
                ->whereIn('biz_stock_prepare.enterprise_id', $enterpriseIds)
                ->selectRaw('biz_stock_prepare.enterprise_id, COUNT(DISTINCT biz_stock_prepare_order.order_id) as cnt')
                ->groupBy('biz_stock_prepare.enterprise_id')
                ->pluck('cnt', 'enterprise_id')
                ->toArray();
        }

        foreach ($result as $item) {
            $item->product_count = $item->items ? $item->items->count() : 0;
            $item->pending_quantity = $item->remaining_quantity;
            $item->pending_amount = $item->remaining_amount;
            // 补全方案关联信息
            $item->planId = $item->plan_id;
            $item->planNo = $item->plan_no;
            if ($item->plan_id) {
                $plan = $plans->get($item->plan_id);
                $item->planName = $plan ? $plan->plan_name : '';
            }
            // 备货进度：已备货订单数/企业总订单数（方案备货无订单显示 -）
            if ($item->orders && $item->orders->count() > 0) {
                $total = $totalOrdersMap[$item->enterprise_id] ?? 0;
                $prepared = $preparedOrdersMap[$item->enterprise_id] ?? 0;
                $item->prepare_progress = $prepared . '/' . $total;
            } else {
                $item->prepare_progress = '-';
            }
        }

        return $result;
    }

    public function selectPrepareById($prepareId)
    {
        $prepare = BizStockPrepare::with('items.product', 'orders')->find($prepareId);
        if (!$prepare) return null;

        // 补全主表字段
        $prepare->product_count = $prepare->items ? $prepare->items->count() : 0;
        $prepare->pending_quantity = $prepare->remaining_quantity;
        $prepare->pending_amount = $prepare->remaining_amount;
        // 补全方案关联信息
        $prepare->planId = $prepare->plan_id;
        $prepare->planNo = $prepare->plan_no;
        if ($prepare->plan_id) {
            $plan = BizPlan::where('plan_id', $prepare->plan_id)->first();
            $prepare->planName = $plan ? $plan->plan_name : '';
            if ($plan) {
                $prepare->giftAmount = $plan->gift_amount;
                $prepare->shippedAmount = $plan->shipped_amount;
                $prepare->planAmount = $plan->plan_amount;
                $prepare->remainingAmount = $plan->remaining_amount;
            }
        }

        // 补全items字段
        if ($prepare->items) {
            // 批量获取字典值
            // 使用字典缓存接口，避免直接查表
            $unitDictList = SysDictTypeService::selectDictDataByType('biz_product_unit');
            $unitDicts = [];
            if (is_array($unitDictList) || $unitDictList instanceof \Traversable) {
                foreach ($unitDictList as $d) {
                    $val = is_array($d) ? ($d['dict_value'] ?? null) : (is_object($d) ? ($d->dict_value ?? null) : null);
                    $label = is_array($d) ? ($d['dict_label'] ?? '') : (is_object($d) ? ($d->dict_label ?? '') : '');
                    if ($val !== null) $unitDicts[$val] = $label;
                }
            }
            $specDictList = SysDictTypeService::selectDictDataByType('biz_product_spec');
            $specDicts = [];
            if (is_array($specDictList) || $specDictList instanceof \Traversable) {
                foreach ($specDictList as $d) {
                    $val = is_array($d) ? ($d['dict_value'] ?? null) : (is_object($d) ? ($d->dict_value ?? null) : null);
                    $label = is_array($d) ? ($d['dict_label'] ?? '') : (is_object($d) ? ($d->dict_label ?? '') : '');
                    if ($val !== null) $specDicts[$val] = $label;
                }
            }

            foreach ($prepare->items as $item) {
                $product = $item->product;
                $item->prepare_item_id = $item->item_id;
                $item->planItemId = $item->plan_item_id;
                $item->product_code = $product ? $product->product_code : '';
                $item->unit_label = isset($unitDicts[$item->unit]) ? $unitDicts[$item->unit] : '';
                $item->spec_label = isset($specDicts[$item->spec]) ? $specDicts[$item->spec] : '';
                $item->sale_price_spec = $product ? floatval($product->sale_price_spec) : 0;
                $item->main_sale_price = $product ? floatval($product->sale_price) : 0;
                $item->total_quantity = $item->quantity;
                $item->pending_quantity = $item->remaining_quantity;
                $item->pending_amount = $item->remaining_amount;
            }
        }

        if ($prepare->orders) {
            $orderIds = $prepare->orders->pluck('order_id')->toArray();
            $salesOrders = BizSalesOrder::whereIn('order_id', $orderIds)->get()->keyBy('order_id');
            // 批量获取订单品项明细（详情第四层：套餐包含的项目）
            $orderItemsMap = BizOrderItem::whereIn('order_id', $orderIds)->get()->groupBy('order_id');
            foreach ($prepare->orders as $po) {
                $so = $salesOrders->get($po->order_id);
                if ($so) {
                    $po->deal_amount = $so->deal_amount;
                    $po->paid_amount = $so->paid_amount;
                    $po->owed_amount = $so->owed_amount;
                    $po->order_status = $so->order_status;
                    $po->source_type = $so->source_type;
                    // 快照优先（生成备货单时点金额构成），无快照的旧数据实时兜底
                    $po->package_name = $po->package_name ?: $so->package_name;
                    $po->creator_user_name = $so->creator_user_name;
                    $po->create_time = $so->create_time;
                    if (floatval($po->order_amount) == 0 && floatval($so->deal_amount) > 0) {
                        $po->order_amount = $so->deal_amount;
                    }
                }
                $po->order_items = $orderItemsMap->get($po->order_id) ?? collect([]);
            }
        }

        // 订单备货：补全审核人名称（企业/财务）
        $userIds = array_filter([
            $prepare->enterprise_approver_id ? intval($prepare->enterprise_approver_id) : null,
            $prepare->finance_approver_id ? intval($prepare->finance_approver_id) : null,
        ]);
        if (!empty($userIds)) {
            $users = Db::table('sys_user')->whereIn('user_id', $userIds)
                ->pluck('nick_name', 'user_id')->toArray();
            $prepare->enterprise_approver_name = $users[$prepare->enterprise_approver_id] ?? '';
            $prepare->finance_approver_name = $users[$prepare->finance_approver_id] ?? '';
        } else {
            $prepare->enterprise_approver_name = '';
            $prepare->finance_approver_name = '';
        }
        return $prepare;
    }

    /**
     * 查询可备货订单列表（已财务审核且未备货）
     */
    public function selectOrderListForPrepare($params, $loginUser)
    {
        $query = BizSalesOrder::where('finance_audit_status', '1')
            ->where('order_status', '2')
            // 仅开单订单参与备货，排除操作/还款订单
            ->where('source_type', '0');

        // 备货状态筛选：unprepared=未备货, prepared=已备货, 空=全部（使用 whereExists 避免全表大数组）
        $prepareStatus = $params['prepare_status'] ?? '';
        if ($prepareStatus === 'unprepared') {
            $query->whereNotExists(function ($q) {
                $q->select(Db::raw(1))
                    ->from('biz_stock_prepare_order')
                    ->whereColumn('biz_stock_prepare_order.order_id', 'biz_sales_order.order_id');
            });
        } elseif ($prepareStatus === 'prepared') {
            $query->whereExists(function ($q) {
                $q->select(Db::raw(1))
                    ->from('biz_stock_prepare_order')
                    ->whereColumn('biz_stock_prepare_order.order_id', 'biz_sales_order.order_id');
            });
        }

        if (!empty($params['order_no'])) {
            $query->where('order_no', 'like', '%' . $params['order_no'] . '%');
        }
        if (!empty($params['customer_name'])) {
            $query->where('customer_name', 'like', '%' . $params['customer_name'] . '%');
        }
        if (!empty($params['enterprise_id'])) {
            $query->where('enterprise_id', $params['enterprise_id']);
        }
        if (!empty($params['store_id'])) {
            $query->where('store_id', $params['store_id']);
        }
        if (!empty($params['begin_time'])) {
            $query->where('create_time', '>=', $params['begin_time'] . ' 00:00:00');
        }
        if (!empty($params['end_time'])) {
            $query->where('create_time', '<=', $params['end_time'] . ' 23:59:59');
        }
        if (!empty($params['keyword'])) {
            $kw = $params['keyword'];
            $query->where(function ($q) use ($kw) {
                $q->where('order_no', 'like', '%' . $kw . '%')
                  ->orWhere('customer_name', 'like', '%' . $kw . '%')
                  ->orWhere('enterprise_name', 'like', '%' . $kw . '%')
                  ->orWhere('store_name', 'like', '%' . $kw . '%');
            });
        }

        // 数据权限过滤
        if ($loginUser && !$loginUser->isAdmin()) {
            $visibleUserIds = DataScopeService::getVisibleUserIds($loginUser);
            $query->whereIn('creator_user_id', $visibleUserIds);
        }

        $query->orderByDesc('create_time');
        $pageSize = intval($params['page_size'] ?? 10);
        $pageNum = intval($params['page_num'] ?? 1);
        $result = $query->paginate($pageSize, ['*'], 'page', $pageNum);

        // 为当前页订单添加备货状态标记（仅查当前页 ID，避免数据量大时拉全表）
        $collection = $result->getCollection();
        $orderIds = $collection->pluck('order_id')->filter()->toArray();
        $preparedOrderIds = [];
        if (!empty($orderIds)) {
            $preparedOrderIds = BizStockPrepareOrder::whereIn('order_id', $orderIds)
                ->pluck('order_id')->toArray();
        }
        $preparedOrderIds = array_flip($preparedOrderIds);
        foreach ($collection as $item) {
            $item->prepare_status = isset($preparedOrderIds[$item->order_id]) ? '1' : '0';
        }

        return $result;
    }

    /**
     * 根据订单ID手动创建备货
     */
    public function createFromOrder($orderId, $loginUser = null)
    {
        $order = BizSalesOrder::with('items')->find($orderId);
        if (!$order) {
            throw new \Exception('订单不存在');
        }

        if ($order->finance_audit_status !== '1') {
            throw new \Exception('订单未通过财务审核，无法备货');
        }

        // 幂等校验：同一订单不能重复备货
        $exists = BizStockPrepareOrder::where('order_id', $orderId)->exists();
        if ($exists) {
            throw new \Exception('该订单已备货，请勿重复操作');
        }

        // 统一走企业合并创建逻辑（含理论/实际数量、双审状态、订单金额快照）
        $result = $this->createEnterprisePrepareFromOrders([$order], $order->enterprise_id, $order->enterprise_name, $loginUser);

        if (!$result) {
            throw new \Exception('订单明细中无卡项，无法生成备货单');
        }

        return $result;
    }

    /**
     * 批量根据订单创建备货（按企业合并：同一次批量操作中同一企业的多个订单合并为一个备货单）
     */
    public function batchCreateFromOrder($orderIds, $loginUser = null)
    {
        $successCount = 0;
        $failedCount = 0;
        $skippedCount = 0;
        $details = [];

        // 1. 批量查询所有订单（含明细），避免循环内 N+1
        $orders = BizSalesOrder::with('items')->whereIn('order_id', $orderIds)->get()->keyBy('order_id');

        // 2. 校验 + 按企业分组
        $ordersByEnterprise = [];
        foreach ($orderIds as $orderId) {
            $order = $orders->get($orderId);
            if (!$order) {
                $failedCount++;
                $details[] = ['order_id' => $orderId, 'status' => 'failed', 'msg' => '订单不存在'];
                continue;
            }

            if ($order->finance_audit_status !== '1') {
                $skippedCount++;
                $details[] = ['order_id' => $orderId, 'order_no' => $order->order_no, 'status' => 'skipped', 'msg' => '未通过财务审核'];
                continue;
            }

            // 幂等校验：已备货的订单跳过
            $exists = BizStockPrepareOrder::where('order_id', $orderId)->exists();
            if ($exists) {
                $skippedCount++;
                $details[] = ['order_id' => $orderId, 'order_no' => $order->order_no, 'status' => 'skipped', 'msg' => '已备货'];
                continue;
            }

            $enterpriseId = $order->enterprise_id;
            if (!isset($ordersByEnterprise[$enterpriseId])) {
                $ordersByEnterprise[$enterpriseId] = [
                    'enterprise_id' => $enterpriseId,
                    'enterprise_name' => $order->enterprise_name,
                    'orders' => [],
                ];
            }
            $ordersByEnterprise[$enterpriseId]['orders'][] = $order;
        }

        // 3. 按企业合并创建备货单
        foreach ($ordersByEnterprise as $group) {
            $groupOrders = $group['orders'];
            try {
                $result = $this->createEnterprisePrepareFromOrders($groupOrders, $group['enterprise_id'], $group['enterprise_name'], $loginUser);
                if ($result) {
                    $successCount += count($groupOrders);
                    foreach ($groupOrders as $order) {
                        $details[] = ['order_id' => $order->order_id, 'order_no' => $order->order_no, 'status' => 'success', 'prepare_no' => $result->prepare_no];
                    }
                } else {
                    // 无卡项，整组跳过
                    $skippedCount += count($groupOrders);
                    foreach ($groupOrders as $order) {
                        $details[] = ['order_id' => $order->order_id, 'order_no' => $order->order_no, 'status' => 'skipped', 'msg' => '无卡项'];
                    }
                }
            } catch (\Throwable $e) {
                $failedCount += count($groupOrders);
                foreach ($groupOrders as $order) {
                    $details[] = ['order_id' => $order->order_id, 'status' => 'failed', 'msg' => $e->getMessage()];
                }
            }
        }

        return [
            'success_count' => $successCount,
            'failed_count' => $failedCount,
            'skipped_count' => $skippedCount,
            'details' => $details,
        ];
    }

    /**
     * 按企业合并多个订单创建一个备货单（企业维度，store_id/customer_id 置空）
     * 事务内双重幂等校验，汇总所有订单的卡项数量，反查货品并按 product_id 汇总。
     */
    public function createEnterprisePrepareFromOrders($orders, $enterpriseId, $enterpriseName, $loginUser = null)
    {
        return Db::transaction(function () use ($orders, $enterpriseId, $enterpriseName, $loginUser) {
            // 1. 事务内双重幂等校验，过滤掉事务开始前已被其他请求备货的订单
            $orderIds = [];
            foreach ($orders as $order) {
                $orderIds[] = $order->order_id;
            }
            $existingOrderIds = BizStockPrepareOrder::whereIn('order_id', $orderIds)->pluck('order_id')->toArray();
            if (!empty($existingOrderIds)) {
                $orders = array_values(array_filter($orders, function ($order) use ($existingOrderIds) {
                    return !in_array($order->order_id, $existingOrderIds);
                }));
                if (empty($orders)) return null;
                $orderIds = array_map(function ($order) {
                    return $order->order_id;
                }, $orders);
            }

            // 2. 汇总所有订单的卡项数量（跨订单累加）
            $cardItemIds = [];
            $orderItemMap = [];
            foreach ($orders as $order) {
                foreach ($order->items as $orderItem) {
                    $cardItemId = $orderItem->card_item_id ?? null;
                    if ($cardItemId) {
                        $cardItemIds[] = $cardItemId;
                        if (!isset($orderItemMap[$cardItemId])) {
                            $orderItemMap[$cardItemId] = 0;
                        }
                        $orderItemMap[$cardItemId] += intval($orderItem->quantity ?? 1);
                    }
                }
            }

            if (empty($cardItemIds)) return null;

            // 3. 反查货品并按 product_id 汇总（逻辑同 addToEnterprisePrepare）
            $cardItemProducts = BizCardItemProduct::whereIn('card_item_id', $cardItemIds)->get();
            $cardItemMap = BizCardItem::whereIn('card_item_id', $cardItemIds)->get()->keyBy('card_item_id');

            $productQuantities = [];
            foreach ($cardItemProducts as $cip) {
                $orderItemQty = $orderItemMap[$cip->card_item_id] ?? 0;
                if ($orderItemQty <= 0) continue;

                $cardItem = $cardItemMap->get($cip->card_item_id);
                $defaultQty = $cardItem ? intval($cardItem->default_quantity) : 1;
                $cipQty = intval($cip->quantity);
                // 单次数量：cip.quantity / defaultQty，保留 4 位精度避免累计误差
                $perTimeQty = $defaultQty > 0 ? bcdiv((string)$cipQty, (string)$defaultQty, 4) : (string)$cipQty;
                // 本货品该卡项的理论量 = 单次量 × 订单中卡项购买次数
                $quantity = (float) bcmul($perTimeQty, (string)$orderItemQty, 4);

                $productId = $cip->product_id;
                if (!isset($productQuantities[$productId])) {
                    $productQuantities[$productId] = [
                        'product_id' => $productId,
                        'card_item_id' => $cip->card_item_id,
                        'unit_type' => $cip->unit_type,
                        'pack_qty' => $cip->pack_qty,
                        'quantity' => 0.0,
                    ];
                }
                $productQuantities[$productId]['quantity'] += $quantity;
            }

            if (empty($productQuantities)) return null;

            // 4. 创建备货明细记录（统一存储为最小单位/副单位）
            $newItemRecords = [];
            $totalQuantity = 0;
            $totalAmount = 0;

            foreach ($productQuantities as $pq) {
                $product = BizProduct::find($pq['product_id']);
                $packQty = intval($pq['pack_qty']) > 0 ? intval($pq['pack_qty']) : 1;

                // 统一存储为最小单位（副单位）：unit_type='1'时需要乘以 pack_qty 转换
                if ($pq['unit_type'] === '1' && $packQty > 1) {
                    $pq['quantity'] = $pq['quantity'] * $packQty;
                }
                // 在单位换算全部完成后统一一次 round 取整，避免多次截断
                $pqQuantity = intval(round(floatval($pq['quantity'])));
                if ($pqQuantity < 0) $pqQuantity = 0;

                // sale_price 统一用副单位出货价（最小单位单价），与最小单位数量对应
                $salePrice = $product ? floatval($product->sale_price_spec) : 0;
                $amount = bcmul((string)$pqQuantity, (string)$salePrice, 2);
                $totalQuantity += $pqQuantity;
                $totalAmount = bcadd($totalAmount, $amount, 2);

                $newItemRecords[] = [
                    'product_id' => $pq['product_id'],
                    'product_name' => $product ? $product->product_name : '',
                    'unit' => $product ? $product->unit : null,
                    'spec' => $product ? $product->spec : null,
                    'unit_type' => $pq['unit_type'],
                    'pack_qty' => $pq['pack_qty'],
                    'sale_price' => $salePrice,
                    'quantity' => $pqQuantity,
                    'amount' => $amount,
                    'theory_quantity' => $pqQuantity,
                    'actual_quantity' => $pqQuantity,
                    'remaining_quantity' => $pqQuantity,
                    'remaining_amount' => $amount,
                ];
            }

            // 5. 订单金额构成快照（现金/耗卡/赠送/欠款）+ 门店数统计
            $orderSnapshots = [];
            $storeIds = [];
            foreach ($orders as $order) {
                $orderSnapshots[$order->order_id] = $this->buildOrderSnapshot($order);
                if ($order->store_id) {
                    $storeIds[$order->store_id] = true;
                }
            }
            // 欠款汇总与影响货品数（与订单快照同期口径）
            $debtSummary = $this->calcDebtSummary($orders, $orderSnapshots);

            // 6. 创建备货主表（以企业为单位，order_id/customer_id/store_id 留空）
            $prepareNo = $this->generatePrepareNo();
            $firstOrder = $orders[0];

            $prepare = BizStockPrepare::create([
                'prepare_no' => $prepareNo,
                'order_id' => null,
                'order_no' => null,
                'customer_id' => null,
                'customer_name' => null,
                'enterprise_id' => $enterpriseId,
                'enterprise_name' => $enterpriseName,
                'store_id' => null,
                'store_name' => null,
                'total_quantity' => $totalQuantity,
                'total_amount' => $totalAmount,
                'shipped_quantity' => 0,
                'shipped_amount' => 0,
                'remaining_quantity' => $totalQuantity,
                'remaining_amount' => $totalAmount,
                'status' => '0',
                // 订单备货双审流程：生成后为草稿，可先处理欠款/调整数量再提交审核
                'audit_status' => '0',
                'store_count' => count($storeIds),
                'order_count' => count($orders),
                'total_actual_quantity' => $totalQuantity,
                'total_debt_amount' => $debtSummary['total_debt'],
                'debt_affect_quantity' => $debtSummary['debt_affect'],
                'remark' => null,
                'create_by' => $loginUser ? ($loginUser->user->user_name ?? '') : ($firstOrder->create_by ?? ''),
                'creator_user_id' => $loginUser ? ($loginUser->user->user_id ?? null) : null,
                'create_time' => date('Y-m-d H:i:s'),
            ]);

            // 7. 创建备货明细
            foreach ($newItemRecords as $itemData) {
                $itemData['prepare_id'] = $prepare->prepare_id;
                $itemData['shipped_quantity'] = 0;
                $itemData['shipped_amount'] = 0;
                BizStockPrepareItem::create($itemData);
            }

            // 8. 创建关联订单记录（每个订单一条，含金额构成快照，保留各自 store_id/customer_id 用于展示）
            foreach ($orders as $order) {
                $snapshot = $orderSnapshots[$order->order_id];
                BizStockPrepareOrder::create([
                    'prepare_id' => $prepare->prepare_id,
                    'order_id' => $order->order_id,
                    'order_no' => $order->order_no,
                    'customer_id' => $order->customer_id,
                    'customer_name' => $order->customer_name,
                    'store_id' => $order->store_id,
                    'store_name' => $order->store_name,
                    'package_name' => $snapshot['package_name'],
                    'order_amount' => $snapshot['order_amount'],
                    'cash_amount' => $snapshot['cash_amount'],
                    'consumed_amount' => $snapshot['consumed_amount'],
                    'debt_amount' => $snapshot['debt_amount'],
                    'gift_amount' => $snapshot['gift_amount'],
                    'order_status_snapshot' => $snapshot['order_status_snapshot'],
                ]);
            }

            // 9. 订单置备货中
            BizSalesOrder::whereIn('order_id', $orderIds)->update([
                'prep_status' => '1',
                'update_time' => date('Y-m-d H:i:s'),
            ]);

            return $prepare;
        });
    }

    /**
     * 订单金额构成快照：现金(首付现金+已审核还款)/耗卡/赠送/欠款(剩余)
     */
    private function buildOrderSnapshot($order)
    {
        // 付款构成：通过品项付款子表按方式汇总
        $payments = Db::table('biz_order_item_payment as p')
            ->join('biz_order_item as oi', 'p.item_id', '=', 'oi.item_id')
            ->where('oi.order_id', $order->order_id)
            ->selectRaw("p.method, SUM(p.amount) as total")
            ->groupBy('p.method')
            ->pluck('total', 'method')
            ->toArray();

        $cashFirst = floatval($payments['cash'] ?? 0);
        $cardAmount = floatval($payments['card'] ?? 0);
        $giftAmount = floatval($payments['gift'] ?? 0);

        // 已审核还款计入现金
        $repaid = floatval(BizRepaymentRecord::where('order_id', $order->order_id)
            ->where('status', '1')
            ->sum('repayment_amount'));

        $cashAmount = round($cashFirst + $repaid, 2);
        // 剩余欠款 = 原欠款 - 已审核还款（还款冲抵欠款）
        $debtAmount = max(0, round(floatval($order->owed_amount) - $repaid, 2));

        $packageName = $order->package_name ?: '';
        if ($packageName === '' && $order->items && $order->items->count() > 0) {
            $packageName = $order->items->pluck('product_name')->filter()->unique()->take(3)->implode('、');
        }

        return [
            'package_name' => $packageName,
            'order_amount' => floatval($order->deal_amount),
            'cash_amount' => $cashAmount,
            'consumed_amount' => $cardAmount,
            'debt_amount' => $debtAmount,
            'gift_amount' => $giftAmount,
            'order_status_snapshot' => $order->order_status,
        ];
    }

    /**
     * 单订单各货品理论数量（最小单位）
     * 逻辑与备货明细汇总一致：order items → card_item → card_item_product 反查，
     * perTimeQty × 订单次数，unit_type='1' 时乘 pack_qty 换算为最小单位
     * @return array [product_id => 数量]
     */
    private function collectOrderProductQuantities($order)
    {
        $cardItemIds = [];
        $orderItemMap = [];
        foreach ($order->items as $orderItem) {
            $cardItemId = $orderItem->card_item_id ?? null;
            if ($cardItemId) {
                $cardItemIds[] = $cardItemId;
                $orderItemMap[$cardItemId] = ($orderItemMap[$cardItemId] ?? 0) + intval($orderItem->quantity ?? 1);
            }
        }
        if (empty($cardItemIds)) return [];

        $cardItemProducts = BizCardItemProduct::whereIn('card_item_id', $cardItemIds)->get();
        $cardItemMap = BizCardItem::whereIn('card_item_id', $cardItemIds)->get()->keyBy('card_item_id');

        $productQuantities = [];
        foreach ($cardItemProducts as $cip) {
            $orderItemQty = $orderItemMap[$cip->card_item_id] ?? 0;
            if ($orderItemQty <= 0) continue;
            $cardItem = $cardItemMap->get($cip->card_item_id);
            $defaultQty = $cardItem ? intval($cardItem->default_quantity) : 1;
            $cipQty = intval($cip->quantity);
            $perTimeQty = $defaultQty > 0 ? bcdiv((string)$cipQty, (string)$defaultQty, 4) : (string)$cipQty;
            $lineQty = (float) bcmul($perTimeQty, (string)$orderItemQty, 4);
            $productId = $cip->product_id;
            if (!isset($productQuantities[$productId])) {
                $productQuantities[$productId] = [
                    'quantity' => 0.0,
                    'unit_type' => $cip->unit_type,
                    'pack_qty' => $cip->pack_qty,
                ];
            }
            $productQuantities[$productId]['quantity'] += $lineQty;
        }

        // 统一换算为最小单位（与备货明细存储口径一致）
        $result = [];
        foreach ($productQuantities as $productId => $pq) {
            $packQty = intval($pq['pack_qty']) > 0 ? intval($pq['pack_qty']) : 1;
            $qty = floatval($pq['quantity']);
            if ($pq['unit_type'] === '1' && $packQty > 1) {
                $qty = $qty * $packQty;
            }
            $result[$productId] = max(0, intval(round($qty)));
        }
        return $result;
    }

    /**
     * 欠款汇总与影响货品数
     * total_debt = Σ 订单欠款（>0 部分，口径同 buildOrderSnapshot：owed - 已审核还款）
     * debt_affect = Σ 每欠款订单应扣数 round(欠款/订单金额 × 该订单理论货品总数)
     * @param array $snapshots 订单快照 [order_id => snapshot]，未传时欠款实时计算
     */
    private function calcDebtSummary($orders, $snapshots = [])
    {
        $totalDebt = 0;
        $perOrderDeduct = [];
        $perOrderProductQty = [];
        foreach ($orders as $order) {
            $productQty = $this->collectOrderProductQuantities($order);
            $perOrderProductQty[$order->order_id] = $productQty;

            if (isset($snapshots[$order->order_id])) {
                $debt = floatval($snapshots[$order->order_id]['debt_amount']);
            } else {
                $repaid = floatval(BizRepaymentRecord::where('order_id', $order->order_id)
                    ->where('status', '1')
                    ->sum('repayment_amount'));
                $debt = max(0, round(floatval($order->owed_amount) - $repaid, 2));
            }
            if ($debt > 0) {
                $totalDebt = bcadd($totalDebt, $debt, 2);
                $theoryTotal = array_sum($productQty);
                $dealAmount = floatval($order->deal_amount);
                if ($dealAmount > 0 && $theoryTotal > 0) {
                    $ratio = bcdiv((string)$debt, (string)$dealAmount, 6);
                    $deduct = bcmul($ratio, (string)$theoryTotal, 4);
                    $perOrderDeduct[$order->order_id] = max(0, (int) round((float)$deduct));
                } else {
                    $perOrderDeduct[$order->order_id] = 0;
                }
            }
        }
        return [
            'total_debt' => $totalDebt,
            'debt_affect' => array_sum($perOrderDeduct),
            'per_order_product_qty' => $perOrderProductQty,
            'per_order_deduct' => $perOrderDeduct,
        ];
    }

    public function createStockOutFromPrepare($prepareId, $items, $warehouseId = null, $loginUser = null)
    {
        // 仓库必填校验：防止创建 warehouse_id 为空的出库单导致跨公司可见
        if (empty($warehouseId)) {
            return ['success' => false, 'msg' => '请选择出库仓库'];
        }
        // 仓库权限校验：非管理员只能操作授权仓库
        $authorizedWhIds = BizWarehouseService::getAuthorizedWarehouseIds($loginUser);
        if ($authorizedWhIds !== null && !in_array($warehouseId, $authorizedWhIds)) {
            return ['success' => false, 'msg' => '您没有该仓库的操作权限，请选择您授权的仓库'];
        }

        return Db::transaction(function () use ($prepareId, $items, $warehouseId, $loginUser) {
            $prepare = BizStockPrepare::find($prepareId);
            if (!$prepare) {
                return ['success' => false, 'msg' => '备货记录不存在'];
            }
            if ($prepare->status === '2') {
                return ['success' => false, 'msg' => '备货已出完，无法创建出库单'];
            }
            if ($prepare->status === '3') {
                return ['success' => false, 'msg' => '备货已取消，无法创建出库单'];
            }
            // 所有备货单（订单备货/方案备货）：财务审核通过后方可出库
            if ($prepare->audit_status !== '4') {
                $tips = [
                    '0' => '备货单为草稿状态，请先提交审核',
                    '1' => '备货单待企业审核，审核通过后才能出库',
                    '2' => '备货单企业已审核，待提交财务审核',
                    '3' => '备货单待财务审核，审核通过后才能出库',
                ];
                return ['success' => false, 'msg' => $tips[$prepare->audit_status] ?? '备货单未通过财务审核，无法出库'];
            }

            $prepareItems = BizStockPrepareItem::where('prepare_id', $prepareId)->get()->keyBy('item_id');

            $processedItems = [];
            $totalShipQuantity = 0;
            foreach ($items as $inputItem) {
                $itemId = $inputItem['item_id'] ?? 0;
                $originalQuantity = intval($inputItem['original_quantity'] ?? 0);
                if ($originalQuantity <= 0) continue;
                $prepareItem = $prepareItems->get($itemId);
                if (!$prepareItem) {
                    return ['success' => false, 'msg' => '备货明细不存在'];
                }

                $unitType = $inputItem['unit_type'] ?? '1';
                $packQty = intval($prepareItem->pack_qty ?? 1);
                $quantity = $originalQuantity;
                if ($unitType === '1' && $packQty > 1) {
                    $quantity = $originalQuantity * $packQty;
                }

                if ($quantity > intval($prepareItem->remaining_quantity)) {
                    return ['success' => false, 'msg' => '出库数量超过剩余数量'];
                }

                $processedItems[] = [
                    'item_id' => $itemId,
                    'unit_type' => $unitType,
                    'original_quantity' => $originalQuantity,
                    'quantity' => $quantity,
                    'prepare_item' => $prepareItem,
                ];
                $totalShipQuantity += $quantity;
            }

            if ($totalShipQuantity <= 0) {
                return ['success' => false, 'msg' => '出库数量不能为0'];
            }

            $stockOutNo = $this->generateStockOutNo();
            $totalAmount = 0;
            $stockOutItemsData = [];

            foreach ($processedItems as $pi) {
                $prepareItem = $pi['prepare_item'];
                $product = BizProduct::find($prepareItem->product_id);
                $unitType = $pi['unit_type'];
                $packQty = intval($prepareItem->pack_qty ?? 1);

                // 出库计价用备货明细快照拆单价（与备货 shipped/remaining 金额口径一致），旧数据兜底实时价
                $salePrice = floatval($prepareItem->sale_price ?: ($product ? $product->sale_price_spec : 0));

                $amount = bcmul($pi['quantity'], $salePrice, 2);
                $totalAmount = bcadd($totalAmount, $amount, 2);

                $stockOutItemsData[] = [
                    'product_id' => $prepareItem->product_id,
                    'product_name' => $prepareItem->product_name,
                    'plan_item_id' => $prepareItem->plan_item_id,
                    'prepare_item_id' => $prepareItem->item_id,
                    'spec' => $product ? $product->spec : '',
                    'unit' => $product ? $product->unit : '',
                    'unit_type' => $unitType,
                    'pack_qty' => $packQty,
                    'original_quantity' => $pi['original_quantity'],
                    'quantity' => $pi['quantity'],
                    'sale_price' => $salePrice,
                    'amount' => $amount,
                    'remark' => null,
                ];
            }

            $stockOut = BizStockOut::create([
                'stock_out_no' => $stockOutNo,
                'stock_out_type' => '1',
                'out_target_type' => '1',
                'prepare_id' => $prepareId,
                'plan_id' => $prepare->plan_id,
                'warehouse_id' => $warehouseId,
                'enterprise_id' => $prepare->enterprise_id,
                'enterprise_name' => $prepare->enterprise_name,
                'responsible_id' => $loginUser ? ($loginUser->user->user_id ?? null) : ($prepare->creator_user_id ?? null),
                'responsible_name' => $loginUser ? ($loginUser->user->nick_name ?? $loginUser->user->user_name ?? '') : ($prepare->create_by ?? ''),
                'total_quantity' => $totalShipQuantity,
                'total_amount' => $totalAmount,
                'stock_out_date' => date('Y-m-d'),
                'status' => '0',
                'ship_type' => '2',
                'remark' => null,
                'create_by' => $prepare->create_by,
                'create_time' => date('Y-m-d H:i:s'),
            ]);

            foreach ($stockOutItemsData as $itemData) {
                $itemData['stock_out_id'] = $stockOut->stock_out_id;
                BizStockOutItem::create($itemData);
            }

            $totalShippedAmount = 0;
            foreach ($processedItems as $pi) {
                $itemId = $pi['item_id'];
                $quantity = $pi['quantity'];
                $prepareItem = $pi['prepare_item'];

                $itemShippedAmount = bcmul($quantity, floatval($prepareItem->sale_price), 2);
                $totalShippedAmount = bcadd($totalShippedAmount, $itemShippedAmount, 2);

                BizStockPrepareItem::where('item_id', $itemId)->update([
                    'shipped_quantity'   => Db::raw('shipped_quantity + ' . intval($quantity)),
                    'remaining_quantity' => Db::raw('remaining_quantity - ' . intval($quantity)),
                    'shipped_amount'     => Db::raw('shipped_amount + ' . $itemShippedAmount),
                    'remaining_amount'   => Db::raw('remaining_amount - ' . $itemShippedAmount),
                ]);
            }

            // 备货主表的 shipped/remaining/status 在出库单发货时更新，不在创建出库单时更新

            return ['success' => true, 'msg' => '出库单创建成功', 'data' => $stockOut];
        });
    }

    /**
     * 提交审核：草稿(0/驳回后) → 待企业审(1)
     */
    public function submitPrepare($prepareId, $loginUser = null)
    {
        $prepare = BizStockPrepare::find($prepareId);
        if (!$prepare) {
            return ['success' => false, 'msg' => '备货单不存在'];
        }
        if ($prepare->status !== '0') {
            return ['success' => false, 'msg' => '未出库状态的备货单才能提交审核'];
        }
        // 订单备货（存在订单关联）或方案备货（plan_id 非空）均可提交审核
        if (!BizStockPrepareOrder::where('prepare_id', $prepareId)->exists() && !$prepare->plan_id) {
            return ['success' => false, 'msg' => '备货单缺少订单或方案关联，无法提交审核'];
        }
        if ($prepare->audit_status !== '0') {
            return ['success' => false, 'msg' => '当前状态无需提交审核'];
        }
        BizStockPrepare::where('prepare_id', $prepareId)->update([
            'audit_status' => '1',
            'update_time' => date('Y-m-d H:i:s'),
            'update_by' => $loginUser ? ($loginUser->user->user_name ?? '') : '',
        ]);
        return ['success' => true, 'msg' => '已提交企业审核'];
    }

    /**
     * 企业审核：通过 1→3（待财务审）；驳回 1→0（回草稿可编辑）
     */
    public function enterpriseAuditPrepare($prepareId, $action, $reason = '', $loginUser = null)
    {
        $prepare = BizStockPrepare::find($prepareId);
        if (!$prepare) {
            return ['success' => false, 'msg' => '备货单不存在'];
        }
        if ($prepare->audit_status !== '1') {
            return ['success' => false, 'msg' => '仅待企业审核的备货单可操作'];
        }
        $now = date('Y-m-d H:i:s');
        $userName = $loginUser ? ($loginUser->user->user_name ?? '') : '';
        if ($action === 'approve') {
            BizStockPrepare::where('prepare_id', $prepareId)->update([
                'audit_status' => '3',
                'enterprise_approver_id' => $loginUser ? ($loginUser->user->user_id ?? null) : null,
                'enterprise_approved_at' => $now,
                'enterprise_reject_reason' => null,
                'update_time' => $now,
                'update_by' => $userName,
            ]);
            return ['success' => true, 'msg' => '企业审核通过，待财务审核'];
        }
        // 驳回：回草稿，可调整数量后重新提交
        if ($reason === '') {
            return ['success' => false, 'msg' => '请填写驳回原因'];
        }
        BizStockPrepare::where('prepare_id', $prepareId)->update([
            'audit_status' => '0',
            'enterprise_reject_reason' => mb_substr($reason, 0, 500),
            'update_time' => $now,
            'update_by' => $userName,
        ]);
        return ['success' => true, 'msg' => '已驳回，可编辑后重新提交审核'];
    }

    /**
     * 财务审核：通过 3→4（可出库，锁定实际数量）；驳回 3→0（回草稿可编辑）
     */
    public function financeAuditPrepare($prepareId, $action, $reason = '', $loginUser = null)
    {
        $prepare = BizStockPrepare::find($prepareId);
        if (!$prepare) {
            return ['success' => false, 'msg' => '备货单不存在'];
        }
        if ($prepare->audit_status !== '3') {
            return ['success' => false, 'msg' => '仅待财务审核的备货单可操作'];
        }
        $now = date('Y-m-d H:i:s');
        $userName = $loginUser ? ($loginUser->user->user_name ?? '') : '';
        if ($action === 'approve') {
            Db::transaction(function () use ($prepareId, $prepare, $loginUser, $now, $userName) {
                BizStockPrepare::where('prepare_id', $prepareId)->update([
                    'audit_status' => '4',
                    'finance_approver_id' => $loginUser ? ($loginUser->user->user_id ?? null) : null,
                    'finance_approved_at' => $now,
                    'finance_reject_reason' => null,
                    'update_time' => $now,
                    'update_by' => $userName,
                ]);
                // 财务审核通过：实际发货数量生效，同步备货主表发货基数
                $items = BizStockPrepareItem::where('prepare_id', $prepareId)->get();
                $totalActual = 0;
                $totalActualAmount = 0;
                foreach ($items as $item) {
                    $qty = intval($item->actual_quantity);
                    $amount = bcmul($qty, floatval($item->sale_price), 2);
                    $totalActual += $qty;
                    $totalActualAmount = bcadd($totalActualAmount, $amount, 2);
                    // 已有部分出库时剩余量按实际数量重算（不可为负）
                    $remaining = max(0, $qty - intval($item->shipped_quantity));
                    BizStockPrepareItem::where('item_id', $item->item_id)->update([
                        'quantity' => $qty,
                        'amount' => $amount,
                        'remaining_quantity' => $remaining,
                        'remaining_amount' => bcmul($remaining, floatval($item->sale_price), 2),
                    ]);
                }
                // 在事务内重新读取一次主表发货合计（避免外层 find 与事务内并发导致的 shipped 旧值）
                $masterStats = BizStockPrepare::where('prepare_id', $prepareId)
                    ->select('shipped_quantity', 'shipped_amount')->first();
                $shippedQty = $masterStats ? intval($masterStats->shipped_quantity) : 0;
                $shippedAmt = $masterStats ? floatval($masterStats->shipped_amount) : 0;
                $remainingQty = max(0, $totalActual - $shippedQty);
                $remainingAmt = max(0, round(floatval($totalActualAmount) - $shippedAmt, 2));
                BizStockPrepare::where('prepare_id', $prepareId)->update([
                    'total_quantity' => $totalActual,
                    'total_amount' => $totalActualAmount,
                    'total_actual_quantity' => $totalActual,
                    'remaining_quantity' => $remainingQty,
                    'remaining_amount' => $remainingAmt,
                ]);
            });
            return ['success' => true, 'msg' => '财务审核通过，可进行出库'];
        }
        // 驳回：回草稿，可调整数量后重新提交
        if ($reason === '') {
            return ['success' => false, 'msg' => '请填写驳回原因'];
        }
        BizStockPrepare::where('prepare_id', $prepareId)->update([
            'audit_status' => '0',
            'finance_reject_reason' => mb_substr($reason, 0, 500),
            'update_time' => $now,
            'update_by' => $userName,
        ]);
        return ['success' => true, 'msg' => '已驳回，可编辑后重新提交审核'];
    }

    /**
     * 编辑备货货品实际数量（仅草稿状态；theory_quantity 只读由订单带出）
     */
    public function updatePrepareProducts($prepareId, $items, $loginUser = null)
    {
        $prepare = BizStockPrepare::find($prepareId);
        if (!$prepare) {
            return ['success' => false, 'msg' => '备货单不存在'];
        }
        if ($prepare->status !== '0') {
            return ['success' => false, 'msg' => '已出库的备货单不能编辑'];
        }
        if ($prepare->audit_status !== '0') {
            return ['success' => false, 'msg' => '审核中的备货单不能编辑，请先驳回或取消'];
        }
        // 防御：已创建出库单的备货明细被出库单引用，禁止编辑（与 updatePlanPrepareItems 口径一致）
        if (BizStockOut::where('prepare_id', $prepareId)->exists()) {
            return ['success' => false, 'msg' => '该备货单已创建出库单，不能编辑'];
        }
        if (!BizStockPrepareOrder::where('prepare_id', $prepareId)->exists()) {
            return ['success' => false, 'msg' => '订单备货单才能编辑货品数量'];
        }
        if (empty($items) || !is_array($items)) {
            return ['success' => false, 'msg' => '货品明细不能为空'];
        }

        try {
            Db::transaction(function () use ($prepareId, $items, $loginUser) {
                foreach ($items as $input) {
                    $itemId = intval($input['item_id'] ?? 0);
                    $actualQty = intval($input['actual_quantity'] ?? 0);
                    $adjustReason = trim($input['adjust_reason'] ?? '');
                    if ($itemId <= 0) continue;
                    if ($actualQty < 0) {
                        throw new \Exception('实际发货数量不能为负数');
                    }
                    $item = BizStockPrepareItem::where('item_id', $itemId)->where('prepare_id', $prepareId)->first();
                    if (!$item) {
                        throw new \Exception('备货明细不存在');
                    }
                    if ($actualQty > intval($item->theory_quantity)) {
                        throw new \Exception('货品【' . $item->product_name . '】实际数量不能超过理论数量');
                    }
                    if ($actualQty != intval($item->theory_quantity) && $adjustReason === '') {
                        throw new \Exception('货品【' . $item->product_name . '】实际数量与理论数量不一致，请填写调整原因');
                    }
                    BizStockPrepareItem::where('item_id', $itemId)->update([
                        'actual_quantity' => $actualQty,
                        'adjust_reason' => $adjustReason !== '' ? mb_substr($adjustReason, 0, 500) : null,
                    ]);
                }
                // 从全部明细重算实际合计（兼容部分提交）
                $this->recalcActualTotals($prepareId, $loginUser);
            });
        } catch (\Throwable $e) {
            return ['success' => false, 'msg' => $e->getMessage()];
        }
        return ['success' => true, 'msg' => '货品数量已更新'];
    }

    /**
     * 从全部明细重算实际发货总数量并同步主表
     */
    private function recalcActualTotals($prepareId, $loginUser = null)
    {
        $totalActual = 0;
        foreach (BizStockPrepareItem::where('prepare_id', $prepareId)->get() as $item) {
            $totalActual += intval($item->actual_quantity);
        }
        BizStockPrepare::where('prepare_id', $prepareId)->update([
            'total_actual_quantity' => $totalActual,
            'update_time' => date('Y-m-d H:i:s'),
            'update_by' => $loginUser ? ($loginUser->user->user_name ?? '') : '',
        ]);
        return $totalActual;
    }

    /**
     * 欠款快捷处理（仅草稿状态的订单备货单，基于理论数量重算，可重复点击）
     * action: ratio=按欠款比例扣减 no_ship=欠款订单整单不发 ship_all=忽略全部照发
     * 欠款金额取生成时订单快照 debt_amount；货品贡献量按订单明细实时反查（订单已财务审核完成且退单被备货拦截，数据稳定）
     */
    public function debtQuickAdjust($prepareId, $action, $reason = '', $loginUser = null)
    {
        if (!in_array($action, ['ratio', 'no_ship', 'ship_all'])) {
            return ['success' => false, 'msg' => '操作类型参数错误'];
        }
        $prepare = BizStockPrepare::find($prepareId);
        if (!$prepare) {
            return ['success' => false, 'msg' => '备货单不存在'];
        }
        if ($prepare->status !== '0') {
            return ['success' => false, 'msg' => '已出库的备货单不能操作'];
        }
        if ($prepare->audit_status !== '0') {
            return ['success' => false, 'msg' => '审核中的备货单不能操作，请先驳回'];
        }
        // 防御：已创建出库单的备货明细被出库单引用，禁止调整（与 updatePlanPrepareItems 口径一致）
        if (BizStockOut::where('prepare_id', $prepareId)->exists()) {
            return ['success' => false, 'msg' => '该备货单已创建出库单，不能进行欠款处理'];
        }
        $prepareOrders = BizStockPrepareOrder::where('prepare_id', $prepareId)->get();
        if ($prepareOrders->isEmpty()) {
            return ['success' => false, 'msg' => '订单备货单才能进行欠款处理'];
        }
        if ($action === 'ship_all' && trim($reason) === '') {
            return ['success' => false, 'msg' => '请填写确认全额发货的说明'];
        }

        try {
            Db::transaction(function () use ($prepare, $prepareOrders, $action, $reason, $loginUser) {
                $prepareId = $prepare->prepare_id;
                $items = BizStockPrepareItem::where('prepare_id', $prepareId)->get();

                if ($action === 'ship_all') {
                    // 忽略全部照发：实际数量恢复等于理论数量，明细差异原因清空
                    foreach ($items as $item) {
                        BizStockPrepareItem::where('item_id', $item->item_id)->update([
                            'actual_quantity' => intval($item->theory_quantity),
                            'adjust_reason' => null,
                        ]);
                    }
                    $masterReason = '忽略全部照发：' . trim($reason);
                } else {
                    // 计算每个货品行需扣减的数量（仅欠款订单参与）
                    $deductByProduct = [];
                    foreach ($prepareOrders as $po) {
                        $debt = floatval($po->debt_amount);
                        if ($debt <= 0) continue;

                        $order = BizSalesOrder::with('items')->find($po->order_id);
                        if (!$order) continue;
                        $productQty = $this->collectOrderProductQuantities($order);
                        $theoryTotal = array_sum($productQty);
                        if ($theoryTotal <= 0) continue;

                        if ($action === 'no_ship') {
                            // 整单不发：该订单贡献的全部货品数量都扣除
                            foreach ($productQty as $productId => $qty) {
                                $deductByProduct[$productId] = ($deductByProduct[$productId] ?? 0) + $qty;
                            }
                        } else {
                            // 按欠款比例扣减：应扣数 = 欠款/订单金额×理论货品总数，按比例分摊到各货品
                            $orderAmount = floatval($po->order_amount);
                            if ($orderAmount <= 0) {
                                $orderAmount = floatval($order->deal_amount);
                            }
                            if ($orderAmount <= 0) continue;
                            $ratio = bcdiv((string)$debt, (string)$orderAmount, 6);
                            $deductTotalF = bcmul($ratio, (string)$theoryTotal, 4);
                            $deductTotal = max(0, (int) round((float)$deductTotalF));
                            if ($deductTotal <= 0) continue;
                            // 贡献量大的货品优先分摊余数，保证合计尽量等于应扣总数且单货品不超贡献量
                            arsort($productQty);
                            $maxProductId = array_key_first($productQty);
                            $allocated = 0;
                            $allocations = [];
                            foreach ($productQty as $productId => $qty) {
                                if ($productId === $maxProductId) {
                                    $d = 0;
                                } else {
                                    $shareRatio = bcdiv((string)$deductTotal, (string)$theoryTotal, 6);
                                    $shareQty = bcmul($shareRatio, (string)$qty, 4);
                                    $d = max(0, (int) round((float)$shareQty));
                                }
                                $d = max(0, min($d, $qty));
                                $allocations[$productId] = $d;
                                $allocated += $d;
                            }
                            $rest = $deductTotal - $allocated;
                            if ($rest > 0) {
                                $allocations[$maxProductId] = min($allocations[$maxProductId] + $rest, $productQty[$maxProductId]);
                            }
                            foreach ($allocations as $productId => $d) {
                                if ($d > 0) {
                                    $deductByProduct[$productId] = ($deductByProduct[$productId] ?? 0) + $d;
                                }
                            }
                        }
                    }

                    // 应用扣减：actual = theory - Σ扣减（下限0），明细行记录调整原因
                    $itemReason = $action === 'ratio' ? '按欠款比例扣减' : '欠款订单整单不发';
                    foreach ($items as $item) {
                        $deduct = $deductByProduct[$item->product_id] ?? 0;
                        $actual = max(0, intval($item->theory_quantity) - $deduct);
                        BizStockPrepareItem::where('item_id', $item->item_id)->update([
                            'actual_quantity' => $actual,
                            'adjust_reason' => $itemReason,
                        ]);
                    }
                    $masterReason = $action === 'ratio'
                        ? sprintf('按欠款比例扣减，欠款%s元对应%s支未发', $prepare->total_debt_amount, $prepare->debt_affect_quantity)
                        : '欠款订单整单不发';
                }

                // 重算实际合计并记录主表欠款处理决策
                $this->recalcActualTotals($prepareId, $loginUser);
                BizStockPrepare::where('prepare_id', $prepareId)->update([
                    'adjust_reason' => mb_substr($masterReason, 0, 500),
                ]);
            });
        } catch (\Throwable $e) {
            return ['success' => false, 'msg' => $e->getMessage()];
        }
        return ['success' => true, 'msg' => '欠款处理已应用'];
    }

    /**
     * 编辑关联订单（仅草稿状态）：全量替换关联订单并重新汇总货品/快照
     */
    public function updatePrepareOrders($prepareId, $orderIds, $loginUser = null)
    {
        $prepare = BizStockPrepare::find($prepareId);
        if (!$prepare) {
            return ['success' => false, 'msg' => '备货单不存在'];
        }
        if ($prepare->status !== '0') {
            return ['success' => false, 'msg' => '已出库的备货单不能编辑'];
        }
        if ($prepare->audit_status !== '0') {
            return ['success' => false, 'msg' => '审核中的备货单不能编辑，请先驳回或取消'];
        }
        // 防御：已创建出库单的备货明细被出库单引用，禁止重建（与 updatePlanPrepareItems 口径一致）
        if (BizStockOut::where('prepare_id', $prepareId)->exists()) {
            return ['success' => false, 'msg' => '该备货单已创建出库单，不能编辑'];
        }
        if (empty($orderIds) || !is_array($orderIds)) {
            return ['success' => false, 'msg' => '请选择关联订单'];
        }

        try {
            Db::transaction(function () use ($prepare, $orderIds, $loginUser) {
                $prepareId = $prepare->prepare_id;
                // 校验订单：同企业、已财务审核、已完成、开单订单、未备货（其他备货单）且未退单
                $orders = BizSalesOrder::with('items')->whereIn('order_id', $orderIds)->get();
                if ($orders->count() !== count(array_unique($orderIds))) {
                    throw new \Exception('部分订单不存在');
                }
                $oldOrderIds = BizStockPrepareOrder::where('prepare_id', $prepareId)->pluck('order_id')->toArray();
                foreach ($orders as $order) {
                    if ($order->enterprise_id != $prepare->enterprise_id) {
                        throw new \Exception('订单[' . $order->order_no . ']不属于该企业');
                    }
                    if ($order->finance_audit_status !== '1' || $order->order_status !== '2' || $order->source_type !== '0') {
                        throw new \Exception('订单[' . $order->order_no . ']不满足备货条件（需已财务审核且已完成的开单订单）');
                    }
                    if (!in_array($order->order_id, $oldOrderIds)
                        && BizStockPrepareOrder::where('order_id', $order->order_id)->exists()) {
                        throw new \Exception('订单[' . $order->order_no . ']已在其他备货单中');
                    }
                }

                // 释放旧订单备货状态（仍在本单中的会重新置1）
                if (!empty($oldOrderIds)) {
                    BizSalesOrder::whereIn('order_id', $oldOrderIds)->where('prep_status', '1')->update([
                        'prep_status' => '0',
                        'update_time' => date('Y-m-d H:i:s'),
                    ]);
                }
                // 清空旧明细与旧关联
                BizStockPrepareItem::where('prepare_id', $prepareId)->delete();
                BizStockPrepareOrder::where('prepare_id', $prepareId)->delete();

                // 复用企业合并逻辑重建（含金额快照/理论数量）
                $result = $this->rebuildPrepareFromOrders($prepare, $orders, $loginUser);
                if (!$result) {
                    throw new \Exception('所选订单明细中无卡项，无法更新备货单');
                }
            });
        } catch (\Throwable $e) {
            return ['success' => false, 'msg' => $e->getMessage()];
        }
        return ['success' => true, 'msg' => '关联订单已更新'];
    }

    /**
     * 在既有备货单上按订单重建明细与快照（草稿编辑用，保留主单号与创建信息）
     */
    private function rebuildPrepareFromOrders($prepare, $orders, $loginUser = null)
    {
        $prepareId = $prepare->prepare_id;
        $cardItemIds = [];
        $orderItemMap = [];
        foreach ($orders as $order) {
            foreach ($order->items as $orderItem) {
                $cardItemId = $orderItem->card_item_id ?? null;
                if ($cardItemId) {
                    $cardItemIds[] = $cardItemId;
                    $orderItemMap[$cardItemId] = ($orderItemMap[$cardItemId] ?? 0) + intval($orderItem->quantity ?? 1);
                }
            }
        }
        if (empty($cardItemIds)) return null;

        $cardItemProducts = BizCardItemProduct::whereIn('card_item_id', $cardItemIds)->get();
        $cardItemMap = BizCardItem::whereIn('card_item_id', $cardItemIds)->get()->keyBy('card_item_id');

        $productQuantities = [];
        foreach ($cardItemProducts as $cip) {
            $orderItemQty = $orderItemMap[$cip->card_item_id] ?? 0;
            if ($orderItemQty <= 0) continue;
            $cardItem = $cardItemMap->get($cip->card_item_id);
            $defaultQty = $cardItem ? intval($cardItem->default_quantity) : 1;
            $cipQty = intval($cip->quantity);
            $perTimeQty = $defaultQty > 0 ? bcdiv((string)$cipQty, (string)$defaultQty, 4) : (string)$cipQty;
            $lineQty = bcmul($perTimeQty, (string)$orderItemQty, 4);
            $productId = $cip->product_id;
            if (!isset($productQuantities[$productId])) {
                $productQuantities[$productId] = [
                    'product_id' => $productId,
                    'unit_type' => $cip->unit_type,
                    'pack_qty' => $cip->pack_qty,
                    'quantity' => '0',
                ];
            }
            $productQuantities[$productId]['quantity'] = bcadd($productQuantities[$productId]['quantity'], $lineQty, 4);
        }
        if (empty($productQuantities)) return null;

        $newItemRecords = [];
        $totalQuantity = 0;
        $totalAmount = 0;
        foreach ($productQuantities as $pq) {
            $product = BizProduct::find($pq['product_id']);
            $packQty = intval($pq['pack_qty']) > 0 ? intval($pq['pack_qty']) : 1;
            $rawQtyStr = (string)$pq['quantity'];
            if ($pq['unit_type'] === '1' && $packQty > 1) {
                $rawQtyStr = bcmul($rawQtyStr, (string)$packQty, 4);
            }
            $pqQuantity = max(0, intval(round(floatval($rawQtyStr))));
            $salePrice = $product ? floatval($product->sale_price_spec) : 0;
            $amount = bcmul((string)$pqQuantity, (string)$salePrice, 2);
            $totalQuantity += $pqQuantity;
            $totalAmount = bcadd($totalAmount, $amount, 2);
            $newItemRecords[] = [
                'product_id' => $pq['product_id'],
                'product_name' => $product ? $product->product_name : '',
                'unit' => $product ? $product->unit : null,
                'spec' => $product ? $product->spec : null,
                'unit_type' => $pq['unit_type'],
                'pack_qty' => $pq['pack_qty'],
                'sale_price' => $salePrice,
                'quantity' => $pqQuantity,
                'amount' => $amount,
                'theory_quantity' => $pqQuantity,
                'actual_quantity' => $pqQuantity,
                'remaining_quantity' => $pqQuantity,
                'remaining_amount' => $amount,
            ];
        }

        $storeIds = [];
        foreach ($orders as $order) {
            if ($order->store_id) $storeIds[$order->store_id] = true;
        }

        foreach ($newItemRecords as $itemData) {
            $itemData['prepare_id'] = $prepareId;
            $itemData['shipped_quantity'] = 0;
            $itemData['shipped_amount'] = 0;
            BizStockPrepareItem::create($itemData);
        }
        $snapshots = [];
        foreach ($orders as $order) {
            $snapshot = $this->buildOrderSnapshot($order);
            $snapshots[$order->order_id] = $snapshot;
            BizStockPrepareOrder::create([
                'prepare_id' => $prepareId,
                'order_id' => $order->order_id,
                'order_no' => $order->order_no,
                'customer_id' => $order->customer_id,
                'customer_name' => $order->customer_name,
                'store_id' => $order->store_id,
                'store_name' => $order->store_name,
                'package_name' => $snapshot['package_name'],
                'order_amount' => $snapshot['order_amount'],
                'cash_amount' => $snapshot['cash_amount'],
                'consumed_amount' => $snapshot['consumed_amount'],
                'debt_amount' => $snapshot['debt_amount'],
                'gift_amount' => $snapshot['gift_amount'],
                'order_status_snapshot' => $snapshot['order_status_snapshot'],
            ]);
        }

        $orderIds = $orders->pluck('order_id')->toArray();
        BizSalesOrder::whereIn('order_id', $orderIds)->update([
            'prep_status' => '1',
            'update_time' => date('Y-m-d H:i:s'),
        ]);

        // 重建后按新订单集合重算欠款汇总/影响货品数，并清空欠款处理决策（需重新处理）
        $debtSummary = $this->calcDebtSummary($orders, $snapshots);
        BizStockPrepare::where('prepare_id', $prepareId)->update([
            'total_quantity' => $totalQuantity,
            'total_amount' => $totalAmount,
            'shipped_quantity' => 0,
            'shipped_amount' => 0,
            'remaining_quantity' => $totalQuantity,
            'remaining_amount' => $totalAmount,
            'store_count' => count($storeIds),
            'order_count' => count($orders),
            'total_actual_quantity' => $totalQuantity,
            'total_debt_amount' => $debtSummary['total_debt'],
            'debt_affect_quantity' => $debtSummary['debt_affect'],
            'adjust_reason' => null,
            'update_time' => date('Y-m-d H:i:s'),
            'update_by' => $loginUser ? ($loginUser->user->user_name ?? '') : '',
        ]);
        return true;
    }

    public function generatePrepareNo()
    {
        $date = date('Ymd');
        $key = 'prepare_no:' . $date;
        $maxRetry = 5;
        for ($i = 0; $i < $maxRetry; $i++) {
            $seq = \support\Redis::incr($key);
            \support\Redis::expire($key, 86400);
            $prepareNo = 'SP' . $date . str_pad($seq, 4, '0', STR_PAD_LEFT);
            // DB 兜底：若已存在则继续递增（Redis 重启或key淘汰时可能重复）
            if (!BizStockPrepare::where('prepare_no', $prepareNo)->exists()) {
                return $prepareNo;
            }
        }
        // Redis 序列不靠谱时，取 DB 当前同日最大号 +1 并回填 Redis
        $prefix = 'SP' . $date;
        $maxSeq = intval(Db::table('biz_stock_prepare')
            ->where('prepare_no', 'like', $prefix . '%')
            ->selectRaw('MAX(CAST(RIGHT(prepare_no, 4) AS SIGNED)) as max_seq')
            ->value('max_seq'));
        $nextSeq = $maxSeq + 1;
        // 兜底同时刷新 Redis，使后续请求继续递增而不是从头开始（避免每次都扫 DB）
        try {
            \support\Redis::set($key, $nextSeq, 86400);
        } catch (\Throwable $e) {
            // Redis 挂时只保证 DB 层唯一即可
        }
        return $prefix . str_pad($nextSeq, 4, '0', STR_PAD_LEFT);
    }

    private function generateStockOutNo()
    {
        $date = date('Ymd');
        $key = 'stock_out_no:' . $date;
        $maxRetry = 5;
        for ($i = 0; $i < $maxRetry; $i++) {
            $seq = \support\Redis::incr($key);
            \support\Redis::expire($key, 86400);
            $no = 'CK' . $date . str_pad($seq, 3, '0', STR_PAD_LEFT);
            if (!BizStockOut::where('stock_out_no', $no)->exists()) {
                return $no;
            }
        }
        $prefix = 'CK' . $date;
        $maxSeq = intval(Db::table('biz_stock_out')
            ->where('stock_out_no', 'like', $prefix . '%')
            ->selectRaw('MAX(CAST(RIGHT(stock_out_no, 3) AS SIGNED)) as max_seq')
            ->value('max_seq'));
        $nextSeq = $maxSeq + 1;
        try {
            \support\Redis::set($key, $nextSeq, 86400);
        } catch (\Throwable $e) {
        }
        return $prefix . str_pad($nextSeq, 3, '0', STR_PAD_LEFT);
    }

    /**
     * 构建方案备货明细（校验货品/单位换算/绑定货品数量上限），供创建与编辑共用
     * @return array [prepareItems, totalAmount, totalQuantity]
     */
    private function buildPlanPrepareItems($planId, $items)
    {
        $totalAmount = 0;
        $totalQuantity = 0;
        $prepareItems = [];

        // 绑定货品规则：方案配赠明细中的货品数量受限（≤明细剩余数量）
        // 未传 planItemId 的货品若恰好是方案绑定货品，自动回填明细并按上限校验，防止绕过
        $planItemsByProduct = BizPlanItem::where('plan_id', $planId)->get()->keyBy('product_id');
        $boundQtyUsed = []; // 同一明细被多条 item 引用时累计数量

        foreach ($items as $item) {
            $product = BizProduct::find($item['productId']);
            if (!$product) {
                throw new \Exception('货品不存在：' . ($item['productId'] ?? ''));
            }

            $unitType = $item['unitType'] ?? '1';
            $packQty = $product->pack_qty ?? 1;

            // 数量统一转为副单位（最小单位），与进销存一致
            $quantity = $item['quantity'];
            if ($unitType === '1') {
                $quantity = $item['quantity'] * $packQty;
            }

            // sale_price 统一用副单位价（与进销存一致）
            $salePrice = $product->sale_price_spec;

            // 金额 = 副单位数量 × 副单位价
            $amount = bcmul((string)$quantity, (string)$salePrice, 2);

            // 3.5 绑定货品数量校验：显式传 planItemId 或货品在方案配赠明细中均受限
            $planItemId = $item['planItemId'] ?? null;
            if ($planItemId) {
                $planItem = BizPlanItem::find($planItemId);
                if (!$planItem || $planItem->plan_id != $planId) {
                    throw new \Exception('方案明细不存在或不属于该方案');
                }
            } else {
                // 未传明细ID：若货品是方案绑定货品，自动按明细行处理（防绕过）
                $planItem = $planItemsByProduct->get($product->product_id);
                if ($planItem) {
                    $planItemId = $planItem->item_id;
                }
            }

            if ($planItemId && $planItem) {
                // 方案明细 remaining_quantity 现在已是副单位（最小单位），累计比较
                $planItemRemaining = intval($planItem->remaining_quantity);
                $used = $boundQtyUsed[$planItemId] ?? 0;
                if ($used + $quantity > $planItemRemaining) {
                    $remainTip = max(0, $planItemRemaining - $used);
                    throw new \Exception('货品[' . $product->product_name . ']配赠数量已用完或超出剩余上限（还可备' . $remainTip . '件）');
                }
                $boundQtyUsed[$planItemId] = $used + $quantity;
            }

            $totalAmount = bcadd($totalAmount, $amount, 2);
            $totalQuantity += $quantity;

            $prepareItems[] = [
                'plan_item_id' => $planItemId,
                'product_id' => $product->product_id,
                'product_name' => $product->product_name,
                'unit' => $product->unit,
                'spec' => $product->spec,
                'unit_type' => $unitType,
                'pack_qty' => $packQty,
                'sale_price' => $product->sale_price_spec, // 统一用最小单位单价
                'quantity' => $quantity,
                'theory_quantity' => $quantity,
                'actual_quantity' => $quantity,
                'amount' => $amount,
                'remaining_quantity' => $quantity,
                'remaining_amount' => $amount,
                'shipped_quantity' => 0,
                'shipped_amount' => 0,
            ];
        }

        return [$prepareItems, $totalAmount, $totalQuantity];
    }

    /**
     * 从方案创建备货记录（分批次备货），生成即为草稿（audit_status=0），需提交双审后出库
     * @param int $planId 方案ID
     * @param array $items 备货明细数组，每项含：productId, quantity, planItemId(可选), unitType(可选)
     * @return bool
     */
    public function createFromPlan($planId, $items, $loginUser = null)
    {
        // 校验与创建同事务：方案行锁重读，防止并发备货双双通过额度校验导致超额
        return Db::transaction(function () use ($planId, $items, $loginUser) {
            // 3.1 校验方案存在且 audit_status=2
            $plan = BizPlan::where('plan_id', $planId)->lockForUpdate()->first();
            if (!$plan) {
                throw new \Exception('方案不存在');
            }
            if ($plan->audit_status != 2) {
                throw new \Exception('方案未审核通过，无法备货');
            }

            // 3.2 校验备货金额
            $planService = new BizPlanService();
            $activePreparedAmount = $planService->getActivePreparedAmount($planId);

            // 计算本次备货总金额 + 明细构建（含绑定货品数量上限校验）
            [$prepareItems, $totalAmount, $totalQuantity] = $this->buildPlanPrepareItems($planId, $items);

            if ($totalAmount + $activePreparedAmount + $plan->shipped_amount > $plan->gift_amount) {
                throw new \Exception('备货总金额超过方案配赠金额剩余额度');
            }

            // 3.3 创建备货主表 + 明细
            $prepareNo = $this->generatePrepareNo();
            $prepare = BizStockPrepare::create([
                'prepare_no' => $prepareNo,
                'plan_id' => $planId,
                'plan_no' => $plan->plan_no,
                'enterprise_id' => $plan->enterprise_id,
                'enterprise_name' => $plan->enterprise->enterprise_name ?? '',
                'warehouse_id' => null,
                'total_quantity' => $totalQuantity,
                'total_amount' => $totalAmount,
                'remaining_quantity' => $totalQuantity,
                'remaining_amount' => $totalAmount,
                'shipped_quantity' => 0,
                'shipped_amount' => 0,
                'status' => '0',
                'audit_status' => '0',
                'create_by' => $loginUser ? ($loginUser->user->user_name ?? '') : ($plan->create_by ?? ''),
                'creator_user_id' => $loginUser ? ($loginUser->user->user_id ?? null) : null,
                'create_time' => date('Y-m-d H:i:s'),
            ]);

            // 创建备货明细
            foreach ($prepareItems as $item) {
                $item['prepare_id'] = $prepare->prepare_id;
                BizStockPrepareItem::create($item);
            }

            // 方案备货不自动创建出库单，用户在企业备货页面手动出库（与订单备货流程一致）

            return true;
        });
    }

    /**
     * 编辑方案备货明细（仅草稿状态）
     * 支持调整数量/增删货品；总额可超出剩余可配货额度（如余额不足以出单件货品时凑单），
     * 超出时必须填写调整原因（记录于备货单 adjust_reason）
     */
    public function updatePlanPrepareItems($prepareId, $items, $adjustReason = '', $loginUser = null)
    {
        $adjustReason = trim($adjustReason);
        try {
            return Db::transaction(function () use ($prepareId, $items, $adjustReason, $loginUser) {
                // 行锁重读备货单，防止并发编辑互相覆盖
                $prepare = BizStockPrepare::where('prepare_id', $prepareId)->lockForUpdate()->first();
                if (!$prepare) {
                    return ['success' => false, 'msg' => '备货单不存在'];
                }
                if (!$prepare->plan_id) {
                    return ['success' => false, 'msg' => '方案备货单才能编辑货品明细'];
                }
                if ($prepare->status !== '0') {
                    return ['success' => false, 'msg' => '已出库的备货单不能编辑'];
                }
                if ($prepare->audit_status !== '0') {
                    return ['success' => false, 'msg' => '审核中的备货单不能编辑，请先驳回或取消'];
                }
                if (BizStockOut::where('prepare_id', $prepareId)->exists()) {
                    return ['success' => false, 'msg' => '该备货单已存在出库单，不能编辑'];
                }
                if (empty($items) || !is_array($items)) {
                    return ['success' => false, 'msg' => '货品明细不能为空'];
                }

                $planId = $prepare->plan_id;
                // 行锁重读方案并重算可用额度，防止并发编辑/创建双双通过校验导致超额
                $plan = BizPlan::where('plan_id', $planId)->lockForUpdate()->first();
                if (!$plan) {
                    return ['success' => false, 'msg' => '关联方案不存在'];
                }

                // 明细构建（含绑定货品数量上限校验，与创建口径一致）
                [$prepareItems, $totalAmount, $totalQuantity] = $this->buildPlanPrepareItems($planId, $items);

                // 额度校验：本单自身占用需加回，得出本单可用额度
                $planService = new BizPlanService();
                $activePrepared = floatval($planService->getActivePreparedAmount($planId));
                $selfActive = floatval($prepare->total_amount) - floatval($prepare->shipped_amount);
                $available = floatval($plan->gift_amount) - floatval($plan->shipped_amount) - ($activePrepared - $selfActive);

                if (bccomp($totalAmount, $available, 2) === 1) {
                    if ($adjustReason === '') {
                        return ['success' => false, 'msg' => '备货总金额' . $totalAmount . '超过剩余可配货额度' . round($available, 2) . '，请填写调整原因'];
                    }
                }

                // 编辑仅限未出库（shipped 恒 0），整表重建安全
                BizStockPrepareItem::where('prepare_id', $prepareId)->delete();
                foreach ($prepareItems as $item) {
                    $item['prepare_id'] = $prepareId;
                    BizStockPrepareItem::create($item);
                }
                BizStockPrepare::where('prepare_id', $prepareId)->update([
                    'total_quantity' => $totalQuantity,
                    'total_amount' => $totalAmount,
                    'remaining_quantity' => $totalQuantity,
                    'remaining_amount' => $totalAmount,
                    'adjust_reason' => $adjustReason !== '' ? mb_substr($adjustReason, 0, 500) : null,
                    'update_by' => $loginUser ? ($loginUser->user->user_name ?? '') : '',
                    'update_time' => date('Y-m-d H:i:s'),
                ]);
                return ['success' => true, 'msg' => '备货明细已更新'];
            });
        } catch (\Throwable $e) {
            return ['success' => false, 'msg' => $e->getMessage()];
        }
    }

    /**
     * 取消备货（仅未出库status=0可取消，取消后可重新备货）
     */
    public function cancelPrepare($prepareId, $loginUser = null)
    {
        $prepare = BizStockPrepare::find($prepareId);
        if (!$prepare) {
            return ['success' => false, 'msg' => '备货单不存在'];
        }
        if ($prepare->status !== '0') {
            return ['success' => false, 'msg' => '已出库的备货无法取消'];
        }
        // 仅草稿可取消：审核中的备货单取消会静默终结审核流，需先驳回再取消（与前端两端口径一致）
        if ($prepare->audit_status !== '0') {
            return ['success' => false, 'msg' => '审核中的备货单不能取消，请先驳回后再取消'];
        }
        // 实际已发生发货：主表发货数量大于0，不可取消（避免孤儿出库单/对账不一致）
        if (intval($prepare->shipped_quantity) > 0) {
            return ['success' => false, 'msg' => '该备货单已有实际发货记录，无法取消'];
        }

        try {
            Db::transaction(function () use ($prepareId, $loginUser) {
                // 批量处理关联出库单：仅允许删除未确认（status='0'）草稿；若存在已确认的出库单则阻止
                $stockOuts = BizStockOut::where('prepare_id', $prepareId)->get(['stock_out_id', 'status']);
                if ($stockOuts->isNotEmpty()) {
                    $confirmedIds = [];
                    $draftIds = [];
                    foreach ($stockOuts as $so) {
                        if ($so->status !== '0') {
                            $confirmedIds[] = $so->stock_out_id;
                        } else {
                            $draftIds[] = $so->stock_out_id;
                        }
                    }
                    if (!empty($confirmedIds)) {
                        throw new \Exception('备货已有关联的已确认出库单，无法取消');
                    }
                    // 批量删除草稿出库单及其明细（与 loop 等效但交互次数更少）
                    if (!empty($draftIds)) {
                        BizStockOutItem::whereIn('stock_out_id', $draftIds)->delete();
                        BizStockOut::whereIn('stock_out_id', $draftIds)->delete();
                    }
                }

                // 恢复备货明细数量
                BizStockPrepareItem::where('prepare_id', $prepareId)->update([
                    'shipped_quantity' => 0,
                    'shipped_amount' => 0,
                    'remaining_quantity' => Db::raw('quantity'),
                    'remaining_amount' => Db::raw('amount'),
                ]);

                // 删除订单关联记录，使订单可以重新备货；同时恢复订单备货状态
                $cancelOrderIds = BizStockPrepareOrder::where('prepare_id', $prepareId)->pluck('order_id')->toArray();
                if (!empty($cancelOrderIds)) {
                    BizSalesOrder::whereIn('order_id', $cancelOrderIds)->where('prep_status', '1')->update([
                        'prep_status' => '0',
                        'update_time' => date('Y-m-d H:i:s'),
                    ]);
                }
                BizStockPrepareOrder::where('prepare_id', $prepareId)->delete();

                // 更新备货状态为已取消，同时终结审核流程
                BizStockPrepare::where('prepare_id', $prepareId)->update([
                    'status' => '3',
                    'audit_status' => '0',
                    'enterprise_approver_id' => null,
                    'enterprise_approved_at' => null,
                    'enterprise_reject_reason' => null,
                    'finance_approver_id' => null,
                    'finance_approved_at' => null,
                    'finance_reject_reason' => null,
                    'update_time' => date('Y-m-d H:i:s'),
                    'update_by' => $loginUser ? ($loginUser->user->user_name ?? '') : '',
                ]);
            });
        } catch (\Throwable $e) {
            return ['success' => false, 'msg' => $e->getMessage()];
        }
        return ['success' => true, 'msg' => '取消成功'];
    }

    // 删除备货（仅已取消状态 status='3' 可删除）
    public function deletePrepareByIds($prepareIds)
    {
        if (empty($prepareIds)) return ['success' => false, 'msg' => '缺少备货ID'];
        $preparing = BizStockPrepare::whereIn('prepare_id', $prepareIds)->get();
        foreach ($preparing as $p) {
            if ($p->status !== '3') {
                return ['success' => false, 'msg' => '只有已取消的备货才能删除（备货编号：' . $p->prepare_no . '）'];
            }
        }
        Db::transaction(function () use ($prepareIds) {
            BizStockPrepareItem::whereIn('prepare_id', $prepareIds)->delete();
            Db::table('biz_stock_prepare_order')->whereIn('prepare_id', $prepareIds)->delete();
            BizStockPrepare::whereIn('prepare_id', $prepareIds)->delete();
        });
        return ['success' => true, 'msg' => '删除成功'];
    }
}
