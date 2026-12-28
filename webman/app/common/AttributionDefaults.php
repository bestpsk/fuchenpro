<?php

namespace app\common;

use app\model\SysDept;
use app\model\BizSalesOrder;

/**
 * 单据归属字段（所属部门/销售人/管理人）兜底工具
 *
 * 保存链路统一入口：字段为空时优先沿用来源订单归属（还款默认关联欠款订单），
 * 其次默认登录人所属部门与登录人本人，兼容旧客户端不传新字段。
 */
class AttributionDefaults
{
    /**
     * 从来源单据集合推导归属（方案/出库场景：来源订单/方案）
     *
     * 所有来源归属一致时跟随来源；不一致或来源为空时回退创建人兜底（fill 逻辑）
     *
     * @param iterable $sources 带归属字段的模型集合（BizSalesOrder/BizPlan 等）
     * @param LoginUser|null $loginUser 登录用户（兜底用）
     * @return array 含 dept_id/dept_name/salesperson_ids/salesperson_names/manager_ids/manager_names
     */
    public static function fromSources($sources, $loginUser = null): array
    {
        $fields = ['dept_id', 'dept_name', 'salesperson_ids', 'salesperson_names', 'manager_ids', 'manager_names'];
        $data = [];
        $base = null;
        foreach ($sources as $source) {
            if ($base === null) {
                $base = $source;
                continue;
            }
            foreach ($fields as $field) {
                if ((string)($source->$field ?? '') !== (string)($base->$field ?? '')) {
                    // 归属不一致 → 回退创建人兜底
                    $base = null;
                    break;
                }
            }
            if ($base === null) break;
        }
        if ($base !== null) {
            foreach ($fields as $field) {
                if (!empty($base->$field)) {
                    $data[$field] = $base->$field;
                }
            }
        }
        static::fill($data, $loginUser);
        return $data;
    }

    /**
     * @param array $data 待落库数据（引用修改）
     * @param LoginUser|null $loginUser 登录用户
     * @param BizSalesOrder|null $sourceOrder 来源订单（还款场景传入欠款订单）
     */
    public static function fill(array &$data, $loginUser = null, $sourceOrder = null): void
    {
        $fields = ['dept_id', 'dept_name', 'salesperson_ids', 'salesperson_names', 'manager_ids', 'manager_names'];
        if ($sourceOrder instanceof BizSalesOrder) {
            foreach ($fields as $field) {
                if (empty($data[$field]) && !empty($sourceOrder->$field)) {
                    $data[$field] = $sourceOrder->$field;
                }
            }
        }

        if (empty($data['salesperson_ids']) && $loginUser) {
            $userId = intval($loginUser->user->user_id ?? $loginUser->userId ?? 0);
            if ($userId > 0) {
                $data['salesperson_ids'] = (string)$userId;
                $data['salesperson_names'] = $loginUser->user->nick_name ?? $loginUser->user->user_name ?? '';
            }
        }

        if (empty($data['dept_id']) && $loginUser && !empty($loginUser->deptId)) {
            $data['dept_id'] = $loginUser->deptId;
        }
        if (!empty($data['dept_id']) && empty($data['dept_name'])) {
            $data['dept_name'] = SysDept::where('dept_id', $data['dept_id'])->value('dept_name') ?? '';
        }
    }
}
