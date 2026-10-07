<script>
  import config from './config'
  import { getToken } from '@/utils/auth'
  import { whiteList } from './permission'
  import { useMenuStore } from '@/store/modules/menu'
  import { useUserStore } from '@/store/modules/user'

  export default {
    onLaunch() {
      this.initApp()
      // #ifdef H5
      this.injectIconFont()
      // #endif
    },
    methods: {
      initApp() {
        this.globalData.config = config
        // 系统离线检测（一键下线功能）：离线时直接跳伪装页，不加载任何业务数据
        this.checkOffline()
        // H5公共免登录页（如回访填写页）：跳过菜单/用户信息加载与登录校验
        // 避免强制跳登录页，也避免残留过期Token触发401弹窗打断填写
        // #ifdef H5
        if (this.isPublicPage()) return
        // #endif
        if (getToken()) {
          const menuStore = useMenuStore()
          menuStore.loadMenus()
          const userStore = useUserStore()
          userStore.getInfoAction()
        }
        // #ifdef H5
        this.checkLogin()
        // #endif
      },
      /**
       * 系统离线检测（一键下线功能）
       * 请求后端 ping 接口（免登录、离线时仍放行），online 为 false 时
       * reLaunch 到伪装离线页，不加载任何业务组件
       */
      checkOffline() {
        // #ifdef H5 || APP-PLUS
        uni.request({
          url: config.baseUrl + '/api/system/ping?t=' + Date.now(),
          method: 'GET',
          timeout: 5000,
          header: { 'X-Login-Source': 'app' },
          success: (res) => {
            if (res.statusCode === 200 && res.data && res.data.online === false) {
              uni.reLaunch({ url: '/pages/offline/index' })
            }
          }
        })
        // #endif
      },
      // 当前H5入口路由是否为免登录白名单页面（依据URL hash判断）
      isPublicPage() {
        const hash = (window.location.hash || '').replace(/^#/, '')
        const path = hash.split('?')[0]
        return whiteList.indexOf(path) !== -1
      },
      checkLogin() {
        if (!getToken()) {
          uni.reLaunch({ url: '/pages/login' })
        }
      },
      /** 动态注入 uview-plus 图标字体，使用 import.meta.env.BASE_URL 适配任意子目录部署 */
      injectIconFont() {
        const style = document.createElement('style')
        style.textContent = `@font-face{font-family:'uicon-iconfont';src:url('${import.meta.env.BASE_URL}static/uview-plus/uicon-iconfont.ttf') format('truetype');font-weight:normal;font-style:normal;font-display:block;}`
        document.head.appendChild(style)
      }
    },
    globalData: {
      config: {}
    }
  }
</script>

<style lang="scss">
  @import '@/static/scss/common.scss';
  @import 'uview-plus/theme.scss';
  @import 'uview-plus/index.scss';

  /* uview-plus 图标字体通过 JS 动态注入（见 injectIconFont），适配子目录部署 */

  /* H5 端 uni-editor 默认 display:inline 会导致高度不生效，统一为 block */
  uni-editor {
    display: block;
  }

  /* ============ 全局动效规范（钉钉/企业微信风） ============ */
  page {
    /* 全局过渡：可点击元素默认使用 150ms 缓出 */
    view, text, button, scroll-view, swiper, swiper-item {
      transition-timing-function: cubic-bezier(0.16, 1, 0.3, 1);
    }
  }

  /* 全局按钮点击反馈（钉钉/企业微信风：克制细腻） */
  button {
    &::after { border: none; }
    transition: all 150ms cubic-bezier(0.16, 1, 0.3, 1);

    &:active:not([disabled]) {
      transform: scale(0.98);
      opacity: 0.85;
    }
  }
</style>
