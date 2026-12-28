import request from '@/utils/request'

/** 查询企业收货地址列表（支持 enterpriseId/keyword 筛选） */
export function listAddress(query) {
  return request({ url: '/business/address/list', method: 'get', params: query })
}

/** 查询收货地址详情 */
export function getAddress(addressId) {
  return request({ url: '/business/address/' + addressId, method: 'get' })
}

/** 新增收货地址 */
export function addAddress(data) {
  return request({ url: '/business/address', method: 'post', data })
}

/** 修改收货地址 */
export function updateAddress(data) {
  return request({ url: '/business/address', method: 'put', data })
}

/** 删除收货地址 */
export function delAddress(addressIds) {
  return request({ url: '/business/address', method: 'delete', params: { addressIds } })
}

/** 设为默认收货地址 */
export function setAddressDefault(addressId) {
  return request({ url: '/business/address/setDefault', method: 'put', data: { addressId } })
}
