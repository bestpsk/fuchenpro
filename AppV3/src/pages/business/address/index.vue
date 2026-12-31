<template>
  <view class="address-container">
    <!-- 搜索栏 -->
    <view class="search-section">
      <view class="search-box">
        <u-icon name="search" size="16" color="#86909C"></u-icon>
        <input
          class="search-input"
          type="text"
          v-model="queryParams.keyword"
          placeholder="搜索收货人/电话/地址"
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

    <!-- 企业筛选 -->
    <u-popup :show="showFilter" mode="top" round="16" @close="toggleFilter">
      <view class="popup-content">
        <view class="popup-title">筛选条件</view>
        <view class="form-item">
          <view class="form-label">企业</view>
          <view class="form-select" @click="showEnterprisePicker = true">
            <text :class="queryParams.enterpriseId ? 'selected-text' : 'placeholder-text'">
              {{ queryParams.enterpriseId ? getEnterpriseName(queryParams.enterpriseId) : '请选择企业' }}
            </text>
            <u-icon name="arrow-right" size="14" color="#C9CDD4"></u-icon>
          </view>
        </view>
        <view class="popup-actions">
          <u-button type="info" plain text="重置" @click="resetFilter"></u-button>
          <u-button type="primary" text="确定" @click="confirmFilter"></u-button>
        </view>
      </view>
    </u-popup>

    <u-picker
      :show="showEnterprisePicker"
      :columns="[enterpriseOptions]"
      keyName="enterpriseName"
      @confirm="onEnterprisePickerConfirm"
      @cancel="showEnterprisePicker = false"
      @close="showEnterprisePicker = false"
    ></u-picker>

    <!-- 地址列表 -->
    <scroll-view scroll-y class="list-scroll" @scrolltolower="loadMore">
      <view v-if="addressList.length > 0" class="card-list">
        <view v-for="item in addressList" :key="item.addressId" class="address-card">
          <view class="card-header">
            <view class="receiver-name">
              <u-icon name="map" size="15" color="#3D6DF7" style="margin-right: 8rpx; flex-shrink: 0;"></u-icon>
              <text class="name-text">{{ item.receiverName }}</text>
              <view v-if="item.isDefault === '1'" class="default-tag">默认</view>
            </view>
            <view class="enterprise-tag">{{ item.enterpriseName || '-' }}</view>
          </view>
          <view class="card-body">
            <view class="info-row">
              <text class="label">电话</text>
              <text class="value">{{ item.receiverPhone || '-' }}</text>
            </view>
            <view class="info-row">
              <text class="label">地址</text>
              <text class="value address-text">{{ item.receiverAddress }}</text>
            </view>
          </view>
          <view class="card-footer">
            <view class="time-text">{{ formatTime(item.updateTime || item.createTime) }}</view>
            <view class="action-btns">
              <view v-if="item.isDefault !== '1' && checkPermi('business:address:edit')" class="action-btn default" @click="handleSetDefault(item)">
                <u-icon name="star" size="14"></u-icon>
                <text>设默认</text>
              </view>
              <view v-if="checkPermi('business:address:edit')" class="action-btn edit" @click="handleEdit(item)">
                <u-icon name="edit-pen" size="14"></u-icon>
                <text>编辑</text>
              </view>
              <view v-if="checkPermi('business:address:remove')" class="action-btn delete" @click="handleDelete(item)">
                <u-icon name="trash" size="14" color="#f56c6c"></u-icon>
                <text style="color: #f56c6c">删除</text>
              </view>
            </view>
          </view>
        </view>
      </view>

      <u-empty v-else-if="!loading" mode="data" text="暂无收货地址" :marginTop="100"></u-empty>

      <u-loadmore :status="loadStatus" :loading-text="'加载中...'" :loadmore-text="'上拉加载更多'" :nomore-text="'没有更多了'" :marginTop="20" />
    </scroll-view>

    <!-- 新增按钮 -->
    <view class="add-bar">
      <u-button v-if="checkPermi('business:address:add')" type="primary" text="新增收货地址" @click="handleAdd"></u-button>
    </view>

    <!-- 新增/编辑弹窗 -->
    <u-popup :show="formOpen" mode="bottom" round="16" @close="formOpen = false">
      <view class="popup-content">
        <view class="popup-title">{{ form.addressId ? '编辑收货地址' : '新增收货地址' }}</view>
        <view class="form-item">
          <view class="form-label"><text class="required-star">*</text>所属企业</view>
          <view class="form-select" @click="form.addressId ? null : (showFormEnterprisePicker = true)">
            <text :class="form.enterpriseId ? 'selected-text' : 'placeholder-text'">
              {{ form.enterpriseId ? getEnterpriseName(form.enterpriseId) : '请选择企业' }}
            </text>
            <u-icon v-if="!form.addressId" name="arrow-right" size="14" color="#C9CDD4"></u-icon>
          </view>
        </view>
        <view class="form-item">
          <view class="form-label"><text class="required-star">*</text>收货人</view>
          <view class="form-input">
            <input type="text" v-model="form.receiverName" placeholder="请输入收货人" placeholder-class="field-placeholder" />
          </view>
        </view>
        <view class="form-item">
          <view class="form-label">联系电话</view>
          <view class="form-input">
            <input type="text" v-model="form.receiverPhone" placeholder="请输入联系电话" placeholder-class="field-placeholder" />
          </view>
        </view>
        <view class="form-item">
          <view class="form-label"><text class="required-star">*</text>收货地址</view>
          <view class="form-textarea">
            <textarea v-model="form.receiverAddress" placeholder="请输入收货地址（含省市区）" class="form-textarea-input" />
          </view>
        </view>
        <view class="form-item">
          <view class="form-label">设为默认</view>
          <view class="form-select" @click="form.isDefault = form.isDefault === '1' ? '0' : '1'">
            <text class="selected-text">{{ form.isDefault === '1' ? '默认地址' : '非默认' }}</text>
            <u-icon :name="form.isDefault === '1' ? 'checkbox-mark' : ''" size="16" :color="form.isDefault === '1' ? '#3D6DF7' : '#C9CDD4'"></u-icon>
          </view>
        </view>
        <view class="popup-actions">
          <u-button type="info" plain text="取消" @click="formOpen = false"></u-button>
          <u-button type="primary" text="保存" :loading="submitting" @click="submitForm"></u-button>
        </view>
      </view>
    </u-popup>

    <u-picker
      :show="showFormEnterprisePicker"
      :columns="[enterpriseOptions]"
      keyName="enterpriseName"
      @confirm="onFormEnterpriseConfirm"
      @cancel="showFormEnterprisePicker = false"
      @close="showFormEnterprisePicker = false"
    ></u-picker>
  </view>
</template>

<script setup>
/**
 * @description 收货地址管理页 - 企业收货地址池维护（物流发货用）
 */
import { ref, reactive, onMounted, onUnmounted } from 'vue'
import { listAddress, addAddress, updateAddress, delAddress, setAddressDefault } from '@/api/business/address'
import { listEnterprise } from '@/api/business/enterprise'
import { checkPermi } from '@/utils/permission'

const addressList = ref([])
const loading = ref(false)
const loadStatus = ref('loadmore')
const showFilter = ref(false)
const showEnterprisePicker = ref(false)
const showFormEnterprisePicker = ref(false)
const formOpen = ref(false)
const submitting = ref(false)

const enterpriseOptions = ref([])

let searchTimer = null
onUnmounted(() => clearTimeout(searchTimer))

const queryParams = reactive({
  pageNum: 1,
  pageSize: 10,
  keyword: '',
  enterpriseId: ''
})

const form = ref({
  addressId: undefined,
  enterpriseId: undefined,
  receiverName: '',
  receiverPhone: '',
  receiverAddress: '',
  isDefault: '0'
})

function getEnterpriseName(id) {
  const item = enterpriseOptions.value.find(e => String(e.enterpriseId) === String(id))
  return item ? item.enterpriseName : ''
}

function formatTime(time) {
  return time ? String(time).substring(0, 10) : ''
}

async function loadEnterpriseOptions() {
  try {
    const response = await listEnterprise({ pageNum: 1, pageSize: 100 })
    const data = response.data || response
    enterpriseOptions.value = data.rows || []
  } catch (e) {
    console.error('获取企业列表失败:', e)
  }
}

async function getList(isRefresh = false) {
  if (loading.value) return
  loading.value = true
  if (isRefresh) {
    queryParams.pageNum = 1
    loadStatus.value = 'loadmore'
  }
  try {
    const response = await listAddress({ ...queryParams })
    const data = response.data || response
    const list = data.rows || []
    const total = data.total || 0
    addressList.value = isRefresh ? list : [...addressList.value, ...list]
    loadStatus.value = addressList.value.length >= total ? 'nomore' : 'loadmore'
  } catch (e) {
    console.error('获取收货地址失败:', e)
    loadStatus.value = 'error'
    if (!isRefresh) queryParams.pageNum--
  } finally {
    loading.value = false
  }
}

function loadMore() {
  if (loading.value || loadStatus.value === 'nomore') return
  loadStatus.value = 'loading'
  queryParams.pageNum++
  getList()
}

function handleSearch() {
  getList(true)
}

function onSearchInput() {
  if (searchTimer) clearTimeout(searchTimer)
  searchTimer = setTimeout(handleSearch, 500)
}

function clearKeyword() {
  queryParams.keyword = ''
  handleSearch()
}

function toggleFilter() {
  showFilter.value = !showFilter.value
}

function resetFilter() {
  queryParams.enterpriseId = ''
}

function confirmFilter() {
  showFilter.value = false
  getList(true)
}

function onEnterprisePickerConfirm({ value }) {
  const selected = value[0]
  if (selected) queryParams.enterpriseId = selected.enterpriseId
  showEnterprisePicker.value = false
}

function onFormEnterpriseConfirm({ value }) {
  const selected = value[0]
  if (selected) form.value.enterpriseId = selected.enterpriseId
  showFormEnterprisePicker.value = false
}

function handleAdd() {
  form.value = { addressId: undefined, enterpriseId: queryParams.enterpriseId || undefined, receiverName: '', receiverPhone: '', receiverAddress: '', isDefault: '0' }
  formOpen.value = true
}

function handleEdit(item) {
  form.value = {
    addressId: item.addressId,
    enterpriseId: item.enterpriseId,
    receiverName: item.receiverName || '',
    receiverPhone: item.receiverPhone || '',
    receiverAddress: item.receiverAddress || '',
    isDefault: item.isDefault || '0'
  }
  formOpen.value = true
}

async function submitForm() {
  if (!form.value.enterpriseId) { uni.showToast({ title: '请选择所属企业', icon: 'none' }); return }
  if (!form.value.receiverName || !form.value.receiverName.trim()) { uni.showToast({ title: '请输入收货人', icon: 'none' }); return }
  if (!form.value.receiverAddress || !form.value.receiverAddress.trim()) { uni.showToast({ title: '请输入收货地址', icon: 'none' }); return }
  submitting.value = true
  try {
    const payload = {
      enterpriseId: form.value.enterpriseId,
      receiverName: form.value.receiverName.trim(),
      receiverPhone: (form.value.receiverPhone || '').trim(),
      receiverAddress: form.value.receiverAddress.trim(),
      isDefault: form.value.isDefault || '0'
    }
    if (form.value.addressId) {
      await updateAddress({ addressId: form.value.addressId, ...payload })
      uni.showToast({ title: '修改成功', icon: 'success' })
    } else {
      await addAddress(payload)
      uni.showToast({ title: '新增成功', icon: 'success' })
    }
    formOpen.value = false
    getList(true)
  } catch (e) {
    uni.showToast({ title: e?.msg || e?.message || '保存失败', icon: 'none' })
  } finally {
    submitting.value = false
  }
}

function handleDelete(item) {
  uni.showModal({
    title: '确认删除',
    content: `确认删除收货地址「${item.receiverName} ${item.receiverAddress}」？`,
    success: async (res) => {
      if (!res.confirm) return
      try {
        await delAddress(item.addressId)
        uni.showToast({ title: '删除成功', icon: 'success' })
        getList(true)
      } catch (e) {
        uni.showToast({ title: e?.message || '删除失败', icon: 'none' })
      }
    }
  })
}

function handleSetDefault(item) {
  uni.showModal({
    title: '提示',
    content: '确认将该地址设为默认收货地址？',
    success: async (res) => {
      if (!res.confirm) return
      try {
        await setAddressDefault(item.addressId)
        uni.showToast({ title: '已设为默认', icon: 'success' })
        getList(true)
      } catch (e) {
        uni.showToast({ title: e?.message || '操作失败', icon: 'none' })
      }
    }
  })
}

onMounted(() => {
  loadEnterpriseOptions()
  getList(true)
})
</script>

<style lang="scss" scoped>
page {
  background-color: #F5F7FA;
  height: 100%;
  overflow: hidden;
}

.address-container {
  display: flex;
  flex-direction: column;
  height: 100%;
  overflow: hidden;
  padding: 0 24rpx;
}

.search-section {
  flex-shrink: 0;
  padding: 20rpx 0;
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

.required-star {
  color: #F53F3F;
  margin-right: 6rpx;
}

.form-input {
  display: flex;
  align-items: center;
  height: 80rpx;
  background: #F7F8FA;
  border-radius: 12rpx;
  padding: 0 24rpx;

  input {
    flex: 1;
    font-size: 28rpx;
    color: #1D2129;
    height: 80rpx;
  }
}

.form-textarea {
  background: #F7F8FA;
  border-radius: 12rpx;
  padding: 16rpx 24rpx;
}

.form-textarea-input {
  width: 100%;
  min-height: 120rpx;
  font-size: 28rpx;
  color: #1D2129;
}

.form-select {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 20rpx 24rpx;
  background: #F7F8FA;
  border-radius: 12rpx;

  .selected-text {
    font-size: 26rpx;
    color: #1D2129;
  }

  .placeholder-text {
    font-size: 26rpx;
    color: #C9CDD4;
  }
}

.field-placeholder {
  color: #C9CDD4;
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
  padding-bottom: 20rpx;
}

.card-list {
  display: flex;
  flex-direction: column;
  gap: 20rpx;
}

.address-card {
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

.receiver-name {
  display: flex;
  align-items: center;
  gap: 12rpx;

  .name-text {
    font-size: 30rpx;
    font-weight: 600;
    color: #1D2129;
  }
}

.default-tag {
  padding: 4rpx 14rpx;
  background: #E8FFEA;
  color: #00B42A;
  border-radius: 6rpx;
  font-size: 20rpx;
  font-weight: 500;
}

.enterprise-tag {
  padding: 6rpx 16rpx;
  background: #F2F3F5;
  color: #86909C;
  border-radius: 6rpx;
  font-size: 22rpx;
  max-width: 260rpx;
  overflow: hidden;
  white-space: nowrap;
  text-overflow: ellipsis;
}

.card-body {
  padding: 20rpx 0;
  border-top: 1rpx solid #F2F3F5;
  border-bottom: 1rpx solid #F2F3F5;
}

.info-row {
  display: flex;
  margin-bottom: 12rpx;

  &:last-child {
    margin-bottom: 0;
  }

  .label {
    font-size: 24rpx;
    color: #86909C;
    min-width: 60rpx;
    flex-shrink: 0;
  }

  .value {
    font-size: 26rpx;
    color: #1D2129;

    &.address-text {
      flex: 1;
      word-break: break-all;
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
  font-size: 22rpx;
  color: #C9CDD4;
}

.action-btns {
  display: flex;
  flex-wrap: wrap;
  justify-content: flex-end;
  gap: 16rpx 24rpx;
}

.action-btn {
  display: flex;
  align-items: center;
  gap: 6rpx;
  font-size: 24rpx;
  padding: 8rpx 16rpx;
  border-radius: 8rpx;

  &.default {
    color: #FF7D00;
    background: #FFF7E8;
  }

  &.edit {
    color: #3D6DF7;
    background: #E8F0FE;
  }
}

.add-bar {
  flex-shrink: 0;
  padding: 20rpx 0 30rpx;
}
</style>
