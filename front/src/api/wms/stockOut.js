/**
 * @description 出库管理接口 - 出库单CRUD与确认/取消确认
 * @description 提供出库单列表查询、详情获取、新增、修改、删除、确认出库、取消确认出库等接口
 */
import request from '@/utils/request'

/** 查询出库单列表，支持分页查询 */
export function listStockOut(query) {
  return request({ url: '/wms/stockOut/list', method: 'get', params: query })
}

/** 根据出库单ID获取出库单详细信息 */
export function getStockOut(stockOutId) {
  return request({ url: '/wms/stockOut/' + stockOutId, method: 'get' })
}

/** 新增出库单 */
export function addStockOut(data) {
  return request({ url: '/wms/stockOut', method: 'post', data: data })
}

/** 从方案直出创建出货单（出货单直接挂方案明细，可分批出货） */
export function createStockOutFromPlan(data) {
  return request({ url: '/wms/stockOut/createFromPlan', method: 'post', data: data })
}

/** 修改出库单信息 */
export function updateStockOut(data) {
  return request({ url: '/wms/stockOut', method: 'put', data: data })
}

/** 根据出库单ID删除出库单 */
export function delStockOut(stockOutIds) {
  return request({ url: '/wms/stockOut', method: 'delete', params: { stockOutIds } })
}

/** 确认出库，将出库数量从库存中扣减 */
export function confirmStockOut(id, warehouseId) {
  return request({ url: '/wms/stockOut/confirm/' + id, method: 'put', data: { warehouseId } })
}

/** 出货财务审核（预付方案累计出货超预付款的出货单）：action=pass 通过 / reject 驳回 */
export function financeAuditStockOut(id, data) {
  return request({ url: '/wms/stockOut/financeAudit/' + id, method: 'put', data: data })
}

/** 取消确认出库，将已出库数量归还库存 */
export function cancelConfirmStockOut(stockOutId) {
  return request({ url: '/wms/stockOut/cancelConfirm/' + stockOutId, method: 'put' })
}

/** 发货 */
export function shipStockOut(id, data) {
  return request({ url: '/wms/stockOut/ship/' + id, method: 'put', data: data })
}

/** 取消发货，已发货/自提完成的出库单撤回到待发货（不动库存） */
export function cancelShipStockOut(id) {
  return request({ url: '/wms/stockOut/cancelShip/' + id, method: 'put' })
}

/** 确认收货 */
export function confirmReceiptStockOut(id) {
  return request({ url: '/wms/stockOut/confirmReceipt/' + id, method: 'put' })
}

/** 服务出库明细手动核销（登记各明细累计核销数量） */
export function writeOffStockOut(id, items) {
  return request({ url: '/wms/stockOut/writeOff/' + id, method: 'put', data: { items } })
}
