import request from '@/utils/request'

export function listMessage(query) {
  return request({ url: '/admin/messageBoard/list', method: 'get', params: query })
}

export function getMessage(messageId) {
  return request({ url: '/admin/messageBoard/' + messageId, method: 'get' })
}

export function delMessage(messageIds) {
  return request({ url: '/admin/messageBoard', method: 'delete', params: { messageIds } })
}
