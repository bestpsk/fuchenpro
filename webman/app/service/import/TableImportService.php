<?php

namespace app\service\import;

use app\model\SysDictData;
use app\model\SysImportRecord;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use support\Db;
use support\Response;

/**
 * 通用数据导入服务（配置驱动）
 *
 * 「下载模板 → 填写数据 → 上传校验预览 → 确认导入」流程的后端引擎：
 *  1. 解析 Excel（按中文表头匹配列，保留行号用于错误定位）
 *  2. 校验（必填 → 格式 → 字典 → 关联反查 → 文件内/数据库唯一性），收集逐行错误
 *  3. 导入（单文件单事务，全部校验通过才执行；成功/失败均写入导入记录，失败生成错误报告）
 *  4. 幂等防重（解析后行数据指纹，相同内容不允许重复导入；修正重传时未改动的工作表自动跳过）
 *
 * 模板分两个工作簿：综合导入模板（使用说明+第①步基础数据 6 张工作表）、订单历史数据导入模板（第②步 1 张工作表）。
 * 新增数据表只需在 ImportTableConfig 增加配置并实现对应处理器。
 */
class TableImportService
{
    const MAX_ERROR_REPORT_ROWS = 200;   // 预览接口返回的错误明细上限（完整明细在错误报告中）
    const PREVIEW_SAMPLE_ROWS = 10;      // 预览接口返回的数据样例行数

    private $dictTypeCache = [];         // 系统字典缓存：dictType => [显示文本 => 字段值]
    private $compositeUniqueCache = [];  // 复合唯一查重缓存：规则序号 => 组合键 => 是否已存在

    // 返回全部可导入数据表（供前端卡片展示），按 order 排序
    public function getTables(): array
    {
        $list = [];
        foreach (ImportTableConfig::all() as $config) {
            $fields = [];
            foreach ($config['fields'] as $f) {
                $fields[] = [
                    'name' => $f['name'],
                    'required' => !empty($f['required']),
                    'prompt' => $f['prompt'] ?? '',
                    'example' => $f['example'] ?? '',
                ];
            }
            $list[] = [
                'key' => $config['key'],
                'name' => $config['name'],
                'group' => $config['group'],
                'order' => $config['order'],
                'step' => $config['step'] ?? 1,
                'description' => $config['description'],
                'template_file' => $config['templateFile'],
                'fields' => $fields,
            ];
        }
        usort($list, function ($a, $b) {
            return $a['order'] <=> $b['order'];
        });
        return $list;
    }

    // 生成综合导入模板（第①步）：「使用说明」+ 部门/岗位/用户/企业/门店/卡项 6 张数据工作表
    public function buildCombinedTemplate(): Response
    {
        $spreadsheet = new Spreadsheet();

        // 使用说明工作表：两步流程 + 导入顺序 + 各表填写说明
        $info = $spreadsheet->getActiveSheet();
        $info->setTitle('使用说明');
        $info->getColumnDimension('A')->setWidth(18);
        $info->getColumnDimension('B')->setWidth(12);
        $info->getColumnDimension('C')->setWidth(60);
        $info->getColumnDimension('D')->setWidth(24);
        $info->getCell('A1')->setValue('数据导入中心 综合导入模板（使用说明）')->getStyle()->getFont()->setBold(true)->setSize(14);
        $info->getCell('A2')->setValue('导入分两步：第①步 上传本工作簿导入基础数据（按 部门→岗位→用户→企业→门店→卡项 顺序批量导入，空工作表自动跳过）；第②步 使用「订单历史数据导入模板.xlsx」导入订单历史数据。');
        $info->getCell('A3')->setValue('注意：请勿修改各数据工作表的表头（列名和顺序保持模板原样）；带 * 的列为必填；数据从第 2 行开始填写，整行留空自动忽略；订单模板旧"卡划"列=耗卡1。');

        $r = 5;
        foreach (ImportTableConfig::all() as $config) {
            if (intval($config['step'] ?? 1) !== 1) {
                continue;
            }
            $r = $this->appendUsageSection($info, $config, $r);
        }

        // 数据工作表（表头+必填标记+列批注+字典下拉）
        foreach (ImportTableConfig::all() as $config) {
            if (intval($config['step'] ?? 1) === 1) {
                $this->addDataSheet($spreadsheet, $config);
            }
        }

        return $this->outputExcel($spreadsheet, '综合导入模板');
    }

    // 生成订单历史数据导入模板（第②步）：仅「订单历史数据」1 张工作表（填写说明由列批注承载）
    public function buildOrderTemplate(): Response
    {
        $config = $this->getConfig('sales_order');
        $spreadsheet = new Spreadsheet();
        $this->addDataSheet($spreadsheet, $config);
        $spreadsheet->removeSheetByIndex(0);
        $spreadsheet->setActiveSheetIndex(0);
        return $this->outputExcel($spreadsheet, $config['templateFile']);
    }

    // 向"使用说明"工作表追加一张数据表的填写说明，返回下一个可用行号
    private function appendUsageSection($info, array $config, int $r): int
    {
        $info->getCell('A' . $r)->setValue('【' . $config['name'] . '】' . $config['description'])->getStyle()->getFont()->setBold(true);
        $r++;
        foreach (['列名', '是否必填', '填写说明', '示例'] as $i => $title) {
            $cell = $info->getCell($this->columnLetter($i) . $r);
            $cell->setValue($title)->getStyle()->getFont()->setBold(true);
            $cell->getStyle()->getFill()->setFillType(Fill::FILL_SOLID);
            $cell->getStyle()->getFill()->getStartColor()->setRGB('D9E1F2');
        }
        foreach ($config['fields'] as $field) {
            $r++;
            $info->getCell('A' . $r)->setValue($field['name']);
            $info->getCell('B' . $r)->setValue(!empty($field['required']) ? '必填' : '选填');
            $info->getCell('C' . $r)->setValue($field['prompt'] ?? '');
            $info->getCell('D' . $r)->setValue($field['example'] ?? '');
        }
        return $r + 2;
    }

    // 生成单张数据工作表（表头+必填标记+列批注+字典下拉），综合模板与订单模板共用
    private function addDataSheet(Spreadsheet $spreadsheet, array $config): void
    {
        $fields = $config['fields'];
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle($config['sheetName']);

        $col = 0;
        foreach ($fields as $field) {
            $letter = $this->columnLetter($col);
            $cell = $sheet->getCell($letter . '1');
            $cell->setValue(!empty($field['required']) ? $field['name'] . ' *' : $field['name']);
            $style = $cell->getStyle();
            $style->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
            $style->getFill()->setFillType(Fill::FILL_SOLID);
            $style->getFill()->getStartColor()->setRGB('4F81BD');
            $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $style->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getColumnDimension($letter)->setWidth($field['width'] ?? 16);

            if (!empty($field['prompt'])) {
                $comment = $sheet->getComment($letter . '1');
                $comment->setAuthor('填写说明');
                $promptText = new RichText();
                $promptText->createText($field['prompt']);
                $comment->setText($promptText);
            }

            // 字典列生成下拉校验，防止填写无效取值
            if (($field['type'] ?? '') === 'dict') {
                $labels = array_keys($this->dictMap($field));
                $validation = new DataValidation();
                $validation->setType(DataValidation::TYPE_LIST)
                    ->setFormula1('"' . implode(',', $labels) . '"')
                    ->setAllowBlank(true)
                    ->setShowErrorMessage(true)
                    ->setErrorStyle(DataValidation::STYLE_STOP)
                    ->setErrorTitle('取值无效')
                    ->setError('请从下拉列表中选择：' . implode(' / ', $labels));
                $sheet->setDataValidation($letter . '2:' . $letter . ($config['maxRows'] + 1), $validation);
            }
            $col++;
        }
        $sheet->getRowDimension(1)->setRowHeight(24);
        $sheet->freezePane('A2');
    }

    // 校验预览：解析并校验文件，返回统计、错误明细和数据样例，不写入任何数据
    public function preview(string $tableKey, $file): array
    {
        $config = $this->getConfig($tableKey);
        $rows = $this->parseFile($config, $file);
        $result = $this->validate($config, $rows);
        return $this->buildPreviewData($config, $rows, $result);
    }

    /**
     * 确认导入：解析 → 校验 →（全部通过）单事务导入 → 写入导入记录
     * 返回数组：success=是否导入成功；失败时附 errors/message 说明原因
     */
    public function execute(string $tableKey, $file, string $operName): array
    {
        $config = $this->getConfig($tableKey);
        $rows = $this->parseFile($config, $file);
        if (empty($rows)) {
            throw new \Exception('文件中没有可导入的数据行（数据请从第2行开始填写）');
        }

        $fileName = method_exists($file, 'getUploadName') ? $file->getUploadName() : '未命名文件';
        // 指纹按解析后的行数据计算：重传修正文件时未改动的工作表自动判重跳过，只补导修正过的工作表
        $fingerprint = $tableKey . ':' . md5(json_encode($rows, JSON_UNESCAPED_UNICODE));

        // 幂等防重：相同内容的文件不允许重复导入（放在校验前，避免已导入数据被误判为重复错误）
        $dup = SysImportRecord::where('fingerprint', $fingerprint)
            ->where('status', '1')
            ->orderBy('id', 'desc')
            ->first();
        if ($dup) {
            return [
                'success' => false,
                'recordId' => $dup->id,
                'message' => "相同内容的文件已于 {$dup->create_time} 导入成功（记录ID {$dup->id}），请勿重复导入",
                'total' => count($rows),
                'validCount' => count($rows),
                'errorCount' => 0,
                'errors' => [],
                'dataPreview' => [],
            ];
        }

        $result = $this->validate($config, $rows);

        // 存在校验错误：不导入任何数据，生成错误报告并记录本次失败
        if ($result['errorCount'] > 0) {
            $errorFile = $this->saveErrorReport($config, $rows, $result['errors']);
            $record = $this->createRecord([
                'table_key' => $config['key'],
                'table_name' => $config['name'],
                'file_name' => $fileName,
                'fingerprint' => $fingerprint,
                'total_count' => count($rows),
                'success_count' => 0,
                'fail_count' => $result['errorCount'],
                'status' => '2',
                'error_file' => $errorFile,
                'error_summary' => $this->summarizeErrors($result['errors']),
                'oper_name' => $operName,
            ]);
            $data = $this->buildPreviewData($config, $rows, $result);
            $data['success'] = false;
            $data['recordId'] = $record->id;
            $data['message'] = '校验未通过，未导入任何数据。请下载错误报告修正后重新上传。';
            return $data;
        }

        // 单文件单事务导入
        try {
            Db::transaction(function () use ($config, $result, $operName) {
                $handlerClass = $config['handler'];
                $handler = new $handlerClass();
                foreach ($result['rows'] as $row) {
                    $handler->save($row, $row['_refs'], ['oper_name' => $operName]);
                }
            });
        } catch (\Throwable $e) {
            $record = $this->createRecord([
                'table_key' => $config['key'],
                'table_name' => $config['name'],
                'file_name' => $fileName,
                'fingerprint' => $fingerprint,
                'total_count' => count($rows),
                'success_count' => 0,
                'fail_count' => count($rows),
                'status' => '2',
                'error_summary' => '导入异常已回滚：' . $e->getMessage(),
                'oper_name' => $operName,
            ]);
            return [
                'success' => false,
                'recordId' => $record->id,
                'message' => '导入过程发生异常，已回滚全部数据：' . $e->getMessage(),
                'total' => count($rows),
                'validCount' => count($rows),
                'errorCount' => 0,
                'errors' => [],
                'dataPreview' => [],
            ];
        }

        $record = $this->createRecord([
            'table_key' => $config['key'],
            'table_name' => $config['name'],
            'file_name' => $fileName,
            'fingerprint' => $fingerprint,
            'total_count' => count($rows),
            'success_count' => count($rows),
            'fail_count' => 0,
            'status' => '1',
            'oper_name' => $operName,
        ]);

        return [
            'success' => true,
            'recordId' => $record->id,
            'message' => '导入成功',
            'totalCount' => count($rows),
            'successCount' => count($rows),
        ];
    }

    // ==================== 批量导入（按工作簿整批处理） ====================

    /**
     * 批量校验预览（综合模板/订单模板），不写入任何数据：
     * 按导入顺序逐表解析校验，缺失/空工作表自动跳过；
     * 前置工作表将新建的记录对后续工作表乐观放行（跨表引用），导入阶段按真实库校验
     */
    public function previewBatch($file): array
    {
        $spreadsheet = $this->loadSpreadsheet($file);
        $step = $this->detectStep($spreadsheet);
        $fileName = method_exists($file, 'getUploadName') ? $file->getUploadName() : '未命名文件';

        $tables = [];
        $seedRefValues = [];
        $usedSeed = false;
        foreach ($this->stepTables($step) as $config) {
            $sheetName = $config['sheetName'];
            if (!$spreadsheet->sheetNameExists($sheetName)) {
                $tables[] = $this->batchResult($config, 'skipped', '本文件未提供该工作表，已跳过');
                continue;
            }
            $rows = $this->parseSheet($config, $spreadsheet->getSheetByName($sheetName));
            if (empty($rows)) {
                $tables[] = $this->batchResult($config, 'skipped', '工作表无数据行（数据请从第2行开始填写），已跳过');
                continue;
            }
            $result = $this->validate($config, $rows, $seedRefValues);
            foreach ($result['rows'] as $row) {
                foreach ($row['_refs'] as $ref) {
                    if (($ref['source'] ?? '') === 'seed') {
                        $usedSeed = true;
                        break 2;
                    }
                }
            }
            $tables[] = $this->batchResult(
                $config,
                $result['errorCount'] > 0 ? 'error' : 'ok',
                $result['errorCount'] > 0 ? '校验未通过，请修正后重新上传' : '校验通过',
                $this->buildPreviewData($config, $rows, $result)
            );
            $seedRefValues = $this->mergeSeedableValues($seedRefValues, $this->buildSeedRefs($result['rows']));
        }

        return [
            'step' => $step,
            'fileName' => $fileName,
            'tables' => $tables,
            'notice' => $usedSeed ? '部分关联记录将由前置工作表新建；若前置工作表存在错误未导入，导入时关联校验可能不通过' : '',
        ];
    }

    /**
     * 批量确认导入（综合模板/订单模板）：
     * 按导入顺序逐表执行，每表独立事务（一表失败不影响其他表），跳过的表不写导入记录；
     * 关联按真实库校验（前置表已提交可查，前置表失败则后续表引用真实报错，防悬空关联）；
     * 幂等防重按表数据指纹：修正重传时未改动的工作表自动跳过，只补导修正过的工作表。
     * 返回逐表结果：imported / skipped（附原因）/ failed（附错误明细与导入记录）
     */
    public function executeBatch($file, string $operName): array
    {
        $spreadsheet = $this->loadSpreadsheet($file);
        $step = $this->detectStep($spreadsheet);
        $fileName = method_exists($file, 'getUploadName') ? $file->getUploadName() : '未命名文件';

        $tables = [];
        foreach ($this->stepTables($step) as $config) {
            $sheetName = $config['sheetName'];
            if (!$spreadsheet->sheetNameExists($sheetName)) {
                $tables[] = $this->batchResult($config, 'skipped', '本文件未提供该工作表，已跳过');
                continue;
            }
            $rows = $this->parseSheet($config, $spreadsheet->getSheetByName($sheetName));
            if (empty($rows)) {
                $tables[] = $this->batchResult($config, 'skipped', '工作表无数据行，已跳过');
                continue;
            }

            // 幂等防重：相同内容的工作表不允许重复导入
            $fingerprint = $config['key'] . ':' . md5(json_encode($rows, JSON_UNESCAPED_UNICODE));
            $dup = SysImportRecord::where('fingerprint', $fingerprint)
                ->where('status', '1')
                ->orderBy('id', 'desc')
                ->first();
            if ($dup) {
                $tables[] = $this->batchResult($config, 'skipped', "相同内容已于 {$dup->create_time} 导入成功（记录ID {$dup->id}），已跳过", [], ['recordId' => $dup->id]);
                continue;
            }

            $fileLabel = $fileName . '（' . $sheetName . '）';
            $result = $this->validate($config, $rows);
            if ($result['errorCount'] > 0) {
                $errorFile = $this->saveErrorReport($config, $rows, $result['errors']);
                $record = $this->createRecord([
                    'table_key' => $config['key'],
                    'table_name' => $config['name'],
                    'file_name' => $fileLabel,
                    'fingerprint' => $fingerprint,
                    'total_count' => count($rows),
                    'success_count' => 0,
                    'fail_count' => $result['errorCount'],
                    'status' => '2',
                    'error_file' => $errorFile,
                    'error_summary' => $this->summarizeErrors($result['errors']),
                    'oper_name' => $operName,
                ]);
                $tables[] = $this->batchResult($config, 'failed', '校验未通过，本表未导入任何数据，请下载错误报告修正后重新上传', $this->buildPreviewData($config, $rows, $result), ['recordId' => $record->id]);
                continue;
            }

            try {
                Db::transaction(function () use ($config, $result, $operName) {
                    $handlerClass = $config['handler'];
                    $handler = new $handlerClass();
                    foreach ($result['rows'] as $row) {
                        $handler->save($row, $row['_refs'], ['oper_name' => $operName]);
                    }
                });
            } catch (\Throwable $e) {
                $record = $this->createRecord([
                    'table_key' => $config['key'],
                    'table_name' => $config['name'],
                    'file_name' => $fileLabel,
                    'fingerprint' => $fingerprint,
                    'total_count' => count($rows),
                    'success_count' => 0,
                    'fail_count' => count($rows),
                    'status' => '2',
                    'error_summary' => '导入异常已回滚：' . $e->getMessage(),
                    'oper_name' => $operName,
                ]);
                $tables[] = $this->batchResult($config, 'failed', '导入过程发生异常，本表已回滚：' . $e->getMessage(), [], ['recordId' => $record->id]);
                continue;
            }

            $record = $this->createRecord([
                'table_key' => $config['key'],
                'table_name' => $config['name'],
                'file_name' => $fileLabel,
                'fingerprint' => $fingerprint,
                'total_count' => count($rows),
                'success_count' => count($rows),
                'fail_count' => 0,
                'status' => '1',
                'oper_name' => $operName,
            ]);
            $tables[] = $this->batchResult($config, 'imported', '导入成功', [
                'total' => count($rows),
                'validCount' => count($rows),
                'errorCount' => 0,
            ], ['recordId' => $record->id]);
        }

        return [
            'step' => $step,
            'fileName' => $fileName,
            'tables' => $tables,
        ];
    }

    // 组装单个工作表的批量处理结果项（$data 为 buildPreviewData 的统计/错误/样例）
    private function batchResult(array $config, string $status, string $message, array $data = [], array $extra = []): array
    {
        return array_merge([
            'key' => $config['key'],
            'name' => $config['name'],
            'sheetName' => $config['sheetName'],
            'status' => $status,
            'message' => $message,
            'total' => intval($data['total'] ?? 0),
            'validCount' => intval($data['validCount'] ?? 0),
            'errorCount' => intval($data['errorCount'] ?? 0),
            'errors' => $data['errors'] ?? [],
            'dataPreview' => $data['dataPreview'] ?? [],
        ], $extra);
    }

    // 识别上传工作簿所属导入步骤：含任一第①步工作表 → 1（综合模板）；仅含订单工作表 → 2；都没有则报错
    private function detectStep(Spreadsheet $spreadsheet): int
    {
        $hasStep1 = false;
        $hasStep2 = false;
        foreach (ImportTableConfig::all() as $config) {
            $sheetName = $config['sheetName'] ?? '';
            if ($sheetName === '' || !$spreadsheet->sheetNameExists($sheetName)) {
                continue;
            }
            if (intval($config['step'] ?? 1) === 2) {
                $hasStep2 = true;
            } else {
                $hasStep1 = true;
            }
        }
        if ($hasStep1) {
            return 1;
        }
        if ($hasStep2) {
            return 2;
        }
        throw new \Exception('文件中未找到任何可导入的工作表，请使用导入中心下载的标准模板填写');
    }

    // 返回指定导入步骤的表配置，按 order（导入顺序）排序
    private function stepTables(int $step): array
    {
        $list = [];
        foreach (ImportTableConfig::all() as $config) {
            if (intval($config['step'] ?? 1) === $step) {
                $list[] = $config;
            }
        }
        usort($list, function ($a, $b) {
            return $a['order'] <=> $b['order'];
        });
        return $list;
    }

    // 提取本表将新建的引用值（字段标识/被引用列 => 取值集合），供后续工作表跨表引用乐观放行
    private function buildSeedRefs(array $rows): array
    {
        $seeds = [];
        foreach ($rows as $row) {
            foreach ($row as $field => $value) {
                if ($field === '' || $field[0] === '_') {
                    continue;
                }
                $value = trim((string)$value);
                if ($value !== '') {
                    $seeds[$field][$value] = true;
                }
            }
        }
        return $seeds;
    }

    // 合并跨表种子引用值：键 => [取值 => true]
    private function mergeSeedableValues(array $seed, array $add): array
    {
        foreach ($add as $field => $values) {
            foreach ($values as $value => $flag) {
                $seed[$field][$value] = true;
            }
        }
        return $seed;
    }

    // 生成错误报告Excel的下载响应（含全部错误行：行号 + 原始数据 + 错误原因）
    public function buildErrorReportResponse(string $tableKey, $file): Response
    {
        $config = $this->getConfig($tableKey);
        $rows = $this->parseFile($config, $file);
        $result = $this->validate($config, $rows);
        $spreadsheet = $this->buildErrorReport($config, $rows, $result['errors']);
        return $this->outputExcel($spreadsheet, $config['templateFile'] . '-错误报告');
    }

    // 分页查询导入记录
    public function recordList(array $params)
    {
        $query = SysImportRecord::query();
        if (!empty($params['table_key'])) {
            $query->where('table_key', $params['table_key']);
        }
        if (!empty($params['status'])) {
            $query->where('status', $params['status']);
        }
        $pageNum = intval($params['page_num'] ?? 1);
        $pageSize = intval($params['page_size'] ?? 10);
        return $query->orderBy('id', 'desc')->paginate($pageSize, ['*'], 'page', $pageNum);
    }

    // 获取导入记录中错误报告文件的相对路径（无错误报告返回null）
    public function recordErrorFilePath(int $recordId): ?string
    {
        $record = SysImportRecord::find($recordId);
        if (!$record || empty($record->error_file)) {
            return null;
        }
        return $record->error_file;
    }

    // ==================== 解析 ====================

    // 解析上传的Excel文件为行数据数组（保留Excel行号），表头缺失时抛出异常
    private function parseFile(array $config, $file): array
    {
        return $this->parseFromSpreadsheet($config, $this->loadSpreadsheet($file), true) ?? [];
    }

    // 校验并加载上传文件
    private function loadSpreadsheet($file): Spreadsheet
    {
        if (!$file || !method_exists($file, 'isValid') || !$file->isValid()) {
            throw new \Exception('上传文件无效');
        }
        $extension = strtolower(ltrim(method_exists($file, 'getUploadExtension') ? $file->getUploadExtension() : '', '.'));
        if (!in_array($extension, ['xlsx', 'xls'])) {
            throw new \Exception('文件格式不正确，仅支持 xlsx 和 xls 格式');
        }
        return IOFactory::load($file->getRealPath());
    }

    /**
     * 从已加载工作簿中解析目标工作表为行数据数组
     * 按 config.sheetName 精确选表；$fallbackActive=true 时找不到回退活动工作表（兼容旧单表文件）
     * 返回 null 表示未找到目标工作表（批量导入时用于跳过该表）
     */
    private function parseFromSpreadsheet(array $config, Spreadsheet $spreadsheet, bool $fallbackActive): ?array
    {
        $sheet = null;
        $sheetName = $config['sheetName'] ?? '';
        if ($sheetName !== '' && $spreadsheet->sheetNameExists($sheetName)) {
            $sheet = $spreadsheet->getSheetByName($sheetName);
        } elseif ($fallbackActive) {
            $sheet = $spreadsheet->getActiveSheet();
        }
        return $sheet === null ? null : $this->parseSheet($config, $sheet);
    }

    // 解析单张工作表：表头匹配（支持别名、可缺省列）+ 行数据读取
    private function parseSheet(array $config, $sheet): array
    {
        // 表头匹配：模板列一个不能少（用户增删列会导致导入错位），多余列忽略；支持表头别名（如"卡划"=耗卡1）
        $colMap = [];
        $matchedFields = [];
        if (method_exists($sheet, 'getHighestDataColumn')) {
            $highestCol = $sheet->getHighestDataColumn();
        } else {
            $highestCol = $sheet->getHighestColumn();
        }
        $highestColIndex = Coordinate::columnIndexFromString($highestCol);
        for ($c = 1; $c <= $highestColIndex; $c++) {
            $colLetter = $this->columnLetter($c - 1);
            $header = $this->normalizeHeader($this->cellToString($sheet->getCell($colLetter . '1')->getValue()));
            if ($header === '') {
                continue;
            }
            foreach ($config['fields'] as $field) {
                if (isset($matchedFields[$field['field']])) {
                    continue;
                }
                foreach (array_merge([$field['name']], $field['aliases'] ?? []) as $name) {
                    if ($this->normalizeHeader($name) === $header) {
                        $colMap[$colLetter] = $field['field'];
                        $matchedFields[$field['field']] = true;
                        break;
                    }
                }
            }
        }
        $missing = [];
        $injected = [];   // 可缺省但文件中没有的列：按 0 计入（兼容旧模板）
        foreach ($config['fields'] as $field) {
            if (!isset($matchedFields[$field['field']])) {
                if (!empty($field['columnOptional'])) {
                    $injected[$field['field']] = '0';
                } else {
                    $missing[] = $field['name'];
                }
            }
        }
        if (!empty($missing)) {
            throw new \Exception('模板表头与标准模板不一致，缺少列：' . implode('、', $missing) . '。请使用导入中心下载的标准模板填写');
        }

        $rows = [];
        $highestRow = $sheet->getHighestRow();
        for ($r = 2; $r <= $highestRow; $r++) {
            $row = ['_row' => $r];
            $isEmpty = true;
            foreach ($colMap as $col => $fieldName) {
                $value = $this->normalizeCellValue($sheet->getCell($col . $r)->getValue());
                if ($value !== '' && $value !== null) {
                    $isEmpty = false;
                }
                $row[$fieldName] = $value;
            }
            if ($isEmpty) {
                continue;
            }
            foreach ($injected as $fieldName => $value) {
                $row[$fieldName] = $value;
            }
            $rows[] = $row;
            if (count($rows) > $config['maxRows']) {
                throw new \Exception('数据行数超过上限（' . $config['maxRows'] . ' 行），请拆分文件后分批导入');
            }
        }

        return $rows;
    }

    // 表头标准化：去首尾空白并去掉必填标记星号
    private function normalizeHeader(string $header): string
    {
        return preg_replace('/[\s*＊]+$/u', '', trim($header));
    }

    // 单元格值标准化：富文本取纯文本、日期统一为Y-m-d、整数浮点转整数、字符串去首尾空白
    private function normalizeCellValue($value)
    {
        if ($value instanceof RichText) {
            $value = $value->getPlainText();
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_float($value) && floor($value) == $value) {
            $value = (int)$value;
        }
        if (is_string($value)) {
            return trim($value);
        }
        return $value === null ? '' : $value;
    }

    // 日期归一化：接受 yyyy-M-d / yyyy/M/d / yyyy.M.d（可带时分秒），
    // 以及 WPS/Excel 把输入识别成日期后单元格底层的日期序列号（如 2026-12-30 变成 46386），返回 Y-m-d，非法返回 null
    private function normalizeDate(string $value): ?string
    {
        $value = trim($value);
        if (preg_match('/^(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})(?:\s.*)?$/', $value, $m)) {
            $year = (int)$m[1];
            $month = (int)$m[2];
            $day = (int)$m[3];
            return checkdate($month, $day, $year) ? sprintf('%04d-%02d-%02d', $year, $month, $day) : null;
        }
        // Excel/WPS 日期序列号（1900 日期系统）：单元格被识别为日期格式后底层存数字，读出来是 10000~73050 的数值
        if (is_numeric($value)) {
            $serial = floor((float)$value);
            if ($serial >= 10000 && $serial <= 73050) {
                return Date::excelToDateTimeObject($serial)->format('Y-m-d');
            }
        }
        return null;
    }

    // ==================== 校验 ====================

    /**
     * 校验全部行：必填/格式/字典/关联反查/唯一性（文件内+数据库）
     * $seedRefValues：批量预览时前置工作表将新建的引用值（跨表乐观放行），导入阶段不传（按真实库校验）
     * 返回：rows=校验后的行（字典已转码、附 _refs/_display）、errors=错误明细、validCount/errorCount/total
     */
    private function validate(array $config, array $rows, array $seedRefValues = []): array
    {
        $fields = $config['fields'];
        $errors = [];
        $rowMessages = [];
        $validatedRows = [];
        $this->compositeUniqueCache = [];   // 每次校验按当前库内数据重新查重，避免沿用上次校验的陈旧缓存

        // 预加载关联表和唯一列的现有数据（每个字段/规则一次查询，避免逐行查库）
        $refMaps = [];
        foreach ($fields as $field) {
            if (($field['type'] ?? '') !== 'ref') {
                continue;
            }
            $values = $this->collectValues($rows, $field['field']);
            $map = [];
            if (!empty($values)) {
                $ref = $field['ref'];
                $modelClass = $ref['model'];
                $keyName = (new $modelClass())->getKeyName();
                $query = $modelClass::whereIn($ref['column'], $values);
                foreach (($ref['filter'] ?? []) as $col => $val) {
                    $query->where($col, $val);
                }
                foreach ($query->get([$keyName, $ref['column']]) as $record) {
                    $map[(string)$record->{$ref['column']}] = $record->{$keyName};
                }
            }
            $refMaps[$field['field']] = $map;
        }

        $uniqueExisting = [];
        foreach (($config['uniques'] ?? []) as $index => $rule) {
            if (isset($rule['fields'])) {
                continue;   // 复合唯一规则逐行查库（compositeExists 带缓存），无需预加载
            }
            $values = $this->collectValues($rows, $rule['field']);
            $map = [];
            if (!empty($values)) {
                $modelClass = $rule['model'];
                $keyName = (new $modelClass())->getKeyName();
                $query = $modelClass::whereIn($rule['column'], $values);
                foreach (($rule['filter'] ?? []) as $col => $val) {
                    $query->where($col, $val);
                }
                foreach ($query->get([$keyName, $rule['column']]) as $record) {
                    $map[(string)$record->{$rule['column']}] = $record->{$keyName};
                }
            }
            $uniqueExisting[$index] = $map;
        }

        $seenUniqueValues = [];   // 文件内唯一值：ruleIndex => value/组合键 => 行号
        $seenRefValues = [];      // 文件内已出现的可引用值：ref字段 => value => true
        $fieldNames = [];         // 字段标识 => 列名（复合唯一错误提示用）
        foreach ($fields as $field) {
            $fieldNames[$field['field']] = $field['name'];
        }

        // allowInFile 引用：文件内可被引用的值是各行“关联目标列”字段的取值
        //（如上级部门引用 SysDept.dept_name，则可引用的是本文件“部门名称”列的取值，而非“上级部门名称”列）
        $refSourceFields = [];
        foreach ($fields as $field) {
            if (($field['type'] ?? '') !== 'ref' || empty($field['ref']['allowInFile'])) {
                continue;
            }
            $source = $field['field'];
            foreach ($fields as $candidate) {
                if ($candidate['field'] === $field['ref']['column']) {
                    $source = $candidate['field'];
                    break;
                }
            }
            $refSourceFields[$field['field']] = $source;
        }

        foreach ($rows as $row) {
            $rowNum = $row['_row'];
            $messages = [];
            $refs = [];
            $converted = ['_row' => $rowNum];
            $display = [];

            foreach ($fields as $field) {
                $fieldName = $field['field'];
                $value = (string)($row[$fieldName] ?? '');
                $display[$fieldName] = $value;

                if ($value === '' && isset($field['defaultValue'])) {
                    // 空值应用默认值（按显示文本）
                    $value = (string)$field['defaultValue'];
                    $display[$fieldName] = $value;
                }

                if ($value === '') {
                    if (!empty($field['required'])) {
                        $messages[] = '【' . $field['name'] . '】不能为空';
                    }
                    $converted[$fieldName] = '';
                    continue;
                }

                $type = $field['type'] ?? 'string';
                if ($type === 'string') {
                    $max = $field['maxLength'] ?? 255;
                    if (mb_strlen($value, 'UTF-8') > $max) {
                        $messages[] = '【' . $field['name'] . '】长度不能超过' . $max . '个字符';
                    }
                    $converted[$fieldName] = $value;
                } elseif ($type === 'int') {
                    if (!preg_match('/^\d+$/', $value)) {
                        $messages[] = '【' . $field['name'] . '】必须为非负整数';
                        $converted[$fieldName] = $value;
                    } else {
                        $converted[$fieldName] = (int)$value;
                    }
                } elseif ($type === 'decimal') {
                    if (!is_numeric($value)) {
                        $messages[] = '【' . $field['name'] . '】必须为数字（最多两位小数）';
                        $converted[$fieldName] = $value;
                    } elseif (floatval($value) < 0) {
                        $messages[] = '【' . $field['name'] . '】不能为负数';
                        $converted[$fieldName] = $value;
                    } elseif (abs(floatval($value) - round(floatval($value), 2)) > 0.0001) {
                        // 容忍 Excel 浮点尾巴（如 2390.40000000000009），真正三位及以上小数才报错
                        $messages[] = '【' . $field['name'] . '】小数位不能超过两位';
                        $converted[$fieldName] = $value;
                    } else {
                        // 数值归一化：统一四舍五入保留两位，消除浮点尾巴
                        $converted[$fieldName] = round(floatval($value), 2);
                    }
                } elseif ($type === 'date') {
                    $date = $this->normalizeDate($value);
                    if ($date === null) {
                        $messages[] = '【' . $field['name'] . '】日期格式不正确，应为 yyyy-MM-dd 或 yyyy/M/d（如 2026-01-31）；若单元格显示为数字，请把该列设为文本格式后重新输入';
                        $converted[$fieldName] = $value;
                    } else {
                        $converted[$fieldName] = $date;
                    }
                } elseif ($type === 'phone') {
                    if (!preg_match('/^1[3-9]\d{9}$/', $value)) {
                        $messages[] = '【' . $field['name'] . '】手机号格式不正确，应为11位手机号';
                    }
                    $converted[$fieldName] = $value;
                } elseif ($type === 'email') {
                    if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                        $messages[] = '【' . $field['name'] . '】邮箱格式不正确';
                    }
                    $converted[$fieldName] = $value;
                } elseif ($type === 'dict') {
                    $map = $this->dictMap($field);
                    if (!isset($map[$value])) {
                        $messages[] = '【' . $field['name'] . '】"' . $value . '"不是有效取值（可选：' . implode(' / ', array_keys($map)) . '）';
                        $converted[$fieldName] = $value;
                    } else {
                        $converted[$fieldName] = $map[$value];
                    }
                } elseif ($type === 'ref') {
                    $ref = $field['ref'];
                    if (isset($refMaps[$fieldName][$value])) {
                        $refs[$fieldName] = ['source' => 'db', 'id' => $refMaps[$fieldName][$value], 'value' => $value];
                    } elseif (!empty($ref['allowInFile']) && isset($seenRefValues[$fieldName][$value])) {
                        $refs[$fieldName] = ['source' => 'file', 'id' => null, 'value' => $value];
                    } elseif (isset($seedRefValues[$fieldName][$value]) || isset($seedRefValues[$ref['column']][$value])) {
                        // 批量预览的跨表乐观放行：值将由同一工作簿中前置工作表新建（导入阶段按真实库校验）
                        $refs[$fieldName] = ['source' => 'seed', 'id' => null, 'value' => $value];
                    } else {
                        $messages[] = '【' . $field['name'] . '】"' . $value . '"在系统中不存在'
                            . (!empty($ref['allowInFile']) ? '（如为本文件新建的记录，请把该行放在本行之前）' : '')
                            . '，' . ($ref['missingGuide'] ?? '请先完成第①步基础数据导入（或在对应管理页面添加）');
                    }
                    $converted[$fieldName] = $value;
                } else {
                    $converted[$fieldName] = $value;
                }
            }

            // 唯一性校验（文件内 + 数据库）
            foreach (($config['uniques'] ?? []) as $index => $rule) {
                if (isset($rule['fields'])) {
                    // 复合唯一（如 所属企业+门店名称）：多列组合查重
                    $parts = [];
                    $display = [];
                    foreach ($rule['fields'] as $ruleField) {
                        $part = trim((string)($row[$ruleField] ?? ''));
                        if ($part === '') {
                            continue 2;   // 组合键含空值不查重（必填校验已报错）
                        }
                        $parts[] = $part;
                        $display[] = ($fieldNames[$ruleField] ?? $ruleField) . '=' . $part;
                    }
                    $key = implode("\t", $parts);
                    $comboText = implode('，', $display);
                    if (isset($seenUniqueValues[$index][$key])) {
                        $messages[] = '【' . $rule['label'] . '】' . $comboText . '与第' . $seenUniqueValues[$index][$key] . '行重复';
                    } else {
                        $seenUniqueValues[$index][$key] = $rowNum;
                    }
                    if ($this->compositeExists($index, $rule, $key, $parts)) {
                        $messages[] = '【' . $rule['label'] . '】' . $comboText . '在系统中已存在';
                    }
                    continue;
                }
                $value = trim((string)($row[$rule['field']] ?? ''));
                if ($value === '' && !empty($rule['skipEmpty'])) {
                    continue;
                }
                if ($value === '') {
                    continue;
                }
                if (isset($seenUniqueValues[$index][$value])) {
                    $messages[] = '【' . $rule['label'] . '】"' . $value . '"与第' . $seenUniqueValues[$index][$value] . '行重复';
                } else {
                    $seenUniqueValues[$index][$value] = $rowNum;
                }
                if (isset($uniqueExisting[$index][$value])) {
                    $messages[] = '【' . $rule['label'] . '】"' . $value . '"在系统中已存在';
                }
            }

            // 记录本行的可引用值（关联目标列字段的取值），供后续行的文件内引用
            foreach ($refSourceFields as $refField => $sourceField) {
                $value = trim((string)($row[$sourceField] ?? ''));
                if ($value !== '') {
                    $seenRefValues[$refField][$value] = true;
                }
            }

            $converted['_refs'] = $refs;
            $converted['_display'] = $display;
            $validatedRows[] = $converted;

            if (!empty($messages)) {
                $rowMessages[$rowNum] = $messages;
            }
        }

        // 业务交叉校验钩子（可选）：校验跨行/跨表的业务规则（如金额勾稽、套盒匹配），
        // 返回 [['row' => Excel行号, 'message' => '错误说明'], ...]，错误并入逐行错误报告；
        // 钩子可向行数据写入 _ 前缀的辅助键（如落库目标），随行传递给导入处理器
        if (!empty($config['rowValidator']) && class_exists($config['rowValidator'])) {
            $rowValidator = new $config['rowValidator']();
            foreach ((array)$rowValidator->validate($validatedRows, $seedRefValues) as $error) {
                $rowMessages[intval($error['row'])][] = (string)$error['message'];
            }
        }

        // 汇总逐行错误（同一行的多条错误合并为一条明细）
        $errors = [];
        foreach ($rowMessages as $rowNum => $messages) {
            $errors[] = ['row' => $rowNum, 'message' => implode('；', $messages)];
        }
        usort($errors, function ($a, $b) {
            return $a['row'] <=> $b['row'];
        });

        return [
            'rows' => $validatedRows,
            'errors' => $errors,
            'errorCount' => count($rowMessages),
            'validCount' => count($rows) - count($rowMessages),
            'total' => count($rows),
        ];
    }

    // 收集某一列的非空去重值（用于批量预加载）
    private function collectValues(array $rows, string $field): array
    {
        $values = [];
        foreach ($rows as $row) {
            $value = trim((string)($row[$field] ?? ''));
            if ($value !== '') {
                $values[$value] = $value;
            }
        }
        return array_values($values);
    }

    // 组装预览/失败结果数据（错误明细、数据样例）
    private function buildPreviewData(array $config, array $rows, array $result): array
    {
        $dataPreview = [];
        foreach (array_slice($result['rows'], 0, self::PREVIEW_SAMPLE_ROWS) as $row) {
            $values = [];
            foreach ($config['fields'] as $field) {
                $values[$field['name']] = $row['_display'][$field['field']] ?? '';
            }
            $dataPreview[] = ['row' => $row['_row'], 'values' => $values];
        }

        return [
            'total' => $result['total'],
            'validCount' => $result['validCount'],
            'errorCount' => $result['errorCount'],
            'errors' => array_slice($result['errors'], 0, self::MAX_ERROR_REPORT_ROWS),
            'dataPreview' => $dataPreview,
        ];
    }

    // ==================== 错误报告 ====================

    // 构建错误报告工作簿：行号 + 原始数据列 + 错误原因
    private function buildErrorReport(array $config, array $rows, array $errors): Spreadsheet
    {
        $messagesByRow = [];
        foreach ($errors as $error) {
            $messagesByRow[$error['row']][] = $error['message'];
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('错误报告');

        $headers = array_merge(['Excel行号'], array_map(function ($f) {
            return $f['name'];
        }, $config['fields']), ['错误原因']);
        foreach ($headers as $i => $title) {
            $cell = $sheet->getCell($this->columnLetter($i) . '1');
            $cell->setValue($title);
            $style = $cell->getStyle();
            $style->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
            $style->getFill()->setFillType(Fill::FILL_SOLID);
            $style->getFill()->getStartColor()->setRGB('4F81BD');
            $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getColumnDimension($this->columnLetter($i))->setWidth($i === count($headers) - 1 ? 50 : 16);
        }

        $r = 1;
        foreach ($rows as $row) {
            $rowNum = $row['_row'];
            if (!isset($messagesByRow[$rowNum])) {
                continue;
            }
            $r++;
            $sheet->getCell('A' . $r)->setValue($rowNum);
            foreach ($config['fields'] as $i => $field) {
                $value = (string)($row['_display'][$field['field']] ?? $row[$field['field']] ?? '');
                // 防公式注入：以 = - + @ 开头的文本加制表符前缀
                if ($value !== '' && preg_match('/^[=+\-@]/', $value)) {
                    $value = "\t" . $value;
                }
                $sheet->getCell($this->columnLetter($i + 1) . $r)->setValue($value);
            }
            $sheet->getCell($this->columnLetter(count($config['fields']) + 1) . $r)
                ->setValue(implode('；', $messagesByRow[$rowNum]));
        }

        return $spreadsheet;
    }

    // 生成错误报告文件并保存到 profile/import 目录，返回相对路径
    private function saveErrorReport(array $config, array $rows, array $errors): string
    {
        $spreadsheet = $this->buildErrorReport($config, $rows, $errors);
        $relativeDir = 'profile/import/' . date('Ymd');
        $dir = public_path() . '/' . $relativeDir;
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $relativePath = $relativeDir . '/' . uniqid('import_err_') . '.xlsx';
        (new Xlsx($spreadsheet))->save(public_path() . '/' . $relativePath);
        return $relativePath;
    }

    // 错误摘要（写入导入记录，最多3条）
    private function summarizeErrors(array $errors): string
    {
        $parts = [];
        foreach (array_slice($errors, 0, 3) as $error) {
            $parts[] = '第' . $error['row'] . '行：' . $error['message'];
        }
        $summary = implode('；', $parts);
        if (count($errors) > 3) {
            $summary .= '……共' . count($errors) . '条错误';
        }
        return mb_substr($summary, 0, 900, 'UTF-8');
    }

    // ==================== 导入记录 ====================

    // 写入一条导入记录
    private function createRecord(array $data): SysImportRecord
    {
        return SysImportRecord::create(array_merge([
            'table_key' => '',
            'table_name' => '',
            'file_name' => '',
            'fingerprint' => '',
            'total_count' => 0,
            'success_count' => 0,
            'fail_count' => 0,
            'status' => '1',
            'error_file' => '',
            'error_summary' => '',
            'oper_name' => '',
        ], $data, ['create_time' => date('Y-m-d H:i:s')]));
    }

    // ==================== 公共辅助 ====================

    // 获取表配置，非法表标识抛出异常
    private function getConfig(string $tableKey): array
    {
        $config = ImportTableConfig::get($tableKey);
        if (!$config) {
            throw new \Exception('不支持导入的数据表：' . $tableKey);
        }
        return $config;
    }

    /**
     * 字典字段取值映射（显示文本 => 字段值）
     * 配置 dictType 时从系统字典 sys_dict_data 运行时解析（模板下拉与校验同源），否则按 readConverterExp 解析
     */
    private function dictMap(array $field): array
    {
        if (!empty($field['dictType'])) {
            $type = $field['dictType'];
            if (!isset($this->dictTypeCache[$type])) {
                $map = [];
                foreach (SysDictData::where('dict_type', $type)->where('status', '0')->orderBy('dict_sort')->get() as $dict) {
                    $label = trim((string)$dict->dict_label);
                    if ($label !== '') {
                        $map[$label] = trim((string)$dict->dict_value);
                    }
                }
                if (empty($map)) {
                    throw new \Exception('系统字典【' . $type . '】没有可用取值，请先在 字典管理 中维护后再下载模板/导入');
                }
                $this->dictTypeCache[$type] = $map;
            }
            return $this->dictTypeCache[$type];
        }
        return $this->dictLabelToValue((string)($field['readConverterExp'] ?? ''));
    }

    // 复合唯一数据库查重（按规则序号+组合键缓存查询结果）：$parts 为各组成列取值
    private function compositeExists(int $index, array $rule, string $key, array $parts): bool
    {
        if (!isset($this->compositeUniqueCache[$index][$key])) {
            $modelClass = $rule['model'];
            $query = $modelClass::query();
            foreach ($rule['fields'] as $i => $ruleField) {
                $query->where($rule['columns'][$i], $parts[$i]);
            }
            foreach (($rule['filter'] ?? []) as $col => $val) {
                $query->where($col, $val);
            }
            $this->compositeUniqueCache[$index][$key] = $query->exists();
        }
        return $this->compositeUniqueCache[$index][$key];
    }

    // 字典表达式拆分为 显示文本 => 字段值 映射
    private function dictLabelToValue(string $exp): array
    {
        $map = [];
        foreach (explode(',', $exp) as $item) {
            $pair = explode('=', $item, 2);
            if (count($pair) === 2) {
                $map[trim($pair[1])] = trim($pair[0]);
            }
        }
        return $map;
    }

    // 将工作簿输出为xlsx下载响应
    private function outputExcel(Spreadsheet $spreadsheet, string $filename): Response
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'excel_');
        (new Xlsx($spreadsheet))->save($tempFile);

        $response = new Response(200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment;filename="' . uniqid() . '_' . $filename . '.xlsx"',
            'Cache-Control' => 'max-age=0',
        ], file_get_contents($tempFile));

        unlink($tempFile);
        return $response;
    }

    // 数字索引转Excel列字母（0=A, 1=B, ...）
    private function columnLetter(int $index): string
    {
        $letter = '';
        while ($index >= 0) {
            $letter = chr($index % 26 + 65) . $letter;
            $index = intval($index / 26) - 1;
        }
        return $letter;
    }

    // 单元格值转字符串
    private function cellToString($value): string
    {
        if ($value instanceof RichText) {
            $value = $value->getPlainText();
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }
        return $value === null ? '' : trim((string)$value);
    }
}
