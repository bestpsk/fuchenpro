/**
 * @description 付款方式字典 composable - 统一从字典 biz_payment_method 加载（后台可调整）
 * @description 开单品项付款方式、还款抽屉支付方式、各处名称展示共用
 */
import { ref } from 'vue'
import { getDicts } from '@/api/system/dictData'

/** 兜底选项：字典未加载/加载失败时使用（与后台字典初始值一致：现金/耗卡/赠送） */
const FALLBACK_METHODS = [
  { label: '现金', value: 'cash' },
  { label: '耗卡', value: 'card' },
  { label: '赠送', value: 'gift' }
]

/** 历史数据兜底映射（还款旧选项微信/支付宝/银行卡等） */
const LEGACY_MAP = { cash: '现金', card: '耗卡', gift: '赠送', wechat: '微信', alipay: '支付宝', bank: '银行卡' }

// 模块级单例：全应用只请求一次字典
const paymentMethods = ref([...FALLBACK_METHODS])
let loaded = false
let loadingPromise = null

/** 加载付款方式字典（幂等，多页面调用只请求一次） */
function loadPaymentMethods() {
  if (loaded) return Promise.resolve()
  if (loadingPromise) return loadingPromise
  loadingPromise = getDicts('biz_payment_method').then(res => {
    if (res.code === 200 && res.data && res.data.length > 0) {
      paymentMethods.value = res.data.map(d => ({ label: d.dictLabel, value: d.dictValue }))
    }
    loaded = true
  }).catch(e => {
    console.warn('加载付款方式字典失败，使用默认选项', e)
  })
  return loadingPromise
}

/** 付款方式编码转名称：优先字典，历史编码兜底 */
function getPaymentMethodName(method) {
  if (!method) return ''
  const hit = paymentMethods.value.find(m => m.value === method)
  if (hit) return hit.label
  return LEGACY_MAP[method] || method
}

export function usePaymentMethod() {
  return {
    paymentMethods,
    loadPaymentMethods,
    getPaymentMethodName
  }
}
