<template>
  <view class="edit-container">
    <view class="customer-info" v-if="orderInfo.customerName">
      <view class="info-row">
        <u-icon name="account-fill" size="18" color="#3D6DF7"></u-icon>
        <text class="customer-name">{{ orderInfo.customerName }}</text>
        <text class="order-no">{{ orderInfo.orderNo }}</text>
      </view>
      <view class="info-row">
        <u-icon name="map" size="14" color="#86909C"></u-icon>
        <text class="store-name">{{ orderInfo.enterpriseName || '' }}{{ orderInfo.enterpriseName && orderInfo.storeName ? ' · ' : '' }}{{ orderInfo.storeName || '' }}</text>
      </view>
    </view>

    <view class="form-panel">
      <view class="section-title-row">
        <u-icon name="gift-fill" size="16" color="#3D6DF7"></u-icon>
        <text class="section-label">套餐名称</text>
      </view>
      <input class="package-name-input" type="text" v-model="editForm.packageName" placeholder="请输入套餐名称" />
    </view>

    <view class="form-panel">
      <view class="section-title-row">
        <u-icon name="clock" size="16" color="#3D6DF7"></u-icon>
        <text class="section-label">开单时间</text>
      </view>
      <view class="time-picker-row" :class="{ 'time-disabled': !allowTimeModify }" @click="allowTimeModify && (showTimePicker = true)">
        <text class="time-display">{{ editForm.orderTime || '点击选择时间' }}</text>
        <u-icon name="lock" size="14" color="#86909C" v-if="!allowTimeModify"></u-icon>
        <u-icon name="arrow-right" size="14" color="#86909C" v-else></u-icon>
      </view>
    </view>
    <u-datetime-picker v-model="timePickerValue" :show="showTimePicker" mode="datetime" @confirm="onTimeConfirm" @cancel="showTimePicker = false" />

    <view class="items-section">
      <view class="section-header">
        <view class="section-title-row">
          <u-icon name="list" size="16" color="#3D6DF7"></u-icon>
          <text class="section-label">品项列表</text>
        </view>
        <view class="add-item-btn" @click="addItemRow">
          <u-icon name="plus-circle-fill" size="15" color="#3D6DF7"></u-icon>
          <text class="add-item-text">添加品项</text>
        </view>
      </view>

      <view v-for="(item, index) in editItems" :key="index" class="item-card">
        <view class="item-card-header">
          <view class="item-index-wrap">
            <u-icon name="edit-pen" size="13" color="#3D6DF7"></u-icon>
            <text class="item-index">品项 {{ index + 1 }}</text>
          </view>
          <view class="item-delete" @click="removeItem(index)" v-if="editItems.length > 1">
            <u-icon name="trash" size="14" color="#F56C6C"></u-icon>
            <text class="delete-text">删除</text>
          </view>
        </view>
        <view class="item-form">
          <view class="form-row">
            <text class="form-label">名称</text>
            <input class="form-input" type="text" v-model="item.productName" placeholder="搜索卡项" @focus="openCardItemSearch(index)" readonly />
            <u-icon name="search" size="16" color="#86909C" @click="openCardItemSearch(index)"></u-icon>
          </view>
          <view class="form-row payment-details-section">
            <text class="form-label">付款方式</text>
            <view class="payment-details-list">
              <view v-for="(detail, dIdx) in item.paymentDetails" :key="dIdx" class="payment-detail-item">
                <view class="detail-method-tag" :class="'tag-' + detail.method">
                  <text>{{ getPaymentDetailLabel(detail) }}</text>
                </view>
                <input class="detail-amount-input" type="digit" v-model="detail.amount" placeholder="0.00" @input="onPaymentDetailInput(index)" />
                <view class="detail-delete" @click="item.paymentDetails.splice(dIdx, 1); onPaymentDetailInput(index)" v-if="item.paymentDetails.length > 1">
                  <u-icon name="close" size="12" color="#F56C6C"></u-icon>
                </view>
              </view>
              <view class="add-detail-row" v-if="getAvailableMethods(item).length > 0">
                <view class="add-detail-btn" v-for="m in getAvailableMethods(item)" :key="m.value" @click="addPaymentMethod(index, m.value)">
                  <u-icon name="plus-circle" size="11" color="#3D6DF7"></u-icon>
                  <text class="add-detail-text">{{ m.label }}</text>
                </view>
              </view>
            </view>
          </view>
          <view class="form-row">
            <text class="form-label">次数</text>
            <input class="form-input" type="number" v-model="item.quantity" placeholder="1" @input="onQuantityInput(index)" :disabled="!quantityEditable" />
          </view>
          <view class="form-row">
            <text class="form-label">成交金额</text>
            <input class="form-input" type="digit" v-model="item.dealAmount" placeholder="0.00" @input="onDealAmountInput(index)" :disabled="!dealAmountEditable" />
          </view>
          <view class="form-row readonly">
            <text class="form-label">单次价</text>
            <text class="form-value auto-hint">¥{{ calcUnitPrice(item) }}</text>
          </view>
          <view class="form-row readonly amount-summary-row">
            <text class="form-label">实付/欠款</text>
            <view class="amount-summary-values">
              <text class="amount-paid">¥{{ getDetailPaidAmount(item).toFixed(2) }}</text>
              <text class="amount-divider" v-if="allowOwed">/</text>
              <text class="amount-owed" v-if="allowOwed" :class="{ 'has-owed': getDetailOwedAmount(item) > 0 }">¥{{ getDetailOwedAmount(item).toFixed(2) }}</text>
            </view>
          </view>
        </view>
      </view>
    </view>

    <view class="summary-section">
      <view class="summary-title-row">
        <u-icon name="red-packet-fill" size="16" color="#FF6B35"></u-icon>
        <text class="summary-title">费用合计</text>
      </view>
      <view class="summary-body">
        <view class="summary-item">
          <text class="summary-label">成交</text>
          <text class="summary-value">¥{{ totalDealAmount.toFixed(2) }}</text>
        </view>
        <view class="summary-divider"></view>
        <view class="summary-item">
          <text class="summary-label">实付</text>
          <text class="summary-value paid">¥{{ totalPaidAmount.toFixed(2) }}</text>
        </view>
        <view class="summary-divider" v-if="totalOwedAmount > 0"></view>
        <view class="summary-item" v-if="totalOwedAmount > 0">
          <text class="summary-label">欠款</text>
          <text class="summary-value owed">¥{{ totalOwedAmount.toFixed(2) }}</text>
        </view>
      </view>
    </view>

    <view class="form-panel">
      <view class="section-title-row">
        <u-icon name="account" size="16" color="#3D6DF7"></u-icon>
        <text class="section-label">门店成交人</text>
      </view>
      <input class="package-name-input" type="text" v-model="editForm.storeDealer" placeholder="请输入门店成交人（选填）" />
    </view>

    <view class="form-panel">
      <view class="section-title-row">
        <u-icon name="chat" size="16" color="#86909C"></u-icon>
        <text class="section-label">顾客反馈</text>
      </view>
      <u-textarea v-model="editForm.customerFeedback" placeholder="请输入顾客反馈（选填）" count :maxlength="500" height="70" :customStyle="{ background: '#F7F8FA', borderRadius: '8rpx', fontSize: '26rpx' }"></u-textarea>
    </view>

    <view class="submit-bar">
      <u-button type="primary" text="保存修改" :loading="submitting" @click="submitEdit" :customStyle="{ borderRadius: '12rpx', height: '84rpx' }"></u-button>
    </view>

    <!-- 卡项搜索弹窗 -->
    <u-popup :show="showCardItemSearch" mode="bottom" round="16" @close="closeCardItemSearch">
      <view class="card-item-search-popup">
        <view class="popup-header">
          <text class="popup-title">选择卡项</text>
          <view class="popup-close" @click="closeCardItemSearch">
            <u-icon name="close" size="20" color="#86909C"></u-icon>
          </view>
        </view>
        <view class="popup-body">
          <view class="search-bar">
            <u-search v-model="cardItemKeyword" placeholder="搜索卡项名称" :showAction="false" @search="doSearchCardItem" @change="onCardItemKeywordChange"></u-search>
          </view>
          <view class="card-item-list">
            <view v-for="ci in cardItemSearchResults" :key="ci.cardItemId" class="card-item-option" @click="selectCardItem(ci)">
              <view class="card-item-info">
                <text class="card-item-name">{{ ci.cardItemName }}</text>
                <text class="card-item-meta">{{ ci.defaultQuantity || 1 }}次 · ¥{{ ci.suggestedPrice || 0 }}</text>
              </view>
              <u-icon name="plus-circle" size="22" color="#3D6DF7"></u-icon>
            </view>
            <u-empty v-if="cardItemSearchResults.length === 0 && cardItemKeyword" mode="search" text="未找到卡项" :marginTop="20"></u-empty>
          </view>
        </view>
      </view>
    </u-popup>
  </view>
</template>

<script setup>
/**
 * @description 订单编辑页 - 仅开单订单且双审核关闭时可编辑
 * @description 回显订单品项/付款方式/金额，支持增删改品项后重新提交（updateSalesOrder）
 */
import { ref, reactive, computed, onMounted } from 'vue'
import { onLoad } from '@dcloudio/uni-app'
import { getSalesOrder, updateSalesOrder } from '@/api/business/salesOrder'
import { searchCardItem, listCardItem } from '@/api/business/cardItem'
import { getConfigKey } from '@/api/system/config'
import { usePaymentMethod } from '@/composables/usePaymentMethod'
import { checkPermi } from '@/utils/permission'

const orderInfo = ref({})
const editItems = ref([])
const submitting = ref(false)
const orderId = ref(null)

const editForm = reactive({ orderId: null, packageName: '', storeDealer: '', customerFeedback: '', orderTime: '' })

/* 配置开关 */
const quantityEditable = ref(true)
const dealAmountEditable = ref(true)
const allowOwed = ref(true)
const allowTimeModify = ref(true)

/* 开单时间选择 */
const showTimePicker = ref(false)
const timePickerValue = ref(Date.now())

/* 卡项搜索 */
const showCardItemSearch = ref(false)
const cardItemSearchIndex = ref(-1)
const cardItemKeyword = ref('')
const cardItemSearchResults = ref([])
let cardItemSearchTimer = null

/** 付款方式：统一从字典 biz_payment_method 加载（后台可调整） */
const { paymentMethods: orderPaymentMethods, loadPaymentMethods, getPaymentMethodName: dictPaymentMethodName } = usePaymentMethod()

/* ===== 合计 ===== */
const totalDealAmount = computed(() => editItems.value.reduce((sum, i) => sum + (parseFloat(i.dealAmount) || 0), 0))
const totalPaidAmount = computed(() => editItems.value.reduce((sum, i) => sum + getDetailPaidAmount(i), 0))
const totalOwedAmount = computed(() => totalDealAmount.value - totalPaidAmount.value)

/* ===== 工具函数 ===== */
function getPaymentMethodName(method) {
  return dictPaymentMethodName(method) || '-'
}

function calcUnitPrice(item) {
  const qty = parseInt(item.quantity) || 0
  const deal = parseFloat(item.dealAmount) || 0
  if (qty <= 0) return '0.00'
  return (deal / qty).toFixed(2)
}

function getDetailPaidAmount(item) {
  return (item.paymentDetails || []).reduce((sum, d) => sum + (parseFloat(d.amount) || 0), 0)
}
function getDetailOwedAmount(item) {
  return (parseFloat(item.dealAmount) || 0) - getDetailPaidAmount(item)
}
function getAvailableMethods(item) {
  const details = item.paymentDetails || []
  const cardCount = details.filter(d => d.method === 'card').length
  // 耗卡最多3个（固定槽位1-3，对应合作门店不同卡种的消耗）；现金、赠送各限一行
  return (orderPaymentMethods.value || []).filter(m => {
    if (m.value === 'card') return cardCount < 3
    return !details.some(d => d.method === m.value)
  })
}
function addPaymentMethod(index, method) {
  if (!editItems.value[index].paymentDetails) {
    editItems.value[index].paymentDetails = []
  }
  const details = editItems.value[index].paymentDetails
  const entry = { method, amount: 0 }
  if (method === 'card') {
    // 固定槽位：优先占用最小空闲槽位，删除行后槽位释放可再补（导出按槽位对列）
    const used = details.filter(d => d.method === 'card').map(d => Number(d.slot))
    let slot = 1
    while (used.includes(slot)) slot++
    entry.slot = slot
  }
  details.push(entry)
}

// 付款明细行标签：耗卡按固定槽位显示耗卡1/耗卡2/耗卡3，与导出列一一对应
function getPaymentDetailLabel(detail) {
  if (detail.method === 'card') return '耗卡' + (detail.slot || '')
  return getPaymentMethodName(detail.method)
}

// 耗卡固定槽位归一化：无槽位旧数据按出现顺序补1-3，保证展示与导出列对位一致
function normalizeDetailSlots(details) {
  const used = new Set(details.filter(d => d.method === 'card' && d.slot).map(d => Number(d.slot)))
  details.forEach(d => {
    if (d.method === 'card' && !d.slot) {
      let slot = 1
      while (used.has(slot)) slot++
      d.slot = slot
      used.add(slot)
    }
  })
  return details
}

/** 次数变化：按单次价重算成交金额（对齐 Web onQuantityChange） */
function onQuantityInput(index) {
  const item = editItems.value[index]
  const qty = parseInt(item.quantity) || 1
  item.dealAmount = Math.round((parseFloat(item.unitPrice) || 0) * qty * 100) / 100
  if (item.paymentDetails.length === 1 && item.paymentDetails[0].method === 'cash') {
    item.paymentDetails[0].amount = item.dealAmount
  }
}

/** 成交金额变化：重算单次价（对齐 Web onDealAmountChange） */
function onDealAmountInput(index) {
  const item = editItems.value[index]
  const qty = parseInt(item.quantity) || 1
  item.unitPrice = Math.round((parseFloat(item.dealAmount) || 0) / qty * 100) / 100
  if (item.paymentDetails.length === 1 && item.paymentDetails[0].method === 'cash') {
    item.paymentDetails[0].amount = parseFloat(item.dealAmount) || 0
  }
}

/** 付款明细金额变化：不允许欠款时自动补足首行金额（对齐 Web onPaymentDetailChange） */
function onPaymentDetailInput(index) {
  const item = editItems.value[index]
  if (!allowOwed.value) {
    const paid = getDetailPaidAmount(item)
    const deal = parseFloat(item.dealAmount) || 0
    if (deal > paid && item.paymentDetails.length > 0) {
      item.paymentDetails[0].amount = (parseFloat(item.paymentDetails[0].amount) || 0) + (deal - paid)
    }
  }
}

function onTimeConfirm(e) {
  const ts = Number(e.value)
  const d = new Date(ts)
  const pad = n => String(n).padStart(2, '0')
  editForm.orderTime = `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`
  showTimePicker.value = false
}

/* ===== 品项增删 ===== */
function addItemRow() {
  editItems.value.push({ cardItemId: null, productName: '', quantity: 1, dealAmount: 0, unitPrice: 0, paymentDetails: [{ method: 'cash', amount: 0 }] })
}
function removeItem(index) {
  editItems.value.splice(index, 1)
}

/* ===== 卡项搜索 ===== */
function openCardItemSearch(index) {
  cardItemSearchIndex.value = index
  cardItemKeyword.value = ''
  showCardItemSearch.value = true
  loadDefaultCardItems()
}
function closeCardItemSearch() {
  showCardItemSearch.value = false
  cardItemSearchIndex.value = -1
}
function onCardItemKeywordChange() {
  if (cardItemSearchTimer) clearTimeout(cardItemSearchTimer)
  cardItemSearchTimer = setTimeout(() => { doSearchCardItem() }, 500)
}
async function loadDefaultCardItems() {
  try {
    const res = await listCardItem({ pageNum: 1, pageSize: 20 })
    const data = res.data || res
    cardItemSearchResults.value = data.rows || data || []
  } catch (e) { console.error('加载卡项列表失败:', e) }
}
async function doSearchCardItem() {
  if (!cardItemKeyword.value) {
    await loadDefaultCardItems()
    return
  }
  try {
    const res = await searchCardItem(cardItemKeyword.value)
    cardItemSearchResults.value = res.data || []
  } catch (e) { console.error('搜索卡项失败:', e) }
}
function selectCardItem(cardItem) {
  const index = cardItemSearchIndex.value
  if (index >= 0 && index < editItems.value.length) {
    const item = editItems.value[index]
    item.cardItemId = cardItem.cardItemId
    item.productName = cardItem.cardItemName
    item.quantity = cardItem.defaultQuantity || 1
    item.dealAmount = parseFloat(cardItem.suggestedPrice) || 0
    item.unitPrice = item.quantity > 0 ? Math.round(item.dealAmount / item.quantity * 100) / 100 : 0
    if (item.paymentDetails.length > 0) {
      item.paymentDetails[0].amount = item.dealAmount
    } else {
      item.paymentDetails = [{ method: 'cash', amount: item.dealAmount }]
    }
  }
  closeCardItemSearch()
}

/* ===== 配置加载 ===== */
async function loadConfig() {
  try {
    const [qtyRes, dealRes, owedRes, timeRes] = await Promise.all([
      getConfigKey('biz.sales.packageQuantityEditable'),
      getConfigKey('biz.sales.packageDealAmountEditable'),
      getConfigKey('biz.sales.allowOwed'),
      getConfigKey('biz.sales.allowTimeModify')
    ])
    quantityEditable.value = qtyRes.data !== 'false'
    dealAmountEditable.value = dealRes.data !== 'false'
    allowOwed.value = owedRes.data !== 'false'
    allowTimeModify.value = timeRes.data !== 'false'
  } catch (e) {
    // 读取失败时使用默认值（全部可编辑，允许欠款）
  }
}

/* ===== 解析品项付款明细（JSON字符串或回退单方式，对齐 Web parseItemPaymentDetails） ===== */
function parseItemPaymentDetails(item) {
  const raw = item.paymentDetails || item.payment_details
  if (raw) {
    try {
      const arr = typeof raw === 'string' ? JSON.parse(raw) : raw
      if (Array.isArray(arr) && arr.length > 0) {
        return normalizeDetailSlots(arr.map(d => {
          const entry = { method: d.method, amount: parseFloat(d.amount) || 0 }
          if (d.method === 'card' && d.slot) entry.slot = Number(d.slot)
          return entry
        }))
      }
    } catch (e) { /* 解析失败走兜底 */ }
  }
  const method = item.paymentMethod || item.payment_method || 'cash'
  const paid = parseFloat(item.paidAmount ?? item.paid_amount) || 0
  return normalizeDetailSlots([{ method, amount: paid }])
}

/* ===== 加载订单 ===== */
async function loadOrder(id) {
  uni.showLoading({ title: '加载中', mask: true })
  try {
    const res = await getSalesOrder(id)
    const order = res.data ?? res ?? {}
    orderInfo.value = order
    editForm.orderId = order.orderId
    editForm.packageName = order.packageName || order.package_name || ''
    editForm.storeDealer = order.storeDealer || order.store_dealer || ''
    editForm.customerFeedback = order.customerFeedback || order.customer_feedback || ''
    editForm.orderTime = order.createTime || order.create_time || ''
    timePickerValue.value = editForm.orderTime ? new Date(editForm.orderTime.replace(/-/g, '/')).getTime() : Date.now()
    editItems.value = (order.items || []).map(i => ({
      cardItemId: i.cardItemId ?? i.card_item_id ?? null,
      productName: i.productName || i.product_name || '',
      quantity: i.quantity || 1,
      dealAmount: parseFloat(i.dealAmount ?? i.deal_amount) || 0,
      unitPrice: parseFloat(i.unitPrice ?? i.unit_price) || 0,
      paymentDetails: parseItemPaymentDetails(i)
    }))
    if (editItems.value.length === 0) {
      addItemRow()
    }
  } catch (e) {
    uni.$u.toast('加载订单失败')
  } finally {
    uni.hideLoading()
  }
}

/* ===== 提交 ===== */
async function submitEdit() {
  if (editItems.value.length === 0) {
    return uni.$u.toast('请添加品项')
  }
  const hasEmpty = editItems.value.some(i => !i.productName)
  if (hasEmpty) {
    return uni.$u.toast('请选择品项')
  }
  const hasInvalid = editItems.value.some(i => (parseFloat(i.dealAmount) || 0) <= 0)
  if (hasInvalid) {
    return uni.$u.toast('请填写成交金额')
  }
  if (!allowOwed.value) {
    const hasOwed = editItems.value.some(i => getDetailOwedAmount(i) > 0.01)
    if (hasOwed) {
      return uni.$u.toast('系统配置不允许欠款，实付必须等于成交金额')
    }
  }
  submitting.value = true
  try {
    await updateSalesOrder({
      orderId: editForm.orderId,
      packageName: editForm.packageName,
      storeDealer: editForm.storeDealer,
      customerFeedback: editForm.customerFeedback,
      orderTime: editForm.orderTime || '',
      items: editItems.value.map(i => ({
        cardItemId: i.cardItemId,
        productName: i.productName,
        quantity: parseInt(i.quantity) || 1,
        dealAmount: parseFloat(i.dealAmount) || 0,
        unitPrice: parseFloat(i.unitPrice) || 0,
        paymentDetails: i.paymentDetails.map(d => {
          const entry = { method: d.method, amount: parseFloat(d.amount) || 0 }
          if (d.method === 'card' && d.slot) entry.slot = Number(d.slot)
          return entry
        })
      }))
    })
    uni.$u.toast('修改成功')
    setTimeout(() => { uni.navigateBack() }, 600)
  } catch (e) {
    console.error('修改订单失败:', e)
  } finally {
    submitting.value = false
  }
}

onLoad((options) => {
  orderId.value = options.orderId || ''
  loadConfig()
  loadPaymentMethods()
  if (orderId.value) {
    loadOrder(orderId.value)
  }
})
</script>

<style lang="scss" scoped>
page { background-color: #F5F6F8; }
.edit-container { padding: 16rpx 24rpx calc(30rpx + env(safe-area-inset-bottom));
  :deep(.u-popup) { flex: none !important; }
}

.customer-info { padding: 16rpx 24rpx; background: #fff; border-radius: 10rpx; margin-bottom: 14rpx; border: 1rpx solid #EDEEF2; }
.info-row { display: flex; align-items: center; gap: 10rpx; margin-bottom: 6rpx; &:last-child { margin-bottom: 0; } }
.customer-name { font-size: 30rpx; font-weight: 600; color: #1D2129; }
.order-no { font-size: 24rpx; color: #86909C; margin-left: auto; }
.store-name { font-size: 24rpx; color: #86909C; }

.form-panel { background: #fff; border-radius: 10rpx; padding: 18rpx 20rpx; margin-bottom: 14rpx; border: 1rpx solid #EDEEF2; }
.section-title-row { display: flex; align-items: center; gap: 8rpx; margin-bottom: 10rpx; }
.section-label { font-size: 26rpx; font-weight: 600; color: #1D2129; }
.package-name-input { width: 100%; height: 60rpx; background: #F7F8FA; border-radius: 8rpx; padding: 0 18rpx; font-size: 27rpx; color: #1D2129; box-sizing: border-box; }

.items-section { margin-bottom: 14rpx; }
.section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12rpx; }
.add-item-btn { display: flex; align-items: center; gap: 6rpx; padding: 8rpx 16rpx; background: #EEF2FF; border-radius: 8rpx; }
.add-item-text { font-size: 24rpx; color: #3D6DF7; font-weight: 500; }

.item-card { background: #fff; border-radius: 10rpx; padding: 16rpx 18rpx; margin-bottom: 12rpx; border: 1rpx solid #EDEEF2; }
.item-card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10rpx; padding-bottom: 8rpx; border-bottom: 1rpx solid #F5F6F7; }
.item-index-wrap { display: flex; align-items: center; gap: 6rpx; }
.item-index { font-size: 25rpx; font-weight: 600; color: #1D2129; }
.item-delete { display: flex; align-items: center; gap: 4rpx; padding: 6rpx 12rpx; background: #FEF2F2; border-radius: 6rpx; }
.delete-text { font-size: 22rpx; color: #F56C6C; }

.item-form { display: flex; flex-direction: column; gap: 8rpx; }
.form-row { display: flex; align-items: center; gap: 12rpx; min-height: 56rpx; background: #FAFBFC; border-radius: 6rpx; padding: 0 12rpx; }

.payment-details-section { flex-direction: column; align-items: stretch; padding: 12rpx; }
.payment-details-list { flex: 1; }
.payment-detail-item { display: flex; align-items: center; gap: 8rpx; padding: 8rpx 12rpx; background: #F7F8FA; border-radius: 8rpx; margin-bottom: 6rpx; }
.detail-method-tag { padding: 4rpx 14rpx; border-radius: 20rpx; font-size: 22rpx; font-weight: 500; width: 96rpx; text-align: center; background: #E8F0FE; color: #3D6DF7; }
.detail-method-tag.tag-cash { background: #FFF7E8; color: #FF7D00; }
.detail-method-tag.tag-card { background: #E8FFEA; color: #00B42A; }
.detail-method-tag.tag-gift { background: #F2F3F5; color: #86909C; }
.detail-amount-input { flex: 1; height: 48rpx; padding: 0 16rpx; background: #fff; border-radius: 6rpx; font-size: 26rpx; border: 1rpx solid #E5E6EB; text-align: right; }
.detail-delete { width: 36rpx; height: 36rpx; display: flex; align-items: center; justify-content: center; background: #FFF1F0; border-radius: 50%; }
.add-detail-row { display: flex; flex-wrap: wrap; gap: 12rpx; margin-top: 4rpx; }
.add-detail-btn { display: flex; align-items: center; gap: 4rpx; padding: 6rpx 12rpx; background: #fff; border: 1rpx dashed #3D6DF7; border-radius: 20rpx; }
.add-detail-text { font-size: 22rpx; color: #3D6DF7; }

.amount-summary-row { background: #FAFBFC; }
.amount-summary-values { flex: 1; display: flex; align-items: center; justify-content: flex-end; gap: 8rpx; }
.amount-paid { font-size: 28rpx; font-weight: 700; color: #00B42A; }
.amount-divider { color: #C9CDD4; font-size: 24rpx; }
.amount-owed { font-size: 28rpx; font-weight: 700; color: #86909C; }
.amount-owed.has-owed { color: #F53F3F; }

.time-picker-row { display: flex; align-items: center; justify-content: space-between; padding: 16rpx 24rpx; background: #F7F8FA; border-radius: 8rpx; margin-top: 12rpx; }
.time-picker-row.time-disabled { opacity: 0.6; }
.time-display { font-size: 28rpx; color: #1D2129; }
.form-label { font-size: 24rpx; color: #86909C; width: 120rpx; min-width: 120rpx; white-space: nowrap; }
.form-input { flex: 1; height: 56rpx; background: #F7F8FA; border-radius: 6rpx; padding: 0 16rpx; font-size: 26rpx; color: #1D2129; text-align: right; box-sizing: border-box; }
.form-value { flex: 1; font-size: 26rpx; color: #1D2129; font-weight: 500; text-align: right; display: flex; align-items: center; justify-content: flex-end; gap: 4rpx; }
.auto-hint { color: #4E5969 !important; font-weight: 400; }

.summary-section { background: #fff; border-radius: 10rpx; padding: 16rpx 20rpx; margin-bottom: 14rpx; border: 1rpx solid #EDEEF2; }
.summary-title-row { display: flex; align-items: center; gap: 8rpx; margin-bottom: 12rpx; }
.summary-title { font-size: 26rpx; font-weight: 600; color: #1D2129; }
.summary-body { display: flex; align-items: center; gap: 0; }
.summary-item { flex: 1; text-align: center; padding: 8rpx 0; }
.summary-divider { width: 1rpx; height: 36rpx; background: #F2F3F5; }
.summary-label { font-size: 22rpx; color: #86909C; display: block; margin-bottom: 4rpx; }
.summary-value { font-size: 28rpx; font-weight: 700; color: #1D2129; display: block; }
.summary-value.paid { color: #00B42A; }
.summary-value.owed { color: #F53F3F; }

.submit-bar { margin-top: 16rpx; }

.card-item-search-popup { background: #fff; border-radius: 20rpx 20rpx 0 0; max-height: 80vh; }
.card-item-search-popup .popup-header { display: flex; justify-content: space-between; align-items: center; padding: 28rpx; border-bottom: 1rpx solid #F2F3F5; }
.popup-title { font-size: 30rpx; font-weight: 600; color: #1D2129; }
.popup-close { padding: 8rpx; }
.card-item-search-popup .popup-body { padding: 20rpx 28rpx; max-height: 60vh; overflow-y: auto; }
.search-bar { margin-bottom: 16rpx; }
.card-item-list { display: flex; flex-direction: column; gap: 12rpx; }
.card-item-option { display: flex; justify-content: space-between; align-items: center; padding: 20rpx 24rpx; background: #F7F8FA; border-radius: 12rpx; }
.card-item-info { display: flex; flex-direction: column; gap: 6rpx; flex: 1; }
.card-item-name { font-size: 28rpx; font-weight: 600; color: #1D2129; }
.card-item-meta { font-size: 24rpx; color: #86909C; }
</style>
