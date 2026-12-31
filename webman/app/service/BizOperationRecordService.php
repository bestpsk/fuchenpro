<?php

namespace app\service;

use app\model\BizOperationRecord;
use app\model\BizPackageItem;
use app\model\BizCustomerPackage;
use app\model\BizSalesOrder;
use app\model\BizOrderItem;
use app\model\BizCustomerArchive;
use app\service\BizCustomerArchiveService;
use app\service\BizSalesOrderService;
use app\service\DataScopeService;
use support\Db;

/**
 * 操作记录服务层
 *
 * 处理操作记录的核心业务逻辑，包括列表查询、新增记录（含套餐扣减和档案写入）、
 * 批量删除、详情查询（含批次聚合和企业/门店名称回填）
 */
class BizOperationRecordService
{
    // 按条件分页查询操作记录列表，关联客户套餐表获取套餐名称
    public function selectRecordList($params = [])
    {
        $query = BizOperationRecord::query();
        if (!empty($params['customer_id'])) $query->where('biz_operation_record.customer_id', $params['customer_id']);
        if (!empty($params['enterprise_id'])) $query->where('biz_operation_record.enterprise_id', $params['enterprise_id']);
        if (!empty($params['store_id'])) $query->where('biz_operation_record.store_id', $params['store_id']);
        if (!empty($params['package_id'])) $query->where('biz_operation_record.package_id', $params['package_id']);
        if (!empty($params['operation_date'])) $query->where('operation_date', $params['operation_date']);
        if (isset($params['operation_type']) && $params['operation_type'] !== '') $query->where('operation_type', $params['operation_type']);
        if (!empty($params['start_date'])) $query->where('operation_date', '>=', $params['start_date']);
        if (!empty($params['end_date'])) $query->where('operation_date', '<=', $params['end_date']);
        if (!empty($params['product_name'])) $query->where('product_name', 'like', '%' . $params['product_name'] . '%');
        if (!empty($params['operator_user_id'])) $query->where('operator_user_id', $params['operator_user_id']);
        if (!empty($params['satisfaction'])) $query->where('satisfaction', $params['satisfaction']);
        // 销售人筛选：支持多销售人单据（salesperson_ids 逗号分隔）
        if (!empty($params['salesperson_id'])) $query->whereRaw('FIND_IN_SET(?, biz_operation_record.salesperson_ids)', [$params['salesperson_id']]);
        if (!empty($params['dept_id'])) $query->where('biz_operation_record.dept_id', $params['dept_id']);
        if (!empty($params['login_user']) && !$params['login_user']->isAdmin()) {
            DataScopeService::applyParticipantScope($query, $params['login_user'], 'biz_operation_record.operator_user_id', 'biz_operation_record.salesperson_ids', 'biz_operation_record.manager_ids');
        }
        $pageNum = intval($params['page_num'] ?? 1);
        $pageSize = intval($params['page_size'] ?? 10);
        $query->leftJoin('biz_customer_package as cp', 'biz_operation_record.package_id', '=', 'cp.package_id')
            ->addSelect('biz_operation_record.*', 'cp.package_name');
        return $query->orderBy('record_id', 'desc')->paginate($pageSize, ['*'], 'page', $pageNum);
    }

    // 新增操作记录：自动生成批次号，套餐消费时扣减套餐项目次数并检查套餐是否用完，非套餐消费时清空套餐关联字段，最后写入客户档案
    public function insertRecord($data)
    {
        return Db::transaction(function () use ($data) {
            // create_time 可由外部传入（历史数据导入按表格日期入账），未传入取当前时间
            $data['create_time'] = $data['create_time'] ?? date('Y-m-d H:i:s');
            if (empty($data['operation_date'])) $data['operation_date'] = date('Y-m-d');
            if (empty($data['operation_type'])) $data['operation_type'] = '0';

            if (empty($data['operation_batch_id'])) {
                $data['operation_batch_id'] = 'OB' . date('YmdHis') . str_pad(random_int(0, 9999), 4, '0', STR_PAD_LEFT);
            }

            if ($data['operation_type'] === '0' && !empty($data['package_item_id'])) {
                $packageItem = BizPackageItem::find($data['package_item_id']);
                if ($packageItem) {
                    // 退单审核中冻结持卡操作（参考状态机：冻结态）：防止操作改可退量导致退单快照失真
                    if (!empty($packageItem->package_id)) {
                        $pkg = BizCustomerPackage::find($packageItem->package_id);
                        if ($pkg && !empty($pkg->order_id)) {
                            $pkgOrder = BizSalesOrder::find($pkg->order_id);
                            if ($pkgOrder && in_array($pkgOrder->refund_status, ['1', '2'])) {
                                throw new \Exception('该订单退单审核中，套餐已冻结操作，请等待退单完成（通过或驳回）后再操作');
                            }
                        }
                    }
                    if (empty($data['consume_amount'])) {
                        $data['consume_amount'] = round($packageItem->unit_price * intval($data['operation_quantity'] ?? 1), 2);
                    }

                    $qty = intval($data['operation_quantity'] ?? 1);

                    // 条件increment，原子检查+扣减
                    $affected = BizPackageItem::where('package_item_id', $packageItem->package_item_id)
                        ->whereRaw('used_quantity + ? <= total_quantity', [$qty])
                        ->increment('used_quantity', $qty);
                    if ($affected === 0) {
                        throw new \Exception('套餐项目剩余次数不足');
                    }

                    // 更新 remaining_quantity
                    $freshItem = BizPackageItem::find($packageItem->package_item_id);
                    $remaining = $freshItem->total_quantity - $freshItem->used_quantity;
                    if ($remaining < 0) $remaining = 0;
                    BizPackageItem::where('package_item_id', $packageItem->package_item_id)->update(['remaining_quantity' => $remaining]);

                    if ($remaining <= 0) {
                        $allUsed = BizPackageItem::where('package_id', $packageItem->package_id)
                            ->where('remaining_quantity', '>', 0)->count();
                        if ($allUsed === 0) {
                            BizCustomerPackage::where('package_id', $packageItem->package_id)
                                ->update(['status' => '2', 'update_time' => date('Y-m-d H:i:s')]);
                        }
                    }

                    if (empty($data['enterprise_name']) || empty($data['store_name'])) {
                        $package = BizCustomerPackage::find($packageItem->package_id);
                        if ($package) {
                            if (empty($data['enterprise_name'])) $data['enterprise_name'] = $package->enterprise_name ?? '';
                            if (empty($data['store_name'])) $data['store_name'] = $package->store_name ?? '';
                        }
                    }
                }
            }

            if ($data['operation_type'] === '1') {
                $data['package_id'] = null;
                $data['package_no'] = null;
                $data['package_item_id'] = null;
                $data['consume_amount'] = 0;
            }

            if (empty($data['enterprise_id']) || empty($data['enterprise_name']) || empty($data['store_id']) || empty($data['store_name'])) {
                if (!empty($data['customer_id'])) {
                    $customer = \app\model\BizCustomer::find($data['customer_id']);
                    if ($customer) {
                        if (empty($data['enterprise_id'])) $data['enterprise_id'] = $customer->enterprise_id;
                        if (empty($data['enterprise_name'])) $data['enterprise_name'] = $customer->enterprise_name ?? '';
                        if (empty($data['store_id'])) $data['store_id'] = $customer->store_id;
                        if (empty($data['store_name'])) $data['store_name'] = $customer->store_name ?? '';
                    }
                }
            }

            // 关联方案（企业余存归属）：持卡操作未显式传入时按客户所属企业自动带出当前有效方案（前端可改选）
            if ($data['operation_type'] === '0') {
                if (empty($data['plan_id'])) {
                    $activePlan = (new BizPlanService())->findActivePlanForEnterprise($data['enterprise_id'] ?? null);
                    if ($activePlan) {
                        $data['plan_id'] = $activePlan->plan_id;
                    }
                } else {
                    $plan = \app\model\BizPlan::find($data['plan_id']);
                    if (!$plan) {
                        throw new \Exception('关联方案不存在');
                    }
                    if (!empty($data['enterprise_id']) && intval($plan->enterprise_id) !== intval($data['enterprise_id'])) {
                        throw new \Exception('关联方案与客户所属企业不一致');
                    }
                }
            } else {
                // 体验操作不关联方案、不扣减方案余存（含预付款口径），防止出货与操作双重消耗
                $data['plan_id'] = null;
            }

            $record = BizOperationRecord::create($data);

            try {
                $this->createOperationOrder($record, $data);
            } catch (\Throwable $e) {
                \support\Log::error('创建操作订单失败: ' . $e->getMessage(), [
                    'record_id' => $record->record_id ?? 'unknown',
                    'file' => $e->getFile(),
                    'line' => $e->getLine()
                ]);
            }

            try {
                $archiveService = new BizCustomerArchiveService();
                $result = $archiveService->insertArchiveFromOperation($record);
                if (!$result) {
                    \support\Log::warning('操作档案返回null', [
                        'record_id' => $record->record_id,
                        'customer_id' => $record->customer_id ?? 'NULL'
                    ]);
                }
            } catch (\Throwable $e) {
                \support\Log::error('写入操作档案失败: ' . $e->getMessage(), [
                    'record_id' => $record->record_id ?? 'unknown',
                    'file' => $e->getFile(),
                    'line' => $e->getLine()
                ]);
            }

            return $record;
        });
    }

    // 根据ID批量删除操作记录：有订单关联的走订单取消级联（回滚消耗+取消订单+重建档案），消除孤儿订单
    public function deleteRecordByIds($recordIds)
    {
        if (empty($recordIds)) return 0;

        return Db::transaction(function () use ($recordIds) {
            $records = BizOperationRecord::whereIn('record_id', $recordIds)->get();
            if ($records->isEmpty()) return 0;

            $orderService = new BizSalesOrderService();
            $deletedCount = 0;

            foreach ($records as $record) {
                $handled = false;
                if (!empty($record->order_id)) {
                    $order = BizSalesOrder::find($record->order_id);
                    // 操作订单删除级联取消须双审核开关关闭（与全局规则一致）
                    if ($order && $order->finance_audit_status === '1') {
                        throw new \Exception('操作记录【' . ($record->product_name ?? '') . '】关联的订单已财务审核，不可删除');
                    }
                    if ($order && $order->enterprise_audit_status === '1') {
                        throw new \Exception('操作记录【' . ($record->product_name ?? '') . '】关联的订单已企业审核，请先关闭该操作订单的企业审核开关');
                    }
                    // 级联取消订单：回滚套餐消耗、删除操作记录、重建操作档案、订单置'4'
                    $handled = $orderService->cancelOrder($record->order_id);
                }
                if (!$handled) {
                    // 历史无订单关联（或订单已不存在）的记录：直接删除并重建分组档案
                    $customerId = $record->customer_id;
                    $date = $record->operation_date;
                    $operatorUserId = $record->operator_user_id ?? 0;
                    BizOperationRecord::where('record_id', $record->record_id)->delete();
                    BizCustomerArchive::where('source_type', '1')
                        ->where('source_id', $record->record_id)
                        ->delete();
                    $orderService->rebuildOperationArchiveGroup($customerId, $date, $operatorUserId);
                }
                $deletedCount++;
            }

            return $deletedCount;
        });
    }

    // 根据ID获取操作记录基本信息
    public function getRecordById($id)
    {
        return BizOperationRecord::find($id);
    }

    // 获取操作记录详情，聚合同一批次/同档案分组（同客户同天同操作人）的所有操作项目，并回填企业名称和门店名称
    // ID 兼容两种定位：客户档案 source_id 优先存订单ID（历史无订单记录回退 record_id），先按订单ID查、再按记录ID查
    public function getRecordDetailById($id)
    {
        $record = BizOperationRecord::where('order_id', $id)->orderBy('record_id', 'desc')->first()
            ?: BizOperationRecord::find($id);
        if (!$record) return null;

        // 同档案分组聚合（与 insertArchiveFromOperation 的合并口径一致：同客户+同操作日期+同操作人），
        // 并兼容同批次记录，保证一次多品项操作的项目/金额与客户档案展示一致
        $merged = [];
        $group = BizOperationRecord::where('customer_id', $record->customer_id)
            ->where('operation_date', $record->operation_date)
            ->where('operator_user_id', $record->operator_user_id ?? 0)
            ->get();
        foreach ($group as $r) {
            $merged[$r->record_id] = $r;
        }
        if (!empty($record->operation_batch_id)) {
            $batch = BizOperationRecord::where('operation_batch_id', $record->operation_batch_id)->get();
            foreach ($batch as $r) {
                $merged[$r->record_id] = $r;
            }
        }
        $merged[$record->record_id] = $record;
        $batchRecords = collect($merged)->sortBy('record_id')->values();

        $enterpriseName = $record->enterprise_name;
        $storeName = $record->store_name;

        if (!$enterpriseName || !$storeName) {
            if (!empty($record->package_id)) {
                $pkg = \app\model\BizCustomerPackage::where('package_id', $record->package_id)->first();
                if ($pkg) {
                    if (!$enterpriseName) $enterpriseName = $pkg->enterprise_name;
                    if (!$storeName) $storeName = $pkg->store_name;
                    if (!$storeName && !empty($pkg->order_id)) {
                        $order = \app\model\BizSalesOrder::find($pkg->order_id);
                        if ($order) {
                            if (!$enterpriseName) $enterpriseName = $order->enterprise_name;
                            $storeName = $order->store_name;
                        }
                    }
                }
            }
            if ((!$enterpriseName || !$storeName) && !empty($record->customer_id)) {
                $customer = \app\model\BizCustomer::find($record->customer_id);
                if ($customer) {
                    if (!$enterpriseName) $enterpriseName = $customer->enterprise_name;
                    if (!$storeName) $storeName = $customer->store_name;
                }
            }
        }

        return [
            'record' => $record->toArray(),
            'items' => $batchRecords->toArray(),
            'enterprise_name' => $enterpriseName,
            'store_name' => $storeName,
            'total_amount' => $batchRecords->sum('consume_amount') + $batchRecords->sum('trial_price'),
            'item_count' => $batchRecords->count()
        ];
    }

    private function createOperationOrder($record, $data)
    {
        $orderNo = $this->generateOperationOrderNo();
        $amount = floatval($record->consume_amount ?? 0) + floatval($record->trial_price ?? 0);

        $enterpriseName = $record->enterprise_name ?? '';
        $storeName = $record->store_name ?? '';

        if (empty($enterpriseName) || empty($storeName)) {
            if (!empty($record->package_id)) {
                $pkg = \app\model\BizCustomerPackage::where('package_id', $record->package_id)->first();
                if ($pkg) {
                    if (empty($enterpriseName)) $enterpriseName = $pkg->enterprise_name ?? '';
                    if (empty($storeName)) $storeName = $pkg->store_name ?? '';
                    if (empty($storeName) && !empty($pkg->order_id)) {
                        $order = \app\model\BizSalesOrder::find($pkg->order_id);
                        if ($order) {
                            if (empty($enterpriseName)) $enterpriseName = $order->enterprise_name ?? '';
                            $storeName = $order->store_name ?? '';
                        }
                    }
                }
            }
            if ((empty($enterpriseName) || empty($storeName)) && !empty($record->customer_id)) {
                $customer = \app\model\BizCustomer::find($record->customer_id);
                if ($customer) {
                    if (empty($enterpriseName)) $enterpriseName = $customer->enterprise_name ?? '';
                    if (empty($storeName)) $storeName = $customer->store_name ?? '';
                }
            }
        }

        $order = BizSalesOrder::create([
            'order_no' => $orderNo,
            'customer_id' => $record->customer_id,
            'customer_name' => $record->customer_name ?? '',
            'enterprise_id' => $record->enterprise_id ?? null,
            'enterprise_name' => $enterpriseName,
            'store_id' => $record->store_id ?? null,
            'store_name' => $storeName,
            'deal_amount' => $amount,
            'paid_amount' => 0,
            'owed_amount' => 0,
            // 操作订单无欠款概念（体验价仅为业绩口径）；走企业+财务双审：默认待审，财务审核通过后扣减关联方案余存
            'order_status' => '0',
            'source_type' => '1',
            'plan_id' => $record->plan_id ?? null,
            'package_name' => $record->product_name ?? '',
            'enterprise_audit_status' => '0',
            'enterprise_audit_by' => '',
            'enterprise_audit_time' => null,
            'finance_audit_status' => '0',
            'finance_audit_by' => '',
            'finance_audit_time' => null,
            'creator_user_id' => $record->operator_user_id ?? null,
            'creator_user_name' => $record->operator_user_name ?? '',
            'dept_id' => $record->dept_id ?? null,
            'dept_name' => $record->dept_name ?? '',
            'salesperson_ids' => $record->salesperson_ids ?? null,
            'salesperson_names' => $record->salesperson_names ?? '',
            'manager_ids' => $record->manager_ids ?? null,
            'manager_names' => $record->manager_names ?? '',
            'create_by' => $data['create_by'] ?? ($record->operator_user_name ?? ''),
            'create_time' => $data['create_time'] ?? date('Y-m-d H:i:s'),
            'remark' => '[操作订单] ' . ($record->operation_type === '1' ? '体验操作' : '持卡操作')
        ]);

        // 回写订单关联，取消/编辑订单时按 order_id 精确定位操作记录
        if ($order) {
            $record->order_id = $order->order_id;
            $record->save();
        }

        if ($order && !empty($record->product_name)) {
            $consumeAmount = floatval($record->consume_amount ?? 0);
            $trialPrice = floatval($record->trial_price ?? 0);
            $itemDealAmount = $consumeAmount + $trialPrice;
            $quantity = intval($record->operation_quantity ?? 1);
            BizOrderItem::create([
                'order_id' => $order->order_id,
                'product_name' => $record->product_name,
                'quantity' => $quantity,
                'deal_amount' => $itemDealAmount,
                'paid_amount' => 0,
                'unit_price' => $quantity > 0 ? round($itemDealAmount / $quantity, 2) : 0,
                'owed_amount' => 0,
                'create_time' => $data['create_time'] ?? date('Y-m-d H:i:s')
            ]);
        }

        return $order;
    }

    private function generateOperationOrderNo()
    {
        $date = date('Ymd');
        $key = 'operation_order_no:' . $date;
        $seq = \support\Redis::incr($key);
        \support\Redis::expire($key, 86400);
        return 'OP' . $date . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }
}
