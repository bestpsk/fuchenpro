import request from '@/utils/request'

export function listMessageBoard(query) {
  return request({ url: '/admin/messageBoard/list', method: 'get', params: query })
}

export function getMessageBoard(messageId) {
  return request({ url: '/admin/messageBoard/' + messageId, method: 'get' })
}

export function addMessageBoard(data) {
  return request({ url: '/admin/messageBoard', method: 'post', data })
}

export function replyMessageBoard(data) {
  return request({ url: '/admin/messageBoard/reply', method: 'post', data })
}

// 删除自己发布的留言（级联删除其下回复）
export function delOwnMessageBoard(messageId) {
  return request({ url: '/admin/messageBoard/own', method: 'delete', params: { messageIds: messageId } })
}
