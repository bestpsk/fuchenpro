/**
 * @description 备货管理API - 备货列表查询、详情获取与出库接口
 * @description 提供备货列表查询、详情获取和从备货创建出库单接口
 */
import request from '@/utils/request'

/**
 * 分页查询备货列表
 * @param {object} params - 查询参数 { pageNum, pageSize, enterpriseId, storeId, prepareNo, status }
 * @returns {Promise<object>} 备货分页列表
 */
export function listStockPrepare(params) {
  return request({
    url: '/business/stockPrepare/list',
    method: 'get',
    params
  })
}

/**
 * 根据ID获取备货详细信息
 * @param {string|number} id - 备货ID
 * @returns {Promise<object>} 备货详情（含items和orders）
 */
export function getStockPrepare(id) {
  return request({
    url: '/business/stockPrepare/' + id,
    method: 'get'
  })
}

/**
 * 从备货创建出库单
 * @param {object} data - 出库数据 { prepareId, items: [{ prepareItemId, productId, unitType, quantity, price, amount }] }
 * @returns {Promise<void>}
 */
export function createStockOutFromPrepare(data) {
  return request({
    url: '/business/stockPrepare/createStockOut',
    method: 'post',
    data
  })
}

// 从方案创建备货记录
export function createFromPlan(planId, items) {
  return request({ url: '/business/stockPrepare/createFromPlan', method: 'post', data: { planId, items } })
}

// 获取方案活跃备货金额
export function getActivePreparedAmount(planId) {
  return request({ url: '/business/stockPrepare/getActivePreparedAmount', method: 'get', params: { planId } })
}

// 查询可备货订单列表（已财务审核且未备货）
export function orderListForPrepare(params) {
  return request({ url: '/business/stockPrepare/orderListForPrepare', method: 'get', params })
}

// 根据订单创建备货
export function createFromOrder(orderId) {
  return request({ url: '/business/stockPrepare/createFromOrder', method: 'post', data: { orderId } })
}

// 批量根据订单创建备货
export function batchCreateFromOrder(orderIds) {
  return request({ url: '/business/stockPrepare/batchCreateFromOrder', method: 'post', data: { orderIds } })
}

// 取消备货（仅未出库可取消）
export function cancelPrepare(prepareId) {
  return request({ url: '/business/stockPrepare/cancel', method: 'put', data: { prepareId } })
}

// 提交审核（草稿→待企业审，订单备货/方案备货）
export function submitPrepare(prepareId) {
  return request({ url: '/business/stockPrepare/submit', method: 'put', data: { prepareId } })
}

// 企业审核（approve=通过→待财务审；reject=驳回→草稿，reason 必填）
export function enterpriseAuditPrepare(prepareId, action, reason) {
  return request({ url: '/business/stockPrepare/enterpriseAudit', method: 'put', data: { prepareId, action, reason } })
}

// 财务审核（approve=通过→可出库；reject=驳回→草稿，reason 必填）
export function financeAuditPrepare(prepareId, action, reason) {
  return request({ url: '/business/stockPrepare/financeAudit', method: 'put', data: { prepareId, action, reason } })
}

// 编辑备货货品实际数量（仅草稿状态）
export function updatePrepareProducts(prepareId, items) {
  return request({ url: '/business/stockPrepare/updateProducts', method: 'put', data: { prepareId, items } })
}

// 编辑方案备货明细（仅草稿状态；总额超剩余配货额度时需填调整原因）
export function updatePlanItems(prepareId, items, adjustReason) {
  return request({ url: '/business/stockPrepare/updatePlanItems', method: 'put', data: { prepareId, items, adjustReason } })
}

// 调整关联订单（仅草稿状态，全量替换后重新汇总）
export function updatePrepareOrders(prepareId, orderIds) {
  return request({ url: '/business/stockPrepare/updateOrders', method: 'put', data: { prepareId, orderIds } })
}

// 欠款快捷处理（仅草稿状态：ratio=按欠款比例扣减 no_ship=欠款订单整单不发 ship_all=忽略全部照发）
export function debtQuickAdjust(prepareId, action, reason) {
  return request({ url: '/business/stockPrepare/debtQuickAdjust', method: 'put', data: { prepareId, action, reason } })
}

// 删除备货（仅已取消状态可删除）
export function deleteStockPrepare(prepareId) {
  return request({ url: '/business/stockPrepare/' + prepareId, method: 'delete' })
}
