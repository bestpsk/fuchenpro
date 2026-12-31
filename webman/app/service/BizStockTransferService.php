<?php

namespace app\service;

use app\model\BizStockTransfer;
use app\model\BizStockTransferItem;
use app\model\BizInventory;
use app\model\BizProduct;
use support\Db;

/**
 * 调拨服务层，处理调拨单的增删改查和确认，确认时自动扣减源仓库库存并增加目标仓库库存
 */
class BizStockTransferService
{
    // 按条件分页查询调拨单列表
    // 注意：调拨单(biz_stock_transfer)没有 enterprise_id 字段，无法直接通过 DataScopeService 进行企业数据权限过滤。
    // 但仓库权限已限制了用户只能看到授权仓库的调拨单，因此暂不需要添加数据权限过滤。
    public function selectTransferList($params = [])
    {
        $query = BizStockTransfer::query();
        if (!empty($params['transfer_no'])) {
            $query->where('transfer_no', 'like', '%' . $params['transfer_no'] . '%');
        }
        if (!empty($params['from_warehouse_id'])) {
            $query->where('from_warehouse_id', $params['from_warehouse_id']);
        }
        if (!empty($params['to_warehouse_id'])) {
            $query->where('to_warehouse_id', $params['to_warehouse_id']);
        }
        if (!empty($params['warehouse_id'])) {
            $query->where(function ($q) use ($params) {
                $q->where('from_warehouse_id', $params['warehouse_id'])
                  ->orWhere('to_warehouse_id', $params['warehouse_id']);
            });
        }
        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }
        // 仓库权限过滤：非管理员只能查看授权仓库相关的调拨单（源或目标任一在授权内即可见）
        $authorizedWhIds = BizWarehouseService::getAuthorizedWarehouseIds($params['login_user'] ?? null);
        if ($authorizedWhIds !== null) {
            $query->where(function ($q) use ($authorizedWhIds) {
                $q->whereIn('from_warehouse_id', $authorizedWhIds)
                  ->orWhereIn('to_warehouse_id', $authorizedWhIds);
            });
        }
        $pageNum = intval($params['page_num'] ?? 1);
        $pageSize = intval($params['page_size'] ?? 10);
        $list = $query->orderBy('transfer_id', 'desc')
            ->paginate($pageSize, ['*'], 'page', $pageNum);
        return $list;
    }

    // 根据ID查询调拨单详情，含明细列表
    public function selectTransferById($transferId, $params = [])
    {
        $transfer = BizStockTransfer::find($transferId);
        if ($transfer) {
            // 越权防护：非管理员只能查看授权仓库相关的单据
            $authorizedWhIds = BizWarehouseService::getAuthorizedWarehouseIds($params['login_user'] ?? null);
            if ($authorizedWhIds !== null
                && !in_array($transfer->from_warehouse_id, $authorizedWhIds)
                && !in_array($transfer->to_warehouse_id, $authorizedWhIds)) {
                return null;
            }
            $items = BizStockTransferItem::where('transfer_id', $transferId)->get()->toArray();
            $transfer->items = array_map(function ($item) {
                return [
                    'itemId' => $item['item_id'] ?? null,
                    'transferId' => $item['transfer_id'],
                    'productId' => $item['product_id'],
                    'productName' => $item['product_name'],
                    'spec' => $item['spec'],
                    'unit' => $item['unit'],
                    'packQty' => $item['pack_qty'] ?? 1,
                    'unitType' => $item['unit_type'] ?? '1',
                    'originalQuantity' => $item['original_quantity'] ?? $item['quantity'],
                    'quantity' => $item['quantity'],
                    'remark' => $item['remark'],
                ];
            }, $items);
        }
        return $transfer;
    }

    // 生成调拨单编号：DB + 日期 + 3位序号（Redis incr + 数据库兜底）
    public function generateTransferNo()
    {
        return BizWmsHelper::generateDocNo(
            'DB' . date('Ymd'),
            'transfer_no:' . date('Ymd'),
            BizStockTransfer::class,
            'transfer_no'
        );
    }

    // 新增调拨单，生成调拨编号并创建明细
    public function addTransfer($data)
    {
        if (!empty($data['from_warehouse_id']) && !empty($data['to_warehouse_id'])
            && $data['from_warehouse_id'] == $data['to_warehouse_id']) {
            return ['success' => false, 'msg' => '源仓库和目标仓库不能相同'];
        }
        $items = $data['items'] ?? [];
        unset($data['items']);
        // 服务端管理字段防注入：状态固定待确认，单号/时间服务端生成
        unset($data['status'], $data['transfer_no'], $data['create_time']);
        $data['transfer_no'] = $this->generateTransferNo();
        $data['create_time'] = date('Y-m-d H:i:s');
        $data['status'] = '0';
        $totalQuantity = 0;
        foreach ($items as &$item) {
            unset($item['item_id']);
            BizWmsHelper::convertUnitQuantity($item);
            $totalQuantity += intval($item['quantity'] ?? 0);
        }
        unset($item);
        $data['total_quantity'] = $totalQuantity;
        $transfer = Db::transaction(function () use ($data, $items) {
            $transfer = BizStockTransfer::create($data);
            foreach ($items as $item) {
                $item['transfer_id'] = $transfer->transfer_id;
                BizStockTransferItem::create($item);
            }
            return $transfer;
        });
        return ['success' => true, 'data' => $transfer];
    }

    // 更新调拨单信息
    public function updateTransfer($data)
    {
        $transferId = $data['transfer_id'] ?? 0;
        if (!empty($data['from_warehouse_id']) && !empty($data['to_warehouse_id'])
            && $data['from_warehouse_id'] == $data['to_warehouse_id']) {
            return false;
        }
        $items = $data['items'] ?? [];
        unset($data['items']);
        $data['update_time'] = date('Y-m-d H:i:s');
        $totalQuantity = 0;
        foreach ($items as &$item) {
            unset($item['item_id']);
            BizWmsHelper::convertUnitQuantity($item);
            $totalQuantity += intval($item['quantity'] ?? 0);
        }
        unset($item);
        $data['total_quantity'] = $totalQuantity;
        // 按 fillable 过滤，移除 login_user 等非数据库字段，避免触发 SQL 错误
        $fillable = (new BizStockTransfer())->getFillable();
        $filteredData = array_intersect_key($data, array_flip($fillable));
        // 服务端管理字段防注入：状态只能由确认/取消流转，单号与创建时间不可改
        unset($filteredData['status'], $filteredData['transfer_no'], $filteredData['create_time']);
        return Db::transaction(function () use ($transferId, $filteredData, $items, $data) {
            // 行锁重读并校验状态（事务内加锁，防止并发编辑/确认交错）
            $transfer = BizStockTransfer::where('transfer_id', $transferId)->lockForUpdate()->first();
            if (!$transfer || $transfer->status !== '0') {
                return false;
            }
            // 仓库权限校验：非管理员只能修改授权仓库相关的调拨单（源与目标仓库都须授权）
            $authorizedWhIds = BizWarehouseService::getAuthorizedWarehouseIds($data['login_user'] ?? null);
            $fromId = $filteredData['from_warehouse_id'] ?? $transfer->from_warehouse_id;
            $toId = $filteredData['to_warehouse_id'] ?? $transfer->to_warehouse_id;
            if ($authorizedWhIds !== null && (!in_array($fromId, $authorizedWhIds) || !in_array($toId, $authorizedWhIds))) {
                throw new \Exception('您没有该仓库的操作权限，无法修改调拨单');
            }
            BizStockTransfer::where('transfer_id', $transferId)->update($filteredData);
            BizStockTransferItem::where('transfer_id', $transferId)->delete();
            foreach ($items as $item) {
                $item['transfer_id'] = $transferId;
                BizStockTransferItem::create($item);
            }
            return true;
        });
    }

    // 批量删除调拨单，只能删除待确认状态的
    public function deleteTransferByIds($transferIds, $params = [])
    {
        try {
            return Db::transaction(function () use ($transferIds, $params) {
                // 行锁重读并校验状态（事务内加锁，防止与并发确认交错）
                $transfers = BizStockTransfer::whereIn('transfer_id', $transferIds)->lockForUpdate()->get();
                $authorizedWhIds = BizWarehouseService::getAuthorizedWarehouseIds($params['login_user'] ?? null);
                foreach ($transfers as $transfer) {
                    if ($transfer->status !== '0') {
                        throw new \Exception('已确认的调拨单不可删除');
                    }
                    if ($authorizedWhIds !== null
                        && (!in_array($transfer->from_warehouse_id, $authorizedWhIds) || !in_array($transfer->to_warehouse_id, $authorizedWhIds))) {
                        throw new \Exception('您没有该仓库的操作权限，无法删除调拨单');
                    }
                }
                BizStockTransferItem::whereIn('transfer_id', $transferIds)->delete();
                return BizStockTransfer::whereIn('transfer_id', $transferIds)->delete();
            });
        } catch (\Throwable $e) {
            return ['success' => false, 'msg' => $e->getMessage()];
        }
    }

    // 确认调拨，扣减源仓库库存并增加目标仓库库存
    public function confirmTransfer($transferId, $params = [])
    {
        try {
            return Db::transaction(function () use ($transferId, $params) {
                // 锁定重读并校验状态（事务内加锁，防止并发双确认导致库存双转移）
                $transfer = BizStockTransfer::where('transfer_id', $transferId)->lockForUpdate()->first();
                if (!$transfer) {
                    throw new \Exception('调拨单不存在');
                }
                if ($transfer->status !== '0') {
                    throw new \Exception('调拨单已确认，请勿重复操作');
                }
                $items = BizStockTransferItem::where('transfer_id', $transferId)->get();
                if ($items->isEmpty()) {
                    throw new \Exception('调拨单明细为空');
                }
                $fromWarehouseId = $transfer->from_warehouse_id;
                $toWarehouseId = $transfer->to_warehouse_id;
                // 仓库权限校验：非管理员只能确认授权仓库相关的调拨单（源与目标仓库都须授权）
                $authorizedWhIds = BizWarehouseService::getAuthorizedWarehouseIds($params['login_user'] ?? null);
                if ($authorizedWhIds !== null && (!in_array($fromWarehouseId, $authorizedWhIds) || !in_array($toWarehouseId, $authorizedWhIds))) {
                    throw new \Exception('您没有该仓库的操作权限，无法确认调拨');
                }
                foreach ($items as $item) {
                    $productId = $item->product_id;
                    $quantity = intval($item->quantity);

                    // 查找源仓库库存并校验
                    $fromInventory = BizInventory::where('product_id', $productId)
                        ->where('warehouse_id', $fromWarehouseId)
                        ->lockForUpdate()
                        ->first();
                    if (!$fromInventory || $fromInventory->quantity < $quantity) {
                        $product = BizProduct::find($productId);
                        $productName = $product ? $product->product_name : $productId;
                        $currentQty = $fromInventory ? $fromInventory->quantity : 0;
                        throw new \Exception("货品【{$productName}】源仓库库存不足，当前库存：{$currentQty}，需调拨数量：{$quantity}");
                    }

                    // 源仓库扣减
                    BizInventory::where('product_id', $productId)
                        ->where('warehouse_id', $fromWarehouseId)
                        ->decrement('quantity', $quantity, [
                            'update_time' => date('Y-m-d H:i:s'),
                        ]);

                    // 按FIFO原则扣减源仓库批次库存（与出库逻辑一致）
                    $batches = \app\model\BizStockInItem::where('product_id', $productId)
                        ->where('warehouse_id', $fromWarehouseId)
                        ->whereRaw('quantity > shipped_quantity')
                        ->orderBy('expiry_date', 'asc')
                        ->orderBy('item_id', 'asc')
                        ->lockForUpdate()
                        ->get();
                    $remainingToShip = $quantity;
                    foreach ($batches as $batch) {
                        if ($remainingToShip <= 0) break;
                        $batchRemaining = $batch->quantity - $batch->shipped_quantity;
                        $shipFromBatch = min($batchRemaining, $remainingToShip);
                        $batch->shipped_quantity += $shipFromBatch;
                        $batch->save();
                        $remainingToShip -= $shipFromBatch;
                    }
                    if ($remainingToShip > 0) {
                        \support\Log::warning("调拨批次库存不足，产品ID:{$productId}，源仓库ID:{$fromWarehouseId}，缺口:{$remainingToShip}");
                    }

                    // 目标仓库增加：查找或创建库存记录
                    $toInventory = BizInventory::where('product_id', $productId)
                        ->where('warehouse_id', $toWarehouseId)
                        ->first();
                    if (!$toInventory) {
                        $product = BizProduct::find($productId);
                        BizInventory::create([
                            'product_id' => $productId,
                            'warehouse_id' => $toWarehouseId,
                            'quantity' => 0,
                            'warn_qty' => $product ? ($product->warn_qty ?? 0) : 0,
                            'create_time' => date('Y-m-d H:i:s'),
                        ]);
                    }
                    BizInventory::where('product_id', $productId)
                        ->where('warehouse_id', $toWarehouseId)
                        ->increment('quantity', $quantity, [
                            'last_stock_in_time' => date('Y-m-d H:i:s'),
                            'update_time' => date('Y-m-d H:i:s'),
                        ]);

                    // 更新源仓库和目标仓库的最早有效期
                    BizWmsHelper::updateEarliestExpiry($productId, $fromWarehouseId);
                    BizWmsHelper::updateEarliestExpiry($productId, $toWarehouseId);
                }

                // 更新调拨单状态为已确认
                BizStockTransfer::where('transfer_id', $transferId)->update([
                    'status' => '1',
                    'update_time' => date('Y-m-d H:i:s'),
                ]);
                return ['success' => true, 'msg' => '调拨确认成功'];
            });
        } catch (\Throwable $e) {
            return ['success' => false, 'msg' => $e->getMessage()];
        }
    }

    // 取消确认调拨，回退库存
    public function cancelConfirmTransfer($transferId, $params = [])
    {
        try {
            return Db::transaction(function () use ($transferId, $params) {
                // 锁定重读并校验状态（事务内加锁，防止并发双取消导致库存双回退）
                $transfer = BizStockTransfer::where('transfer_id', $transferId)->lockForUpdate()->first();
                if (!$transfer) {
                    throw new \Exception('调拨单不存在');
                }
                if ($transfer->status !== '1') {
                    throw new \Exception('调拨单未确认，无需取消');
                }
                $items = BizStockTransferItem::where('transfer_id', $transferId)->get();
                $fromWarehouseId = $transfer->from_warehouse_id;
                $toWarehouseId = $transfer->to_warehouse_id;
                // 仓库权限校验：非管理员只能取消确认授权仓库相关的调拨单（源与目标仓库都须授权）
                $authorizedWhIds = BizWarehouseService::getAuthorizedWarehouseIds($params['login_user'] ?? null);
                if ($authorizedWhIds !== null && (!in_array($fromWarehouseId, $authorizedWhIds) || !in_array($toWarehouseId, $authorizedWhIds))) {
                    throw new \Exception('您没有该仓库的操作权限，无法取消确认');
                }
                foreach ($items as $item) {
                    $productId = $item->product_id;
                    $quantity = intval($item->quantity);

                    // 目标仓库扣减
                    $toInventory = BizInventory::where('product_id', $productId)
                        ->where('warehouse_id', $toWarehouseId)
                        ->lockForUpdate()
                        ->first();
                    if (!$toInventory || $toInventory->quantity < $quantity) {
                        $product = BizProduct::find($productId);
                        $productName = $product ? $product->product_name : $productId;
                        $currentQty = $toInventory ? $toInventory->quantity : 0;
                        throw new \Exception("货品【{$productName}】目标仓库库存不足，当前库存：{$currentQty}，需回退数量：{$quantity}");
                    }
                    BizInventory::where('product_id', $productId)
                        ->where('warehouse_id', $toWarehouseId)
                        ->decrement('quantity', $quantity, [
                            'update_time' => date('Y-m-d H:i:s'),
                        ]);

                    // 源仓库增加
                    $fromInventory = BizInventory::where('product_id', $productId)
                        ->where('warehouse_id', $fromWarehouseId)
                        ->first();
                    if (!$fromInventory) {
                        $product = BizProduct::find($productId);
                        BizInventory::create([
                            'product_id' => $productId,
                            'warehouse_id' => $fromWarehouseId,
                            'quantity' => 0,
                            'warn_qty' => $product ? ($product->warn_qty ?? 0) : 0,
                            'create_time' => date('Y-m-d H:i:s'),
                        ]);
                    }
                    BizInventory::where('product_id', $productId)
                        ->where('warehouse_id', $fromWarehouseId)
                        ->increment('quantity', $quantity, [
                            'update_time' => date('Y-m-d H:i:s'),
                        ]);

                    // 按LIFO原则回退源仓库批次shipped_quantity（与取消出库逻辑一致）
                    $batches = \app\model\BizStockInItem::where('product_id', $productId)
                        ->where('warehouse_id', $fromWarehouseId)
                        ->whereRaw('shipped_quantity > 0')
                        ->orderBy('expiry_date', 'desc')
                        ->orderBy('item_id', 'desc')
                        ->lockForUpdate()
                        ->get();
                    $remainingToRestore = $quantity;
                    foreach ($batches as $batch) {
                        if ($remainingToRestore <= 0) break;
                        $canRestore = min($batch->shipped_quantity, $remainingToRestore);
                        $batch->shipped_quantity -= $canRestore;
                        $batch->save();
                        $remainingToRestore -= $canRestore;
                    }

                    // 更新源仓库和目标仓库的最早有效期
                    BizWmsHelper::updateEarliestExpiry($productId, $fromWarehouseId);
                    BizWmsHelper::updateEarliestExpiry($productId, $toWarehouseId);
                }

                // 更新调拨单状态为待确认
                BizStockTransfer::where('transfer_id', $transferId)->update([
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
