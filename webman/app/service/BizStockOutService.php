<?php

namespace app\service;

use app\model\BizStockOut;
use app\model\BizStockOutItem;
use app\model\BizInventory;
use app\model\BizProduct;
use app\model\SysUser;
use app\model\BizEnterprise;
use app\service\DataScopeService;
use support\Db;

/**
 * 出库服务层，处理出库单的增删改查和确认，确认时校验库存并扣减
 */
class BizStockOutService
{
    // 按条件分页查询出库单列表
    public function selectStockOutList($params = [])
    {
        $query = BizStockOut::query();
        if (!empty($params['stock_out_no'])) {
            $query->where('stock_out_no', 'like', '%' . $params['stock_out_no'] . '%');
        }
        // 关键字搜索：出库单号 或 企业名称（AppV3 列表搜索框）
        if (!empty($params['keyword'])) {
            $keyword = $params['keyword'];
            $query->where(function ($q) use ($keyword) {
                $q->where('stock_out_no', 'like', '%' . $keyword . '%')
                    ->orWhere('enterprise_name', 'like', '%' . $keyword . '%');
            });
        }
        if (isset($params['stock_out_type']) && $params['stock_out_type'] !== '') {
            $query->where('stock_out_type', $params['stock_out_type']);
        }
        if (!empty($params['enterprise_id'])) {
            $query->where('enterprise_id', $params['enterprise_id']);
        }
        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }
        if (!empty($params['stock_out_date_start'])) {
            $query->where('stock_out_date', '>=', $params['stock_out_date_start']);
        }
        if (!empty($params['stock_out_date_end'])) {
            $query->where('stock_out_date', '<=', $params['stock_out_date_end']);
        }
        if (!empty($params['warehouse_id'])) {
            $query->where('warehouse_id', $params['warehouse_id']);
        }
        if (!empty($params['plan_id'])) {
            $query->where('plan_id', $params['plan_id']);
        }
        // 进销存数据属于公共数据，不受数据权限约束
        // if (!empty($params['login_user']) && !$params['login_user']->isAdmin()) {
        //     $visibleUserIds = DataScopeService::getVisibleUserIds($params['login_user']);
        //     $userName = $params['login_user']->user->user_name ?? '';
        //     $query->where(function ($q) use ($visibleUserIds, $userName) {
        //         $q->whereIn('responsible_id', $visibleUserIds)
        //           ->orWhere('create_by', $userName);
        //     });
        // }
        // 仓库权限过滤：非管理员只能查看授权仓库的数据
        $authorizedWhIds = BizWarehouseService::getAuthorizedWarehouseIds($params['login_user'] ?? null);
        if ($authorizedWhIds !== null) {
            // warehouse_id 为 NULL 的历史出库单（流程改造前创建）对所有用户可见
            $query->where(function ($q) use ($authorizedWhIds) {
                $q->whereIn('warehouse_id', $authorizedWhIds)->orWhereNull('warehouse_id');
            });
        }
        $pageNum = intval($params['page_num'] ?? 1);
        $pageSize = intval($params['page_size'] ?? 10);
        $list = $query->orderBy('stock_out_id', 'desc')->paginate($pageSize, ['*'], 'page', $pageNum);
        
        $stockOutIds = $list->pluck('stock_out_id')->toArray();
        $firstItemsMap = BizStockOutItem::whereIn('stock_out_id', $stockOutIds)
            ->orderBy('item_id', 'asc')
            ->get()
            ->groupBy('stock_out_id');
        foreach ($list->items() as $stockOut) {
            $items = $firstItemsMap->get($stockOut->stock_out_id);
            if ($items && $items->isNotEmpty()) {
                $firstItem = $items->first();
                $stockOut->display_unit_type = $firstItem->unit_type ?? '1';
                $stockOut->display_original_qty = $firstItem->original_quantity ?? $firstItem->quantity;
                $stockOut->display_pack_qty = $firstItem->pack_qty ?? 1;
                $stockOut->display_unit = $firstItem->unit;
                $stockOut->display_spec = $firstItem->spec;
            }
        }

        $warehouseIds = $list->pluck('warehouse_id')->filter()->unique()->toArray();
        $warehouses = \app\model\BizWarehouse::whereIn('warehouse_id', $warehouseIds)->get()->keyBy('warehouse_id');
        foreach ($list->items() as $item) {
            $warehouse = $warehouses->get($item->warehouse_id);
            $item->warehouseName = $warehouse ? $warehouse->warehouse_name : '';
        }

        return $list;
    }

    // 根据ID查询出库单详情，含明细列表

    public function selectStockOutById($stockOutId, $params = [])
    {
        $stockOut = BizStockOut::find($stockOutId);
        if ($stockOut) {
            // 越权防护：非管理员只能查看授权仓库的单据（warehouse_id 为空的历史单据对所有用户可见）
            $authorizedWhIds = BizWarehouseService::getAuthorizedWarehouseIds($params['login_user'] ?? null);
            if ($authorizedWhIds !== null && !empty($stockOut->warehouse_id) && !in_array($stockOut->warehouse_id, $authorizedWhIds)) {
                return null;
            }
            $items = BizStockOutItem::where('stock_out_id', $stockOutId)->get()->toArray();
            $stockOut->items = array_map(function ($item) {
                return [
                    'itemId' => $item['item_id'] ?? null,
                    'planItemId' => $item['plan_item_id'] ?? null,
                    'productId' => $item['product_id'],
                    'productName' => $item['product_name'],
                    'spec' => $item['spec'],
                    'supplierId' => $item['supplier_id'] ?? null,
                    'supplierName' => $item['supplier_name'] ?? null,
                    'unit' => $item['unit'],
                    'unitType' => $item['unit_type'] ?? '1',
                    'packQty' => $item['pack_qty'] ?? 1,
                    'originalQuantity' => $item['original_quantity'] ?? $item['quantity'],
                    'quantity' => $item['quantity'],
                    'writeoffQuantity' => intval($item['writeoff_quantity'] ?? 0),
                    'writeoffTime' => $item['writeoff_time'] ?? null,
                    'writeoffBy' => $item['writeoff_by'] ?? null,
                    'salePrice' => floatval($item['sale_price']),
                    'amount' => $item['amount'],
                    'remark' => $item['remark'],
                ];
            }, $items);

            $stockOutArray = $stockOut->toArray();
            $warehouseName = '';
            if (!empty($stockOut->warehouse_id)) {
                $warehouse = \app\model\BizWarehouse::find($stockOut->warehouse_id);
                $warehouseName = $warehouse ? $warehouse->warehouse_name : '';
            }

            $planName = null;
            $planNo = null;
            if (!empty($stockOut->plan_id)) {
                $plan = \app\model\BizPlan::find($stockOut->plan_id);
                $planName = $plan ? $plan->plan_name : null;
                $planNo = $plan ? $plan->plan_no : null;
            }

            return [
                'stockOutId' => $stockOutArray['stock_out_id'],
                'stockOutNo' => $stockOutArray['stock_out_no'],
                'stockOutType' => $stockOutArray['stock_out_type'],
                'outTargetType' => $stockOutArray['out_target_type'] ?? '1',
                'enterpriseId' => $stockOutArray['enterprise_id'],
                'enterpriseName' => $stockOutArray['enterprise_name'] ?? '-',
                'warehouseId' => $stockOutArray['warehouse_id'] ?? null,
                'warehouseName' => $warehouseName,
                'contactEmployeeId' => $stockOutArray['contact_employee_id'],
                'contactEmployeeName' => $stockOutArray['contact_employee_name'] ?? '-',
                'contactPerson' => $stockOutArray['contact_person'] ?? null,
                'contactPhone' => $stockOutArray['contact_phone'] ?? null,
                'shippingAddress' => $stockOutArray['shipping_address'] ?? null,
                'addressId' => $stockOutArray['address_id'] ?? null,
                'responsibleId' => $stockOutArray['responsible_id'],
                'responsibleName' => $stockOutArray['responsible_name'] ?? '-',
                'totalQuantity' => $stockOutArray['total_quantity'],
                'totalAmount' => $stockOutArray['total_amount'],
                'stockOutDate' => $stockOutArray['stock_out_date'],
                'status' => $stockOutArray['status'],
                'shipType' => isset($stockOutArray['ship_type']) ? strval($stockOutArray['ship_type']) : '2',
                'shipStatus' => $stockOutArray['ship_status'] ?? null,
                'writeoffStatus' => $stockOutArray['writeoff_status'] ?? '0',
                'logisticsCompany' => $stockOutArray['logistics_company'] ?? null,
                'logisticsNo' => $stockOutArray['logistics_no'] ?? null,
                'shipmentDate' => $stockOutArray['shipment_date'] ?? null,
                'receiptDate' => $stockOutArray['receipt_date'] ?? null,
                'shipmentImages' => $stockOutArray['shipment_images'] ?? null,
                'planId' => $stockOutArray['plan_id'] ?? null,
                'planName' => $planName,
                'planNo' => $planNo,
                'remark' => $stockOutArray['remark'],
                'createBy' => $stockOutArray['create_by'],
                'createTime' => $stockOutArray['create_time'],
                'updateBy' => $stockOutArray['update_by'] ?? null,
                'updateTime' => $stockOutArray['update_time'] ?? null,
                'items' => $stockOut->items,
            ];
        }
        return null;
    }

    public function generateStockOutNo()
    {
        return BizWmsHelper::generateDocNo(
            'CK' . date('Ymd'),
            'stock_out_no:' . date('Ymd'),
            BizStockOut::class,
            'stock_out_no'
        );
    }

    // 新增出库单，生成出库编号并扣减库存

    public function insertStockOut($data)
    {
        $items = $data['items'] ?? [];
        unset($data['items']);
        // 服务端管理字段防注入：状态/财务审核/发货/核销由专门接口流转，单号/时间服务端生成
        unset($data['status'], $data['stock_out_no'], $data['create_time'],
            $data['ship_status'], $data['writeoff_status'],
            $data['finance_audit_status'], $data['finance_audit_by'], $data['finance_audit_time'], $data['finance_audit_remark']);
        $data['finance_audit_status'] = '0';
        $data['stock_out_no'] = $this->generateStockOutNo();
        $data['create_time'] = date('Y-m-d H:i:s');
        $data['status'] = '0';
        $totalQuantity = 0;
        $totalAmount = 0;
        foreach ($items as &$item) {
            // 明细服务端管理字段防注入：核销信息只能由核销接口写入
            unset($item['item_id'], $item['writeoff_quantity'], $item['writeoff_time'], $item['writeoff_by']);
            BizWmsHelper::convertUnitQuantity($item, 'sale_price');
            $item['amount'] = bcmul($item['quantity'] ?? 0, $item['sale_price'] ?? 0, 2);
            $totalQuantity += intval($item['quantity'] ?? 0);
            $totalAmount = bcadd($totalAmount, $item['amount'], 2);
        }
        unset($item);
        $data['total_quantity'] = $totalQuantity;
        $data['total_amount'] = $totalAmount;
        $stockOut = Db::transaction(function () use ($data, $items) {
            $stockOut = BizStockOut::create($data);
            foreach ($items as $item) {
                $item['stock_out_id'] = $stockOut->stock_out_id;
                BizStockOutItem::create($item);
            }
            return $stockOut;
        });
        return $stockOut;
    }

    // 更新出库单信息

    public function updateStockOut($data)
    {
        $stockOutId = $data['stock_out_id'] ?? 0;
        $items = $data['items'] ?? [];
        unset($data['items']);
        $data['update_time'] = date('Y-m-d H:i:s');
        foreach ($items as &$item) {
            // 明细服务端管理字段防注入：核销信息只能由核销接口写入
            unset($item['item_id'], $item['writeoff_quantity'], $item['writeoff_time'], $item['writeoff_by']);
        }
        unset($item);

        return Db::transaction(function () use ($stockOutId, $data, $items) {
            // 行锁出库单：防止并发编辑/确认交错
            $stockOut = BizStockOut::where('stock_out_id', $stockOutId)->lockForUpdate()->first();
            if (!$stockOut || $stockOut->status !== '0') {
                return false;
            }
            // 仓库权限校验：非管理员只能修改授权仓库的出库单（含换仓后的目标仓库）
            $authorizedWhIds = BizWarehouseService::getAuthorizedWarehouseIds($data['login_user'] ?? null);
            if ($authorizedWhIds !== null) {
                $targetWhId = $data['warehouse_id'] ?? $stockOut->warehouse_id;
                if (!empty($stockOut->warehouse_id) && !in_array($stockOut->warehouse_id, $authorizedWhIds)) {
                    throw new \Exception('您没有该仓库的操作权限，无法修改出库单');
                }
                if (!empty($targetWhId) && !in_array($targetWhId, $authorizedWhIds)) {
                    throw new \Exception('您没有目标仓库的操作权限，无法修改出库单');
                }
            }
            // 财务审核把关不因修改而丢失：原待审/通过/驳回的单据修改后一律重新进入待审核（超预付款重新把关）
            $resetFinanceAudit = in_array(strval($stockOut->finance_audit_status), ['2', '3'], true);
            $totalQuantity = 0;
            $totalAmount = 0;
            if ($stockOut->plan_id && $stockOut->stock_out_type !== '5') {
                // 方案直出单据：明细必须按方案明细重建（保留 plan_item_id 关联、方案快照价格），并复核可出上限
                // 服务出库（stock_out_type='5'）仅关联方案供追溯，明细按普通货品维护
                $plan = \app\model\BizPlan::where('plan_id', $stockOut->plan_id)->lockForUpdate()->first();
                if (!$plan) {
                    throw new \Exception('关联方案不存在，无法修改');
                }
                $checked = $this->checkPlanShipItems($plan, $items, intval($stockOut->stock_out_id));
                if (!$checked['success']) {
                    throw new \Exception($checked['msg']);
                }
                $items = [];
                foreach ($checked['processed'] as $pi) {
                    $planItem = $pi['plan_item'];
                    $product = BizProduct::find($planItem->product_id);
                    // 价格取方案明细快照（服务端权威），不信任前端回传价格
                    $salePrice = floatval($planItem->sale_price);
                    $amount = bcmul($pi['quantity'], $salePrice, 2);
                    $totalQuantity += intval($pi['quantity']);
                    $totalAmount = bcadd($totalAmount, $amount, 2);
                    $items[] = [
                        'product_id' => $planItem->product_id,
                        'product_name' => $planItem->product_name,
                        'plan_item_id' => $planItem->item_id,
                        'supplier_id' => $planItem->supplier_id,
                        'supplier_name' => $planItem->supplier_name,
                        'spec' => $planItem->spec ?: ($product->spec ?? ''),
                        'unit' => $product->unit ?? '',
                        'unit_type' => $pi['unit_type'],
                        'pack_qty' => $pi['pack_qty'],
                        'original_quantity' => $pi['original_quantity'],
                        'quantity' => $pi['quantity'],
                        'sale_price' => $salePrice,
                        'amount' => $amount,
                        'remark' => null,
                    ];
                }
            } else {
                foreach ($items as &$item) {
                    BizWmsHelper::convertUnitQuantity($item, 'sale_price');
                    $item['amount'] = bcmul($item['quantity'] ?? 0, $item['sale_price'] ?? 0, 2);
                    $totalQuantity += intval($item['quantity'] ?? 0);
                    $totalAmount = bcadd($totalAmount, $item['amount'], 2);
                }
                unset($item);
            }
            $data['total_quantity'] = $totalQuantity;
            $data['total_amount'] = $totalAmount;
            $fillable = (new BizStockOut())->getFillable();
            $filteredData = array_intersect_key($data, array_flip($fillable));
            // 服务端管理字段防注入：状态/发货/核销/财务审核由专门接口流转，单号与创建时间不可改
            unset($filteredData['status'], $filteredData['stock_out_no'], $filteredData['create_time'],
                $filteredData['ship_status'], $filteredData['writeoff_status'],
                $filteredData['finance_audit_status'], $filteredData['finance_audit_by'],
                $filteredData['finance_audit_time'], $filteredData['finance_audit_remark']);
            if ($resetFinanceAudit) {
                $filteredData['finance_audit_status'] = '1';
            }
            BizStockOut::where('stock_out_id', $stockOutId)->update($filteredData);
            BizStockOutItem::where('stock_out_id', $stockOutId)->delete();
            foreach ($items as $item) {
                $item['stock_out_id'] = $stockOutId;
                BizStockOutItem::create($item);
            }
            return true;
        });
    }

    // 批量删除出库单

    public function deleteStockOutByIds($stockOutIds, $params = [])
    {
        try {
            return Db::transaction(function () use ($stockOutIds, $params) {
                // 锁定重读并校验状态（事务内加锁，防止并发双删）
                $stockOuts = BizStockOut::whereIn('stock_out_id', $stockOutIds)->lockForUpdate()->get();
                $authorizedWhIds = BizWarehouseService::getAuthorizedWarehouseIds($params['login_user'] ?? null);
                foreach ($stockOuts as $stockOut) {
                    if ($stockOut->status !== '0') {
                        throw new \Exception('已确认的出库单不可删除');
                    }
                    if ($authorizedWhIds !== null && !empty($stockOut->warehouse_id) && !in_array($stockOut->warehouse_id, $authorizedWhIds)) {
                        throw new \Exception('您没有该仓库的操作权限，无法删除出库单');
                    }
                }
                // 未确认出库单不回写方案（在途占用为动态口径，删除即释放），仅删单据
                BizStockOutItem::whereIn('stock_out_id', $stockOutIds)->delete();
                return BizStockOut::whereIn('stock_out_id', $stockOutIds)->delete();
            });
        } catch (\Throwable $e) {
            return ['success' => false, 'msg' => $e->getMessage()];
        }
    }

    public function confirmStockOut($stockOutId, $params = [])
    {
        try {
            Db::transaction(function () use ($stockOutId, $params) {
                // 锁定重读并校验状态（事务内加锁，防止并发双确认导致库存/批次双扣减）
                $stockOut = BizStockOut::where('stock_out_id', $stockOutId)->lockForUpdate()->first();
                if (!$stockOut) {
                    throw new \Exception('出库单不存在');
                }
                if ($stockOut->status !== '0') {
                    throw new \Exception('出库单已确认，请勿重复操作');
                }
                // 超预付款出货单须财务审核通过后方可确认出库（预付方案累计出货超预付款的把关）
                if (strval($stockOut->finance_audit_status) === '1') {
                    throw new \Exception('该出货单出货金额超出预付款金额，需财务审核通过后才能确认出库');
                }
                if (strval($stockOut->finance_audit_status) === '3') {
                    throw new \Exception('该出货单财务审核已驳回，请修改后重新提交审核');
                }
                $items = BizStockOutItem::where('stock_out_id', $stockOutId)->get();
                if ($items->isEmpty()) {
                    throw new \Exception('出库单明细为空');
                }
                $warehouseId = $stockOut->warehouse_id;
                // 如果出库单未指定仓库，从确认参数中获取
                if (empty($warehouseId) && !empty($params['warehouse_id'])) {
                    $warehouseId = $params['warehouse_id'];
                    $stockOut->warehouse_id = $warehouseId;
                    $stockOut->save();
                }
                if (empty($warehouseId)) {
                    throw new \Exception('出库单未指定仓库，请先选择出库仓库');
                }
                // 仓库权限校验：非管理员只能确认授权仓库的出库单，防止跨公司误操作
                $authorizedWhIds = BizWarehouseService::getAuthorizedWarehouseIds($params['login_user'] ?? null);
                if ($authorizedWhIds !== null && !in_array($warehouseId, $authorizedWhIds)) {
                    throw new \Exception('您没有该仓库的操作权限，无法确认出库');
                }
                foreach ($items as $item) {
                    $itemQuantity = intval($item->quantity);
                    $inventory = BizInventory::where('product_id', $item->product_id)->where('warehouse_id', $warehouseId)->lockForUpdate()->first();
                    if (!$inventory || $inventory->quantity < $itemQuantity) {
                        $product = BizProduct::find($item->product_id);
                        $productName = $product ? $product->product_name : $item->product_name;
                        $currentQty = $inventory ? $inventory->quantity : 0;
                        throw new \Exception("货品【{$productName}】库存不足，当前库存：{$currentQty}，出库数量：{$itemQuantity}");
                    }

                    // 按FIFO原则扣减批次库存：有效期升序（即将到期的优先出库）
                    $batches = \app\model\BizStockInItem::where('product_id', $item->product_id)
                        ->where('warehouse_id', $warehouseId)
                        ->whereRaw('quantity > shipped_quantity')
                        ->orderBy('expiry_date', 'asc')
                        ->orderBy('item_id', 'asc')
                        ->lockForUpdate()
                        ->get();

                    $remainingToShip = $itemQuantity;
                    foreach ($batches as $batch) {
                        if ($remainingToShip <= 0) break;
                        $batchRemaining = $batch->quantity - $batch->shipped_quantity;
                        $shipFromBatch = min($batchRemaining, $remainingToShip);
                        $batch->shipped_quantity += $shipFromBatch;
                        $batch->save();
                        $remainingToShip -= $shipFromBatch;
                    }
                    // 批次总量不够时仅记录日志，不阻断出库（库存可能通过直接调整等方式增加，无批次记录）
                    if ($remainingToShip > 0) {
                        \support\Log::warning("出库批次库存不足，产品ID:{$item->product_id}，仓库ID:{$warehouseId}，缺口:{$remainingToShip}");
                    }

                    // 扣减库存总数量
                    BizInventory::where('product_id', $item->product_id)->where('warehouse_id', $warehouseId)->decrement('quantity', $itemQuantity, [
                        'last_stock_out_time' => date('Y-m-d H:i:s'),
                        'update_time' => date('Y-m-d H:i:s'),
                    ]);

                    // 更新最早有效期
                    $earliestExpiry = \app\model\BizStockInItem::where('product_id', $item->product_id)
                        ->where('warehouse_id', $warehouseId)
                        ->whereRaw('quantity > shipped_quantity')
                        ->whereNotNull('expiry_date')
                        ->min('expiry_date');
                    BizInventory::where('product_id', $item->product_id)->where('warehouse_id', $warehouseId)->update([
                        'earliest_expiry' => $earliestExpiry,
                        'update_time' => date('Y-m-d H:i:s'),
                    ]);

                    $updatedInventory = BizInventory::where('product_id', $item->product_id)->where('warehouse_id', $warehouseId)->first();
                    if ($updatedInventory && $updatedInventory->quantity < 0) {
                        $product = BizProduct::find($item->product_id);
                        $productName = $product ? $product->product_name : $item->product_name;
                        throw new \Exception("货品【{$productName}】扣减后库存为负数，请检查库存数据");
                    }
                }
                $newStatus = intval($stockOut->ship_type) === 0 ? '3' : '1';
                BizStockOut::where('stock_out_id', $stockOutId)->update([
                    'status' => $newStatus,
                    'update_time' => date('Y-m-d H:i:s'),
                ]);

                // 确认出库时更新方案明细剩余数量（从发货/确认收货移至此处，避免遗漏）
                // 服务出库（stock_out_type='5'，老师带货下店）只减实物库存，不扣方案余存，故不回写方案
                if ($stockOut->plan_id && $stockOut->stock_out_type !== '5') {
                    $this->updatePlanShippedAmount($stockOut);
                }
            });
        } catch (\Throwable $e) {
            return ['success' => false, 'msg' => $e->getMessage()];
        }
        return ['success' => true, 'msg' => '出库确认成功'];
    }

    public function cancelConfirmStockOut($stockOutId, $params = [])
    {
        try {
            Db::transaction(function () use ($stockOutId, $params) {
                // 锁定重读并校验状态（事务内加锁，防止并发双取消导致库存双恢复）
                $stockOut = BizStockOut::where('stock_out_id', $stockOutId)->lockForUpdate()->first();
                if (!$stockOut) {
                    throw new \Exception('出库单不存在');
                }
                // ship_type 为 tinyint（原生预处理读回 int），须用 intval 严格归一后再比较
                if ($stockOut->status !== '1' && !($stockOut->status === '3' && intval($stockOut->ship_type) === 0)) {
                    throw new \Exception('该出库单无法取消确认');
                }
                // 服务出库已核销后不可取消确认，避免核销记录与库存状态不一致
                if ($stockOut->stock_out_type === '5' && $stockOut->writeoff_status !== '0') {
                    throw new \Exception('该服务出库单已核销，不可取消确认');
                }

                $items = BizStockOutItem::where('stock_out_id', $stockOutId)->get();
                $warehouseId = $stockOut->warehouse_id;
                if (empty($warehouseId)) {
                    throw new \Exception('出库单未指定仓库');
                }
                // 仓库权限校验：非管理员只能取消确认授权仓库的出库单（取消会恢复库存，与确认出库同等管控）
                $authorizedWhIds = BizWarehouseService::getAuthorizedWarehouseIds($params['login_user'] ?? null);
                if ($authorizedWhIds !== null && !in_array($warehouseId, $authorizedWhIds)) {
                    throw new \Exception('您没有该仓库的操作权限，无法取消确认');
                }
                foreach ($items as $item) {
                    $actualQty = intval($item->quantity);

                    // 按LIFO原则回退批次shipped_quantity：有效期降序（后扣的先回退）
                    $batches = \app\model\BizStockInItem::where('product_id', $item->product_id)
                        ->where('warehouse_id', $warehouseId)
                        ->whereRaw('shipped_quantity > 0')
                        ->orderBy('expiry_date', 'desc')
                        ->orderBy('item_id', 'desc')
                        ->lockForUpdate()
                        ->get();

                    $remainingToRestore = $actualQty;
                    foreach ($batches as $batch) {
                        if ($remainingToRestore <= 0) break;
                        $canRestore = min($batch->shipped_quantity, $remainingToRestore);
                        $batch->shipped_quantity -= $canRestore;
                        $batch->save();
                        $remainingToRestore -= $canRestore;
                    }

                    // 恢复库存总数量
                    BizInventory::where('product_id', $item->product_id)->where('warehouse_id', $warehouseId)->increment('quantity', $actualQty, [
                        'last_stock_out_time' => date('Y-m-d H:i:s'),
                        'update_time' => date('Y-m-d H:i:s'),
                    ]);

                    // 更新最早有效期
                    $earliestExpiry = \app\model\BizStockInItem::where('product_id', $item->product_id)
                        ->where('warehouse_id', $warehouseId)
                        ->whereRaw('quantity > shipped_quantity')
                        ->whereNotNull('expiry_date')
                        ->min('expiry_date');
                    BizInventory::where('product_id', $item->product_id)->where('warehouse_id', $warehouseId)->update([
                        'earliest_expiry' => $earliestExpiry,
                        'update_time' => date('Y-m-d H:i:s'),
                    ]);
                }

                // 回退方案已出数量（与 confirmStockOut 中的 updatePlanShippedAmount 反向操作）
                // 服务出库确认时未扣方案余存，此处也不回退
                if ($stockOut->plan_id && $stockOut->stock_out_type !== '5') {
                    $planId = $stockOut->plan_id;
                    // 回滚金额与扣减同口径（消耗口径）
                    $totalAmount = $this->calcItemsConsumeAmount($items);
                    $plan = \app\model\BizPlan::find($planId);
                    if ($plan) {
                        \app\model\BizPlan::where('plan_id', $planId)->decrement('shipped_amount', $totalAmount);
                        \app\model\BizPlan::where('plan_id', $planId)->increment('remaining_amount', $totalAmount);
                        // 如果方案之前因剩余为0被标记为已完成(3)，恢复为审核通过(2)
                        $plan->refresh();
                        if ($plan->audit_status === '3' && bccomp($plan->remaining_amount, 0, 2) > 0) {
                            \app\model\BizPlan::where('plan_id', $planId)->update(['audit_status' => '2']);
                        }
                        // 流水留痕（铁律2）：出库回滚（负=剩余增加）
                        (new \app\service\BizPlanService())->recordPlanLedgerFor($plan, '3', -$totalAmount, 'stockOut', $stockOutId, '取消确认出库回滚');
                    }
                    // 回退方案明细已出数量
                    foreach ($items as $item) {
                        if ($item->plan_item_id) {
                            $qty = intval($item->quantity);
                            \app\model\BizPlanItem::where('item_id', $item->plan_item_id)->decrement('shipped_quantity', $qty);
                            \app\model\BizPlanItem::where('item_id', $item->plan_item_id)->increment('remaining_quantity', $qty);
                        }
                    }
                }

                // 取消确认后出库单回到待确认，在途占用为动态口径自动恢复，无需额外回滚

                BizStockOut::where('stock_out_id', $stockOutId)->update([
                    'status' => '0',
                    'ship_status' => '0',
                    'update_time' => date('Y-m-d H:i:s'),
                ]);
            });
        } catch (\Throwable $e) {
            return ['success' => false, 'msg' => $e->getMessage()];
        }

        return ['success' => true, 'msg' => '已取消确认'];
    }

    public function shipStockOut($stockOutId, $data)
    {
        try {
            Db::transaction(function () use ($stockOutId, $data) {
                // 锁定重读并校验状态（事务内加锁，防止并发双发货重复流转状态）
                $stockOut = BizStockOut::where('stock_out_id', $stockOutId)->lockForUpdate()->first();
                if (!$stockOut) {
                    throw new \Exception('出库单不存在');
                }
                if ($stockOut->status !== '1') {
                    throw new \Exception('只有已确认待发货的出库单才能发货');
                }
                // 仓库权限校验：非管理员只能发货授权仓库的出库单
                if (!empty($stockOut->warehouse_id)) {
                    $authorizedWhIds = BizWarehouseService::getAuthorizedWarehouseIds($data['login_user'] ?? null);
                    if ($authorizedWhIds !== null && !in_array($stockOut->warehouse_id, $authorizedWhIds)) {
                        throw new \Exception('您没有该仓库的操作权限，无法发货');
                    }
                }

                $shipType = intval($data['ship_type'] ?? 1);
                $updateData = [
                    'ship_type' => strval($shipType),
                    'ship_status' => '1',
                    'shipment_images' => $data['shipment_images'] ?? null,
                    'remark' => $data['remark'] ?? $stockOut->remark,
                    'update_time' => date('Y-m-d H:i:s'),
                ];

                if ($shipType === 1) {
                    $updateData['status'] = '3';
                    $updateData['shipment_date'] = date('Y-m-d H:i:s');
                } else if ($shipType === 2) {
                    $updateData['status'] = '2';
                    $updateData['logistics_company'] = $data['logistics_company'] ?? null;
                    $updateData['logistics_no'] = $data['logistics_no'] ?? null;
                    $updateData['shipment_date'] = date('Y-m-d H:i:s');
                }

                // 发货时保存收货信息（发货弹窗带出出库单快照，可微调；未传则保留原值）
                foreach (['contact_person', 'contact_phone', 'shipping_address'] as $field) {
                    if (array_key_exists($field, $data) && $data[$field] !== null) {
                        $updateData[$field] = $data[$field];
                    }
                }

                BizStockOut::where('stock_out_id', $stockOutId)->update($updateData);

                // 方案明细已在确认出库时更新，此处不再重复扣减
            });
        } catch (\Throwable $e) {
            return ['success' => false, 'msg' => $e->getMessage()];
        }

        return ['success' => true, 'msg' => '发货成功'];
    }

    public function confirmReceipt($stockOutId, $params = [])
    {
        try {
            Db::transaction(function () use ($stockOutId, $params) {
                // 锁定重读并校验状态（事务内加锁，与其他生命周期方法保持一致的并发安全范式）
                $stockOut = BizStockOut::where('stock_out_id', $stockOutId)->lockForUpdate()->first();
                if (!$stockOut) {
                    throw new \Exception('出库单不存在');
                }
                if ($stockOut->status !== '2') {
                    throw new \Exception('只有已发货的出库单才能确认收货');
                }
                // 仓库权限校验：非管理员只能确认收货授权仓库的出库单
                if (!empty($stockOut->warehouse_id)) {
                    $authorizedWhIds = BizWarehouseService::getAuthorizedWarehouseIds($params['login_user'] ?? null);
                    if ($authorizedWhIds !== null && !in_array($stockOut->warehouse_id, $authorizedWhIds)) {
                        throw new \Exception('您没有该仓库的操作权限，无法确认收货');
                    }
                }

                $updateData = [
                    'status' => '3',
                    'ship_status' => '2',
                    'receipt_date' => date('Y-m-d H:i:s'),
                    'update_time' => date('Y-m-d H:i:s'),
                ];

                // 方案明细已在确认出库时更新，此处不再重复扣减
                BizStockOut::where('stock_out_id', $stockOutId)->update($updateData);
            });
        } catch (\Throwable $e) {
            return ['success' => false, 'msg' => $e->getMessage()];
        }
        return ['success' => true, 'msg' => '确认收货成功'];
    }

    /**
     * 取消发货：已发货（物流在途）/自提已完成的出库单撤回到待发货
     * 只回退发货流转信息，不动库存（库存由确认出库/取消确认管控）
     * 免发货直接完成（ship_type=0）的单据回退走取消确认，不在本接口处理
     */
    public function cancelShipStockOut($stockOutId, $params = [])
    {
        try {
            return Db::transaction(function () use ($stockOutId, $params) {
                // 锁定重读并校验状态（事务内加锁，防止并发重复流转状态）
                $stockOut = BizStockOut::where('stock_out_id', $stockOutId)->lockForUpdate()->first();
                if (!$stockOut) {
                    throw new \Exception('出库单不存在');
                }
                if ($stockOut->stock_out_type === '5') {
                    throw new \Exception('服务出库单无发货流程，无需取消发货');
                }
                $canCancel = ($stockOut->status === '2')
                    || ($stockOut->status === '3' && intval($stockOut->ship_type) === 1);
                if (!$canCancel) {
                    throw new \Exception('该出库单当前状态不可取消发货');
                }
                // 仓库权限校验：非管理员只能操作授权仓库的出库单
                if (!empty($stockOut->warehouse_id)) {
                    $authorizedWhIds = BizWarehouseService::getAuthorizedWarehouseIds($params['login_user'] ?? null);
                    if ($authorizedWhIds !== null && !in_array($stockOut->warehouse_id, $authorizedWhIds)) {
                        throw new \Exception('您没有该仓库的操作权限，无法取消发货');
                    }
                }
                BizStockOut::where('stock_out_id', $stockOutId)->update([
                    'status' => '1',
                    'ship_status' => '0',
                    'shipment_date' => null,
                    'receipt_date' => null,
                    'logistics_company' => null,
                    'logistics_no' => null,
                    'shipment_images' => null,
                    'update_time' => date('Y-m-d H:i:s'),
                ]);
                return ['success' => true, 'msg' => '已取消发货，出库单回到待发货'];
            });
        } catch (\Throwable $e) {
            return ['success' => false, 'msg' => $e->getMessage()];
        }
    }

    /**
     * 服务出库明细手动核销（一期）：登记各明细累计核销数量并重算整单核销状态
     * 仅服务出库（stock_out_type='5'）可核销；核销只是账目标记，不涉及库存与方案余存
     *
     * @param int $stockOutId 出库单ID
     * @param array $items 每项含 item_id、writeoff_quantity（核销后累计值）
     * @param mixed $loginUser 登录用户
     */
    public function writeOffStockOut($stockOutId, $items, $loginUser = null)
    {
        try {
            Db::transaction(function () use ($stockOutId, $items, $loginUser) {
                $stockOut = BizStockOut::where('stock_out_id', $stockOutId)->lockForUpdate()->first();
                if (!$stockOut) {
                    throw new \Exception('出库单不存在');
                }
                if ($stockOut->stock_out_type !== '5') {
                    throw new \Exception('仅服务出库单支持核销');
                }
                if ($stockOut->status === '0') {
                    throw new \Exception('出库单未确认，不能核销');
                }
                // 仓库权限校验：非管理员只能核销授权仓库的出库单
                if (!empty($stockOut->warehouse_id)) {
                    $authorizedWhIds = BizWarehouseService::getAuthorizedWarehouseIds($loginUser);
                    if ($authorizedWhIds !== null && !in_array($stockOut->warehouse_id, $authorizedWhIds)) {
                        throw new \Exception('您没有该仓库的操作权限，无法核销');
                    }
                }
                if (empty($items)) {
                    throw new \Exception('核销明细不能为空');
                }
                $userName = trim($loginUser->user->user_name ?? '');
                $nickName = trim($loginUser->user->nick_name ?? '');
                $writeoffBy = $nickName ?: $userName;
                $now = date('Y-m-d H:i:s');

                $stockOutItems = BizStockOutItem::where('stock_out_id', $stockOutId)->get()->keyBy('item_id');
                foreach ($items as $input) {
                    $itemId = intval($input['item_id'] ?? ($input['itemId'] ?? 0));
                    $item = $stockOutItems->get($itemId);
                    if (!$item) {
                        throw new \Exception('核销明细不存在');
                    }
                    $writeoffQty = intval($input['writeoff_quantity'] ?? ($input['writeoffQuantity'] ?? 0));
                    if ($writeoffQty < 0 || $writeoffQty > intval($item->quantity)) {
                        throw new \Exception('货品【' . $item->product_name . '】核销数量须在0-' . intval($item->quantity) . '之间');
                    }
                    BizStockOutItem::where('item_id', $itemId)->update([
                        'writeoff_quantity' => $writeoffQty,
                        'writeoff_time' => $writeoffQty > 0 ? $now : null,
                        'writeoff_by' => $writeoffQty > 0 ? $writeoffBy : null,
                    ]);
                }

                // 重算整单核销状态：0未核销 1部分核销 2已核销
                $totalQty = 0;
                $totalWriteoff = 0;
                foreach (BizStockOutItem::where('stock_out_id', $stockOutId)->get() as $fi) {
                    $totalQty += intval($fi->quantity);
                    $totalWriteoff += intval($fi->writeoff_quantity);
                }
                $writeoffStatus = '0';
                if ($totalWriteoff > 0) {
                    $writeoffStatus = $totalWriteoff >= $totalQty ? '2' : '1';
                }
                BizStockOut::where('stock_out_id', $stockOutId)->update([
                    'writeoff_status' => $writeoffStatus,
                    'update_time' => $now,
                ]);
            });
        } catch (\Throwable $e) {
            return ['success' => false, 'msg' => $e->getMessage()];
        }
        return ['success' => true, 'msg' => '核销成功'];
    }

    /**
     * 出货财务审核（预付方案累计出货超预付款的出货单）：action=pass 通过 / reject 驳回；通过后方可确认出库
     */
    public function financeAuditStockOut($stockOutId, $action, $loginUser = null, $remark = null)
    {
        $stockOut = BizStockOut::find($stockOutId);
        if (!$stockOut) {
            return ['success' => false, 'msg' => '出库单不存在'];
        }
        if (strval($stockOut->finance_audit_status) !== '1') {
            return ['success' => false, 'msg' => '该出货单不在待财务审核状态'];
        }
        if (strval($stockOut->status) !== '0') {
            return ['success' => false, 'msg' => '该出货单已确认出库，无需审核'];
        }
        $userName = trim($loginUser->user->user_name ?? '');
        $nickName = trim($loginUser->user->nick_name ?? '');
        BizStockOut::where('stock_out_id', $stockOutId)->update([
            'finance_audit_status' => $action === 'reject' ? '3' : '2',
            'finance_audit_by' => $nickName ?: $userName,
            'finance_audit_time' => date('Y-m-d H:i:s'),
            'finance_audit_remark' => $remark,
            'update_time' => date('Y-m-d H:i:s'),
        ]);
        return ['success' => true, 'msg' => $action === 'reject' ? '已驳回，修改出货单后将自动重新进入待审核' : '财务审核通过，可确认出库'];
    }

    /**
     * 明细行消耗口径金额合计（发货消耗扣减/校验用，统一实付口径）：
     * 方案明细行按 plan_item 实付分摊单价（NULL 回退货值价，兼容历史），方案外货品按货值全价
     * public：方案执行统计的在途消耗金额同口径复用
     * @param iterable $rows 每行含 plan_item_id、quantity、sale_price
     */
    public function calcItemsConsumeAmount($rows)
    {
        $rows = collect($rows);
        if ($rows->isEmpty()) {
            return 0.0;
        }
        $planItemPrices = [];
        $planItemIds = array_values(array_filter(array_unique($rows->pluck('plan_item_id')->all())));
        if (!empty($planItemIds)) {
            foreach (\app\model\BizPlanItem::whereIn('item_id', $planItemIds)->get(['item_id', 'sale_price', 'consume_unit_price']) as $pi) {
                $planItemPrices[$pi->item_id] = $pi->consume_unit_price !== null ? floatval($pi->consume_unit_price) : floatval($pi->sale_price);
            }
        }
        $total = 0.0;
        foreach ($rows as $row) {
            $price = ($row->plan_item_id && isset($planItemPrices[$row->plan_item_id]))
                ? $planItemPrices[$row->plan_item_id]
                : floatval($row->sale_price);
            $total += intval($row->quantity) * $price;
        }
        return round($total, 2);
    }

    /**
     * 更新方案已出金额和方案明细已出数量（同时扣减剩余）
     */
    private function updatePlanShippedAmount($stockOut)
    {
        $planId = $stockOut->plan_id;
        // 发货消耗按消耗口径扣减（实付分摊单价，历史明细 NULL 回退货值价）；单据金额仍为货值展示
        $totalAmount = $this->calcItemsConsumeAmount(
            BizStockOutItem::where('stock_out_id', $stockOut->stock_out_id)->get(['plan_item_id', 'quantity', 'sale_price'])
        );

        // 更新方案主表：shipped_amount++，remaining_amount--
        $plan = \app\model\BizPlan::find($planId);
        if ($plan) {
            \app\model\BizPlan::where('plan_id', $planId)->increment('shipped_amount', $totalAmount);
            \app\model\BizPlan::where('plan_id', $planId)->decrement('remaining_amount', $totalAmount);
            $plan->refresh();
            if (bccomp($plan->remaining_amount, 0, 2) <= 0) {
                // 保留负数剩余金额（超支记录），便于查阅超支多少与后续充值抵扣；仅标记方案已完成
                \app\model\BizPlan::where('plan_id', $planId)->update([
                    'audit_status' => '3',
                    'update_time' => date('Y-m-d H:i:s')
                ]);
            }
            // 流水留痕（铁律2）：发货消耗（正=剩余减少）
            (new \app\service\BizPlanService())->recordPlanLedgerFor($plan, '1', $totalAmount, 'stockOut', $stockOut->stock_out_id, '出库确认发货消耗');
        }

        // 更新方案明细：shipped_quantity++，remaining_quantity--
        $items = BizStockOutItem::where('stock_out_id', $stockOut->stock_out_id)->get();
        foreach ($items as $item) {
            if ($item->plan_item_id) {
                $qty = intval($item->quantity);
                // 防御校验（预扣减口径硬上限）：累计出货不允许超出订单方案数量，行锁防并发双确认
                $planItem = \app\model\BizPlanItem::where('item_id', $item->plan_item_id)->lockForUpdate()->first();
                if ($planItem && intval($planItem->shipped_quantity) + $qty > intval($planItem->quantity)) {
                    throw new \Exception('货品[' . $item->product_name . ']累计出货将超出订单方案数量（方案' . intval($planItem->quantity) . '，已出' . intval($planItem->shipped_quantity) . '，本次' . $qty . '），无法确认出库；如有调整请先在方案中修改数量');
                }
                \app\model\BizPlanItem::where('item_id', $item->plan_item_id)->increment('shipped_quantity', $qty);
                \app\model\BizPlanItem::where('item_id', $item->plan_item_id)->decrement('remaining_quantity', $qty);
            }
        }
    }

    /**
     * 从方案直出创建出货单（可分批）：出货单直接挂方案明细，无需备货单
     * 数量硬上限：方案数量 - 已出货 - 在途出库；总额硬上限：方案剩余可出金额
     *
     * @param int $planId 方案ID
     * @param array $items 每项含 plan_item_id、unit_type(1主 2副)、original_quantity(录入单位数量)
     * @param int $warehouseId 出库仓库（必填）
     * @param mixed $loginUser 登录用户
     * @param array $shipData 发货方式/收货信息 {ship_type, contact_person, contact_phone, shipping_address, address_id, save_address}
     */
    public function createFromPlan($planId, $items, $warehouseId = null, $loginUser = null, $shipData = [])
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

        return Db::transaction(function () use ($planId, $items, $warehouseId, $loginUser, $shipData) {
            // 行锁重读方案，防止并发出货双双通过额度校验
            $plan = \app\model\BizPlan::where('plan_id', $planId)->lockForUpdate()->first();
            if (!$plan) {
                return ['success' => false, 'msg' => '方案不存在'];
            }
            if (!in_array($plan->audit_status, ['2', '3'])) {
                return ['success' => false, 'msg' => '方案未审核通过，无法出货'];
            }
            if ($plan->status !== '0') {
                return ['success' => false, 'msg' => '方案已停用，无法出货'];
            }

            // 退款审核中冻结出货（参考状态机：正常→冻结(退款审核中)）：防止退单期间继续出货超发
            if (strval($plan->plan_type) === '2') {
                $planOrderIds = \app\model\BizPlanOrder::where('plan_id', $plan->plan_id)->pluck('order_id')->filter()->all();
                if (!empty($planOrderIds)) {
                    $frozenCount = \app\model\BizSalesOrder::whereIn('order_id', $planOrderIds)
                        ->whereIn('refund_status', ['1', '2'])->count();
                    if ($frozenCount > 0) {
                        return ['success' => false, 'msg' => '方案关联订单存在退单审核中的单据，方案已冻结出货，请等待退单完成（通过或驳回）后再操作'];
                    }
                }
            }

            $checked = $this->checkPlanShipItems($plan, $items);
            if (!$checked['success']) {
                return $checked;
            }

            // 预付方案：本次出货后累计出货消耗（已出+在途+本次）超出预付款（方案金额）时置待财务审核，审核通过方可确认出库
            // 否则预付款有余额却出不完货，超预付款部分由财务把关放行
            $financeAuditStatus = '0';
            if (strval($plan->plan_type) === '1') {
                $consumeRows = [];
                foreach ($checked['processed'] as $pi) {
                    $consumeRows[] = (object)[
                        'plan_item_id' => $pi['plan_item']->item_id,
                        'quantity' => $pi['quantity'],
                        'sale_price' => floatval($pi['plan_item']->sale_price),
                    ];
                }
                $thisConsume = $this->calcItemsConsumeAmount($consumeRows);
                $inFlightConsume = $this->calcItemsConsumeAmount(
                    BizStockOutItem::query()
                        ->join('biz_stock_out as so', 'so.stock_out_id', '=', 'biz_stock_out_item.stock_out_id')
                        ->where('so.plan_id', $plan->plan_id)
                        ->where('so.status', '0')
                        ->where('so.stock_out_type', '!=', '5')
                        ->get(['biz_stock_out_item.plan_item_id', 'biz_stock_out_item.quantity', 'biz_stock_out_item.sale_price'])
                );
                $planConsumedTotal = bcadd(bcadd(floatval($plan->shipped_amount), $inFlightConsume, 2), $thisConsume, 2);
                if (bccomp($planConsumedTotal, floatval($plan->plan_amount), 2) > 0) {
                    $financeAuditStatus = '1';
                }
            }

            $totalShipQuantity = 0;
            $totalAmount = 0;
            $stockOutItemsData = [];
            foreach ($checked['processed'] as $pi) {
                $planItem = $pi['plan_item'];
                $product = BizProduct::find($planItem->product_id);
                // 价格取方案明细快照（服务端权威），不信任前端回传价格
                $salePrice = floatval($planItem->sale_price);
                $amount = bcmul($pi['quantity'], $salePrice, 2);
                $totalAmount = bcadd($totalAmount, $amount, 2);
                $totalShipQuantity += intval($pi['quantity']);
                $stockOutItemsData[] = [
                    'product_id' => $planItem->product_id,
                    'product_name' => $planItem->product_name,
                    'plan_item_id' => $planItem->item_id,
                    'supplier_id' => $planItem->supplier_id,
                    'supplier_name' => $planItem->supplier_name,
                    'spec' => $planItem->spec ?: ($product->spec ?? ''),
                    'unit' => $product->unit ?? '',
                    'unit_type' => $pi['unit_type'],
                    'pack_qty' => $pi['pack_qty'],
                    'original_quantity' => $pi['original_quantity'],
                    'quantity' => $pi['quantity'],
                    'sale_price' => $salePrice,
                    'amount' => $amount,
                    'remark' => null,
                ];
            }

            $enterprise = BizEnterprise::find($plan->enterprise_id);
            $userName = trim($loginUser->user->user_name ?? '');
            $nickName = trim($loginUser->user->nick_name ?? '');
            // 归属跟随方案（订单方案归属来源于关联订单，预付方案为创建人兜底）
            $attribution = \app\common\AttributionDefaults::fromSources([$plan], $loginUser);
            // 发货方式：2物流发货（默认）/1自提；收货信息随出库单快照，发货时直接带出
            $shipType = strval($shipData['ship_type'] ?? '2') === '1' ? '1' : '2';
            $stockOut = BizStockOut::create(array_merge([
                'stock_out_no' => $this->generateStockOutNo(),
                'stock_out_type' => '4', // 方案出库（与手动创建的销售出库区分）
                'out_target_type' => '1',
                'plan_id' => $plan->plan_id,
                'warehouse_id' => $warehouseId,
                'enterprise_id' => $plan->enterprise_id,
                'enterprise_name' => $enterprise ? $enterprise->enterprise_name : '',
                'contact_person' => $shipData['contact_person'] ?? null,
                'contact_phone' => $shipData['contact_phone'] ?? null,
                'shipping_address' => $shipData['shipping_address'] ?? null,
                'address_id' => $shipData['address_id'] ?? null,
                'responsible_id' => $loginUser ? ($loginUser->user->user_id ?? null) : null,
                'responsible_name' => $nickName ?: $userName,
                'total_quantity' => $totalShipQuantity,
                'total_amount' => $totalAmount,
                'stock_out_date' => date('Y-m-d'),
                'status' => '0',
                'finance_audit_status' => $financeAuditStatus,
                'ship_type' => $shipType,
                'remark' => null,
                'create_by' => $nickName ?: $userName,
                'create_time' => date('Y-m-d H:i:s'),
            ], $attribution));

            foreach ($stockOutItemsData as $itemData) {
                $itemData['stock_out_id'] = $stockOut->stock_out_id;
                BizStockOutItem::create($itemData);
            }

            // 保存为收货地址：写入企业收货地址池（同企业+姓名+电话+地址去重）
            if (!empty($shipData['save_address']) && !empty($shipData['contact_person']) && !empty($shipData['shipping_address'])) {
                (new \app\service\BizEnterpriseAddressService())->insertAddress([
                    'enterprise_id' => $plan->enterprise_id,
                    'receiver_name' => $shipData['contact_person'],
                    'receiver_phone' => $shipData['contact_phone'] ?? '',
                    'receiver_address' => $shipData['shipping_address'],
                    'is_default' => '0',
                    'status' => '0',
                    'create_by' => $userName,
                ]);
            }

            return ['success' => true, 'msg' => $financeAuditStatus === '1' ? '出货单创建成功，出货金额超出预付款金额，需财务审核通过后确认出库' : '出货单创建成功', 'data' => $stockOut];
        });
    }

    /**
     * 校验方案出货明细（创建/编辑共用），返回换算后的出货明细
     * 在途口径：出货单未确认（status='0'）即占用方案可出数量/金额
     *
     * @param \app\model\BizPlan $plan 方案（须已行锁）
     * @param array $items 每项含 plan_item_id、unit_type、original_quantity（或 quantity）
     * @param int|null $excludeStockOutId 编辑场景排除自身占用
     */
    private function checkPlanShipItems($plan, $items, $excludeStockOutId = null)
    {
        $planId = intval($plan->plan_id);
        if (empty($items)) {
            return ['success' => false, 'msg' => '出货明细不能为空'];
        }

        // 预取方案明细与在途出库占用：可出 = 方案数量 - 已出货 - 在途出库 - 本次累计
        $planItemIds = [];
        foreach ($items as $inputItem) {
            $planItemId = intval($inputItem['plan_item_id'] ?? ($inputItem['planItemId'] ?? 0));
            if ($planItemId > 0) {
                $planItemIds[$planItemId] = $planItemId;
            }
        }
        $planItemsMap = collect();
        $inFlightMap = [];
        if (!empty($planItemIds)) {
            $planItemsMap = \app\model\BizPlanItem::whereIn('item_id', $planItemIds)
                ->where('plan_id', $planId)->lockForUpdate()->get()->keyBy('item_id');
            $inFlightQuery = BizStockOutItem::query()
                ->join('biz_stock_out as so', 'so.stock_out_id', '=', 'biz_stock_out_item.stock_out_id')
                ->where('so.status', '0')
                ->whereIn('biz_stock_out_item.plan_item_id', $planItemIds);
            if ($excludeStockOutId) {
                $inFlightQuery->where('biz_stock_out_item.stock_out_id', '!=', $excludeStockOutId);
            }
            foreach ($inFlightQuery->get(['biz_stock_out_item.plan_item_id', 'biz_stock_out_item.quantity']) as $row) {
                $inFlightMap[$row->plan_item_id] = ($inFlightMap[$row->plan_item_id] ?? 0) + intval($row->quantity);
            }
        }
        // 在途出库金额（消耗口径，方案维度，编辑时排除自身；服务出库不占方案出货额度故排除）
        $inFlightItemsQuery = BizStockOutItem::query()
            ->join('biz_stock_out as so', 'so.stock_out_id', '=', 'biz_stock_out_item.stock_out_id')
            ->where('so.plan_id', $planId)->where('so.status', '0')->where('so.stock_out_type', '!=', '5');
        if ($excludeStockOutId) {
            $inFlightItemsQuery->where('so.stock_out_id', '!=', $excludeStockOutId);
        }
        $inFlightAmount = $this->calcItemsConsumeAmount(
            $inFlightItemsQuery->get(['biz_stock_out_item.plan_item_id', 'biz_stock_out_item.quantity', 'biz_stock_out_item.sale_price'])
        );

        $processed = [];
        $planItemUsed = [];
        $totalAmount = 0;
        $totalConsume = 0;
        foreach ($items as $inputItem) {
            $planItemId = intval($inputItem['plan_item_id'] ?? ($inputItem['planItemId'] ?? 0));
            $originalQuantity = floatval($inputItem['original_quantity'] ?? ($inputItem['quantity'] ?? 0));
            if ($originalQuantity <= 0) {
                continue;
            }
            $planItem = $planItemsMap->get($planItemId);
            if ($planItem) {
                $unitType = strval($inputItem['unit_type'] ?? ($inputItem['unitType'] ?? '1')) === '2' ? '2' : '1';
                // 方案明细快照 pack_qty 兜底 ≥1：0/负数/空按 1 处理
                $packQty = max(1, intval($planItem->pack_qty ?? 0));
                $quantity = $unitType === '1' ? intval(round($originalQuantity * $packQty)) : intval(round($originalQuantity));
                if ($quantity <= 0) {
                    return ['success' => false, 'msg' => '货品[' . $planItem->product_name . ']换算后出货数量为0，请检查录入数量'];
                }

                $usedNow = $planItemUsed[$planItem->item_id] ?? 0;
                $maxOut = intval($planItem->quantity) - intval($planItem->shipped_quantity)
                    - ($inFlightMap[$planItem->item_id] ?? 0) - $usedNow;
                if ($quantity > $maxOut) {
                    return ['success' => false, 'msg' => '货品[' . $planItem->product_name . ']出货数量超出方案可出数量，最多还可出' . max(0, $maxOut) . '（最小单位），如有调整请先在方案中修改数量'];
                }
                $planItemUsed[$planItem->item_id] = $usedNow + $quantity;

                $salePrice = floatval($planItem->sale_price);
                $amount = bcmul($quantity, $salePrice, 2);
                $totalAmount = bcadd($totalAmount, $amount, 2);
                // 消耗口径（额度扣减用）：按实付分摊单价，NULL 回退货值价
                $consumeUnit = $planItem->consume_unit_price !== null ? floatval($planItem->consume_unit_price) : $salePrice;
                $totalConsume = bcadd($totalConsume, bcmul($quantity, $consumeUnit, 2), 2);
                $processed[] = [
                    'plan_item' => $planItem,
                    'unit_type' => $unitType,
                    'pack_qty' => $packQty,
                    'original_quantity' => $originalQuantity,
                    'quantity' => $quantity,
                ];
                continue;
            }

            if ($planItemId > 0) {
                return ['success' => false, 'msg' => '方案明细不存在或不属于该方案'];
            }
            // 方案外货品（沿用原备货口径）：按商品档案快照价出货，无数量上限，仅受方案剩余可出金额限制
            $productId = intval($inputItem['product_id'] ?? ($inputItem['productId'] ?? 0));
            $product = $productId > 0 ? BizProduct::find($productId) : null;
            if (!$product) {
                return ['success' => false, 'msg' => '货品不存在，无法出货'];
            }
            $unitType = strval($inputItem['unit_type'] ?? ($inputItem['unitType'] ?? '1')) === '2' ? '2' : '1';
            $packQty = max(1, intval($product->pack_qty ?? 0));
            $quantity = $unitType === '1' ? intval(round($originalQuantity * $packQty)) : intval(round($originalQuantity));
            if ($quantity <= 0) {
                return ['success' => false, 'msg' => '货品[' . $product->product_name . ']换算后出货数量为0，请检查录入数量'];
            }
            // 副单位价口径基准：sale_price_spec 为空时按主单位价/pack_qty 兜底折算
            $salePrice = floatval($product->sale_price_spec) > 0
                ? floatval($product->sale_price_spec)
                : round(floatval($product->sale_price) / $packQty, 2);
            $amount = bcmul($quantity, $salePrice, 2);
            $totalAmount = bcadd($totalAmount, $amount, 2);
            // 方案外货品无实付来源，消耗口径按货值全价
            $totalConsume = bcadd($totalConsume, $amount, 2);
            $processed[] = [
                'plan_item' => (object)[
                    'item_id' => null,
                    'product_id' => $product->product_id,
                    'product_name' => $product->product_name,
                    'supplier_id' => $product->supplier_id,
                    'supplier_name' => $product->supplier_name,
                    'spec' => $product->spec,
                    'sale_price' => $salePrice,
                ],
                'unit_type' => $unitType,
                'pack_qty' => $packQty,
                'original_quantity' => $originalQuantity,
                'quantity' => $quantity,
            ];
        }

        if (empty($processed)) {
            return ['success' => false, 'msg' => '出货数量不能为0'];
        }

        // 总额硬上限（消耗口径）：本次出货扣减额度 ≤ 方案剩余可出额度（剩余金额-在途消耗），超额一律拦截
        $availableAmount = floatval($plan->remaining_amount) - $inFlightAmount;
        if (bccomp($totalConsume, $availableAmount, 2) > 0) {
            return ['success' => false, 'msg' => '本次出货扣减额度' . $totalConsume . '超出方案剩余可出额度' . round($availableAmount, 2) . '（按实付分摊单价扣减），请调整出货数量'];
        }

        return ['success' => true, 'processed' => $processed, 'plan_items' => $planItemsMap];
    }
}
