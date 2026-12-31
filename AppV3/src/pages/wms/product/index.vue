<template>
  <view class="product-container">
    <view class="search-section">
      <view class="search-box">
        <u-icon name="search" size="16" color="#86909C"></u-icon>
        <input class="search-input" type="text" v-model="queryParams.keyword" placeholder="搜索品名/货品编码" placeholder-class="search-placeholder" confirm-type="search" @input="onSearchInput" @confirm="handleSearch" />
        <view v-if="queryParams.keyword" class="clear-btn" @click="clearKeyword">
          <u-icon name="close-circle-fill" size="14" color="#C9CDD4"></u-icon>
        </view>
        <view class="filter-btn" :class="{ active: hasActiveFilters }" @click="toggleFilter">
          <u-icon name="list" size="12" :color="hasActiveFilters ? '#3D6DF7' : '#4E5969'"></u-icon>
          <text>筛选</text>
        </view>
      </view>
    </view>

    <u-popup :show="showFilter" mode="top" round="16" @close="toggleFilter">
      <view class="popup-content">
        <view class="popup-title">筛选条件</view>
        <view class="form-item">
          <view class="form-label">类别</view>
          <view class="form-options">
            <view v-for="item in categoryOptions" :key="item.value" class="option-tag" :class="{ active: queryParams.category === item.value }" @click="queryParams.category = queryParams.category === item.value ? '' : item.value">{{ item.label }}</view>
          </view>
        </view>
        <view class="form-item">
          <view class="form-label">状态</view>
          <view class="form-options">
            <view v-for="item in statusOptions" :key="item.value" class="option-tag" :class="{ active: queryParams.status === item.value }" @click="queryParams.status = queryParams.status === item.value ? '' : item.value">{{ item.label }}</view>
          </view>
        </view>
        <view class="popup-actions">
          <u-button type="info" plain text="重置" @click="resetFilter"></u-button>
          <u-button type="primary" text="确定" @click="confirmFilter"></u-button>
        </view>
      </view>
    </u-popup>

    <scroll-view scroll-y class="list-scroll" @scrolltolower="loadMore" refresher-enabled :refresher-triggered="refreshing" @refresherrefresh="onPullDownRefresh">
      <view v-if="productList.length > 0" class="card-list">
        <view v-for="item in productList" :key="item.productId" class="product-card" @click="goDetail(item)">
          <view class="card-header">
            <u-icon name="bag-fill" size="15" color="#3D6DF7" style="margin-right: 8rpx; flex-shrink: 0;" />
            <text class="product-name">{{ item.productName || '-' }}</text>
            <view class="status-badge" :class="'status-' + item.status">{{ item.status === '0' ? '正常' : '停用' }}</view>
          </view>
          <view class="card-body">
            <view class="info-row">
              <view class="info-item">
                <text class="info-label">货品编码</text>
                <text class="info-value">{{ item.productCode || '-' }}</text>
              </view>
              <view class="info-item">
                <text class="info-label">类别</text>
                <text class="info-value">{{ categoryLabel(item.category) }}</text>
              </view>
            </view>
            <view class="info-row">
              <view class="info-item">
                <text class="info-label">进货价</text>
                <text class="info-value price">¥{{ formatAmount(item.purchasePrice) }}</text>
              </view>
              <view class="info-item">
                <text class="info-label">出货价</text>
                <text class="info-value price">¥{{ formatAmount(item.salePrice) }}</text>
              </view>
            </view>
          </view>
          <view class="card-actions" v-if="hasActions" @click.stop>
            <view v-if="canEdit" class="action-tag edit" @click.stop="goEdit(item)">编辑</view>
            <view v-if="canDelete" class="action-tag delete" @click.stop="handleDelete(item)">删除</view>
          </view>
        </view>
      </view>
      <u-empty v-else-if="!loading" mode="data" text="暂无货品数据" :marginTop="100"></u-empty>
      <u-loadmore :status="loadStatus" :loading-text="'加载中...'" :loadmore-text="'上拉加载更多'" :nomore-text="'没有更多了'" :marginTop="20" />
    </scroll-view>

    <view v-if="checkPermi('wms:product:add')" class="fab-btn" @click="handleAdd">
      <u-icon name="plus" size="28" color="#fff"></u-icon>
    </view>
  </view>
</template>

<script setup>
import { ref, reactive, onMounted, computed, onUnmounted } from 'vue'
import { onShow } from '@dcloudio/uni-app'
import { listProduct, delProduct } from '@/api/wms/product'
import { getDicts } from '@/api/system/dictData'
import { checkPermi } from '@/utils/permission'

const productList = ref([])
const loading = ref(false)
const refreshing = ref(false)
const loadStatus = ref('loadmore')
const showFilter = ref(false)

let searchTimer = null
onUnmounted(() => { clearTimeout(searchTimer) })

const hasActiveFilters = computed(() => (queryParams.status !== '' && queryParams.status !== undefined) || (queryParams.category !== '' && queryParams.category !== undefined))

const queryParams = reactive({ pageNum: 1, pageSize: 10, keyword: '', status: '', category: '' })

const statusOptions = ref([
  { label: '正常', value: '0' },
  { label: '停用', value: '1' }
])

const categoryOptions = ref([])

async function loadCategoryDict() {
  try {
    const res = await getDicts('biz_product_category')
    const list = res.data || []
    categoryOptions.value = list.map(d => ({ label: d.dictLabel, value: d.dictValue }))
  } catch (e) {
    console.error('加载类别字典失败:', e)
  }
}

/** 类别字典值转中文标签；未匹配到的存量自定义值原样展示兜底 */
function categoryLabel(value) {
  if (value === undefined || value === null || value === '') return '-'
  const item = categoryOptions.value.find(o => String(o.value) === String(value))
  return item ? item.label : String(value)
}

const canEdit = computed(() => checkPermi('wms:product:edit'))
const canDelete = computed(() => checkPermi('wms:product:remove'))
const hasActions = computed(() => canEdit.value || canDelete.value)

function formatAmount(val) {
  const num = parseFloat(val)
  if (isNaN(num)) return '0.00'
  return num.toFixed(2)
}

async function getList(isRefresh = false) {
  if (loading.value) return
  loading.value = true
  if (isRefresh) { queryParams.pageNum = 1; loadStatus.value = 'loadmore' }
  try {
    const params = { pageNum: queryParams.pageNum, pageSize: queryParams.pageSize }
    if (queryParams.status !== '' && queryParams.status !== undefined) params.status = queryParams.status
    if (queryParams.category !== '' && queryParams.category !== undefined) params.category = queryParams.category
    if (queryParams.keyword) { params.productName = queryParams.keyword; params.productCode = queryParams.keyword }
    const response = await listProduct(params)
    const data = response.data || response
    const list = data.rows || data.items || []
    const total = data.total || 0
    productList.value = isRefresh ? list : [...productList.value, ...list]
    loadStatus.value = productList.value.length >= total ? 'nomore' : 'loadmore'
  } catch (e) { console.error('获取货品列表失败:', e); loadStatus.value = 'error' }
  finally { loading.value = false; refreshing.value = false }
}

function loadMore() { if (loading.value || loadStatus.value === 'nomore') return; loadStatus.value = 'loading'; queryParams.pageNum++; getList() }
function onPullDownRefresh() { refreshing.value = true; getList(true) }
function handleSearch() { getList(true) }
function onSearchInput() { if (searchTimer) clearTimeout(searchTimer); searchTimer = setTimeout(() => handleSearch(), 500) }
function clearKeyword() { queryParams.keyword = ''; handleSearch() }
function toggleFilter() { showFilter.value = !showFilter.value }
function resetFilter() { queryParams.status = ''; queryParams.category = '' }
function confirmFilter() { showFilter.value = false; getList(true) }

function goDetail(item) {
  uni.navigateTo({ url: `/pages/wms/product/detail?id=${item.productId}` })
}

function goEdit(item) {
  uni.navigateTo({ url: `/pages/wms/product/form?mode=edit&id=${item.productId}` })
}

function handleAdd() {
  uni.navigateTo({ url: '/pages/wms/product/form?mode=add' })
}

function handleDelete(item) {
  uni.showModal({ title: '提示', content: '确认删除该货品？删除后不可恢复。', success: async (res) => {
    if (res.confirm) {
      try {
        await delProduct(item.productId)
        uni.showToast({ title: '删除成功', icon: 'success' })
        getList(true)
      } catch (e) { console.error('删除失败:', e) }
    }
  }})
}

onMounted(() => { loadCategoryDict(); getList(true) })

const isFirstShow = ref(true)
onShow(() => {
  // 首次进入页面 onShow 会紧随 onMounted 触发，此时列表已由 onMounted 加载，跳过避免重复请求；
  // 后续从编辑页返回时刷新列表
  if (isFirstShow.value) {
    isFirstShow.value = false
    return
  }
  getList(true)
})
</script>

<style lang="scss" scoped>
page { background-color: #F5F7FA; height: 100%; overflow: hidden; }
.product-container { display: flex; flex-direction: column; height: 100%; overflow: hidden; padding: 0 24rpx;
  :deep(.u-popup) { flex: none !important; }
}

.search-section { flex-shrink: 0; padding: 20rpx 0; }
.search-box { display: flex; align-items: center; background: #fff; border-radius: 36rpx; padding: 0 8rpx 0 28rpx; height: 72rpx; gap: 12rpx; box-sizing: border-box; box-shadow: 0 2rpx 8rpx rgba(0,0,0,0.04); }
.search-input { flex: 1; font-size: 28rpx; color: #1D2129; height: 72rpx; min-width: 0; }
.search-placeholder { color: #86909C; font-size: 28rpx; }
.clear-btn { flex-shrink: 0; padding: 8rpx; display: flex; align-items: center; }
.filter-btn { flex-shrink: 0; display: flex; align-items: center; justify-content: center; gap: 6rpx; height: 56rpx; padding: 0 22rpx; background: #F5F7FA; border-radius: 28rpx; transition: all 0.2s;
  text { font-size: 26rpx; color: #4E5969; font-weight: 500; white-space: nowrap; }
  &.active { background: #e8f0fe;
    text { color: #3D6DF7; }
  }
}

.popup-content { padding: 30rpx; background: #fff; }
.popup-title { font-size: 32rpx; font-weight: 600; color: #1D2129; margin-bottom: 30rpx; }
.form-item { margin-bottom: 30rpx; }
.form-label { font-size: 28rpx; color: #1D2129; font-weight: 500; margin-bottom: 16rpx; }
.form-options { display: flex; flex-wrap: wrap; gap: 16rpx; }
.option-tag { padding: 14rpx 28rpx; background: #F5F7FA; border-radius: 8rpx; font-size: 26rpx; color: #4E5969; border: 2rpx solid transparent; transition: all 0.2s;
  &.active { background: #e8f0fe; color: #3D6DF7; border-color: #3D6DF7; }
}
.popup-actions { display: flex; gap: 20rpx; margin-top: 40rpx; padding-top: 30rpx; border-top: 1rpx solid #E5E6EB; .u-button { flex: 1; } }

.list-scroll { flex: 1; overflow: hidden; padding: 12rpx 0; }
.card-list { display: flex; flex-direction: column; gap: 16rpx; }

.product-card { background: #fff; border-radius: 16rpx; padding: 28rpx 32rpx; transition: all 0.15s;
  &:active { transform: scale(0.985); background: #FAFBFC; }
}
.card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20rpx; }
.product-name { font-size: 30rpx; font-weight: 600; color: #1D2129; flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-right: 16rpx; }
.status-badge { padding: 4rpx 16rpx; border-radius: 20rpx; font-size: 22rpx; font-weight: 500; flex-shrink: 0;
  &.status-0 { background: #e8f0fe; color: #3D6DF7; }
  &.status-1 { background: #F2F3F5; color: #86909C; }
}

.card-body { display: flex; flex-direction: column; gap: 12rpx; }
.info-row { display: flex; gap: 32rpx; }
.info-item { display: flex; align-items: center; gap: 8rpx; flex: 1; min-width: 0; }
.info-label { font-size: 24rpx; color: #86909C; flex-shrink: 0; }
.info-value { font-size: 26rpx; color: #1D2129; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
  &.price { color: #FF6B35; font-weight: 600; }
}

.card-actions { display: flex; flex-wrap: wrap; gap: 12rpx; margin-top: 16rpx; padding-top: 16rpx; border-top: 1rpx solid #F2F3F5; }
.action-tag { padding: 8rpx 20rpx; border-radius: 20rpx; font-size: 22rpx; font-weight: 500;
  &.edit { background: #FFF7E8; color: #FF7D00; }
  &.delete { background: #FFECE8; color: #F53F3F; }
}

.fab-btn { position: fixed; right: 40rpx; bottom: 80rpx; width: 100rpx; height: 100rpx; border-radius: 50%; background: #3D6DF7; display: flex; align-items: center; justify-content: center; box-shadow: 0 8rpx 24rpx rgba(61,109,247,0.35); z-index: 100;
  &:active { transform: scale(0.92); }
}
</style>
