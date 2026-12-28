import request from '@/utils/request'

export function listPlan(query) {
  return request({ url: '/business/plan/list', method: 'get', params: query })
}

/** 查询订单方案可选用订单列表（财务审核通过且未被占用） */
export function listOrdersForPlan(query) {
  return request({ url: '/business/plan/listOrdersForPlan', method: 'get', params: query })
}

/** 订单方案预出货货品汇总（订单品项→卡项货品展开） */
export function orderItemsForPlan(query) {
  return request({ url: '/business/plan/orderItemsForPlan', method: 'get', params: query })
}

export function listEnterprise(query) {
  return request({ url: '/business/plan/enterpriseList', method: 'get', params: query })
}

export function getPlan(planId) {
  return request({ url: '/business/plan/' + planId, method: 'get' })
}

export function addPlan(data) {
  return request({ url: '/business/plan', method: 'post', data })
}

export function updatePlan(data) {
  return request({ url: '/business/plan', method: 'put', data })
}

export function delPlan(planIds) {
  return request({ url: '/business/plan', method: 'delete', params: { planIds } })
}

export function submitAuditPlan(planId) {
  return request({ url: '/business/plan/submitAudit/' + planId, method: 'put' })
}

export function auditPlan(data) {
  return request({ url: '/business/plan/audit', method: 'put', data })
}

export function changePlanStatus(planId, status) {
  return request({ url: '/business/plan/changeStatus', method: 'put', data: { planId, status } })
}

/** 关闭审核（已审核/已完成→已驳回，可修改后重新提交） */
export function closeAuditPlan(planId) {
  return request({ url: '/business/plan/closeAudit/' + planId, method: 'put' })
}

/** 剩余额度处理（REFUND退款完结/WRITE_OFF核销完结） */
export function handlePlanRemaining(data) {
  return request({ url: '/business/plan/remaining/handle', method: 'post', data })
}
