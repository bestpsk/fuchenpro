import request from '@/utils/request'

// 方案执行统计（支持 deptId/salespersonId 归属筛选）
export function planExecution(params) {
  return request({
    url: '/statistics/prepare/planExecution',
    method: 'get',
    params
  })
}

// 出库率（按企业，基于方案口径）
export function shipmentRate(params) {
  return request({
    url: '/statistics/prepare/shipmentRate',
    method: 'get',
    params
  })
}
