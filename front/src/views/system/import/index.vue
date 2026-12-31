<template>
   <div class="app-container">
      <!-- 流程说明 -->
      <el-alert type="info" :closable="false" class="mb8">
         <template #title>
            导入分两步：第①步 先下载并导入「综合导入模板」（使用说明 + 部门/岗位/用户/企业/门店/卡项 共 6 张数据工作表）→
            第②步 再下载并导入「订单历史数据导入模板」（1 张工作表）。
            订单导入遇到企业/门店/卡项/部门/用户等基础资料缺失会明确报错，请先完成第①步（或到对应管理页面添加）。
            订单模板旧"卡划"列=耗卡1；耗卡2/耗卡3/赠送列可缺省（旧文件缺列按 0 计入）。
         </template>
      </el-alert>

      <!-- 第①步：基础数据（综合导入模板） -->
      <div class="import-group">
         <div class="group-title">
            <el-icon><Collection /></el-icon>
            <span>第①步 基础数据导入（综合导入模板）</span>
         </div>
         <el-card shadow="hover" class="table-card">
            <div class="table-card-name">综合导入模板工作簿</div>
            <div class="table-card-desc">
               含「使用说明」+ {{ step1TableNames }} 共 6 张数据工作表，按 部门→岗位→用户→企业→门店→卡项 顺序批量导入；
               空工作表自动跳过，每表独立事务（一表失败不影响其他表），修正重传时未改动的工作表自动跳过。
            </div>
            <div class="table-card-actions">
               <el-button
                  type="primary"
                  plain
                  icon="Download"
                  v-hasPermi="['system:import:download']"
                  @click="handleDownloadCombined"
               >下载综合导入模板</el-button>
               <el-button
                  type="success"
                  plain
                  icon="Upload"
                  v-hasPermi="['system:import:import']"
                  @click="handleImportBatch"
               >导入综合模板</el-button>
            </div>
         </el-card>
      </div>

      <!-- 第②步：订单历史数据 -->
      <div class="import-group">
         <div class="group-title">
            <el-icon><Collection /></el-icon>
            <span>第②步 订单历史数据导入（订单历史数据导入模板）</span>
         </div>
         <el-card shadow="hover" class="table-card">
            <div class="table-card-name">订单历史数据工作簿</div>
            <div class="table-card-desc">
               仅「订单历史数据」1 张工作表，一行=一笔单据（开单/操作/还款），需先完成第①步基础数据导入；
               金额核对：现金+耗卡1+耗卡2+耗卡3+赠送+欠款=成交金额；任一行不合法则整表不导入，可下载错误报告修正后重传。
            </div>
            <div class="table-card-actions">
               <el-button
                  type="primary"
                  plain
                  icon="Download"
                  v-hasPermi="['system:import:download']"
                  @click="handleDownloadOrder"
               >下载订单历史数据导入模板</el-button>
               <el-button
                  type="success"
                  plain
                  icon="Upload"
                  v-hasPermi="['system:import:import']"
                  @click="handleImportOrder"
               >导入订单历史数据</el-button>
            </div>
         </el-card>
      </div>

      <!-- 导入记录 -->
      <div class="group-title" style="margin-top: 20px">
         <el-icon><Tickets /></el-icon>
         <span>导入记录</span>
         <el-button link icon="Refresh" style="margin-left: 8px" v-hasPermi="['system:import:record']" @click="getRecords">刷新</el-button>
      </div>
      <el-table v-loading="recordLoading" :data="recordList">
         <el-table-column label="导入时间" align="center" prop="createTime" width="170">
            <template #default="scope">
               <span>{{ parseTime(scope.row.createTime) }}</span>
            </template>
         </el-table-column>
         <el-table-column label="数据表" align="center" prop="tableName" width="120" />
         <el-table-column label="文件名" align="center" prop="fileName" min-width="180" show-overflow-tooltip />
         <el-table-column label="总行数" align="center" prop="totalCount" width="80" />
         <el-table-column label="成功" align="center" prop="successCount" width="80" />
         <el-table-column label="失败" align="center" prop="failCount" width="80" />
         <el-table-column label="状态" align="center" prop="status" width="90">
            <template #default="scope">
               <el-tag :type="scope.row.status === '1' ? 'success' : 'danger'">
                  {{ scope.row.status === '1' ? '导入成功' : '导入失败' }}
               </el-tag>
            </template>
         </el-table-column>
         <el-table-column label="操作人" align="center" prop="operName" width="110" />
         <el-table-column label="操作" align="center" width="130" class-name="small-padding fixed-width">
            <template #default="scope">
               <el-button
                  link
                  type="primary"
                  icon="Download"
                  :disabled="!scope.row.errorFile"
                  v-hasPermi="['system:import:record']"
                  @click="handleDownloadRecordError(scope.row)"
               >错误报告</el-button>
            </template>
         </el-table-column>
      </el-table>

      <pagination
         v-show="recordTotal > 0"
         :total="recordTotal"
         v-model:page="recordQuery.pageNum"
         v-model:limit="recordQuery.pageSize"
         @pagination="getRecords"
      />

      <!-- 批量导入对话框（第①步 综合导入模板） -->
      <el-dialog title="导入综合模板（第①步 基础数据）" v-model="batchDialogVisible" width="920px" append-to-body :close-on-click-modal="false">
         <el-steps :active="batchStep" simple finish-status="success" style="margin-bottom: 16px">
            <el-step title="上传工作簿" />
            <el-step title="分表校验预览" />
            <el-step title="导入完成" />
         </el-steps>

         <!-- 第一步：上传工作簿 -->
         <div v-if="batchStep === 0">
            <el-upload
               drag
               accept=".xlsx,.xls"
               :auto-upload="false"
               :limit="1"
               :on-change="handleBatchFileChange"
               :on-remove="handleBatchFileRemove"
               :file-list="batchFileList"
            >
               <el-icon class="el-icon--upload"><UploadFilled /></el-icon>
               <div class="el-upload__text">将填写好的「综合导入模板」工作簿拖到此处，或<em>点击选择文件</em></div>
               <template #tip>
                  <div class="el-upload__tip">仅支持 xlsx / xls 格式，请使用「综合导入模板」填写后上传</div>
               </template>
            </el-upload>
            <div class="import-tips">
               <div class="import-tips-title">填写要点</div>
               <ul>
                  <li>本工作簿包含「使用说明」+ {{ step1TableNames }} 共 6 张数据工作表，请勿修改各工作表的表头（列名和顺序保持模板原样）。</li>
                  <li>带 <span class="required-star">*</span> 的列为必填；字典列请从下拉列表中选择；数据从第 2 行开始填写，整行留空的工作表自动跳过。</li>
                  <li>按 部门→岗位→用户→企业→门店→卡项 顺序批量导入：用户引用部门/岗位、门店引用企业，请填写同工作簿前置工作表中（或系统中）已有的名称。</li>
                  <li>每表独立事务：一表失败不影响其他表，失败的工作表可修正后重新上传（未改动的工作表会自动跳过）。</li>
               </ul>
            </div>
         </div>

         <!-- 第二步：分表校验预览 -->
         <div v-else-if="batchStep === 1">
            <el-alert v-if="batchPreview.notice" :title="batchPreview.notice" type="warning" :closable="false" class="mb8" show-icon />
            <el-alert
               v-if="batchHasError"
               type="error"
               :closable="false"
               class="mb8"
               show-icon
               title="部分工作表存在错误：导入时这些工作表不会写入数据（生成错误报告供下载），其余工作表正常导入；也可修正后重新上传。"
            />
            <el-alert
               v-else
               type="success"
               :closable="false"
               class="mb8"
               show-icon
               title="全部工作表校验通过，可点击「确认导入」开始导入。"
            />

            <div v-for="t in batchPreview.tables" :key="t.key" class="batch-table-block">
               <div class="batch-table-head">
                  <span class="batch-table-name">{{ t.name }}</span>
                  <el-tag :type="batchTag(t).type" size="small">{{ batchTag(t).text }}</el-tag>
                  <span class="batch-table-stat">总行数 {{ t.total }} ｜ 通过 {{ t.validCount }} ｜ 错误 {{ t.errorCount }}</span>
               </div>
               <div v-if="t.message" class="batch-table-msg">{{ t.message }}</div>
               <el-table v-if="t.errors && t.errors.length" :data="t.errors.slice(0, 50)" max-height="200" border size="small">
                  <el-table-column label="Excel行号" prop="row" width="100" align="center" />
                  <el-table-column label="错误原因" prop="message" min-width="400" />
               </el-table>
            </div>
         </div>

         <!-- 第三步：导入完成 -->
         <div v-else class="import-result">
            <el-result icon="success" title="批量导入完成" sub-title="各工作表结果如下，错误报告可在下方「导入记录」中下载">
               <template #extra>
                  <el-button type="primary" @click="batchDialogVisible = false">完 成</el-button>
               </template>
            </el-result>
            <div v-for="t in batchResults" :key="t.key" class="batch-table-block">
               <div class="batch-table-head">
                  <span class="batch-table-name">{{ t.name }}</span>
                  <el-tag :type="batchTag(t).type" size="small">{{ batchTag(t).text }}</el-tag>
                  <span v-if="t.total" class="batch-table-stat">总行数 {{ t.total }}</span>
                  <span v-if="t.recordId" class="batch-table-stat">导入记录ID {{ t.recordId }}</span>
               </div>
               <div v-if="t.message" class="batch-table-msg">{{ t.message }}</div>
            </div>
         </div>

         <template #footer>
            <div class="dialog-footer" v-if="batchStep === 0">
               <el-button type="primary" :loading="batchChecking" :disabled="!batchFile" @click="handleBatchPreview">开始校验</el-button>
               <el-button @click="batchDialogVisible = false">取 消</el-button>
            </div>
            <div class="dialog-footer" v-else-if="batchStep === 1">
               <el-button
                  type="primary"
                  :loading="batchImporting"
                  :disabled="!batchCanImport"
                  v-hasPermi="['system:import:import']"
                  @click="handleBatchExecute"
               >确认导入</el-button>
               <el-button @click="handleBackToBatchUpload">重新上传</el-button>
               <el-button @click="batchDialogVisible = false">取 消</el-button>
            </div>
         </template>
      </el-dialog>

      <!-- 订单导入对话框（第②步 订单历史数据，单表三步流程） -->
      <el-dialog :title="'导入订单历史数据（第②步）'" v-model="dialogVisible" width="860px" append-to-body :close-on-click-modal="false">
         <el-steps :active="step" simple finish-status="success" style="margin-bottom: 16px">
            <el-step title="上传文件" />
            <el-step title="校验预览" />
            <el-step title="导入完成" />
         </el-steps>

         <!-- 第一步：上传文件 -->
         <div v-if="step === 0">
            <el-upload
               drag
               accept=".xlsx,.xls"
               :auto-upload="false"
               :limit="1"
               :on-change="handleFileChange"
               :on-remove="handleFileRemove"
               :file-list="fileList"
            >
               <el-icon class="el-icon--upload"><UploadFilled /></el-icon>
               <div class="el-upload__text">将填写好的 Excel 文件拖到此处，或<em>点击选择文件</em></div>
               <template #tip>
                  <div class="el-upload__tip">仅支持 xlsx / xls 格式，请使用「订单历史数据导入模板」填写</div>
               </template>
            </el-upload>
            <div class="import-tips">
               <div class="import-tips-title">填写要点</div>
               <ul>
                  <li>表头列一个不能少、不能改名；带 <span class="required-star">*</span> 的列为必填；字典列请从下拉列表中选择；数据从第 2 行开始填写。</li>
                  <li>耗卡1/耗卡2/耗卡3/赠送没有金额请填 0；旧模板"卡划"列=耗卡1（缺 耗卡2/耗卡3/赠送 列的旧文件按 0 计入）。</li>
                  <li>金额核对：现金+耗卡1+耗卡2+耗卡3+赠送+欠款 = 成交金额；支数自动按 数量 × 卡项默认次数 换算，无需单独填支数。</li>
                  <li>日期支持 yyyy-MM-dd / yyyy/M/d，WPS/Excel 里被自动识别成日期的单元格可直接导入；旧模板「套餐名称」「数量（支）」列仍可正常导入。</li>
                  <li>企业/门店/卡项/部门/用户等基础资料缺失会报错并引导先完成第①步导入（或到对应管理页面添加）。</li>
                  <li>同一顾客的开单行请写在该顾客操作/还款行之前（行序即导入序）；任一行不合法则整表不导入。</li>
                  <li>「可生成订单方案」选填、默认「否」：历史订单多数已发货给门店，导入后不可被选入订单方案；确未发货需生成方案的开单行填「是」。</li>
               </ul>
            </div>
         </div>

         <!-- 第二步：校验预览 -->
         <div v-else-if="step === 1">
            <el-row :gutter="12" class="stat-row">
               <el-col :span="8">
                  <div class="stat-item">
                     <div class="stat-value">{{ previewResult.total }}</div>
                     <div class="stat-label">数据总行数</div>
                  </div>
               </el-col>
               <el-col :span="8">
                  <div class="stat-item stat-ok">
                     <div class="stat-value">{{ previewResult.validCount }}</div>
                     <div class="stat-label">校验通过</div>
                  </div>
               </el-col>
               <el-col :span="8">
                  <div class="stat-item" :class="{ 'stat-error': previewResult.errorCount > 0 }">
                     <div class="stat-value">{{ previewResult.errorCount }}</div>
                     <div class="stat-label">错误行</div>
                  </div>
               </el-col>
            </el-row>

            <el-alert v-if="alertMessage" :title="alertMessage" type="warning" :closable="false" class="mb8" show-icon />

            <template v-if="previewResult.errorCount > 0">
               <el-alert
                  type="error"
                  :closable="false"
                  class="mb8"
                  show-icon
                  :title="'存在 ' + previewResult.errorCount + ' 行错误，未导入任何数据。请下载错误报告修正后重新上传。'"
               />
               <el-button type="danger" plain icon="Download" size="small" class="mb8" @click="handleDownloadErrorReport">下载错误报告</el-button>
               <el-table :data="previewResult.errors.slice(0, 50)" max-height="240" border size="small">
                  <el-table-column label="Excel行号" prop="row" width="100" align="center" />
                  <el-table-column label="错误原因" prop="message" min-width="400" />
               </el-table>
            </template>

            <template v-if="previewResult.total > 0">
               <el-divider content-position="left">数据样例（前 {{ previewResult.dataPreview.length }} 行）</el-divider>
               <el-table :data="previewResult.dataPreview" max-height="240" border size="small">
                  <el-table-column label="行号" prop="row" width="70" align="center" />
                  <el-table-column v-for="col in previewColumns" :key="col" :label="col" :min-width="110" show-overflow-tooltip>
                     <template #default="scope">{{ scope.row.values[col] }}</template>
                  </el-table-column>
               </el-table>
            </template>
         </div>

         <!-- 第三步：导入完成 -->
         <div v-else class="import-result">
            <el-result icon="success" :title="'导入成功，共 ' + importResult.successCount + ' 条数据'" :sub-title="'已写入订单历史数据（导入记录ID：' + importResult.recordId + '）'">
               <template #extra>
                  <el-button type="primary" @click="dialogVisible = false">完 成</el-button>
               </template>
            </el-result>
         </div>

         <template #footer>
            <div class="dialog-footer" v-if="step === 0">
               <el-button type="primary" :loading="checking" :disabled="!selectedFile" @click="handlePreview">开始校验</el-button>
               <el-button @click="dialogVisible = false">取 消</el-button>
            </div>
            <div class="dialog-footer" v-else-if="step === 1">
               <el-button type="primary" :loading="importing" :disabled="previewResult.errorCount > 0 || previewResult.total === 0" v-hasPermi="['system:import:import']" @click="handleExecute">确认导入</el-button>
               <el-button @click="handleBackToUpload">重新上传</el-button>
               <el-button @click="dialogVisible = false">取 消</el-button>
            </div>
         </template>
      </el-dialog>
   </div>
</template>

<script setup name="ImportCenter">
/**
 * @description 数据导入中心页面 - 两步两工作簿导入
 * @description 第①步：综合导入模板（使用说明+部门/岗位/用户/企业/门店/卡项 6 张工作表）批量导入，
 * 分表校验预览、逐表结果；第②步：订单历史数据导入模板（1 张工作表）单表三步导入。
 * 另提供错误报告下载和导入记录查询
 */
import { saveAs } from 'file-saver'
import { blobValidate } from '@/utils/ruoyi'
import {
   listImportTables,
   previewImport,
   executeImport,
   previewBatchImport,
   executeBatchImport,
   downloadErrorReport,
   listImportRecords,
   downloadRecordErrorReport
} from '@/api/system/import'

const { proxy } = getCurrentInstance()

const tables = ref([])
const dialogVisible = ref(false)
const step = ref(0)
const currentTable = ref(null)
const selectedFile = ref(null)
const fileList = ref([])
const checking = ref(false)
const importing = ref(false)
const alertMessage = ref('')
const previewResult = ref({ total: 0, validCount: 0, errorCount: 0, errors: [], dataPreview: [] })
const importResult = ref({ successCount: 0, recordId: 0 })

// 批量导入（第①步 综合导入模板）
const batchDialogVisible = ref(false)
const batchStep = ref(0)
const batchFile = ref(null)
const batchFileList = ref([])
const batchChecking = ref(false)
const batchImporting = ref(false)
const batchPreview = ref({ tables: [], notice: '' })
const batchResults = ref([])

const recordList = ref([])
const recordTotal = ref(0)
const recordLoading = ref(true)
const recordQuery = reactive({
   pageNum: 1,
   pageSize: 10
})

/** 第①步的 6 张数据表（按导入顺序） */
const step1Tables = computed(() => tables.value.filter(t => t.step === 1))

/** 第①步数据工作表名清单 */
const step1TableNames = computed(() => step1Tables.value.map(t => t.name).join('、'))

/** 预览数据样例的动态列（取订单模板列名） */
const previewColumns = computed(() => {
   return currentTable.value ? currentTable.value.fields.map(f => f.name) : []
})

/** 批量预览是否存在有错误的工作表 */
const batchHasError = computed(() => batchPreview.value.tables.some(t => t.status === 'error'))

/** 至少一张工作表可导入才允许确认 */
const batchCanImport = computed(() => batchPreview.value.tables.some(t => t.status === 'ok'))

/** 查询可导入数据表列表（两步卡片与对话框字段定义数据源） */
function getTables() {
   listImportTables().then(response => {
      tables.value = response.data || []
   })
}

/** 查询导入记录 */
function getRecords() {
   recordLoading.value = true
   listImportRecords(recordQuery).then(response => {
      recordList.value = response.rows
      recordTotal.value = response.total
      recordLoading.value = false
   })
}

/** 下载综合导入模板（第①步：使用说明+6 张数据工作表） */
function handleDownloadCombined() {
   proxy.download('system/import/template', { workbook: 'combined' }, '综合导入模板.xlsx')
}

/** 下载订单历史数据导入模板（第②步：订单历史数据 1 张工作表） */
function handleDownloadOrder() {
   proxy.download('system/import/template', { workbook: 'order' }, '订单历史数据导入模板.xlsx')
}

// ==================== 第①步：批量导入（综合导入模板） ====================

/** 打开批量导入对话框 */
function handleImportBatch() {
   batchStep.value = 0
   batchFile.value = null
   batchFileList.value = []
   batchPreview.value = { tables: [], notice: '' }
   batchResults.value = []
   batchDialogVisible.value = true
}

/** 批量对话框文件选择回调 */
function handleBatchFileChange(file) {
   batchFile.value = file.raw
}

/** 批量对话框文件移除回调 */
function handleBatchFileRemove() {
   batchFile.value = null
}

/** 组装批量上传表单数据 */
function buildBatchFormData() {
   const formData = new FormData()
   formData.append('file', batchFile.value)
   return formData
}

/** 批量校验预览：逐表解析校验并按表分组展示，不写入数据 */
function handleBatchPreview() {
   if (!batchFile.value) {
      proxy.$modal.msgWarning('请先选择「综合导入模板」工作簿文件')
      return
   }
   batchChecking.value = true
   previewBatchImport(buildBatchFormData()).then(response => {
      batchPreview.value = {
         tables: response.tables || [],
         notice: response.notice || ''
      }
      batchStep.value = 1
      batchChecking.value = false
   }).catch(() => {
      batchChecking.value = false
   })
}

/** 批量确认导入：每表独立事务，逐表返回结果 */
function handleBatchExecute() {
   batchImporting.value = true
   executeBatchImport(buildBatchFormData()).then(response => {
      batchImporting.value = false
      batchResults.value = response.tables || []
      batchStep.value = 2
      getRecords()
   }).catch(() => {
      batchImporting.value = false
   })
}

/** 返回批量上传步骤 */
function handleBackToBatchUpload() {
   batchStep.value = 0
}

/** 工作表状态标记：可导入/有错误/空表跳过/已导入跳过/导入成功/导入失败 */
function batchTag(t) {
   switch (t.status) {
      case 'ok':
         return { text: '可导入', type: 'success' }
      case 'error':
         return { text: '有错误', type: 'danger' }
      case 'imported':
         return { text: '导入成功', type: 'success' }
      case 'failed':
         return { text: '导入失败', type: 'danger' }
      case 'skipped':
         return (t.message || '').indexOf('相同内容') >= 0
            ? { text: '已导入跳过', type: 'warning' }
            : { text: '空表跳过', type: 'info' }
      default:
         return { text: t.status, type: 'info' }
   }
}

// ==================== 第②步：订单历史数据导入（单表） ====================

/** 打开订单导入对话框 */
function handleImportOrder() {
   currentTable.value = tables.value.find(t => t.key === 'sales_order') || null
   resetDialog()
   dialogVisible.value = true
}

/** 重置订单对话框状态 */
function resetDialog() {
   step.value = 0
   selectedFile.value = null
   fileList.value = []
   alertMessage.value = ''
   previewResult.value = { total: 0, validCount: 0, errorCount: 0, errors: [], dataPreview: [] }
   importResult.value = { successCount: 0, recordId: 0 }
}

/** 文件选择回调 */
function handleFileChange(file) {
   selectedFile.value = file.raw
}

/** 文件移除回调 */
function handleFileRemove() {
   selectedFile.value = null
}

/** 组装上传表单数据 */
function buildFormData() {
   const formData = new FormData()
   formData.append('file', selectedFile.value)
   formData.append('table', 'sales_order')
   return formData
}

/** 校验预览：解析文件并展示统计、错误明细和数据样例，不写入数据 */
function handlePreview() {
   if (!selectedFile.value) {
      proxy.$modal.msgWarning('请先选择要导入的 Excel 文件')
      return
   }
   checking.value = true
   alertMessage.value = ''
   previewImport(buildFormData()).then(response => {
      previewResult.value = {
         total: response.total || 0,
         validCount: response.validCount || 0,
         errorCount: response.errorCount || 0,
         errors: response.errors || [],
         dataPreview: response.dataPreview || []
      }
      step.value = 1
      checking.value = false
   }).catch(() => {
      checking.value = false
   })
}

/** 确认导入：全部校验通过才写入，单文件单事务 */
function handleExecute() {
   importing.value = true
   executeImport(buildFormData()).then(response => {
      importing.value = false
      if (response.success) {
         importResult.value = {
            successCount: response.successCount || 0,
            recordId: response.recordId || 0
         }
         step.value = 2
         getRecords()
      } else {
         // 校验未通过/重复导入等：保留在预览步骤展示原因
         alertMessage.value = response.message || '导入未完成'
         previewResult.value = {
            total: response.total || previewResult.value.total,
            validCount: response.validCount || previewResult.value.validCount,
            errorCount: response.errorCount || 0,
            errors: response.errors || [],
            dataPreview: response.dataPreview || []
         }
         proxy.$modal.msgWarning(response.message || '导入未完成')
      }
   }).catch(() => {
      importing.value = false
   })
}

/** 返回上传步骤 */
function handleBackToUpload() {
   step.value = 0
   alertMessage.value = ''
}

/** 下载错误报告（按当前文件重新校验生成） */
function handleDownloadErrorReport() {
   downloadErrorReport(buildFormData()).then(async (data) => {
      if (blobValidate(data)) {
         saveAs(new Blob([data]), '订单历史数据导入模板-错误报告.xlsx')
      } else {
         const resText = await data.text()
         const rspObj = JSON.parse(resText)
         proxy.$modal.msgError(rspObj.msg || '错误报告生成失败')
      }
   })
}

/** 下载导入记录关联的错误报告 */
function handleDownloadRecordError(row) {
   downloadRecordErrorReport(row.id).then(async (data) => {
      if (blobValidate(data)) {
         saveAs(new Blob([data]), `导入错误报告-${row.id}.xlsx`)
      } else {
         const resText = await data.text()
         const rspObj = JSON.parse(resText)
         proxy.$modal.msgError(rspObj.msg || '错误报告下载失败')
      }
   })
}

getTables()
getRecords()
</script>

<style scoped>
.import-group {
   margin-bottom: 8px;
}
.group-title {
   display: flex;
   align-items: center;
   font-size: 15px;
   font-weight: 600;
   margin: 10px 0;
   color: #303133;
}
.group-title .el-icon {
   margin-right: 6px;
   color: #409eff;
}
.table-card {
   margin-bottom: 12px;
}
.table-card-name {
   font-size: 15px;
   font-weight: 600;
   margin-bottom: 6px;
}
.table-card-desc {
   font-size: 12px;
   color: #909399;
   line-height: 1.7;
   min-height: 42px;
}
.table-card-actions {
   margin-top: 10px;
   text-align: right;
}
.import-tips {
   margin-top: 12px;
   padding: 10px 14px;
   background: #f4f4f5;
   border-radius: 4px;
   font-size: 12px;
   color: #606266;
   line-height: 1.9;
}
.import-tips-title {
   font-weight: 600;
   margin-bottom: 2px;
}
.import-tips ul {
   margin: 0;
   padding-left: 18px;
}
.required-star {
   color: #f56c6c;
}
.batch-table-block {
   border: 1px solid #ebeef5;
   border-radius: 4px;
   padding: 10px 12px;
   margin-bottom: 10px;
}
.batch-table-head {
   display: flex;
   align-items: center;
   gap: 10px;
   margin-bottom: 6px;
}
.batch-table-name {
   font-size: 14px;
   font-weight: 600;
   color: #303133;
}
.batch-table-stat {
   font-size: 12px;
   color: #909399;
}
.batch-table-msg {
   font-size: 12px;
   color: #e6a23c;
   margin-bottom: 6px;
   line-height: 1.7;
}
.stat-row {
   margin-bottom: 12px;
}
.stat-item {
   text-align: center;
   padding: 12px 0;
   background: #f5f7fa;
   border-radius: 4px;
}
.stat-value {
   font-size: 24px;
   font-weight: 600;
   color: #303133;
}
.stat-label {
   font-size: 12px;
   color: #909399;
   margin-top: 4px;
}
.stat-ok .stat-value {
   color: #67c23a;
}
.stat-error .stat-value {
   color: #f56c6c;
}
</style>
