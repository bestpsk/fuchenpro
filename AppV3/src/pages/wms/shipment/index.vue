<template>
  <view class="shipment-container">
    <WarehouseSelector @change="handleWarehouseChange" />
    <view class="search-section">
      <view class="search-box">
        <u-icon name="search" size="16" color="#86909C"></u-icon>
        <input class="search-input" type="text" v-model="queryParams.keyword" placeholder="搜索出库单号/企业名称" placeholder-class="search-placeholder" confirm-type="search" @input="onSearchInput" @confirm="handleSearch" />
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
          <view class="form-label">出库状态</view>
          <view class="form-options">
            <view v-for="item in statusOptions" :key="item.value" class="option-tag" :class="{ active: queryParams.status === item.value }" @click="queryParams.status = queryParams.status === item.value ? '' : item.value">{{ item.label }}</view>
          </view>
        </view>
        <view class="form-item">
          <view class="form-label">配送方式</view>
          <view class="form-options">
            <view v-for="item in shipTypeOptions" :key="item.value" class="option-tag" :class="{ active: queryParams.shipType === item.value }" @click="queryParams.shipType = queryParams.shipType === item.value ? '' : item.value">{{ item.label }}</view>
          </view>
        </view>
        <view class="popup-actions">
          <u-button type="info" plain text="重置" @click="resetFilter"></u-button>
          <u-button type="primary" text="确定" @click="confirmFilter"></u-button>
        </view>
      </view>
    </u-popup>

    <scroll-view scroll-y class="list-scroll" @scrolltolower="loadMore" refresher-enabled :refresher-triggered="refreshing" @refresherrefresh="onPullDownRefresh">
      <view v-if="stockOutList.length > 0" class="card-list">
        <view v-for="item in stockOutList" :key="item.stockOutId" class="shipment-card" @click="goDetail(item)">
          <view class="card-header">
            <u-icon name="car-fill" size="15" color="#3D6DF7" style="margin-right: 8rpx; flex-shrink: 0;" />
            <text class="shipment-no">{{ item.stockOutNo || '-' }}</text>
            <view class="source-tag" :class="{ plan: item.planId }">{{ getSourceLabel(item) }}</view>
            <view class="status-badge" :class="'status-' + String(item.status)">{{ getStatusLabel(item.status) }}</view>
            <view v-if="String(item.financeAuditStatus) === '1'" class="status-badge" style="background: #FFF3E8; color: #FF7D00">待财务审核</view>
            <view v-else-if="String(item.financeAuditStatus) === '3'" class="status-badge" style="background: #FFECE8; color: #F53F3F">财务驳回</view>
          </view>
          <view class="card-body">
            <view class="info-row">
              <text class="info-value enterprise">{{ item.enterpriseName || '-' }}</text>
            </view>
            <view class="info-row">
              <view class="info-item">
                <text class="info-label">发货方式</text>
                <text class="info-value">{{ getShipTypeLabel(item.shipType) }}</text>
              </view>
              <view class="info-item">
                <text class="info-label">数量</text>
                <text class="info-value">{{ item.totalQuantity || 0 }}</text>
              </view>
              <view class="info-item">
                <text class="info-label">金额</text>
                <text class="info-value amount">¥{{ formatAmount(item.totalAmount) }}</text>
              </view>
            </view>
            <view class="info-row">
              <text class="info-time">{{ formatTime(item.createTime) }}</text>
            </view>
          </view>
          <view class="card-actions" v-if="hasActions(item)" @click.stop>
            <view v-if="canFinanceAudit(item)" class="action-tag confirm" @click.stop="handleFinanceAudit(item, 'pass')">财务通过</view>
            <view v-if="canFinanceAudit(item)" class="action-tag delete" @click.stop="handleFinanceAudit(item, 'reject')">财务驳回</view>
            <view v-if="canConfirm(item)" class="action-tag confirm" @click.stop="handleConfirm(item)">确认出库</view>
            <view v-if="canCancelConfirm(item)" class="action-tag cancel" @click.stop="handleCancelConfirm(item)">取消确认</view>
            <view v-if="canShip(item)" class="action-tag ship" @click.stop="handleShip(item)">发货</view>
            <view v-if="canConfirmReceipt(item)" class="action-tag receipt" @click.stop="handleConfirmReceipt(item)">确认收货</view>
            <view v-if="canCancelShip(item)" class="action-tag cancel" @click.stop="handleCancelShip(item)">取消发货</view>
            <view v-if="canWriteOff(item)" class="action-tag ship" @click.stop="handleWriteOff(item)">核销</view>
            <view v-if="canEdit(item)" class="action-tag edit" @click.stop="goEdit(item)">编辑</view>
            <view v-if="canDelete(item)" class="action-tag delete" @click.stop="handleDelete(item)">删除</view>
          </view>
        </view>
      </view>
      <u-empty v-else-if="!loading" mode="data" text="暂无出库数据" :marginTop="100"></u-empty>
      <u-loadmore :status="loadStatus" :loading-text="'加载中...'" :loadmore-text="'上拉加载更多'" :nomore-text="'没有更多了'" :marginTop="20" />
    </scroll-view>

    <u-popup :show="showShipPopup" mode="bottom" round="16" @close="showShipPopup = false">
      <view class="drawer-content">
        <view class="drawer-handle"></view>
        <view class="drawer-header">
          <view v-if="showLogisticsView" class="drawer-back" @click="showLogisticsView = false"><u-icon name="arrow-left" size="20" color="#4E5969"></u-icon></view>
          <text class="drawer-title">{{ showLogisticsView ? '选择物流公司' : '填写物流信息' }}</text>
          <view class="drawer-close" @click="showShipPopup = false"><u-icon name="close" size="20" color="#86909C"></u-icon></view>
        </view>
        <!-- 物流信息表单 -->
        <scroll-view v-if="!showLogisticsView" scroll-y class="drawer-body">
          <view class="popup-field">
            <view class="popup-field-label">发货方式</view>
            <view class="ship-type-options">
              <view class="ship-type-item" :class="{ active: shipForm.shipTypeIndex === 0 }" @click="shipForm.shipTypeIndex = 0">自提</view>
              <view class="ship-type-item" :class="{ active: shipForm.shipTypeIndex === 1 }" @click="shipForm.shipTypeIndex = 1">物流</view>
            </view>
          </view>
          <view v-if="shipForm.shipTypeIndex === 1">
            <view class="popup-field">
              <view class="popup-field-label">收货人</view>
              <view class="popup-input-box">
                <input class="popup-input" type="text" v-model="shipForm.contactPerson" placeholder="请输入收货人" placeholder-class="field-placeholder" />
              </view>
            </view>
            <view class="popup-field">
              <view class="popup-field-label">联系电话</view>
              <view class="popup-input-box">
                <input class="popup-input" type="text" v-model="shipForm.contactPhone" placeholder="请输入联系电话" placeholder-class="field-placeholder" />
              </view>
            </view>
            <view class="popup-field">
              <view class="popup-field-label">收货地址</view>
              <view class="popup-input-box">
                <input class="popup-input" type="text" v-model="shipForm.shippingAddress" placeholder="请输入收货地址" placeholder-class="field-placeholder" />
              </view>
            </view>
            <view class="popup-field">
              <view class="popup-field-label">物流公司</view>
              <view class="form-picker" @click="showLogisticsView = true">{{ shipForm.logisticsCompany || '请选择物流公司' }}</view>
            </view>
            <view class="popup-field">
              <view class="popup-field-label">物流单号</view>
              <view class="popup-input-box">
                <input class="popup-input" type="text" v-model="shipForm.logisticsNo" placeholder="请输入物流单号" placeholder-class="field-placeholder" />
              </view>
            </view>
          </view>
          <view class="popup-field">
            <view class="popup-field-label">发货凭证</view>
            <view class="image-upload">
              <view class="upload-item" v-for="(img, idx) in shipForm.shipmentImages" :key="idx">
                <image :src="img" mode="aspectFill" @click="previewImage(img)" />
                <view class="remove-btn" @click="removeImage(idx)">×</view>
              </view>
              <view class="upload-add" @click="chooseImage" v-if="shipForm.shipmentImages.length < 5">
                <text>+</text>
              </view>
            </view>
          </view>
          <view class="popup-field">
            <view class="popup-field-label">备注</view>
            <textarea v-model="shipForm.remark" placeholder="请输入备注" class="form-textarea" />
          </view>
        </scroll-view>
        <!-- 物流公司选择列表 -->
        <scroll-view v-else scroll-y class="drawer-body">
          <view class="logistics-list-item" :class="{ active: shipForm.logisticsCompany === item }" v-for="(item, idx) in logisticsCompanyOptions" :key="idx" @click="onSelectLogistics(item)">
            <text>{{ item }}</text>
            <u-icon v-if="shipForm.logisticsCompany === item" name="checkmark" color="#3D6DF7" size="36rpx"></u-icon>
          </view>
          <view class="logistics-list-empty" v-if="logisticsCompanyOptions.length === 0">
            <text>暂无物流公司数据</text>
          </view>
        </scroll-view>
        <view class="drawer-actions" v-if="!showLogisticsView">
          <u-button type="info" plain text="取消" @click="showShipPopup = false"></u-button>
          <u-button type="primary" text="确认发货" @click="confirmShip"></u-button>
        </view>
      </view>
    </u-popup>

    <u-popup :show="showConfirmWarehousePicker" mode="bottom" round="16" @close="showConfirmWarehousePicker = false">
      <view class="picker-content">
        <view class="picker-header">
          <text class="picker-title">选择出库仓库</text>
          <view class="picker-close" @click="showConfirmWarehousePicker = false"><u-icon name="close" size="20" color="#86909C"></u-icon></view>
        </view>
        <picker :range="confirmWarehouseNames" @change="onConfirmWarehouseChange">
          <view class="warehouse-picker-list">
            <view v-for="(w, idx) in confirmWarehouseList" :key="w.warehouseId" class="warehouse-picker-item" @click="onConfirmWarehouseChange({ detail: { value: idx } })">
              <text>{{ w.warehouseName }}</text>
            </view>
          </view>
        </picker>
      </view>
    </u-popup>

    <!-- 服务出库核销：按明细行填核销数量（与 web 端 stockOut/index.vue 核销弹窗对齐） -->
    <u-popup :show="showWriteoffPopup" mode="bottom" round="16" @close="showWriteoffPopup = false">
      <view class="picker-content">
        <view class="picker-header">
          <text class="picker-title">服务出库核销</text>
          <view class="picker-close" @click="showWriteoffPopup = false"><u-icon name="close" size="20" color="#86909C"></u-icon></view>
        </view>
        <scroll-view scroll-y class="writeoff-body">
          <view class="writeoff-row" v-for="r in writeoffRows" :key="r.itemId">
            <view class="writeoff-info">
              <text class="writeoff-name">{{ r.productName }}</text>
              <text class="writeoff-sub">出库 {{ r.quantity }}，已核销 {{ r.writeoffQuantity || 0 }}</text>
            </view>
            <view class="writeoff-stepper">
              <view class="stepper-btn" @click="stepWriteoff(r, -1)">−</view>
              <input class="stepper-input" type="number" v-model="r.writeoffInput" />
              <view class="stepper-btn" @click="stepWriteoff(r, 1)">+</view>
            </view>
          </view>
          <view v-if="writeoffRows.length === 0" class="writeoff-empty">暂无明细</view>
        </scroll-view>
        <view class="popup-actions">
          <u-button type="info" plain text="取消" @click="showWriteoffPopup = false"></u-button>
          <u-button type="primary" text="提交核销" :loading="writeoffSubmitting" @click="submitWriteOff"></u-button>
        </view>
      </view>
    </u-popup>

    <!-- 新增入口（与 web 端出库管理工具栏对齐）：新增出库 / 从方案出货 -->
    <view class="fab-btn" v-if="checkPermi('wms:stockOut:add')" @click="showAddAction = true">
      <u-icon name="plus" size="28" color="#fff"></u-icon>
    </view>

    <u-action-sheet :show="showAddAction" :actions="addActions" title="选择操作" round="16" @select="onAddActionSelect" @close="showAddAction = false"></u-action-sheet>
  </view>
</template>

<script setup>
import { ref, reactive, onMounted, computed, onUnmounted } from 'vue'
import { onShow } from '@dcloudio/uni-app'
import { listStockOut, getStockOut, delStockOut, confirmStockOut, cancelConfirmStockOut, shipStockOut, cancelShipStockOut, confirmReceipt, financeAuditStockOut, writeOffStockOut } from '@/api/wms/stockOut'
import { getDicts } from '@/api/system/dictData'
import { listWarehouse } from '@/api/wms/warehouse'
import { checkPermi } from '@/utils/permission'
import { useWarehouse } from '@/composables/useWarehouse'
import WarehouseSelector from '@/components/WarehouseSelector/index.vue'
import { getToken } from '@/utils/auth'
import config from '@/config'

const { currentWarehouseId, warehouseList, loadWarehouses } = useWarehouse()

const stockOutList = ref([])
const loading = ref(false)
const refreshing = ref(false)
const loadStatus = ref('loadmore')
const showFilter = ref(false)
const showShipPopup = ref(false)
const showLogisticsView = ref(false)
const currentShipItem = ref(null)
const shipSubmitting = ref(false)
const shipForm = ref({ logisticsCompany: '', logisticsNo: '', shipTypeIndex: 1, shipmentImages: [], remark: '' })
const showConfirmWarehousePicker = ref(false)
const confirmWarehouseList = ref([])
const confirmingStockOutId = ref(null)
const confirmWarehouseNames = computed(() => confirmWarehouseList.value.map(w => w.warehouseName))
const confirmWarehouseIndex = ref(0)
const logisticsCompanyOptions = ref([])

// 服务出库核销（与 web 端一致：按明细行填核销数量）
const showWriteoffPopup = ref(false)
const writeoffRows = ref([])
const writeoffSubmitting = ref(false)
const currentWriteoffItem = ref(null)

let searchTimer = null
onUnmounted(() => { clearTimeout(searchTimer) })

const hasActiveFilters = computed(() => (queryParams.status !== '' && queryParams.status !== undefined) || (queryParams.shipType !== '' && queryParams.shipType !== undefined))

const queryParams = reactive({ pageNum: 1, pageSize: 10, keyword: '', status: '', shipType: '', warehouseId: '' })

const statusOptions = ref([
  { label: '待确认', value: '0' },
  { label: '已确认(待发货)', value: '1' },
  { label: '已发货', value: '2' },
  { label: '已完成', value: '3' }
])

const shipTypeOptions = ref([
  { label: '无需发货', value: '0' },
  { label: '自提', value: '1' },
  { label: '物流', value: '2' }
])

function getStatusLabel(status) {
  const map = { '0': '待确认', '1': '已确认(待发货)', '2': '已发货', '3': '已完成' }
  return map[String(status)] || '未知'
}

function getShipTypeLabel(shipType) {
  const map = { '0': '无需发货', '1': '自提', '2': '物流' }
  return map[String(shipType)] || '-'
}

function formatAmount(val) {
  const num = parseFloat(val)
  if (isNaN(num)) return '0.00'
  return num.toFixed(2)
}

function formatTime(time) {
  if (!time) return ''
  return String(time).substring(0, 16)
}

// 按钮可见性与 web 端 stockOut/index.vue 对齐（后端均有校验兜底，前端条件一致避免"能点但报错"）
function canConfirm(item) { return String(item.status) === '0' && !['1', '3'].includes(String(item.financeAuditStatus)) && checkPermi('wms:stockOut:confirm') }
function getSourceLabel(item) {
  if (item.planId) return '方案出货'
  return '手动创建'
}
function canCancelConfirm(item) { return (String(item.status) === '1' || (String(item.status) === '3' && String(item.shipType) === '0')) && checkPermi('wms:stockOut:confirm') }
function canShip(item) { return String(item.status) === '1' && String(item.stockOutType) !== '5' && checkPermi('wms:stockOut:ship') }
function canConfirmReceipt(item) { return String(item.status) === '2' && checkPermi('wms:stockOut:receipt') }
function canEdit(item) { return String(item.status) === '0' && (!item.planId || String(item.stockOutType) === '5' || String(item.financeAuditStatus) === '3') && checkPermi('wms:stockOut:edit') }
function canFinanceAudit(item) { return String(item.status) === '0' && String(item.financeAuditStatus) === '1' && checkPermi('wms:stockOut:financeAudit') }
function canDelete(item) { return String(item.status) === '0' && checkPermi('wms:stockOut:remove') }
function canWriteOff(item) { return String(item.stockOutType) === '5' && String(item.status) !== '0' && checkPermi('wms:stockOut:confirm') }
// 取消发货：已发货（物流在途）/自提完成可撤回到待发货；服务出库无发货流程不适用
function canCancelShip(item) { return String(item.stockOutType) !== '5' && (String(item.status) === '2' || (String(item.status) === '3' && String(item.shipType) === '1')) && checkPermi('wms:stockOut:ship') }
function hasActions(item) { return canFinanceAudit(item) || canConfirm(item) || canCancelConfirm(item) || canShip(item) || canConfirmReceipt(item) || canCancelShip(item) || canEdit(item) || canDelete(item) || canWriteOff(item) }

/** 服务出库核销：拉明细后按行填核销数量（web 端 handleWriteOff 同款） */
function handleWriteOff(item) {
  currentWriteoffItem.value = item
  getStockOut(item.stockOutId).then(res => {
    const data = res.data || res
    writeoffRows.value = (data.items || []).map(it => ({
      itemId: it.itemId,
      productName: it.productName,
      quantity: it.quantity,
      writeoffQuantity: it.writeoffQuantity || 0,
      writeoffInput: String(it.writeoffQuantity || 0)
    }))
    showWriteoffPopup.value = true
  }).catch(e => {
    console.error('加载核销明细失败:', e)
    uni.showToast({ title: e?.msg || e?.message || '加载明细失败', icon: 'none' })
  })
}
function stepWriteoff(r, delta) {
  const max = Number(r.quantity) || 0
  let v = Number(r.writeoffInput) || 0
  v = Math.max(0, Math.min(max, v + delta))
  r.writeoffInput = String(v)
}
function submitWriteOff() {
  if (writeoffSubmitting.value) return
  // 输入钳制到 [0, 出库数量]，防手工输入越界
  const items = writeoffRows.value.map(r => {
    const max = Number(r.quantity) || 0
    let v = Math.floor(Number(r.writeoffInput) || 0)
    v = Math.max(0, Math.min(max, v))
    return { itemId: r.itemId, writeoffQuantity: v }
  })
  writeoffSubmitting.value = true
  writeOffStockOut(currentWriteoffItem.value.stockOutId, items).then(() => {
    uni.showToast({ title: '核销成功', icon: 'success' })
    showWriteoffPopup.value = false
    onPullDownRefresh()
  }).catch(e => {
    console.error('核销失败:', e)
    uni.showToast({ title: e?.msg || e?.message || '核销失败', icon: 'none' })
  }).finally(() => {
    writeoffSubmitting.value = false
  })
}

/** 出货财务审核（预付方案超预付款出货单）：通过后方可确认出库，驳回后修改将自动重新待审 */
function handleFinanceAudit(item, action) {
  uni.showModal({
    title: '提示',
    content: action === 'pass' ? '确认财务审核通过该出货单？通过后方可确认出库。' : '确认驳回该出货单？驳回后修改出货单将自动重新进入待审核。',
    success: async (res) => {
      if (!res.confirm) return
      try {
        await financeAuditStockOut(item.stockOutId, { action })
        uni.showToast({ title: action === 'pass' ? '财务审核通过' : '已驳回', icon: 'success' })
        onPullDownRefresh()
      } catch (e) {
        console.error('财务审核失败:', e)
        uni.showToast({ title: e?.msg || e?.message || '操作失败', icon: 'none' })
      }
    }
  })
}

async function getList(isRefresh = false) {
  if (loading.value) return
  loading.value = true
  if (isRefresh) { queryParams.pageNum = 1; loadStatus.value = 'loadmore' }
  try {
    const params = { pageNum: queryParams.pageNum, pageSize: queryParams.pageSize }
    if (queryParams.status !== '' && queryParams.status !== undefined) params.status = queryParams.status
    if (queryParams.shipType !== '' && queryParams.shipType !== undefined) params.shipType = queryParams.shipType
    if (queryParams.keyword) params.keyword = queryParams.keyword
    if (currentWarehouseId.value) params.warehouseId = currentWarehouseId.value
    const response = await listStockOut(params)
    const data = response.data || response
    const list = data.rows || data.items || []
    const total = data.total || 0
    stockOutList.value = isRefresh ? list : [...stockOutList.value, ...list]
    loadStatus.value = stockOutList.value.length >= total ? 'nomore' : 'loadmore'
  } catch (e) {
    console.error('获取出库列表失败:', e)
    // 加载失败回退 pageNum（loadMore 已先自增），避免下次上拉跳页漏数据
    if (!isRefresh && queryParams.pageNum > 1) { queryParams.pageNum--; loadStatus.value = 'loadmore' }
    else loadStatus.value = 'error'
  }
  finally { loading.value = false; refreshing.value = false }
}

function loadMore() { if (loading.value || loadStatus.value === 'nomore') return; loadStatus.value = 'loading'; queryParams.pageNum++; getList() }
function onPullDownRefresh() { refreshing.value = true; getList(true) }
function handleSearch() { getList(true) }
function onSearchInput() { if (searchTimer) clearTimeout(searchTimer); searchTimer = setTimeout(() => handleSearch(), 500) }
function clearKeyword() { queryParams.keyword = ''; handleSearch() }
function toggleFilter() { showFilter.value = !showFilter.value }
function resetFilter() { queryParams.status = ''; queryParams.shipType = '' }
function confirmFilter() { showFilter.value = false; getList(true) }

function goDetail(item) {
  uni.navigateTo({ url: `/pages/wms/shipment/detail?id=${item.stockOutId}` })
}

// 新增入口：新增出库 / 从方案出货（与 web 端出库管理「新增」「从方案出货」按钮对齐）
const showAddAction = ref(false)
const addActions = [
  { name: '新增出库（手工创建出库单）', mode: 'add' },
  { name: '从方案出货（按方案分批出货生成出库单）', mode: 'plan' }
]
function onAddActionSelect(item) {
  showAddAction.value = false
  uni.navigateTo({ url: item.mode === 'add' ? '/pages/wms/shipment/edit?mode=add' : '/pages/business/plan/prepare' })
}

function goEdit(item) {
  uni.navigateTo({ url: `/pages/wms/shipment/edit?id=${item.stockOutId}` })
}

function handleConfirm(item) {
  if (!item.warehouseId) {
    // 出库单未指定仓库，弹出仓库选择
    confirmingStockOutId.value = item.stockOutId
    loadConfirmWarehouses()
    return
  }
  uni.showModal({ title: '提示', content: '确认出库后将减少库存数量，是否继续？', success: async (res) => {
    if (res.confirm) {
      try {
        await confirmStockOut(item.stockOutId)
        uni.showToast({ title: '确认出库成功', icon: 'success' })
        getList(true)
      } catch (e) { console.error('确认出库失败:', e) }
    }
  }})
}

async function loadConfirmWarehouses() {
  try {
    const res = await listWarehouse({ status: '0' })
    confirmWarehouseList.value = res.rows || res.data || []
    if (confirmWarehouseList.value.length > 0) {
      showConfirmWarehousePicker.value = true
    } else {
      uni.showToast({ title: '暂无可用仓库', icon: 'none' })
    }
  } catch (e) {
    uni.showToast({ title: '加载仓库失败', icon: 'none' })
  }
}

function onConfirmWarehouseChange(e) {
  const idx = e.detail.value
  const warehouse = confirmWarehouseList.value[idx]
  if (!warehouse) return
  showConfirmWarehousePicker.value = false
  uni.showModal({ title: '提示', content: `确认从【${warehouse.warehouseName}】出库？`, success: async (res) => {
    if (res.confirm) {
      try {
        await confirmStockOut(confirmingStockOutId.value, warehouse.warehouseId)
        uni.showToast({ title: '确认出库成功', icon: 'success' })
        getList(true)
      } catch (e) { console.error('确认出库失败:', e) }
    }
  }})
}

function handleCancelConfirm(item) {
  uni.showModal({
    title: '提示',
    content: '确认取消出库？取消后将恢复库存',
    success: async (res) => {
      if (res.confirm) {
        try {
          await cancelConfirmStockOut(item.stockOutId)
          uni.showToast({ title: '取消确认成功', icon: 'success' })
          getList(true)
        } catch (e) { console.error('取消确认失败:', e) }
      }
    }
  })
}

function handleShip(item) {
  currentShipItem.value = item
  shipForm.value = {
    logisticsCompany: '', logisticsNo: '',
    // 默认物流发货；自提出库单带出自提
    shipTypeIndex: String(item.shipType) === '1' ? 0 : 1,
    shipmentImages: [], remark: '',
    // 收货信息直接带出出库单快照（统一出货时选择/填写），可微调
    contactPerson: item.contactPerson || '',
    contactPhone: item.contactPhone || '',
    shippingAddress: item.shippingAddress || ''
  }
  showLogisticsView.value = false
  showShipPopup.value = true
}

async function confirmShip() {
  if (shipSubmitting.value) return
  if (shipForm.value.shipTypeIndex === 1) {
    if (!shipForm.value.logisticsCompany.trim()) { uni.showToast({ title: '请选择物流公司', icon: 'none' }); return }
    if (!shipForm.value.logisticsNo.trim()) { uni.showToast({ title: '请输入物流单号', icon: 'none' }); return }
  }
  shipSubmitting.value = true
  try {
    await shipStockOut(currentShipItem.value.stockOutId, {
      ship_type: String(shipForm.value.shipTypeIndex + 1),
      logistics_company: shipForm.value.logisticsCompany,
      logistics_no: shipForm.value.logisticsNo,
      shipment_images: JSON.stringify(shipForm.value.shipmentImages),
      remark: shipForm.value.remark,
      // 保存收货信息（发货时可微调，随出库单留痕）
      contact_person: shipForm.value.contactPerson || '',
      contact_phone: shipForm.value.contactPhone || '',
      shipping_address: shipForm.value.shippingAddress || ''
    })
    uni.showToast({ title: '发货成功', icon: 'success' })
    showShipPopup.value = false
    getList(true)
  } catch (e) { console.error('发货失败:', e) }
  finally { shipSubmitting.value = false }
}

function handleConfirmReceipt(item) {
  uni.showModal({ title: '提示', content: '确认已收货？', success: async (res) => {
    if (res.confirm) {
      try {
        await confirmReceipt(item.stockOutId)
        uni.showToast({ title: '确认收货成功', icon: 'success' })
        getList(true)
      } catch (e) { console.error('确认收货失败:', e) }
    }
  }})
}

function handleCancelShip(item) {
  uni.showModal({ title: '提示', content: '确定要取消发货吗？取消后出库单回到待发货，物流与收货信息将被清空（库存不受影响）', success: async (res) => {
    if (res.confirm) {
      try {
        await cancelShipStockOut(item.stockOutId)
        uni.showToast({ title: '已取消发货', icon: 'success' })
        getList(true)
      } catch (e) { console.error('取消发货失败:', e) }
    }
  }})
}

function handleDelete(item) {
  uni.showModal({ title: '提示', content: '确认删除该出库单？', success: async (res) => {
    if (res.confirm) {
      try {
        await delStockOut(item.stockOutId)
        uni.showToast({ title: '删除成功', icon: 'success' })
        getList(true)
      } catch (e) { console.error('删除失败:', e) }
    }
  }})
}

function handleShipTypeChange(e) {
  shipForm.value.shipTypeIndex = e.detail.value
}

function onSelectLogistics(item) {
  shipForm.value.logisticsCompany = item
  showLogisticsView.value = false
}

function chooseImage() {
  uni.chooseImage({
    count: 5 - shipForm.value.shipmentImages.length,
    success: (res) => {
      res.tempFilePaths.forEach(path => {
        uni.uploadFile({
          url: config.baseUrl + '/common/upload',
          filePath: path,
          name: 'file',
          header: { Authorization: 'Bearer ' + getToken() },
          success: (uploadRes) => {
            const data = JSON.parse(uploadRes.data)
            if (data.code === 200) {
              shipForm.value.shipmentImages.push(data.url || data.fileName)
            }
          }
        })
      })
    }
  })
}

function removeImage(idx) {
  shipForm.value.shipmentImages.splice(idx, 1)
}

function previewImage(url) {
  uni.previewImage({ urls: [url], current: url })
}

function handleWarehouseChange(warehouseId) {
  queryParams.warehouseId = warehouseId
  // 切换仓库必须整页刷新（含重复选择同一仓库），否则会把第 1 页数据追加进列表造成重复记录
  getList(true)
}

onMounted(async () => {
  await loadWarehouses()
  getList(true)
  getDicts('logistics_company').then(res => {
    logisticsCompanyOptions.value = (res.data || []).map(d => d.dictLabel)
  }).catch(() => { logisticsCompanyOptions.value = [] })
})

onShow(() => {
  loadWarehouses()
  getList(true)
})
</script>

<style lang="scss" scoped>
page { background-color: #F5F7FA; height: 100%; overflow: hidden; }
.shipment-container { display: flex; flex-direction: column; height: 100%; overflow: hidden; padding: 0 24rpx;
  :deep(.u-popup) { flex: none !important; }
}

.search-section { flex-shrink: 0; padding: 20rpx 0; }
.search-box { display: flex; align-items: center; background: #fff; border-radius: 36rpx; padding: 0 8rpx 0 28rpx; height: 72rpx; gap: 12rpx; box-sizing: border-box; box-shadow: 0 2rpx 8rpx rgba(61,109,247,0.06); }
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

.drawer-content { background: #fff; border-radius: 16rpx 16rpx 0 0; max-height: 80vh; display: flex; flex-direction: column; box-sizing: border-box; overflow: hidden; }
.drawer-handle { width: 64rpx; height: 8rpx; background: #E5E6EB; border-radius: 4rpx; margin: 16rpx auto 0; }
.drawer-header { display: flex; justify-content: space-between; align-items: center; padding: 24rpx 32rpx 16rpx; }
.drawer-title { font-size: 32rpx; font-weight: 600; color: #1D2129; flex: 1; text-align: center; }
.drawer-close { padding: 8rpx; }
.drawer-back { padding: 8rpx; margin-right: 8rpx; }
.drawer-body { flex: 1; padding: 0 32rpx; max-height: 55vh; box-sizing: border-box; }
.drawer-actions { display: flex; gap: 20rpx; padding: 20rpx 32rpx 40rpx; border-top: 1rpx solid #F2F3F5; box-sizing: border-box; .u-button { flex: 1; } }

.ship-type-options { display: flex; gap: 16rpx; margin-bottom: 16rpx; box-sizing: border-box; }
.ship-type-item { flex: 1; text-align: center; padding: 16rpx 0; border-radius: 12rpx; background: #F7F8FA; font-size: 28rpx; color: #4E5969; transition: all 0.2s;
  &.active { background: #E8F0FE; color: #3D6DF7; font-weight: 600; }
}

.logistics-list-item { display: flex; justify-content: space-between; align-items: center; padding: 24rpx 0; border-bottom: 1rpx solid #F2F3F5; font-size: 28rpx; color: #1D2129;
  &.active { color: #3D6DF7; font-weight: 500; }
}
.logistics-list-empty { padding: 60rpx 0; text-align: center; font-size: 26rpx; color: #86909C; }

.popup-field { margin-bottom: 8rpx; }
.popup-field-label { font-size: 26rpx; color: #4E5969; font-weight: 500; margin-bottom: 8rpx; }
.popup-input-box { background: #F7F8FA; border-radius: 12rpx; padding: 16rpx 20rpx; margin-bottom: 16rpx; box-sizing: border-box; }
.popup-input { width: 100%; font-size: 28rpx; color: #1D2129; height: 72rpx; }

.form-picker { background: #F7F8FA; border-radius: 12rpx; padding: 16rpx 20rpx; font-size: 28rpx; color: #1D2129; margin-bottom: 16rpx; box-sizing: border-box; }
.form-textarea { width: 100%; background: #F7F8FA; border-radius: 12rpx; padding: 16rpx 20rpx; font-size: 28rpx; color: #1D2129; min-height: 120rpx; box-sizing: border-box; }
.image-upload { display: flex; flex-wrap: wrap; gap: 16rpx; margin-bottom: 16rpx; }
.upload-item { position: relative; width: 140rpx; height: 140rpx; border-radius: 12rpx; overflow: hidden;
  image { width: 100%; height: 100%; }
  .remove-btn { position: absolute; top: 0; right: 0; width: 36rpx; height: 36rpx; background: rgba(0,0,0,0.5); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 24rpx; border-radius: 0 0 0 12rpx; }
}
.upload-add { width: 140rpx; height: 140rpx; border: 2rpx dashed #C9CDD4; border-radius: 12rpx; display: flex; align-items: center; justify-content: center;
  text { font-size: 48rpx; color: #C9CDD4; }
}

.list-scroll { flex: 1; overflow: hidden; padding: 12rpx 0; }
.card-list { display: flex; flex-direction: column; gap: 16rpx; }

.shipment-card { background: #fff; border-radius: 16rpx; padding: 28rpx 32rpx; transition: all 0.15s;
  &:active { transform: scale(0.985); background: #FAFBFC; }
}
.card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16rpx; }
.shipment-no { font-size: 28rpx; font-weight: 600; color: #1D2129; flex: 1; margin-right: 16rpx; }
.source-tag { padding: 4rpx 12rpx; border-radius: 8rpx; font-size: 20rpx; flex-shrink: 0; margin-right: 12rpx; background: #F2F3F5; color: #86909C;
  &.plan { background: #E8FFEA; color: #00B42A; }
}
.status-badge { padding: 4rpx 16rpx; border-radius: 20rpx; font-size: 22rpx; font-weight: 500; flex-shrink: 0;
  &.status-0 { background: #FFF7E8; color: #FF7D00; }
  &.status-1 { background: #E8F0FE; color: #3D6DF7; }
  &.status-2 { background: #e8f0fe; color: #3D6DF7; }
  &.status-3 { background: #F0E8FF; color: #8B5CF6; }
}

.card-body { display: flex; flex-direction: column; gap: 10rpx; }
.info-row { display: flex; gap: 32rpx; align-items: center; }
.info-item { display: flex; align-items: center; gap: 8rpx; flex: 1; }
.info-label { font-size: 24rpx; color: #86909C; flex-shrink: 0; }
.info-value { font-size: 26rpx; color: #1D2129;
  &.enterprise { font-size: 28rpx; font-weight: 500; }
  &.amount { color: #FF6B35; font-weight: 600; }
}
.info-time { font-size: 24rpx; color: #86909C; }

.card-actions { display: flex; flex-wrap: wrap; gap: 12rpx; margin-top: 16rpx; padding-top: 16rpx; border-top: 1rpx solid #F2F3F5; }
.action-tag { padding: 8rpx 20rpx; border-radius: 20rpx; font-size: 22rpx; font-weight: 500;
  &.confirm { background: #E8F8F0; color: #00B42A; }
  &.cancel { background: #FFF1E8; color: #FF7D00; }
  &.ship { background: #E8F0FE; color: #3D6DF7; }
  &.receipt { background: #F0E8FF; color: #8B5CF6; }
  &.edit { background: #FFF7E8; color: #FF7D00; }
  &.delete { background: #FFECE8; color: #F53F3F; }
}

.warehouse-picker-list { padding: 20rpx 0; }
.warehouse-picker-item { padding: 24rpx 30rpx; font-size: 28rpx; color: #1D2129; border-bottom: 1rpx solid #F2F3F5;
  &:active { background: #F5F7FA; }
}
.picker-content { padding: 30rpx; background: #fff; }
.picker-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20rpx; }
.picker-title { font-size: 32rpx; font-weight: 600; color: #1D2129; }
.picker-close { padding: 8rpx; }

/* 服务出库核销弹窗 */
.writeoff-body { max-height: 60vh; }
.writeoff-row { display: flex; justify-content: space-between; align-items: center; padding: 24rpx 0; border-bottom: 1rpx solid #F2F3F5; }
.writeoff-info { flex: 1; margin-right: 20rpx; }
.writeoff-name { display: block; font-size: 28rpx; color: #1D2129; }
.writeoff-sub { display: block; font-size: 24rpx; color: #86909C; margin-top: 6rpx; }
.writeoff-stepper { display: flex; align-items: center; gap: 12rpx; }
.stepper-btn { width: 56rpx; height: 56rpx; line-height: 52rpx; text-align: center; border: 1rpx solid #E5E6EB; border-radius: 10rpx; font-size: 32rpx; color: #4E5969;
  &:active { background: #F5F7FA; }
}
.stepper-input { width: 96rpx; height: 56rpx; text-align: center; border: 1rpx solid #E5E6EB; border-radius: 10rpx; font-size: 28rpx; color: #1D2129; }
.writeoff-empty { padding: 60rpx 0; text-align: center; font-size: 26rpx; color: #86909C; }

.fab-btn { position: fixed; right: 40rpx; bottom: 80rpx; width: 100rpx; height: 100rpx; border-radius: 50%; background: #3D6DF7; display: flex; align-items: center; justify-content: center; box-shadow: 0 8rpx 24rpx rgba(61,109,247,0.35); z-index: 100;
  &:active { transform: scale(0.92); }
}
</style>
