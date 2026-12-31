<template>
  <view class="board-container">
    <view class="search-section">
      <view class="search-box">
        <u-icon name="search" size="16" color="#86909C"></u-icon>
        <input class="search-input" type="text" v-model="queryParams.keyword" placeholder="搜索留言标题" placeholder-class="search-placeholder" confirm-type="search" @input="onSearchInput" @confirm="handleSearch" />
        <view v-if="queryParams.keyword" class="clear-btn" @click="clearKeyword">
          <u-icon name="close-circle-fill" size="14" color="#C9CDD4"></u-icon>
        </view>
      </view>
    </view>

    <scroll-view scroll-y class="list-scroll" @scrolltolower="loadMore" refresher-enabled :refresher-triggered="refreshing" @refresherrefresh="onPullDownRefresh">
      <view v-if="messageList.length > 0" class="card-list">
        <view v-for="item in messageList" :key="item.messageId" class="message-card" @click="goDetail(item)">
          <view class="card-header">
            <u-icon name="chat" size="15" color="#3D6DF7" style="margin-right: 8rpx; flex-shrink: 0;" />
            <text class="message-title">{{ item.title || '-' }}</text>
            <view v-if="isOwn(item)" class="action-btn delete" @click.stop="handleDelete(item)">
              <u-icon name="trash" size="13"></u-icon>
              <text>删除</text>
            </view>
          </view>
          <view class="card-body">
            <text class="message-content">{{ summarize(item.content) }}</text>
          </view>
          <view class="card-footer">
            <view class="footer-left">
              <view class="author-tag">
                <u-icon name="account" size="13" color="#3D6DF7"></u-icon>
                <text>{{ item.createNickName || item.createBy || '-' }}</text>
              </view>
              <text class="message-time">{{ formatTime(item.createTime) }}</text>
            </view>
            <view class="reply-count">
              <u-icon name="chat" size="13" color="#86909C"></u-icon>
              <text>{{ item.repliesCount || 0 }}</text>
            </view>
          </view>
        </view>
      </view>
      <u-empty v-else-if="!loading" mode="message" text="暂无留言，快来抢沙发~" :marginTop="100"></u-empty>
      <u-loadmore :status="loadStatus" :loading-text="'加载中...'" :loadmore-text="'上拉加载更多'" :nomore-text="'没有更多了'" :marginTop="20" />
    </scroll-view>

    <view v-if="checkPermi('admin:messageBoard:add')" class="fab-btn" @click="handleAdd">
      <u-icon name="plus" size="28" color="#fff"></u-icon>
    </view>
  </view>
</template>

<script setup>
import { ref, reactive, onMounted, onUnmounted } from 'vue'
import { onShow } from '@dcloudio/uni-app'
import { listMessageBoard, delOwnMessageBoard } from '@/api/admin/messageBoard'
import { useUserStore } from '@/store/modules/user'
import { checkPermi } from '@/utils/permission'

const userStore = useUserStore()

const messageList = ref([])
const loading = ref(false)
const refreshing = ref(false)
const loadStatus = ref('loadmore')

let searchTimer = null
onUnmounted(() => { clearTimeout(searchTimer) })

const queryParams = reactive({ pageNum: 1, pageSize: 10, keyword: '' })

function isOwn(item) {
  return item.createBy && item.createBy === userStore.name
}

function summarize(content) {
  if (!content) return ''
  return content.substring(0, 60) + (content.length > 60 ? '...' : '')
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
    const params = { pageNum: queryParams.pageNum, pageSize: queryParams.pageSize }
    if (queryParams.keyword) params.title = queryParams.keyword
    const response = await listMessageBoard(params)
    const data = response.data || response
    const list = data.rows || data.items || []
    const total = data.total || 0
    messageList.value = isRefresh ? list : [...messageList.value, ...list]
    loadStatus.value = messageList.value.length >= total ? 'nomore' : 'loadmore'
  } catch (e) { console.error('获取留言列表失败:', e); loadStatus.value = 'error' }
  finally { loading.value = false; refreshing.value = false }
}

function loadMore() { if (loading.value || loadStatus.value === 'nomore') return; loadStatus.value = 'loading'; queryParams.pageNum++; getList() }
function onPullDownRefresh() { refreshing.value = true; getList(true) }
function handleSearch() { getList(true) }
function onSearchInput() { if (searchTimer) clearTimeout(searchTimer); searchTimer = setTimeout(() => handleSearch(), 500) }
function clearKeyword() { queryParams.keyword = ''; handleSearch() }

function goDetail(item) {
  uni.navigateTo({ url: `/pages/admin/messageBoard/detail?id=${item.messageId}` })
}

function handleDelete(item) {
  uni.showModal({
    title: '提示',
    content: `是否确认删除留言"${item.title}"？其下回复将一并删除。`,
    success: async (res) => {
      if (res.confirm) {
        try {
          await delOwnMessageBoard(item.messageId)
          uni.showToast({ title: '删除成功', icon: 'success' })
          getList(true)
        } catch (e) {
          console.error('删除失败:', e)
        }
      }
    }
  })
}

function handleAdd() {
  uni.navigateTo({ url: '/pages/admin/messageBoard/form' })
}

onMounted(() => { getList(true) })

const isFirstShow = ref(true)
onShow(() => {
  // 首次进入页面 onShow 会紧随 onMounted 触发，此时列表已由 onMounted 加载，跳过避免重复请求；
  // 后续从发帖页/详情回复返回时刷新列表
  if (isFirstShow.value) {
    isFirstShow.value = false
    return
  }
  getList(true)
})
</script>

<style lang="scss" scoped>
page { background-color: #F5F7FA; height: 100%; overflow: hidden; }
.board-container { display: flex; flex-direction: column; height: 100%; overflow: hidden; padding: 0 24rpx; }

.search-section { flex-shrink: 0; padding: 20rpx 0; }
.search-box { display: flex; align-items: center; background: #fff; border-radius: 36rpx; padding: 0 8rpx 0 28rpx; height: 72rpx; gap: 12rpx; box-sizing: border-box; box-shadow: 0 2rpx 8rpx rgba(0,0,0,0.04); }
.search-input { flex: 1; font-size: 28rpx; color: #1D2129; height: 72rpx; min-width: 0; }
.search-placeholder { color: #86909C; font-size: 28rpx; }
.clear-btn { flex-shrink: 0; padding: 8rpx; display: flex; align-items: center; }

.list-scroll { flex: 1; overflow: hidden; padding: 12rpx 0; }
.card-list { display: flex; flex-direction: column; gap: 16rpx; }

.message-card { background: #fff; border-radius: 16rpx; padding: 28rpx 32rpx; transition: all 0.15s;
  &:active { transform: scale(0.985); background: #FAFBFC; }
}
.card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12rpx; }
.message-title { font-size: 28rpx; font-weight: 600; color: #1D2129; flex: 1; margin-right: 16rpx; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

.card-body { margin-bottom: 16rpx; }
.message-content { font-size: 26rpx; color: #4E5969; line-height: 1.6; }

.card-footer { display: flex; justify-content: space-between; align-items: center; }
.footer-left { display: flex; align-items: center; gap: 16rpx; }
.author-tag { display: flex; align-items: center; gap: 6rpx; font-size: 24rpx; color: #3D6DF7; }
.message-time { font-size: 24rpx; color: #86909C; }
.reply-count { display: flex; align-items: center; gap: 6rpx; font-size: 24rpx; color: #86909C; }

.action-btn {
  display: flex; align-items: center; gap: 4rpx; font-size: 22rpx;
  padding: 6rpx 12rpx; border-radius: 8rpx; flex-shrink: 0;
  &.delete { color: #F53F3F; background: #FFF1F0; }
}

.fab-btn { position: fixed; right: 40rpx; bottom: 80rpx; width: 100rpx; height: 100rpx; border-radius: 50%; background: #3D6DF7; display: flex; align-items: center; justify-content: center; box-shadow: 0 8rpx 24rpx rgba(61,109,247,0.35); z-index: 100;
  &:active { transform: scale(0.92); }
}
</style>
