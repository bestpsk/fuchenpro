/**
 * @description 销售订单API - 订单CRUD与审核接口
 * @description 提供销售订单的列表查询、详情获取、新增、修改、删除接口，
 * 以及企业审核和财务审核两个审批流程接口
 */
import request from '@/utils/request'

/**
 * 分页查询销售订单列表
 * @param {object} params - 查询参数 { pageNum, pageSize, enterpriseId, storeId, orderStatus }
 * @returns {Promise<object>} 订单分页列表
 */
export function listSalesOrder(params) {
  return request({ url: '/business/sales/list', method: 'get', params })
}

/**
 * 根据ID获取销售订单详细信息，包含订单项和客户信息
 * @param {string|number} id - 订单ID
 * @returns {Promise<object>} 订单详情
 */
export function getSalesOrder(id) {
  return request({ url: '/business/sales/' + id, method: 'get' })
}

/**
 * 新增销售订单，提交订单基本信息和订单项列表
 * @param {object} data - 订单数据 { customerId, storeId, items, totalAmount, remark }
 * @returns {Promise<void>}
 */
export function addSalesOrder(data) {
  return request({ url: '/business/sales', method: 'post', data })
}

/**
 * 修改销售订单信息
 * @param {object} data - 订单数据（需包含orderId）
 * @returns {Promise<void>}
 */
export function updateSalesOrder(data) {
  return request({ url: '/business/sales', method: 'put', data })
}

/**
 * 删除销售订单
 * @param {string|number} id - 订单ID
 * @returns {Promise<void>}
 */
export function delSalesOrder(id) {
  return request({ url: '/business/sales', method: 'delete', params: { orderIds: id } })
}

/**
 * 企业审核销售订单（支持开启和关闭，关闭即回退）
 * @param {string|number} orderId - 订单ID
 * @param {string} action - 'open'开启审核 / 'close'关闭审核回退
 * @returns {Promise<void>}
 */
export function enterpriseAudit(orderId, action = 'open') {
  return request({ url: '/business/sales/enterpriseAudit', method: 'post', data: { orderId, action } })
}

/**
 * 财务审核销售订单（支持开启和关闭，关闭即取消财务审核回退至企业已审）
 * @param {string|number} orderId - 订单ID
 * @param {string} action - 'open'开启审核 / 'close'关闭审核回退
 * @returns {Promise<void>}
 */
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
