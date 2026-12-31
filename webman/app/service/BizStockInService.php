<?php

namespace app\service;

use app\model\BizStockIn;
use app\model\BizStockInItem;
use app\model\BizInventory;
use app\model\BizProduct;
use app\model\SysUser;
use app\service\DataScopeService;
use support\Db;

/**
 * 入库服务层，处理入库单的增删改查和确认，确认时自动累加库存
 */
class BizStockInService
{
    // 按条件分页查询入库单列表
    public function selectStockInList($params = [])
    {
        $query = BizStockIn::query();
        if (!empty($params['stock_in_no'])) {
            $query->where('stock_in_no', 'like', '%' . $params['stock_in_no'] . '%');
        }
        if (isset($params['stock_in_type']) && $params['stock_in_type'] !== '') {
            $query->where('stock_in_type', $params['stock_in_type']);
        }
        if (!empty($params['supplier_id'])) {
            // 供货商只存于明细表 biz_stock_in_item（主表无 supplier_id 列），按明细子查询过滤
            $query->whereIn('stock_in_id', function ($sub) use ($params) {
                $sub->select('stock_in_id')->from('biz_stock_in_item')->where('supplier_id', $params['supplier_id']);
            });
        }
        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }
        if (!empty($params['stock_in_date_start'])) {
            $query->where('stock_in_date', '>=', $params['stock_in_date_start']);
        }
        if (!empty($params['stock_in_date_end'])) {
            $query->where('stock_in_date', '<=', $params['stock_in_date_end']);
        }
        if (!empty($params['warehouse_id'])) {
            $query->where('warehouse_id', $params['warehouse_id']);
        }
        // 进销存数据属于公共数据，不受数据权限约束
        // if (!empty($params['login_user']) && !$params['login_user']->isAdmin()) {
        //     $visibleUserIds = DataScopeService::getVisibleUserIds($params['login_user']);
        //     $query->whereIn('operator_id', $visibleUserIds);
        // }
        // 仓库权限过滤：非管理员只能查看授权仓库的数据
        $authorizedWhIds = BizWarehouseService::getAuthorizedWarehouseIds($params['login_user'] ?? null);
        if ($authorizedWhIds !== null) {
            $query->whereIn('warehouse_id', $authorizedWhIds);
        }
        $pageNum = intval($params['page_num'] ?? 1);
        $pageSize = intval($params['page_size'] ?? 10);
        $list = $query->orderBy('stock_in_id', 'desc')
            ->paginate($pageSize, ['*', Db::raw('(SELECT MIN(expiry_date) FROM biz_stock_in_item WHERE biz_stock_in_item.stock_in_id = biz_stock_in.stock_in_id) as earliest_expiry')], 'page', $pageNum);
        
        $stockInIds = $list->pluck('stock_in_id')->toArray();
        $firstItemsMap = BizStockInItem::whereIn('stock_in_id', $stockInIds)
            ->orderBy('item_id', 'asc')
            ->get()
            ->groupBy('stock_in_id');
        foreach ($list->items() as $stockIn) {
            $items = $firstItemsMap->get($stockIn->stock_in_id);
            if ($items && $items->isNotEmpty()) {
                $firstItem = $items->first();
                $stockIn->display_pack_qty = $firstItem->pack_qty ?? 1;
                $stockIn->display_unit = $firstItem->unit;
                $stockIn->display_spec = $firstItem->spec;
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

    // 根据ID查询入库单详情，含明细列表

    public function selectStockInById($stockInId, $params = [])
    {
        $stockIn = BizStockIn::find($stockInId);
        if ($stockIn) {
            // 越权防护：非管理员只能查看授权仓库的单据
            $authorizedWhIds = BizWarehouseService::getAuthorizedWarehouseIds($params['login_user'] ?? null);
            if ($authorizedWhIds !== null && !in_array($stockIn->warehouse_id, $authorizedWhIds)) {
                return null;
            }
            $items = BizStockInItem::where('stock_in_id', $stockInId)->get()->toArray();
            $stockIn->items = array_map(function ($item) {
                return [
                    'itemId' => $item['item_id'] ?? null,
                    'productId' => $item['product_id'],
                    'productName' => $item['product_name'],
                    'supplierId' => $item['supplier_id'],
                    'supplierName' => $item['supplier_name'],
                    'spec' => $item['spec'],
                    'unit' => $item['unit'],
                    'unitType' => $item['unit_type'] ?? '1',
                    'packQty' => $item['pack_qty'] ?? 1,
                    'originalQuantity' => $item['original_quantity'] ?? $item['quantity'],
                    'quantity' => $item['quantity'],
                    // purchase_price 存储为拆价，回传保持拆价（前端回填按 ×packQty 自行反算主单位价）
                    'purchasePrice' => floatval($item['purchase_price']),
                    // _mainPrice 字段语义为主单位(整)价，下发前 ×packQty（pack_qty 兜底 ≥1）
                    '_mainPrice' => floatval(bcmul(
                        (string)floatval($item['purchase_price']),
                        (string)max(1, intval($item['pack_qty'] ?? 0)),
                        2
                    )),
                    'amount' => $item['amount'],
                    'productionDate' => $item['production_date'],
                    'expiryDate' => $item['expiry_date'],
                    'remark' => $item['remark'],
                ];
            }, $items);

            $warehouseName = '';
            if (!empty($stockIn->warehouse_id)) {
                $warehouse = \app\model\BizWarehouse::find($stockIn->warehouse_id);
                $warehouseName = $warehouse ? $warehouse->warehouse_name : '';
            }
            $stockIn->warehouseName = $warehouseName;
        }

        return $stockIn;
    }

    public function generateStockInNo()
    {
        return BizWmsHelper::generateDocNo(
            'RK' . date('Ymd'),
            'stock_in_no:' . date('Ymd'),
            BizStockIn::class,
            'stock_in_no'
        );
    }

    // 新增入库单，生成入库编号并创建明细

    public function insertStockIn($data)
    {
        $items = $data['items'] ?? [];
        unset($data['items']);
        // 服务端管理字段防注入：状态固定待确认，单号/时间服务端生成
        unset($data['status'], $data['stock_in_no'], $data['create_time']);
        $data['stock_in_no'] = $this->generateStockInNo();
        $data['create_time'] = date('Y-m-d H:i:s');
        $data['status'] = '0';
        $totalQuantity = 0;
        $totalAmount = 0;
        foreach ($items as &$item) {
            // 明细服务端管理字段防注入：批次已出数量只能由出库/调拨/盘点流转
            unset($item['shipped_quantity'], $item['item_id']);
            BizWmsHelper::convertUnitQuantity($item, 'purchase_price');
            $item['amount'] = bcmul($item['quantity'] ?? 0, $item['purchase_price'] ?? 0, 2);
            $totalQuantity += intval($item['quantity'] ?? 0);
            $totalAmount = bcadd($totalAmount, $item['amount'], 2);
        }
        unset($item);
        $data['total_quantity'] = $totalQuantity;
        $data['total_amount'] = $totalAmount;
        $stockIn = Db::transaction(function () use ($data, $items) {
            $stockIn = BizStockIn::create($data);
            foreach ($items as $item) {
                $item['stock_in_id'] = $stockIn->stock_in_id;
                $item['warehouse_id'] = $data['warehouse_id'] ?? null;
                BizStockInItem::create($item);
            }
            return $stockIn;
        });
        return $stockIn;
    }

    // 更新入库单信息

    public function updateStockIn($data)
    {
        $stockInId = $data['stock_in_id'] ?? 0;
        $items = $data['items'] ?? [];
        unset($data['items']);
        $data['update_time'] = date('Y-m-d H:i:s');
        $totalQuantity = 0;
        $totalAmount = 0;
        foreach ($items as &$item) {
            // 明细服务端管理字段防注入
            unset($item['shipped_quantity'], $item['item_id']);
            BizWmsHelper::convertUnitQuantity($item, 'purchase_price');
            $item['amount'] = bcmul($item['quantity'] ?? 0, $item['purchase_price'] ?? 0, 2);
            $totalQuantity += intval($item['quantity'] ?? 0);
            $totalAmount = bcadd($totalAmount, $item['amount'], 2);
        }
        unset($item);
        $data['total_quantity'] = $totalQuantity;
        $data['total_amount'] = $totalAmount;
        // 按 fillable 过滤，移除 login_user 等非数据库字段，避免触发 SQL 错误
        $fillable = (new BizStockIn())->getFillable();
        $filteredData = array_intersect_key($data, array_flip($fillable));
        // 服务端管理字段防注入：状态只能由确认/取消流转，单号与创建时间不可改
        unset($filteredData['status'], $filteredData['stock_in_no'], $filteredData['create_time']);
        return Db::transaction(function () use ($stockInId, $filteredData, $items, $data) {
            // 行锁重读并校验状态（事务内加锁，防止并发编辑/确认交错）
            $stockIn = BizStockIn::where('stock_in_id', $stockInId)->lockForUpdate()->first();
            if (!$stockIn || $stockIn->status !== '0') {
                return false;
            }
            // 仓库权限校验：非管理员只能修改授权仓库的单据
            $authorizedWhIds = BizWarehouseService::getAuthorizedWarehouseIds($data['login_user'] ?? null);
            if ($authorizedWhIds !== null && !in_array($stockIn->warehouse_id, $authorizedWhIds)) {
                throw new \Exception('您没有该仓库的操作权限，无法修改入库单');
            }
            BizStockIn::where('stock_in_id', $stockInId)->update($filteredData);
            BizStockInItem::where('stock_in_id', $stockInId)->delete();
            foreach ($items as $item) {
                $item['stock_in_id'] = $stockInId;
                $item['warehouse_id'] = $filteredData['warehouse_id'] ?? $stockIn->warehouse_id;
                BizStockInItem::create($item);
            }
            return true;
        });
    }

    // 批量删除入库单

    public function deleteStockInByIds($stockInIds, $params = [])
    {
        try {
            return Db::transaction(function () use ($stockInIds, $params) {
                // 行锁重读并校验状态（事务内加锁，防止与并发确认交错）
                $stockIns = BizStockIn::whereIn('stock_in_id', $stockInIds)->lockForUpdate()->get();
                $authorizedWhIds = BizWarehouseService::getAuthorizedWarehouseIds($params['login_user'] ?? null);
                foreach ($stockIns as $stockIn) {
                    if ($stockIn->status !== '0') {
                        throw new \Exception('已确认的入库单不可删除');
                    }
                    if ($authorizedWhIds !== null && !in_array($stockIn->warehouse_id, $authorizedWhIds)) {
                        throw new \Exception('您没有该仓库的操作权限，无法删除入库单');
                    }
                }
                BizStockInItem::whereIn('stock_in_id', $stockInIds)->delete();
                return BizStockIn::whereIn('stock_in_id', $stockInIds)->delete();
            });
        } catch (\Throwable $e) {
            return ['success' => false, 'msg' => $e->getMessage()];
        }
    }

    public function confirmStockIn($stockInId, $params = [])
    {
        try {
            return Db::transaction(function () use ($stockInId, $params) {
                // 锁定重读并校验状态（事务内加锁，防止并发双确认导致库存双累加）
                $stockIn = BizStockIn::where('stock_in_id', $stockInId)->lockForUpdate()->first();
                if (!$stockIn) {
                    throw new \Exception('入库单不存在');
                }
                if ($stockIn->status !== '0') {
                    throw new \Exception('入库单已确认，请勿重复操作');
                }
                $warehouseId = $stockIn->warehouse_id;
                if (empty($warehouseId)) {
                    throw new \Exception('入库单未指定仓库');
                }
                // 仓库权限校验：非管理员只能确认授权仓库的单据
                $authorizedWhIds = BizWarehouseService::getAuthorizedWarehouseIds($params['login_user'] ?? null);
                if ($authorizedWhIds !== null && !in_array($warehouseId, $authorizedWhIds)) {
                    throw new \Exception('您没有该仓库的操作权限，无法确认入库');
                }
                $items = BizStockInItem::where('stock_in_id', $stockInId)->get();
                if ($items->isEmpty()) {
                    throw new \Exception('入库单明细为空');
                }
                foreach ($items as $item) {
                    // 自动计算有效期：如果 expiry_date 为空但有 production_date 和 shelf_life_days
                    if (empty($item->expiry_date) && !empty($item->production_date)) {
                        $product = BizProduct::find($item->product_id);
                        if ($product && !empty($product->shelf_life_days)) {
                            $item->expiry_date = date('Y-m-d', strtotime($item->production_date . " +{$product->shelf_life_days} days"));
                            $item->save();
                        }
                    }

                    $actualQty = intval($item->quantity);
                    $inventory = BizInventory::where('product_id', $item->product_id)->where('warehouse_id', $warehouseId)->lockForUpdate()->first();
                    if (!$inventory) {
                        $product = BizProduct::find($item->product_id);
                        $inventory = BizInventory::create([
                            'product_id' => $item->product_id,
                            'warehouse_id' => $warehouseId,
                            'quantity' => 0,
                            'warn_qty' => $product ? ($product->warn_qty ?? 0) : 0,
                            'create_time' => date('Y-m-d H:i:s'),
                        ]);
                    }
                    $inventory->quantity = intval($inventory->quantity) + $actualQty;
                    $inventory->last_stock_in_time = date('Y-m-d H:i:s');
                    $inventory->update_time = date('Y-m-d H:i:s');
                    $inventory->save();

                    // 更新最早有效期（无有效期批次时清空，避免残留旧值）
                    BizWmsHelper::updateEarliestExpiry($item->product_id, $warehouseId);
                }
                BizStockIn::where('stock_in_id', $stockInId)->update([
                    'status' => '1',
                    'update_time' => date('Y-m-d H:i:s'),
                ]);
                return ['success' => true, 'msg' => '入库确认成功'];
            });
        } catch (\Throwable $e) {
            return ['success' => false, 'msg' => $e->getMessage()];
        }
    }

    public function cancelConfirmStockIn($stockInId, $params = [])
    {
        try {
            return Db::transaction(function () use ($stockInId, $params) {
                // 锁定重读并校验状态（事务内加锁，防止并发双取消导致库存双回退）
                $stockIn = BizStockIn::where('stock_in_id', $stockInId)->lockForUpdate()->first();
                if (!$stockIn) {
                    throw new \Exception('入库单不存在');
                }
                if ($stockIn->status !== '1') {
                    throw new \Exception('入库单未确认，无需取消');
                }
                $warehouseId = $stockIn->warehouse_id;
                if (empty($warehouseId)) {
                    throw new \Exception('入库单未指定仓库');
                }
                // 仓库权限校验：非管理员只能取消确认授权仓库的单据
                $authorizedWhIds = BizWarehouseService::getAuthorizedWarehouseIds($params['login_user'] ?? null);
                if ($authorizedWhIds !== null && !in_array($warehouseId, $authorizedWhIds)) {
                    throw new \Exception('您没有该仓库的操作权限，无法取消确认');
                }
                $items = BizStockInItem::where('stock_in_id', $stockInId)->get();
                foreach ($items as $item) {
                    $actualQty = intval($item->quantity);
                    // 校验该入库批次是否已被出库消耗，避免取消后导致 shipped_quantity 残留与实际库存不符
                    if (intval($item->shipped_quantity) > 0) {
                        $product = BizProduct::find($item->product_id);
                        $productName = $product ? $product->product_name : $item->product_id;
                        throw new \Exception("货品【{$productName}】已出库 {$item->shipped_quantity} 件，无法取消入库确认");
                    }
                    $inventory = BizInventory::where('product_id', $item->product_id)->where('warehouse_id', $warehouseId)->lockForUpdate()->first();
                    if (!$inventory || $inventory->quantity < $actualQty) {
                        $product = BizProduct::find($item->product_id);
                        $productName = $product ? $product->product_name : $item->product_id;
                        $currentQty = $inventory ? $inventory->quantity : 0;
                        throw new \Exception("货品【{$productName}】库存不足，当前库存：{$currentQty}，需回退数量：{$actualQty}");
                    }
                    BizInventory::where('product_id', $item->product_id)->where('warehouse_id', $warehouseId)->decrement('quantity', $actualQty, [
                        'last_stock_in_time' => date('Y-m-d H:i:s'),
                        'update_time' => date('Y-m-d H:i:s'),
                    ]);
                    // 取消入库后重算最早有效期（避免残留本次批次的旧值）
                    BizWmsHelper::updateEarliestExpiry($item->product_id, $warehouseId);
                }
                BizStockIn::where('stock_in_id', $stockInId)->update([
                    'status' => '0',
                    'update_time' => date('Y-m-d H:i:s'),
                ]);
                return ['success' => true, 'msg' => '已取消确认'];
            });
        } catch (\Throwable $e) {
            return ['success' => false, 'msg' => $e->getMessage()];
        }
    }
}
