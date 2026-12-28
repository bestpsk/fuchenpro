<template>
  <view class="detail-container">
    <scroll-view scroll-y class="detail-scroll">
      <view v-if="detail" class="detail-card">
        <view class="detail-header">
          <text class="detail-title">{{ detail.title }}</text>
        </view>
        <view class="detail-meta">
          <view class="author-tag">
            <u-icon name="account" size="14" color="#3D6DF7"></u-icon>
            <text>{{ detail.createNickName || detail.createBy || '-' }}</text>
          </view>
          <text class="detail-time">{{ formatTime(detail.createTime) }}</text>
        </view>
        <view class="detail-content">
          <text>{{ detail.content }}</text>
        </view>
      </view>

      <view v-if="detail" class="reply-section">
        <view class="reply-section-title">
          <text>回复（{{ replies.length }}）</text>
        </view>
        <view v-if="replies.length > 0" class="reply-list">
          <view v-for="reply in replies" :key="reply.replyId" class="reply-item">
            <view class="avatar">
              <text>{{ (reply.createNickName || reply.createBy || '?').substring(0, 1) }}</text>
            </view>
            <view class="reply-body">
              <view class="reply-meta">
                <text class="reply-author">{{ reply.createNickName || reply.createBy || '-' }}</text>
                <text class="reply-time">{{ formatTime(reply.createTime) }}</text>
              </view>
              <text class="reply-content">{{ reply.content }}</text>
            </view>
          </view>
        </view>
        <u-empty v-else mode="message" text="暂无回复，抢个沙发~" :imageSize="80" :marginTop="40"></u-empty>
      </view>
    </scroll-view>

    <!-- 底部回复输入栏 -->
    <view v-if="detail" class="reply-bar">
      <input class="reply-input" type="text" v-model="replyContent" placeholder="写下你的回复..." placeholder-class="reply-placeholder" :maxlength="1000" confirm-type="send" @confirm="submitReply" />
      <view class="reply-send" :class="{ disabled: !replyContent.trim() || replying }" @click="submitReply">
        <u-icon name="arrow-upward" size="18" color="#fff"></u-icon>
      </view>
    </view>
  </view>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { getMessageBoard, replyMessageBoard } from '@/api/admin/messageBoard'

const loading = ref(false)
const replying = ref(false)
const messageId = ref('')
const detail = ref(null)
const replyContent = ref('')

const replies = computed(() => detail.value?.replies || [])

function formatTime(time) {
  if (!time) return ''
  return String(time).substring(0, 16)
}

async function loadDetail(id) {
  loading.value = true
  try {
    const response = await getMessageBoard(id)
    detail.value = response.data || response
  } catch (e) {
    console.error('获取留言详情失败:', e)
  } finally {
    loading.value = false
  }
}

async function submitReply() {
  const content = replyContent.value.trim()
  if (!content) { uni.showToast({ title: '请输入回复内容', icon: 'none' }); return }
  if (replying.value) return
  replying.value = true
  try {
    await replyMessageBoard({ messageId: messageId.value, content })
    replyContent.value = ''
    uni.showToast({ title: '回复成功', icon: 'success' })
    loadDetail(messageId.value)
  } catch (e) {
    console.error('回复失败:', e)
  } finally {
    replying.value = false
  }
}

onMounted(() => {
  const pages = getCurrentPages()
  const page = pages[pages.length - 1]
  const id = page.options?.id || page.$page?.options?.id
  if (id) {
    messageId.value = id
    loadDetail(id)
  }
})
</script>

<style lang="scss" scoped>
page { background-color: #F5F7FA; height: 100%; }
.detail-container { display: flex; flex-direction: column; height: 100%; overflow: hidden; }

.detail-scroll { flex: 1; overflow: hidden; padding: 24rpx 24rpx 0; }

.detail-card { background: #fff; border-radius: 16rpx; padding: 32rpx; margin-bottom: 24rpx; }
.detail-header { margin-bottom: 16rpx; }
.detail-title { font-size: 34rpx; font-weight: 600; color: #1D2129; line-height: 1.5; }
.detail-meta { display: flex; align-items: center; gap: 16rpx; margin-bottom: 24rpx; padding-bottom: 24rpx; border-bottom: 1rpx solid #F2F3F5; }
.author-tag { display: flex; align-items: center; gap: 6rpx; font-size: 24rpx; color: #3D6DF7; }
.detail-time { font-size: 24rpx; color: #86909C; }
.detail-content { font-size: 28rpx; color: #4E5969; line-height: 1.8; }

.reply-section { background: #fff; border-radius: 16rpx; padding: 32rpx; margin-bottom: 24rpx; }
.reply-section-title { font-size: 28rpx; font-weight: 600; color: #1D2129; margin-bottom: 24rpx; }
.reply-list { display: flex; flex-direction: column; }
.reply-item { display: flex; gap: 16rpx; padding: 20rpx 0; border-bottom: 1rpx solid #F2F3F5;
  &:last-child { border-bottom: none; }
}
.avatar { width: 60rpx; height: 60rpx; border-radius: 50%; background: #E8F0FE; display: flex; align-items: center; justify-content: center; flex-shrink: 0;
  text { font-size: 26rpx; font-weight: 600; color: #3D6DF7; }
}
.reply-body { flex: 1; min-width: 0; }
.reply-meta { display: flex; align-items: center; justify-content: space-between; margin-bottom: 8rpx; }
.reply-author { font-size: 24rpx; font-weight: 500; color: #1D2129; }
.reply-time { font-size: 22rpx; color: #C9CDD4; }
.reply-content { font-size: 26rpx; color: #4E5969; line-height: 1.6; word-break: break-all; }

.reply-bar { flex-shrink: 0; display: flex; align-items: center; gap: 16rpx; padding: 16rpx 24rpx 32rpx; background: #fff; box-shadow: 0 -2rpx 12rpx rgba(0,0,0,0.04); }
.reply-input { flex: 1; height: 72rpx; background: #F5F7FA; border-radius: 36rpx; padding: 0 28rpx; font-size: 26rpx; color: #1D2129; box-sizing: border-box; }
.reply-placeholder { color: #86909C; font-size: 26rpx; }
.reply-send { width: 72rpx; height: 72rpx; border-radius: 50%; background: #3D6DF7; display: flex; align-items: center; justify-content: center; flex-shrink: 0;
  &:active { transform: scale(0.92); }
  &.disabled { opacity: 0.5; }
}
</style>
