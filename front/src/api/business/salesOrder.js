/**
 * @description 销售订单管理接口 - 订单CRUD与审核
 * @description 提供销售订单增删改查、企业审核、财务审核等接口
 */
import request from '@/utils/request'

/** 查询销售订单列表 */
export function listSalesOrder(query) {
  return request({ url: '/business/sales/list', method: 'get', params: query })
}

/** 根据订单ID查询订单详情 */
export function getSalesOrder(orderId) {
  return request({ url: '/business/sales/' + orderId, method: 'get' })
}

/** 新增销售订单 */
export function addSalesOrder(data) {
  return request({ url: '/business/sales', method: 'post', data })
}

/** 修改销售订单 */
export function updateSalesOrder(data) {
  return request({ url: '/business/sales', method: 'put', data })
}

/** 删除销售订单 */
export function delSalesOrder(orderIds) {
  return request({
    url: '/business/sales',
    method: 'delete',
    params: { orderIds }
  })
}

/** 企业审核（支持开启和关闭） */
export function enterpriseAudit(orderId, action = 'open') {
  return request({ url: '/business/sales/enterpriseAudit', method: 'post', data: { orderId, action } })
}

/** 财务审核（支持开启和关闭，关闭即取消财务审核回退至企业已审） */
export function financeAudit(orderId, action = 'open') {
  return request({ url: '/business/sales/financeAudit', method: 'post', data: { orderId, action } })
}

export function cancelOrder(orderId) {
  return request({ url: '/business/sales/cancel', method: 'post', data: { orderId } })
}

/** 重新开单（基于已退款的订单复制，单号-R{n}递增） */
export function reorder(orderId) {
  return request({ url: '/business/sales/reorder', method: 'post', data: { orderId } })
}

// ==================== 退单流程 ====================

/** 退单换算预览（已收金额/已消耗价值/默认退款额与品项消耗明细） */
export function calcRefund(orderId) {
  return request({ url: '/business/sales/refund/calc', method: 'get', params: { orderId } })
}

/** 申请退单 */
export function applyRefund(data) {
  return request({ url: '/business/sales/refund/apply', method: 'post', data })
}

/** 退单企业审核（一审） */
export function refundEnterpriseAudit(refundId) {
  return request({ url: '/business/sales/refund/enterpriseAudit', method: 'post', data: { refundId } })
}

/** 退单财务审核（终审，可微调最终退款额） */
export function refundFinanceAudit(refundId, finalAmount) {
  return request({ url: '/business/sales/refund/financeAudit', method: 'post', data: { refundId, finalAmount } })
}

/** 撤回退单申请 */
export function cancelRefund(refundId) {
  return request({ url: '/business/sales/refund/cancel', method: 'post', data: { refundId } })
}
