<template>
  <view class="detail-container">
    <view class="info-card">
      <view class="card-header-row">
        <view class="header-left-row">
          <text class="plan-no">{{ planInfo.planNo || '-' }}</text>
          <view class="plan-type-tag" :class="planInfo.planType === '2' ? 'order' : 'prepaid'">{{ planInfo.planType === '2' ? '订单方案' : '预付方案' }}</view>
        </view>
        <view class="status-tag" :class="'status-' + planInfo.auditStatus">{{ getAuditStatusLabel(planInfo.auditStatus) }}</view>
      </view>
      <view class="info-body">
        <view class="info-row">
          <u-icon name="home-fill" size="20" color="#86909C" />
          <text class="label">企业</text>
          <text class="value">{{ planInfo.enterpriseName || (planInfo.enterprise && planInfo.enterprise.enterpriseName) || '-' }}</text>
        </view>
        <view class="info-row">
          <u-icon name="file-text" size="20" color="#86909C" />
          <text class="label">方案</text>
          <text class="value">{{ planInfo.planName || '-' }}</text>
        </view>
        <view class="info-row">
          <u-icon name="share" size="20" color="#86909C" />
          <text class="label">回款比例</text>
          <text class="value">{{ planInfo.commissionRate || 0 }}%</text>
        </view>
        <view class="info-row">
          <u-icon name="rmb-circle" size="20" color="#86909C" />
          <text class="label">方案金额</text>
          <text class="value amount">¥{{ formatAmount(planInfo.planAmount) }}</text>
        </view>
        <view class="info-row">
          <u-icon name="gift" size="20" color="#86909C" />
          <text class="label">{{ planInfo.planType === '2' ? '配货金额' : '配赠金额' }}</text>
          <text class="value amount">¥{{ formatAmount(planInfo.giftAmount) }}</text>
        </view>
        <view class="info-row" v-if="planInfo.planType === '2'">
          <u-icon name="bag" size="20" color="#86909C" />
          <text class="label">订单实付总额</text>
          <text class="value">¥{{ formatAmount(planInfo.paidAmount) }}</text>
        </view>
        <view class="info-row" v-if="planInfo.goodsAmount != null">
          <u-icon name="bag" size="20" color="#86909C" />
          <text class="label">货值合计</text>
          <text class="value">¥{{ formatAmount(planInfo.goodsAmount) }}</text>
        </view>
        <view class="info-row" v-if="planInfo.discountDiff != null && planInfo.planType !== '1'">
          <u-icon name="rmb-circle" size="20" color="#86909C" />
          <text class="label">让利差额(货品侧)</text>
          <text class="value">¥{{ formatAmount(planInfo.discountDiff) }}</text>
        </view>
        <view class="info-row">
          <u-icon name="home" size="20" color="#86909C" />
          <text class="label">服务额度(驻店操作)</text>
          <text class="value">¥{{ formatAmount(planInfo.serviceQuota ?? 0) }}</text>
        </view>
        <view class="info-row">
          <u-icon name="car" size="20" color="#86909C" />
          <text class="label">已出金额</text>
          <text class="value">¥{{ formatAmount(planInfo.shippedAmount) }}</text>
        </view>
        <view class="info-row">
          <u-icon name="bag" size="20" color="#86909C" />
          <text class="label">剩余金额</text>
          <text class="value" :class="{ 'amount-warning': parseFloat(planInfo.remainingAmount) <= 0 }">¥{{ formatAmount(planInfo.remainingAmount) }}</text>
        </view>
        <view class="info-row">
          <u-icon name="car" size="20" color="#86909C" />
          <text class="label">在途出库</text>
          <text class="value">¥{{ formatAmount(planInfo.inFlightAmount) }}</text>
        </view>
        <view class="info-row">
          <u-icon name="calendar" size="20" color="#86909C" />
          <text class="label">有效期</text>
          <text class="value">{{ formatDateRange(planInfo.effectiveDate, planInfo.expiryDate) }}</text>
        </view>
        <view v-if="planInfo.remark" class="info-row">
          <u-icon name="edit-pen" size="20" color="#86909C" />
          <text class="label">备注</text>          <text class="value remark-text">{{ planInfo.remark }}</text>
        </view>
      </view>
    </view>

    <view v-if="hasBothTabs" class="detail-tabs">
      <view class="detail-tab" :class="{ active: detailTab === 'items' }" @click="detailTab = 'items'">
        <text class="detail-tab-text">配赠明细（{{ planItems.length }}项）</text>
        <view class="detail-tab-line"></view>
      </view>
      <view class="detail-tab" :class="{ active: detailTab === 'orders' }" @click="detailTab = 'orders'">
        <text class="detail-tab-text">关联订单（{{ (planInfo.orders || []).length }}单）</text>
        <view class="detail-tab-line"></view>
      </view>
    </view>

    <view class="info-card" v-if="planInfo.planType === '2' && (planInfo.orders || []).length > 0 && (!hasBothTabs || detailTab === 'orders')">
      <view class="card-title">关联订单（{{ (planInfo.orders || []).length }}单）</view>
      <view class="info-body order-list">
        <view v-for="o in planInfo.orders" :key="o.orderId" class="order-card">
          <view class="order-row">
            <text class="order-no">{{ o.orderNo }}</text>
            <text class="order-amount">¥{{ formatAmount(o.orderAmount) }}</text>
          </view>
          <view class="order-row sub">
            <text>{{ o.customerName || '-' }} · {{ o.storeName || '-' }}</text>
            <text>实付 ¥{{ formatAmount(o.paidAmount) }} / 欠款 ¥{{ formatAmount(o.owedAmount) }}</text>
          </view>
        </view>
      </view>
    </view>

    <view class="info-card" v-if="planItems.length > 0 && (!hasBothTabs || detailTab === 'items')">
      <view class="section-header">
        <view class="card-title">配赠明细</view>
        <text class="item-count">{{ planItems.length }}项</text>
      </view>
      <view class="unit-mode-tabs">
        <view class="unit-mode-btn" :class="{ active: itemsUnitMode === '1' }" @click="itemsUnitMode = '1'">主单位(整)</view>
        <view class="unit-mode-btn" :class="{ active: itemsUnitMode === '2' }" @click="itemsUnitMode = '2'">副单位(拆)</view>
      </view>
      <view v-for="(item, idx) in planItems" :key="idx" class="item-card">
        <view class="item-header">
          <text class="item-index">{{ idx + 1 }}.</text>
          <text class="item-name">{{ item.productName || '-' }}</text>
        </view>
        <view class="item-body">
          <view class="info-line">
            <view class="info-left">
              <text class="info-label">供货商</text>
              <text class="info-value">{{ item.supplierName || '-' }}</text>
            </view>
            <view class="info-right">
              <text class="info-label">单位</text>
              <text class="info-value">{{ itemUnitName(item) }}</text>
            </view>
          </view>
          <view class="info-line">
            <view class="info-left">
              <text class="info-label">数量</text>
              <text class="info-value">{{ formatDisplayQty(item.quantity, itemsUnitMode, item.packQty) }}</text>
            </view>
            <view class="info-right">
              <text class="info-label">单价</text>
              <text class="info-value price">¥{{ formatAmount(formatDisplayPrice(item.salePrice, itemsUnitMode, item.packQty)) }}</text>
            </view>
          </view>
          <view class="info-line">
            <view class="info-left">
              <text class="info-label">已出</text>
              <text class="info-value">{{ formatDisplayQty(item.shippedQuantity, itemsUnitMode, item.packQty) }}</text>
            </view>
            <view class="info-right">
              <text class="info-label">剩余</text>
              <text class="info-value">{{ formatDisplayQty(item.remainingQuantity, itemsUnitMode, item.packQty) }}</text>
            </view>
          </view>
          <view class="info-line summary-line">
            <view class="info-left">
              <text class="info-label">总金额</text>
              <text class="info-value amount">¥{{ formatAmount(item.amount) }}</text>
            </view>
          </view>
        </view>
      </view>
    </view>

    <view class="info-card" v-if="planInfo.createBy || planInfo.submitBy || planInfo.auditBy">
      <view class="card-title">操作记录</view>
      <view class="info-body">
        <view v-if="planInfo.createBy" class="info-row">
          <u-icon name="man" size="20" color="#86909C" />
          <text class="label">创建人</text>
          <text class="value">{{ planInfo.createBy }}</text>
          <text class="value time">{{ formatTime(planInfo.createTime) }}</text>
        </view>
        <view v-if="planInfo.submitBy" class="info-row">
          <u-icon name="arrow-up" size="20" color="#86909C" />
          <text class="label">提交人</text>
          <text class="value">{{ planInfo.submitBy }}</text>
          <text class="value time">{{ formatTime(planInfo.submitTime) }}</text>
        </view>
        <view v-if="planInfo.auditBy" class="info-row">
          <u-icon name="checkmark" size="20" color="#86909C" />
          <text class="label">审核人</text>
          <text class="value">{{ planInfo.auditBy }}</text>
          <text class="value time">{{ formatTime(planInfo.auditTime) }}</text>
        </view>
        <view v-if="planInfo.auditRemark" class="info-row">
          <u-icon name="chat" size="20" color="#86909C" />
          <text class="label">审核备注</text>
          <text class="value remark-text">{{ planInfo.auditRemark }}</text>
        </view>
      </view>
    </view>

    <view class="info-card" v-if="planStockOuts.length > 0">
      <view class="section-header">
        <view class="card-title">出库记录</view>
        <text class="item-count">{{ planStockOuts.length }}条</text>
      </view>
      <view v-for="(item, idx) in planStockOuts" :key="idx" class="item-card clickable" @click="goStockOutDetail(item)">
        <view class="item-header">
          <text class="item-name">{{ item.stockOutNo || '-' }}</text>
          <view class="stockout-status" :class="'stockout-' + item.status">{{ getStockOutStatusLabel(item.status) }}</view>
        </view>
        <view class="item-body">
          <view class="info-line">
            <view class="info-left">
              <text class="info-label">数量</text>
              <text class="info-value">{{ item.totalQuantity || 0 }}</text>
            </view>
            <view class="info-right">
              <text class="info-label">金额</text>
              <text class="info-value price">¥{{ formatAmount(item.totalAmount) }}</text>
            </view>
          </view>
          <view class="info-line">
            <view class="info-left">
              <text class="info-label">时间</text>
              <text class="info-value">{{ formatTime(item.createTime) }}</text>
            </view>
          </view>
        </view>
      </view>
    </view>

    <view class="action-section" v-if="showActions">
      <view class="action-btns">
        <u-button v-if="canEdit && checkPermi('business:plan:edit')" type="primary" plain text="编辑" @click="goEdit"></u-button>
        <u-button v-if="canSubmitAudit && checkPermi('business:plan:submitAudit')" type="warning" text="提交审核" @click="handleSubmitAudit"></u-button>
        <u-button v-if="canAuditPass && checkPermi('business:plan:audit')" type="success" text="审核通过" @click="handleAuditPass"></u-button>
        <u-button v-if="canAuditReject && checkPermi('business:plan:audit')" type="error" plain text="审核驳回" @click="handleAuditReject"></u-button>
        <u-button v-if="canToggleStatus && checkPermi('business:plan:edit')" :type="planInfo.status === '0' ? 'error' : 'success'" plain :text="planInfo.status === '0' ? '停用' : '启用'" @click="handleToggleStatus"></u-button>
        <u-button v-if="canCloseAudit && checkPermi('business:plan:closeAudit')" type="warning" plain text="关闭审核" @click="handleCloseAudit"></u-button>
        <u-button v-if="canDelete && checkPermi('business:plan:remove')" type="error" plain text="删除" @click="handleDelete"></u-button>
      </view>
    </view>

    <u-popup :show="showRejectPopup" mode="center" round="16" @close="showRejectPopup = false">
      <view class="reject-content">
        <view class="reject-title">驳回原因</view>
        <view class="reject-input-box">
          <textarea class="reject-textarea" v-model="rejectReason" placeholder="请输入驳回原因" placeholder-class="field-placeholder" :maxlength="200" auto-height></textarea>
        </view>
        <view class="reject-actions">
          <u-button type="info" plain text="取消" @click="showRejectPopup = false"></u-button>
          <u-button type="error" text="确认驳回" @click="confirmReject"></u-button>
        </view>
      </view>
    </u-popup>

  </view>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { onShow } from '@dcloudio/uni-app'
import { getPlan, delPlan, submitAuditPlan, auditPlan, changePlanStatus, closeAuditPlan } from '@/api/business/plan'
import { listStockOut } from '@/api/wms/stockOut'
import { checkPermi } from '@/utils/permission'
import { useDictStore } from '@/store/modules/dict'

const dictStore = useDictStore()
const planInfo = ref({})
const planItems = ref([])
// 配赠明细单位显示模式：默认主单位（整），可切副单位（拆）
const itemsUnitMode = ref('1')
// 配赠明细/关联订单选项卡：两者都有时分 tab 展示，默认停在配赠明细
const detailTab = ref('items')
const hasBothTabs = computed(() => planInfo.value.planType === '2' && (planInfo.value.orders || []).length > 0 && planItems.value.length > 0)
const planStockOuts = ref([])
const planId = ref(null)
const showRejectPopup = ref(false)
const rejectReason = ref('')

const canEdit = computed(() => {
  const s = planInfo.value.auditStatus
  return s === '0' || s === '4'
})

const canDelete = computed(() => {
  const s = planInfo.value.auditStatus
  return s === '0' || s === '4'
})

const canSubmitAudit = computed(() => {
  const s = planInfo.value.auditStatus
  return s === '0' || s === '4'
})

const canAuditPass = computed(() => planInfo.value.auditStatus === '1')
const canAuditReject = computed(() => planInfo.value.auditStatus === '1')
const canToggleStatus = computed(() => planInfo.value.auditStatus === '2')
// 关闭审核：已审核/已完成的方案可关闭，回到已驳回后可修改并重新提交
const canCloseAudit = computed(() => {
  const s = planInfo.value.auditStatus
  return s === '2' || s === '3'
})
const showActions = computed(() => canEdit.value || canDelete.value || canSubmitAudit.value || canAuditPass.value || canAuditReject.value || canToggleStatus.value || canCloseAudit.value)

function getAuditStatusLabel(status) {
  const map = { '0': '草稿', '1': '待审核', '2': '已审核', '3': '已完成', '4': '已驳回' }
  return map[String(status)] || '未知'
}

function getStockOutStatusLabel(status) {
  const map = { '0': '待确认', '1': '已确认(待发货)', '2': '已发货', '3': '已完成' }
  return map[String(status)] || '未知'
}

function formatAmount(val) {
  const num = parseFloat(val)
  if (isNaN(num)) return '0.00'
  return num.toFixed(2)
}

function formatDateRange(start, end) {
  if (!start && !end) return '-'
  const s = start ? start.substring(0, 10) : ''
  const e = end ? end.substring(0, 10) : ''
  if (s && e) return s + ' ~ ' + e
  return s || e
}

function formatTime(time) {
  if (!time) return ''
  return String(time).substring(0, 16)
}

// 副单位数量转回显示单位（主单位时除以packQty）
function formatDisplayQty(qty, unitType, packQty) {
  const n = Number(qty) || 0
  const pk = Number(packQty) > 0 ? Number(packQty) : 1
  if (String(unitType) === '1' && pk > 1) {
    return Math.round(n / pk * 100) / 100
  }
  return n
}
// 副单位价转回显示价（主单位时乘以packQty）
function formatDisplayPrice(price, unitType, packQty) {
  const p = Number(price) || 0
  const pk = Number(packQty) > 0 ? Number(packQty) : 1
  if (String(unitType) === '1' && pk > 1) {
    return Math.round(p * pk * 100) / 100
  }
  return p
}

// 单位名称按显示模式取货品字典：整→主单位名（如盒），拆→副单位名（如支）
function itemUnitName(item) {
  const isMain = itemsUnitMode.value === '1'
  const dictType = isMain ? 'biz_product_unit' : 'biz_product_spec'
  const dictValue = item.product ? (isMain ? item.product.unit : item.product.spec) : ''
  const name = (dictValue ? dictStore.getDictLabel(dictType, dictValue) : '') || item.spec || '-'
  return name + (isMain ? '（整）' : '（拆）')
}

async function loadDetail() {
  if (!planId.value) return
  try {
    uni.showLoading({ title: '加载中...' })
    // 单位字典（主/副单位名显示用），异步加载后模板自动刷新
    dictStore.loadDict('biz_product_unit')
    dictStore.loadDict('biz_product_spec')
    const response = await getPlan(planId.value)
    const data = response.data || response
    planInfo.value = data
    planItems.value = data.items || []
    // 出库记录（出货单直接挂方案，可分批多单）
    try {
      const outRes = await listStockOut({ planId: planId.value, pageNum: 1, pageSize: 50 })
      planStockOuts.value = outRes.data?.rows || outRes.rows || []
    } catch (e) {
      console.error('加载出库记录失败:', e)
    }
  } catch (e) {
    console.error('加载方案详情失败:', e)
    uni.showToast({ title: '加载失败', icon: 'none' })
  } finally { uni.hideLoading() }
}

function goEdit() {
  uni.navigateTo({ url: `/pages/business/plan/form?mode=edit&id=${planId.value}` })
}

// 关闭审核：方案回到已驳回状态，可修改后重新提交审核
function handleCloseAudit() {
  uni.showModal({
    title: '提示',
    content: '关闭后方案回到已驳回状态，可修改后重新提交审核。确认关闭审核？',
    success: async (res) => {
      if (res.confirm) {
        try {
          await closeAuditPlan(planId.value)
          uni.showToast({ title: '已关闭审核', icon: 'success' })
          loadDetail()
        } catch (e) {
          uni.showToast({ title: e?.msg || e?.message || '操作失败', icon: 'none' })
        }
      }
    }
  })
}

function handleSubmitAudit() {
  uni.showModal({ title: '提示', content: '确认提交审核?', success: async (res) => {
    if (res.confirm) {
      try {
        await submitAuditPlan(planId.value)
        uni.showToast({ title: '提交成功', icon: 'success' })
        loadDetail()
      } catch (e) { console.error('提交审核失败:', e) }
    }
  }})
}

function handleAuditPass() {
  uni.showModal({ title: '提示', content: '确认审核通过?', success: async (res) => {
    if (res.confirm) {
      try {
        await auditPlan({ planId: planId.value, passed: true })
        uni.showToast({ title: '审核通过', icon: 'success' })
        loadDetail()
      } catch (e) { console.error('审核失败:', e) }
    }
  }})
}

function handleAuditReject() {
  rejectReason.value = ''
  showRejectPopup.value = true
}

async function confirmReject() {
  if (!rejectReason.value.trim()) { uni.showToast({ title: '请输入驳回原因', icon: 'none' }); return }
  try {
    await auditPlan({ planId: planId.value, passed: false, auditRemark: rejectReason.value })
    uni.showToast({ title: '已驳回', icon: 'success' })
    showRejectPopup.value = false
    loadDetail()
  } catch (e) { console.error('驳回失败:', e) }
}

function handleToggleStatus() {
  const newStatus = planInfo.value.status === '0' ? '1' : '0'
  const text = newStatus === '0' ? '启用' : '停用'
  uni.showModal({ title: '提示', content: `确认${text}该方案?`, success: async (res) => {
    if (res.confirm) {
      try {
        await changePlanStatus(planId.value, newStatus)
        uni.showToast({ title: `${text}成功`, icon: 'success' })
        loadDetail()
      } catch (e) { console.error('状态变更失败:', e) }
    }
  }})
}

function handleDelete() {
  uni.showModal({
    title: '提示',
    content: '确认删除该方案？删除后不可恢复',
    success: async (res) => {
      if (res.confirm) {
        try {
          await delPlan(planInfo.value.planId)
          uni.showToast({ title: '删除成功', icon: 'success' })
          setTimeout(() => {
            const pages = getCurrentPages()
            if (pages.length > 1) uni.navigateBack()
            else uni.redirectTo({ url: '/pages/business/plan/index' })
          }, 1500)
        } catch (e) {
          uni.showToast({ title: '删除失败', icon: 'none' })
        }
      }
    }
  })
}

function goStockOutDetail(item) {
  uni.navigateTo({ url: `/pages/wms/shipment/detail?id=${item.stockOutId}` })
}

onMounted(() => {
  const pages = getCurrentPages()
  const options = pages[pages.length - 1].options || {}
  planId.value = options.id ? parseInt(options.id) : null
  loadDetail()
})

onShow(() => {
  if (planId.value) loadDetail()
})
</script>

<style lang="scss" scoped>
page { background-color: #F5F7FA; }
.detail-container { min-height: 100vh; padding: 24rpx; padding-bottom: 180rpx; }
.card-header-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20rpx; padding-bottom: 20rpx; border-bottom: 1rpx solid #F2F3F5; }
.header-left-row { display: flex; align-items: center; gap: 12rpx; min-width: 0; }
.plan-no { font-size: 30rpx; font-weight: 600; color: #1D2129; }
.plan-type-tag { padding: 4rpx 12rpx; border-radius: 6rpx; font-size: 20rpx; flex-shrink: 0;
  &.prepaid { background: #E8F0FE; color: #3D6DF7; }
  &.order { background: #FFF7E8; color: #FF8C00; }
}
.status-tag { padding: 6rpx 16rpx; border-radius: 6rpx; font-size: 22rpx; font-weight: 500; flex-shrink: 0;
  &.status-0 { background: #F2F3F5; color: #86909C; }
  &.status-1 { background: #E8F0FE; color: #3D6DF7; }
  &.status-2 { background: #E8FFEA; color: #00B42A; }
  &.status-3 { background: #F0E8FF; color: #8B5CF6; }
  &.status-4 { background: #FFECE8; color: #F53F3F; }
}

.info-card { background: #fff; border-radius: 16rpx; padding: 28rpx; margin-bottom: 24rpx; box-shadow: 0 4rpx 20rpx rgba(0, 0, 0, 0.05); }
.detail-tabs { display: flex; background: #fff; border-radius: 16rpx; margin-bottom: 24rpx; box-shadow: 0 4rpx 20rpx rgba(0, 0, 0, 0.05); overflow: hidden;
  .detail-tab { flex: 1; display: flex; flex-direction: column; align-items: center; padding: 24rpx 0 18rpx;
    .detail-tab-text { font-size: 28rpx; color: #86909C; }
    .detail-tab-line { width: 48rpx; height: 6rpx; border-radius: 3rpx; background: transparent; margin-top: 10rpx; }
    &.active {
      .detail-tab-text { color: #3D6DF7; font-weight: 600; }
      .detail-tab-line { background: #3D6DF7; }
    }
  }
}
.order-list { display: flex; flex-direction: column; gap: 16rpx; }
.order-card { background: #F7F8FA; border-radius: 12rpx; padding: 16rpx 20rpx; }
.order-row { display: flex; justify-content: space-between; align-items: center; gap: 12rpx;
  &.sub { margin-top: 8rpx; font-size: 22rpx; color: #86909C; }
  .order-no { font-size: 26rpx; color: #1D2129; font-weight: 500; flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .order-amount { font-size: 26rpx; color: #FF6B35; font-weight: 500; flex-shrink: 0; }
}
.card-title { font-size: 30rpx; font-weight: 600; color: #1D2129; margin-bottom: 20rpx; }
.section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20rpx; }
.item-count { font-size: 22rpx; color: #86909C; background: #F5F7FA; padding: 4rpx 16rpx; border-radius: 4rpx; }
.unit-mode-tabs { display: flex; gap: 16rpx; margin: -4rpx 0 20rpx; }
.unit-mode-btn { flex: 1; text-align: center; padding: 12rpx 0; font-size: 26rpx; color: #4E5969; background: #F5F7FA; border: 1rpx solid #EEF0F3; border-radius: 12rpx; }
.unit-mode-btn.active { color: #3D6DF7; background: rgba(61, 109, 247, 0.08); border-color: #3D6DF7; font-weight: 600; }

.info-body { display: flex; flex-direction: column; gap: 10rpx; }
.info-row { display: flex; align-items: center; gap: 10rpx;
  .u-icon { flex-shrink: 0; }
  &.amount-row { margin-top: 4rpx; padding-top: 8rpx; }
}
.label { font-size: 26rpx; color: #86909C; min-width: 80rpx; }
.value { font-size: 27rpx; color: #1D2129; flex: 1;
  &.amount { color: #FF6B35; font-weight: 600; font-size: 30rpx; }
  &.amount-warning { color: #F53F3F; font-weight: 600; }
  &.time { font-size: 24rpx; color: #86909C; flex: none; }
  &.remark-text { word-break: break-all; }
}

.item-card { padding: 20rpx 0; border-bottom: 1rpx solid #F2F3F5; &:last-child { border-bottom: none; }
  &.clickable { &:active { background: #F5F7FA; } }
}
.item-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12rpx;
  .item-index { font-size: 26rpx; color: #86909C; font-weight: 500; margin-right: 8rpx; }
  .item-name { font-size: 27rpx; color: #1D2129; font-weight: 500; flex: 1; }
}
.item-body { display: flex; flex-direction: column; gap: 10rpx; padding-left: 32rpx; }
.info-line { display: flex; align-items: center; justify-content: space-between; font-size: 25rpx; line-height: 1.6;
  .info-left { display: flex; align-items: center; gap: 8rpx; flex: 1; }
  .info-right { display: flex; align-items: center; gap: 8rpx; flex-shrink: 0; margin-left: auto; }
  .info-label { color: #86909C; white-space: nowrap; font-size: 24rpx; }
  .info-value { color: #4E5969; font-size: 25rpx;
    &.price { color: #FF6B35; font-weight: 500; }
    &.amount { color: #FF6B35; font-weight: 600; }
  }
  &.summary-line { margin-top: 4rpx; padding-top: 6rpx; }
}

.stockout-status { padding: 4rpx 12rpx; border-radius: 4rpx; font-size: 22rpx; font-weight: 500;
  &.stockout-0 { background: #FFF7E8; color: #FF7D00; }
  &.stockout-1 { background: #E8F0FE; color: #3D6DF7; }
  &.stockout-2 { background: #E8FFEA; color: #00B42A; }
  &.stockout-3 { background: #F0E8FF; color: #8B5CF6; }
  &.stockout-4 { background: #FFECE8; color: #F53F3F; }
}

.action-section { position: fixed; left: 24rpx; right: 24rpx; bottom: 40rpx; background: #fff; border-radius: 16rpx; padding: 20rpx; box-shadow: 0 -4rpx 20rpx rgba(0, 0, 0, 0.08); z-index: 100; }
.action-btns { display: flex; gap: 16rpx; flex-wrap: wrap;
  .u-button { flex: 1; min-width: 140rpx; }
}

.reject-content { padding: 30rpx; background: #fff; border-radius: 16rpx; width: 600rpx; }
.reject-title { font-size: 32rpx; font-weight: 600; color: #1D2129; margin-bottom: 20rpx; text-align: center; }
.reject-input-box { background: #F7F8FA; border-radius: 12rpx; padding: 16rpx 20rpx; margin-bottom: 24rpx; }
.reject-textarea { width: 100%; min-height: 160rpx; font-size: 28rpx; color: #1D2129; line-height: 1.6; }
.reject-actions { display: flex; gap: 20rpx; .u-button { flex: 1; } }
</style>
