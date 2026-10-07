<template>
  <!--
    系统离线伪装页：与后端 SystemOfflineMiddleware 返回的伪装HTML同款文案样式
    （仿服务器商"域名未绑定站点"默认页，白底灰字、无logo、无系统名称、无业务信息）
  -->
  <div class="offline-box">
    <h1>该域名尚未绑定站点</h1>
    <p>抱歉，您访问的网站尚未配置或已过期。<br>如果您是网站管理员，请检查服务器配置或联系技术支持。</p>
    <div class="foot">Server Default Page</div>
  </div>
</template>

<script setup name="Offline">
/**
 * 纯静态离线伪装页：不含任何业务逻辑、不引用组件库、不请求任何接口
 * 由 index.html 内联脚本（首次加载拦截）和路由守卫（SPA内跳转）进入
 */
</script>

<style scoped>
body {
  margin: 0;
  background: #fff;
}

.offline-box {
  font-family: Arial, sans-serif;
  background: #fff;
  color: #888;
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  text-align: center;
}

.offline-box h1 {
  font-size: 22px;
  color: #666;
  font-weight: normal;
  margin: 0 0 16px;
}

.offline-box p {
  font-size: 14px;
  line-height: 1.8;
  margin: 0;
}

.offline-box .foot {
  font-size: 12px;
  color: #aaa;
  margin-top: 40px;
}
</style>
