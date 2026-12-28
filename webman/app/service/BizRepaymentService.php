<?php

namespace app\service;

use app\model\BizRepaymentRecord;
use app\model\BizSalesOrder;
use app\model\BizOrderItem;
use app\model\BizCustomerPackage;
use app\model\BizPackageItem;
use app\service\BizCustomerArchiveService;
use app\service\BizSalesOrderService;
use app\service\DataScopeService;
use support\Db;

/**
 * 还款服务层，处理还款记录的增删改查、审核和取消，自动更新套餐欠款金额
 */
class BizRepaymentService
{
    // 按条件分页查询还款记录列表
    public function selectRepaymentList($params = [])
    {
        $query = BizRepaymentRecord::query();
        
        if (!empty($params['customer_id'])) {
            $query->where('customer_id', $params['customer_id']);
        }
        if (!empty($params['customer_name'])) {
            $query->where('customer_name', 'like', '%' . $params['customer_name'] . '%');
        }
        if (!empty($params['repayment_no'])) {
            $query->where('repayment_no', 'like', '%' . $params['repayment_no'] . '%');
        }
        if (!empty($params['package_id'])) {
            $query->where('package_id', $params['package_id']);
        }
        if (!empty($params['order_id'])) {
            $query->where('order_id', $params['order_id']);
        }
        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }
        if (!empty($params['enterprise_id'])) {
            $query->where('enterprise_id', $params['enterprise_id']);
        }
        if (!empty($params['store_id'])) {
            $query->where('store_id', $params['store_id']);
        }
        if (!empty($params['start_date'])) {
            $query->where('create_time', '>=', $params['start_date'] . ' 00:00:00');
        }
        if (!empty($params['end_date'])) {
            $query->where('create_time', '<=', $params['end_date'] . ' 23:59:59');
        }
        // 销售人筛选：支持多销售人单据（salesperson_ids 逗号分隔）
        if (!empty($params['salesperson_id'])) {
            $query->whereRaw('FIND_IN_SET(?, salesperson_ids)', [$params['salesperson_id']]);
        }
        if (!empty($params['dept_id'])) {
            $query->where('dept_id', $params['dept_id']);
        }
        if (!empty($params['login_user']) && !$params['login_user']->isAdmin()) {
            DataScopeService::applyParticipantScope($query, $params['login_user'], 'creator_user_id', 'salesperson_ids', 'manager_ids');
        }
        
        $pageNum = intval($params['page_num'] ?? 1);
        $pageSize = intval($params['page_size'] ?? 10);
        
        return $query->orderBy('repayment_id', 'desc')->paginate($pageSize, ['*'], 'page', $pageNum);
    }

    public function selectOwedPackageList($customerId, $loginUser = null)
    {
        $query = BizCustomerPackage::with('items')
            ->where('customer_id', $customerId)
            ->where('owed_amount', '>', 0)
            ->whereIn('status', ['1', '2'])
            ->orderBy('create_time', 'desc');

        // 数据范围：非管理员仅可查询可见企业下的欠款套餐，防止跨企业越权
        DataScopeService::applyUserScope($query, $loginUser, 'enterprise_id', 'enterprise');

        $packages = $query->get();

        // 附带原订单的部门/销售人/管理人（还款弹窗默认沿用欠款订单归属，可修改）
        $orderIds = $packages->pluck('order_id')->filter()->unique()->values();
        if ($orderIds->isNotEmpty()) {
            $orderMap = BizSalesOrder::whereIn('order_id', $orderIds)->get()->keyBy('order_id');
            foreach ($packages as $package) {
                $order = $orderMap->get($package->order_id);
                $package->dept_id = $order->dept_id ?? null;
                $package->dept_name = $order->dept_name ?? '';
                $package->salesperson_ids = $order->salesperson_ids ?? null;
                $package->salesperson_names = $order->salesperson_names ?? '';
                $package->manager_ids = $order->manager_ids ?? null;
                $package->manager_names = $order->manager_names ?? '';
            }
        }

        return $packages;
    }

    // 根据ID查询还款记录详情

    public function selectRepaymentById($repaymentId)
    {
        return BizRepaymentRecord::find($repaymentId);
    }

    // 新增还款记录，生成还款编号
    public function insertRepayment($data, $autoAudit = false)
    {
        $data['repayment_no'] = $this->generateRepaymentNo();
        // create_time 可由外部传入（历史数据导入按表格日期入账），未传入取当前时间
        $data['create_time'] = $data['create_time'] ?? date('Y-m-d H:i:s');
        $data['status'] = $autoAudit ? '1' : '0';

        Db::beginTransaction();
        try {
            // 后端上限校验：还款金额不能超过套餐当前欠款（前端两端口径一致，此处防接口直调绕过）
            // 行锁：锁定套餐行，防止并发还款同时通过上限校验导致透支
            $package = BizCustomerPackage::where('package_id', $data['package_id'] ?? 0)->lockForUpdate()->first();
            if (!$package) {
                throw new \Exception('还款关联的套餐不存在');
            }
            // 上限校验：还款金额不能超过套餐当前欠款（bcmath 精确比较，去除浮点容忍量）
            $repayAmount = number_format(floatval($data['repayment_amount'] ?? 0), 2, '.', '');
            $owedAmount = number_format(floatval($package->owed_amount), 2, '.', '');
            if (bccomp($repayAmount, $owedAmount, 2) > 0) {
                throw new \Exception('还款金额不能超过欠款金额 ' . $package->owed_amount);
            }

            $order = $this->createRepaymentOrder($data);

            $data['repayment_order_id'] = $order->order_id;

            $repayment = BizRepaymentRecord::create($data);

            if ($autoAudit) {
                // 快捷路径：立即完成订单双审并扣减套餐欠款
                $this->completeRepaymentAudit($order, $repayment, $data['creator_user_name'] ?? $data['create_by'] ?? '');
            }

            Db::commit();

            try {
                $archiveService = new BizCustomerArchiveService();
                $archiveService->insertArchiveFromRepayment($repayment);
            } catch (\Throwable $e) {
                \support\Log::error('写入还款档案失败: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            }

            return $repayment;
        } catch (\Throwable $e) {
            Db::rollBack();
            throw $e;
        }
    }

    /**
     * 完成还款订单双审并扣减套餐欠款（autoAudit 快捷路径与订单审核共用）
     * 套餐欠款不变式：owed = max(0, total_amount - paid)
     */
    private function completeRepaymentAudit($order, $repayment, $auditBy)
    {
        $now = date('Y-m-d H:i:s');
        BizSalesOrder::where('order_id', $order->order_id)->update([
            'enterprise_audit_status' => '1',
            'enterprise_audit_by' => $auditBy,
            'enterprise_audit_time' => $now,
            'finance_audit_status' => '1',
            'finance_audit_by' => $auditBy,
            'finance_audit_time' => $now,
            'order_status' => '2',
            'update_time' => $now
        ]);

        if ($repayment->status !== '1') {
            BizRepaymentRecord::where('repayment_id', $repayment->repayment_id)->update([
                'status' => '1',
                'audit_by' => $auditBy,
                'audit_time' => $now,
                'update_time' => $now
            ]);
            $repayment->status = '1';
        }

        $this->updatePackageOwedAmount($repayment->package_id, $repayment->repayment_amount);
    }

    private function createRepaymentOrder($data)
    {
        $orderNo = $this->generateRepaymentOrderNo();
        $repaymentAmount = floatval($data['repayment_amount'] ?? 0);
        
        $order = BizSalesOrder::create([
            'order_no' => $orderNo,
            'customer_id' => $data['customer_id'] ?? null,
            'customer_name' => $data['customer_name'] ?? '',
            'enterprise_id' => $data['enterprise_id'] ?? null,
            'enterprise_name' => $data['enterprise_name'] ?? '',
            'store_id' => $data['store_id'] ?? null,
            'store_name' => $data['store_name'] ?? '',
            'deal_amount' => 0,
            'paid_amount' => $repaymentAmount,
            'owed_amount' => 0,
            'order_status' => '0',
            'source_type' => '2',
            'package_name' => '还款-' . ($data['package_name'] ?? ''),
            'enterprise_audit_status' => '0',
            'finance_audit_status' => '0',
            'creator_user_id' => $data['creator_user_id'] ?? null,
            'creator_user_name' => $data['creator_user_name'] ?? '',
            'dept_id' => $data['dept_id'] ?? null,
            'dept_name' => $data['dept_name'] ?? '',
            'salesperson_ids' => $data['salesperson_ids'] ?? null,
            'salesperson_names' => $data['salesperson_names'] ?? '',
            'manager_ids' => $data['manager_ids'] ?? null,
            'manager_names' => $data['manager_names'] ?? '',
            'customer_feedback' => '',
            'remark' => ($data['remark'] ?? '') . ' [还款订单]',
            'create_by' => $data['create_by'] ?? '',
            'create_time' => $data['create_time'] ?? date('Y-m-d H:i:s')
        ]);

        BizOrderItem::create([
            'order_id' => $order->order_id,
            'product_name' => '还款-' . ($data['package_name'] ?? '欠款'),
            'quantity' => 1,
            'deal_amount' => $repaymentAmount,
            'paid_amount' => $repaymentAmount,
            'unit_price' => $repaymentAmount,
            'owed_amount' => 0,
            'customer_feedback' => '',
            'remark' => '支付方式: ' . ($data['payment_method'] ?? '-'),
            'create_time' => $data['create_time'] ?? date('Y-m-d H:i:s')
        ]);

        return $order;
    }

    public function updateRepayment($data)
    {
        $repayment = BizRepaymentRecord::find($data['repayment_id']);
        if (!$repayment) {
            throw new \Exception('还款记录不存在');
        }
        if ($repayment->status !== '0') {
            throw new \Exception('只有待审核状态的还款记录才能修改');
        }
        // 上限校验：修改后的还款金额不能超过套餐当前欠款（套餐未变按原套餐校验）
        $packageId = $data['package_id'] ?? $repayment->package_id;
        $package = BizCustomerPackage::find($packageId);
        if ($package && bccomp(number_format(floatval($data['repayment_amount'] ?? 0), 2, '.', ''), number_format(floatval($package->owed_amount), 2, '.', ''), 2) > 0) {
            throw new \Exception('还款金额不能超过欠款金额 ' . $package->owed_amount);
        }
        $data['update_time'] = date('Y-m-d H:i:s');
        $repayment->fill($data)->save();
        return true;
    }

    // 审核还款记录：走订单完整双审链路（企业审核+财务审核，财务审核时扣减套餐欠款）
    public function auditRepayment($repaymentId, $auditBy)
    {
        Db::beginTransaction();
        try {
            $repayment = BizRepaymentRecord::where('repayment_id', $repaymentId)->lockForUpdate()->first();
            if (!$repayment) {
                Db::rollBack();
                return false;
            }

            if ($repayment->status !== '0') {
                Db::rollBack();
                return false;
            }

            $order = BizSalesOrder::where('order_id', $repayment->repayment_order_id)->lockForUpdate()->first();
            if (!$order) {
                Db::rollBack();
                return false;
            }

            $orderService = new BizSalesOrderService();
            // 依次完成企业审核与财务审核（财务审核内部会扣减套餐欠款并更新还款记录）
            $orderService->enterpriseAudit($order->order_id, $auditBy, 'open');
            $financeRet = $orderService->financeAudit($order->order_id, $auditBy);
            if (empty($financeRet['result'])) {
                Db::rollBack();
                return false;
            }

            Db::commit();
            return true;
        } catch (\Throwable $e) {
            Db::rollBack();
            throw $e;
        }
    }

    // 取消还款记录：仅待审核(status='0')可取消；还款订单须双审核开关关闭后才可取消
    public function cancelRepayment($repaymentId)
    {
        Db::beginTransaction();
        try {
            $repayment = BizRepaymentRecord::where('repayment_id', $repaymentId)->lockForUpdate()->first();
            if (!$repayment || $repayment->status === '2') {
                Db::rollBack();
                return false;
            }
            if ($repayment->status === '1') {
                Db::rollBack();
                throw new \Exception('已审核还款不可直接取消，请先关闭该还款订单的财务审核开关');
            }

            if ($repayment->repayment_order_id) {
                $orderService = new BizSalesOrderService();
                $order = BizSalesOrder::where('order_id', $repayment->repayment_order_id)->lockForUpdate()->first();
                // 还款订单取消须双审核开关关闭（不允许绕过开关权限自动回退审核标记）
                if ($order && $order->finance_audit_status === '1') {
                    Db::rollBack();
                    throw new \Exception('财务审核已开启，请先关闭财务审核再取消还款');
                }
                if ($order && $order->enterprise_audit_status === '1') {
                    Db::rollBack();
                    throw new \Exception('企业审核已开启，请先关闭企业审核再取消还款');
                }
                // 双关后正常级联取消（回滚套餐欠款、还款记录置'2'、删除还款档案、订单置'4'）
                $orderService->cancelOrder($repayment->repayment_order_id);
            } else {
                BizRepaymentRecord::where('repayment_id', $repaymentId)->update([
                    'status' => '2',
                    'update_time' => date('Y-m-d H:i:s')
                ]);
            }

            Db::commit();
            return true;
        } catch (\Throwable $e) {
            Db::rollBack();
            throw $e;
        }
    }

    /**
     * 扣减套餐欠款（还款审核通过时调用，供订单服务财务审核联动）
     * 套餐欠款不变式：owed = max(0, total_amount - paid)
     */
    public function updatePackageOwedAmount($packageId, $repaymentAmount)
    {
        $package = BizCustomerPackage::where('package_id', $packageId)->lockForUpdate()->first();
        if (!$package) {
            return;
        }

        $newPaidAmount = $package->paid_amount + $repaymentAmount;
        $newOwedAmount = max(0, $package->total_amount - $newPaidAmount);

        $package->paid_amount = $newPaidAmount;
        $package->owed_amount = $newOwedAmount;
        $package->update_time = date('Y-m-d H:i:s');
        $package->save();
    }

    /**
     * 回滚套餐欠款（取消已审核的还款时调用）
     * 套餐欠款不变式：owed = max(0, total_amount - paid)
     */
    public function rollbackPackageOwedAmount($packageId, $repaymentAmount)
    {
        $package = BizCustomerPackage::where('package_id', $packageId)->lockForUpdate()->first();
        if (!$package) {
            return;
        }

        $newPaidAmount = max(0, $package->paid_amount - $repaymentAmount);
        $newOwedAmount = max(0, $package->total_amount - $newPaidAmount);

        $package->paid_amount = $newPaidAmount;
        $package->owed_amount = $newOwedAmount;
        $package->update_time = date('Y-m-d H:i:s');
        $package->save();
    }

    private function generateRepaymentNo()
    {
        $date = date('Ymd');
        $key = 'repayment_no:' . $date;
        $seq = \support\Redis::incr($key);
        \support\Redis::expire($key, 86400);
        return 'RP' . $date . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    private function generateRepaymentOrderNo()
    {
        return (new BizSalesOrderService())->generateOrderNo();
    }
}
