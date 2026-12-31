<template>
  <view class="refund-audit-container">
    <view class="search-section">
      <view class="search-box">
        <u-icon name="search" size="16" color="#86909C"></u-icon>
        <input class="search-input" type="text" v-model="queryParams.orderNo" placeholder="搜索订单编号" placeholder-class="search-placeholder" confirm-type="search" @input="onSearchInput" @confirm="handleSearch" />
        <view v-if="queryParams.orderNo" class="clear-btn" @click="clearKeyword">
          <u-icon name="close-circle-fill" size="14" color="#C9CDD4"></u-icon>
        </view>
        <view class="filter-btn" :class="{ active: hasActiveFilters }" @click="toggleFilter">
          <text>筛选</text>
          <u-icon name="arrow-down" size="12" :class="{ 'icon-rotate': showFilter }"></u-icon>
        </view>
      </view>
    </view>

    <u-popup :show="showFilter" mode="top" round="16" @close="toggleFilter">
      <view class="popup-content">
        <view class="popup-title">筛选条件</view>
        <view class="form-item">
          <view class="form-label">退单状态</view>
          <view class="form-options">
            <view v-for="opt in refundStatusOptions" :key="opt.value" class="option-tag" :class="{ active: queryParams.refundStatus === opt.value }" @click="queryParams.refundStatus = opt.value">{{ opt.label }}</view>
          </view>
        </view>
        <view class="popup-actions">
          <u-button type="info" plain text="重置" @click="resetFilter"></u-button>
          <u-button type="primary" text="确定" @click="confirmFilter"></u-button>
        </view>
      </view>
    </u-popup>

    <scroll-view scroll-y class="list-scroll" @scrolltolower="loadMore" refresher-enabled :refresher-triggered="refreshing" @refresherrefresh="onPullDownRefresh">
      <view v-if="orderList.length > 0" class="card-list">
        <view v-for="item in orderList" :key="fOrderId(item)" class="refund-card">
          <view class="card-header">
            <view class="header-left">
              <u-icon name="rmb-circle" size="15" color="#3D6DF7" style="margin-right: 8rpx; flex-shrink: 0;" />
              <text class="order-no">{{ fOrderNo(item) || '-' }}</text>
            </view>
            <view class="status-tag" :class="'status-' + fRefundStatus(item)">{{ getRefundStatusName(fRefundStatus(item)) }}</view>
          </view>
          <view class="card-body">
            <view class="info-row">
              <view class="info-item">
                <text class="label">客户</text>
                <text class="value">{{ fCustomer(item) || '-' }}</text>
              </view>
              <view class="info-item">
                <text class="label">申请人</text>
                <text class="value">{{ fApplyBy(item) || '-' }}</text>
              </view>
            </view>
            <view class="info-row">
              <view class="info-item">
                <text class="label">申请退款额</text>
                <text class="value refund-amount">¥{{ formatMoney(fRefundAmount(item)) }}</text>
              </view>
              <view class="info-item">
                <text class="label">申请时间</text>
                <text class="value">{{ formatTime(fApplyTime(item)) || '-' }}</text>
              </view>
            </view>
          </view>
          <view class="card-footer">
            <text class="time-text">{{ fEnterprise(item) || '-' }}</text>
            <view v-if="canRefundAudit(item)" class="action-btn audit" @click.stop="handleRefundAudit(item)">
              <u-icon name="checkmark" size="14"></u-icon>
              <text>退单审核</text>
            </view>
          </view>
        </view>
      </view>
      <u-empty v-else-if="!loading" mode="data" text="暂无退单订单" :marginTop="100"></u-empty>
      <u-loadmore :status="loadStatus" :loading-text="'加载中...'" :loadmore-text="'上拉加载更多'" :nomore-text="'没有更多了'" :marginTop="20" />
    </scroll-view>

    <!-- 财务终审弹窗（与订单管理页一致） -->
    <u-popup :show="refundAuditOpen" mode="bottom" round="16" @close="refundAuditOpen = false">
      <view class="refund-popup">
        <view class="refund-title">退单财务终审</view>
        <view class="refund-info-card">
          <view class="refund-info-row"><text class="ri-label">订单编号</text><text class="ri-value">{{ refundAuditForm.orderNo }}</text></view>
          <view class="refund-info-row"><text class="ri-label">申请人</text><text class="ri-value">{{ refundAuditForm.applyBy || '-' }}</text></view>
          <view class="refund-info-row"><text class="ri-label">已收金额</text><text class="ri-value">¥{{ Number(refundAuditForm.receivedAmount || 0).toFixed(2) }}</text></view>
          <view class="refund-info-row"><text class="ri-label">已消耗价值</text><text class="ri-value">¥{{ Number(refundAuditForm.consumedAmount || 0).toFixed(2) }}</text></view>
          <view class="refund-info-row"><text class="ri-label">申请退款额</text><text class="ri-value primary">¥{{ Number(refundAuditForm.refundAmount || 0).toFixed(2) }}</text></view>
          <view class="refund-info-row reason-row"><text class="ri-label">退单原因</text><text class="ri-value reason-text">{{ refundAuditForm.refundReason || '-' }}</text></view>
        </view>
        <view v-if="refundAuditForm.items && refundAuditForm.items.length > 0" class="refund-items">
          <view class="ri-items-title">品项消耗明细</view>
          <view v-for="(ri, idx) in refundAuditForm.items" :key="idx" class="ri-item-row">
            <text class="ri-item-name">{{ ri.productName }}</text>
            <text class="ri-item-qty">购{{ ri.quantity }}次/耗{{ ri.usedQuantity }}次/退{{ ri.refundQuantity || 0 }}次</text>
            <text class="ri-item-amt">¥{{ Number(ri.refundAmount || 0).toFixed(2) }}</text>
          </view>
        </view>
        <view class="refund-form-item">
          <view class="refund-form-label"><text>*</text> 最终退款金额</view>
          <view class="refund-amount-row">
            <input class="refund-amount-input" type="digit" v-model="refundAuditForm.finalAmount" placeholder="0.00" />
            <text class="refund-max-btn" @click="refundAuditForm.finalAmount = refundAuditForm.refundAmount">申请额</text>
          </view>
        </view>
        <view class="refund-warn">退款生效后：全部退完=订单终结、套餐作废不可恢复；部分退=核减对应次数/金额后继续使用。</view>
        <view class="refund-actions">
          <u-button type="info" plain text="取 消" @click="refundAuditOpen = false"></u-button>
          <u-button type="error" text="确认退款生效" :loading="refundAuditSubmitting" @click="submitRefundFinanceAudit"></u-button>
        </view>
      </view>
    </u-popup>
  </view>
</template>

<script setup>
import { ref, reactive, computed, onUnmounted } from 'vue'
import { listSalesOrder, getSalesOrder, refundEnterpriseAudit, refundFinanceAudit } from '@/api/business/salesOrder'
import { checkPermi } from '@/utils/permission'

const orderList = ref([])
const loading = ref(false)
const refreshing = ref(false)
const loadStatus = ref('loadmore')
const showFilter = ref(false)

const refundStatusOptions = [
  { label: '全部退单中', value: '1,2' },
  { label: '申请中', value: '1' },
  { label: '待财务审核', value: '2' },
  { label: '已生效', value: '3' }
]

let searchTimer = null
onUnmounted(() => { clearTimeout(searchTimer) })

const hasActiveFilters = computed(() => queryParams.refundStatus !== '1,2')

const queryParams = reactive({
  pageNum: 1,
  pageSize: 10,
  orderNo: '',
  refundStatus: '1,2'
})

/* ===== 字段兼容（列表返回 snake/camel 双格式） ===== */
function fOrderId(item) { return item.order_id || item.orderId }
function fOrderNo(item) { return item.order_no || item.orderNo }
function fCustomer(item) { return item.customer_name || item.customerName }
function fEnterprise(item) { return item.enterprise_name || item.enterpriseName }
function fRefundStatus(item) { return String(item.refund_status || item.refundStatus || '0') }
function fRefundObj(item) { return item.refund || null }
function fRefundAmount(item) { const r = fRefundObj(item); return r ? (r.refund_amount ?? r.refundAmount ?? 0) : 0 }
function fApplyBy(item) { const r = fRefundObj(item); return r ? (r.apply_by || r.applyBy) : '' }
function fApplyTime(item) { const r = fRefundObj(item); return r ? (r.apply_time || r.applyTime) : '' }

function getRefundStatusName(status) {
  const map = { '1': '申请中', '2': '待财务审核', '3': '已生效' }
  return map[String(status)] || '未知'
}

function formatMoney(value) {
  return Number(value || 0).toFixed(2)
}

function formatTime(time) {
  if (!time) return ''
  return String(time).substring(0, 16)
}

async function getList(isRefresh = false) {
  if (loading.value) return
  loading.value = true
  if (isRefresh) { queryParams.pageNum = 1; loadStatus.value = 'loadmore' }
  try {
    const params = { pageNum: queryParams.pageNum, pageSize: queryParams.pageSize, refundStatus: queryParams.refundStatus }
    if (queryParams.orderNo) params.orderNo = queryParams.orderNo
    const response = await listSalesOrder(params)
    const data = response.data || response
    const list = data.rows || data.items || []
    const total = data.total || 0
    orderList.value = isRefresh ? list : [...orderList.value, ...list]
    loadStatus.value = orderList.value.length >= total ? 'nomore' : 'loadmore'
  } catch (e) {
    console.error('获取退单列表失败:', e)
    // 加载失败回退 pageNum（loadMore 已先自增），避免下次上拉跳页漏数据
    if (!isRefresh && queryParams.pageNum > 1) { queryParams.pageNum--; loadStatus.value = 'loadmore' }
    else loadStatus.value = 'error'
  } finally { loading.value = false; refreshing.value = false }
}

function loadMore() {
  if (loading.value || loadStatus.value === 'nomore') return
  loadStatus.value = 'loading'
  queryParams.pageNum++
  getList()
}

function onPullDownRefresh() {
  refreshing.value = true
  getList(true)
}

function handleSearch() { getList(true) }
function onSearchInput() {
  if (searchTimer) clearTimeout(searchTimer)
  searchTimer = setTimeout(() => handleSearch(), 500)
}
function clearKeyword() { queryParams.orderNo = ''; handleSearch() }
function toggleFilter() { showFilter.value = !showFilter.value }
function resetFilter() { queryParams.refundStatus = '1,2' }
function confirmFilter() { showFilter.value = false; getList(true) }

/* ===== 退单审核：'1'企业一审 / '2'财务终审（与订单管理页逻辑一致） ===== */
const refundAuditOpen = ref(false)
const refundAuditSubmitting = ref(false)
const refundAuditForm = reactive({ refundId: null, orderNo: '', applyBy: '', receivedAmount: 0, consumedAmount: 0, calcAmount: 0, refundAmount: 0, refundReason: '', finalAmount: 0, items: [] })

function canRefundAudit(item) {
  const rs = fRefundStatus(item)
  return (rs === '1' || rs === '2') && checkPermi('business:order:refundAudit')
}

function handleRefundAudit(item) {
  getSalesOrder(fOrderId(item)).then(res => {
    const order = res.data ?? res ?? {}
    const refund = order.refund
    if (!refund) return uni.$u.toast('退单记录不存在')
    if (fRefundStatus(item) === '1') {
      // 企业审核：一审确认
      uni.showModal({
        title: '企业审核确认',
        content: `确认企业审核通过该退单申请？\n订单号：${order.orderNo}\n申请退款金额：¥${Number(refund.refundAmount || 0).toFixed(2)}\n\n通过后进入财务审核（终审）。`,
        success: async (modalRes) => {
          if (modalRes.confirm) {
            try {
              await refundEnterpriseAudit(refund.refundId)
              uni.$u.toast('企业审核已通过，等待财务审核')
              getList(true)
            } catch (e) {
              console.error('企业审核失败:', e)
            }
          }
        }
      })
    } else if (fRefundStatus(item) === '2') {
      Object.assign(refundAuditForm, {
        refundId: refund.refundId,
        orderNo: order.orderNo || '',
        applyBy: refund.applyBy || refund.apply_by || '',
        receivedAmount: Number(refund.receivedAmount || 0),
        consumedAmount: Number(refund.consumedAmount || 0),
        calcAmount: Number(refund.calcAmount || 0),
        refundAmount: Number(refund.refundAmount || 0),
        refundReason: refund.refundReason || refund.refund_reason || '',
        finalAmount: Number(refund.refundAmount || 0),
        items: refund.items || []
      })
      refundAuditOpen.value = true
    }
  })
}

function submitRefundFinanceAudit() {
  const finalAmount = Number(refundAuditForm.finalAmount)
  if (!finalAmount || finalAmount <= 0) {
    return uni.$u.toast('最终退款金额必须大于0')
  }
  if (finalAmount > Number(refundAuditForm.refundAmount || 0) + 0.001) {
    return uni.$u.toast('最终退款金额不能超过申请退款金额')
  }
  uni.showModal({
    title: '退款生效确认',
    content: `确认退款生效？\n最终退款金额：¥${finalAmount.toFixed(2)}\n退款生效后订单立即终结、套餐作废，不可恢复！`,
    confirmColor: '#F53F3F',
    success: async (modalRes) => {
      if (modalRes.confirm) {
        refundAuditSubmitting.value = true
        try {
          await refundFinanceAudit(refundAuditForm.refundId, finalAmount)
          uni.$u.toast('退款已生效，订单已终结')
          refundAuditOpen.value = false
          getList(true)
        } finally {
          refundAuditSubmitting.value = false
        }
      }
    }
  })
}

getList(true)
</script>

<style lang="scss" scoped>
page {
  background-color: #F5F7FA;
  height: 100%;
  overflow: hidden;
}

.refund-audit-container {
  display: flex;
  flex-direction: column;
  height: 100%;
  overflow: hidden;
  padding: 0 24rpx;

  :deep(.u-popup) {
    flex: none !important;
  }
}

.search-section {
  flex-shrink: 0;
  padding: 20rpx 24rpx;
  margin-left: -24rpx;
  margin-right: -24rpx;
  background: linear-gradient(180deg, #3D6DF7 0%, #4A7AEF 100%);
}

.search-box {
  display: flex;
  align-items: center;
  background: #fff;
  border-radius: 36rpx;
  padding: 0 8rpx 0 28rpx;
  height: 72rpx;
  gap: 12rpx;
  box-sizing: border-box;
}

.search-input {
  flex: 1;
  font-size: 28rpx;
  color: #1D2129;
  height: 72rpx;
  min-width: 0;
}

.search-placeholder {
  color: #86909C;
  font-size: 28rpx;
}

.clear-btn {
  flex-shrink: 0;
  padding: 8rpx;
  display: flex;
  align-items: center;
}

.filter-btn {
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 4rpx;
  height: 56rpx;
  padding: 0 22rpx;
  background: #E8F0FE;
  border-radius: 28rpx;

  text {
    font-size: 26rpx;
    color: #3D6DF7;
    font-weight: 500;
    white-space: nowrap;
  }

  &.active {
    background: #fff;

    text {
      color: #3D6DF7;
      font-weight: 600;
    }
  }

  .icon-rotate {
    transform: rotate(180deg);
    transition: transform 0.3s ease;
  }
}

.popup-content {
  padding: 30rpx;
  background: #fff;
}

.popup-title {
  font-size: 32rpx;
  font-weight: 600;
  color: #1D2129;
  margin-bottom: 30rpx;
}

.form-item {
  margin-bottom: 30rpx;
}

.form-label {
  font-size: 28rpx;
  color: #1D2129;
  font-weight: 500;
  margin-bottom: 16rpx;
}

.form-options {
  display: flex;
  flex-wrap: wrap;
  gap: 16rpx;
}

.option-tag {
  padding: 14rpx 28rpx;
  background: #F5F7FA;
  border-radius: 8rpx;
  font-size: 26rpx;
  color: #4E5969;
  border: 2rpx solid transparent;

  &.active {
    background: #E8F0FE;
    color: #3D6DF7;
    border-color: #3D6DF7;
  }
}

.popup-actions {
  display: flex;
  gap: 20rpx;
  margin-top: 40rpx;
  padding-top: 30rpx;
  border-top: 1rpx solid #E5E6EB;

  .u-button {
    flex: 1;
  }
}

.list-scroll {
  flex: 1;
  overflow: hidden;
  padding: 20rpx 0;
}

.card-list {
  display: flex;
  flex-direction: column;
  gap: 20rpx;
}

.refund-card {
  background: #fff;
  border-radius: 16rpx;
  padding: 28rpx;
  box-shadow: 0 2rpx 12rpx rgba(0, 0, 0, 0.04);
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20rpx;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 12rpx;
  flex: 1;
  min-width: 0;

  .order-no {
    font-size: 28rpx;
    font-weight: 600;
    color: #1D2129;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
}

.status-tag {
  padding: 6rpx 16rpx;
  border-radius: 6rpx;
  font-size: 22rpx;
  font-weight: 500;
  flex-shrink: 0;

  &.status-1 { background: #FFF7E8; color: #FF7D00; }
  &.status-2 { background: #FFF1F0; color: #F53F3F; }
  &.status-3 { background: #F2F3F5; color: #86909C; }
}

.card-body {
  padding: 20rpx 0;
  border-top: 1rpx solid #F2F3F5;
  border-bottom: 1rpx solid #F2F3F5;
}

.info-row {
  display: flex;
  margin-bottom: 16rpx;

  &:last-child {
    margin-bottom: 0;
  }
}

.info-item {
  flex: 1;
  display: flex;
  align-items: center;
  gap: 12rpx;
  min-width: 0;

  .label {
    font-size: 24rpx;
    color: #86909C;
    flex-shrink: 0;
  }

  .value {
    font-size: 26rpx;
    color: #1D2129;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;

    &.refund-amount {
      color: #F53F3F;
      font-weight: bold;
    }
  }
}

.card-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-top: 20rpx;
  padding-top: 16rpx;
}

.time-text {
  font-size: 24rpx;
  color: #4E5969;
  flex: 1;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.action-btns {
  display: flex;
  gap: 24rpx;
}

.action-btn {
  display: flex;
  align-items: center;
  gap: 6rpx;
  font-size: 24rpx;
  padding: 8rpx 16rpx;
  border-radius: 8rpx;
  flex-shrink: 0;

  &.audit {
    color: #3D6DF7;
    background: #E8F0FE;
  }
}

/* ===== 财务终审弹窗（与订单管理页一致） ===== */
.refund-popup { padding: 30rpx 30rpx calc(30rpx + env(safe-area-inset-bottom)); background: #fff; max-height: 75vh; overflow-y: auto; box-sizing: border-box; }
.refund-title { font-size: 32rpx; font-weight: 600; color: #1D2129; margin-bottom: 24rpx; }
.refund-info-card { background: #F5F7FA; border-radius: 12rpx; padding: 20rpx 24rpx; margin-bottom: 24rpx; }
.refund-info-row { display: flex; justify-content: space-between; align-items: center; padding: 10rpx 0;
  .ri-label { font-size: 26rpx; color: #86909C; }
  .ri-value { font-size: 26rpx; color: #1D2129; font-weight: 500; max-width: 60%;
    &.primary { color: #3D6DF7; font-weight: 600; }
    &.reason-text { font-weight: 400; text-align: right; }
  }
  &.reason-row { align-items: flex-start; }
}
.refund-items { background: #FAFBFC; border-radius: 12rpx; padding: 20rpx 24rpx; margin-bottom: 24rpx; }
.ri-items-title { font-size: 24rpx; color: #86909C; margin-bottom: 12rpx; }
.ri-item-row { display: flex; align-items: center; justify-content: space-between; padding: 8rpx 0;
  .ri-item-name { flex: 1; font-size: 26rpx; color: #1D2129; }
  .ri-item-qty { font-size: 24rpx; color: #86909C; margin: 0 16rpx; }
  .ri-item-amt { font-size: 26rpx; color: #FF7D00; font-weight: 500; }
}
.refund-form-item { margin-bottom: 24rpx; }
.refund-form-label { font-size: 26rpx; color: #1D2129; font-weight: 500; margin-bottom: 12rpx;
  text { color: #F53F3F; margin-right: 4rpx; }
}
.refund-amount-row { display: flex; align-items: center; gap: 16rpx; }
.refund-amount-input { flex: 1; height: 72rpx; background: #F5F7FA; border-radius: 8rpx; padding: 0 24rpx; font-size: 28rpx; color: #1D2129; }
.refund-max-btn { flex-shrink: 0; padding: 12rpx 20rpx; background: #E8F0FE; color: #3D6DF7; border-radius: 8rpx; font-size: 24rpx; }
.refund-warn { background: #FFF7E8; color: #FF7D00; font-size: 24rpx; border-radius: 8rpx; padding: 16rpx 20rpx; margin-bottom: 24rpx; }
.refund-actions { display: flex; gap: 20rpx; .u-button { flex: 1; } }
</style>
