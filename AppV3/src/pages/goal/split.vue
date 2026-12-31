<template>
  <view class="split-container">
    <!-- 父目标信息 -->
    <view class="parent-card">
      <view class="parent-title">{{ parentGoal.goalName || '-' }}</view>
      <view class="parent-row">
        <view class="parent-item">
          <text class="p-label">目标值</text>
          <text class="p-value main">{{ formatNumber(parentGoal.targetValue) }}{{ parentGoal.unit }}</text>
        </view>
        <view class="parent-item">
          <text class="p-label">口径</text>
          <text class="p-value">{{ getMetricTypeLabel(parentGoal.metricType) }}</text>
        </view>
      </view>
      <view class="parent-row">
        <view class="parent-item">
          <text class="p-label">周期</text>
          <text class="p-value">{{ getPeriodTypeLabel(parentGoal.periodType) }} · {{ parentGoal.periodName || '-' }}</text>
        </view>
      </view>
    </view>

    <!-- 拆解方式 -->
    <view class="section-card">
      <view class="section-title">拆解方式</view>
      <view class="mode-options">
        <view class="option-tag" :class="{ active: splitMode === 1 }" @click="handleSplitModeChange(1)">按历史同期占比</view>
        <view class="option-tag" :class="{ active: splitMode === 2 }" @click="handleSplitModeChange(2)">均分</view>
        <view class="option-tag" :class="{ active: splitMode === 3 }" @click="handleSplitModeChange(3)">手动比例</view>
      </view>
      <view class="history-tip" v-if="splitMode === 1">
        <u-icon name="info-circle" size="14" color="#86909C"></u-icon>
        <text>暂未接入历史同期数据，当前按均分处理，可在切换为"手动比例"后调整。</text>
      </view>
      <view class="mode-toolbar">
        <view class="toolbar-btn" @click="addRow">
          <u-icon name="plus" size="14" color="#3D6DF7"></u-icon>
          <text>新增子项</text>
        </view>
        <view class="toolbar-btn" :class="{ disabled: splitMode === 3 }" @click="handleRedistribute">
          <u-icon name="reload" size="14" :color="splitMode === 3 ? '#C9CDD4' : '#3D6DF7'"></u-icon>
          <text :style="{ color: splitMode === 3 ? '#C9CDD4' : '#3D6DF7' }">重新分配</text>
        </view>
      </view>
    </view>

    <!-- 子项列表 -->
    <view class="child-card" v-for="(row, index) in children" :key="index">
      <view class="child-header">
        <text class="child-index">子项 {{ index + 1 }}</text>
        <view class="child-remove" v-if="children.length > 1" @click="removeRow(index)">
          <u-icon name="trash" size="13" color="#F53F3F"></u-icon>
          <text>删除</text>
        </view>
      </view>

      <view class="child-field">
        <text class="field-label">归属层级</text>
        <view class="level-options">
          <view class="option-tag" :class="{ active: row.ownerType === 2 }" @click="setRowOwnerType(row, 2)">部门</view>
          <view class="option-tag" :class="{ active: row.ownerType === 4 }" @click="setRowOwnerType(row, 4)">个人</view>
        </view>
      </view>

      <view class="child-field">
        <text class="field-label">归属对象</text>
        <view class="picker-box" @click="openOwnerPicker(row)">
          <text :class="row.ownerName ? 'picker-value' : 'picker-placeholder'">{{ row.ownerName || (row.ownerType === 4 ? '请选择用户' : '请选择部门') }}</text>
          <u-icon name="arrow-right" size="14" color="#C9CDD4"></u-icon>
        </view>
      </view>

      <view class="child-field">
        <text class="field-label">比例(%)</text>
        <view class="ratio-box" :class="{ disabled: splitMode !== 3 }">
          <input
            class="ratio-input"
            type="digit"
            :value="row.ratioPercent"
            :disabled="splitMode !== 3"
            @input="onRatioInput($event, row)"
          />
        </view>
        <view class="target-box">
          <text class="target-label">目标值</text>
          <text class="target-value">{{ formatNumber(row.targetValue) }}{{ parentGoal.unit }}</text>
        </view>
      </view>
    </view>

    <!-- 汇总 -->
    <view class="summary-bar">
      <view class="summary-item">
        <text class="s-label">比例合计</text>
        <text class="s-value" :class="{ warning: !isRatioValid }">{{ formatNumber(ratioTotal) }}%</text>
      </view>
      <view class="summary-item">
        <text class="s-label">目标值合计</text>
        <text class="s-value main">{{ formatNumber(targetTotal) }}</text>
      </view>
      <view class="summary-item">
        <text class="s-label">父目标值</text>
        <text class="s-value">{{ formatNumber(parentGoal.targetValue) }}</text>
      </view>
    </view>
    <view class="ratio-warn" v-if="!isRatioValid">比例合计建议在 95% ~ 105% 之间</view>

    <!-- 底部操作 -->
    <view class="bottom-bar">
      <u-button type="info" plain text="取消" @click="goBack"></u-button>
      <u-button type="primary" text="确 定" :loading="submitting" @click="submitForm" :color="'#3D6DF7'"></u-button>
    </view>

    <!-- 归属对象选择弹窗 -->
    <u-popup :show="pickerVisible" mode="bottom" round="16" @close="pickerVisible = false">
      <view class="picker-popup">
        <view class="popup-header">
          <text class="popup-title">{{ pickerMode === 'dept' ? '选择部门' : '选择用户' }}</text>
          <view class="popup-close" @click="pickerVisible = false">
            <u-icon name="close" size="20" color="#86909C"></u-icon>
          </view>
        </view>
        <view class="picker-search">
          <u-icon name="search" size="16" color="#86909C"></u-icon>
          <input class="picker-input" type="text" v-model="pickerKeyword" placeholder="搜索名称" placeholder-class="field-placeholder" />
        </view>
        <scroll-view scroll-y class="picker-list">
          <view
            v-for="item in pickerList"
            :key="item.value"
            class="picker-item"
            @click="onPickOwner(item)"
          >
            <text class="picker-item-name" :style="{ paddingLeft: (item.depth || 0) * 32 + 'rpx' }">{{ item.label }}</text>
            <u-icon v-if="currentPickValue === item.value" name="checkmark" size="16" color="#3D6DF7"></u-icon>
          </view>
          <view v-if="pickerList.length === 0" class="picker-empty">暂无可选项</view>
        </scroll-view>
      </view>
    </u-popup>
  </view>
</template>

<script setup>
/**
 * @description 目标拆解页 - 将父目标按比例拆解到部门/个人
 * @description 参考 web 端目标拆解弹窗：拆解方式（历史同期占比/均分/手动比例）、
 * 新增子项、重新分配、比例分配与校验（合计 95%~105%），提交生成子目标
 */
import { ref, computed } from 'vue'
import { onLoad } from '@dcloudio/uni-app'
import { getGoal, splitGoal, getSplitChildren } from '@/api/goal'
import { listUser, deptTreeSelect } from '@/api/system/user'

const goalId = ref(null)
const loading = ref(false)
const submitting = ref(false)

const parentGoal = ref({})
const children = ref([])
/** 拆解方式：1按历史同期占比 2均分 3手动比例 */
const splitMode = ref(2)

const userOptions = ref([])
const deptOptions = ref([])

const periodTypeMap = { 1: '年度', 2: '季度', 3: '月度', 4: '自定义' }
const metricTypeMap = {
  1: '实收业绩', 2: '消耗业绩', 3: '出货金额', 4: '品项件数',
  5: '品项金额', 6: '到店客数', 7: '新客数', 8: '活跃门店数'
}

function getPeriodTypeLabel(val) {
  return periodTypeMap[Number(val)] ?? '-'
}

function getMetricTypeLabel(val) {
  return metricTypeMap[Number(val)] ?? '-'
}

function formatNumber(val) {
  const num = Number(val || 0)
  if (isNaN(num)) return val
  return num.toLocaleString('zh-CN', { maximumFractionDigits: 2 })
}

/** 比例合计 */
const ratioTotal = computed(() => {
  return children.value.reduce((sum, row) => sum + Number(row.ratioPercent || 0), 0)
})

/** 目标值合计 */
const targetTotal = computed(() => {
  return children.value.reduce((sum, row) => sum + Number(row.targetValue || 0), 0)
})

/** 比例是否有效（允许 ±5% 浮动） */
const isRatioValid = computed(() => {
  return ratioTotal.value >= 95 && ratioTotal.value <= 105
})

/** 部门树展开为平铺列表（弹窗选择用） */
function flattenDepts(tree, depth = 0, out = []) {
  for (const node of tree || []) {
    out.push({ value: node.id, label: node.label, depth })
    if (node.children && node.children.length) {
      flattenDepts(node.children, depth + 1, out)
    }
  }
  return out
}

/** 归属对象选择弹窗状态 */
const pickerVisible = ref(false)
const pickerMode = ref('dept')
const pickerKeyword = ref('')
const currentPickRow = ref(null)
const currentPickValue = ref(null)

const pickerList = computed(() => {
  const kw = pickerKeyword.value.trim().toLowerCase()
  const source = pickerMode.value === 'dept' ? deptOptions.value : userOptions.value
  if (!kw) return source
  return source.filter(item => String(item.label || '').toLowerCase().includes(kw))
})

function openOwnerPicker(row) {
  currentPickRow.value = row
  pickerMode.value = row.ownerType === 4 ? 'user' : 'dept'
  pickerKeyword.value = ''
  currentPickValue.value = row.ownerId !== undefined && row.ownerId !== null ? row.ownerId : null
  pickerVisible.value = true
}

function onPickOwner(item) {
  const row = currentPickRow.value
  if (row) {
    row.ownerId = item.value
    row.ownerName = item.label
  }
  pickerVisible.value = false
}

/** 计算目标值（父目标值 * 比例%） */
function computeTargetValue(ratioPercent) {
  const parentValue = Number(parentGoal.value.targetValue || 0)
  return Number((parentValue * ratioPercent / 100).toFixed(2))
}

/** 新增子项 */
function addRow() {
  children.value.push({
    ownerType: 2,
    ownerId: undefined,
    ownerName: undefined,
    ratioPercent: 0,
    targetValue: 0
  })
  if (splitMode.value === 2) {
    distributeEvenly()
  } else if (splitMode.value === 1) {
    distributeByHistory()
  }
}

/** 删除子项 */
function removeRow(index) {
  children.value.splice(index, 1)
  if (splitMode.value === 2) {
    distributeEvenly()
  } else if (splitMode.value === 1) {
    distributeByHistory()
  }
}

/** 均分比例 */
function distributeEvenly() {
  const count = children.value.length
  if (count === 0) return
  const avg = 100 / count
  children.value.forEach(row => {
    row.ratioPercent = Number(avg.toFixed(2))
    row.targetValue = computeTargetValue(row.ratioPercent)
  })
}

/** 按历史同期占比分配（暂无历史接口，占位按均分处理） */
function distributeByHistory() {
  distributeEvenly()
}

/** 重新分配（手动模式下不可用，保留当前比例） */
function handleRedistribute() {
  if (splitMode.value === 3) return
  distributeEvenly()
}

/** 拆解方式切换 */
function handleSplitModeChange(val) {
  splitMode.value = val
  if (val === 2) {
    distributeEvenly()
  } else if (val === 1) {
    distributeByHistory()
  }
}

/** 行归属层级变更 */
function setRowOwnerType(row, ownerType) {
  if (row.ownerType === ownerType) return
  row.ownerType = ownerType
  row.ownerId = undefined
  row.ownerName = undefined
}

/** 比例变更时重算目标值 */
function onRatioInput(e, row) {
  const val = e.detail.value
  row.ratioPercent = val === '' ? '' : Number(val)
  if (!isNaN(Number(val))) {
    row.targetValue = computeTargetValue(Number(val))
  }
}

function goBack() {
  uni.navigateBack()
}

/** 保存拆解 */
async function submitForm() {
  if (children.value.length === 0) {
    uni.showToast({ title: '请至少添加一个子项', icon: 'none' })
    return
  }
  for (const row of children.value) {
    if (!row.ownerType) {
      uni.showToast({ title: '请选择归属层级', icon: 'none' })
      return
    }
    if (row.ownerId === undefined || row.ownerId === null) {
      uni.showToast({ title: '请选择归属对象', icon: 'none' })
      return
    }
    if (Number(row.ratioPercent) <= 0) {
      uni.showToast({ title: '比例必须大于 0', icon: 'none' })
      return
    }
  }
  if (!isRatioValid.value) {
    uni.showToast({ title: '比例合计需在 95% ~ 105% 之间', icon: 'none' })
    return
  }
  submitting.value = true
  try {
    await splitGoal({
      parentGoalId: goalId.value,
      children: children.value.map(row => ({
        owner_type: row.ownerType,
        owner_id: row.ownerId,
        owner_name: row.ownerName,
        ratio: Number(row.ratioPercent) / 100
      }))
    })
    uni.showToast({ title: '拆解成功', icon: 'success' })
    setTimeout(() => uni.navigateBack(), 1000)
  } catch (e) {
    console.error('拆解失败:', e)
  } finally {
    submitting.value = false
  }
}

/** 加载选项 */
function loadUserOptions() {
  listUser({ status: '0', pageNum: 1, pageSize: 200 }).then(res => {
    userOptions.value = (res.rows || []).map(u => ({
      value: u.userId,
      label: u.nickName || u.userName
    }))
  }).catch(e => console.error('加载用户列表失败', e))
}

function loadDeptOptions() {
  deptTreeSelect().then(res => {
    deptOptions.value = flattenDepts(res.data || [])
  }).catch(e => console.error('加载部门列表失败', e))
}

/** 加载父目标与已拆解子目标 */
async function loadParentGoal() {
  loading.value = true
  try {
    const res = await getGoal(goalId.value)
    parentGoal.value = res.data || {}
    try {
      const childRes = await getSplitChildren(goalId.value)
      const existChildren = childRes?.children || []
      if (existChildren.length > 0) {
        const parentValue = Number(parentGoal.value.targetValue || 0)
        children.value = existChildren.map(c => {
          const targetValue = Number(c.targetValue || 0)
          const ratioPercent = parentValue > 0
            ? Number((targetValue / parentValue * 100).toFixed(2))
            : 0
          return {
            ownerType: Number(c.ownerType),
            ownerId: c.ownerId,
            ownerName: c.ownerName,
            ratioPercent,
            targetValue
          }
        })
        // 已有拆解 → 切手动模式保留原比例，避免被均分覆盖
        splitMode.value = 3
      } else if (children.value.length === 0) {
        addRow()
      }
    } catch (e) {
      console.error('加载子目标失败', e)
      if (children.value.length === 0) addRow()
    }
  } catch (e) {
    console.error('加载父目标失败', e)
    uni.showToast({ title: '加载目标失败', icon: 'none' })
  } finally {
    loading.value = false
  }
}

onLoad((options) => {
  goalId.value = options.goalId
  if (!goalId.value) {
    uni.showToast({ title: '参数错误', icon: 'none' })
    return
  }
  loadUserOptions()
  loadDeptOptions()
  loadParentGoal()
})
</script>

<style lang="scss" scoped>
page {
  background-color: #F5F7FA;
}

.split-container {
  min-height: 100vh;
  padding: 24rpx;
  padding-bottom: 200rpx;
}

.parent-card {
  background: linear-gradient(135deg, #3D6DF7, #5B8DEF);
  border-radius: 16rpx;
  padding: 28rpx;
  margin-bottom: 20rpx;
}

.parent-title {
  font-size: 32rpx;
  font-weight: 600;
  color: #fff;
  margin-bottom: 20rpx;
}

.parent-row {
  display: flex;
  gap: 32rpx;
  margin-bottom: 12rpx;

  &:last-child {
    margin-bottom: 0;
  }
}

.parent-item {
  display: flex;
  align-items: center;
  gap: 12rpx;
}

.p-label {
  font-size: 24rpx;
  color: rgba(255, 255, 255, 0.75);
}

.p-value {
  font-size: 26rpx;
  color: #fff;

  &.main {
    font-size: 30rpx;
    font-weight: 600;
  }
}

.section-card {
  background: #fff;
  border-radius: 16rpx;
  padding: 24rpx;
  margin-bottom: 20rpx;
  box-shadow: 0 2rpx 12rpx rgba(0, 0, 0, 0.04);
}

.section-title {
  font-size: 28rpx;
  font-weight: 600;
  color: #1D2129;
  margin-bottom: 20rpx;
}

.mode-options {
  display: flex;
  flex-wrap: wrap;
  gap: 16rpx;
}

.option-tag {
  padding: 10rpx 24rpx;
  border-radius: 8rpx;
  background: #F2F3F5;
  color: #4E5969;
  font-size: 24rpx;

  &.active {
    background: #E8F0FE;
    color: #3D6DF7;
    font-weight: 500;
  }
}

.history-tip {
  display: flex;
  align-items: center;
  gap: 8rpx;
  margin-top: 16rpx;
  font-size: 22rpx;
  color: #86909C;
  line-height: 1.5;
}

.mode-toolbar {
  display: flex;
  gap: 20rpx;
  margin-top: 20rpx;
  padding-top: 20rpx;
  border-top: 1rpx solid #F2F3F5;
}

.toolbar-btn {
  display: flex;
  align-items: center;
  gap: 8rpx;
  padding: 10rpx 24rpx;
  border-radius: 8rpx;
  background: #E8F0FE;
  font-size: 24rpx;
  color: #3D6DF7;

  &.disabled {
    background: #F2F3F5;

    text {
      color: #C9CDD4;
    }
  }
}

.child-card {
  background: #fff;
  border-radius: 16rpx;
  padding: 24rpx;
  margin-bottom: 20rpx;
  box-shadow: 0 2rpx 12rpx rgba(0, 0, 0, 0.04);
}

.child-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20rpx;
  padding-bottom: 16rpx;
  border-bottom: 1rpx solid #F2F3F5;
}

.child-index {
  font-size: 26rpx;
  font-weight: 600;
  color: #1D2129;
}

.child-remove {
  display: flex;
  align-items: center;
  gap: 6rpx;
  font-size: 24rpx;
  color: #F53F3F;
  padding: 6rpx 16rpx;
  background: #FFF1F0;
  border-radius: 8rpx;
}

.child-field {
  display: flex;
  align-items: center;
  gap: 20rpx;
  margin-bottom: 20rpx;

  &:last-child {
    margin-bottom: 0;
  }
}

.field-label {
  font-size: 26rpx;
  color: #86909C;
  width: 130rpx;
  flex-shrink: 0;
}

.level-options {
  display: flex;
  gap: 16rpx;
}

.picker-box {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: space-between;
  background: #F7F8FA;
  border-radius: 12rpx;
  padding: 18rpx 20rpx;
  min-width: 0;
}

.picker-value {
  font-size: 28rpx;
  color: #1D2129;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.picker-placeholder {
  font-size: 28rpx;
  color: #C9CDD4;
}

.ratio-box {
  width: 180rpx;
  flex-shrink: 0;
  background: #F7F8FA;
  border-radius: 12rpx;
  padding: 18rpx 20rpx;

  &.disabled {
    background: #F2F3F5;
  }
}

.ratio-input {
  font-size: 28rpx;
  color: #1D2129;
  width: 100%;
  text-align: center;
}

.target-box {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 4rpx;
  min-width: 0;
}

.target-label {
  font-size: 22rpx;
  color: #86909C;
}

.target-value {
  font-size: 28rpx;
  font-weight: 600;
  color: #3D6DF7;
}

.summary-bar {
  display: flex;
  justify-content: space-between;
  background: #fff;
  border-radius: 16rpx;
  padding: 24rpx;
  box-shadow: 0 2rpx 12rpx rgba(0, 0, 0, 0.04);
}

.summary-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8rpx;
}

.s-label {
  font-size: 22rpx;
  color: #86909C;
}

.s-value {
  font-size: 28rpx;
  font-weight: 600;
  color: #1D2129;

  &.main {
    color: #3D6DF7;
  }

  &.warning {
    color: #FF7D00;
  }
}

.ratio-warn {
  margin-top: 16rpx;
  font-size: 22rpx;
  color: #FF7D00;
  text-align: center;
}

.bottom-bar {
  position: fixed;
  left: 24rpx;
  right: 24rpx;
  bottom: 40rpx;
  display: flex;
  gap: 20rpx;
  background: #fff;
  padding: 20rpx;
  border-radius: 24rpx;
  box-shadow: 0 4rpx 20rpx rgba(0, 0, 0, 0.08);
  z-index: 100;

  .u-button {
    flex: 1;
    height: 80rpx;
    border-radius: 40rpx;
    font-size: 28rpx;
  }
}

.picker-popup {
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

.picker-search {
  display: flex;
  align-items: center;
  gap: 12rpx;
  margin: 20rpx 32rpx;
  background: #F7F8FA;
  border-radius: 12rpx;
  padding: 0 20rpx;
  height: 72rpx;
}

.picker-input {
  flex: 1;
  font-size: 28rpx;
  color: #1D2129;
  height: 72rpx;
}

.picker-list {
  max-height: 520rpx;
  padding: 0 32rpx 40rpx;
}

.picker-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 24rpx 8rpx;
  border-bottom: 1rpx solid #F2F3F5;
}

.picker-item-name {
  flex: 1;
  font-size: 28rpx;
  color: #1D2129;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.picker-empty {
  padding: 60rpx 0;
  text-align: center;
  font-size: 26rpx;
  color: #C9CDD4;
}

.field-placeholder {
  color: #C9CDD4;
  font-size: 28rpx;
}
</style>
