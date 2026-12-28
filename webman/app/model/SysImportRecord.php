<?php

namespace app\model;

use support\Model;

/**
 * 数据导入记录模型，记录每次模板导入的结果、文件指纹和错误报告
 */
class SysImportRecord extends Model
{
    protected $table = 'sys_import_record';
    protected $primaryKey = 'id';
    public $timestamps = false;

    protected $fillable = [
        'table_key', 'table_name', 'file_name', 'fingerprint', 'total_count',
        'success_count', 'fail_count', 'status', 'error_file', 'error_summary',
        'oper_name', 'create_time'
    ];
}
