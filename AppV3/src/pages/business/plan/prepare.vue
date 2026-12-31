<template>
  <PlanStockOutForm v-if="ready && planId" :plan-id="planId" @success="onSuccess" />
  <view v-else-if="ready" class="plan-pick-page">
    <view class="pp-search">
      <u-icon name="search" size="16" color="#86909C"></u-icon>
      <input class="pp-search-input" type="text" v-model="keyword" placeholder="搜索方案（方案号/名称/企业）" placeholder-class="pp-placeholder" confirm-type="search" @input="onSearchInput" @confirm="reload" />
    </view>
    <scroll-view scroll-y class="pp-list" @scrolltolower="loadMore">
      <view v-for="p in plans" :key="p.planId" class="pp-card" @click="choosePlan(p)">
        <view class="pp-row">
          <text class="pp-no">{{ p.planNo || '-' }}</text>
          <text class="pp-name">{{ p.planName || '未命名方案' }}</text>
        </view>
        <view class="pp-row">
          <text class="pp-enterprise">{{ p.enterpriseName || '-' }}</text>
          <text class="pp-amount">配赠 ¥{{ formatAmount(p.giftAmount) }}</text>
        </view>
      </view>
      <u-empty v-if="plans.length === 0 && !loading" mode="data" text="暂无可出货方案" :marginTop="80"></u-empty>
      <u-loadmore :status="loadStatus" :loading-text="'加载中...'" :loadmore-text="'上拉加载更多'" :nomore-text="'没有更多了'" :marginTop="20" />
    </scroll-view>
  </view>
</template>

<script setup>
/**
 * 方案出货页面（薄壳）
 * - 带 planId 进入：复用 PlanStockOutForm 组件，从方案分批直出，生成出货单挂方案明细
 * - 不带 planId 进入（出库管理「从方案出货」入口）：先搜索选择方案再出货
 */
import { ref, onMounted, onUnmounted } from 'vue'
import PlanStockOutForm from '@/components/business/PlanStockOutForm.vue'
import { listPlan } from '@/api/business/plan'

const planId = ref(null)
const ready = ref(false)

// ==================== 选择方案（无 planId 进入时） ====================
const keyword = ref('')
const plans = ref([])
const loading = ref(false)
const loadStatus = ref('loadmore')
const pageNum = ref(1)
const pageSize = 20
let searchTimer = null

function formatAmount(val) {
  const num = parseFloat(val)
  return isNaN(num) ? '0.00' : num.toFixed(2)
}

async function loadPlans(isRefresh = false) {
  if (loading.value) return
  loading.value = true
  if (isRefresh) { pageNum.value = 1; loadStatus.value = 'loadmore' }
  try {
    // 与 web 端「从方案出货」方案选择口径一致：已审核通过
    const params = { pageNum: pageNum.value, pageSize, auditStatus: '2' }
    if (keyword.value) params.keyword = keyword.value
    const res = await listPlan(params)
    const rows = res.rows || res.data || []
    plans.value = isRefresh ? rows : [...plans.value, ...rows]
    loadStatus.value = plans.value.length >= (res.total || 0) ? 'nomore' : 'loadmore'
  } catch (e) {
    console.error('加载方案列表失败:', e)
    // 加载失败回退 pageNum（loadMore 已先自增），避免下次上拉跳页漏数据
    if (!isRefresh && pageNum.value > 1) { pageNum.value--; loadStatus.value = 'loadmore' }
    else loadStatus.value = 'error'
  } finally {
    loading.value = false
  }
}

function reload() { loadPlans(true) }

function onSearchInput() {
  if (searchTimer) clearTimeout(searchTimer)
  searchTimer = setTimeout(() => loadPlans(true), 500)
}

function loadMore() {
  if (loading.value || loadStatus.value === 'nomore') return
  loadStatus.value = 'loading'
  pageNum.value++
  loadPlans()
}

function choosePlan(p) {
  planId.value = p.planId
}

function onSuccess() {
  const pages = getCurrentPages()
  if (pages.length > 1) {
    uni.navigateBack()
  } else {
    uni.redirectTo({ url: '/pages/business/plan/index' })
  }
}

onMounted(() => {
  const pages = getCurrentPages()
  const options = pages[pages.length - 1].options || {}
  planId.value = options.planId ? parseInt(options.planId) : null
  ready.value = true
  if (!planId.value) loadPlans(true)
})

onUnmounted(() => { clearTimeout(searchTimer) })
</script>

<style lang="scss">
page { background-color: #F5F7FA; }
</style>

<style lang="scss" scoped>
.plan-pick-page { display: flex; flex-direction: column; height: 100vh; box-sizing: border-box; padding: 24rpx; }

.pp-search { display: flex; align-items: center; gap: 12rpx; background: #fff; border-radius: 36rpx; padding: 0 28rpx; height: 72rpx; box-shadow: 0 2rpx 8rpx rgba(61,109,247,0.06); flex-shrink: 0; }
.pp-search-input { flex: 1; font-size: 28rpx; color: #1D2129; height: 72rpx; min-width: 0; }
.pp-placeholder { color: #86909C; font-size: 28rpx; }

.pp-list { flex: 1; overflow: hidden; margin-top: 20rpx; }
.pp-card { background: #fff; border-radius: 16rpx; padding: 28rpx 32rpx; margin-bottom: 16rpx; transition: all 0.15s;
  &:active { transform: scale(0.985); background: #FAFBFC; }
}
.pp-row { display: flex; justify-content: space-between; align-items: center; gap: 16rpx;
  & + .pp-row { margin-top: 12rpx; }
}
.pp-no { font-size: 24rpx; color: #86909C; flex-shrink: 0; }
.pp-name { flex: 1; font-size: 28rpx; font-weight: 600; color: #1D2129; text-align: right; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.pp-enterprise { flex: 1; font-size: 26rpx; color: #4E5969; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.pp-amount { font-size: 26rpx; color: #FF6B35; font-weight: 600; flex-shrink: 0; }
</style>
