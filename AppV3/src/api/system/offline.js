/**
 * @description 系统一键下线接口 - 供APP端管理员远程下线系统
 * @description 后端接口在 SystemOfflineMiddleware 排除列表中，系统离线状态仍可访问
 */
import request from '@/utils/request'

/**
 * 一键下线（后端校验 system:config:edit 权限）
 * 下线后所有用户访问业务接口均返回伪装HTML，App将被引导至离线页
 */
export function takeOffline() {
  return request({
    url: '/api/system/offline',
    method: 'post'
  })
}
