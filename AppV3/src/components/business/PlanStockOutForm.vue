<template>
  <view class="form-container">
    <view class="form-section">
      <view class="section-title">方案信息</view>
      <view class="info-row">
        <text class="info-label">方案编号</text>
        <text class="info-value">{{ planInfo.planNo || '-' }}</text>
      </view>
      <view class="info-row">
        <text class="info-label">企业名称</text>
        <text class="info-value">{{ planInfo.enterpriseName || (planInfo.enterprise && planInfo.enterprise.enterpriseName) || '-' }}</text>
      </view>
      <view class="info-row">
        <text class="info-label">配赠金额</text>
        <text class="info-value amount">¥{{ formatAmount(planInfo.giftAmount) }}</text>
      </view>
      <view class="info-row">
        <text class="info-label">已出金额</text>
        <text class="info-value">¥{{ formatAmount(planInfo.shippedAmount) }}</text>
      </view>
      <view class="info-row">
        <text class="info-label">在途出库金额</text>
        <text class="info-value">¥{{ formatAmount(inFlightAmount) }}</text>
      </view>
      <view class="info-row">
        <text class="info-label">剩余可出</text>
        <text class="info-value" :class="{ 'amount-warning': parseFloat(availableShipAmount) <= 0 }">¥{{ formatAmount(availableShipAmount) }}</text>
      </view>
      <view class="info-row" v-if="String(planInfo.planType) === '1'">
        <text class="info-label">剩余预付款</text>
        <text class="info-value">¥{{ formatAmount(remainingPrepaid) }}（{{ planInfo.commissionRate || 0 }}%折扣）</text>
      </view>
      <view style="margin-top: 8rpx">
        <text style="font-size: 22rpx; color: #86909C; line-height: 1.6">出货按实付分摊单价扣减配货额度（方案外货品按货值扣减），让利不占额度；单据金额按货值展示。零头配货（如卖11次整套配10支）请手工调整出货数量，缺货先补货/拆套</text>
      </view>
    </view>

    <view class="form-section">
      <view class="section-header">
        <view class="section-title">出货明细</view>
        <view class="add-item-btn" @click="openAddProduct">
          <u-icon name="plus" size="14" color="#3D6DF7"></u-icon>
          <text>添加货品</text>
        </view>
      </view>

      <view v-if="form.items.length > 0" class="items-list">
        <view v-for="(item, index) in form.items" :key="index" class="item-card">
          <view class="item-header">
            <text class="item-name">{{ item.productName || '-' }}</text>
            <view class="item-actions">
              <view v-if="item.planItemId && !(item.maxQuantity > 0)" class="item-done">可出数量已用完</view>
              <view class="action-btn" @click="removeItem(index)"><u-icon name="trash" size="14" color="#F53F3F"></u-icon></view>
            </view>
          </view>
          <view class="item-body">
            <view class="item-info-row">
              <view class="unit-type-switch">
                <view class="unit-type-btn" :class="{ active: item.unitType === '1' }" @click="changeUnitType(index, '1')">主单位(整)</view>
                <view class="unit-type-btn" :class="{ active: item.unitType === '2' }" @click="changeUnitType(index, '2')">副单位(拆)</view>
              </view>
              <text v-if="item.packQty > 1" class="conversion-text">1主={{ item.packQty }}副</text>
            </view>
            <view class="item-info-row item-row-between">
              <view class="item-left">
                <text class="item-label">出货价</text>
                <text class="item-value price">¥{{ formatAmount(item.salePrice) }}</text>
              </view>
              <view class="item-right">
                <text v-if="item.planItemId" class="item-label">限制</text>
                <text class="item-value">{{ item.planItemId ? formatRemainingQuantity(item) : '数量不限' }}</text>
              </view>
            </view>
            <view class="item-info-row item-row-between">
              <view class="item-left">
                <text class="item-label">数量({{ getCurrentUnitName(item) }})</text>
                <view class="quantity-control">
                  <view class="qty-btn" @click="changeQuantity(index, -1)"><u-icon name="minus" size="12" color="#86909C"></u-icon></view>
                  <input class="qty-input" type="number" v-model.number="item.quantity" @input="onItemChange(index)" />
                  <view class="qty-btn" @click="changeQuantity(index, 1)"><u-icon name="plus" size="12" color="#86909C"></u-icon></view>
                </view>
              </view>
              <view class="item-right">
                <text class="item-label">金额</text>
                <text class="item-value price">¥{{ formatAmount(item.amount) }}</text>
              </view>
            </view>
          </view>
        </view>
      </view>
      <view v-else class="empty-items">
        <text class="empty-text">暂无可出货明细，请添加货品</text>
      </view>
    </view>

    <!-- 发货信息：出库仓库必选 + 发货方式/收货信息快照（发货时带出） -->
    <view class="form-section">
      <view class="section-title">发货信息</view>
      <view class="warehouse-selector-bar" @click="showWarehousePicker = true">
        <text class="warehouse-label">出库仓库</text>
        <view class="warehouse-value-wrap">
          <text v-if="warehouseList.length === 0" class="warehouse-placeholder">您没有仓库权限，请联系管理员</text>
          <text v-else-if="!currentWarehouseId" class="warehouse-placeholder">请选择仓库</text>
          <text v-else class="warehouse-name">{{ currentWarehouse?.warehouseName || '-' }}</text>
          <u-icon name="arrow-right" size="14" color="#86909C"></u-icon>
        </view>
      </view>
      <view class="form-row">
        <text class="form-label">发货方式</text>
        <view class="unit-type-btns">
          <view class="unit-btn" :class="{ active: shipForm.shipType === '2' }" @click="shipForm.shipType = '2'">物流发货</view>
          <view class="unit-btn" :class="{ active: shipForm.shipType === '1' }" @click="shipForm.shipType = '1'">自提</view>
        </view>
      </view>
      <template v-if="shipForm.shipType === '2'">
        <view class="form-row">
          <text class="form-label">地址池</text>
          <view class="ship-address-select" @click="openAddressPicker">
            <text :class="shipForm.addressId ? 'address-selected-text' : 'address-placeholder-text'">
              {{ shipForm.addressId ? currentAddressText : '选择收货地址（可手动填写）' }}
            </text>
            <u-icon name="arrow-right" size="14" color="#86909C"></u-icon>
          </view>
        </view>
        <view class="form-row">
          <text class="form-label">收货人</text>
          <input class="ship-input" v-model="shipForm.contactPerson" placeholder="收货人" placeholder-class="field-placeholder" />
        </view>
        <view class="form-row">
          <text class="form-label">联系电话</text>
          <input class="ship-input" v-model="shipForm.contactPhone" placeholder="联系电话" placeholder-class="field-placeholder" />
        </view>
        <view class="form-row">
          <text class="form-label">收货地址</text>
          <input class="ship-input" v-model="shipForm.shippingAddress" placeholder="收货地址（可手动填写）" placeholder-class="field-placeholder" />
        </view>
        <view class="form-row">
          <text class="form-label"></text>
          <view class="save-address-check" @click="shipForm.saveAddress = !shipForm.saveAddress">
            <u-icon :name="shipForm.saveAddress ? 'checkbox-mark' : ''" size="16" :color="shipForm.saveAddress ? '#3D6DF7' : '#C9CDD4'"></u-icon>
            <text :class="{ 'check-active': shipForm.saveAddress }">保存为收货地址</text>
          </view>
        </view>
      </template>
    </view>

    <!-- 仓库选择器 -->
    <u-picker
      :show="showWarehousePicker"
      :columns="[warehouseList.map(w => ({ label: w.warehouseName, value: w.warehouseId }))]"
      keyName="label"
      @confirm="onWarehouseConfirm"
      @cancel="showWarehousePicker = false"
      @close="showWarehousePicker = false"
    ></u-picker>

    <!-- 收货地址池选择器 -->
    <u-picker
      :show="showAddressPicker"
      :columns="[addressOptions.map(a => ({ label: a._label, value: a.addressId }))]"
      keyName="label"
      @confirm="onAddressConfirm"
      @cancel="showAddressPicker = false"
      @close="showAddressPicker = false"
    ></u-picker>

    <!-- 货品选择器：方案内货品受明细可出上限约束，方案外货品仅受方案剩余可出金额限制 -->
    <u-popup :show="showProductPicker" mode="bottom" round="16" @close="showProductPicker = false">
      <view class="picker-content">
        <view class="picker-header">
          <text class="picker-title">选择货品</text>
          <view class="picker-close" @click="showProductPicker = false"><u-icon name="close" size="20" color="#86909C"></u-icon></view>
        </view>
        <view class="picker-search">
          <u-icon name="search" size="14" color="#86909C"></u-icon>
          <input class="picker-search-input" type="text" v-model="searchProductKeyword" placeholder="搜索货品名称" placeholder-class="search-placeholder" @input="onProductSearch" />
        </view>
        <scroll-view scroll-y class="picker-list" :style="{ height: '500rpx' }">
          <view v-for="p in productOptions" :key="p.productId" class="picker-item" @click="selectProduct(p)">
            <view class="picker-item-info">
              <text class="picker-item-text">{{ p.productName }}</text>
              <text class="picker-item-spec">{{ formatProductConversion(p) }}</text>
            </view>
            <text class="picker-item-price">¥{{ formatAmount(p.salePrice) }}</text>
          </view>
          <u-empty v-if="productOptions.length === 0" mode="search" text="未找到货品" :marginTop="40"></u-empty>
        </scroll-view>
      </view>
    </u-popup>

    <view class="bottom-bar">
      <view class="bottom-info">
        <view class="bottom-row">
          <text class="bottom-label">本次出货总金额（货值）</text>
          <text class="bottom-amount">¥{{ totalAmount }}</text>
        </view>
        <view class="bottom-row sub">
          <text class="bottom-label">本次扣减额度（实付分摊）</text>
          <text class="bottom-value" :class="{ 'amount-warning': overLimit }">¥{{ formatAmount(totalConsumeAmount) }}</text>
        </view>
        <view class="bottom-row sub">
          <text class="bottom-label">方案剩余可出金额</text>
          <text class="bottom-value" :class="{ 'amount-warning': parseFloat(availableShipAmount) <= 0 }">¥{{ formatAmount(availableShipAmount) }}</text>
        </view>
      </view>
      <view class="bottom-actions">
        <u-button type="primary" text="确认出货" :loading="submitting" @click="submitForm"></u-button>
      </view>
    </view>
  </view>
</template>

<script setup>
/**
 * @description 方案出货表单组件 - 从方案分批直出（生成出货单挂方案明细）
 * @description 仅出方案配赠明细（可出=方案数量-已出货-在途出库），数量按副单位入库换算，
 * 价格取方案明细快照（服务端权威）；金额超剩余可出为硬拦截
 */
import { ref, reactive, computed, onMounted } from 'vue'
import { getPlan } from '@/api/business/plan'
import { createStockOutFromPlan } from '@/api/wms/stockOut'
import { listAddress } from '@/api/business/address'
import { listProduct } from '@/api/wms/product'
import { useWarehouse } from '@/composables/useWarehouse'

const props = defineProps({
  planId: { type: [Number, String], default: null }
})
const emit = defineEmits(['success'])

const { currentWarehouseId, warehouseList, currentWarehouse, loadWarehouses, setCurrentWarehouse } = useWarehouse()

// 单位字典映射（与 form.vue 保持一致）
const unitMap = { '1': '箱', '2': '件', '3': '套', '4': '罐', '5': '盒', '6': '袋', '7': '包' }
const specMap = { '1': '支', '2': '瓶', '3': '件', '4': '套', '5': '片', '6': '个' }

const submitting = ref(false)
const planId = ref(null)
const planInfo = ref({})
const showWarehousePicker = ref(false)
const showAddressPicker = ref(false)
const addressOptions = ref([])
// 货品选择器（方案内货品限量出货，方案外货品仅受总额限制）
const showProductPicker = ref(false)
const productOptions = ref([])
const searchProductKeyword = ref('')
let productSearchTimer = null

// 发货方式(2物流发货/1自提) + 收货信息快照（发货时带出，可保存到企业地址池）
const shipForm = reactive({ shipType: '2', contactPerson: '', contactPhone: '', shippingAddress: '', addressId: undefined, saveAddress: false })

const form = reactive({
  items: []
})

const totalAmount = computed(() => {
  return (form.items || []).reduce((sum, item) => sum + (parseFloat(item.amount) || 0), 0).toFixed(2)
})

// 本次扣减额度（消耗口径）：方案内行按实付分摊单价×副单位数量扣减，方案外行按货值全价（与服务端一致）
const totalConsumeAmount = computed(() => {
  return (form.items || []).reduce((sum, item) => {
    if (item.planItemId) {
      const packQty = Number(item.packQty) > 0 ? Number(item.packQty) : 1
      const qtySub = String(item.unitType) === '1' ? (Number(item.quantity) || 0) * packQty : (Number(item.quantity) || 0)
      return sum + qtySub * (Number(item.specConsumePrice) || 0)
    }
    return sum + (parseFloat(item.amount) || 0)
  }, 0).toFixed(2)
})

// 在途出库金额 / 剩余可出金额：后端随方案详情返回（在途=已创建未确认出库）
const inFlightAmount = computed(() => parseFloat(planInfo.value.inFlightAmount) || 0)
const availableShipAmount = computed(() => {
  const v = planInfo.value.availableShipAmount
  if (v !== undefined && v !== null && v !== '') return parseFloat(v) || 0
  // 兜底：剩余金额 - 在途
  return (parseFloat(planInfo.value.remainingAmount) || 0) - inFlightAmount.value
})

// 剩余预付款 = 剩余可出（配货口径）× 折扣率
const remainingPrepaid = computed(() => {
  const rate = parseFloat(planInfo.value.commissionRate) || 0
  return ((parseFloat(availableShipAmount.value) || 0) * rate / 100).toFixed(2)
})

// 本次扣减额度是否超过剩余可出金额（硬拦截，按消耗口径判断；让利不占额度，货值总额可能高于配赠额度）
const overLimit = computed(() => {
  return parseFloat(totalConsumeAmount.value) > parseFloat(availableShipAmount.value) + 0.001
})

function formatAmount(val) {
  const num = parseFloat(val)
  if (isNaN(num)) return '0.00'
  return num.toFixed(2)
}

// 获取当前单位类型对应的单位名称（用于数量标签显示）
function getCurrentUnitName(item) {
  return String(item.unitType) === '1' ? getMainUnitName(item) : getSecondaryUnitName(item)
}

// 计算明细金额
function calcItemAmount(index) {
  const item = form.items[index]
  const qty = parseFloat(item.quantity) || 0
  const price = parseFloat(item.salePrice) || 0
  item.amount = Math.round(qty * price * 100) / 100
}

// 切换单位类型
function changeUnitType(index, type) {
  const item = form.items[index]
  if (String(item.unitType) === String(type)) return
  item.unitType = String(type)
  onUnitTypeChange(index)
}

// 单位类型切换处理：数量与出货价等值随动（整→拆 数量×packQty、单价÷packQty；拆→整 反之）
function onUnitTypeChange(index) {
  const item = form.items[index]
  const packQty = Number(item.packQty) > 0 ? Number(item.packQty) : 1
  const newType = String(item.unitType)
  const oldType = item._prevUnitType

  if (!oldType || newType === oldType) {
    item._prevUnitType = newType
    return
  }

  const currentQty = Number(item.quantity) || 0
  const currentSalePrice = Number(item.salePrice) || 0

  if (newType === '1') {
    // 副 → 主: quantity / packQty, salePrice * packQty
    item.quantity = Math.round(currentQty / packQty * 10000) / 10000
    item.salePrice = Math.round(currentSalePrice * packQty * 100) / 100
  } else {
    // 主 → 副: quantity * packQty, salePrice / packQty
    item.quantity = Math.round(currentQty * packQty * 10000) / 10000
    item.salePrice = Math.round(currentSalePrice / packQty * 100) / 100
  }

  // 同步更新 displayMaxQuantity（用于数量校验上限）
  item.displayMaxQuantity = newType === '1'
    ? Math.round((item.maxQuantity || 0) / packQty * 10000) / 10000
    : (item.maxQuantity || 0)

  item._prevUnitType = newType
  onItemChange(index)
}

// 获取主单位名称（如"盒"）
function getMainUnitName(item) {
  if (item.productUnit) {
    return unitMap[item.productUnit] || item.productUnit
  }
  return ''
}

// 获取副单位名称（如"支"）
function getSecondaryUnitName(item) {
  if (item.productSpec) {
    return specMap[item.productSpec] || item.productSpec
  }
  return ''
}

// 格式化方案可出数量：主单位时显示 "2盒（20支）"，副单位时显示 "20支"
function formatRemainingQuantity(item) {
  const qty = Number(item.maxQuantity) || 0
  const packQty = Number(item.packQty) || 1
  const unitType = String(item.unitType)
  const mainUnit = getMainUnitName(item)
  const secondaryUnit = getSecondaryUnitName(item)

  if (packQty <= 1 || !mainUnit || !secondaryUnit) {
    const unit = unitType === '1' ? mainUnit : secondaryUnit
    return qty + (unit ? unit : '')
  }

  if (unitType === '1') {
    const mainQty = qty / packQty
    const mainQtyStr = Number.isInteger(mainQty) ? mainQty : mainQty.toFixed(2)
    return `${mainQtyStr}${mainUnit}（${qty}${secondaryUnit}）`
  }

  return `${qty}${secondaryUnit}`
}

function onItemChange(index) {
  const item = form.items[index]
  let qty = parseFloat(item.quantity) || 0
  if (qty < 0) qty = 0
  const maxQty = Number(item.displayMaxQuantity) || 0
  if (item.planItemId && qty > maxQty) qty = maxQty
  item.quantity = qty
  calcItemAmount(index)
}

function changeQuantity(index, delta) {
  const item = form.items[index]
  let qty = (parseFloat(item.quantity) || 0) + delta
  if (qty < 0) qty = 0
  const maxQty = Number(item.displayMaxQuantity) || 0
  if (item.planItemId && qty > maxQty) qty = maxQty
  item.quantity = qty
  calcItemAmount(index)
}

const planItems = computed(() => planInfo.value.items || [])

/** 删除出货货品行（可通过“添加货品”重新加入） */
function removeItem(index) {
  uni.showModal({
    title: '提示',
    content: '确认删除该货品?',
    success: (res) => { if (res.confirm) form.items.splice(index, 1) }
  })
}

function openAddProduct() {
  searchProductKeyword.value = ''
  showProductPicker.value = true
  loadProducts('')
}

async function loadProducts(keyword) {
  try {
    const response = await listProduct({ productName: keyword || '', status: '0', pageNum: 1, pageSize: 20 })
    const data = response.data || response
    productOptions.value = data.rows || []
  } catch (e) { console.error('加载货品列表失败:', e) }
}

function onProductSearch() {
  if (productSearchTimer) clearTimeout(productSearchTimer)
  productSearchTimer = setTimeout(() => loadProducts(searchProductKeyword.value), 400)
}

// 格式化货品换算规则：1盒=10支
function formatProductConversion(p) {
  const packQty = Number(p.packQty) || 1
  const mainUnit = unitMap[p.unit] || ''
  const subUnit = specMap[p.spec] || ''
  if (packQty > 1 && mainUnit && subUnit) {
    return '1' + mainUnit + '=' + packQty + subUnit
  }
  return mainUnit || subUnit || '-'
}

function selectProduct(p) {
  const exists = form.items.find(item => item.productId === p.productId)
  if (exists) {
    uni.showToast({ title: '该货品已添加', icon: 'none' })
    return
  }
  const productUnit = p.unit
  const productSpec = p.spec
  const packQty = Number(p.packQty) || 1
  // 档案价口径：salePrice 为主单位价、salePriceSpec 为副单位价基准，缺省按主价/packQty 折算
  const backendSalePrice = Number(p.salePriceSpec) > 0
    ? Number(p.salePriceSpec)
    : (packQty > 1 ? Math.round((Number(p.salePrice) || 0) / packQty * 100) / 100 : (Number(p.salePrice) || 0))
  const mainPrice = packQty > 1 ? Math.round(backendSalePrice * packQty * 100) / 100 : backendSalePrice

  // 方案内货品：数量受明细可出上限约束（可出=数量-已出货-在途出库）
  const planItem = planItems.value.find(it => it.productId === p.productId)
  if (planItem) {
    let maxQuantity = planItem.availableQuantity !== undefined && planItem.availableQuantity !== null
      ? Number(planItem.availableQuantity) || 0
      : (Number(planItem.remainingQuantity) || 0)
    if (maxQuantity < 0) maxQuantity = 0
    if (maxQuantity <= 0) {
      uni.showToast({ title: '该货品方案可出数量已用完，无法添加', icon: 'none' })
      return
    }
    // 后端 biz_plan_item.sale_price 恒为副单位价快照，方案内货品优先取明细价
    const planSalePrice = Number(planItem.salePrice) > 0 ? Number(planItem.salePrice) : backendSalePrice
    const planMainPrice = packQty > 1 ? Math.round(planSalePrice * packQty * 100) / 100 : planSalePrice
    const displayMaxQuantity = packQty > 1 ? Math.round(maxQuantity / packQty * 10000) / 10000 : maxQuantity
    form.items.push({
      planItemId: planItem.itemId,
      productId: p.productId,
      productName: p.productName,
      supplierId: p.supplierId,
      supplierName: p.supplierName || '',
      unitType: '1',
      _prevUnitType: '1',
      packQty: packQty,
      salePrice: planMainPrice,
      // 扣减口径：实付分摊单价（副单位快照），历史行 NULL 回退货值价
      specConsumePrice: Number(planItem.consumeUnitPrice) > 0 ? Number(planItem.consumeUnitPrice) : planSalePrice,
      productUnit: productUnit,
      productSpec: productSpec,
      quantity: displayMaxQuantity,
      maxQuantity: maxQuantity,
      displayMaxQuantity: displayMaxQuantity,
      amount: Math.round(displayMaxQuantity * planMainPrice * 100) / 100
    })
    showProductPicker.value = false
    return
  }

  // 方案外货品：无数量上限，仅受方案剩余可出金额限制（金额硬拦截）
  form.items.push({
    planItemId: undefined,
    productId: p.productId,
    productName: p.productName,
    supplierId: p.supplierId,
    supplierName: p.supplierName || '',
    unitType: '1',
    _prevUnitType: '1',
    packQty: packQty,
    salePrice: mainPrice,
    productUnit: productUnit,
    productSpec: productSpec,
    quantity: 0,
    maxQuantity: 0,
    displayMaxQuantity: 0,
    amount: 0
  })
  showProductPicker.value = false
}

async function loadPlanDetail() {
  if (!planId.value) return
  try {
    uni.showLoading({ title: '加载中...' })
    const response = await getPlan(planId.value)
    const data = response.data || response
    planInfo.value = data

    // 出货明细 = 方案内所有配赠货品（默认全量可出，可调整数量/删除，删除后可经“添加货品”恢复）
    form.items = (data.items || [])
      .map(item => {
        const packQty = Number(item.packQty) || 1
        const unitType = '1'
        // 可出 = 方案数量-已出货-在途出库（后端返回 availableQuantity），兜底 remainingQuantity
        let maxQuantity = item.availableQuantity !== undefined && item.availableQuantity !== null
          ? Number(item.availableQuantity) || 0
          : (Number(item.remainingQuantity) || 0)
        if (maxQuantity < 0) maxQuantity = 0
        // 后端 biz_plan_item.sale_price 恒为副单位价（由 BizPlanService::syncPlanItems 统一归一化）
        const backendSalePrice = Number(item.salePrice) || 0
        const mainPrice = packQty > 1
          ? Math.round(backendSalePrice * packQty * 100) / 100
          : backendSalePrice
        const displayPrice = unitType === '1' ? mainPrice : backendSalePrice
        const displayMaxQuantity = unitType === '1' && packQty > 1
          ? Math.round(maxQuantity / packQty * 10000) / 10000
          : maxQuantity
        return {
          planItemId: item.itemId,
          productId: item.productId,
          productName: item.productName,
          supplierId: item.supplierId,
          supplierName: item.supplierName,
          unitType: unitType,
          _prevUnitType: unitType,
          packQty: packQty,
          salePrice: displayPrice,
          // 扣减口径：实付分摊单价（副单位快照），历史行 NULL 回退货值价
          specConsumePrice: Number(item.consumeUnitPrice) > 0 ? Number(item.consumeUnitPrice) : backendSalePrice,
          productUnit: item.product?.unit,
          productSpec: item.product?.spec,
          quantity: displayMaxQuantity,
          maxQuantity: maxQuantity,
          displayMaxQuantity: displayMaxQuantity,
          amount: Math.round(displayMaxQuantity * displayPrice * 100) / 100
        }
      })

    await loadAddresses()
  } catch (e) {
    console.error('加载方案详情失败:', e)
    uni.showToast({ title: '加载失败', icon: 'none' })
  } finally { uni.hideLoading() }
}

/** 当前选中地址池地址的展示文本 */
const currentAddressText = computed(() => {
  const a = addressOptions.value.find(x => x.addressId === shipForm.addressId)
  return a ? a._label : ''
})

/** 加载企业收货地址池，存在默认地址时自动带出收货信息 */
async function loadAddresses() {
  const enterpriseId = planInfo.value.enterpriseId
  if (!enterpriseId) {
    addressOptions.value = []
    return
  }
  try {
    const response = await listAddress({ enterpriseId, pageNum: 1, pageSize: 100 })
    const data = response.data || response
    addressOptions.value = (data.rows || []).map(a => ({
      ...a,
      _label: `${a.receiverName || ''} ${a.receiverPhone || ''} ${a.receiverAddress || ''}`
    }))
    const def = addressOptions.value.find(a => a.isDefault === '1')
    if (def) applyAddress(def)
  } catch (e) {
    console.error('加载收货地址失败:', e)
    addressOptions.value = []
  }
}

function applyAddress(a) {
  shipForm.contactPerson = a.receiverName || ''
  shipForm.contactPhone = a.receiverPhone || ''
  shipForm.shippingAddress = a.receiverAddress || ''
  shipForm.addressId = a.addressId
}

function openAddressPicker() {
  if (addressOptions.value.length === 0) {
    uni.showToast({ title: '该企业暂无收货地址，可手动填写', icon: 'none' })
    return
  }
  showAddressPicker.value = true
}

function onAddressConfirm(e) {
  const selected = e.value?.[0]
  const a = addressOptions.value.find(x => x.addressId === selected?.value)
  if (a) applyAddress(a)
  showAddressPicker.value = false
}

/** 仓库选择确认 */
function onWarehouseConfirm(e) {
  const selected = e.value?.[0]
  if (selected && selected.value) {
    setCurrentWarehouse(selected.value)
  }
  showWarehousePicker.value = false
}

async function submitForm() {
  if (warehouseList.value.length === 0) {
    uni.showToast({ title: '您没有仓库权限，请联系管理员', icon: 'none' })
    return
  }
  if (!currentWarehouseId.value) {
    uni.showToast({ title: '请选择出库仓库', icon: 'none' })
    return
  }
  const items = form.items
    .filter(item => (parseFloat(item.quantity) || 0) > 0)
    .map(item => ({
      planItemId: item.planItemId,
      productId: item.productId,
      unitType: item.unitType,
      originalQuantity: parseFloat(item.quantity) || 0
    }))
  if (items.length === 0) {
    uni.showToast({ title: '请至少填写一项出货数量', icon: 'none' })
    return
  }
  // 金额硬上限：超出剩余可出金额直接拦截（服务端同口径硬校验，按扣减额度判断）
  if (overLimit.value) {
    uni.showToast({ title: `本次出货扣减额度 ${totalConsumeAmount.value} 超出方案剩余可出金额 ${formatAmount(availableShipAmount.value)}，请调整出货数量`, icon: 'none', duration: 3000 })
    return
  }

  submitting.value = true
  try {
    const res = await createStockOutFromPlan({
      planId: planId.value,
      items,
      warehouseId: currentWarehouseId.value,
      shipData: {
        shipType: shipForm.shipType,
        contactPerson: shipForm.contactPerson,
        contactPhone: shipForm.contactPhone,
        shippingAddress: shipForm.shippingAddress,
        addressId: shipForm.addressId,
        saveAddress: shipForm.saveAddress ? 1 : 0
      }
    })
    // 超预付款出货单需财务审核：透出后端提示，避免误以为已可出库
    const resMsg = res?.msg || ''
    if (resMsg.includes('财务审核')) {
      uni.showToast({ title: resMsg, icon: 'none', duration: 3000 })
    } else {
      uni.showToast({ title: shipForm.saveAddress ? '出货单创建成功，收货地址已保存到地址池' : '出货单创建成功', icon: 'success' })
    }
    setTimeout(() => emit('success'), 1200)
  } catch (e) {
    console.error('出货失败:', e)
    // 透出后端具体错误（如“出货数量超出方案可出数量”），可修改后重试
    const msg = e?.msg || e?.message || '出货失败，请重试'
    uni.showToast({ title: msg, icon: 'none', duration: 2500 })
  } finally { submitting.value = false }
}

onMounted(() => {
  planId.value = props.planId ? parseInt(props.planId) : null
  loadWarehouses()
  loadPlanDetail()
})
</script>

<style lang="scss" scoped>
.form-container { padding-bottom: 280rpx; }

.form-section { margin: 24rpx; background: #fff; border-radius: 20rpx; padding: 32rpx; box-shadow: 0 4rpx 20rpx rgba(0, 0, 0, 0.05); }
.section-title { font-size: 30rpx; font-weight: 600; color: #1D2129; margin-bottom: 24rpx; }
.section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24rpx; }

.info-row { display: flex; align-items: center; justify-content: space-between; padding: 12rpx 0; border-bottom: 1rpx solid #F7F8FA;
  &:last-child { border-bottom: none; }
}
.info-label { font-size: 26rpx; color: #86909C; }
.info-value { font-size: 27rpx; color: #1D2129;
  &.amount { color: #FF6B35; font-weight: 600; font-size: 30rpx; }
  &.amount-warning { color: #F53F3F; font-weight: 600; }
}

.items-list { display: flex; flex-direction: column; gap: 16rpx; }
.item-card { background: #F7F8FA; border-radius: 12rpx; padding: 20rpx; }
.item-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12rpx; }
.item-name { font-size: 28rpx; font-weight: 500; color: #1D2129; flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.item-done { font-size: 22rpx; color: #86909C; background: #F2F3F5; padding: 2rpx 12rpx; border-radius: 6rpx; }
.item-actions { display: flex; align-items: center; gap: 16rpx; }
.action-btn { padding: 8rpx; }
.add-item-btn { display: flex; align-items: center; gap: 6rpx; padding: 8rpx 20rpx; background: #E8F0FE; border-radius: 24rpx;
  text { font-size: 24rpx; color: #3D6DF7; font-weight: 500; }
}

.picker-content { padding: 30rpx; background: #fff; }
.picker-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20rpx; }
.picker-title { font-size: 32rpx; font-weight: 600; color: #1D2129; }
.picker-close { padding: 8rpx; }
.picker-search { display: flex; align-items: center; background: #F7F8FA; border-radius: 36rpx; padding: 0 24rpx; height: 72rpx; gap: 12rpx; margin-bottom: 20rpx; }
.picker-search-input { flex: 1; font-size: 28rpx; color: #1D2129; height: 72rpx; }
.picker-item { display: flex; justify-content: space-between; align-items: center; padding: 24rpx 16rpx; border-bottom: 1rpx solid #F2F3F5;
  &:active { background: #F5F7FA; }
}
.picker-item-info { display: flex; flex-direction: column; gap: 4rpx; flex: 1; }
.picker-item-text { font-size: 28rpx; color: #1D2129; }
.picker-item-spec { font-size: 24rpx; color: #86909C; }
.picker-item-price { font-size: 26rpx; color: #FF6B35; font-weight: 500; flex-shrink: 0; }
.item-body { display: flex; flex-direction: column; gap: 10rpx; }
.item-info-row { display: flex; align-items: center; gap: 8rpx; }
.item-row-between { justify-content: space-between; }
.item-left { display: flex; align-items: center; gap: 8rpx; }
.item-right { display: flex; align-items: center; gap: 8rpx; }
.item-label { font-size: 24rpx; color: #86909C; white-space: nowrap; }
.item-value { font-size: 24rpx; color: #4E5969;
  &.price { color: #FF6B35; font-weight: 600; }
}

.quantity-control { display: flex; align-items: center; gap: 4rpx; }
.qty-btn { width: 48rpx; height: 48rpx; display: flex; align-items: center; justify-content: center; background: #F2F3F5; border-radius: 8rpx; }
.qty-input { width: 80rpx; text-align: center; font-size: 26rpx; color: #1D2129; height: 48rpx; line-height: 48rpx; background: #fff; border-radius: 8rpx; }

.unit-type-switch { display: flex; background: #F2F3F5; border-radius: 12rpx; overflow: hidden; height: 60rpx; flex: 1; max-width: 320rpx; }
.unit-type-btn { flex: 1; display: flex; align-items: center; justify-content: center; font-size: 24rpx; color: #86909C; font-weight: 500; transition: all 0.2s;
  &.active { background: #3D6DF7; color: #fff; border-radius: 12rpx; }
}
.conversion-text { font-size: 24rpx; color: #86909C; margin-left: auto; }

.empty-items { padding: 40rpx 0; text-align: center; }
.empty-text { font-size: 26rpx; color: #C9CDD4; }

/* 发货信息 */
.warehouse-selector-bar { display: flex; align-items: center; justify-content: space-between; padding: 20rpx 0; border-bottom: 1rpx solid #F7F8FA; }
.warehouse-label { font-size: 26rpx; color: #86909C; }
.warehouse-value-wrap { display: flex; align-items: center; gap: 8rpx; }
.warehouse-name { font-size: 27rpx; color: #1D2129; }
.warehouse-placeholder { font-size: 26rpx; color: #C9CDD4; }

.form-row { display: flex; align-items: center; gap: 16rpx; padding: 16rpx 0; }
.form-label { font-size: 26rpx; color: #86909C; width: 130rpx; flex-shrink: 0; }
.unit-type-btns { display: flex; background: #F2F3F5; border-radius: 12rpx; overflow: hidden; height: 60rpx; flex: 1; max-width: 320rpx; }
.unit-btn { flex: 1; display: flex; align-items: center; justify-content: center; font-size: 24rpx; color: #86909C; font-weight: 500;
  &.active { background: #3D6DF7; color: #fff; border-radius: 12rpx; }
}
.ship-address-select { flex: 1; display: flex; align-items: center; justify-content: space-between; background: #F7F8FA; border-radius: 12rpx; padding: 16rpx 20rpx; }
.address-selected-text { font-size: 26rpx; color: #1D2129; flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.address-placeholder-text { font-size: 26rpx; color: #C9CDD4; flex: 1; }
.ship-input { flex: 1; height: 64rpx; background: #F7F8FA; border-radius: 12rpx; padding: 0 20rpx; font-size: 26rpx; color: #1D2129; }
.save-address-check { display: flex; align-items: center; gap: 8rpx; }
.check-active { font-size: 26rpx; color: #3D6DF7; }
.field-placeholder { color: #C9CDD4; font-size: 24rpx; }

.bottom-bar { position: fixed; left: 0; right: 0; bottom: 0; background: #fff; padding: 20rpx 32rpx; padding-bottom: calc(20rpx + env(safe-area-inset-bottom)); box-shadow: 0 -4rpx 20rpx rgba(0, 0, 0, 0.08); z-index: 100; }
.bottom-info { margin-bottom: 16rpx; }
.bottom-row { display: flex; justify-content: space-between; align-items: center; padding: 6rpx 0;
  &.sub { padding-top: 4rpx; }
}
.bottom-label { font-size: 26rpx; color: #86909C; }
.bottom-amount { font-size: 32rpx; color: #FF6B35; font-weight: 600; }
.bottom-value { font-size: 26rpx; color: #4E5969;
  &.amount-warning { color: #F53F3F; font-weight: 600; }
}
.bottom-actions {
  .u-button { height: 88rpx; border-radius: 44rpx; font-size: 30rpx; font-weight: 600; }
}
</style>
