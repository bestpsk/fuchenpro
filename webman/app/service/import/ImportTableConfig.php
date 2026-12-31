<?php

namespace app\service\import;

use app\model\BizCardItem;
use app\model\BizEnterprise;
use app\model\BizStore;
use app\model\SysDept;
use app\model\SysPost;
use app\model\SysUser;

/**
 * 数据导入中心表配置注册表
 *
 * 配置驱动：新增一张可导入的数据表时，只需在 all() 中增加一份配置
 * 并实现对应的 ImportHandlerInterface 处理器，无需修改引擎代码。
 *
 * 字段配置项说明：
 *   field        字段标识（行数据键名）
 *   name         Excel列名（中文表头）
 *   aliases      表头别名数组（如 card_amount1 ← '卡划'，兼容旧模板列名）
 *   required     是否必填
 *   type         校验类型：string/int/decimal/date/phone/email/dict/ref
 *   maxLength    最大长度（string）
 *   readConverterExp 字典类型字段的取值表达式：'0=正常,1=停用'（值=显示文本）
 *   dictType     系统字典类型（如 biz_enterprise_type）：取值与下拉从 sys_dict_data 运行时解析，与 readConverterExp 二选一
 *   defaultValue 默认值（按显示文本填写，留空表示无默认）
 *   columnOptional 文件中可缺省该列（旧模板缺列时按 0/空 计入，兼容旧模板）；列存在而单元格为空仍按必填报错
 *   ref          关联反查配置：model/column/filter/allowInFile/missingGuide
 *                （allowInFile 允许引用本文件中位于本行之前的值；missingGuide 为关联记录不存在时的引导文案）
 *   uniques      唯一性校验规则（文件内 + 数据库双重查重，空值跳过）：
 *                单字段 ['field'=>列,'label'=>名称,'model'=>模型,'column'=>DB列,'filter'=>条件,'skipEmpty'=>跳过空值]；
 *                复合唯一 ['fields'=>[列1,列2],'columns'=>[DB列1,DB列2],'label'=>名称,'model'=>模型,'filter'=>条件]
 *   example      示例值（用于模板"填写说明"页）
 *   prompt       填写说明（用于模板列批注和"填写说明"页）
 *
 * 表级配置项说明：
 *   step         导入步骤：1=第①步基础数据（综合模板工作簿批量导入），2=第②步订单历史数据（订单工作簿单独导入）
 *   maxRows      数据行数上限
 *   handler      落库处理器（实现 ImportHandlerInterface，逐行 save，整体在一个事务中）
 *   rowValidator 可选业务交叉校验器（如 SalesOrderRowValidator）：
 *                引擎通用校验后调用其 validate(array &$rows): array（返回 [['row'=>行号,'message'=>错误],...]），
 *                错误并入逐行错误报告；可向行数据写入 _ 前缀的辅助键（如落库目标）随行传递给处理器
 */
class ImportTableConfig
{
    // 返回全部可导入数据表配置，键为表标识
    public static function all(): array
    {
        return [
            'dept' => self::dept(),
            'post' => self::post(),
            'user' => self::user(),
            'enterprise' => self::enterprise(),
            'store' => self::store(),
            'card_item' => self::cardItem(),
            'sales_order' => self::salesOrder(),
        ];
    }

    // 按表标识获取配置，不存在返回null
    public static function get(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    // 部门数据（组织架构，支持多级部门）
    private static function dept(): array
    {
        return [
            'key' => 'dept',
            'name' => '部门数据',
            'group' => '组织架构',
            'order' => 1,
            'step' => 1,
            'description' => '导入部门（组织架构）。上级部门留空表示顶级部门；如导入多级部门，请把上级部门写在子部门的前面。',
            'sheetName' => '部门数据',
            'templateFile' => '综合导入模板',
            'maxRows' => 2000,
            'handler' => DeptImportHandler::class,
            'fields' => [
                [
                    'field' => 'dept_name', 'name' => '部门名称', 'required' => true, 'type' => 'string',
                    'maxLength' => 50, 'width' => 22, 'example' => '销售一部',
                    'prompt' => '必填。部门名称须唯一，不能与系统中已有部门或本表其他行重复',
                ],
                [
                    'field' => 'parent_name', 'name' => '上级部门名称', 'type' => 'ref', 'width' => 22,
                    'example' => '赛诺美生',
                    'prompt' => '选填。填写已存在部门的名称，或本表中位于本行之前的部门名称；留空表示顶级部门',
                    'ref' => ['model' => SysDept::class, 'column' => 'dept_name', 'filter' => ['del_flag' => '0'], 'allowInFile' => true],
                ],
                ['field' => 'leader', 'name' => '负责人', 'type' => 'string', 'maxLength' => 20, 'width' => 14, 'example' => '张三', 'prompt' => '选填'],
                ['field' => 'phone', 'name' => '联系电话', 'type' => 'phone', 'width' => 16, 'example' => '13800138000', 'prompt' => '选填。11位手机号'],
                ['field' => 'email', 'name' => '邮箱', 'type' => 'email', 'width' => 22, 'example' => 'dept@example.com', 'prompt' => '选填'],
                ['field' => 'order_num', 'name' => '显示顺序', 'type' => 'int', 'width' => 12, 'example' => '1', 'prompt' => '选填。数字越小越靠前，默认 0'],
                [
                    'field' => 'status', 'name' => '状态', 'type' => 'dict', 'width' => 12, 'example' => '正常',
                    'prompt' => '选填。从下拉列表中选择，默认"正常"',
                    'readConverterExp' => '0=正常,1=停用', 'defaultValue' => '正常',
                ],
            ],
            'uniques' => [
                ['field' => 'dept_name', 'label' => '部门名称', 'model' => SysDept::class, 'column' => 'dept_name', 'filter' => ['del_flag' => '0']],
            ],
        ];
    }

    // 岗位数据
    private static function post(): array
    {
        return [
            'key' => 'post',
            'name' => '岗位数据',
            'group' => '组织架构',
            'order' => 2,
            'step' => 1,
            'description' => '导入岗位信息。岗位编码、岗位名称均须唯一，已存在的岗位会报错，请勿重复导入。',
            'sheetName' => '岗位数据',
            'templateFile' => '综合导入模板',
            'maxRows' => 2000,
            'handler' => PostImportHandler::class,
            'fields' => [
                [
                    'field' => 'post_code', 'name' => '岗位编码', 'required' => true, 'type' => 'string',
                    'maxLength' => 64, 'width' => 18, 'example' => 'HR001',
                    'prompt' => '必填。岗位编码须唯一，如 HR001',
                ],
                [
                    'field' => 'post_name', 'name' => '岗位名称', 'required' => true, 'type' => 'string',
                    'maxLength' => 50, 'width' => 18, 'example' => '人事专员',
                    'prompt' => '必填。岗位名称须唯一',
                ],
                ['field' => 'post_sort', 'name' => '显示顺序', 'type' => 'int', 'width' => 12, 'example' => '1', 'prompt' => '选填。数字越小越靠前，默认 0'],
                [
                    'field' => 'status', 'name' => '状态', 'type' => 'dict', 'width' => 12, 'example' => '正常',
                    'prompt' => '选填。从下拉列表中选择，默认"正常"',
                    'readConverterExp' => '0=正常,1=停用', 'defaultValue' => '正常',
                ],
                ['field' => 'remark', 'name' => '备注', 'type' => 'string', 'maxLength' => 500, 'width' => 30, 'example' => '负责招聘培训', 'prompt' => '选填'],
            ],
            'uniques' => [
                ['field' => 'post_code', 'label' => '岗位编码', 'model' => SysPost::class, 'column' => 'post_code', 'filter' => []],
                ['field' => 'post_name', 'label' => '岗位名称', 'model' => SysPost::class, 'column' => 'post_name', 'filter' => []],
            ],
        ];
    }

    // 用户数据
    private static function user(): array
    {
        return [
            'key' => 'user',
            'name' => '用户数据',
            'group' => '组织架构',
            'order' => 3,
            'step' => 1,
            'description' => '导入系统登录用户。部门名称、岗位名称须填写系统中已存在的名称（请先导入部门/岗位数据），密码统一为系统初始密码。',
            'sheetName' => '用户数据',
            'templateFile' => '综合导入模板',
            'maxRows' => 2000,
            'handler' => UserImportHandler::class,
            'fields' => [
                [
                    'field' => 'user_name', 'name' => '登录名称', 'required' => true, 'type' => 'string',
                    'maxLength' => 30, 'width' => 18, 'example' => 'zhangsan',
                    'prompt' => '必填。登录账号，须唯一，建议使用拼音或英文',
                ],
                [
                    'field' => 'nick_name', 'name' => '用户姓名', 'required' => true, 'type' => 'string',
                    'maxLength' => 30, 'width' => 14, 'example' => '张三',
                    'prompt' => '必填。真实姓名',
                ],
                [
                    'field' => 'dept_name', 'name' => '部门名称', 'type' => 'ref', 'width' => 22,
                    'example' => '销售一部',
                    'prompt' => '选填。填写系统中已存在的部门名称，找不到时报错，不会自动创建部门',
                    'ref' => ['model' => SysDept::class, 'column' => 'dept_name', 'filter' => ['del_flag' => '0'], 'allowInFile' => false, 'missingGuide' => '请先完成第①步基础数据导入中的「部门数据」工作表（或在部门管理页面添加）'],
                ],
                [
                    'field' => 'post_name', 'name' => '岗位名称', 'type' => 'ref', 'width' => 18,
                    'example' => '人事专员',
                    'prompt' => '选填。填写系统中已存在的岗位名称，找不到时报错，不会自动创建岗位',
                    'ref' => ['model' => SysPost::class, 'column' => 'post_name', 'filter' => [], 'allowInFile' => false, 'missingGuide' => '请先完成第①步基础数据导入中的「岗位数据」工作表（或在岗位管理页面添加）'],
                ],
                ['field' => 'phonenumber', 'name' => '手机号码', 'type' => 'phone', 'width' => 16, 'example' => '13800138000', 'prompt' => '选填。11位手机号，已存在的手机号会报错'],
                ['field' => 'email', 'name' => '邮箱', 'type' => 'email', 'width' => 22, 'example' => 'zhangsan@example.com', 'prompt' => '选填。已存在的邮箱会报错'],
                [
                    'field' => 'sex', 'name' => '用户性别', 'type' => 'dict', 'width' => 12, 'example' => '男',
                    'prompt' => '选填。从下拉列表中选择，默认"未知"',
                    'readConverterExp' => '0=男,1=女,2=未知', 'defaultValue' => '未知',
                ],
                [
                    'field' => 'status', 'name' => '账号状态', 'type' => 'dict', 'width' => 12, 'example' => '正常',
                    'prompt' => '选填。从下拉列表中选择，默认"正常"',
                    'readConverterExp' => '0=正常,1=停用', 'defaultValue' => '正常',
                ],
                ['field' => 'remark', 'name' => '备注', 'type' => 'string', 'maxLength' => 500, 'width' => 30, 'example' => '2026年入职', 'prompt' => '选填'],
            ],
            'uniques' => [
                ['field' => 'user_name', 'label' => '登录名称', 'model' => SysUser::class, 'column' => 'user_name', 'filter' => ['del_flag' => '0']],
                ['field' => 'phonenumber', 'label' => '手机号码', 'model' => SysUser::class, 'column' => 'phonenumber', 'filter' => ['del_flag' => '0'], 'skipEmpty' => true],
                ['field' => 'email', 'label' => '邮箱', 'model' => SysUser::class, 'column' => 'email', 'filter' => ['del_flag' => '0'], 'skipEmpty' => true],
            ],
        ];
    }

    // 订单历史数据（业绩统计表），一行=一笔单据，按类别完整业务落库
    private static function salesOrder(): array
    {
        return [
            'key' => 'sales_order',
            'name' => '订单历史数据',
            'group' => '业务数据',
            'order' => 7,
            'step' => 2,
            'description' => '导入历史订单台账（业绩统计表格式，一行=一笔单据）。按「类别」完整落库：开单→销售订单+套盒，操作→操作记录+操作订单+套盒支数扣减，还款→还款记录+冲减欠款。'
                . '支数按 数量×卡项默认次数 自动换算（无需单独填支数）；同一顾客的开单行请写在该顾客操作/还款行之前（行序即导入序）；任一行不合法则整文件不导入，可下载错误报告修正后重传。',
            'sheetName' => '订单历史数据',
            'templateFile' => '订单历史数据导入模板',
            'maxRows' => 500,
            'handler' => SalesOrderImportHandler::class,
            'rowValidator' => SalesOrderRowValidator::class,
            'fields' => [
                [
                    'field' => 'dept_name', 'name' => '部门', 'required' => true, 'type' => 'ref', 'width' => 16,
                    'example' => '销售一部',
                    'prompt' => '必填。单据归属部门（业绩归属/数据权限用），填写系统中已存在的部门名称；销售人/管理人不要求在本部门（同名多人时用本列区分）',
                    'ref' => ['model' => SysDept::class, 'column' => 'dept_name', 'filter' => ['del_flag' => '0'], 'allowInFile' => false, 'missingGuide' => '请先完成第①步基础数据导入中的「部门数据」工作表（或在部门管理页面添加）'],
                ],
                [
                    'field' => 'salesperson_name', 'name' => '销售人', 'required' => true, 'type' => 'string',
                    'maxLength' => 30, 'width' => 12, 'example' => '羽倩',
                    'prompt' => '必填。系统用户姓名（用户姓名=登录用户的姓名），按姓名定位、不限部门，用于业绩归属；同名多人时请把「部门」填成本人所在部门区分',
                ],
                [
                    'field' => 'manager_name', 'name' => '管理人', 'type' => 'string', 'maxLength' => 30, 'width' => 12,
                    'example' => '张三',
                    'prompt' => '选填。系统用户姓名，按姓名定位、不限部门（可与销售人不同部门，如子部门销售+父部门管理）；没有请留空',
                ],
                [
                    'field' => 'enterprise_name', 'name' => '企业', 'required' => true, 'type' => 'ref', 'width' => 20,
                    'example' => '赛诺美生',
                    'prompt' => '必填。填写系统中已存在的企业名称',
                    'ref' => ['model' => BizEnterprise::class, 'column' => 'enterprise_name', 'filter' => [], 'allowInFile' => false, 'missingGuide' => '请先完成第①步基础数据导入中的「企业数据」工作表（或在企业信息页面添加）'],
                ],
                [
                    'field' => 'store_name', 'name' => '门店', 'required' => true, 'type' => 'ref', 'width' => 18,
                    'example' => '形象店',
                    'prompt' => '必填。填写系统中已存在的门店名称，且须属于「企业」',
                    'ref' => ['model' => BizStore::class, 'column' => 'store_name', 'filter' => [], 'allowInFile' => false, 'missingGuide' => '请先完成第①步基础数据导入中的「门店数据」工作表（或在门店信息页面添加）'],
                ],
                [
                    'field' => 'biz_date', 'name' => '日期', 'required' => true, 'type' => 'date', 'width' => 12,
                    'example' => '2026-10-22',
                    'prompt' => '必填。单据日期，支持 yyyy-MM-dd 或 yyyy/M/d（WPS/Excel 自动识别成日期格式的单元格也可直接导入），不能晚于今天；订单/套盒/操作/还款均按此日期入账',
                ],
                [
                    'field' => 'customer_name', 'name' => '顾客姓名', 'required' => true, 'type' => 'string',
                    'maxLength' => 50, 'width' => 12, 'example' => '江彩燕',
                    'prompt' => '必填。顾客姓名，系统中不存在时自动建档（按 姓名+门店 归并）',
                ],
                [
                    'field' => 'category', 'name' => '类别', 'required' => true, 'type' => 'dict', 'width' => 10,
                    'example' => '开单',
                    'prompt' => '必填。从下拉列表中选择：开单=销售开单，操作=持卡操作（扣减套餐支数），还款=归还欠款',
                    'readConverterExp' => '0=开单,1=操作,2=还款',
                ],
                [
                    'field' => 'package_name', 'name' => '卡项名称', 'required' => true, 'type' => 'ref', 'width' => 18,
                    'example' => '森润套', 'aliases' => ['套餐名称'],
                    'prompt' => '必填。填写系统中已存在的卡项名称（每套支数=卡项的默认次数，入库/消耗支数按 数量×默认次数 自动换算）',
                    'ref' => ['model' => BizCardItem::class, 'column' => 'card_item_name', 'filter' => [], 'allowInFile' => false, 'missingGuide' => '请先完成第①步基础数据导入中的「卡项数据」工作表（或在卡项管理页面添加）'],
                ],
                [
                    'field' => 'unit_price', 'name' => '单价', 'required' => true, 'type' => 'decimal', 'width' => 10,
                    'example' => '2390',
                    'prompt' => '必填。元/套，用于核对 套餐金额（单价×数量）',
                ],
                [
                    'field' => 'quantity', 'name' => '数量', 'required' => true, 'type' => 'decimal', 'width' => 10,
                    'example' => '1',
                    'prompt' => '必填。套数（可小数，照抄历史台账），用于核对 套餐金额；入库/消耗支数自动按 数量×卡项默认次数 换算',
                ],
                [
                    'field' => 'package_amount', 'name' => '套餐金额', 'required' => true, 'type' => 'decimal', 'width' => 12,
                    'example' => '2390',
                    'prompt' => '必填。核对：≈ 单价×数量（容差 0.01）',
                ],
                [
                    'field' => 'deal_amount', 'name' => '成交金额', 'required' => true, 'type' => 'decimal', 'width' => 12,
                    'example' => '2390',
                    'prompt' => '必填。订单成交金额（操作行=消耗金额），核对：现金+耗卡1+耗卡2+耗卡3+赠送+欠款=成交金额',
                ],
                [
                    'field' => 'cash_amount', 'name' => '现金', 'required' => true, 'type' => 'decimal', 'width' => 10,
                    'example' => '2390',
                    'prompt' => '必填。现金收款金额，没有填 0',
                ],
                [
                    'field' => 'card_amount1', 'name' => '耗卡1', 'required' => true, 'type' => 'decimal', 'width' => 10,
                    'example' => '0', 'aliases' => ['卡划'],
                    'prompt' => '必填。耗卡1 消耗金额，没有填 0（旧模板"卡划"列即耗卡1）',
                ],
                [
                    'field' => 'card_amount2', 'name' => '耗卡2', 'required' => true, 'type' => 'decimal', 'width' => 10,
                    'example' => '0', 'columnOptional' => true,
                    'prompt' => '必填。耗卡2 消耗金额，没有填 0',
                ],
                [
                    'field' => 'card_amount3', 'name' => '耗卡3', 'required' => true, 'type' => 'decimal', 'width' => 10,
                    'example' => '0', 'columnOptional' => true,
                    'prompt' => '必填。耗卡3 消耗金额，没有填 0',
                ],
                [
                    'field' => 'gift_amount', 'name' => '赠送', 'required' => true, 'type' => 'decimal', 'width' => 10,
                    'example' => '0', 'columnOptional' => true,
                    'prompt' => '必填。赠送金额，没有填 0',
                ],
                [
                    'field' => 'owed_amount', 'name' => '欠款', 'required' => true, 'type' => 'decimal', 'width' => 10,
                    'example' => '0',
                    'prompt' => '必填。欠款金额，必须为数字（不要带"欠款"等文字），没有填 0',
                ],
                [
                    'field' => 'plan_selectable', 'name' => '可生成订单方案', 'type' => 'dict', 'width' => 14,
                    'dictType' => 'sys_yes_no', 'example' => '否',
                    'prompt' => '选填。仅「开单」行有效：该订单是否可被选择生成订单方案。是/否，留空或填「否」均按「否」——历史订单多数已发货给门店，默认不可生成方案；确未发货需生成方案的填「是」',
                ],
                [
                    'field' => 'related_order_no', 'name' => '关联订单编号', 'type' => 'string', 'maxLength' => 30, 'width' => 18,
                    'example' => 'SO202610220001',
                    'prompt' => '选填。操作/还款行指定目标套盒用：填写原开单订单的订单编号（系统中已有的订单）；留空按 顾客+卡项名称 匹配。本文件内新建的开单行不填此项，请把开单行写在前面',
                ],
                [
                    'field' => 'remark', 'name' => '备注', 'type' => 'string', 'maxLength' => 500, 'width' => 24,
                    'example' => '老客补录',
                    'prompt' => '选填',
                ],
            ],
        ];
    }

    // 企业数据（合作美容院，第①步基础数据）
    private static function enterprise(): array
    {
        return [
            'key' => 'enterprise',
            'name' => '企业数据',
            'group' => '基础数据',
            'order' => 4,
            'step' => 1,
            'description' => '导入企业（合作美容院）信息。企业名称须唯一，已存在的企业会报错；服务人选填，按用户姓名解析。',
            'sheetName' => '企业数据',
            'templateFile' => '综合导入模板',
            'maxRows' => 2000,
            'handler' => EnterpriseImportHandler::class,
            'rowValidator' => EnterpriseRowValidator::class,
            'fields' => [
                [
                    'field' => 'enterprise_name', 'name' => '企业名称', 'required' => true, 'type' => 'string',
                    'maxLength' => 50, 'width' => 22, 'example' => '赛诺美生',
                    'prompt' => '必填。企业名称须唯一，不能与系统中已有企业或本表其他行重复',
                ],
                ['field' => 'boss_name', 'name' => '老板姓名', 'type' => 'string', 'maxLength' => 20, 'width' => 14, 'example' => '王总', 'prompt' => '选填'],
                ['field' => 'phone', 'name' => '联系电话', 'type' => 'phone', 'width' => 16, 'example' => '13800138000', 'prompt' => '选填。11位手机号'],
                [
                    'field' => 'enterprise_type', 'name' => '企业类型', 'type' => 'dict', 'width' => 14,
                    'dictType' => 'biz_enterprise_type', 'prompt' => '选填。从下拉列表中选择',
                ],
                [
                    'field' => 'enterprise_level', 'name' => '企业级别', 'type' => 'dict', 'width' => 14,
                    'dictType' => 'biz_enterprise_level', 'prompt' => '选填。从下拉列表中选择',
                ],
                [
                    'field' => 'server_user_name', 'name' => '服务人', 'type' => 'string', 'maxLength' => 30, 'width' => 12,
                    'example' => '张三',
                    'prompt' => '选填。填写系统用户姓名（用户管理中的"用户姓名"）；不存在或同名多人会报错',
                ],
                ['field' => 'cooperation_start_date', 'name' => '合作开始日期', 'type' => 'date', 'width' => 14, 'example' => '2026-01-01', 'prompt' => '选填。yyyy-MM-dd'],
                ['field' => 'cooperation_end_date', 'name' => '合作结束日期', 'type' => 'date', 'width' => 14, 'example' => '2027-01-01', 'prompt' => '选填。yyyy-MM-dd'],
                [
                    'field' => 'status', 'name' => '状态', 'type' => 'dict', 'width' => 12, 'example' => '正常',
                    'prompt' => '选填。从下拉列表中选择，默认"正常"',
                    'readConverterExp' => '0=正常,1=停用', 'defaultValue' => '正常',
                ],
                ['field' => 'remark', 'name' => '备注', 'type' => 'string', 'maxLength' => 500, 'width' => 30, 'example' => '2026年签约', 'prompt' => '选填'],
            ],
            'uniques' => [
                ['field' => 'enterprise_name', 'label' => '企业名称', 'model' => BizEnterprise::class, 'column' => 'enterprise_name', 'filter' => []],
            ],
        ];
    }

    // 门店数据（第①步基础数据）
    private static function store(): array
    {
        return [
            'key' => 'store',
            'name' => '门店数据',
            'group' => '基础数据',
            'order' => 5,
            'step' => 1,
            'description' => '导入门店信息。所属企业须已存在（请先导入企业数据）；（所属企业+门店名称）组合须唯一。',
            'sheetName' => '门店数据',
            'templateFile' => '综合导入模板',
            'maxRows' => 2000,
            'handler' => StoreImportHandler::class,
            'fields' => [
                [
                    'field' => 'store_name', 'name' => '门店名称', 'required' => true, 'type' => 'string',
                    'maxLength' => 50, 'width' => 18, 'example' => '形象店',
                    'prompt' => '必填。门店名称（同一企业下须唯一，不同企业可重名）',
                ],
                [
                    'field' => 'enterprise_name', 'name' => '所属企业', 'required' => true, 'type' => 'ref', 'width' => 22,
                    'example' => '赛诺美生',
                    'prompt' => '必填。填写系统中已存在的企业名称',
                    'ref' => ['model' => BizEnterprise::class, 'column' => 'enterprise_name', 'filter' => [], 'allowInFile' => false, 'missingGuide' => '请先完成第①步基础数据导入中的「企业数据」工作表（或在企业信息页面添加）'],
                ],
                ['field' => 'manager_name', 'name' => '负责人', 'type' => 'string', 'maxLength' => 20, 'width' => 14, 'example' => '李四', 'prompt' => '选填'],
                ['field' => 'phone', 'name' => '联系电话', 'type' => 'phone', 'width' => 16, 'example' => '13800138000', 'prompt' => '选填。11位手机号'],
                ['field' => 'wechat', 'name' => '微信', 'type' => 'string', 'maxLength' => 50, 'width' => 16, 'example' => 'store_wx', 'prompt' => '选填'],
                ['field' => 'address', 'name' => '地址', 'type' => 'string', 'maxLength' => 255, 'width' => 30, 'example' => '北京市朝阳区xx路1号', 'prompt' => '选填'],
                ['field' => 'business_hours', 'name' => '营业时间', 'type' => 'string', 'maxLength' => 50, 'width' => 16, 'example' => '09:00-21:00', 'prompt' => '选填'],
                [
                    'field' => 'status', 'name' => '状态', 'type' => 'dict', 'width' => 12, 'example' => '正常',
                    'prompt' => '选填。从下拉列表中选择，默认"正常"',
                    'readConverterExp' => '0=正常,1=停用', 'defaultValue' => '正常',
                ],
                ['field' => 'remark', 'name' => '备注', 'type' => 'string', 'maxLength' => 500, 'width' => 30, 'example' => '', 'prompt' => '选填'],
            ],
            'uniques' => [
                ['fields' => ['enterprise_name', 'store_name'], 'label' => '所属企业+门店名称', 'model' => BizStore::class, 'columns' => ['enterprise_name', 'store_name'], 'filter' => []],
            ],
        ];
    }

    // 卡项数据（套盒规格，第①步基础数据）
    private static function cardItem(): array
    {
        return [
            'key' => 'card_item',
            'name' => '卡项数据',
            'group' => '基础数据',
            'order' => 6,
            'step' => 1,
            'description' => '导入卡项（套盒规格）信息。卡项编码、卡项名称均须唯一；默认次数=每套支数（订单导入的支数换算依据）。',
            'sheetName' => '卡项数据',
            'templateFile' => '综合导入模板',
            'maxRows' => 2000,
            'handler' => CardItemImportHandler::class,
            'fields' => [
                [
                    'field' => 'card_item_code', 'name' => '卡项编码', 'required' => true, 'type' => 'string',
                    'maxLength' => 64, 'width' => 16, 'example' => 'KX001',
                    'prompt' => '必填。卡项编码须唯一，如 KX001',
                ],
                [
                    'field' => 'card_item_name', 'name' => '卡项名称', 'required' => true, 'type' => 'string',
                    'maxLength' => 50, 'width' => 18, 'example' => '森润套',
                    'prompt' => '必填。卡项名称须唯一',
                ],
                [
                    'field' => 'category', 'name' => '类别', 'type' => 'dict', 'width' => 14,
                    'dictType' => 'biz_card_item_category', 'prompt' => '选填。从下拉列表中选择',
                ],
                ['field' => 'default_quantity', 'name' => '默认次数', 'type' => 'int', 'width' => 12, 'example' => '70', 'prompt' => '选填。每套支数（正整数），订单导入按 数量×默认次数 自动换算入库/消耗支数'],
                ['field' => 'suggested_price', 'name' => '建议成交价', 'type' => 'decimal', 'width' => 14, 'example' => '2390', 'prompt' => '选填。元/套'],
                ['field' => 'default_unit_price', 'name' => '默认单次价', 'type' => 'decimal', 'width' => 14, 'example' => '34', 'prompt' => '选填。元/次'],
                [
                    'field' => 'status', 'name' => '状态', 'type' => 'dict', 'width' => 12, 'example' => '正常',
                    'prompt' => '选填。从下拉列表中选择，默认"正常"',
                    'readConverterExp' => '0=正常,1=停用', 'defaultValue' => '正常',
                ],
                ['field' => 'remark', 'name' => '备注', 'type' => 'string', 'maxLength' => 500, 'width' => 30, 'example' => '', 'prompt' => '选填'],
            ],
            'uniques' => [
                ['field' => 'card_item_code', 'label' => '卡项编码', 'model' => BizCardItem::class, 'column' => 'card_item_code', 'filter' => []],
                ['field' => 'card_item_name', 'label' => '卡项名称', 'model' => BizCardItem::class, 'column' => 'card_item_name', 'filter' => []],
            ],
        ];
    }
}
