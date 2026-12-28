/**
 * @description 数据导入中心接口 - 模板下载/校验预览/确认导入/导入记录
 * @description 导入分两步两个工作簿：① 综合导入模板（基础数据 6 张工作表批量导入）；
 * ② 订单历史数据导入模板（单表导入）。提供模板下载、上传校验预览、确认导入、
 * 错误报告下载、导入记录查询等接口
 */
import request from '@/utils/request'

/** 查询可导入数据表列表（两步卡片/对话框字段定义数据源） */
export function listImportTables() {
  return request({
    url: '/system/import/tables',
    method: 'get'
  })
}

/** 上传文件校验预览（不写入数据，返回统计、错误明细和数据样例） */
export function previewImport(formData) {
  return request({
    url: '/system/import/preview',
    method: 'post',
    data: formData,
    headers: { 'Content-Type': 'multipart/form-data', repeatSubmit: false }
  })
}

/** 确认导入（全部校验通过才写入，单文件单事务） */
export function executeImport(formData) {
  return request({
    url: '/system/import/execute',
    method: 'post',
    data: formData,
    headers: { 'Content-Type': 'multipart/form-data', repeatSubmit: false }
  })
}

/** 批量上传工作簿校验预览（综合导入模板，逐表返回统计、错误明细和数据样例） */
export function previewBatchImport(formData) {
  return request({
    url: '/system/import/previewBatch',
    method: 'post',
    data: formData,
    headers: { 'Content-Type': 'multipart/form-data', repeatSubmit: false }
  })
}

/** 批量确认导入（综合导入模板，每表独立事务，逐表返回 imported/skipped/failed 结果） */
export function executeBatchImport(formData) {
  return request({
    url: '/system/import/executeBatch',
    method: 'post',
    data: formData,
    headers: { 'Content-Type': 'multipart/form-data', repeatSubmit: false }
  })
}

/** 下载错误报告（根据上传文件重新校验生成，返回Blob） */
export function downloadErrorReport(formData) {
  return request({
    url: '/system/import/errorReport',
    method: 'post',
    data: formData,
    headers: { 'Content-Type': 'multipart/form-data', repeatSubmit: false },
    responseType: 'blob'
  })
}

/** 分页查询导入记录 */
export function listImportRecords(query) {
  return request({
    url: '/system/import/recordList',
    method: 'get',
    params: query
  })
}

/** 下载导入记录关联的错误报告文件（返回Blob） */
export function downloadRecordErrorReport(recordId) {
  return request({
    url: '/system/import/recordErrorReport',
    method: 'get',
    params: { recordId },
    responseType: 'blob'
  })
}
