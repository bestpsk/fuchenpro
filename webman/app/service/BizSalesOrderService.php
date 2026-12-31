<?php

namespace app\service;

use app\model\BizSalesOrder;
use app\model\BizOrderItem;
use app\model\BizOrderItemPayment;
use app\model\BizCustomerPackage;
use app\model\BizPackageItem;
use app\model\BizCardItem;
use app\model\BizCustomerArchive;
use app\model\BizRepaymentRecord;
use app\model\BizOperationRecord;
use app\model\BizOrderRefund;
use app\model\BizOrderRefundItem;
use app\model\BizPlan;
use app\model\BizPlanOrder;
use app\service\BizCustomerArchiveService;
use app\service\BizPlanService;
use app\service\BizRepaymentService;
use app\service\DataScopeService;
use app\service\SysConfigService;
use support\Db;

/**
 * 销售订单服务层，处理订单的增删改查、审核、自动生成客户套餐和写入客户档案
 */
class BizSalesOrderService
{
    // 按条件分页查询销售订单列表
    public function selectOrderList($params = [])
    {
        $query = BizSalesOrder::query();
        if (!empty($params['customer_id'])) $query->where('customer_id', $params['customer_id']);
        if (!empty($params['order_no'])) $query->where('order_no', 'like', '%' . $params['order_no'] . '%');
        if (!empty($params['customer_name'])) $query->where('customer_name', 'like', '%' . $params['customer_name'] . '%');
        if (!empty($params['enterprise_id'])) $query->where('enterprise_id', $params['enterprise_id']);
        if (!empty($params['store_id'])) $query->where('store_id', $params['store_id']);
        if (isset($params['order_status']) && $params['order_status'] !== '') $query->where('order_status', $params['order_status']);
        if (isset($params['source_type']) && $params['source_type'] !== '') $query->where('source_type', $params['source_type']);
        if (!empty($params['creator_user_id'])) $query->where('creator_user_id', $params['creator_user_id']);
        // 销售人筛选：支持多销售人单据（salesperson_ids 逗号分隔）
        if (!empty($params['salesperson_id'])) $query->whereRaw('FIND_IN_SET(?, salesperson_ids)', [$params['salesperson_id']]);
        // 管理人筛选：支持多管理人单据（manager_ids 逗号分隔）
        if (!empty($params['manager_id'])) $query->whereRaw('FIND_IN_SET(?, manager_ids)', [$params['manager_id']]);
        if (!empty($params['dept_id'])) $query->where('dept_id', $params['dept_id']);
        if (isset($params['enterprise_audit_status']) && $params['enterprise_audit_status'] !== '') $query->where('enterprise_audit_status', $params['enterprise_audit_status']);
        if (isset($params['finance_audit_status']) && $params['finance_audit_status'] !== '') $query->where('finance_audit_status', $params['finance_audit_status']);
        // 退单状态筛选：支持单值('1'/'2'/'3')与逗号分隔多值('1,2'=全部退单流程中)，供财务-退单审核视图使用
        if (isset($params['refund_status']) && $params['refund_status'] !== '') {
            $refundStatusArr = array_values(array_filter(explode(',', strval($params['refund_status']))));
            if (count($refundStatusArr) === 1) {
                $query->where('refund_status', $refundStatusArr[0]);
            } elseif (!empty($refundStatusArr)) {
                $query->whereIn('refund_status', $refundStatusArr);
            }
        }
        if (!empty($params['start_date'])) $query->where('create_time', '>=', $params['start_date'] . ' 00:00:00');
        if (!empty($params['end_date'])) $query->where('create_time', '<=', $params['end_date'] . ' 23:59:59');
        if (!empty($params['login_user']) && !$params['login_user']->isAdmin()) {
            DataScopeService::applyParticipantScope($query, $params['login_user'], 'creator_user_id', 'salesperson_ids', 'manager_ids');
        }
        $pageNum = intval($params['page_num'] ?? 1);
        $pageSize = intval($params['page_size'] ?? 10);
        $result = $query->with('items')->orderBy('order_id', 'desc')->paginate($pageSize, ['*'], 'page', $pageNum);
        // 追加 has_trace 标记：开单订单存在还款/操作关联时前端显示「退单」隐藏「取消」
        $this->appendHasTraceFlag($result->getCollection());
        // 明细行补充卡项服务类型（门店操作/驻店操作）：混合订单前端展示分流标签
        $this->appendItemServiceType($result->getCollection());
        // 操作订单回填关联方案号/名称（审核与对账展示用）
        $planIds = $result->getCollection()->pluck('plan_id')->filter()->unique();
        if ($planIds->isNotEmpty()) {
            $planMap = BizPlan::whereIn('plan_id', $planIds)->get()->keyBy('plan_id');
            foreach ($result->getCollection() as $order) {
                $plan = $order->plan_id ? $planMap->get($order->plan_id) : null;
                if ($plan) {
                    $order->plan_no = $plan->plan_no;
                    $order->plan_name = $plan->plan_name;
                }
            }
        }
        // 退单审核视图：筛选退单状态时附带每单最新一条退单记录（申请金额/申请人/申请时间），不影响订单管理页现有查询
        if (isset($params['refund_status']) && $params['refund_status'] !== '') {
            $orderIds = $result->getCollection()->pluck('order_id')->toArray();
            if (!empty($orderIds)) {
                $refundMap = \app\model\BizOrderRefund::whereIn('order_id', $orderIds)
                    ->whereIn('status', ['0', '1', '2'])
                    ->orderBy('refund_id', 'desc')
                    ->get()
                    ->groupBy('order_id');
                foreach ($result->getCollection() as $order) {
                    $refunds = $refundMap->get($order->order_id);
                    if ($refunds && $refunds->isNotEmpty()) {
                        $order->refund = $refunds->first();
                    }
                }
            }
        }
        return $result;
    }

    // 根据ID查询销售订单详情，含明细列表

    public function selectOrderById($orderId)
    {
        $order = BizSalesOrder::with('items')->find($orderId);
        if ($order && $order->plan_id) {
            $plan = BizPlan::find($order->plan_id);
            if ($plan) {
                $order->plan_no = $plan->plan_no;
                $order->plan_name = $plan->plan_name;
            }
        }
        if ($order) {
            $this->appendItemServiceType([$order]);
        }
        return $order;
    }

    /**
     * 明细行补充卡项服务类型 service_type（1=门店操作/空，2=驻店操作）：混合订单前端展示分流标签
     */
    private function appendItemServiceType($orders)
    {
        $cardItemIds = [];
        foreach ($orders as $order) {
            foreach ($order->items ?? [] as $item) {
                if ($item->card_item_id) $cardItemIds[] = $item->card_item_id;
            }
        }
        if (empty($cardItemIds)) return;
        $serviceTypeMap = BizCardItem::whereIn('card_item_id', array_unique($cardItemIds))->pluck('service_type', 'card_item_id');
        foreach ($orders as $order) {
            foreach ($order->items ?? [] as $item) {
                $item->service_type = $item->card_item_id ? ($serviceTypeMap[$item->card_item_id] ?? null) : null;
            }
        }
    }

    public function generateOrderNo()
    {
        $date = date('Ymd');
        $key = 'order_no:' . $date;
        // Redis 原子自增为主序列；命中已存在单号（并发/重启导致序列落后）时向后重试
        for ($retry = 0; $retry < 5; $retry++) {
            $seq = \support\Redis::incr($key);
            \support\Redis::expire($key, 86400);
            $orderNo = 'SO' . $date . str_pad($seq, 4, '0', STR_PAD_LEFT);
            if (!BizSalesOrder::where('order_no', $orderNo)->exists()) {
                return $orderNo;
            }
        }

        // 重试仍冲突：以库内当天最大序号 + 重试次数兜底，并同步 Redis
        $lastOrder = BizSalesOrder::where('order_no', 'like', 'SO' . $date . '%')
            ->orderBy('order_id', 'desc')
            ->first();
        $lastSeq = $lastOrder ? intval(substr($lastOrder->order_no, -4)) : 0;
        $seq = $lastSeq + $retry + 1;
        \support\Redis::set($key, $seq);
        \support\Redis::expire($key, 86400);
        return 'SO' . $date . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    // 新增销售订单，生成订单编号并创建明细

    public function insertOrder($data, $items = [])
    {
        return Db::transaction(function () use ($data, $items) {
            // 防注入：订单状态/审核状态/退款字段/来源类型不允许客户端指定（新建订单一律走默认审核流程）
            foreach (['order_status', 'enterprise_audit_status', 'finance_audit_status', 'refund_status', 'refund_amount', 'source_type'] as $forbidden) {
                unset($data[$forbidden]);
            }
            // 支持外部传入单号（重新开单：原单号-R{n}），默认自动生成
            $data['order_no'] = $data['order_no'] ?? $this->generateOrderNo();
            // 支持前端传入的开单时间，默认当前时间
            if (empty($data['order_time'])) {
                $data['order_time'] = date('Y-m-d H:i:s');
            }
            $data['create_time'] = $data['order_time'];
            $data['enterprise_audit_status'] = '0';
            $data['finance_audit_status'] = '0';

            $dealAmount = '0';
            $paidAmount = '0';

            // 读取业务配置
            $quantityEditable = SysConfigService::getConfigValue('biz.sales.packageQuantityEditable', 'true') !== 'false';
            $dealAmountEditable = SysConfigService::getConfigValue('biz.sales.packageDealAmountEditable', 'true') !== 'false';
            $paidAmountEditable = SysConfigService::getConfigValue('biz.sales.packagePaidAmountEditable', 'true') !== 'false';
            $allowOwed = SysConfigService::getConfigValue('biz.sales.allowOwed', 'true') !== 'false';

            // 预加载关联的卡项，避免循环内逐条查询（N+1）
            $cardItemIds = [];
            foreach ($items as $item) {
                $cid = $item['card_item_id'] ?? $item['cardItemId'] ?? null;
                if (!empty($cid)) {
                    $cardItemIds[] = $cid;
                }
            }
            $cardItemMap = BizCardItem::whereIn('card_item_id', $cardItemIds ?: [0])->get()->keyBy('card_item_id');

            $convertedItems = [];
            foreach ($items as $item) {
                $validDetails = [];
                // 配置校验：如果品项关联了卡项，检查是否允许修改次数/金额
                $cardItemId = $item['card_item_id'] ?? $item['cardItemId'] ?? null;
                if (!empty($cardItemId)) {
                    $cardItem = $cardItemMap->get($cardItemId);
                    if ($cardItem) {
                        $itemQuantity = intval($item['count'] ?? $item['quantity'] ?? 1);
                        $itemDealAmount = floatval($item['price'] ?? $item['deal_amount'] ?? $item['dealPrice'] ?? 0);
                        $itemPaidAmount = floatval($item['paid_amount'] ?? $item['paidAmount'] ?? 0);
                        // 如果不允许修改次数，校验提交的次数是否与默认次数一致
                        if (!$quantityEditable && $itemQuantity != $cardItem->default_quantity) {
                            throw new \Exception('系统配置不允许修改套餐次数');
                        }
                        // 如果不允许修改成交金额，校验提交的成交金额是否与单次价×次数一致
                        if (!$dealAmountEditable) {
                            $defaultQty = intval($cardItem->default_quantity ?: 1);
                            $unitPrice = $defaultQty > 0 ? floatval($cardItem->suggested_price) / $defaultQty : 0;
                            $expectedDealAmount = round($unitPrice * $itemQuantity, 2);
                            if (abs($itemDealAmount - $expectedDealAmount) > 0.01) {
                                throw new \Exception('系统配置不允许修改套餐成交金额');
                            }
                        }
                        // 如果不允许修改实付金额，校验提交的实付金额是否与成交金额一致
                        if (!$paidAmountEditable && $itemPaidAmount != $itemDealAmount) {
                            throw new \Exception('系统配置不允许修改套餐实付金额');
                        }
                    }
                }

                $itemPaymentMethod = $item['payment_method'] ?? $item['paymentMethod'] ?? 'cash';
                $paymentDetails = $item['payment_details'] ?? $item['paymentDetails'] ?? null;
                $paymentDetailsJson = null;
                $quantity = intval($item['count'] ?? $item['quantity'] ?? 1);
                $itemDealAmount = floatval($item['price'] ?? $item['deal_amount'] ?? $item['dealPrice'] ?? 0);

                // 处理付款拆分明细
                if (!empty($paymentDetails)) {
                    $details = is_string($paymentDetails) ? json_decode($paymentDetails, true) : $paymentDetails;
                    if (is_array($details)) {
                        // 归一化：耗卡固定槽位1-3、赠送最多1个（超限报错，旧数据按出现顺序补槽位）
                        $validDetails = $this->normalizePaymentDetails($details);
                        $detailSum = array_sum(array_column($validDetails, 'amount'));
                        $itemPaidAmount = $detailSum;
                        $itemOwedAmount = $itemDealAmount - $detailSum;
                        $paymentDetailsJson = json_encode($validDetails, JSON_UNESCAPED_UNICODE);
                        // 取金额最大的方式作为主付款方式（用于列表展示）
                        usort($validDetails, fn($a, $b) => $b['amount'] <=> $a['amount']);
                        $itemPaymentMethod = $validDetails[0]['method'] ?? 'cash';
                    } else {
                        $itemPaidAmount = floatval($item['paid_amount'] ?? $item['paidAmount'] ?? 0);
                        $itemOwedAmount = $itemDealAmount - $itemPaidAmount;
                    }
                } else {
                    // 兼容旧逻辑：单一付款方式
                    if ($itemPaymentMethod === 'gift') {
                        $item['price'] = 0;
                        $item['deal_amount'] = 0;
                        $item['paid_amount'] = 0;
                        $item['paidAmount'] = 0;
                        $item['dealPrice'] = 0;
                        $itemDealAmount = 0;
                    }
                    $itemPaidAmount = floatval($item['paid_amount'] ?? $item['paidAmount'] ?? 0);
                    $itemOwedAmount = $itemDealAmount - $itemPaidAmount;
                    // 构建单一付款方式的子表记录（amount>0 时才记录；耗卡记槽位1）
                    if ($itemPaymentMethod && $itemPaidAmount > 0) {
                        $entry = ['method' => $itemPaymentMethod, 'amount' => $itemPaidAmount];
                        if ($itemPaymentMethod === 'card') {
                            $entry['slot'] = 1;
                        }
                        $validDetails = [$entry];
                    }
                }

                // 欠款开关校验
                if (!$allowOwed && $itemOwedAmount > 0.01) {
                    throw new \Exception('系统配置不允许欠款，实付金额必须等于成交金额');
                }
                // 付款金额防超额：实付合计不能超过成交金额（防负欠款脏数据）
                if ($itemPaidAmount - $itemDealAmount > 0.01) {
                    throw new \Exception('品项【' . ($item['item_name'] ?? $item['product_name'] ?? '') . '】付款金额合计（' . $itemPaidAmount . '）不能超过成交金额（' . $itemDealAmount . '）');
                }

                $unitPrice = $quantity > 0 ? round($itemDealAmount / $quantity, 2) : 0;

                $convertedItem = [
                    'card_item_id' => $item['card_item_id'] ?? $item['cardItemId'] ?? null,
                    'product_name' => $item['item_name'] ?? $item['product_name'] ?? $item['productName'] ?? '',
                    'quantity' => $quantity,
                    'deal_amount' => $itemDealAmount,
                    'paid_amount' => $itemPaidAmount,
                    'unit_price' => $unitPrice,
                    'owed_amount' => $itemOwedAmount,
                    'payment_method' => $itemPaymentMethod,
                    'payment_details' => $paymentDetailsJson,
                    'remark' => $item['remark'] ?? null,
                    'create_time' => $data['order_time'],
                    '_valid_details' => $validDetails ?? []
                ];
                $convertedItems[] = $convertedItem;

                $dealAmount = bcadd($dealAmount, (string)$itemDealAmount, 2);
                $paidAmount = bcadd($paidAmount, (string)$itemPaidAmount, 2);
            }

            $data['deal_amount'] = $dealAmount;
            $data['paid_amount'] = $paidAmount;
            $data['owed_amount'] = bcsub($dealAmount, $paidAmount, 2);

            if (!isset($data['order_status'])) {
                $data['order_status'] = '0';
            }

            $order = BizSalesOrder::create($data);

            foreach ($convertedItems as $item) {
                $item['order_id'] = $order->order_id;
                $validDetails = $item['_valid_details'] ?? [];
                unset($item['_valid_details']);
                $createdItem = BizOrderItem::create($item);
                $this->saveItemPayments($createdItem->item_id, $validDetails);
            }

            if (!empty($convertedItems)) {
                $this->generatePackage($order, $convertedItems);
            }

            $archiveService = new BizCustomerArchiveService();
            $archiveResult = $archiveService->insertArchiveFromOrder($order, $convertedItems);
            if (!$archiveResult) {
                throw new \Exception('写入开单档案失败，请检查订单数据是否完整');
            }

            return $order;
        });
    }

    // 更新销售订单信息，按订单类型分发：开单/操作/还款订单各自维护关联数据

    public function updateOrder($data, $items = [])
    {
        return Db::transaction(function () use ($data, $items) {
            $order = BizSalesOrder::find($data['order_id']);
            if (!$order) {
                throw new \Exception('订单不存在');
            }
            // 方案占用锁（防历史双关脏数据绕过）：订单实付是方案配货基准，改单会漂移基准（仅开单订单）
            if ($order->source_type === '0' && BizPlanOrder::where('order_id', $order->order_id)->exists()) {
                throw new \Exception('订单已被订单方案占用，订单实付为方案配货基准，不可修改');
            }
            if (in_array($order->finance_audit_status, ['1', '2'])) {
                throw new \Exception('订单财务已审核，不可修改');
            }
            if ($order->enterprise_audit_status === '1') {
                throw new \Exception('企业审核已开启，请先关闭企业审核再修改订单');
            }
            if ($order->order_status === '4') {
                throw new \Exception('订单已取消，不可修改');
            }
            if ($order->order_status === '5') {
                throw new \Exception('订单已退款终结，不可修改');
            }
            if (in_array($order->refund_status, ['1', '2'])) {
                throw new \Exception('订单退单审核中，不可修改');
            }
            // 已发生退款（部分退/整单退）的订单不可再编辑：已退数量/金额挂在明细上，改数量会错乱
            if (floatval($order->refund_amount) > 0) {
                throw new \Exception('订单已发生退款（部分退款/已退款），不可修改');
            }

            // 操作/还款订单不可修改，请取消后重新开单（退单方案重构决策）
            if ($order->source_type === '2') {
                throw new \Exception('还款订单不可修改，请取消后重新还款');
            }
            if ($order->source_type === '1') {
                throw new \Exception('操作订单不可修改，请取消后重新开单');
            }

            // 开单订单：存在还款记录（任何状态，含已取消）或操作消耗痕迹时不可修改，须走退单流程
            if ($this->hasRepaymentOrOperationTrace($order)) {
                throw new \Exception('订单存在还款/操作记录，不可修改，请通过退单后重新开单');
            }
            if (empty($items)) {
                throw new \Exception('订单品项不能为空');
            }

            // 开单时间转 create_time（表内无 order_time 字段，与 insertOrder 行为一致）
            if (!empty($data['order_time'])) {
                $data['create_time'] = $data['order_time'];
            }
            unset($data['order_time']);

            $data['update_time'] = date('Y-m-d H:i:s');

            if (!empty($items)) {
                $dealAmount = '0';
                $paidAmount = '0';
                $allowOwed = SysConfigService::getConfigValue('biz.sales.allowOwed', 'true') !== 'false';
                // 配置校验与 insertOrder 口径一致，防止通过编辑接口绕过限制修改次数/金额
                $quantityEditable = SysConfigService::getConfigValue('biz.sales.packageQuantityEditable', 'true') !== 'false';
                $dealAmountEditable = SysConfigService::getConfigValue('biz.sales.packageDealAmountEditable', 'true') !== 'false';
                // 预加载关联的卡项，避免循环内逐条查询（N+1）
                $cardItemIds = [];
                foreach ($items as $item) {
                    $cid = $item['card_item_id'] ?? $item['cardItemId'] ?? null;
                    if (!empty($cid)) {
                        $cardItemIds[] = $cid;
                    }
                }
                $cardItemMap = BizCardItem::whereIn('card_item_id', $cardItemIds ?: [0])->get()->keyBy('card_item_id');
                foreach ($items as &$item) {
                    // 配置校验：如果品项关联了卡项，检查是否允许修改次数/金额
                    $cardItemId = $item['card_item_id'] ?? $item['cardItemId'] ?? null;
                    if (!empty($cardItemId)) {
                        $cardItem = $cardItemMap->get($cardItemId);
                        if ($cardItem) {
                            $itemQuantity = intval($item['quantity'] ?? $item['count'] ?? 1);
                            $itemDealAmount = floatval($item['deal_amount'] ?? $item['dealAmount'] ?? $item['price'] ?? 0);
                            // 如果不允许修改次数，校验提交的次数是否与默认次数一致
                            if (!$quantityEditable && $itemQuantity != $cardItem->default_quantity) {
                                throw new \Exception('系统配置不允许修改套餐次数');
                            }
                            // 如果不允许修改成交金额，校验提交的成交金额是否与单次价×次数一致
                            if (!$dealAmountEditable) {
                                $defaultQty = intval($cardItem->default_quantity ?: 1);
                                $unitPrice = $defaultQty > 0 ? floatval($cardItem->suggested_price) / $defaultQty : 0;
                                $expectedDealAmount = round($unitPrice * $itemQuantity, 2);
                                if (abs($itemDealAmount - $expectedDealAmount) > 0.01) {
                                    throw new \Exception('系统配置不允许修改套餐成交金额');
                                }
                            }
                        }
                    }
                    $validDetails = [];
                    $itemPaymentMethod = $item['payment_method'] ?? $item['paymentMethod'] ?? 'cash';
                    $paymentDetails = $item['payment_details'] ?? $item['paymentDetails'] ?? null;
                    $itemDealAmount = floatval($item['deal_amount'] ?? $item['dealAmount'] ?? 0);

                    // 处理付款拆分明细
                    if (!empty($paymentDetails)) {
                        $details = is_string($paymentDetails) ? json_decode($paymentDetails, true) : $paymentDetails;
                        if (is_array($details)) {
                            // 归一化：耗卡固定槽位1-3、赠送最多1个（超限报错，旧数据按出现顺序补槽位）
                            $validDetails = $this->normalizePaymentDetails($details);
                            $detailSum = array_sum(array_column($validDetails, 'amount'));
                            $item['paid_amount'] = $detailSum;
                            $item['owed_amount'] = $itemDealAmount - $detailSum;
                            $item['payment_details'] = json_encode($validDetails, JSON_UNESCAPED_UNICODE);
                            $item['_valid_details'] = $validDetails;
                            usort($validDetails, fn($a, $b) => $b['amount'] <=> $a['amount']);
                            $itemPaymentMethod = $validDetails[0]['method'] ?? 'cash';
                        }
                    } else {
                        if ($itemPaymentMethod === 'gift') {
                            $item['deal_amount'] = 0;
                            $item['paid_amount'] = 0;
                            $item['owed_amount'] = 0;
                            $item['unit_price'] = 0;
                            $itemDealAmount = 0;
                        }
                        $item['paid_amount'] = floatval($item['paid_amount'] ?? 0);
                        $item['owed_amount'] = $itemDealAmount - $item['paid_amount'];
                        // 构建单一付款方式的子表记录（amount>0 时才记录；耗卡记槽位1）
                        if ($itemPaymentMethod && $item['paid_amount'] > 0) {
                            $entry = ['method' => $itemPaymentMethod, 'amount' => $item['paid_amount']];
                            if ($itemPaymentMethod === 'card') {
                                $entry['slot'] = 1;
                            }
                            $validDetails = [$entry];
                            $item['_valid_details'] = $validDetails;
                        }
                    }

                    // 欠款开关校验
                    if (!$allowOwed && $item['owed_amount'] > 0.01) {
                        throw new \Exception('系统配置不允许欠款，实付金额必须等于成交金额');
                    }
                    // 付款金额防超额：实付合计不能超过成交金额（防负欠款脏数据）
                    if (floatval($item['paid_amount']) - floatval($item['deal_amount']) > 0.01) {
                        throw new \Exception('品项【' . ($item['product_name'] ?? '') . '】付款金额合计（' . $item['paid_amount'] . '）不能超过成交金额（' . $item['deal_amount'] . '）');
                    }

                    // 重算次数与单次价，避免重建明细时丢失
                    $item['quantity'] = intval($item['quantity'] ?? 1);
                    $item['unit_price'] = $item['quantity'] > 0 ? round(floatval($itemDealAmount) / $item['quantity'], 2) : 0;
                    $item['payment_method'] = $itemPaymentMethod;
                    $dealAmount = bcadd($dealAmount, (string)floatval($item['deal_amount'] ?? 0), 2);
                    $paidAmount = bcadd($paidAmount, (string)floatval($item['paid_amount'] ?? 0), 2);
                }
                unset($item);
                $data['deal_amount'] = $dealAmount;
                $data['paid_amount'] = $paidAmount;
                $data['owed_amount'] = bcsub($dealAmount, $paidAmount, 2);
            }

            $order = BizSalesOrder::find($data['order_id']);
            if (!$order) {
                throw new \Exception('订单不存在');
            }
            // 防注入：禁止通过编辑修改订单状态/审核状态/退款字段/来源类型/单号（绕过审核流程）
            foreach (['order_status', 'enterprise_audit_status', 'finance_audit_status', 'refund_status', 'refund_amount', 'source_type', 'order_no'] as $forbidden) {
                unset($data[$forbidden]);
            }
            $order->fill($data)->save();
            $result = true;

            if (!empty($items)) {
                // 级联删除子表记录
                $oldItemIds = BizOrderItem::where('order_id', $data['order_id'])->pluck('item_id')->toArray();
                if (!empty($oldItemIds)) {
                    BizOrderItemPayment::whereIn('item_id', $oldItemIds)->delete();
                }
                BizOrderItem::where('order_id', $data['order_id'])->delete();
                foreach ($items as $item) {
                    $item['order_id'] = $data['order_id'];
                    $item['create_time'] = date('Y-m-d H:i:s');
                    $validDetails = $item['_valid_details'] ?? [];
                    unset($item['_valid_details']);
                    $createdItem = BizOrderItem::create($item);
                    $this->saveItemPayments($createdItem->item_id, $validDetails);
                }

                // 同步更新客户套餐和套餐项（Bug-3 修复：避免订单编辑后套餐数据不一致）
                $this->syncPackageFromOrder($order->fresh(), $items);

                // 同步客户档案：删除旧开单档案并按最新订单数据重建
                BizCustomerArchive::where('source_type', '0')->where('source_id', $order->order_id)->delete();
                $archiveService = new BizCustomerArchiveService();
                $archiveService->insertArchiveFromOrder($order->fresh(), $items);
            }

            return $result;
        });
    }

    // 批量删除销售订单

    public function deleteOrderByIds($orderIds, $loginUser = null)
    {
        return Db::transaction(function () use ($orderIds, $loginUser) {
            // 行级数据范围：非管理员仅可删除可见用户创建的订单，防止越权删除
            $visibleUserIds = null;
            if ($loginUser && !$loginUser->isAdmin()) {
                $visibleUserIds = array_map('intval', DataScopeService::getVisibleUserIds($loginUser));
            }
            // 逐单校验：退单中/已退款终结/有还款操作痕迹的订单不可删除
            $orders = BizSalesOrder::whereIn('order_id', $orderIds)->get();
            foreach ($orders as $order) {
                if ($visibleUserIds !== null && !in_array(intval($order->creator_user_id), $visibleUserIds)) {
                    throw new \Exception('订单[' . $order->order_no . ']无权限删除');
                }
                if (in_array($order->refund_status, ['1', '2'])) {
                    throw new \Exception('订单[' . $order->order_no . ']退单审核中，不可删除');
                }
                if ($order->order_status === '5') {
                    throw new \Exception('订单[' . $order->order_no . ']已退款终结，不可删除');
                }
                // 已审核（企业已审/财务已审）的订单禁止物理删除，防止绕过取消流程导致营收记录凭空消失
                if (in_array($order->order_status, ['1', '2'])) {
                    throw new \Exception('订单[' . $order->order_no . ']已审核，不可删除，请先取消订单');
                }
                if ($order->source_type !== '1' && $order->source_type !== '2' && $this->hasRepaymentOrOperationTrace($order)) {
                    throw new \Exception('订单[' . $order->order_no . ']存在还款/操作记录，不可删除');
                }
                // 还款/操作订单：先走取消级联（回滚套餐消耗/还款记录处置/删除关联档案），避免孤儿还款记录与不回滚的套餐次数
                if ($order->source_type === '1' || $order->source_type === '2') {
                    $this->cancelOrder($order->order_id);
                }
            }
            // 级联删除子表记录
            $itemIds = BizOrderItem::whereIn('order_id', $orderIds)->pluck('item_id')->toArray();
            if (!empty($itemIds)) {
                BizOrderItemPayment::whereIn('item_id', $itemIds)->delete();
            }
            BizOrderItem::whereIn('order_id', $orderIds)->delete();
            // 级联清理客户套餐及套餐明细，避免删除订单后持卡明细残留孤儿套餐
            $packageIds = BizCustomerPackage::whereIn('order_id', $orderIds)->pluck('package_id')->toArray();
            if (!empty($packageIds)) {
                BizPackageItem::whereIn('package_id', $packageIds)->delete();
                BizCustomerPackage::whereIn('package_id', $packageIds)->delete();
            }
            // 级联清理关联的客户档案（source_type='0' 表示来源于销售开单）
            BizCustomerArchive::where('source_type', '0')
                ->whereIn('source_id', $orderIds)
                ->delete();
            return BizSalesOrder::whereIn('order_id', $orderIds)->delete();
        });
    }

    /**
     * 开单订单关闭审核前置校验（关审只服务于纯净草稿订单的改单/取消）：
     * ① 已被订单方案占用（biz_plan_order）：订单实付是方案配货基准，关审→改单会漂移基准，锁死；
     * ② 已发生退款（refund_amount>0）：关审会造成"未审核却带退款"残留态并留二次退缺口，锁死；
     * ③ 有还款/操作痕迹：生效事实不可回退，只能走退单流程冲销。
     * 仅对 source_type='0' 开单订单生效（钉死点6）：操作/还款订单（'1'/'2'）关审即回滚机制，不得拦截。
     */
    private function assertSalesOrderAuditClosable($order)
    {
        if ($order->source_type !== '0') {
            return;
        }
        if (BizPlanOrder::where('order_id', $order->order_id)->exists()) {
            throw new \Exception('订单已被订单方案占用，订单实付为方案配货基准，不可关闭审核');
        }
        if (floatval($order->refund_amount) > 0) {
            throw new \Exception('订单已发生退款，不可关闭审核（已生效退款不可回退为未审核态）');
        }
        if ($this->hasRepaymentOrOperationTrace($order)) {
            throw new \Exception('订单存在还款/操作记录，不可关闭审核，请走退单流程冲销');
        }
    }

    // 企业审核订单

    public function enterpriseAudit($orderId, $auditBy, $action = 'open')
    {
        return Db::transaction(function () use ($orderId, $auditBy, $action) {
            $order = BizSalesOrder::where('order_id', $orderId)->lockForUpdate()->first();
            if (!$order) {
                throw new \Exception('订单不存在');
            }

            if ($action === 'open') {
                if ($order->enterprise_audit_status === '1') {
                    throw new \Exception('订单已审核，不可重复审核');
                }
                // 已取消的订单不可再审核（避免取消后复活订单）
                if ($order->order_status === '4') {
                    throw new \Exception('订单已取消，不可审核');
                }
                if ($order->order_status === '5') {
                    throw new \Exception('订单已退款终结，不可审核');
                }
                if (in_array($order->refund_status, ['1', '2'])) {
                    throw new \Exception('订单退单审核中，不可进行订单审核');
                }
                return BizSalesOrder::where('order_id', $orderId)->update([
                    'enterprise_audit_status' => '1',
                    'enterprise_audit_by' => $auditBy,
                    'enterprise_audit_time' => date('Y-m-d H:i:s'),
                    'order_status' => '1'
                ]);
            } else {
                // 关闭企业审核
                if ($order->enterprise_audit_status !== '1') {
                    throw new \Exception('订单未审核，无法取消');
                }
                if ($order->finance_audit_status === '1') {
                    throw new \Exception('财务已审核，不能取消企业审核');
                }
                // 钉死点3：退单冻结期显式拦截（不依赖"先关财务才能关企业"的间接链）
                if (in_array($order->refund_status, ['1', '2'])) {
                    throw new \Exception('订单退单审核中，不可关闭审核');
                }
                $this->assertSalesOrderAuditClosable($order);
                return BizSalesOrder::where('order_id', $orderId)->update([
                    'enterprise_audit_status' => '0',
                    'enterprise_audit_by' => null,
                    'enterprise_audit_time' => null,
                    'order_status' => '0'
                ]);
            }
        });
    }

    // 财务审核订单；还款订单通过时联动还款记录审核与套餐扣款；action='close' 取消财务审核（回退至企业已审，还款联动回滚）
    public function financeAudit($orderId, $auditBy, $action = 'open')
    {
        return Db::transaction(function () use ($orderId, $auditBy, $action) {
            $order = BizSalesOrder::where('order_id', $orderId)->lockForUpdate()->first();
            if (!$order) throw new \Exception('订单不存在');

            if ($action === 'close') {
                // 取消财务审核：订单需修改时由财务关闭开关，回退至企业已审状态
                if ($order->finance_audit_status !== '1') {
                    throw new \Exception('财务未审核，无法取消');
                }
                if (in_array($order->order_status, ['4', '5'])) {
                    throw new \Exception('订单已终结，不可取消财务审核');
                }
                if (in_array($order->refund_status, ['1', '2'])) {
                    throw new \Exception('订单退单审核中，不可取消财务审核');
                }
                // 开单订单关审加锁（方案占用/已退款/有痕迹禁止关审）；操作/还款订单放行走下方回滚
                $this->assertSalesOrderAuditClosable($order);
                $result = BizSalesOrder::where('order_id', $orderId)->update([
                    'finance_audit_status' => '0',
                    'finance_audit_by' => null,
                    'finance_audit_time' => null,
                    'order_status' => '1'
                ]);
                // 还款订单：回滚还款记录审核状态与套餐扣款
                if ($order->source_type === '2') {
                    $repayment = BizRepaymentRecord::where('repayment_order_id', $orderId)->lockForUpdate()->first();
                    if ($repayment && $repayment->status === '1') {
                        (new BizRepaymentService())->rollbackPackageOwedAmount($repayment->package_id, $repayment->repayment_amount);
                        BizRepaymentRecord::where('repayment_id', $repayment->repayment_id)->update([
                            'status' => '0',
                            'audit_by' => null,
                            'audit_time' => null,
                            'update_time' => date('Y-m-d H:i:s')
                        ]);
                    }
                }
                // 操作订单：回滚关联方案的操作消耗（企业余存），与财务审核通过时的扣减对称
                if ($order->source_type === '1' && !empty($order->plan_id)) {
                    $consumeTotal = $this->operationPlanConsumeTotal($orderId);
                    if ($consumeTotal > 0) {
                        (new BizPlanService())->rollbackOperationAmount($order->plan_id, $consumeTotal);
                    }
                }
                return ['result' => $result, 'msg' => null];
            }

            if ($order->enterprise_audit_status !== '1') throw new \Exception('订单未通过企业审核，无法财务审核');
            if ($order->finance_audit_status !== '0') throw new \Exception('订单财务审核状态异常，无法审核');
            // 已取消的订单不可再审核，避免取消后重新审核导致重复扣款
            if ($order->order_status === '4') throw new \Exception('订单已取消，无法财务审核');
            // 已退款终结的订单不可再审核
            if ($order->order_status === '5') throw new \Exception('订单已退款终结，无法财务审核');
            // 退单审核中的订单不可进行正常财务审核
            if (in_array($order->refund_status, ['1', '2'])) throw new \Exception('订单退单审核中，无法财务审核');
            $result = BizSalesOrder::where('order_id', $orderId)->update([
                'finance_audit_status' => '1',
                'finance_audit_by' => $auditBy,
                'finance_audit_time' => date('Y-m-d H:i:s'),
                'order_status' => '2'
            ]);

            // 还款订单：财务审核通过时完成还款记录审核并扣减套餐欠款
            if ($order->source_type === '2') {
                $repayment = BizRepaymentRecord::where('repayment_order_id', $orderId)->lockForUpdate()->first();
                if ($repayment) {
                    $now = date('Y-m-d H:i:s');
                    if ($repayment->status !== '1') {
                        BizRepaymentRecord::where('repayment_id', $repayment->repayment_id)->update([
                            'status' => '1',
                            'audit_by' => $auditBy,
                            'audit_time' => $now,
                            'update_time' => $now
                        ]);
                    }
                    // 套餐欠款不变式重算：owed = max(0, total_amount - paid)
                    (new BizRepaymentService())->updatePackageOwedAmount($repayment->package_id, $repayment->repayment_amount);
                }
            }

            // 操作订单：财务审核通过后扣减关联方案操作消耗（企业余存），允余存透支仅提示不拦截
            $msg = null;
            if ($order->source_type === '1' && !empty($order->plan_id)) {
                $consumeTotal = $this->operationPlanConsumeTotal($orderId);
                if ($consumeTotal > 0) {
                    $consumeRet = (new BizPlanService())->consumeOperationAmount($order->plan_id, $consumeTotal, $orderId);
                    if (!empty($consumeRet['overdraft'])) {
                        $plan = BizPlan::find($order->plan_id);
                        $msg = '财务审核通过，已扣减方案操作消耗 ' . $consumeTotal . ' 元；注意：方案【' . ($plan ? $plan->plan_name : $order->plan_id) . '】余存已透支，请关注';
                    }
                }
            }
            return ['result' => $result, 'msg' => $msg];
        });
    }

    /**
     * 操作订单可扣方案服务额度的消耗合计（扣减与回滚共用，保证对称）：
     * 仅驻店操作（service_type='2'）卡的持卡操作计入操作消耗；
     * 门店操作卡货品已随出货消耗（走发货消耗轨道），再扣操作消耗即重复扣减，故不计
     */
    private function operationPlanConsumeTotal($orderId)
    {
        return round(floatval(BizOperationRecord::query()
            ->from('biz_operation_record as r')
            ->join('biz_package_item as pi', 'pi.package_item_id', '=', 'r.package_item_id')
            ->join('biz_card_item as ci', 'ci.card_item_id', '=', 'pi.card_item_id')
            ->where('r.order_id', $orderId)
            ->where('r.operation_type', '0')
            ->where('ci.service_type', '2')
            ->sum('r.consume_amount')), 2);
    }

    /**
     * 取消订单，按 source_type 分支级联回滚：
     * '0' 开单：套餐置'3'、删开单档案（现状保持）；
     * '1' 操作：回滚套餐消耗、删操作记录、重建操作档案；
     * '2' 还款：回滚套餐欠款、还款记录置'2'、删还款档案。
     */
    public function cancelOrder($orderId)
    {
        return Db::transaction(function () use ($orderId) {
            $order = BizSalesOrder::find($orderId);
            if (!$order) return false;
            // 方案占用锁（防历史双关脏数据绕过）：订单实付是方案配货基准，取消会破坏方案基准（仅开单订单，不误伤操作/还款取消回滚）
            if ($order->source_type === '0' && BizPlanOrder::where('order_id', $orderId)->exists()) {
                throw new \Exception('订单已被订单方案占用，订单实付为方案配货基准，不可取消');
            }
            // 所有订单取消须双审核开关关闭（先关财务→再关企业→才可取消）
            if ($order->finance_audit_status === '1') {
                throw new \Exception('财务审核已开启，请先关闭财务审核再取消订单');
            }
            if ($order->enterprise_audit_status === '1') {
                throw new \Exception('企业审核已开启，请先关闭企业审核再取消订单');
            }
            // 已取消的订单不可重复取消
            if ($order->order_status === '4') return false;
            // 已退款终结的订单不可取消
            if ($order->order_status === '5') {
                throw new \Exception('订单已退款终结，不可取消');
            }
            // 退单审核中的订单不可取消
            if (in_array($order->refund_status, ['1', '2'])) {
                throw new \Exception('订单退单审核中，不可取消');
            }
            // 已发生退款（部分退）的订单不可直接取消：剩余部分请继续走退单流程
            if (floatval($order->refund_amount) > 0) {
                throw new \Exception('订单已发生部分退款，剩余部分请通过退单流程处理，不可直接取消');
            }

            // 开单订单：存在还款记录（任何状态）或操作消耗痕迹时不可取消，须走退单流程
            if ($order->source_type !== '1' && $order->source_type !== '2' && $this->hasRepaymentOrOperationTrace($order)) {
                throw new \Exception('订单存在还款/操作记录，不可取消，请通过退单后重新开单');
            }

            // 取消订单
            BizSalesOrder::where('order_id', $orderId)->update([
                'order_status' => '4',
                'update_time' => date('Y-m-d H:i:s')
            ]);

            if ($order->source_type === '1') {
                // 操作订单：回滚套餐消耗、删除操作记录、按分组重建操作档案
                $this->rollbackOperationOrderEffects($orderId);
            } elseif ($order->source_type === '2') {
                // 还款订单：还款记录置'2'、删除还款档案
                $repayment = BizRepaymentRecord::where('repayment_order_id', $orderId)->lockForUpdate()->first();
                if ($repayment) {
                    if ($repayment->status === '1') {
                        // 已审核还款须先关财务审核（联动回滚欠款）→关企业审核→再取消
                        throw new \Exception('已审核还款不可直接取消，请先关闭该还款订单的财务审核开关');
                    }
                    BizRepaymentRecord::where('repayment_id', $repayment->repayment_id)->update([
                        'status' => '2',
                        'update_time' => date('Y-m-d H:i:s')
                    ]);
                    // 删除还款档案（兼容 repayment_id 与 order_id 两种定位）
                    BizCustomerArchive::where('source_type', '2')
                        ->whereIn('source_id', [$repayment->repayment_id, $orderId])
                        ->delete();
                }
            } else {
                // 开单订单：将关联的客户套餐置为已取消（status='3'）
                // 注意：已被消耗的套餐项（used_quantity>0）不回滚，避免影响已发生的操作记录
                BizCustomerPackage::where('order_id', $orderId)
                    ->where('status', '1')
                    ->update([
                        'status' => '3',
                        'update_time' => date('Y-m-d H:i:s')
                    ]);

                // 级联清理：删除开单时生成的客户档案（source_type='0' 开单来源）
                BizCustomerArchive::where('source_type', '0')
                    ->where('source_id', $orderId)
                    ->delete();
            }

            return true;
        });
    }

    /**
     * 回滚操作订单的全部影响：套餐消耗回滚、方案操作消耗回滚、删除操作记录、按分组重建操作档案
     * （取消订单与操作订单退单共用）
     */
    private function rollbackOperationOrderEffects($orderId)
    {
        $records = BizOperationRecord::where('order_id', $orderId)->get();
        // 安全兜底：若级联发生在财务已审状态（扣减仍在生效），先回滚方案操作消耗再删记录，
        // 避免操作记录删除后失去扣减凭证；正常取消路径要求双审已关，扣减已在关财务审核时回滚，此处不重复回滚
        $order = BizSalesOrder::find($orderId);
        if ($order && $order->source_type === '1' && $order->finance_audit_status === '1' && !empty($order->plan_id)) {
            $consumeTotal = $this->operationPlanConsumeTotal($orderId);
            if ($consumeTotal > 0) {
                (new BizPlanService())->rollbackOperationAmount($order->plan_id, $consumeTotal);
            }
        }
        $archiveGroups = [];
        foreach ($records as $record) {
            if ($record->operation_type === '0' && !empty($record->package_item_id)) {
                $this->rollbackPackageConsumption($record->package_item_id, intval($record->operation_quantity ?? 0));
            }
            $archiveGroups[$record->customer_id . '|' . $record->operation_date . '|' . ($record->operator_user_id ?? 0)] = [
                'customer_id' => $record->customer_id,
                'operation_date' => $record->operation_date,
                'operator_user_id' => $record->operator_user_id ?? 0
            ];
        }
        $recordIds = $records->pluck('record_id')->toArray();
        BizOperationRecord::where('order_id', $orderId)->delete();
        // 删除该订单直接生成的操作档案（兼容 order_id 与历史 record_id 定位）
        BizCustomerArchive::where('source_type', '1')
            ->whereIn('source_id', array_merge([$orderId], $recordIds ?: [0]))
            ->delete();
        // 按分组重建合并档案（同客户同天同操作人的其他记录不受影响）
        foreach ($archiveGroups as $group) {
            $this->rebuildOperationArchiveGroup($group['customer_id'], $group['operation_date'], $group['operator_user_id']);
        }
    }

    /**
     * 回滚套餐项目消耗（取消/编辑操作订单时调用），并恢复套餐用完状态
     */
    private function rollbackPackageConsumption($packageItemId, $quantity)
    {
        if ($quantity <= 0) return;
        $item = BizPackageItem::where('package_item_id', $packageItemId)->lockForUpdate()->first();
        if (!$item) return;

        $newUsed = max(0, intval($item->used_quantity) - $quantity);
        $remaining = max(0, intval($item->total_quantity) - $newUsed);
        BizPackageItem::where('package_item_id', $packageItemId)->update([
            'used_quantity' => $newUsed,
            'remaining_quantity' => $remaining
        ]);

        // 套餐恢复：有剩余次数且套餐已用完（status='2'）时恢复为使用中
        if ($remaining > 0 && $item->package_id) {
            BizCustomerPackage::where('package_id', $item->package_id)
                ->where('status', '2')
                ->update(['status' => '1', 'update_time' => date('Y-m-d H:i:s')]);
        }
    }

    /**
     * 按分组（同客户同天同操作人）重建操作合并档案：
     * 删除该分组现有档案后，从剩余操作记录逐条重建
     * （同时供操作记录删除服务复用）
     */
    public function rebuildOperationArchiveGroup($customerId, $date, $operatorUserId)
    {
        if (!$customerId || !$date) return;

        // 删除该分组的合并档案（与 insertArchiveFromOperation 的合并定位规则一致）
        BizCustomerArchive::where('source_type', '1')
            ->where('customer_id', $customerId)
            ->where('archive_date', $date)
            ->where('operator_user_id', $operatorUserId)
            ->delete();

        // 从剩余记录重建
        $remaining = BizOperationRecord::where('customer_id', $customerId)
            ->where('operation_date', $date)
            ->where('operator_user_id', $operatorUserId)
            ->get();
        if ($remaining->isEmpty()) return;

        $archiveService = new BizCustomerArchiveService();
        foreach ($remaining as $r) {
            try {
                $archiveService->insertArchiveFromOperation($r);
            } catch (\Throwable $e) {
                \support\Log::error('重建操作档案失败: ' . $e->getMessage(), ['record_id' => $r->record_id]);
            }
        }
    }

    public function generatePackage($order, $items)
    {
        if (empty($items)) return;

        $packageNo = $this->generatePackageNo();
        $packageName = !empty($order->package_name) ? $order->package_name : ($order->customer_name . ' ' . date('Y-m-d') . ' 持卡记录');

        $paidAmount = 0;
        foreach ($items as $item) {
            $paidAmount += floatval($item['paid_amount'] ?? 0);
        }
        $owedAmount = floatval($order->deal_amount) - $paidAmount;

        $package = BizCustomerPackage::create([
            'package_no' => $packageNo,
            'customer_id' => $order->customer_id,
            'customer_name' => $order->customer_name,
            'order_id' => $order->order_id,
            'order_no' => $order->order_no,
            'enterprise_id' => $order->enterprise_id,
            'enterprise_name' => $order->enterprise_name ?? '',
            'store_id' => $order->store_id,
            'store_name' => $order->store_name ?? '',
            'package_name' => $packageName,
            'total_amount' => $order->deal_amount,
            'paid_amount' => $paidAmount,
            'owed_amount' => $owedAmount,
            'status' => '1',
            'remark' => $order->remark ?? null,
            'create_by' => $order->create_by,
            'create_time' => date('Y-m-d H:i:s')
        ]);

        foreach ($items as $item) {
            $quantity = intval($item['quantity'] ?? 1);
            $dealPrice = floatval($item['deal_amount'] ?? 0);
            $itemPaidAmount = floatval($item['paid_amount'] ?? 0);
            $itemOwedAmount = floatval($item['owed_amount'] ?? 0);
            $unitPrice = floatval($item['unit_price'] ?? ($quantity > 0 ? round($dealPrice / $quantity, 2) : 0));
            BizPackageItem::create([
                'package_id' => $package->package_id,
                'card_item_id' => $item['card_item_id'] ?? null,
                'product_name' => $item['product_name'],
                'unit_price' => $unitPrice,
                'plan_price' => floatval($item['plan_price'] ?? $dealPrice),
                'deal_price' => $dealPrice,
                'paid_amount' => $itemPaidAmount,
                'owed_amount' => $itemOwedAmount,
                'total_quantity' => $quantity,
                'used_quantity' => 0,
                'remaining_quantity' => $quantity,
                'remark' => $item['remark'] ?? null
            ]);
        }
    }

    /**
     * 归一化付款拆分明细：耗卡固定槽位1-3（旧数据无slot按出现顺序补位），赠送最多1个、耗卡最多3个
     * @param array $details 原始明细 [['method'=>'card','amount'=>500,'slot'=>1],...]
     * @return array 归一化后的明细（耗卡行必带 slot，现金/赠送不带）
     */
    private function normalizePaymentDetails($details)
    {
        $valid = [];
        foreach ($details as $d) {
            $method = $d['method'] ?? $d['paymentMethod'] ?? '';
            $amount = floatval($d['amount'] ?? 0);
            if ($method && $amount > 0) {
                $entry = ['method' => $method, 'amount' => $amount];
                if ($method === 'card' && isset($d['slot']) && $d['slot'] !== '') {
                    $entry['slot'] = intval($d['slot']);
                }
                $valid[] = $entry;
            }
        }

        // 耗卡槽位校验：显式槽位必须唯一且在1-3内；缺失槽位按出现顺序补最小空闲位
        $usedSlots = [];
        foreach ($valid as $v) {
            if ($v['method'] !== 'card' || !isset($v['slot'])) {
                continue;
            }
            if ($v['slot'] < 1 || $v['slot'] > 3) {
                throw new \Exception('耗卡槽位仅支持1-3，请检查付款明细');
            }
            if (isset($usedSlots[$v['slot']])) {
                throw new \Exception('耗卡槽位重复，请检查付款明细');
            }
            $usedSlots[$v['slot']] = true;
        }
        foreach ($valid as $i => $v) {
            if ($v['method'] === 'card' && !isset($v['slot'])) {
                $next = 1;
                while (isset($usedSlots[$next])) {
                    $next++;
                }
                $valid[$i]['slot'] = $next;
                $usedSlots[$next] = true;
            }
        }

        // 数量上限：耗卡最多3个（不同卡种分槽位消耗）、赠送最多1个
        $cardCount = 0;
        $giftCount = 0;
        foreach ($valid as $v) {
            if ($v['method'] === 'card') $cardCount++;
            elseif ($v['method'] === 'gift') $giftCount++;
        }
        if ($cardCount > 3) {
            throw new \Exception('耗卡最多3个，请检查付款明细');
        }
        if ($giftCount > 1) {
            throw new \Exception('赠送最多1个，请检查付款明细');
        }
        return $valid;
    }

    /**
     * 保存订单明细的付款方式子表记录（订单服务内部与历史数据导入共用）
     * 付款拆分双写主从：biz_order_item_payment 表是统计查询主数据（HomeStats/EnterpriseStats 按方式/槽位聚合），
     * biz_order_item.payment_details JSON 仅作列表展示快照；两处由同一事务维护，勿单改其一
     * @param int $itemId 订单明细ID
     * @param array $validDetails 付款方式明细 [['method'=>'cash','amount'=>1000],...]（耗卡行可带 slot）
     */
    public function saveItemPayments($itemId, $validDetails)
    {
        if (empty($validDetails) || !is_array($validDetails)) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $insertPayments = [];
        foreach ($validDetails as $d) {
            $method = $d['method'] ?? '';
            $amount = floatval($d['amount'] ?? 0);
            if ($method && $amount > 0) {
                $insertPayments[] = [
                    'item_id' => $itemId,
                    'method' => $method,
                    'slot' => $method === 'card' ? (intval($d['slot'] ?? 0) ?: null) : null,
                    'amount' => $amount,
                    'create_time' => $now
                ];
            }
        }
        if (!empty($insertPayments)) {
            BizOrderItemPayment::insert($insertPayments);
        }
    }

    private function generatePackageNo()
    {
        $date = date('Ymd');
        $key = 'package_no:' . $date;
        $seq = \support\Redis::incr($key);
        \support\Redis::expire($key, 86400);

        // 兜底：检查数据库中是否已存在该套餐编号
        $packageNo = 'PK' . $date . str_pad($seq, 4, '0', STR_PAD_LEFT);
        $exists = BizCustomerPackage::where('package_no', $packageNo)->exists();
        if ($exists) {
            $lastPackage = BizCustomerPackage::where('package_no', 'like', 'PK' . $date . '%')
                ->orderBy('package_id', 'desc')
                ->first();
            if ($lastPackage) {
                $lastSeq = intval(substr($lastPackage->package_no, -4));
                $seq = $lastSeq + 1;
                \support\Redis::set($key, $seq);
                \support\Redis::expire($key, 86400);
            }
            $packageNo = 'PK' . $date . str_pad($seq, 4, '0', STR_PAD_LEFT);
        }

        return $packageNo;
    }

    /**
     * 订单编辑后同步更新客户套餐和套餐项
     * 注意：若套餐已有消耗（used_quantity>0）则禁止编辑，避免数据不一致
     */
    private function syncPackageFromOrder($order, $items)
    {
        $package = BizCustomerPackage::where('order_id', $order->order_id)->first();
        if (!$package) {
            // 没有关联套餐（可能订单创建时未生成），调用 generatePackage 创建
            $this->generatePackage($order, $items);
            return;
        }

        // 已取消的套餐不处理
        if ($package->status === '3') {
            return;
        }

        // 检查套餐是否已被消耗，已消耗则禁止编辑
        $hasConsumed = BizPackageItem::where('package_id', $package->package_id)
            ->where('used_quantity', '>', 0)
            ->exists();
        if ($hasConsumed) {
            throw new \Exception('套餐已被消耗，不可修改订单品项');
        }

        // 删除旧的套餐项
        BizPackageItem::where('package_id', $package->package_id)->delete();

        // 重新生成套餐项
        $paidAmount = 0;
        foreach ($items as $item) {
            $quantity = intval($item['quantity'] ?? 1);
            $dealPrice = floatval($item['deal_amount'] ?? 0);
            $itemPaidAmount = floatval($item['paid_amount'] ?? 0);
            $itemOwedAmount = floatval($item['owed_amount'] ?? ($dealPrice - $itemPaidAmount));
            $unitPrice = floatval($item['unit_price'] ?? ($quantity > 0 ? round($dealPrice / $quantity, 2) : 0));
            BizPackageItem::create([
                'package_id' => $package->package_id,
                'card_item_id' => $item['card_item_id'] ?? null,
                'product_name' => $item['product_name'] ?? '',
                'unit_price' => $unitPrice,
                'plan_price' => floatval($item['plan_price'] ?? $dealPrice),
                'deal_price' => $dealPrice,
                'paid_amount' => $itemPaidAmount,
                'owed_amount' => $itemOwedAmount,
                'total_quantity' => $quantity,
                'used_quantity' => 0,
                'remaining_quantity' => $quantity,
                'remark' => $item['remark'] ?? null
            ]);
            $paidAmount += $itemPaidAmount;
        }

        // 更新套餐总额
        $package->total_amount = $order->deal_amount;
        $package->paid_amount = $paidAmount;
        $package->owed_amount = floatval($order->deal_amount) - $paidAmount;
        $package->update_time = date('Y-m-d H:i:s');
        $package->save();
    }

    // ==================== 退单流程（痕迹拦截 + 双审终结） ====================

    /**
     * 判断开单订单是否存在还款/操作痕迹（任何状态，含已取消的还款记录）
     * 有痕迹的订单不可修改/取消，必须通过退单流程终结后重新开单
     */
    private function hasRepaymentOrOperationTrace($order)
    {
        // 任何状态的还款记录（含已取消）
        if (BizRepaymentRecord::where('order_id', $order->order_id)->exists()) {
            return true;
        }
        // 套餐消耗或操作记录
        $package = BizCustomerPackage::where('order_id', $order->order_id)->first();
        if ($package) {
            if (BizPackageItem::where('package_id', $package->package_id)->where('used_quantity', '>', 0)->exists()) {
                return true;
            }
            if (BizOperationRecord::where('package_id', $package->package_id)->exists()) {
                return true;
            }
        }
        return false;
    }

    /**
     * 批量为订单列表追加 has_trace 标记（开单订单是否存在还款/操作关联）
     * 批量查询避免逐单 N+1；操作/还款订单恒为 false（自身即可直接取消）
     */
    private function appendHasTraceFlag($orders)
    {
        if ($orders->isEmpty()) return;
        $salesOrderIds = $orders->filter(fn ($o) => $o->source_type === '0')->pluck('order_id')->toArray();
        $traceOrderIds = [];
        if (!empty($salesOrderIds)) {
            // 任何状态的还款记录（含已取消）
            $traceOrderIds = BizRepaymentRecord::whereIn('order_id', $salesOrderIds)
                ->pluck('order_id')->toArray();
            // 套餐消耗或操作记录
            $packages = BizCustomerPackage::whereIn('order_id', $salesOrderIds)->get(['package_id', 'order_id']);
            $pkgOrderMap = $packages->pluck('order_id', 'package_id')->toArray();
            $packageIds = array_keys($pkgOrderMap);
            if (!empty($packageIds)) {
                $consumedPkgIds = BizPackageItem::whereIn('package_id', $packageIds)
                    ->where('used_quantity', '>', 0)->pluck('package_id')->toArray();
                $opPkgIds = BizOperationRecord::whereIn('package_id', $packageIds)
                    ->pluck('package_id')->toArray();
                foreach (array_merge($consumedPkgIds, $opPkgIds) as $pkgId) {
                    if (isset($pkgOrderMap[$pkgId])) {
                        $traceOrderIds[] = $pkgOrderMap[$pkgId];
                    }
                }
            }
            $traceOrderIds = array_flip(array_unique($traceOrderIds));
        }
        foreach ($orders as $order) {
            $order->has_trace = $order->source_type === '0' && isset($traceOrderIds[$order->order_id]);
        }
    }

    /**
     * 重新开单：基于已退款终结的开单订单复制生成新订单（参考.txt 规则六）
     * 单号：原单号-R{n}（已存在重开则递增）；based_return_id 关联生效退单ID；
     * 复制客户/企业/门店/套餐结构与品项（次数/金额），付款明细置空由用户编辑时重新填写。
     */
    public function reorder($orderId, $operator)
    {
        return Db::transaction(function () use ($orderId, $operator) {
            $order = BizSalesOrder::with('items')->find($orderId);
            if (!$order || $order->source_type !== '0') {
                throw new \Exception('仅开单订单支持重新开单');
            }
            if ($order->order_status !== '5') {
                throw new \Exception('仅已退款的订单支持重新开单');
            }
            // 关联最近一次已生效的退单记录（status '2'=已生效）
            $refund = BizOrderRefund::where('order_id', $orderId)->where('status', '2')
                ->orderBy('refund_id', 'desc')->first();
            if (!$refund) {
                throw new \Exception('未找到已生效的退单记录');
            }

            // 单号：原单号-R{n}，DB exists 探测防并发重号
            $seq = BizSalesOrder::where('order_no', 'like', $order->order_no . '-R%')->count();
            do {
                $seq++;
                $newOrderNo = $order->order_no . '-R' . $seq;
            } while (BizSalesOrder::where('order_no', $newOrderNo)->exists());

            // 复制品项（品项/次数/金额；付款明细置空重新填）
            $items = $order->items->map(fn ($i) => [
                'card_item_id' => $i->card_item_id,
                'product_name' => $i->product_name,
                'quantity' => intval($i->quantity ?? 0),
                'deal_amount' => floatval($i->deal_amount),
                'unit_price' => floatval($i->unit_price),
                'payment_details' => [],
            ])->toArray();

            $data = [
                'customer_id' => $order->customer_id,
                'customer_name' => $order->customer_name,
                'enterprise_id' => $order->enterprise_id,
                'enterprise_name' => $order->enterprise_name,
                'store_id' => $order->store_id,
                'store_name' => $order->store_name,
                'package_name' => $order->package_name,
                'store_dealer' => $order->store_dealer,
                'dept_id' => $order->dept_id,
                'dept_name' => $order->dept_name,
                'salesperson_ids' => $order->salesperson_ids,
                'salesperson_names' => $order->salesperson_names,
                'manager_ids' => $order->manager_ids,
                'manager_names' => $order->manager_names,
                'order_no' => $newOrderNo,
                'based_return_id' => $refund->refund_id,
                'remark' => '基于退单 ' . $refund->refund_id . ' 重新开单',
            ];
            $newOrder = $this->insertOrder($data, $items);
            return $newOrder->order_no;
        });
    }

    /**
     * 退单退款金额换算（仅开单订单支持退单）：
     * 默认退款额 = 已收金额(paid_amount + 累计已审核还款) - 已消耗价值(Σ 套餐项已用次数×单价)
     */
    public function calcRefundAmount($orderId)
    {
        $order = BizSalesOrder::with('items')->find($orderId);
        if (!$order) {
            throw new \Exception('订单不存在');
        }
        return $this->calcRefundAmountInternal($order);
    }

    /**
     * 换算内部实现（订单已加载，避免重复查询），返回 received/consumed/calc 与品项消耗明细
     * 铁律1：可退量 = 初始量 − 已核销量 − 已退款量；铁律4：退款金额=Σ(退数量×实付单价)，与权益减量同口径
     */
    private function calcRefundAmountInternal($order)
    {
        if ($order->source_type !== '0') {
            throw new \Exception('操作/还款订单不支持退单，请直接取消订单');
        }

        // 双开校验（退单=对已生效交易的冲销，前置=双审开启）：未生效订单走取消，不走退单
        if ($order->enterprise_audit_status !== '1' || $order->finance_audit_status !== '1') {
            if ($order->enterprise_audit_status === '1') {
                // 部分审核态（企业已审、财务未审）：定为未生效不可退，不落"能退一半"灰区
                throw new \Exception('订单未生效（企业已审、财务未审），不可退单：请先完成财务审核，或关闭企业审核后取消订单');
            }
            throw new \Exception('订单未生效（审核开关未开启），不可退单：未生效订单请直接取消');
        }

        // 开单订单：按套餐项已消耗次数换算
        $package = BizCustomerPackage::where('order_id', $order->order_id)->first();
        // 按 (card_item_id|product_name) 分组累计套餐项已消耗次数（与订单品项镜像对齐）
        $usedMap = [];
        if ($package) {
            $packageItems = BizPackageItem::where('package_id', $package->package_id)->get();
            foreach ($packageItems as $pi) {
                $key = ($pi->card_item_id ?? 0) . '|' . $pi->product_name;
                $usedMap[$key] = ($usedMap[$key] ?? 0) + intval($pi->used_quantity ?? 0);
            }
        }

        $items = [];
        $consumedTotal = '0';
        $refundableTotal = '0';
        foreach ($order->items as $orderItem) {
            $key = ($orderItem->card_item_id ?? 0) . '|' . $orderItem->product_name;
            $usedQty = $usedMap[$key] ?? 0;
            $refundedQty = intval($orderItem->refunded_quantity ?? 0);
            $qty = intval($orderItem->quantity ?? 0);
            // 铁律1：可退量 = 初始量 − 已核销量 − 已退款量
            $refundableQty = max(0, $qty - $usedQty - $refundedQty);
            $unitPrice = floatval($orderItem->unit_price ?? 0);
            $consumedAmount = bcmul((string)$usedQty, (string)$unitPrice, 2);
            $consumedTotal = bcadd($consumedTotal, $consumedAmount, 2);
            $refundableTotal = bcadd($refundableTotal, bcmul((string)$refundableQty, (string)$unitPrice, 2), 2);
            $items[] = [
                'order_item_id' => $orderItem->item_id,
                'card_item_id' => $orderItem->card_item_id,
                'product_name' => $orderItem->product_name,
                'unit_price' => $unitPrice,
                'quantity' => $qty,
                'used_quantity' => $usedQty,
                'refunded_quantity' => $refundedQty,
                'refundable_quantity' => $refundableQty,
                'consumed_amount' => floatval($consumedAmount),
            ];
        }

        // 已收金额 = 首付(paid_amount) + 累计已审核还款（还款不回写源订单，需累加）
        $repayTotal = BizRepaymentRecord::where('order_id', $order->order_id)
            ->where('status', '1')
            ->sum('repayment_amount');
        $received = bcadd((string)$order->paid_amount, (string)$repayTotal, 2);
        // 已退款累计（铁律1 防超退）
        $refundedTotal = bcadd((string)$order->refund_amount, '0', 2);
        $calc = bccomp($received, $consumedTotal, 2) > 0 ? bcsub($received, $consumedTotal, 2) : '0';
        return [
            'source_type' => '0',
            'received_amount' => floatval($received),
            'consumed_amount' => floatval($consumedTotal),
            'calc_amount' => floatval($calc),
            'refunded_amount' => floatval($refundedTotal),
            'refundable_amount' => floatval($refundableTotal),
            'items' => $items,
        ];
    }

    /**
     * 申请退单：服务端重新换算（不信任前端金额），创建退单记录与明细快照，订单进入申请中
     * 支持部分退：$data['items'] = [{order_item_id, refund_quantity}]，缺省=全部可退数量（整单退）
     * 铁律1：可退量=初始−已核销−已退，逐品项校验防超退；铁律3：退单关联 order_item 明细行
     */
    public function applyRefund($orderId, $data, $applyBy)
    {
        return Db::transaction(function () use ($orderId, $data, $applyBy) {
            $order = BizSalesOrder::with('items')->where('order_id', $orderId)->lockForUpdate()->first();
            if (!$order) {
                throw new \Exception('订单不存在');
            }
            if (in_array($order->order_status, ['4', '5'])) {
                throw new \Exception('订单已取消或已退款，不可申请退单');
            }
            if (in_array($order->refund_status, ['1', '2'])) {
                throw new \Exception('订单已有进行中的退单申请，请先撤回或等待审核完成');
            }
            // 仅开单订单支持退单；操作/还款订单请直接取消（取消即还原消耗/欠款）
            if ($order->source_type !== '0') {
                throw new \Exception('操作/还款订单不支持退单，请直接取消订单');
            }

            $reason = trim($data['refund_reason'] ?? '');
            if ($reason === '') {
                throw new \Exception('退单原因不能为空');
            }
            if (mb_strlen($reason) > 500) {
                throw new \Exception('退单原因不能超过500字');
            }

            // 服务端重新换算（铁律1/4：可退量=初始−已核销−已退，退款金额=Σ(退数量×实付单价)）
            $calc = $this->calcRefundAmountInternal($order);

            // 部分退：前端传 items=[{order_item_id|orderItemId, refund_quantity|refundQuantity}]；缺省=全部可退数量（整单退）
            $requestItems = [];
            if (isset($data['items']) && is_array($data['items']) && !empty($data['items'])) {
                foreach ($data['items'] as $ri) {
                    $itemId = intval($ri['order_item_id'] ?? $ri['orderItemId'] ?? 0);
                    $qty = intval($ri['refund_quantity'] ?? $ri['refundQuantity'] ?? 0);
                    if ($itemId > 0) {
                        $requestItems[$itemId] = $qty;
                    }
                }
            }
            $refundItems = [];
            $refundAmount = '0';
            foreach ($calc['items'] as $item) {
                $refundQty = array_key_exists($item['order_item_id'], $requestItems)
                    ? $requestItems[$item['order_item_id']]
                    : $item['refundable_quantity'];
                if ($refundQty < 0) {
                    throw new \Exception('品项【' . $item['product_name'] . '】退数量不能为负数');
                }
                if ($refundQty > $item['refundable_quantity']) {
                    throw new \Exception('品项【' . $item['product_name'] . '】超出可退数量（可退 ' . $item['refundable_quantity'] . '，本次退 ' . $refundQty . '）：已核销/已退部分不可退');
                }
                if ($refundQty === 0) {
                    continue;
                }
                $itemRefund = bcmul((string)$refundQty, (string)$item['unit_price'], 2);
                $refundAmount = bcadd($refundAmount, $itemRefund, 2);
                $refundItems[] = $item + ['refund_quantity' => $refundQty, 'refund_amount' => floatval($itemRefund)];
            }

            // 铁律1 防超退：退款金额不超过「已收 − 已消耗 − 已退款」
            $maxRefundable = bcsub(bcsub((string)$calc['received_amount'], (string)$calc['consumed_amount'], 2), (string)$calc['refunded_amount'], 2);
            if (bccomp($maxRefundable, '0', 2) < 0) {
                $maxRefundable = '0';
            }
            if (bccomp($refundAmount, $maxRefundable, 2) > 0) {
                throw new \Exception('退款金额超出可退上限（可退 ' . $maxRefundable . '，本次申请 ' . $refundAmount . '）：已核销/已退部分不可退');
            }
            $refundAmount = round(floatval($refundAmount), 2);
            if ($refundAmount <= 0) {
                throw new \Exception('退款金额必须大于0（无剩余可退数量）');
            }

            $now = date('Y-m-d H:i:s');
            $refund = BizOrderRefund::create([
                'order_id' => $orderId,
                'received_amount' => $calc['received_amount'],
                'consumed_amount' => $calc['consumed_amount'],
                'calc_amount' => $refundAmount,
                'refund_amount' => $refundAmount,
                'refund_reason' => $reason,
                'status' => '0',
                'apply_by' => $applyBy,
                'apply_time' => $now,
                'create_time' => $now,
                'update_time' => $now,
            ]);

            // 明细快照（换算依据留档，铁律3：退单关联 order_item 明细行）
            foreach ($refundItems as $item) {
                BizOrderRefundItem::create([
                    'refund_id' => $refund->refund_id,
                    'order_item_id' => $item['order_item_id'],
                    'card_item_id' => $item['card_item_id'],
                    'product_name' => $item['product_name'],
                    'unit_price' => $item['unit_price'],
                    'quantity' => $item['quantity'],
                    'used_quantity' => $item['used_quantity'],
                    'consumed_amount' => $item['consumed_amount'],
                    'refund_quantity' => $item['refund_quantity'],
                    'refund_amount' => $item['refund_amount'],
                ]);
            }

            // 订单进入退单申请中
            BizSalesOrder::where('order_id', $orderId)->update([
                'refund_status' => '1',
                'update_time' => $now,
            ]);

            return $refund->refund_id;
        });
    }

    /**
     * 退单企业审核：退单 '0'申请中 → '1'企业已审，订单 refund_status → '2'
     */
    public function refundEnterpriseAudit($refundId, $auditBy, $loginUser = null)
    {
        return Db::transaction(function () use ($refundId, $auditBy, $loginUser) {
            $refund = BizOrderRefund::where('refund_id', $refundId)->lockForUpdate()->first();
            if (!$refund) {
                throw new \Exception('退单记录不存在');
            }
            if ($refund->status !== '0') {
                throw new \Exception('退单状态错误，仅申请中的退单可进行企业审核');
            }
            // 行级数据范围：非管理员仅可审核可见用户创建的订单退单，防止越权
            $order = BizSalesOrder::where('order_id', $refund->order_id)->first();
            if ($order && $loginUser && !$loginUser->isAdmin()) {
                $visibleUserIds = array_map('intval', DataScopeService::getVisibleUserIds($loginUser));
                if (!in_array(intval($order->creator_user_id), $visibleUserIds)) {
                    throw new \Exception('无权限审核该退单');
                }
            }
            $now = date('Y-m-d H:i:s');
            BizOrderRefund::where('refund_id', $refundId)->update([
                'status' => '1',
                'enterprise_audit_by' => $auditBy,
                'enterprise_audit_time' => $now,
                'update_time' => $now,
            ]);
            BizSalesOrder::where('order_id', $refund->order_id)->update([
                'refund_status' => '2',
                'update_time' => $now,
            ]);
            return true;
        });
    }

    /**
     * 退单财务审核（终审）：退单 '1' → '2'已生效，执行级联回滚，订单终结
     * 支持财务微调最终退款额（finalAmount ≤ 已收金额）
     */
    public function refundFinanceAudit($refundId, $auditBy, $finalAmount = null, $loginUser = null)
    {
        return Db::transaction(function () use ($refundId, $auditBy, $finalAmount, $loginUser) {
            $refund = BizOrderRefund::where('refund_id', $refundId)->lockForUpdate()->first();
            if (!$refund) {
                throw new \Exception('退单记录不存在');
            }
            if ($refund->status !== '1') {
                throw new \Exception('退单状态错误，仅企业已审的退单可进行财务审核');
            }
            $order = BizSalesOrder::where('order_id', $refund->order_id)->lockForUpdate()->first();
            if (!$order) {
                throw new \Exception('订单不存在');
            }
            if ($order->order_status === '5') {
                throw new \Exception('订单已退款终结，不可重复操作');
            }
            // 行级数据范围：非管理员仅可审核可见用户创建的订单退单，防止越权
            if ($loginUser && !$loginUser->isAdmin()) {
                $visibleUserIds = array_map('intval', DataScopeService::getVisibleUserIds($loginUser));
                if (!in_array(intval($order->creator_user_id), $visibleUserIds)) {
                    throw new \Exception('无权限审核该退单');
                }
            }

            // 财务微调最终退款额（铁律1：可退上限 = 已收 − 已核销 − 已退）
            $refundAmount = $refund->refund_amount;
            if ($finalAmount !== null && $finalAmount !== '') {
                $finalAmount = round(floatval($finalAmount), 2);
                if ($finalAmount <= 0) {
                    throw new \Exception('退款金额必须大于0');
                }
                $maxRefundable = bcsub(bcsub((string)$refund->received_amount, (string)$refund->consumed_amount, 2), (string)$order->refund_amount, 2);
                if (bccomp($maxRefundable, '0', 2) < 0) {
                    $maxRefundable = '0';
                }
                if ($finalAmount > floatval($maxRefundable) + 0.001) {
                    throw new \Exception('退款金额不能超过可退上限 ' . $maxRefundable . '（已收 ' . $refund->received_amount . ' − 已核销 ' . $refund->consumed_amount . ' − 已退 ' . $order->refund_amount . '）');
                }
                $refundAmount = $finalAmount;
            }
            $refundAmount = (float) bcadd((string)$refundAmount, '0', 2);

            $now = date('Y-m-d H:i:s');
            // 退单记录置已生效
            BizOrderRefund::where('refund_id', $refundId)->update([
                'status' => '2',
                'refund_amount' => $refundAmount,
                'finance_audit_by' => $auditBy,
                'finance_audit_time' => $now,
                'update_time' => $now,
            ]);

            // 按订单类型执行级联回滚并终结订单（部分退=核减继续用，整单退=终结）
            $this->executeRefundEffective($order, $refundAmount, $now, $refundId);

            // 返回生效后订单状态（'5'=整单退终结 / '2'=部分退继续生效），供调用方区分文案
            return BizSalesOrder::where('order_id', $order->order_id)->value('order_status');
        });
    }

    /**
     * 撤回退单：'0'申请中/'1'企业已审 → '3'已撤回，订单 refund_status 归 '0'（若此前已部分退款则恢复'4'；明细保留供追溯）
     */
    public function refundCancel($refundId)
    {
        return Db::transaction(function () use ($refundId) {
            $refund = BizOrderRefund::where('refund_id', $refundId)->lockForUpdate()->first();
            if (!$refund) {
                throw new \Exception('退单记录不存在');
            }
            if (!in_array($refund->status, ['0', '1'])) {
                throw new \Exception('仅申请中或企业已审的退单可撤回');
            }
            $now = date('Y-m-d H:i:s');
            BizOrderRefund::where('refund_id', $refundId)->update([
                'status' => '3',
                'update_time' => $now,
            ]);
            // 已发生过部分退款的订单恢复'4'（可再次申请退单），否则恢复'0'
            $order = BizSalesOrder::find($refund->order_id);
            $restoreStatus = ($order && floatval($order->refund_amount) > 0) ? '4' : '0';
            BizSalesOrder::where('order_id', $refund->order_id)->update([
                'refund_status' => $restoreStatus,
                'update_time' => $now,
            ]);
            return true;
        });
    }

    /**
     * 退单生效级联（仅开单订单，按参考.txt 规则）：
     * 部分退：按退单明细行核减持卡次数/金额，订单转「部分退款」继续可用（减量后继续用）；
     * 整单退（无可退数量剩余）：套餐作废+欠款清零+剩余次数清零，关联操作订单批量置'5'，订单终结'5'；
     * 两种情况都做方案额度回收（铁律4：退款金额与权益减量同口径）。
     * 档案与操作记录保留（快照留痕）。
     */
    private function executeRefundEffective($order, $refundAmount, $now, $refundId = null)
    {
        $orderId = $order->order_id;

        // 退单明细（铁律3：退数量挂在 order_item 行上）
        $refundItems = $refundId
            ? BizOrderRefundItem::where('refund_id', $refundId)->get()
            : collect();
        $refundQtyMap = [];
        foreach ($refundItems as $ri) {
            $refundQtyMap[intval($ri->order_item_id)] = ($refundQtyMap[intval($ri->order_item_id)] ?? 0) + intval($ri->refund_quantity);
        }

        // 累计已退（含本次），用于判定是否整单退完（铁律1：可退量=初始−已核销−已退）
        $refundedTotal = round(floatval($order->refund_amount) + floatval($refundAmount), 2);
        $package = BizCustomerPackage::where('order_id', $orderId)->first();
        $usedMap = [];
        if ($package) {
            foreach (BizPackageItem::where('package_id', $package->package_id)->get() as $pi) {
                $usedMap[($pi->card_item_id ?? 0) . '|' . $pi->product_name] = intval($pi->used_quantity);
            }
        }
        // 兼容历史退单记录（明细无退数量）：按整单退语义生效
        $legacyFullRefund = $refundItems->isNotEmpty() && $refundItems->sum('refund_quantity') == 0;
        $isFullRefund = true;
        if (!$legacyFullRefund) {
            foreach ($order->items as $orderItem) {
                $usedQty = $usedMap[($orderItem->card_item_id ?? 0) . '|' . $orderItem->product_name] ?? 0;
                $refundedQty = intval($orderItem->refunded_quantity) + ($refundQtyMap[intval($orderItem->item_id)] ?? 0);
                if ($refundedQty < intval($orderItem->quantity) - $usedQty) {
                    $isFullRefund = false;
                    break;
                }
            }
        }

        if ($order->source_type === '0') {
            if ($package) {
                if ($isFullRefund) {
                    // 整单退：套餐作废、欠款清零、剩余次数清零（不再作为备货/消耗依据）
                    BizCustomerPackage::where('package_id', $package->package_id)->update([
                        'status' => '3',
                        'owed_amount' => 0,
                        'update_time' => $now,
                    ]);
                    BizPackageItem::where('package_id', $package->package_id)->update([
                        'owed_amount' => 0,
                        'remaining_quantity' => 0,
                    ]);
                    // 关联操作订单批量终结（系统级联，不受审核开关规则约束）+ 操作记录标记退单来源
                    $opOrderIds = BizOperationRecord::where('package_id', $package->package_id)
                        ->whereNull('return_order_id')->pluck('order_id')->filter()->unique()->toArray();
                    if (!empty($opOrderIds)) {
                        BizSalesOrder::whereIn('order_id', $opOrderIds)->whereIn('order_status', ['0', '1', '2'])
                            ->whereNotIn('refund_status', ['1', '2'])
                            ->update(['order_status' => '5', 'refund_status' => '3', 'update_time' => $now]);
                    }
                    BizOperationRecord::where('package_id', $package->package_id)
                        ->whereNull('return_order_id')->update(['return_order_id' => $orderId]);
                } else {
                    // 部分退：按退单明细行核减次数与金额（权益减量与退款同口径），套餐继续可用
                    foreach ($refundItems as $ri) {
                        $refundQty = intval($ri->refund_quantity);
                        if ($refundQty <= 0) {
                            continue;
                        }
                        $pi = BizPackageItem::where('package_id', $package->package_id)
                            ->where('card_item_id', $ri->card_item_id)
                            ->where('product_name', $ri->product_name)
                            ->first();
                        if ($pi) {
                            $newTotal = max(0, intval($pi->total_quantity) - $refundQty);
                            $newRemaining = max(0, $newTotal - intval($pi->used_quantity));
                            BizPackageItem::where('package_item_id', $pi->package_item_id)->update([
                                'total_quantity' => $newTotal,
                                'remaining_quantity' => $newRemaining,
                            ]);
                        }
                    }
                    // 套餐金额同步核减（实付口径，与退款金额同源）；owed = max(0, total-paid) 不变式由还款服务维护
                    $newTotalAmount = max(0, round(floatval($package->total_amount) - floatval($refundAmount), 2));
                    $newPaidAmount = max(0, round(floatval($package->paid_amount) - floatval($refundAmount), 2));
                    BizCustomerPackage::where('package_id', $package->package_id)->update([
                        'total_amount' => $newTotalAmount,
                        'paid_amount' => $newPaidAmount,
                        'update_time' => $now,
                    ]);
                }
            }
            if ($isFullRefund) {
                // 有效还款记录（0/1）置'2'，对应还款订单终结为'5'（移出统计）
                $repayments = BizRepaymentRecord::where('order_id', $orderId)->whereIn('status', ['0', '1'])->get();
                foreach ($repayments as $repayment) {
                    BizRepaymentRecord::where('repayment_id', $repayment->repayment_id)->update([
                        'status' => '2',
                        'update_time' => $now,
                    ]);
                    if ($repayment->repayment_order_id) {
                        BizSalesOrder::where('order_id', $repayment->repayment_order_id)->update([
                            'order_status' => '5',
                            'refund_status' => '3',
                            'refund_amount' => (float) bcadd((string)$repayment->repayment_amount, '0', 2),
                            'update_time' => $now,
                        ]);
                    }
                }
            }
            // 开单/还款档案保留（真实历史：买过也退过）；操作记录保留（服务已发生，业绩留痕）

            // 品项累计已退回写（铁律1：可退量=初始−已核销−已退）
            foreach ($refundItems as $ri) {
                if (intval($ri->refund_quantity) <= 0) {
                    continue;
                }
                BizOrderItem::where('item_id', $ri->order_item_id)->update([
                    'refunded_quantity' => \support\Db::raw('refunded_quantity + ' . intval($ri->refund_quantity)),
                    'refunded_amount' => \support\Db::raw('refunded_amount + ' . round(floatval($ri->refund_amount), 2)),
                ]);
            }
        }

        // 方案额度回收（铁律4：退款金额与权益减量同口径，铁律2：走流水）
        // 不变量（钉死点5）：退款只回收方案额度（refund_recycled_amount 走流水），绝不回写 biz_sales_order.paid_amount。
        // 订单实付是订单方案 gift_amount 的配货基准，回写会导致 updatePlan 重算基准二次缩水、平账对不上。
        $planIds = BizPlanOrder::where('order_id', $orderId)->pluck('plan_id')->filter()->unique()->toArray();
        if (empty($planIds) && !empty($order->plan_id)) {
            $planIds = [intval($order->plan_id)];
        }
        $planService = new BizPlanService();
        foreach ($planIds as $planId) {
            $planService->recycleRefundAmount($planId, $refundAmount, $refundId,
                ($isFullRefund ? '订单整单退款回收' : '订单部分退款回收') . '，订单 ' . $order->order_no);
        }

        if ($isFullRefund) {
            // 主订单终结：置'5'已退款，审核开关永久锁定，只能重新开单
            BizSalesOrder::where('order_id', $orderId)->update([
                'order_status' => '5',
                'refund_status' => '3',
                'refund_amount' => $refundedTotal,
                'update_time' => $now,
            ]);
        } else {
            // 部分退款生效：订单继续可用（减量后继续用），可再次申请退单
            BizSalesOrder::where('order_id', $orderId)->update([
                'refund_status' => '4',
                'refund_amount' => $refundedTotal,
                'update_time' => $now,
            ]);
        }
    }
}
