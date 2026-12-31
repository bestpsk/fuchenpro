import request from '@/utils/request'

export function listStockOut(query) {
  return request({ url: '/wms/stockOut/list', method: 'get', params: query })
}

export function getStockOut(id) {
  return request({ url: '/wms/stockOut/' + id, method: 'get' })
}

export function addStockOut(data) {
  return request({ url: '/wms/stockOut', method: 'post', data })
}

// 从方案直出创建出货单（出货单直接挂方案明细，可分批出货）
export function createStockOutFromPlan(data) {
  return request({ url: '/wms/stockOut/createFromPlan', method: 'post', data })
}

export function updateStockOut(data) {
  return request({ url: '/wms/stockOut', method: 'put', data })
}

export function delStockOut(ids) {
  return request({ url: '/wms/stockOut', method: 'delete', params: { stockOutIds: ids } })
}

export function confirmStockOut(id, warehouseId) {
  return request({ url: '/wms/stockOut/confirm/' + id, method: 'put', data: { warehouseId } })
}

/** 出货财务审核（预付方案累计出货超预付款的出货单）：action=pass 通过 / reject 驳回 */
export function financeAuditStockOut(id, data) {
  return request({ url: '/wms/stockOut/financeAudit/' + id, method: 'put', data })
}

export function cancelConfirmStockOut(id) {
  return request({ url: '/wms/stockOut/cancelConfirm/' + id, method: 'put' })
}

export function shipStockOut(id, data) {
  return request({ url: '/wms/stockOut/ship/' + id, method: 'put', data })
}

/** 取消发货，已发货/自提完成的出库单撤回到待发货（不动库存） */
export function cancelShipStockOut(id) {
  return request({ url: '/wms/stockOut/cancelShip/' + id, method: 'put' })
}

export function confirmReceipt(id) {
  return request({ url: '/wms/stockOut/confirmReceipt/' + id, method: 'put' })
}

/** 服务出库明细手动核销（按明细行提交核销数量） */
export function writeOffStockOut(id, items) {
  return request({ url: '/wms/stockOut/writeOff/' + id, method: 'put', data: { items } })
}
