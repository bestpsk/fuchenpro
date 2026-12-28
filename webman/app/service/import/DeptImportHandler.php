<?php

namespace app\service\import;

use app\service\SysDeptService;

/**
 * 部门数据导入处理器
 *
 * 支持多级部门导入：上级部门为本文件内新建部门时，按文件行序引用（上级部门行须在子部门行之前），
 * 插入过程中维护"部门名称 => 部门ID"映射供后续行解析父级。
 */
class DeptImportHandler implements ImportHandlerInterface
{
    // 本文件内新建部门的名称到ID映射，用于解析文件内上级部门引用
    private array $created = [];

    public function save(array $row, array $refs, array $ctx): void
    {
        $parentId = 0;
        $ref = $refs['parent_name'] ?? null;
        if ($ref !== null && $ref['value'] !== '') {
            if ($ref['source'] === 'db') {
                $parentId = (int)$ref['id'];
            } else {
                // 文件内引用：校验阶段已确认被引用行位于本行之前，此处必然存在
                $parentId = (int)($this->created[$ref['value']] ?? 0);
            }
        }

        $dept = (new SysDeptService())->insertDept([
            'parent_id' => $parentId,
            'dept_name' => $row['dept_name'],
            'leader' => $row['leader'] ?: null,
            'phone' => $row['phone'] ?: null,
            'email' => $row['email'] ?: null,
            'order_num' => $row['order_num'] === '' ? 0 : (int)$row['order_num'],
            'status' => $row['status'] === '' ? '0' : (string)$row['status'],
            'create_by' => $ctx['oper_name'],
        ]);

        $this->created[$row['dept_name']] = $dept->dept_id;
    }
}
