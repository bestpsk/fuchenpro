/**
 * @description 方案管理接口 - 方案CRUD与审核
 * @description 提供方案增删改查、提交审核、审核、状态变更等接口
 */
import request from '@/utils/request'

/** 查询企业列表（方案关联用） */
export function listEnterprise(query) {
  return request({ url: '/business/plan/enterpriseList', method: 'get', params: query })
}

/** 查询方案列表 */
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

/** 根据方案ID查询方案详情 */
export function getPlan(planId) {
  return request({ url: '/business/plan/' + planId, method: 'get' })
}

/** 新增方案 */
export function addPlan(data) {
  return request({ url: '/business/plan', method: 'post', data })
}

/** 修改方案 */
export function updatePlan(data) {
  return request({ url: '/business/plan', method: 'put', data })
}

/** 删除方案 */
export function delPlan(planIds) {
  return request({ url: '/business/plan', method: 'delete', params: { planIds } })
}

/** 提交方案审核 */
export function submitAuditPlan(planId) {
  return request({ url: '/business/plan/submitAudit/' + planId, method: 'put' })
}

/** 审核方案 */
export function auditPlan(data) {
  return request({ url: '/business/plan/audit', method: 'put', data })
}

/** 财务关闭审核：已审核方案回已驳回，可修改后重新提交审核 */
export function closeAuditPlan(planId) {
  return request({ url: '/business/plan/closeAudit/' + planId, method: 'put' })
}

/** 变更方案状态 */
export function changePlanStatus(planId, status) {
  return request({ url: '/business/plan/changeStatus', method: 'put', data: { planId, status } })
}

/** 剩余额度处理（REFUND退款完结/WRITE_OFF核销完结） */
export function handlePlanRemaining(data) {
  return request({ url: '/business/plan/remaining/handle', method: 'post', data })
}

/** 查询方案额度变动流水（发货/操作/回滚/退款回收/手工调整） */
export function listPlanLedger(planId) {
  return request({ url: '/business/plan/ledger', method: 'get', params: { planId } })
}
