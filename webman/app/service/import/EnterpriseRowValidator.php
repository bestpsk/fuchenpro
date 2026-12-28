<?php

namespace app\service\import;

use app\model\SysUser;

/**
 * 企业数据业务交叉校验器
 *
 * 服务人（选填）按「用户姓名」严格解析：
 *   0 个匹配 → 报错并引导先导入/添加用户；同名多人 → 报错引导到用户管理区分。
 * 批量预览时同一工作簿「用户数据」工作表将新建的用户放行（$seedRefValues，导入阶段按真实库校验）。
 * 解析结果写入行数据 _server_user_id/_server_user_name，随行传递给 EnterpriseImportHandler。
 */
class EnterpriseRowValidator
{
    // 用户：用户姓名 => [用户ID...]
    private array $users = [];

    public function validate(array &$rows, array $seedRefValues = []): array
    {
        $errors = [];
        if (empty($rows)) {
            return $errors;
        }

        // 预加载服务人候选（每个姓名一次查询合并）
        $names = [];
        foreach ($rows as $row) {
            $name = trim((string)($row['server_user_name'] ?? ''));
            if ($name !== '') {
                $names[$name] = $name;
            }
        }
        if (!empty($names)) {
            foreach (SysUser::where('del_flag', '0')->whereIn('nick_name', array_values($names))
                         ->get(['user_id', 'nick_name']) as $user) {
                $this->users[$user->nick_name][] = (int)$user->user_id;
            }
        }

        $seedUsers = $seedRefValues['nick_name'] ?? [];
        foreach ($rows as &$row) {
            $row['_server_user_id'] = null;
            $row['_server_user_name'] = '';
            $name = trim((string)($row['server_user_name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $ids = $this->users[$name] ?? [];
            if (count($ids) === 1) {
                $row['_server_user_id'] = $ids[0];
                $row['_server_user_name'] = $name;
            } elseif (count($ids) === 0 && isset($seedUsers[$name])) {
                // 同一工作簿「用户数据」工作表将新建的用户，导入阶段用户表已提交后可解析
                $row['_server_user_name'] = $name;
            } elseif (count($ids) === 0) {
                $errors[] = ['row' => intval($row['_row']), 'message' => '服务人【' . $name . '】在系统中不存在，请先完成第①步基础数据导入中的「用户数据」工作表（或在用户管理页面添加）'];
            } else {
                $errors[] = ['row' => intval($row['_row']), 'message' => '服务人【' . $name . '】存在多个同名用户，请到用户管理页面区分后再导入'];
            }
        }
        unset($row);

        return $errors;
    }
}
