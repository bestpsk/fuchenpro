/**
 * @description 系统一键下线接口 - 在线状态探测、一键下线、同步间隔配置
 * @description 后端接口均在 SystemOfflineMiddleware 排除列表中，系统离线状态仍可访问
 */
import request from '@/utils/request'

/** 探测系统在线状态（免登录，只读进程内存，零DB/Redis开销） */
export function pingSystem() {
  return request({
    url: '/api/system/ping',
    method: 'get',
    headers: { isToken: false, repeatSubmit: false }
  })
}

/** 一键下线（需登录 + system:config:edit 权限，后端校验） */
export function takeOffline() {
  return request({
    url: '/api/system/offline',
    method: 'post'
  })
}

/** 修改心跳DB同步间隔（秒，60-86400） */
export function updateSyncInterval(interval) {
  return request({
    url: '/api/system/config/sync-interval',
    method: 'post',
    data: { interval }
  })
}
