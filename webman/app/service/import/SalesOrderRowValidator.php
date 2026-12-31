<?php

namespace app\service\import;

use app\model\BizCardItem;
use app\model\BizCustomer;
use app\model\BizCustomerPackage;
use app\model\BizStore;
use app\model\SysDept;
use app\model\SysUser;

/**
 * 订单历史数据（业绩统计表）业务交叉校验器
 *
 * 在引擎通用校验（必填/格式/字典/引用反查）之上，按行收集业务校验错误：
 *  1. 通用：日期不晚于今天、金额不能全为 0
 *  2. 勾稽：套餐金额 ≈ 单价×数量；现金+耗卡1+耗卡2+耗卡3+赠送+欠款 = 成交金额（容差 0.01）
 *  3. 支数换算：支数 = 数量 × 卡项默认次数（每套支数），自动换算并随行传递（表中无需填支数）
 *  4. 开单行：成交金额 > 0，并登记为文件内新建套盒（供后续操作/还款行匹配）
 *  5. 操作行：定位目标套盒（本文件之前开单行 或 系统已有套盒），校验剩余支数充足
 *  6. 还款行：定位欠款套盒（优先「关联订单编号」），校验还款不超过当前欠款（含文件内累计还款）
 *
 * 定位结果写入行数据的 _sales_order 键（用户/门店/卡项/落库目标），随行传递给 SalesOrderImportHandler，
 * 保证"校验时定位的目标"与"落库时操作的目标"完全一致。
 */
class SalesOrderRowValidator
{
    // 文件内新建套盒候选（按行序累积，余额在文件内滚动扣减）
    private array $filePackages = [];
    // 系统已有套盒候选：customerKey\卡项名 => [候选...]（余额在文件内滚动扣减）
    private array $dbCandidates = [];
    // 关联订单编号 => 系统已有套盒候选
    private array $orderCandidates = [];
    // 卡项：卡项名称 => 卡项
    private array $cardItems = [];
    // 门店：门店名称 => [企业ID => 门店ID]
    private array $stores = [];
    // 用户：用户姓名 => [用户ID...]（销售人/管理人按姓名定位，不限部门）
    private array $users = [];
    // 用户：用户ID => 所在部门名称（同名多人时的区分提示）
    private array $userDeptNames = [];
    // 部门：部门名称 => 部门ID（单据所属部门落库）
    private array $deptIds = [];
    // 客户：姓名+门店名 => 客户ID
    private array $customers = [];

    public function validate(array &$rows): array
    {
        $errors = [];
        if (empty($rows)) {
            return $errors;
        }

        $this->preload($rows);

        foreach ($rows as &$row) {
            foreach ($this->validateRow($row) as $message) {
                $errors[] = ['row' => intval($row['_row']), 'message' => $message];
            }
        }
        unset($row);

        return $errors;
    }

    // ==================== 预加载（每个实体一次查询，避免逐行查库） ====================

    private function preload(array $rows): void
    {
        $packageNames = $this->collectValues($rows, 'package_name');
        $storeNames = $this->collectValues($rows, 'store_name');
        $customerNames = $this->collectValues($rows, 'customer_name');
        $orderNos = $this->collectValues($rows, 'related_order_no');
        $nickNames = array_values(array_unique(array_merge(
            $this->collectValues($rows, 'salesperson_name'),
            $this->collectValues($rows, 'manager_name')
        )));

        // 卡项：卡项名称 => 卡项（同名取ID最小），default_quantity=每套支数
        $this->cardItems = [];
        if (!empty($packageNames)) {
            foreach (BizCardItem::whereIn('card_item_name', $packageNames)->orderBy('card_item_id')->get() as $item) {
                if (!isset($this->cardItems[$item->card_item_name])) {
                    $this->cardItems[$item->card_item_name] = $item;
                }
            }
        }

        // 门店：门店名称 => [企业ID => 门店ID]（同名门店可能分属多个企业，按企业精确定位）
        $this->stores = [];
        if (!empty($storeNames)) {
            foreach (BizStore::whereIn('store_name', $storeNames)->get() as $store) {
                $this->stores[$store->store_name]['byEnt'][(string)$store->enterprise_id] = (int)$store->store_id;
            }
        }

        // 用户：用户姓名 => [用户ID...]（销售人/管理人按姓名定位，不限部门；同名多人时用「部门」列区分）
        $this->users = [];
        $this->userDeptNames = [];
        if (!empty($nickNames)) {
            $sysUsers = SysUser::where('del_flag', '0')->whereIn('nick_name', $nickNames)
                ->get(['user_id', 'nick_name', 'dept_id']);
            $deptMap = SysDept::whereIn('dept_id', $sysUsers->pluck('dept_id')->filter()->unique())
                ->pluck('dept_name', 'dept_id');
            foreach ($sysUsers as $user) {
                $this->users[$user->nick_name][] = (int)$user->user_id;
                $this->userDeptNames[(int)$user->user_id] = $user->dept_id ? (string)($deptMap[$user->dept_id] ?? '') : '';
            }
        }

        // 部门：部门名称 => 部门ID（单据「所属部门」落库）
        $this->deptIds = [];
        $deptNames = $this->collectValues($rows, 'dept_name');
        if (!empty($deptNames)) {
            foreach (SysDept::whereIn('dept_name', $deptNames)->where('del_flag', '0')->get(['dept_id', 'dept_name']) as $dept) {
                if (!isset($this->deptIds[$dept->dept_name])) {
                    $this->deptIds[$dept->dept_name] = (int)$dept->dept_id;
                }
            }
        }

        // 客户：姓名+门店名 => 客户ID（缺失的客户由处理器自动建档）
        $this->customers = [];
        if (!empty($customerNames) && !empty($storeNames)) {
            foreach (BizCustomer::whereIn('customer_name', $customerNames)->whereIn('store_name', $storeNames)
                         ->orderBy('customer_id')->get() as $customer) {
                $key = $customer->customer_name . "\t" . $customer->store_name;
                if (!isset($this->customers[$key])) {
                    $this->customers[$key] = (int)$customer->customer_id;
                }
            }
        }

        // 系统已有套盒（含明细）：按 客户+卡项名 归组，供操作/还款行匹配
        $this->dbCandidates = [];
        $customerIds = array_values($this->customers);
        if (!empty($customerIds)) {
            $packages = BizCustomerPackage::whereIn('customer_id', $customerIds)
                ->where('status', '<>', '3')
                ->with('items')
                ->orderBy('package_id')
                ->get();
            foreach ($packages as $package) {
                $customerKey = ($package->customer_name ?? '') . "\t" . ($package->store_name ?? '');
                foreach (($package->items ?? []) as $item) {
                    $this->dbCandidates[$customerKey . "\t" . $item->product_name][] = [
                        'source' => 'db',
                        'row' => null,
                        'package_id' => (int)$package->package_id,
                        'package_item_id' => (int)$item->package_item_id,
                        'package_no' => (string)$package->package_no,
                        'order_id' => $package->order_id ? (int)$package->order_id : null,
                        'order_no' => (string)($package->order_no ?? ''),
                        'remaining' => max(0, intval($item->remaining_quantity)),
                        'owed' => round(floatval($package->owed_amount), 2),
                    ];
                }
            }
        }

        // 关联订单编号：订单编号 => 套盒（含明细品项，供精确定位）
        $this->orderCandidates = [];
        if (!empty($orderNos)) {
            foreach (BizCustomerPackage::whereIn('order_no', $orderNos)->where('status', '<>', '3')
                         ->with('items')->orderBy('package_id')->get() as $package) {
                $items = [];
                foreach (($package->items ?? []) as $item) {
                    $items[$item->product_name][] = [
                        'package_item_id' => (int)$item->package_item_id,
                        'remaining' => max(0, intval($item->remaining_quantity)),
                    ];
                }
                $this->orderCandidates[$package->order_no] = [
                    'source' => 'db',
                    'row' => null,
                    'package_id' => (int)$package->package_id,
                    'package_item_id' => null,
                    'package_no' => (string)$package->package_no,
                    'order_id' => $package->order_id ? (int)$package->order_id : null,
                    'order_no' => (string)($package->order_no ?? ''),
                    'remaining' => 0,
                    'owed' => round(floatval($package->owed_amount), 2),
                    'items' => $items,
                ];
            }
        }
    }

    // ==================== 单行校验 ====================

    // 返回该行全部错误信息（多条），并把落库辅助信息写入 $row['_sales_order']
    private function validateRow(array &$row): array
    {
        $messages = [];
        $category = (string)($row['category'] ?? '');
        $customerName = (string)($row['customer_name'] ?? '');
        $storeName = (string)($row['store_name'] ?? '');
        $packageName = (string)($row['package_name'] ?? '');
        $enterpriseId = $row['_refs']['enterprise_name']['id'] ?? null;
        $customerKey = $customerName . "\t" . $storeName;

        // 日期不晚于今天
        $date = (string)($row['biz_date'] ?? '');
        if ($date !== '' && $date > date('Y-m-d')) {
            $messages[] = '【日期】' . $date . ' 不能晚于今天';
        }

        // 金额不能全为 0
        $amountFields = ['unit_price', 'quantity', 'package_amount', 'deal_amount', 'cash_amount', 'card_amount1', 'card_amount2', 'card_amount3', 'gift_amount', 'owed_amount'];
        $hasAmount = false;
        foreach ($amountFields as $field) {
            if (abs(floatval($row[$field] ?? 0)) > 0.0001) {
                $hasAmount = true;
                break;
            }
        }
        if (!$hasAmount) {
            $messages[] = '金额不能全为 0，请补全或删除该行';
        }

        $unitPrice = $this->numeric($row['unit_price'] ?? null);
        $quantity = $this->numeric($row['quantity'] ?? null);
        $packageAmount = $this->numeric($row['package_amount'] ?? null);
        $dealAmount = $this->numeric($row['deal_amount'] ?? null);
        $cash = $this->numeric($row['cash_amount'] ?? null);
        $card1 = $this->numeric($row['card_amount1'] ?? null);
        $card2 = $this->numeric($row['card_amount2'] ?? null);
        $card3 = $this->numeric($row['card_amount3'] ?? null);
        $gift = $this->numeric($row['gift_amount'] ?? null);
        $owed = $this->numeric($row['owed_amount'] ?? null);
        // 耗卡合计（耗卡1+耗卡2+耗卡3）；任一列格式错误由引擎报错，此处按 null 跳过金额判断
        $cardTotal = ($card1 === null || $card2 === null || $card3 === null)
            ? null
            : round($card1 + $card2 + $card3, 2);

        // 勾稽：套餐金额 ≈ 单价×数量
        if ($unitPrice !== null && $quantity !== null && $packageAmount !== null) {
            $expected = round($unitPrice * $quantity, 2);
            if (abs($packageAmount - $expected) > 0.01) {
                $messages[] = '套餐金额（' . $this->fmt($packageAmount) . '）≠ 单价×数量（' . $this->fmt($expected) . '），请核对';
            }
        }

        // 勾稽：现金+耗卡1+耗卡2+耗卡3+赠送+欠款 = 成交金额
        if ($cash !== null && $cardTotal !== null && $gift !== null && $owed !== null && $dealAmount !== null) {
            $sum = round($cash + $cardTotal + $gift + $owed, 2);
            if (abs($sum - $dealAmount) > 0.01) {
                $messages[] = '现金+耗卡1+耗卡2+耗卡3+赠送+欠款（' . $this->fmt($sum) . '）≠ 成交金额（' . $this->fmt($dealAmount) . '），请核对';
            }
        }

        // 销售人（必填定位）、管理人（选填）
        $sales = $this->resolveUser($row, 'salesperson_name', '销售人', $messages);
        $manager = null;
        if (trim((string)($row['manager_name'] ?? '')) !== '') {
            $manager = $this->resolveUser($row, 'manager_name', '管理人', $messages);
        }

        // 门店须属于本行企业
        $storeId = null;
        if ($storeName !== '') {
            $byEnt = $this->stores[$storeName]['byEnt'] ?? [];
            if ($enterpriseId !== null && isset($byEnt[(string)$enterpriseId])) {
                $storeId = $byEnt[(string)$enterpriseId];
            } elseif (empty($byEnt)) {
                $messages[] = '门店【' . $storeName . '】在系统中不存在，请先完成第①步基础数据导入中的「门店数据」工作表（或在门店信息页面添加）';
            } elseif ($enterpriseId !== null) {
                $messages[] = '门店【' . $storeName . '】不属于企业【' . ($row['enterprise_name'] ?? '') . '】，请核对';
            }
            // 企业本身无效时由引擎引用校验报错，此处不再重复提示
        }

        // 卡项与支数换算：支数 = 数量 × 卡项默认次数（每套支数），自动换算随行传递（表中无需填支数）
        $cardItem = $this->cardItems[$packageName] ?? null;
        $defaultQty = $cardItem ? intval($cardItem->default_quantity) : 0;
        $pieces = ($quantity !== null && $defaultQty > 0) ? (int)round($quantity * $defaultQty) : 0;
        if ($packageName !== '' && (!$cardItem || $defaultQty <= 0)) {
            $messages[] = '卡项【' . $packageName . '】不存在或未维护默认次数（每套支数），无法换算支数，请先完成第①步基础数据导入中的「卡项数据」工作表（或在卡项管理页面维护）';
        }
        $row['quantity_pieces'] = $pieces;   // 换算支数（套盒入库/操作消耗数量），随行传给处理器

        // 类别分支：定位目标套盒并滚动扣减（文件内累计），保证与落库一致
        $target = null;
        if ($category === '0') {
            // 开单行：成交金额 > 0，登记为文件内新建套盒
            if ($dealAmount !== null && $dealAmount <= 0) {
                $messages[] = '开单行【成交金额】必须大于 0';
            }
            $this->filePackages[] = [
                'source' => 'file',
                'row' => intval($row['_row']),
                'customer_key' => $customerKey,
                'package_name' => $packageName,
                'package_id' => null,
                'package_item_id' => null,
                'package_no' => '',
                'order_id' => null,
                'order_no' => '',
                'remaining' => $pieces,
                'owed' => $owed === null ? 0.0 : round($owed, 2),
            ];
        } elseif ($category === '1') {
            // 操作行：扣减目标套盒的剩余支数（回写候选池，文件内累计生效）
            $ref = $this->pickCandidate($customerKey, $customerName, $packageName, $row, 'remaining', $messages);
            if ($ref !== null) {
                $candidate =& $this->slot($ref);
                if ($pieces <= 0) {
                    $messages[] = '操作行换算支数必须大于 0（支数=数量×卡项默认次数），请检查「数量」';
                } elseif ($candidate['remaining'] < $pieces) {
                    $messages[] = '卡项【' . $packageName . '】剩余支数不足（剩余 ' . $candidate['remaining'] . ' 支，需 ' . $pieces . ' 支）';
                } else {
                    $candidate['remaining'] -= $pieces;
                    $this->syncBalances($candidate);
                }
                $target = $this->targetOf($candidate);
                unset($candidate);
            }
        } elseif ($category === '2') {
            // 还款行：冲减目标套盒的欠款（还款金额 = 现金+耗卡1+耗卡2+耗卡3+赠送）
            $repayAmount = ($cash === null || $cardTotal === null || $gift === null)
                ? null
                : round($cash + $cardTotal + $gift, 2);
            if ($repayAmount === null) {
                // 现金/耗卡/赠送格式错误由引擎报错，此处跳过金额判断
            } elseif ($repayAmount <= 0) {
                $messages[] = '还款行【现金+耗卡1+耗卡2+耗卡3+赠送】必须大于 0';
            }
            $ref = $this->pickCandidate($customerKey, $customerName, $packageName, $row, 'owed', $messages);
            if ($ref !== null) {
                $candidate =& $this->slot($ref);
                if ($repayAmount !== null) {
                    if ($repayAmount - $candidate['owed'] > 0.005) {
                        $messages[] = '还款金额（' . $this->fmt($repayAmount) . '）超过套盒当前欠款（' . $this->fmt($candidate['owed']) . '）';
                    } else {
                        $candidate['owed'] = round($candidate['owed'] - $repayAmount, 2);
                        $this->syncBalances($candidate);
                    }
                }
                $target = $this->targetOf($candidate);
                unset($candidate);
            }
        }
        // 其他类别取值（如"手动"）由引擎字典校验报错

        // 落库辅助信息（随行传递给处理器，保证与校验定位一致）
        $row['_sales_order'] = [
            'enterprise_id' => $enterpriseId !== null ? (int)$enterpriseId : null,
            'store_id' => $storeId,
            'dept_id' => $this->deptIds[trim((string)($row['dept_name'] ?? ''))] ?? null,
            'dept_name' => (string)($row['dept_name'] ?? ''),
            'sales_id' => $sales['id'] ?? null,
            'sales_name' => (string)($row['salesperson_name'] ?? ''),
            'manager_ids' => isset($manager['id']) ? (string)$manager['id'] : '',
            'manager_names' => isset($manager['id']) ? (string)($row['manager_name'] ?? '') : '',
            'card_item_id' => $cardItem ? (int)$cardItem->card_item_id : null,
            'default_quantity' => $defaultQty,
            // 可生成订单方案：默认否（历史订单多数已发货给门店），仅填「是」才可被选入订单方案
            'plan_selectable' => strval($row['plan_selectable'] ?? '') === 'Y' ? 1 : 0,
            'customer_key' => $customerKey,
            'target' => $target,
        ];

        return $messages;
    }

    // ==================== 目标套盒定位 ====================

    /**
     * 为 操作/还款 行定位目标套盒候选，返回候选在候选池中的定位（配合 slot() 取可变引用）
     * 优先「关联订单编号」精确取该订单的套盒；留空按 顾客+卡项名称 匹配（含本文件之前的开单行）
     * $mode：'remaining'=按剩余支数筛选（操作），'owed'=按欠款筛选（还款）
     */
    private function pickCandidate(string $customerKey, string $customerName, string $packageName, array $row, string $mode, array &$messages): ?array
    {
        $orderNo = trim((string)($row['related_order_no'] ?? ''));

        // 1. 关联订单编号精确定位
        if ($orderNo !== '') {
            $candidate = $this->orderCandidates[$orderNo] ?? null;
            if ($candidate === null) {
                $messages[] = '关联订单编号【' . $orderNo . '】未找到对应的套盒';
                return null;
            }
            $items = $candidate['items'][$packageName] ?? [];
            if (count($items) !== 1) {
                $messages[] = count($items) === 0
                    ? '关联订单编号【' . $orderNo . '】的套盒中没有【' . $packageName . '】'
                    : '关联订单编号【' . $orderNo . '】的套盒中【' . $packageName . '】有多个品项，请联系管理员处理';
                return null;
            }
            // 以品项当前余额为准（此前行的扣减已通过 syncBalances 回写 items）
            $candidate =& $this->orderCandidates[$orderNo];
            $candidate['package_item_id'] = $items[0]['package_item_id'];
            $candidate['remaining'] = $items[0]['remaining'];
            unset($candidate);
            return ['store' => 'order', 'orderNo' => $orderNo];
        }

        // 2. 按 顾客+卡项名称 匹配（文件内之前的开单行 + 系统已有套盒）
        $candidates = [];
        foreach ($this->filePackages as $index => $filePackage) {
            if (($filePackage['customer_key'] ?? '') === $customerKey && ($filePackage['package_name'] ?? '') === $packageName) {
                $candidates[] = ['store' => 'file', 'index' => $index];
            }
        }
        $groupKey = $customerKey . "\t" . $packageName;
        $dbSeen = [];
        foreach (($this->dbCandidates[$groupKey] ?? []) as $index => $dbCandidate) {
            // 同一套盒多个同名品项只作为欠款候选出现一次（还款冲减的是套盒级欠款）
            if ($mode === 'owed' && isset($dbSeen[$dbCandidate['package_id']])) {
                continue;
            }
            $dbSeen[$dbCandidate['package_id']] = true;
            $candidates[] = ['store' => 'db', 'groupKey' => $groupKey, 'index' => $index];
        }

        // 只在仍有余额的候选中选择（已用完/已还清的套盒不算匹配）
        $available = [];
        foreach ($candidates as $ref) {
            $candidate = $this->slot($ref);
            if ($mode === 'remaining' ? $candidate['remaining'] > 0 : $candidate['owed'] > 0.005) {
                $available[] = $ref;
            }
        }

        if (count($available) === 1) {
            return $available[0];
        }
        if (count($available) === 0) {
            $messages[] = $mode === 'remaining'
                ? '未找到顾客【' . $customerName . '】名下卡项【' . $packageName . '】可扣减的套盒（须先有开单行或系统已有套盒）'
                : '未找到顾客【' . $customerName . '】名下可冲减欠款的套盒，请填写关联订单编号';
            return null;
        }
        $messages[] = '顾客【' . $customerName . '】的卡项【' . $packageName . '】匹配到多个套盒，请填写【关联订单编号】指定';
        return null;
    }

    // 取候选的可变引用：扣减余额必须回写候选池，保证同一套盒在文件内的累计扣减生效
    private function &slot(array $ref): array
    {
        if ($ref['store'] === 'file') {
            return $this->filePackages[$ref['index']];
        }
        if ($ref['store'] === 'db') {
            return $this->dbCandidates[$ref['groupKey']][$ref['index']];
        }
        return $this->orderCandidates[$ref['orderNo']];
    }

    // 候选余额变更后同步到共享同一套盒的其他候选（按名称匹配与按关联订单编号匹配共享余额）
    private function syncBalances(array $candidate): void
    {
        if ($candidate['source'] === 'file') {
            return;
        }
        $itemId = $candidate['package_item_id'] ? (int)$candidate['package_item_id'] : 0;
        $pkgId = (int)$candidate['package_id'];
        foreach ($this->dbCandidates as $groupKey => $list) {
            foreach ($list as $index => $dbCandidate) {
                if ($itemId && (int)$dbCandidate['package_item_id'] === $itemId) {
                    $this->dbCandidates[$groupKey][$index]['remaining'] = $candidate['remaining'];
                }
                if ((int)$dbCandidate['package_id'] === $pkgId) {
                    $this->dbCandidates[$groupKey][$index]['owed'] = $candidate['owed'];
                }
            }
        }
        foreach ($this->orderCandidates as $orderNo => $orderCandidate) {
            if ((int)$orderCandidate['package_id'] !== $pkgId) {
                continue;
            }
            $this->orderCandidates[$orderNo]['owed'] = $candidate['owed'];
            if ($itemId) {
                foreach (($orderCandidate['items'] ?? []) as $name => $items) {
                    foreach ($items as $index => $item) {
                        if ((int)$item['package_item_id'] === $itemId) {
                            $this->orderCandidates[$orderNo]['items'][$name][$index]['remaining'] = $candidate['remaining'];
                        }
                    }
                }
            }
        }
    }

    // 候选转落库目标（file 候选记录开单行号，落库时映射为真实套盒ID）
    private function targetOf(array $candidate): array
    {
        return [
            'type' => $candidate['source'] === 'file' ? 'file_row' : 'db',
            'row' => $candidate['row'],
            'package_id' => $candidate['package_id'],
            'package_item_id' => $candidate['package_item_id'],
            'package_no' => $candidate['package_no'],
            'order_id' => $candidate['order_id'],
            'order_no' => $candidate['order_no'],
        ];
    }

    // ==================== 公共辅助 ====================

    /** 按姓名定位用户（销售人/管理人，不限部门，可与「部门」列不同部门）；同名多人时用「部门」列区分 */
    private function resolveUser(array $row, string $field, string $label, array &$messages): ?array
    {
        $name = trim((string)($row[$field] ?? ''));
        if ($name === '') {
            return null;
        }
        $ids = $this->users[$name] ?? [];
        if (count($ids) === 1) {
            return ['id' => $ids[0]];
        }
        if (count($ids) > 1) {
            // 同名多人：用「部门」列区分（部门列定位单据归属，此处仅作同名消歧）
            $deptName = trim((string)($row['dept_name'] ?? ''));
            $inDept = [];
            foreach ($ids as $id) {
                if ($deptName !== '' && ($this->userDeptNames[$id] ?? '') === $deptName) {
                    $inDept[] = $id;
                }
            }
            if (count($inDept) === 1) {
                return ['id' => $inDept[0]];
            }
            if (count($inDept) > 1) {
                $messages[] = $label . '【' . $name . '】在部门【' . $deptName . '】下存在多个用户，请联系管理员处理';
                return null;
            }
            $deptList = implode('、', array_values(array_unique(array_filter(array_map(
                fn($id) => $this->userDeptNames[$id] ?? '', $ids
            )))));
            $messages[] = $label . '【' . $name . '】在系统中同名多人（部门：' . ($deptList ?: '未维护') . '），请把「部门」填成本人所在部门区分，或修改系统用户姓名区分';
            return null;
        }
        $messages[] = $label . '【' . $name . '】在系统中不存在，请先完成第①步基础数据导入中的「用户数据」工作表（或在用户管理页面添加），并确认姓名正确';
        return null;
    }

    // 数值解析：非法返回 null（格式错误由引擎报错，避免重复提示）
    private function numeric($value): ?float
    {
        return is_numeric($value) ? round(floatval($value), 2) : null;
    }

    // 金额格式化（去掉多余的 0 尾巴）
    private function fmt(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    // 收集某一列的非空去重值
    private function collectValues(array $rows, string $field): array
    {
        $values = [];
        foreach ($rows as $row) {
            $value = trim((string)($row[$field] ?? ''));
            if ($value !== '') {
                $values[$value] = $value;
            }
        }
        return array_values($values);
    }
}
