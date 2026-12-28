<?php

namespace app\service\import;

/**
 * 数据导入处理器接口
 *
 * 每张可导入的数据表对应一个处理器，负责将校验通过的行数据写入数据库。
 * 通用的解析、格式校验、字典转换、关联反查、唯一性校验由 TableImportService 完成，
 * 处理器只需实现与表结构相关的保存逻辑。
 */
interface ImportHandlerInterface
{
    /**
     * 保存一行数据（在事务中被逐行调用，文件内行的先后顺序即调用顺序）
     *
     * @param array $row  行数据（键为字段标识，值已完成字典/格式转换），附带 _row=Excel行号
     * @param array $refs 关联列解析结果：field => ['source' => 'db'|'file', 'id' => 主键|null, 'value' => 填写的名称]
     * @param array $ctx  上下文：oper_name=操作人
     */
    public function save(array $row, array $refs, array $ctx): void;
}
