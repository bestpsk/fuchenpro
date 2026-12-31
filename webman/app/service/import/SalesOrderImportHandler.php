<?php

namespace app\service\import;

use app\model\BizCustomer;
use app\model\BizCustomerPackage;
use app\model\BizOrderItem;
use app\model\BizSalesOrder;
use app\service\BizCustomerArchiveService;
use app\service\BizOperationRecordService;
use app\service\BizRepaymentService;
use app\service\BizSalesOrderService;

/**
 * 订单历史数据导入处理器
 *
 * 一行=一笔单据，按「类别」完整业务落库（整体在引擎的单文件事务中，任一行失败全部回滚）：
 *   开单(0)：biz_sales_order + biz_order_item + biz_order_item_payment + 套盒 + 开单档案
 *   操作(1)：biz_operation_record + 操作订单 + 套餐支数扣减 + 操作档案（复用 BizOperationRecordService）
 *   还款(2)：还款记录 + 还款订单 + 冲减套餐欠款 + 还款档案（复用 BizRepaymentService 自动审核）
 *
 * 企业/门店/销售人/管理人/套盒规格由 SalesOrderRowValidator 预解析（行数据 _sales_order 键），
 * 操作/还款的目标套盒同样由校验器定位，落库只消费校验结果，保证校验与落库操作同一目标。
 * 导入订单直接置已审终态（order_status='2'），create_time=表格日期，历史业绩直接进入业绩报表。
 */
class SalesOrderImportHandler implements ImportHandlerInterface
{
    // 文件内自动建档客户：姓名+门店ID => 客户ID（同一文件内去重复用）
    private array $customers = [];
    // 文件内开单行生成的套盒：开单行号 => ['package_id'=>套盒ID, 'package_item_id'=>套盒明细ID]
    private array $filePackages = [];

    public function save(array $row, array $refs, array $ctx): void
    {
        $info = $row['_sales_order'] ?? null;
        if (empty($info)) {
            throw new \Exception('第' . $row['_row'] . '行：缺少落库信息，请重新上传校验');
        }
        $category = (string)($row['category'] ?? '');
        $customerId = $this->resolveCustomer($row, $info, $ctx);

        if ($category === '0') {
            $this->saveOpenOrder($row, $info, $ctx, $customerId);
        } elseif ($category === '1') {
            $this->saveOperation($row, $info, $ctx, $customerId);
        } elseif ($category === '2') {
            $this->saveRepayment($row, $info, $ctx, $customerId);
        } else {
            throw new \Exception('第' . $row['_row'] . '行：类别【' . $category . '】无效');
        }
    }

    // ==================== 开单 ====================

    private function saveOpenOrder(array $row, array $info, array $ctx, int $customerId): void
    {
        $orderService = new BizSalesOrderService();
        $dateTime = $this->dateTime($row);
        $auditBy = '历史数据导入';

        $dealAmount = round(floatval($row['deal_amount']), 2);
        $cash = round(floatval($row['cash_amount']), 2);
        $card1 = round(floatval($row['card_amount1']), 2);
        $card2 = round(floatval($row['card_amount2']), 2);
        $card3 = round(floatval($row['card_amount3']), 2);
        $gift = round(floatval($row['gift_amount']), 2);
        $paidAmount = round($cash + $card1 + $card2 + $card3 + $gift, 2);
        $owedAmount = round(floatval($row['owed_amount']), 2);
        // 换算支数（=数量×卡项默认次数，由 SalesOrderRowValidator 写入）——套盒入库/操作消耗支数
        $pieces = intval($row['quantity_pieces']);
        $unitPrice = $pieces > 0 ? round($dealAmount / $pieces, 2) : 0;

        $order = BizSalesOrder::create([
            'order_no' => $orderService->generateOrderNo(),
            'customer_id' => $customerId,
            'customer_name' => $row['customer_name'],
            'enterprise_id' => $info['enterprise_id'],
            'enterprise_name' => $row['enterprise_name'] ?? '',
            'store_id' => $info['store_id'],
            'store_name' => $row['store_name'] ?? '',
            'dept_id' => $info['dept_id'] ?? null,
            'dept_name' => $info['dept_name'] ?? '',
            'salesperson_ids' => $info['sales_id'] ? (string)$info['sales_id'] : '',
            'salesperson_names' => $info['sales_name'] ?? '',
            'manager_ids' => $info['manager_ids'] ?? '',
            'manager_names' => $info['manager_names'] ?? '',
            'deal_amount' => $dealAmount,
            'paid_amount' => $paidAmount,
            'owed_amount' => $owedAmount,
            'order_status' => '2',
            'source_type' => '0',
            'plan_selectable' => intval($info['plan_selectable'] ?? 0),
            'package_name' => $row['package_name'],
            'enterprise_audit_status' => '1',
            'enterprise_audit_by' => $auditBy,
            'enterprise_audit_time' => $dateTime,
            'finance_audit_status' => '1',
            'finance_audit_by' => $auditBy,
            'finance_audit_time' => $dateTime,
            'creator_user_id' => $info['sales_id'],
            'creator_user_name' => $info['sales_name'] ?? '',
            'customer_feedback' => '',
            'remark' => $this->buildRemark($row),
            'create_by' => $ctx['oper_name'] ?? '',
            'create_time' => $dateTime,
        ]);

        // 付款拆分：现金>0 记 cash、耗卡N>0 记 card(N)、赠送>0 记 gift（欠款不记付款，由 成交-付款 推算）
        $details = [];
        if ($cash > 0) {
            $details[] = ['method' => 'cash', 'amount' => $cash];
        }
        foreach ([1 => $card1, 2 => $card2, 3 => $card3] as $slot => $amount) {
            if ($amount > 0) {
                $details[] = ['method' => 'card', 'amount' => $amount, 'slot' => $slot];
            }
        }
        if ($gift > 0) {
            $details[] = ['method' => 'gift', 'amount' => $gift];
        }

        $item = BizOrderItem::create([
            'order_id' => $order->order_id,
            'card_item_id' => $info['card_item_id'],
            'product_name' => $row['package_name'],
            'quantity' => $pieces,
            'deal_amount' => $dealAmount,
            'paid_amount' => $paidAmount,
            'unit_price' => $unitPrice,
            'owed_amount' => $owedAmount,
            'payment_method' => $cash > 0 ? 'cash' : (($card1 + $card2 + $card3) > 0 ? 'card' : 'gift'),
            'payment_details' => empty($details) ? null : json_encode($details, JSON_UNESCAPED_UNICODE),
            'create_time' => $dateTime,
        ]);
        $orderService->saveItemPayments($item->item_id, $details);

        // 客户套盒 + 套盒明细（total/remaining=换算支数=数量×卡项默认次数）
        $orderService->generatePackage($order, [[
            'card_item_id' => $info['card_item_id'],
            'product_name' => $row['package_name'],
            'quantity' => $pieces,
            'deal_amount' => $dealAmount,
            'paid_amount' => $paidAmount,
            'owed_amount' => $owedAmount,
            'unit_price' => $unitPrice,
            'plan_price' => $dealAmount,
        ]]);
        $package = BizCustomerPackage::where('order_id', $order->order_id)->first();
        if (!$package) {
            throw new \Exception('第' . $row['_row'] . '行：生成套盒失败');
        }
        $this->filePackages[intval($row['_row'])] = [
            'package_id' => (int)$package->package_id,
            'package_item_id' => (int)$package->items()->value('package_item_id'),
        ];

        (new BizCustomerArchiveService())->insertArchiveFromOrder($order, [
            ['product_name' => $row['package_name'], 'quantity' => $pieces],
        ]);
    }

    // ==================== 操作 ====================

    private function saveOperation(array $row, array $info, array $ctx, int $customerId): void
    {
        $target = $this->resolveTarget($row, $info);
        $package = BizCustomerPackage::find($target['package_id']);
        if (!$package) {
            throw new \Exception('第' . $row['_row'] . '行：目标套盒不存在');
        }

        $cash = round(floatval($row['cash_amount']), 2);
        $card1 = round(floatval($row['card_amount1']), 2);
        $card2 = round(floatval($row['card_amount2']), 2);
        $card3 = round(floatval($row['card_amount3']), 2);
        $gift = round(floatval($row['gift_amount']), 2);
        $remark = $this->buildRemark($row, '付款拆分: 现金 ' . $this->fmt($cash) . ' / 耗卡1 ' . $this->fmt($card1)
            . ' / 耗卡2 ' . $this->fmt($card2) . ' / 耗卡3 ' . $this->fmt($card3) . ' / 赠送 ' . $this->fmt($gift));

        // 操作记录 + 操作订单(source_type='1' 自动双审) + 套餐支数扣减 + 操作档案
        (new BizOperationRecordService())->insertRecord([
            'operation_type' => '0',
            'customer_id' => $customerId,
            'customer_name' => $row['customer_name'],
            'package_id' => $target['package_id'],
            'package_no' => $package->package_no,
            'package_item_id' => $target['package_item_id'],
            'product_name' => $row['package_name'],
            'operation_quantity' => intval($row['quantity_pieces']),
            'consume_amount' => round(floatval($row['deal_amount']), 2),
            'trial_price' => 0,
            'operator_user_id' => $info['sales_id'],
            'operator_user_name' => $info['sales_name'] ?? '',
            'dept_id' => $info['dept_id'] ?? null,
            'dept_name' => $info['dept_name'] ?? '',
            'salesperson_ids' => $info['sales_id'] ? (string)$info['sales_id'] : '',
            'salesperson_names' => $info['sales_name'] ?? '',
            'manager_ids' => $info['manager_ids'] ?? '',
            'manager_names' => $info['manager_names'] ?? '',
            'operation_date' => $row['biz_date'],
            'enterprise_id' => $info['enterprise_id'],
            'enterprise_name' => $row['enterprise_name'] ?? '',
            'store_id' => $info['store_id'],
            'store_name' => $row['store_name'] ?? '',
            'remark' => $remark,
            'create_by' => $ctx['oper_name'] ?? '',
            'create_time' => $this->dateTime($row),
        ]);
    }

    // ==================== 还款 ====================

    private function saveRepayment(array $row, array $info, array $ctx, int $customerId): void
    {
        $target = $this->resolveTarget($row, $info);
        $package = BizCustomerPackage::find($target['package_id']);
        if (!$package) {
            throw new \Exception('第' . $row['_row'] . '行：目标套盒不存在');
        }

        $cash = round(floatval($row['cash_amount']), 2);
        // 还款金额 = 现金+耗卡1+耗卡2+耗卡3+赠送
        $cardTotal = round(floatval($row['card_amount1']) + floatval($row['card_amount2']) + floatval($row['card_amount3']), 2);
        $gift = round(floatval($row['gift_amount']), 2);

        // 还款记录 + 还款订单(source_type='2') + 冲减套餐欠款 + 还款档案（autoAudit 完成双审）
        (new BizRepaymentService())->insertRepayment([
            'customer_id' => $customerId,
            'customer_name' => $row['customer_name'],
            'package_id' => $target['package_id'],
            'package_no' => $package->package_no,
            'package_name' => $package->package_name,
            'order_id' => $package->order_id,
            'order_no' => $package->order_no,
            'enterprise_id' => $package->enterprise_id,
            'enterprise_name' => $package->enterprise_name,
            'store_id' => $package->store_id,
            'store_name' => $package->store_name,
            'repayment_amount' => round($cash + $cardTotal + $gift, 2),
            'repayment_type' => '1',
            'payment_method' => $cash > 0 ? 'cash' : ($cardTotal > 0 ? 'card' : 'gift'),
            'remark' => $this->buildRemark($row),
            'create_by' => $ctx['oper_name'] ?? '',
            'creator_user_id' => $info['sales_id'],
            'creator_user_name' => $info['sales_name'] ?? '',
            'dept_id' => $info['dept_id'] ?? null,
            'dept_name' => $info['dept_name'] ?? '',
            'salesperson_ids' => $info['sales_id'] ? (string)$info['sales_id'] : '',
            'salesperson_names' => $info['sales_name'] ?? '',
            'manager_ids' => $info['manager_ids'] ?? '',
            'manager_names' => $info['manager_names'] ?? '',
            'create_time' => $this->dateTime($row),
        ], true);
    }

    // ==================== 公共辅助 ====================

    // 客户解析：按 姓名+门店ID 反查，缺失自动建档（同文件内去重复用）
    private function resolveCustomer(array $row, array $info, array $ctx): int
    {
        $storeId = $info['store_id'];
        $cacheKey = $row['customer_name'] . "\t" . $storeId;
        if (isset($this->customers[$cacheKey])) {
            return $this->customers[$cacheKey];
        }

        $customer = BizCustomer::where('customer_name', $row['customer_name'])
            ->where('store_id', $storeId)
            ->orderBy('customer_id')
            ->first();
        if (!$customer) {
            $customer = BizCustomer::create([
                'enterprise_id' => $info['enterprise_id'],
                'enterprise_name' => $row['enterprise_name'] ?? '',
                'store_id' => $storeId,
                'store_name' => $row['store_name'] ?? '',
                'customer_name' => $row['customer_name'],
                'status' => '0',
                'create_by' => $ctx['oper_name'] ?? '',
                'create_time' => $this->dateTime($row),
            ]);
        }
        return $this->customers[$cacheKey] = (int)$customer->customer_id;
    }

    // 落库目标解析：file_row=本文件开单行生成的套盒，db=系统已有套盒
    private function resolveTarget(array $row, array $info): array
    {
        $target = $info['target'] ?? null;
        if (empty($target)) {
            throw new \Exception('第' . $row['_row'] . '行：缺少目标套盒信息，请重新上传校验');
        }
        if (($target['type'] ?? '') === 'file_row') {
            $filePackage = $this->filePackages[intval($target['row'] ?? 0)] ?? null;
            if (!$filePackage) {
                throw new \Exception('第' . $row['_row'] . '行：未找到本文件第' . intval($target['row'] ?? 0) . '行生成的套盒');
            }
            return $filePackage;
        }
        return [
            'package_id' => (int)$target['package_id'],
            'package_item_id' => $target['package_item_id'] ? (int)$target['package_item_id'] : null,
        ];
    }

    // 备注拼接（含可选的追加说明）
    private function buildRemark(array $row, string $append = ''): ?string
    {
        $parts = [];
        if (trim((string)($row['remark'] ?? '')) !== '') {
            $parts[] = trim((string)$row['remark']);
        }
        if ($append !== '') {
            $parts[] = $append;
        }
        return empty($parts) ? null : implode('；', $parts);
    }

    // 表格日期 + 12:00:00（业绩按天统计不受时分秒影响）
    private function dateTime(array $row): string
    {
        return $row['biz_date'] . ' 12:00:00';
    }

    // 金额格式化（去掉多余的 0 尾巴）
    private function fmt(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }
}
