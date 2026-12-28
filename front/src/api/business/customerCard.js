import request from '@/utils/request'

// 查询客户卡（卡项与卡余）列表
export function listCustomerCard(query) {
  return request({
    url: '/business/customerCard/list',
    method: 'get',
    params: query
  })
}
