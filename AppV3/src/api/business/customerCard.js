/**
 * @description 客户卡管理API - 客户卡项与卡余查询
 * @description 按卡项（品项）粒度查询顾客名下卡项与卡余，供企业/门店维度查账
 */
import request from '@/utils/request'

/**
 * 分页查询客户卡（卡项与卡余）列表
 * @param {object} params - 查询参数 { pageNum, pageSize, enterpriseId, storeId, keyword, status, remaining }
 * @returns {Promise<object>} 客户卡分页列表
 */
export function listCustomerCard(params) {
  return request({ url: '/business/customerCard/list', method: 'get', params })
}
