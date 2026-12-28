<?php

namespace app\service;

use app\model\SysUser;
use app\model\SysDept;
use app\model\SysRoleDept;
use app\model\BizEnterprise;

/**
 * 数据权限服务层，根据用户角色的数据权限范围自动为查询添加过滤条件
 */
class DataScopeService
{
    // 将数据权限条件应用到查询构建器
    public static function applyDataScope($query, $loginUser, $deptAlias = 'd', $userAlias = 'u')
    {
        if ($loginUser->isAdmin()) {
            return $query;
        }

        $roles = $loginUser->user ? $loginUser->user->roles : [];
        if (empty($roles)) {
            return $query->whereRaw('1 = 0');
        }

        $conditions = [];
        foreach ($roles as $role) {
            $dataScope = self::getRoleDataScope($role);
            $roleId = self::getRoleId($role);

            switch ($dataScope) {
                case '1':
                    return $query;
                case '2':
                    $deptIds = SysRoleDept::where('role_id', $roleId)
                        ->pluck('dept_id')
                        ->toArray();
                    $conditions[] = [$deptAlias . '.dept_id', 'in', $deptIds];
                    break;
                case '3':
                    $conditions[] = [$deptAlias . '.dept_id', '=', $loginUser->deptId];
                    break;
                case '4':
                    $dept = SysDept::find($loginUser->deptId);
                    if ($dept) {
                        $conditions[] = function ($q) use ($deptAlias, $dept, $loginUser) {
                            $q->where($deptAlias . '.dept_id', $loginUser->deptId)
                              ->orWhere($deptAlias . '.dept_id', 'in', function ($subQ) use ($dept) {
                                  $subQ->select('dept_id')->from('sys_dept')
                                       ->whereRaw("find_in_set(?, ancestors)", [$dept->dept_id]);
                              });
                        };
                    }
                    break;
                case '5':
                default:
                    // 未知/异常data_scope按仅本人兜底，防止条件缺失导致数据全部放开
                    $conditions[] = [$userAlias . '.user_id', '=', $loginUser->userId];
                    break;
            }
        }

        if (!empty($conditions)) {
            $query->where(function ($q) use ($conditions) {
                foreach ($conditions as $condition) {
                    if (is_callable($condition)) {
                        // 闭包条件整体作为嵌套分组OR并入，避免与相邻条件拼接产生AND/OR优先级错误
                        $q->orWhere($condition);
                    } elseif ($condition[1] === 'in') {
                        $q->orWhereIn($condition[0], $condition[2]);
                    } else {
                        $q->orWhere($condition[0], $condition[1], $condition[2]);
                    }
                }
            });
        }

        return $query;
    }

    /**
     * 统一应用数据权限过滤
     * @param mixed $query 查询构建器
     * @param mixed $loginUser 登录用户
     * @param string $userField 过滤字段名（如 creator_user_id, operator_user_id, enterprise_id）
     * @param string $scopeType 过滤模式：'user'=按用户ID直接过滤, 'enterprise'=通过enterprise_id间接过滤, 'username'=按用户名过滤
     * @return mixed
     */
    public static function applyUserScope($query, $loginUser, $userField, $scopeType = 'user')
    {
        if (empty($loginUser) || $loginUser->isAdmin()) {
            return $query;
        }

        $visibleUserIds = self::getVisibleUserIds($loginUser);

        switch ($scopeType) {
            case 'enterprise':
                // 服务人口径（用户拍板）：企业设置了服务人→仅服务人可见；未设置服务人→所有人可见
                $servicedIds = BizEnterprise::whereNotNull('server_user_id')
                    ->where('server_user_id', '<>', '')
                    ->pluck('enterprise_id')->toArray();
                $enterpriseIds = BizEnterprise::where(function($q) use ($visibleUserIds) {
                    foreach ($visibleUserIds as $uid) {
                        $q->orWhereRaw('FIND_IN_SET(?, server_user_id)', [$uid]);
                    }
                })->pluck('enterprise_id')->toArray();
                return $query->where(function ($q) use ($userField, $servicedIds, $enterpriseIds) {
                    $q->whereNull($userField)
                      ->orWhereNotIn($userField, $servicedIds)
                      ->orWhereIn($userField, $enterpriseIds);
                });

            case 'username':
                $visibleUserNames = SysUser::whereIn('user_id', $visibleUserIds)
                    ->pluck('user_name')->toArray();
                return $query->whereIn($userField, $visibleUserNames);

            case 'user':
            default:
                return $query->whereIn($userField, $visibleUserIds);
        }
    }

    /**
     * 参与人行级可见范围：单据的 创建人/操作人 或 销售人/管理人 任一命中可见用户即可查看
     * （保证「我的目标/我的统计」与列表看到的单据一致——被计入业绩的人能看到该单据）
     * @param mixed $query 查询构建器
     * @param mixed $loginUser 登录用户
     * @param string $creatorField 创建人/操作人字段（如 creator_user_id、operator_user_id）
     * @param string $salespersonField 销售人IDs字段（逗号分隔），不需要传空串
     * @param string $managerField 管理人IDs字段（逗号分隔），不需要传空串
     */
    public static function applyParticipantScope($query, $loginUser, $creatorField, $salespersonField = '', $managerField = '')
    {
        if (empty($loginUser) || $loginUser->isAdmin()) {
            return $query;
        }

        $visibleUserIds = array_map('intval', self::getVisibleUserIds($loginUser));
        if (empty($visibleUserIds)) {
            return $query->whereRaw('1 = 0');
        }

        // REGEXP 命中逗号边界精确匹配ID，单条件覆盖任意可见用户数（FIND_IN_SET 逐用户 OR 在大部门下会膨胀）
        $pattern = ',(' . implode('|', $visibleUserIds) . '),';

        return $query->where(function ($q) use ($visibleUserIds, $pattern, $creatorField, $salespersonField, $managerField) {
            $q->whereIn($creatorField, $visibleUserIds);
            foreach (array_filter([$salespersonField, $managerField]) as $idsField) {
                $q->orWhereRaw("CONCAT(',', " . $idsField . ", ',') REGEXP ?", [$pattern]);
            }
        });
    }

    /**
     * 获取当前用户可见的所有用户ID列表（用于统计报表等场景）
     * 多角色时取并集（OR策略）
     */
    public static function getVisibleUserIds($loginUser)
    {
        $userId = $loginUser->userId;

        if ($loginUser->isAdmin()) {
            // 不过滤status：停用用户的历史数据仍需对其数据权限范围可见（与列表/统计口径一致）
            $allUserIds = SysUser::where('del_flag', '0')->pluck('user_id')->toArray();
            return !empty($allUserIds) ? $allUserIds : [$userId];
        }

        $roles = $loginUser->user ? $loginUser->user->roles : [];
        if (empty($roles)) {
            return [$userId];
        }

        $allUserIds = [];

        foreach ($roles as $role) {
            $dataScope = self::getRoleDataScope($role);
            $roleId = self::getRoleId($role);

            switch ($dataScope) {
                case '1':
                    // 与admin口径一致：含停用用户，避免"全部数据权限"漏掉停用用户的历史数据
                    $allUserIds = SysUser::where('del_flag', '0')->pluck('user_id')->toArray();
                    break 2;
                case '2':
                    $deptIds = SysRoleDept::where('role_id', $roleId)->pluck('dept_id')->toArray();
                    if (!empty($deptIds)) {
                        $userIds = SysUser::whereIn('dept_id', $deptIds)->where('del_flag', '0')->pluck('user_id')->toArray();
                        $allUserIds = array_merge($allUserIds, $userIds);
                    }
                    break;
                case '3':
                    $userIds = SysUser::where('dept_id', $loginUser->deptId)->where('del_flag', '0')->pluck('user_id')->toArray();
                    $allUserIds = array_merge($allUserIds, $userIds);
                    break;
                case '4':
                    $deptIds = SysDept::where('dept_id', $loginUser->deptId)
                        ->orWhereRaw("FIND_IN_SET(?, ancestors)", [$loginUser->deptId])
                        ->pluck('dept_id')->toArray();
                    $userIds = SysUser::whereIn('dept_id', $deptIds)->where('del_flag', '0')->pluck('user_id')->toArray();
                    $allUserIds = array_merge($allUserIds, $userIds);
                    break;
                case '5':
                default:
                    $allUserIds[] = $userId;
                    break;
            }
        }

        $allUserIds = array_unique($allUserIds);
        return !empty($allUserIds) ? $allUserIds : [$userId];
    }

    // 从角色数据中获取data_scope（兼容数组和对象）
    private static function getRoleDataScope($role)
    {
        if (is_array($role)) {
            return $role['data_scope'] ?? '5';
        }
        return $role->data_scope ?? '5';
    }

    // 从角色数据中获取role_id（兼容数组和对象）
    private static function getRoleId($role)
    {
        if (is_array($role)) {
            return $role['role_id'] ?? 0;
        }
        return $role->role_id ?? 0;
    }

    /**
     * 获取当前用户可见的所有部门ID列表
     * 基于 data_scope：1全部 2自定义 3本部门 4本部门及以下 5仅本人(返回空)
     */
    public static function getVisibleDeptIds($loginUser)
    {
        if ($loginUser->isAdmin()) {
            return SysDept::pluck('dept_id')->toArray();
        }

        $roles = $loginUser->user ? $loginUser->user->roles : [];
        if (empty($roles)) {
            return [];
        }

        $allDeptIds = [];
        foreach ($roles as $role) {
            $dataScope = self::getRoleDataScope($role);
            $roleId = self::getRoleId($role);

            switch ($dataScope) {
                case '1':
                    return SysDept::pluck('dept_id')->toArray();
                case '2':
                    $deptIds = SysRoleDept::where('role_id', $roleId)->pluck('dept_id')->toArray();
                    $allDeptIds = array_merge($allDeptIds, $deptIds);
                    break;
                case '3':
                    $allDeptIds[] = $loginUser->deptId;
                    break;
                case '4':
                    $deptIds = SysDept::where('dept_id', $loginUser->deptId)
                        ->orWhereRaw("FIND_IN_SET(?, ancestors)", [$loginUser->deptId])
                        ->pluck('dept_id')->toArray();
                    $allDeptIds = array_merge($allDeptIds, $deptIds);
                    break;
                case '5':
                default:
                    break;
            }
        }
        return array_unique($allDeptIds);
    }
}
