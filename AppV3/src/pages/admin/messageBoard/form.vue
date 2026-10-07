<template>
  <view class="form-container">
    <view class="form-section">
      <view class="form-item">
        <text class="form-label">留言标题<text class="required">*</text></text>
        <input class="form-input" v-model="form.title" placeholder="请输入留言标题" :maxlength="200" />
        <text class="char-count">{{ form.title.length }}/200</text>
      </view>
      <view class="form-item">
        <text class="form-label">留言内容<text class="required">*</text></text>
        <textarea class="form-textarea" v-model="form.content" placeholder="说点什么吧，全公司的人都能看到哦~" :maxlength="1000" />
        <text class="char-count">{{ form.content.length }}/1000</text>
      </view>
    </view>

    <view class="form-actions">
      <u-button type="info" plain text="取消" @click="goBack" customStyle="flex:1; height:88rpx; border-radius:44rpx; font-size:30rpx; font-weight:600;"></u-button>
      <u-button type="primary" text="发布" @click="submitForm" :loading="submitting" customStyle="flex:1; height:88rpx; border-radius:44rpx; font-size:30rpx; font-weight:600;"></u-button>
    </view>
  </view>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { addMessageBoard } from '@/api/admin/messageBoard'

const submitting = ref(false)

const form = reactive({
  title: '',
  content: ''
})

function goBack() {
  uni.navigateBack({ fail: () => uni.redirectTo({ url: '/pages/admin/messageBoard/index' }) })
}

async function submitForm() {
  if (!form.title.trim()) { uni.showToast({ title: '请输入留言标题', icon: 'none' }); return }
  if (!form.content.trim()) { uni.showToast({ title: '请输入留言内容', icon: 'none' }); return }
  submitting.value = true
  try {
    await addMessageBoard({ title: form.title.trim(), content: form.content.trim() })
    uni.showToast({ title: '发布成功', icon: 'success' })
    setTimeout(() => goBack(), 1500)
  } catch (e) {
    console.error('发布留言失败:', e)
  } finally {
    submitting.value = false
  }
}
</script>

<style lang="scss" scoped>
page { background-color: #F5F7FA; height: 100%; }
.form-container { display: flex; flex-direction: column; height: 100%; padding: 24rpx; }

.form-section { flex: 1; background: #fff; border-radius: 16rpx; padding: 32rpx; }
.form-item { margin-bottom: 32rpx; }
.form-label { font-size: 28rpx; color: #1D2129; font-weight: 500; margin-bottom: 16rpx; display: block; }
.required { color: #F53F3F; margin-left: 4rpx; }
.form-input { width: 100%; height: 80rpx; background: #F5F7FA; border-radius: 12rpx; padding: 0 24rpx; font-size: 28rpx; color: #1D2129; box-sizing: border-box; }

.form-textarea { width: 100%; height: 320rpx; background: #F5F7FA; border-radius: 12rpx; padding: 20rpx 24rpx; font-size: 28rpx; color: #1D2129; box-sizing: border-box; line-height: 1.6; }
.char-count { display: block; text-align: right; font-size: 24rpx; color: #C9CDD4; margin-top: 8rpx; }

.form-actions { position: fixed; left: 24rpx; right: 24rpx; bottom: 40rpx; display: flex; gap: 20rpx; z-index: 100; }
</style>
