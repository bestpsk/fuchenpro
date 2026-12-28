<?php

namespace app\service\import;

use app\service\SysUserService;

/**
 * 用户数据导入处理器
 *
 * 密码不进入模板，统一使用系统初始密码参数（sys.security.initPassword）加密保存；
 * 部门、岗位按名称在导入前解析为ID，找不到时报错不自动创建。
 */
class UserImportHandler implements ImportHandlerInterface
{
    public function save(array $row, array $refs, array $ctx): void
    {
        $deptRef = $refs['dept_name'] ?? null;
        $postRef = $refs['post_name'] ?? null;

        (new SysUserService())->insertUser([
            'user_name' => $row['user_name'],
            'nick_name' => $row['nick_name'] ?: $row['user_name'],
            'dept_id' => ($deptRef && $deptRef['source'] === 'db') ? (int)$deptRef['id'] : null,
            'phonenumber' => $row['phonenumber'] ?: null,
            'email' => $row['email'] ?: null,
            'sex' => $row['sex'] === '' ? '2' : (string)$row['sex'],
            'status' => $row['status'] === '' ? '0' : (string)$row['status'],
            'remark' => $row['remark'] ?: null,
            'create_by' => $ctx['oper_name'],
            'post_ids' => ($postRef && $postRef['source'] === 'db') ? [(int)$postRef['id']] : [],
        ]);
    }
}
