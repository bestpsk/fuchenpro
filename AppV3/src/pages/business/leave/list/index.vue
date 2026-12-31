<template>
  <view class="leave-container">
    <view class="search-section">
      <view class="search-box">
        <u-icon name="search" size="16" color="#86909C"></u-icon>
        <input
          class="search-input"
          type="text"
          v-model="queryParams.keyword"
          placeholder="搜索单号/姓名/休假类型"
          placeholder-class="search-placeholder"
          confirm-type="search"
          @input="onSearchInput"
          @confirm="handleSearch"
        />
        <view v-if="queryParams.keyword" class="clear-btn" @click="clearKeyword">
          <u-icon name="close-circle-fill" size="14" color="#C9CDD4"></u-icon>
        </view>
      </view>
    </view>

    <view class="tabs-wrapper">
      <u-tabs :list="tabList" :current="currentTab" @click="onTabChange" :activeStyle="{ color: '#3D6DF7', fontWeight: 'bold' }" :lineColor="'#3D6DF7'" :scrollable="false"></u-tabs>
    </view>

    <scroll-view
      scroll-y
      class="list-scroll"
      @scrolltolower="loadMore"
      refresher-enabled
      :refresher-triggered="refreshing"
      @refresherrefresh="onPullDownRefresh"
    >
      <view v-if="leaveList.length > 0" class="card-list">
        <view
          v-for="item in leaveList"
          :key="item.leaveId"
          class="leave-card"
          @click="goDetail(item)"
        >
          <view class="card-header">
            <view class="no-wrap">
              <u-icon name="clock" size="15" color="#3D6DF7" style="margin-right: 8rpx; flex-shrink: 0;"></u-icon>
              <text class="no-text">{{ item.leaveNo || '-' }}</text>
            </view>
            <view class="status-tag" :class="getStatusClass(item.status)">{{ getStatusName(item.status) }}</view>
          </view>

          <view class="card-body">
            <view class="info-row" v-if="showApplicant(item)">
              <view class="info-item">
                <u-icon name="account" size="14" color="#86909C"></u-icon>
                <text class="info-text applicant-text">{{ item.userName || item.nickName }}</text>
              </view>
            </view>
            <view class="type-row">
              <view class="type-tag">{{ item.typeName || '未分类' }}</view>
              <view class="days-tag">{{ item.leaveDays || 0 }} 天</view>
            </view>
            <view class="info-row">
              <view class="info-item">
                <u-icon name="calendar" size="14" color="#86909C"></u-icon>
                <text class="info-text">{{ item.startDate }} {{ getSegmentShort(item.startTimeType) }} 至 {{ item.endDate }} {{ getSegmentShort(item.endTimeType) }}</text>
              </view>
            </view>
            <view class="info-row" v-if="item.reason">
              <view class="info-item">
                <text class="reason-text">{{ item.reason }}</text>
              </view>
            </view>
          </view>

          <view class="card-footer">
            <view class="time-text">{{ formatTime(item.createTime) }}</view>
            <view class="action-btns" v-if="hasRowAction(item)">
              <view v-if="canApprove(item)" class="action-btn approve" @click.stop="handleApprove(item)">
                <u-icon name="checkmark-circle" size="14"></u-icon>
                <text>通过</text>
              </view>
              <view v-if="canApprove(item)" class="action-btn reject" @click.stop="openRejectPopup(item)">
                <u-icon name="close-circle" size="14"></u-icon>
                <text>驳回</text>
              </view>
              <view v-if="canCancel(item)" class="action-btn cancel" @click.stop="handleCancel(item)">
                <u-icon name="reload" size="14"></u-icon>
                <text>撤销</text>
              </view>
              <view v-if="hasRemovePermi" class="action-btn delete" @click.stop="handleDelete(item)">
                <u-icon name="trash" size="14"></u-icon>
                <text>删除</text>
              </view>
            </view>
            <view class="action-arrow" v-else>
              <u-icon name="arrow-right" size="14" color="#C9CDD4"></u-icon>
            </view>
          </view>
        </view>
      </view>

      <u-empty
        v-else-if="!loading"
        mode="data"
        text="暂无请假记录"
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

    <view class="fab-btn" @click="goApply">
      <u-icon name="plus" size="24" color="#fff"></u-icon>
    </view>

    <!-- 驳回弹窗 -->
    <u-popup :show="showRejectPopup" mode="bottom" round="16" @close="closeRejectPopup">
      <view class="reject-popup">
        <view class="popup-header">
          <text class="popup-title">驳回原因</text>
          <view class="popup-close" @click="closeRejectPopup">
            <u-icon name="close" size="20" color="#86909C"></u-icon>
          </view>
        </view>
        <view class="popup-body">
          <view class="form-label">审核备注</view>
          <textarea
            class="reject-textarea"
            v-model="rejectForm.approveRemark"
            placeholder="请输入驳回原因"
            placeholder-class="field-placeholder"
            :maxlength="500"
            auto-height
          ></textarea>
        </view>
        <view class="popup-actions">
          <u-button type="info" plain text="取消" @click="closeRejectPopup"></u-button>
          <u-button type="error" text="确认驳回" :loading="rejecting" @click="confirmReject" :color="'#F53F3F'"></u-button>
        </view>
      </view>
    </u-popup>
  </view>
</template>

<script setup>
/**
 * @description 请假列表页 - 查询请假记录（本人/他人，按数据权限）
 * @description 支持状态页签、关键词搜索、分页加载、下拉刷新，点击卡片跳转详情页；
 * 参考 web 端请假管理操作列：待审核可通过/驳回，本人可撤销，有删除权限可删除，
 * 右下角悬浮按钮跳转申请页
 */
import { ref, reactive, computed, onMounted, onUnmounted } from 'vue'
import { onShow } from '@dcloudio/uni-app'
import { listLeave, approveLeave, rejectLeave, cancelLeave, delLeave } from '@/api/business/leave'
import { useUserStore } from '@/store/modules/user'
import { checkPermi } from '@/utils/permission'

const userStore = useUserStore()

const leaveList = ref([])
const loading = ref(false)
const refreshing = ref(false)
const loadStatus = ref('loadmore')

/** 搜索防抖定时器 */
let searchTimer = null
onUnmounted(() => { clearTimeout(searchTimer) })

const queryParams = reactive({
  pageNum: 1,
  pageSize: 10,
  keyword: '',
  status: ''
})

/** 状态页签（与 web 端请假管理页签一致） */
const tabList = [
  { name: '全部' },
  { name: '待审核' },
  { name: '已通过' },
  { name: '已拒绝' },
  { name: '已撤销' }
]
const tabStatusList = ['', '0', '1', '2', '3']
const currentTab = ref(0)

function onTabChange(e) {
  currentTab.value = e.index
  queryParams.status = tabStatusList[e.index]
  getList(true)
}

/** 驳回弹窗状态 */
const showRejectPopup = ref(false)
const rejecting = ref(false)
const rejectForm = reactive({ leaveId: null, approveRemark: '' })

const statusMap = {
  '0': { name: '待审核', class: 'status-info' },
  '1': { name: '已通过', class: 'status-success' },
  '2': { name: '已拒绝', class: 'status-danger' },
  '3': { name: '已撤销', class: 'status-warning' }
}

const segmentMap = { '0': '全天', '1': '上午', '2': '下午' }

function getStatusName(value) {
  return statusMap[String(value)] ? statusMap[String(value)].name : '-'
}

function getStatusClass(value) {
  return statusMap[String(value)] ? statusMap[String(value)].class : ''
}

function getSegmentShort(value) {
  const v = String(value || '')
  return segmentMap[v] || ''
}

function formatTime(time) {
  if (!time) return ''
  return time.substring(0, 10)
}

const hasApprovePermi = computed(() => checkPermi('business:leave:approve'))
const hasRemovePermi = computed(() => checkPermi('business:leave:remove'))

/** 是否为当前用户自己的请假 */
function isOwn(item) {
  return item.userId && String(item.userId) === String(userStore.id)
}

/** 是否显示申请人（查看他人请假单时展示） */
function showApplicant(item) {
  return !isOwn(item) && (item.userName || item.nickName)
}

/** 是否可审核（待审核、有审核权限且非本人申请，避免自审） */
function canApprove(item) {
  return String(item.status) === '0' && hasApprovePermi.value && !isOwn(item)
}

/** 是否可撤销（本人待审核或已通过） */
function canCancel(item) {
  const s = String(item.status)
  return (s === '0' || s === '1') && isOwn(item)
}

/** 卡片底部是否显示操作按钮 */
function hasRowAction(item) {
  return canApprove(item) || canCancel(item) || hasRemovePermi.value
}

/** 加载请假列表，支持分页和关键词搜索 */
async function getList(isRefresh = false) {
  if (loading.value) return

  loading.value = true
  if (isRefresh) {
    queryParams.pageNum = 1
    loadStatus.value = 'loadmore'
  }

  try {
    const response = await listLeave({ ...queryParams })
    const data = response.data || response
    const list = data.rows || []
    const total = data.total || 0

    if (isRefresh) {
      leaveList.value = list
    } else {
      leaveList.value = [...leaveList.value, ...list]
    }

    if (leaveList.value.length >= total) {
      loadStatus.value = 'nomore'
    } else {
      loadStatus.value = 'loadmore'
    }
  } catch (e) {
    console.error('获取请假列表失败:', e)
    loadStatus.value = 'error'
  } finally {
    loading.value = false
    refreshing.value = false
  }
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

function handleSearch() {
  getList(true)
}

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

function goDetail(item) {
  uni.navigateTo({
    url: `/pages/business/leave/detail/index?leaveId=${item.leaveId}`
  })
}

function goApply() {
  uni.navigateTo({
    url: '/pages/business/leave/apply/index'
  })
}

/** 通过请假申请 */
function handleApprove(item) {
  const name = item.userName || item.nickName || ''
  uni.showModal({
    title: '提示',
    content: name ? `确认通过 ${name} 的请假申请?` : '确认通过该请假申请?',
    success: async (res) => {
      if (res.confirm) {
        try {
          await approveLeave({ leaveId: item.leaveId })
          uni.showToast({ title: '已通过', icon: 'success' })
          getList(true)
        } catch (e) {
          console.error('通过失败:', e)
          const msg = e?.msg || e?.message || '操作失败'
          uni.showToast({ title: msg, icon: 'none' })
        }
      }
    }
  })
}

function openRejectPopup(item) {
  rejectForm.leaveId = item.leaveId
  rejectForm.approveRemark = ''
  showRejectPopup.value = true
}

function closeRejectPopup() {
  showRejectPopup.value = false
  rejectForm.leaveId = null
  rejectForm.approveRemark = ''
}

/** 确认驳回 */
async function confirmReject() {
  if (!rejectForm.approveRemark) {
    uni.showToast({ title: '请输入驳回原因', icon: 'none' })
    return
  }
  rejecting.value = true
  try {
    await rejectLeave({
      leaveId: rejectForm.leaveId,
      approveRemark: rejectForm.approveRemark
    })
    uni.showToast({ title: '已驳回', icon: 'success' })
    closeRejectPopup()
    getList(true)
  } catch (e) {
    console.error('驳回失败:', e)
    const msg = e?.msg || e?.message || '操作失败'
    uni.showToast({ title: msg, icon: 'none' })
  } finally {
    rejecting.value = false
  }
}

/** 撤销请假申请 */
function handleCancel(item) {
  const tip = String(item.status) === '1' ? '该请假单已通过，撤销后将同时移除对应的休假休息日，确认撤销?' : '确认撤销该请假申请?'
  uni.showModal({
    title: '提示',
    content: tip,
    success: async (res) => {
      if (res.confirm) {
        try {
          await cancelLeave({ leaveId: item.leaveId })
          uni.showToast({ title: '撤销成功', icon: 'success' })
          getList(true)
        } catch (e) {
          console.error('撤销失败:', e)
          const msg = e?.msg || e?.message || '操作失败'
          uni.showToast({ title: msg, icon: 'none' })
        }
      }
    }
  })
}

/** 删除请假单 */
function handleDelete(item) {
  uni.showModal({
    title: '提示',
    content: '确认删除该请假单？删除后不可恢复。',
    success: async (res) => {
      if (res.confirm) {
        try {
          await delLeave(item.leaveId)
          uni.showToast({ title: '删除成功', icon: 'success' })
          getList(true)
        } catch (e) {
          console.error('删除失败:', e)
          const msg = e?.msg || e?.message || '操作失败'
          uni.showToast({ title: msg, icon: 'none' })
        }
      }
    }
  })
}

onMounted(() => {
  getList(true)
})

onShow(() => {
  getList(true)
})
</script>

<style lang="scss" scoped>
page {
  background-color: #F5F7FA;
  height: 100%;
  overflow: hidden;
}

.leave-container {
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
  padding: 0 28rpx;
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

.leave-card {
  background: #fff;
  border-radius: 16rpx;
  padding: 24rpx;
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
  padding-bottom: 16rpx;
  border-bottom: 1rpx solid #F2F3F5;
}

.no-wrap {
  display: flex;
  align-items: center;
  gap: 8rpx;
  flex: 1;
  min-width: 0;
}

.no-text {
  font-size: 26rpx;
  color: #4E5969;
  font-weight: 500;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.status-tag {
  padding: 6rpx 16rpx;
  border-radius: 6rpx;
  font-size: 22rpx;
  font-weight: 500;
  flex-shrink: 0;

  &.status-info {
    background: #E8F0FE;
    color: #3D6DF7;
  }

  &.status-success {
    background: #E8FFEA;
    color: #00B42A;
  }

  &.status-danger {
    background: #FFF1F0;
    color: #F53F3F;
  }

  &.status-warning {
    background: #FFF7E8;
    color: #FF7D00;
  }
}

.card-body {
  padding: 0;
}

.type-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16rpx;
}

.type-tag {
  padding: 6rpx 16rpx;
  background: #E8F0FE;
  color: #3D6DF7;
  border-radius: 6rpx;
  font-size: 24rpx;
  font-weight: 500;
}

.days-tag {
  font-size: 26rpx;
  color: #FF6B35;
  font-weight: 600;
}

.info-row {
  margin-bottom: 12rpx;

  &:last-child {
    margin-bottom: 0;
  }
}

.info-item {
  display: flex;
  align-items: center;
  gap: 8rpx;
}

.info-text {
  font-size: 24rpx;
  color: #4E5969;
}

.reason-text {
  font-size: 24rpx;
  color: #86909C;
  line-height: 1.5;
  display: -webkit-box;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
  overflow: hidden;
}

.card-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-top: 16rpx;
  padding-top: 16rpx;
  border-top: 1rpx solid #F2F3F5;
}

.time-text {
  font-size: 22rpx;
  color: #C9CDD4;
}

.action-arrow {
  display: flex;
  align-items: center;
}

.tabs-wrapper {
  flex-shrink: 0;
  background: #fff;
  margin-left: -24rpx;
  margin-right: -24rpx;
}

.applicant-text {
  color: #1D2129;
  font-weight: 500;
}

.action-btns {
  display: flex;
  gap: 16rpx;
  flex-wrap: wrap;
  justify-content: flex-end;
}

.action-btn {
  display: flex;
  align-items: center;
  gap: 6rpx;
  font-size: 24rpx;
  padding: 10rpx 20rpx;
  border-radius: 8rpx;

  &.approve {
    color: #00B42A;
    background: #E8FFEA;
  }

  &.reject {
    color: #F53F3F;
    background: #FFF1F0;
  }

  &.cancel {
    color: #FF7D00;
    background: #FFF7E8;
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

.reject-popup {
  background: #fff;
  border-radius: 24rpx 24rpx 0 0;
  display: flex;
  flex-direction: column;
}

.popup-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 28rpx 32rpx;
  border-bottom: 1rpx solid #F2F3F5;
}

.popup-title {
  font-size: 32rpx;
  font-weight: 600;
  color: #1D2129;
}

.popup-close {
  padding: 8rpx;
}

.popup-body {
  padding: 24rpx 32rpx;
}

.form-label {
  font-size: 28rpx;
  color: #1D2129;
  font-weight: 500;
  margin-bottom: 16rpx;
}

.reject-textarea {
  width: 100%;
  min-height: 200rpx;
  background: #F7F8FA;
  border-radius: 12rpx;
  padding: 20rpx;
  font-size: 28rpx;
  color: #1D2129;
  line-height: 1.6;
  box-sizing: border-box;
}

.field-placeholder {
  color: #C9CDD4;
  font-size: 28rpx;
}

.popup-actions {
  display: flex;
  gap: 20rpx;
  padding: 20rpx 32rpx 40rpx;

  .u-button {
    flex: 1;
    height: 80rpx;
    border-radius: 40rpx;
    font-size: 28rpx;
  }
}
</style>
