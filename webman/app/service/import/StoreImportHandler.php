<?php

namespace app\service\import;

use app\service\BizStoreService;

/**
 * 门店数据导入处理器
 *
 * 所属企业由引擎关联反查（_refs.enterprise_name），企业名称由 BizStoreService::insertStore 按企业ID回填，
 * 与门店信息页面新增一致。（所属企业+门店名称）复合唯一由引擎校验。
 */
class StoreImportHandler implements ImportHandlerInterface
{
    public function save(array $row, array $refs, array $ctx): void
    {
        $ref = $refs['enterprise_name'] ?? null;
        $enterpriseId = $ref !== null ? (int)$ref['id'] : 0;
        if ($enterpriseId <= 0) {
            throw new \Exception('第' . $row['_row'] . '行：所属企业【' . ($row['enterprise_name'] ?? '') . '】未解析，请重新上传校验');
        }

        (new BizStoreService())->insertStore([
            'enterprise_id' => $enterpriseId,
            'store_name' => $row['store_name'],
            'manager_name' => $row['manager_name'] ?: null,
            'phone' => $row['phone'] ?: null,
            'wechat' => $row['wechat'] ?: null,
            'address' => $row['address'] ?: null,
            'business_hours' => $row['business_hours'] ?: null,
            'status' => $row['status'] ?: '0',
            'remark' => $row['remark'] ?: null,
            'create_by' => $ctx['oper_name'] ?? '',
        ]);
    }
}
