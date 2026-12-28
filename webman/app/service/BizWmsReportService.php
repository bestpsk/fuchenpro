<?php

namespace app\service;

use app\model\BizStockIn;
use app\model\BizStockInItem;
use app\model\BizStockOut;
use app\model\BizStockOutItem;
use app\model\BizStockCheck;
use app\model\BizStockCheckItem;
use app\model\BizInventory;
use app\model\BizProduct;
use app\service\DataScopeService;
use support\Db;

/**
 * 仓储报表服务层，提供入库汇总、出库汇总、库存收发存和产品流水明细等报表查询
 */
class BizWmsReportService
{
    public function stockInSummary($params = [])
    {
        $query = BizStockInItem::query()
            ->join('biz_stock_in', 'biz_stock_in_item.stock_in_id', '=', 'biz_stock_in.stock_in_id')
            ->join('biz_product', 'biz_stock_in_item.product_id', '=', 'biz_product.product_id')
            ->where('biz_stock_in.status', '1');
        if (!empty($params['stock_in_date_start'])) {
            $query->where('biz_stock_in.stock_in_date', '>=', $params['stock_in_date_start']);
        }
        if (!empty($params['stock_in_date_end'])) {
            $query->where('biz_stock_in.stock_in_date', '<=', $params['stock_in_date_end']);
        }
        if (!empty($params['supplier_id'])) {
            $query->where('biz_stock_in.supplier_id', $params['supplier_id']);
        }
        if (isset($params['category']) && $params['category'] !== '') {
            $query->where('biz_product.category', $params['category']);
        }
        if (!empty($params['warehouse_id'])) {
            $query->where('biz_stock_in.warehouse_id', $params['warehouse_id']);
        }
        // 进销存数据属于公共数据，不受数据权限约束
        // if (!empty($params['login_user']) && !$params['login_user']->isAdmin()) {
        //     $visibleUserIds = DataScopeService::getVisibleUserIds($params['login_user']);
        //     $query->where(function ($q) use ($visibleUserIds) {
        //         $q->whereIn('biz_stock_in.operator_id', $visibleUserIds)
        //           ->orWhereNull('biz_stock_in.operator_id');
        //     });
        // }
        $authorizedWhIds = BizWarehouseService::getAuthorizedWarehouseIds($params['login_user'] ?? null);
        if ($authorizedWhIds !== null) {
            $query->whereIn('biz_stock_in.warehouse_id', $authorizedWhIds);
        }
        $results = $query->groupBy([
                'biz_stock_in_item.product_id',
                'biz_stock_in_item.product_name',
                'biz_product.category',
                'biz_product.unit',
                'biz_product.spec',
                'biz_product.pack_qty',
            ])
            ->selectRaw(
                'biz_stock_in_item.product_id, ' .
                'biz_stock_in_item.product_name, ' .
                'biz_product.category, ' .
                'biz_product.unit, ' .
                'biz_product.spec, ' .
                'biz_product.pack_qty, ' .
                'SUM(biz_stock_in_item.quantity) as total_quantity, ' .
                'SUM(biz_stock_in_item.amount) as total_amount'
            )
            ->get();
        return $results;
    }

    public function stockOutSummary($params = [])
    {
        $query = BizStockOutItem::query()
            ->join('biz_stock_out', 'biz_stock_out_item.stock_out_id', '=', 'biz_stock_out.stock_out_id')
            ->join('biz_product', 'biz_stock_out_item.product_id', '=', 'biz_product.product_id')
            ->whereIn('biz_stock_out.status', ['1', '2', '3']);
        if (!empty($params['stock_out_date_start'])) {
            $query->where('biz_stock_out.stock_out_date', '>=', $params['stock_out_date_start']);
        }
        if (!empty($params['stock_out_date_end'])) {
            $query->where('biz_stock_out.stock_out_date', '<=', $params['stock_out_date_end']);
        }
        if (!empty($params['enterprise_id'])) {
            $query->where('biz_stock_out.enterprise_id', $params['enterprise_id']);
        }
        if (isset($params['category']) && $params['category'] !== '') {
            $query->where('biz_product.category', $params['category']);
        }
        if (!empty($params['warehouse_id'])) {
            $query->where(function($q) use ($params) {
                $q->where('biz_stock_out.warehouse_id', $params['warehouse_id'])
                  ->orWhereNull('biz_stock_out.warehouse_id');
            });
        }
        // 归属维度筛选：部门精确匹配、销售人按多值列 FIND_IN_SET 匹配
        if (!empty($params['dept_id'])) {
            $query->where('biz_stock_out.dept_id', $params['dept_id']);
        }
        if (!empty($params['salesperson_id'])) {
            $query->whereRaw('FIND_IN_SET(?, biz_stock_out.salesperson_ids)', [$params['salesperson_id']]);
        }
        // 进销存数据属于公共数据，不受数据权限约束
        // if (!empty($params['login_user']) && !$params['login_user']->isAdmin()) {
        //     $visibleUserIds = DataScopeService::getVisibleUserIds($params['login_user']);
        //     $query->where(function ($q) use ($visibleUserIds) {
        //         $q->whereIn('biz_stock_out.responsible_id', $visibleUserIds)
        //           ->orWhereNull('biz_stock_out.responsible_id');
        //     });
        // }
        $authorizedWhIds = BizWarehouseService::getAuthorizedWarehouseIds($params['login_user'] ?? null);
        if ($authorizedWhIds !== null) {
            $query->whereIn('biz_stock_out.warehouse_id', $authorizedWhIds);
        }
        $results = $query->groupBy([
                'biz_stock_out_item.product_id',
                'biz_stock_out_item.product_name',
                'biz_product.category',
                'biz_product.unit',
                'biz_product.spec',
                'biz_product.pack_qty',
            ])
            ->selectRaw(
                'biz_stock_out_item.product_id, ' .
                'biz_stock_out_item.product_name, ' .
                'biz_product.category, ' .
                'biz_product.unit, ' .
                'biz_product.spec, ' .
                'biz_product.pack_qty, ' .
                // 归属维度：货品维度聚合不变，部门/销售人按出库单归属去重合并带出
                'GROUP_CONCAT(DISTINCT biz_stock_out.dept_name) as dept_name, ' .
                'GROUP_CONCAT(DISTINCT biz_stock_out.salesperson_names) as salesperson_names, ' .
                'SUM(biz_stock_out_item.quantity) as total_quantity, ' .
                'SUM(biz_stock_out_item.amount) as total_amount'
            )
            ->get();
        return $results;
    }

    public function inventoryTurnover($params = [])
    {
        $query = BizProduct::query()
            ->leftJoin('biz_inventory', 'biz_product.product_id', '=', 'biz_inventory.product_id')
            ->where('biz_product.status', '0');
        if (isset($params['category']) && $params['category'] !== '') {
            $query->where('biz_product.category', $params['category']);
        }
        if (!empty($params['warehouse_id'])) {
            $query->where('biz_inventory.warehouse_id', $params['warehouse_id']);
        }
        // 进销存数据属于公共数据，不受数据权限约束
        // if (!empty($params['login_user']) && !$params['login_user']->isAdmin()) {
        //     $visibleUserIds = DataScopeService::getVisibleUserIds($params['login_user']);
        //     $query->whereExists(function ($q) use ($visibleUserIds) {
        //         $q->select(Db::raw(1))
        //             ->from('biz_stock_in_item')
        //             ->join('biz_stock_in', 'biz_stock_in_item.stock_in_id', '=', 'biz_stock_in.stock_in_id')
        //             ->whereColumn('biz_stock_in_item.product_id', 'biz_product.product_id')
        //             ->whereIn('biz_stock_in.operator_id', $visibleUserIds);
        //     });
        // }
        $authorizedWhIds = BizWarehouseService::getAuthorizedWarehouseIds($params['login_user'] ?? null);
        if ($authorizedWhIds !== null) {
            $query->whereIn('biz_inventory.warehouse_id', $authorizedWhIds);
        }
        $products = $query->select([
                'biz_product.product_id',
                'biz_product.product_name',
                'biz_product.product_code',
                'biz_product.category',
                'biz_product.unit',
                'biz_product.spec',
                'biz_product.pack_qty',
                'biz_inventory.quantity as current_quantity',
            ])
            ->get();
        $startDate = $params['start_date'] ?? date('Y-m-01');
        $endDate = $params['end_date'] ?? date('Y-m-d');

        // 批量查询入库汇总（按product_id分组），避免N+1查询
        $productIds = $products->pluck('product_id')->toArray();
        $stockInMap = [];
        $stockOutMap = [];
        if (!empty($productIds)) {
            $stockInQuery = BizStockInItem::query()
                ->join('biz_stock_in', 'biz_stock_in_item.stock_in_id', '=', 'biz_stock_in.stock_in_id')
                ->where('biz_stock_in.status', '1')
                ->whereIn('biz_stock_in_item.product_id', $productIds)
                ->whereBetween('biz_stock_in.stock_in_date', [$startDate, $endDate]);
            if (!empty($params['warehouse_id'])) {
                $stockInQuery->where('biz_stock_in.warehouse_id', $params['warehouse_id']);
            }
            $stockInMap = $stockInQuery
                ->selectRaw('biz_stock_in_item.product_id, SUM(biz_stock_in_item.quantity) as total_qty')
                ->groupBy('biz_stock_in_item.product_id')
                ->pluck('total_qty', 'product_id')
                ->toArray();

            $stockOutQuery = BizStockOutItem::query()
                ->join('biz_stock_out', 'biz_stock_out_item.stock_out_id', '=', 'biz_stock_out.stock_out_id')
                ->whereIn('biz_stock_out.status', ['1', '2', '3'])
                ->whereIn('biz_stock_out_item.product_id', $productIds)
                ->whereBetween('biz_stock_out.stock_out_date', [$startDate, $endDate]);
            if (!empty($params['warehouse_id'])) {
                $stockOutQuery->where(function($q) use ($params) {
                    $q->where('biz_stock_out.warehouse_id', $params['warehouse_id'])
                      ->orWhereNull('biz_stock_out.warehouse_id');
                });
            }
            $stockOutMap = $stockOutQuery
                ->selectRaw('biz_stock_out_item.product_id, SUM(biz_stock_out_item.quantity) as total_qty')
                ->groupBy('biz_stock_out_item.product_id')
                ->pluck('total_qty', 'product_id')
                ->toArray();
        }

        foreach ($products as $product) {
            $stockInQty = intval($stockInMap[$product->product_id] ?? 0);
            $stockOutQty = intval($stockOutMap[$product->product_id] ?? 0);
            $product->period_in_quantity = $stockInQty;
            $product->period_out_quantity = $stockOutQty;
            $product->begin_quantity = intval($product->current_quantity) - $stockInQty + $stockOutQty;
            $product->end_quantity = intval($product->current_quantity);
        }
        return $products;
    }

    public function productFlow($params = [])
    {
        // 货品可选：不传时返回全部货品的收发流水列表
        $productId = $params['product_id'] ?? 0;
        $flows = [];
        $stockInItems = BizStockInItem::query()
            ->join('biz_stock_in', 'biz_stock_in_item.stock_in_id', '=', 'biz_stock_in.stock_in_id')
            ->join('biz_product', 'biz_stock_in_item.product_id', '=', 'biz_product.product_id')
            ->where('biz_stock_in.status', '1');
        if ($productId) {
            $stockInItems->where('biz_stock_in_item.product_id', $productId);
        }
        if (!empty($params['flow_date_start'])) {
            $stockInItems->where('biz_stock_in.stock_in_date', '>=', $params['flow_date_start']);
        }
        if (!empty($params['flow_date_end'])) {
            $stockInItems->where('biz_stock_in.stock_in_date', '<=', $params['flow_date_end']);
        }
        if (!empty($params['warehouse_id'])) {
            $stockInItems->where('biz_stock_in.warehouse_id', $params['warehouse_id']);
        }
        // 进销存数据属于公共数据，不受数据权限约束
        // if (!empty($params['login_user']) && !$params['login_user']->isAdmin()) {
        //     $visibleUserIds = DataScopeService::getVisibleUserIds($params['login_user']);
        //     $stockInItems->where(function ($q) use ($visibleUserIds) {
        //         $q->whereIn('biz_stock_in.operator_id', $visibleUserIds)
        //           ->orWhereNull('biz_stock_in.operator_id');
        //     });
        // }
        $authorizedWhIds = BizWarehouseService::getAuthorizedWarehouseIds($params['login_user'] ?? null);
        if ($authorizedWhIds !== null) {
            $stockInItems->whereIn('biz_stock_in.warehouse_id', $authorizedWhIds);
        }
        $stockInList = $stockInItems->select([
                'biz_stock_in.stock_in_no as doc_no',
                'biz_stock_in.stock_in_date as flow_date',
                'biz_stock_in_item.product_id',
                'biz_product.product_name',
                'biz_product.product_code',
                'biz_stock_in_item.quantity',
                'biz_stock_in_item.amount',
                'biz_product.unit',
                'biz_product.spec',
                'biz_product.pack_qty',
                Db::raw("'入库' as flow_type"),
            ])->get();
        foreach ($stockInList as $item) {
            $flows[] = $item;
        }
        $stockOutItems = BizStockOutItem::query()
            ->join('biz_stock_out', 'biz_stock_out_item.stock_out_id', '=', 'biz_stock_out.stock_out_id')
            ->join('biz_product', 'biz_stock_out_item.product_id', '=', 'biz_product.product_id')
            ->whereIn('biz_stock_out.status', ['1', '2', '3']);
        if ($productId) {
            $stockOutItems->where('biz_stock_out_item.product_id', $productId);
        }
        if (!empty($params['flow_date_start'])) {
            $stockOutItems->where('biz_stock_out.stock_out_date', '>=', $params['flow_date_start']);
        }
        if (!empty($params['flow_date_end'])) {
            $stockOutItems->where('biz_stock_out.stock_out_date', '<=', $params['flow_date_end']);
        }
        if (!empty($params['warehouse_id'])) {
            $stockOutItems->where(function($q) use ($params) {
                $q->where('biz_stock_out.warehouse_id', $params['warehouse_id'])
                  ->orWhereNull('biz_stock_out.warehouse_id');
            });
        }
        // 进销存数据属于公共数据，不受数据权限约束
        // if (!empty($params['login_user']) && !$params['login_user']->isAdmin()) {
        //     $visibleUserIds2 = DataScopeService::getVisibleUserIds($params['login_user']);
        //     $stockOutItems->where(function ($q) use ($visibleUserIds2) {
        //         $q->whereIn('biz_stock_out.responsible_id', $visibleUserIds2)
        //           ->orWhereNull('biz_stock_out.responsible_id');
        //     });
        // }
        if ($authorizedWhIds !== null) {
            $stockOutItems->whereIn('biz_stock_out.warehouse_id', $authorizedWhIds);
        }
        $stockOutList = $stockOutItems->select([
                'biz_stock_out.stock_out_no as doc_no',
                'biz_stock_out.stock_out_date as flow_date',
                'biz_stock_out_item.product_id',
                'biz_product.product_name',
                'biz_product.product_code',
                'biz_stock_out_item.quantity',
                'biz_stock_out_item.amount',
                'biz_product.unit',
                'biz_product.spec',
                'biz_product.pack_qty',
                Db::raw("'出库' as flow_type"),
            ])->get();
        foreach ($stockOutList as $item) {
            $flows[] = $item;
        }
        usort($flows, function ($a, $b) {
            $cmp = strcmp($a['flow_date'], $b['flow_date']);
            if ($cmp !== 0) {
                return $cmp;
            }
            return $a['product_id'] <=> $b['product_id'];
        });
        // 结存按货品分组累计（多货品时各行结存为该货品截至当日的结存）
        $balances = [];
        // 筛选起始日期时，累加起始日期之前的净库存作为期初结存，保证结存列准确
        if (!empty($params['flow_date_start']) && !empty($flows)) {
            $beginProductIds = [];
            foreach ($flows as $f) {
                $beginProductIds[] = $f['product_id'];
            }
            $beginProductIds = array_values(array_unique($beginProductIds));
            foreach ($this->calcBeginBalance($params, $beginProductIds) as $pid => $qty) {
                $balances[$pid] = $qty;
            }
        }
        foreach ($flows as &$flow) {
            $pid = $flow['product_id'];
            if (!isset($balances[$pid])) {
                $balances[$pid] = 0;
            }
            if ($flow['flow_type'] === '入库') {
                $balances[$pid] += intval($flow['quantity']);
            } else {
                $balances[$pid] -= intval($flow['quantity']);
            }
            $flow['balance'] = $balances[$pid];
        }
        unset($flow);
        $flows = array_reverse($flows);
        return $flows;
    }

    /**
     * 计算货品在筛选起始日期之前的净库存（期初结存）
     * 用于货品收发存流水报表的结存列初始化，避免从零累计导致结存偏低
     *
     * @param array $params     查询参数（需含 flow_date_start，可选 warehouse_id/login_user）
     * @param array $productIds 货品ID集合
     * @return array [product_id => 期初结存数量]
     */
    private function calcBeginBalance(array $params, array $productIds): array
    {
        $start = $params['flow_date_start'];
        $authorizedWhIds = BizWarehouseService::getAuthorizedWarehouseIds($params['login_user'] ?? null);

        $inSum = BizStockInItem::query()
            ->join('biz_stock_in', 'biz_stock_in_item.stock_in_id', '=', 'biz_stock_in.stock_in_id')
            ->where('biz_stock_in.status', '1')
            ->where('biz_stock_in.stock_in_date', '<', $start)
            ->whereIn('biz_stock_in_item.product_id', $productIds);
        if (!empty($params['warehouse_id'])) {
            $inSum->where('biz_stock_in.warehouse_id', $params['warehouse_id']);
        }
        if ($authorizedWhIds !== null) {
            $inSum->whereIn('biz_stock_in.warehouse_id', $authorizedWhIds);
        }
        $inMap = $inSum->selectRaw('biz_stock_in_item.product_id, SUM(biz_stock_in_item.quantity) as total_qty')
            ->groupBy('biz_stock_in_item.product_id')
            ->pluck('total_qty', 'product_id')
            ->toArray();

        $outSum = BizStockOutItem::query()
            ->join('biz_stock_out', 'biz_stock_out_item.stock_out_id', '=', 'biz_stock_out.stock_out_id')
            ->whereIn('biz_stock_out.status', ['1', '2', '3'])
            ->where('biz_stock_out.stock_out_date', '<', $start)
            ->whereIn('biz_stock_out_item.product_id', $productIds);
        if (!empty($params['warehouse_id'])) {
            $outSum->where(function ($q) use ($params) {
                $q->where('biz_stock_out.warehouse_id', $params['warehouse_id'])
                  ->orWhereNull('biz_stock_out.warehouse_id');
            });
        }
        if ($authorizedWhIds !== null) {
            $outSum->whereIn('biz_stock_out.warehouse_id', $authorizedWhIds);
        }
        $outMap = $outSum->selectRaw('biz_stock_out_item.product_id, SUM(biz_stock_out_item.quantity) as total_qty')
            ->groupBy('biz_stock_out_item.product_id')
            ->pluck('total_qty', 'product_id')
            ->toArray();

        $balances = [];
        foreach ($productIds as $pid) {
            $balances[$pid] = intval($inMap[$pid] ?? 0) - intval($outMap[$pid] ?? 0);
        }
        return $balances;
    }

    public function expiryInventory($params)
    {
        // 到期状态筛选闭包（复用于入库明细和盘点明细查询）
        $applyExpiryFilter = function ($query, $expiryField) use ($params) {
            if (!empty($params['expiry_status'])) {
                $today = date('Y-m-d');
                switch ($params['expiry_status']) {
                    case 'expired':
                        $query->where($expiryField, '<', $today);
                        break;
                    case '30':
                        $query->where($expiryField, '>=', $today)
                              ->where($expiryField, '<=', date('Y-m-d', strtotime('+30 days')));
                        break;
                    case '60':
                        $query->where($expiryField, '>', date('Y-m-d', strtotime('+30 days')))
                              ->where($expiryField, '<=', date('Y-m-d', strtotime('+60 days')));
                        break;
                    case '90':
                        $query->where($expiryField, '>', date('Y-m-d', strtotime('+60 days')))
                              ->where($expiryField, '<=', date('Y-m-d', strtotime('+90 days')));
                        break;
                    case 'normal':
                        $query->where($expiryField, '>', date('Y-m-d', strtotime('+90 days')));
                        break;
                }
            }
            return $query;
        };

        $authorizedWhIds = BizWarehouseService::getAuthorizedWarehouseIds($params['login_user'] ?? null);

        // 1. 入库明细查询（还有剩余未发出的批次）
        $inQuery = BizStockInItem::from('biz_stock_in_item as sii')
            ->join('biz_product as p', 'sii.product_id', '=', 'p.product_id')
            ->join('biz_stock_in as si', 'sii.stock_in_id', '=', 'si.stock_in_id')
            ->whereRaw('sii.quantity > sii.shipped_quantity')
            ->whereNotNull('sii.expiry_date')
            ->where('si.status', '1'); // 只统计已确认的入库单

        if (!empty($params['warehouse_id'])) {
            $inQuery->where('si.warehouse_id', $params['warehouse_id']);
        }
        $applyExpiryFilter($inQuery, 'sii.expiry_date');
        if ($authorizedWhIds !== null) {
            $inQuery->whereIn('si.warehouse_id', $authorizedWhIds);
        }

        $inItems = $inQuery->select([
                'sii.item_id',
                'si.stock_in_no',
                'si.warehouse_id',
                'sii.product_id',
                'p.product_name',
                'p.category',
                'sii.quantity',
                'sii.shipped_quantity',
                Db::raw('sii.quantity - sii.shipped_quantity as remaining_quantity'),
                'sii.production_date',
                'sii.expiry_date',
                Db::raw('DATEDIFF(sii.expiry_date, CURDATE()) as remaining_days'),
                'p.unit',
                'p.spec',
                'p.pack_qty',
            ])
            ->get();

        // 2. 盘点明细查询（盘盈且填写了有效期的记录）
        $checkQuery = BizStockCheckItem::from('biz_stock_check_item as sci')
            ->join('biz_product as p', 'sci.product_id', '=', 'p.product_id')
            ->join('biz_stock_check as sc', 'sci.stock_check_id', '=', 'sc.stock_check_id')
            ->where('sci.diff_quantity', '>', 0)
            ->whereNotNull('sci.expiry_date')
            ->where('sc.status', '1'); // 只统计已确认的盘点单

        if (!empty($params['warehouse_id'])) {
            $checkQuery->where('sc.warehouse_id', $params['warehouse_id']);
        }
        $applyExpiryFilter($checkQuery, 'sci.expiry_date');
        if ($authorizedWhIds !== null) {
            $checkQuery->whereIn('sc.warehouse_id', $authorizedWhIds);
        }

        $checkItems = $checkQuery->select([
                'sci.item_id',
                'sc.stock_check_no as stock_in_no',
                'sc.warehouse_id',
                'sci.product_id',
                'p.product_name',
                'p.category',
                'sci.diff_quantity as quantity',
                Db::raw('0 as shipped_quantity'),
                'sci.diff_quantity as remaining_quantity',
                'sci.production_date',
                'sci.expiry_date',
                Db::raw('DATEDIFF(sci.expiry_date, CURDATE()) as remaining_days'),
                'p.unit',
                'p.spec',
                'p.pack_qty',
            ])
            ->get();

        // 3. 合并结果，按剩余天数升序排列
        $items = $inItems->concat($checkItems)->sortBy('remaining_days')->values();

        // 4. 计算到期状态
        $result = $items->map(function ($item) {
            $remainingDays = intval($item->remaining_days);
            if ($remainingDays <= 0) {
                $item->expiry_status = 'expired';
                $item->expiry_status_text = '已过期';
            } elseif ($remainingDays <= 30) {
                $item->expiry_status = '30';
                $item->expiry_status_text = '30天内到期';
            } elseif ($remainingDays <= 60) {
                $item->expiry_status = '60';
                $item->expiry_status_text = '60天内到期';
            } elseif ($remainingDays <= 90) {
                $item->expiry_status = '90';
                $item->expiry_status_text = '90天内到期';
            } else {
                $item->expiry_status = 'normal';
                $item->expiry_status_text = '正常';
            }
            return $item;
        });

        return $result;
    }
}
