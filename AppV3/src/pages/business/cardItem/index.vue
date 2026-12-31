<template>
  <view class="card-item-container">
    <view class="search-section">
      <view class="search-box">
        <u-icon name="search" size="16" color="#86909C"></u-icon>
        <input
          class="search-input"
          type="text"
          v-model="queryParams.keyword"
          placeholder="搜索卡项名称/编码"
          placeholder-class="search-placeholder"
          confirm-type="search"
          @input="onSearchInput"
          @confirm="handleSearch"
        />
        <view v-if="queryParams.keyword" class="clear-btn" @click="clearKeyword">
          <u-icon name="close-circle-fill" size="14" color="#C9CDD4"></u-icon>
        </view>
        <view class="filter-btn" @click="toggleFilter">
          <text>筛选</text>
          <u-icon name="arrow-down" size="12" :class="{ 'icon-rotate': showFilter }"></u-icon>
        </view>
      </view>
    </view>

    <view v-if="hasActiveFilters" class="active-filters">
      <scroll-view scroll-x class="filter-scroll">
        <view class="filter-tags">
          <view
            v-if="queryParams.category"
            class="filter-tag active"
            @click="clearFilter('category')"
          >
            <text>{{ getCategoryName(queryParams.category) }}</text>
            <u-icon name="close" size="12"></u-icon>
          </view>
          <view
            v-if="queryParams.status !== '' && queryParams.status !== undefined"
            class="filter-tag active"
            @click="clearFilter('status')"
          >
            <text>{{ queryParams.status === '0' ? '正常' : '停用' }}</text>
            <u-icon name="close" size="12"></u-icon>
          </view>
        </view>
      </scroll-view>
    </view>

    <u-popup :show="showFilter" mode="top" round="16" @close="toggleFilter">
      <view class="popup-content">
        <view class="popup-title">筛选条件</view>
        <view class="form-item">
          <view class="form-label">卡项分类</view>
          <view class="form-options">
            <view
              v-for="item in categoryOptions"
              :key="item.value"
              class="option-tag"
              :class="{ active: queryParams.category === item.value }"
              @click="queryParams.category = queryParams.category === item.value ? '' : item.value"
            >
              {{ item.label }}
            </view>
          </view>
        </view>
        <view class="form-item">
          <view class="form-label">状态</view>
          <view class="form-options">
            <view
              class="option-tag"
              :class="{ active: queryParams.status === '0' }"
              @click="queryParams.status = queryParams.status === '0' ? '' : '0'"
            >正常</view>
            <view
              class="option-tag"
              :class="{ active: queryParams.status === '1' }"
              @click="queryParams.status = queryParams.status === '1' ? '' : '1'"
            >停用</view>
          </view>
        </view>
        <view class="popup-actions">
          <u-button type="info" plain text="重置" @click="resetFilter"></u-button>
          <u-button type="primary" text="确定" @click="confirmFilter"></u-button>
        </view>
      </view>
    </u-popup>

    <scroll-view
      scroll-y
      class="list-scroll"
      @scrolltolower="loadMore"
      refresher-enabled
      :refresher-triggered="refreshing"
      @refresherrefresh="onPullDownRefresh"
    >
      <view v-if="cardItemList.length > 0" class="card-list">
        <view
          v-for="(item, index) in cardItemList"
          :key="item.cardItemId"
          class="card-item-card"
        >
          <view class="card-header">
            <view class="card-item-name">
              <u-icon name="tags" size="15" color="#3D6DF7" style="margin-right: 8rpx; flex-shrink: 0;"></u-icon>
              <text class="name-text">{{ item.cardItemName }}</text>
              <text class="service-tag" :class="item.serviceType === '2' ? 'service-out' : 'service-store'">{{ item.serviceType === '2' ? '驻店操作' : '门店操作' }}</text>
            </view>
            <view class="status-tag" :class="item.status === '0' ? 'status-normal' : 'status-stop'">
              {{ item.status === '0' ? '正常' : '停用' }}
            </view>
          </view>

          <view class="card-body">
            <view class="info-row">
              <view class="info-item">
                <text class="label">编码</text>
                <text class="value">{{ item.cardItemCode || '-' }}</text>
              </view>
              <view class="info-item">
                <text class="label">分类</text>
                <text class="value category-text">{{ getCategoryName(item.category) }}</text>
              </view>
            </view>
            <view class="info-row">
              <view class="info-item">
                <text class="label">默认数量</text>
                <text class="value">{{ item.defaultQuantity ?? '-' }}</text>
              </view>
              <view class="info-item">
                <text class="label">建议价格</text>
                <text class="value highlight">{{ item.suggestedPrice ? '¥' + item.suggestedPrice : '-' }}</text>
              </view>
            </view>
            <view class="info-row">
              <view class="info-item">
                <text class="label">默认单价</text>
                <text class="value highlight">{{ item.defaultUnitPrice ? '¥' + item.defaultUnitPrice : '-' }}</text>
              </view>
              <view class="info-item">
                <text class="label">状态</text>
                <view v-if="checkPermi('business:cardItem:edit')" class="switch-wrap" @click.stop="toggleStatus(item)">
                  <u-switch
                    :modelValue="item.status === '0'"
                    size="20"
                    activeColor="#3D6DF7"
                    inactiveColor="#E5E6EB"
                  ></u-switch>
                </view>
                <text v-else class="value">{{ item.status === '0' ? '正常' : '停用' }}</text>
              </view>
            </view>
          </view>

          <view class="card-footer">
            <view class="time-text">{{ formatTime(item.createTime) }}</view>
            <view class="action-btns">
              <view v-if="checkPermi('business:cardItem:edit')" class="action-btn edit" @click.stop="goEdit(item)">
                <u-icon name="edit-pen" size="14"></u-icon>
                <text>编辑</text>
              </view>
              <view v-if="checkPermi('business:cardItem:remove')" class="action-btn delete" @click.stop="handleDelete(item)">
                <u-icon name="trash" size="14"></u-icon>
                <text>删除</text>
              </view>
            </view>
          </view>
        </view>
      </view>

      <u-empty
        v-else-if="!loading"
        mode="data"
        text="暂无卡项数据"
        :marginTop="100"
      ></u-empty>

      <u-loadmore
        :status="loadStatus"
        :loading-text="'加载中...'"
        :loadmore-text="'上拉加载更多'"
        :nomore-text="'没有更多了'"
        :marginTop="20"
      />
    </scroll-view>

    <view v-if="checkPermi('business:cardItem:add')" class="fab-btn" @click="goAdd">
      <u-icon name="plus" size="24" color="#fff"></u-icon>
    </view>
  </view>
</template>

<script setup>
/**
 * @description 卡项列表页 - 卡项管理入口
 * @description 展示卡项列表，支持关键词搜索（卡项名称/编码）、按分类/状态筛选、
 * 分页加载、下拉刷新、状态切换、跳转新增/编辑、删除卡项
 */
import { ref, reactive, onMounted, computed, onUnmounted } from 'vue'
import { onShow } from '@dcloudio/uni-app'
import { listCardItem, delCardItem, updateCardItem } from '@/api/business/cardItem'
import { getDicts } from '@/api/system/dictData'
import { checkPermi } from '@/utils/permission'

const cardItemList = ref([])
const loading = ref(false)
const refreshing = ref(false)
const loadStatus = ref('loadmore')
const showFilter = ref(false)

/** 搜索防抖定时器 */
let searchTimer = null
onUnmounted(() => { clearTimeout(searchTimer) })

/** 是否有激活的筛选条件 */
const hasActiveFilters = computed(() => {
  return queryParams.category ||
         (queryParams.status !== '' && queryParams.status !== undefined)
})

const queryParams = reactive({
  pageNum: 1,
  pageSize: 10,
  keyword: '',
  cardItemName: '',
  cardItemCode: '',
  category: '',
  status: ''
})

const categoryOptions = ref([])

/** 卡项分类编码映射为中文名称 */
function getCategoryName(value) {
  const item = categoryOptions.value.find(c => c.value === value)
  return item ? item.label : '-'
}

function formatTime(time) {
  if (!time) return ''
  return time.substring(0, 10)
}

/** 加载卡项列表，支持分页和关键词搜索（搜索时同时匹配卡项名称/编码），isRefresh为true时重置到第一页 */
async function getList(isRefresh = false) {
  if (loading.value) return

  loading.value = true
  if (isRefresh) {
    queryParams.pageNum = 1
    loadStatus.value = 'loadmore'
  }

  try {
    const params = { ...queryParams }
    // 保留 keyword 字段，由后端 BizCardItemService::selectCardItemList 对 cardItemName/cardItemCode 做 OR 匹配

    const response = await listCardItem(params)
    const data = response.data || response
    const list = data.rows || []
    const total = data.total || 0

    if (isRefresh) {
      cardItemList.value = list
    } else {
      cardItemList.value = [...cardItemList.value, ...list]
    }

    if (cardItemList.value.length >= total) {
      loadStatus.value = 'nomore'
    } else {
      loadStatus.value = 'loadmore'
    }
  } catch (e) {
    console.error('获取卡项列表失败:', e)
    loadStatus.value = 'error'
  } finally {
    loading.value = false
    refreshing.value = false
  }
}

/** 加载更多，翻页并请求下一页数据 */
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

function handleSearch() {
  getList(true)
}

/** 搜索输入防抖处理，500ms后触发搜索 */
function onSearchInput() {
  if (searchTimer) clearTimeout(searchTimer)
  searchTimer = setTimeout(() => {
    handleSearch()
  }, 500)
}

function clearKeyword() {
  queryParams.keyword = ''
  handleSearch()
}

function toggleFilter() {
  showFilter.value = !showFilter.value
}

function resetFilter() {
  queryParams.category = ''
  queryParams.status = ''
}

function confirmFilter() {
  showFilter.value = false
  getList(true)
}

function clearFilter(field) {
  queryParams[field] = ''
  getList(true)
}

/** 切换卡项状态，调用更新接口 */
async function toggleStatus(item) {
  const newStatus = item.status === '0' ? '1' : '0'
  try {
    await updateCardItem({ cardItemId: item.cardItemId, status: newStatus })
    item.status = newStatus
    uni.showToast({ title: newStatus === '0' ? '已启用' : '已停用', icon: 'success' })
  } catch (e) {
    console.error('状态切换失败:', e)
  }
}

/** 跳转卡项编辑页 */
function goEdit(item) {
  uni.navigateTo({
    url: `/pages/business/cardItem/form?id=${item.cardItemId}&mode=edit`
  })
}

/** 跳转新增卡项页 */
function goAdd() {
  uni.navigateTo({
    url: '/pages/business/cardItem/form?mode=add'
  })
}

/** 删除卡项，弹出确认框后调用删除接口，成功后刷新列表 */
function handleDelete(item) {
  uni.showModal({
    title: '提示',
    content: `是否确认删除"${item.cardItemName}"?`,
    success: async (res) => {
      if (res.confirm) {
        try {
          await delCardItem(item.cardItemId)
          uni.showToast({ title: '删除成功', icon: 'success' })
          getList(true)
        } catch (e) {
          console.error('删除失败:', e)
        }
      }
    }
  })
}

onMounted(() => {
  getDicts('biz_card_item_category').then(res => {
    categoryOptions.value = (res.data || []).map(d => ({ label: d.dictLabel, value: d.dictValue }))
  })
  getList(true)
})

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
page {
  background-color: #F5F7FA;
  height: 100%;
  overflow: hidden;
}

.card-item-container {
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

.search-icon {
  flex-shrink: 0;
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

  .icon-rotate {
    transform: rotate(180deg);
    transition: transform 0.3s ease;
  }
}

.active-filters {
  flex-shrink: 0;
  padding: 12rpx 24rpx 16rpx;
  margin-left: -24rpx;
  margin-right: -24rpx;
  background: linear-gradient(180deg, #4A7AEF 0%, #F5F7FA 100%);
}

.filter-scroll {
  white-space: nowrap;
}

.filter-tags {
  display: inline-flex;
  gap: 16rpx;
  padding: 16rpx 0;
}

.filter-tag {
  display: inline-flex;
  align-items: center;
  gap: 8rpx;
  padding: 10rpx 20rpx;
  background: rgba(255, 255, 255, 0.2);
  border-radius: 28rpx;
  font-size: 24rpx;
  color: #fff;

  &.active {
    background: #fff;
    color: #3D6DF7;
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

.card-item-card {
  background: #fff;
  border-radius: 16rpx;
  padding: 28rpx;
  box-shadow: 0 2rpx 12rpx rgba(0, 0, 0, 0.04);

  &:active {
    transform: scale(0.98);
    opacity: 0.9;
  }
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20rpx;
}

.card-item-name {
  display: flex;
  align-items: center;
  gap: 12rpx;

  .name-text {
    font-size: 30rpx;
    font-weight: 600;
    color: #1D2129;
  }
}

.status-tag {
  padding: 6rpx 16rpx;
  border-radius: 6rpx;
  font-size: 22rpx;
  font-weight: 500;

  &.status-normal {
    background: #E8FFEA;
    color: #00B42A;
  }

  &.status-stop {
    background: #FFF1F0;
    color: #F53F3F;
  }
}

.service-tag {
  padding: 4rpx 12rpx;
  border-radius: 6rpx;
  font-size: 20rpx;
  margin-left: 8rpx;

  &.service-store {
    background: #E8F3FF;
    color: #3D6DF7;
  }

  &.service-out {
    background: #FFF7E8;
    color: #FF7D00;
  }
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

  &.full {
    flex: none;
    width: 100%;
  }

  .label {
    font-size: 24rpx;
    color: #86909C;
    min-width: 60rpx;
  }

  .value {
    font-size: 26rpx;
    color: #1D2129;

    &.category-text {
      color: #3D6DF7;
    }

    &.highlight {
      color: #FF6B35;
      font-weight: 500;
    }
  }
}

.switch-wrap {
  flex-shrink: 0;
}

.card-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-top: 20rpx;
  padding-top: 16rpx;
}

.time-text {
  font-size: 22rpx;
  color: #C9CDD4;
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

  &.edit {
    color: #3D6DF7;
    background: #E8F0FE;
  }

  &.delete {
    color: #F53F3F;
    background: #FFF1F0;
  }
}

.fab-btn {
  position: fixed;
  right: 32rpx;
  bottom: 120rpx;
  width: 100rpx;
  height: 100rpx;
  border-radius: 50%;
  background: linear-gradient(135deg, #3D6DF7, #5B8DEF);
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 8rpx 24rpx rgba(61, 109, 247, 0.4);

  &:active {
    transform: scale(0.95);
    opacity: 0.9;
  }
}
</style>
