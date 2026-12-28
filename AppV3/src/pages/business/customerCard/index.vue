<template>
  <view class="page">
    <!-- 搜索栏 -->
    <view class="search-bar">
      <input class="search-input" v-model="queryParams.keyword" placeholder="客户/套餐编号/品项" placeholder-class="field-placeholder" confirm-type="search" @confirm="handleSearch" />
      <text class="search-btn" @click="handleSearch">搜索</text>
    </view>

    <!-- 筛选栏 -->
    <view class="filter-bar">
      <view class="filter-item" :class="{ active: !!queryParams.enterpriseId }" @click="openEnterprisePicker">
        <text>{{ selectedEnterpriseName || '全部企业' }}</text>
        <text class="filter-arrow">▾</text>
      </view>
      <view class="filter-item" :class="{ active: queryParams.remaining === '1' }" @click="setRemaining('1')">有卡余</view>
      <view class="filter-item" :class="{ active: queryParams.remaining === '0' }" @click="setRemaining('0')">已用完</view>
      <view v-if="hasFilter" class="filter-item filter-clear" @click="resetFilter">重置</view>
    </view>

    <!-- 列表 -->
    <view v-if="list.length === 0 && !loading" class="empty-tip">暂无客户卡数据</view>
    <view v-for="item in list" :key="item.packageItemId" class="card-item">
      <view class="card-header">
        <text class="card-title">{{ item.customerName || '-' }}</text>
        <text class="status-badge" :class="statusClass(item.status)">{{ statusText(item.status) }}</text>
      </view>
      <view class="card-line">{{ item.enterpriseName || '-' }} · {{ item.storeName || '-' }}</view>
      <view class="card-line">套餐：{{ item.packageName || '-' }}（{{ item.packageNo || '-' }}）</view>
      <view class="card-line">
        卡项：{{ item.cardItemName || item.productName || '-' }}
        <text v-if="String(item.serviceType) === '1'" class="type-tag tag-warning">门店操作</text>
        <text v-else-if="String(item.serviceType) === '2'" class="type-tag tag-primary">驻店操作</text>
      </view>
      <view class="card-line">品项：{{ item.productName || '-' }} · 单次价 {{ money(item.unitPrice) }}</view>
      <view class="stat-row">
        <view class="stat-col"><text class="stat-num">{{ item.totalQuantity ?? 0 }}</text><text class="stat-label">总次数</text></view>
        <view class="stat-col"><text class="stat-num">{{ item.usedQuantity ?? 0 }}</text><text class="stat-label">已用</text></view>
        <view class="stat-col"><text class="stat-num" :class="Number(item.remainingQuantity) > 0 ? 'num-good' : 'num-zero'">{{ item.remainingQuantity ?? 0 }}</text><text class="stat-label">剩余次数</text></view>
      </view>
      <view class="card-line">已耗金额 {{ money(item.paidAmount) }} · 欠款 {{ money(item.owedAmount) }} · 套餐实付 {{ money(item.packagePaidAmount) }}</view>
      <view class="card-foot">到期：{{ item.expireDate || '-' }} · 购买：{{ formatDate(item.createTime) }}</view>
    </view>

    <view v-if="loading" class="loading-tip">加载中...</view>
    <view v-if="finished && list.length > 0" class="loading-tip">没有更多了</view>

    <!-- 企业选择弹层 -->
    <u-popup :show="showEnterprisePopup" mode="bottom" round="16" closeable @close="showEnterprisePopup = false">
      <view class="picker-popup">
        <view class="picker-title">选择企业</view>
        <input class="picker-search-input" v-model="enterpriseSearchKeyword" placeholder="搜索企业名称" placeholder-class="field-placeholder" confirm-type="search" @input="onEnterpriseSearchInput" @confirm="searchEnterpriseForFilter" />
        <scroll-view scroll-y class="picker-list">
          <view class="picker-item" :class="{ active: !queryParams.enterpriseId }" @click="onFilterEnterpriseSelect(null)">
            <text class="picker-item-text">全部企业</text>
          </view>
          <view v-for="item in enterpriseSearchResults" :key="item.enterpriseId" class="picker-item" :class="{ active: queryParams.enterpriseId === item.enterpriseId }" @click="onFilterEnterpriseSelect(item)">
            <text class="picker-item-text">{{ item.enterpriseName }}</text>
          </view>
        </scroll-view>
      </view>
    </u-popup>
  </view>
</template>

<script setup>
import { ref, computed } from 'vue'
import { onLoad, onPullDownRefresh, onReachBottom } from '@dcloudio/uni-app'
import { listCustomerCard } from '@/api/business/customerCard'
import { listEnterprise } from '@/api/business/enterprise'

const list = ref([])
const loading = ref(false)
const finished = ref(false)
const total = ref(0)
const queryParams = ref({ pageNum: 1, pageSize: 20, keyword: '', enterpriseId: null, remaining: '' })

const showEnterprisePopup = ref(false)
const enterpriseSearchKeyword = ref('')
const enterpriseSearchResults = ref([])
const selectedEnterpriseName = ref('')
let enterpriseSearchTimer = null

const hasFilter = computed(() => !!queryParams.value.enterpriseId || !!queryParams.value.remaining)

async function getList(reset = false) {
  if (loading.value) return
  if (reset) {
    queryParams.value.pageNum = 1
    finished.value = false
    list.value = []
  }
  loading.value = true
  try {
    const res = await listCustomerCard(queryParams.value)
    const rows = res.rows || []
    list.value = reset ? rows : [...list.value, ...rows]
    total.value = res.total || 0
    if (list.value.length >= total.value) finished.value = true
  } finally {
    loading.value = false
  }
}

function handleSearch() {
  getList(true)
}

function setRemaining(val) {
  queryParams.value.remaining = queryParams.value.remaining === val ? '' : val
  getList(true)
}

function resetFilter() {
  queryParams.value.enterpriseId = null
  queryParams.value.remaining = ''
  selectedEnterpriseName.value = ''
  getList(true)
}

function openEnterprisePicker() {
  showEnterprisePopup.value = true
  searchEnterpriseForFilter()
}

function onEnterpriseSearchInput() {
  clearTimeout(enterpriseSearchTimer)
  enterpriseSearchTimer = setTimeout(() => searchEnterpriseForFilter(), 300)
}

async function searchEnterpriseForFilter() {
  const res = await listEnterprise({ pageNum: 1, pageSize: 50, enterpriseName: enterpriseSearchKeyword.value || undefined, status: '0' })
  enterpriseSearchResults.value = res.rows || []
}

function onFilterEnterpriseSelect(item) {
  if (!item) {
    queryParams.value.enterpriseId = null
    selectedEnterpriseName.value = ''
  } else {
    queryParams.value.enterpriseId = item.enterpriseId
    selectedEnterpriseName.value = item.enterpriseName
  }
  showEnterprisePopup.value = false
  getList(true)
}

function money(v) {
  const n = Number(v)
  return isNaN(n) ? '0.00' : n.toFixed(2)
}

function formatDate(v) {
  return v ? String(v).slice(0, 10) : '-'
}

function statusText(s) {
  return { 0: '未使用', 1: '使用中', 2: '已用完' }[String(s)] || '-'
}

function statusClass(s) {
  return { 0: 'badge-info', 1: 'badge-success', 2: 'badge-danger' }[String(s)] || 'badge-info'
}

onLoad(() => {
  getList(true)
})

onPullDownRefresh(async () => {
  await getList(true)
  uni.stopPullDownRefresh()
})

onReachBottom(() => {
  if (!finished.value) {
    queryParams.value.pageNum += 1
    getList()
  }
})
</script>

<style lang="scss" scoped>
.page {
  min-height: 100vh;
  background: #f5f6fa;
  padding: 24rpx;
}

.search-bar {
  display: flex;
  align-items: center;
  gap: 16rpx;
  margin-bottom: 20rpx;

  .search-input {
    flex: 1;
    height: 72rpx;
    background: #fff;
    border-radius: 12rpx;
    padding: 0 24rpx;
    font-size: 26rpx;
  }

  .search-btn {
    color: #3d6df7;
    font-size: 28rpx;
    font-weight: 600;
  }
}

.filter-bar {
  display: flex;
  gap: 16rpx;
  margin-bottom: 20rpx;
  flex-wrap: wrap;

  .filter-item {
    display: flex;
    align-items: center;
    gap: 8rpx;
    background: #fff;
    border-radius: 28rpx;
    padding: 12rpx 28rpx;
    font-size: 26rpx;
    color: #333;

    &.active {
      background: #eaf1ff;
      color: #3d6df7;
      font-weight: 600;
    }
  }

  .filter-arrow {
    font-size: 20rpx;
  }

  .filter-clear {
    color: #999;
  }
}

.card-item {
  background: #fff;
  border-radius: 16rpx;
  padding: 24rpx;
  margin-bottom: 20rpx;
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;

  .card-title {
    font-size: 32rpx;
    font-weight: 700;
    color: #222;
  }
}

.status-badge {
  font-size: 22rpx;
  padding: 4rpx 16rpx;
  border-radius: 20rpx;
}

.badge-success {
  background: #e6f7ef;
  color: #10b981;
}

.badge-info {
  background: #eef0f3;
  color: #8a94a6;
}

.badge-danger {
  background: #fdecec;
  color: #f56c6c;
}

.card-line {
  margin-top: 12rpx;
  font-size: 26rpx;
  color: #666;
}

.type-tag {
  display: inline-block;
  font-size: 20rpx;
  padding: 2rpx 12rpx;
  border-radius: 8rpx;
  margin-left: 12rpx;
}

.tag-warning {
  background: #fff3e0;
  color: #ff6b35;
}

.tag-primary {
  background: #eaf1ff;
  color: #3d6df7;
}

.stat-row {
  display: flex;
  margin-top: 16rpx;
  background: #f8faff;
  border-radius: 12rpx;
  padding: 16rpx 0;
}

.stat-col {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;

  .stat-num {
    font-size: 32rpx;
    font-weight: 700;
    color: #222;
  }

  .num-good {
    color: #10b981;
  }

  .num-zero {
    color: #c0c4cc;
  }

  .stat-label {
    font-size: 22rpx;
    color: #999;
    margin-top: 4rpx;
  }
}

.card-foot {
  margin-top: 14rpx;
  font-size: 22rpx;
  color: #999;
}

.empty-tip,
.loading-tip {
  text-align: center;
  color: #999;
  font-size: 26rpx;
  padding: 40rpx 0;
}

.picker-popup {
  padding: 32rpx;

  .picker-title {
    font-size: 30rpx;
    font-weight: 700;
    text-align: center;
    margin-bottom: 24rpx;
  }

  .picker-search-input {
    height: 72rpx;
    background: #f5f6fa;
    border-radius: 12rpx;
    padding: 0 24rpx;
    font-size: 26rpx;
    margin-bottom: 16rpx;
  }

  .picker-list {
    max-height: 60vh;
  }

  .picker-item {
    padding: 24rpx 12rpx;
    border-bottom: 1rpx solid #f0f0f0;

    &.active .picker-item-text {
      color: #3d6df7;
      font-weight: 600;
    }
  }
}
</style>
