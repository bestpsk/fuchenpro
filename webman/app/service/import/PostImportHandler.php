<?php

namespace app\service\import;

use app\model\SysPost;

/**
 * 岗位数据导入处理器
 */
class PostImportHandler implements ImportHandlerInterface
{
    public function save(array $row, array $refs, array $ctx): void
    {
        SysPost::create([
            'post_code' => $row['post_code'],
            'post_name' => $row['post_name'],
            'post_sort' => $row['post_sort'] === '' ? 0 : (int)$row['post_sort'],
            'status' => $row['status'] === '' ? '0' : (string)$row['status'],
            'remark' => $row['remark'] ?: null,
            'create_by' => $ctx['oper_name'],
            'create_time' => date('Y-m-d H:i:s'),
        ]);
    }
}
