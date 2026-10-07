<template>
  <!--
    系统离线伪装页（一键下线功能）：
    与后端 SystemOfflineMiddleware 返回的伪装HTML同款文案样式，
    白底灰字、无logo、无系统名称、不引用tabbar/业务组件
  -->
  <view class="offline-box">
    <view class="h1">该域名尚未绑定站点</view>
    <view class="p">抱歉，您访问的网站尚未配置或已过期。如果您是网站管理员，请检查服务器配置或联系技术支持。</view>
    <view class="foot">Server Default Page</view>
  </view>
</template>

<script>
  /**
   * 纯静态离线页：无业务逻辑、不请求任何接口
   * 由 App.vue onLaunch 的离线检测或请求拦截器的关键字检测 reLaunch 进入
   */
  export default {
    name: 'offline-page'
  }
</script>

<style lang="scss" scoped>
  .offline-box {
    min-height: 100vh;
    background: #ffffff;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 0 40rpx;
    text-align: center;
    font-family: Arial, sans-serif;
  }

  .h1 {
    font-size: 44rpx;
    color: #666666;
    font-weight: normal;
    margin-bottom: 32rpx;
  }

  .p {
    font-size: 28rpx;
    line-height: 1.8;
    color: #888888;
  }

  .foot {
    font-size: 24rpx;
    color: #aaaaaa;
    margin-top: 80rpx;
  }
</style>
