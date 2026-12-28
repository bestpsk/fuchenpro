<?php

namespace app\service\import;

use app\service\BizEnterpriseService;

/**
 * 企业数据导入处理器
 *
 * 服务人由 EnterpriseRowValidator 预解析（_server_user_id/_server_user_name），
 * 拼音与创建时间由 BizEnterpriseService::insertEnterprise 自动生成（与企业信息页面新增一致）。
 */
class EnterpriseImportHandler implements ImportHandlerInterface
{
    public function save(array $row, array $refs, array $ctx): void
    {
        (new BizEnterpriseService())->insertEnterprise([
            'enterprise_name' => $row['enterprise_name'],
            // boss_name/phone 为 NOT NULL 列，空值按空串入库；企业类型/级别留空时与页面新增一致取默认取值
            'boss_name' => $row['boss_name'] ?: '',
            'phone' => $row['phone'] ?: '',
            'enterprise_type' => $row['enterprise_type'] ?: '1',
            'enterprise_level' => $row['enterprise_level'] ?: '3',
            'server_user_id' => $row['_server_user_id'] ?? null,
            'server_user_name' => $row['_server_user_name'] ?: null,
            'cooperation_start_date' => $row['cooperation_start_date'] ?: null,
            'cooperation_end_date' => $row['cooperation_end_date'] ?: null,
            'status' => $row['status'] ?: '0',
            'remark' => $row['remark'] ?: null,
            'create_by' => $ctx['oper_name'] ?? '',
        ]);
    }
}
