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
      this.initSafeAreaTop()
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
      },
      /**
       * 顶部状态栏/刘海留白自适应（H5）：
       * uni 原生导航头默认始终叠加 env(safe-area-inset-top)，手机浏览器（viewport-fit=cover）
       * 非全屏时 env() 仍返回刘海高度，标题上方多出空白；桌面浏览器为 0，导致各浏览器头部高度不一致。
       * 这里按"页面顶边是否延伸到系统状态栏下方"切换根变量 --app-safe-top：
       * 非全屏（浏览器工具栏存在）为 0px，全屏/沉浸式为 env(safe-area-inset-top)，保证全屏不遮挡主标题。
       * 监听 resize/orientationchange/fullscreenchange，覆盖窗口最大化自动翻转横屏（如百度浏览器）等场景。
       */
      initSafeAreaTop() {
        const update = () => {
          const immersive =
            !!(document.fullscreenElement || document.webkitFullscreenElement) ||
            (typeof window.matchMedia === 'function' &&
              (window.matchMedia('(display-mode: fullscreen)').matches ||
                window.matchMedia('(display-mode: standalone)').matches)) ||
            !!window.navigator.standalone ||
            (window.innerHeight > 0 && window.screen && window.screen.height > 0 &&
              window.innerHeight >= window.screen.height - 2)
          document.documentElement.style.setProperty(
            '--app-safe-top',
            immersive ? 'env(safe-area-inset-top)' : '0px'
          )
        }
        update()
        window.addEventListener('resize', update)
        window.addEventListener('orientationchange', update)
        document.addEventListener('fullscreenchange', update)
        document.addEventListener('webkitfullscreenchange', update)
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

  /* #ifdef H5 */
  /* H5 端 uni.showModal/uni.showToast 层级(999)低于 uview 弹窗(10075)，抽屉内调用会被遮挡，提升到弹窗之上 */
  uni-modal, .uni-modal {
    z-index: 10095 !important;
  }
  uni-toast, .uni-toast, .uni-sample-toast {
    z-index: 10092 !important;
  }

  /* 顶部状态栏/刘海留白自适应：uni 原生导航头默认始终叠加 env(safe-area-inset-top)，
     手机浏览器非全屏时 env() 仍返回刘海高度导致标题上方空白。由 App.vue initSafeAreaTop
     按全屏/沉浸式状态切换根变量 --app-safe-top（非全屏 0px、全屏 env(safe-area-inset-top)），
     保证非全屏无多余留白、全屏不遮挡主标题，横竖屏翻转时 env() 自动适配 */
  :root {
    --app-safe-top: 0px;
  }
  .uni-page-head {
    height: calc(44px + var(--app-safe-top, 0px)) !important;
    padding-top: calc(7px + var(--app-safe-top, 0px)) !important;
  }
  .uni-page-head ~ .uni-placeholder {
    height: calc(44px + var(--app-safe-top, 0px)) !important;
  }
  uni-page-head[uni-page-head-type='default'] ~ uni-page-wrapper {
    height: calc(100% - 44px - var(--app-safe-top, 0px)) !important;
  }
  /* #endif */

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
