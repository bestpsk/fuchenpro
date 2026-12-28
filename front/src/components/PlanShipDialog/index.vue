<template>
  <el-dialog title="方案出货" :model-value="open" width="1280px" append-to-body :close-on-click-modal="false" @close="handleClose">
    <el-form label-width="100px">
      <el-form-item v-if="showPlanSelect" label="选择方案" required>
        <el-select v-model="ship.planId" placeholder="搜索方案（方案号/名称/企业）" filterable remote :remote-method="searchPlanList" :loading="planLoading" @change="onPlanSelect" @focus="() => searchPlanList('')" style="width: 100%">
          <el-option v-for="p in planOptions" :key="p.planId" :label="(p.planNo || '') + ' ' + (p.planName || '') + '（' + (p.enterpriseName || '-') + '）'" :value="p.planId" />
        </el-select>
      </el-form-item>

      <template v-if="ship.plan">
        <el-descriptions :column="5" border size="small" style="margin-bottom: 12px">
          <el-descriptions-item label="配赠金额">¥{{ ship.plan.giftAmount }}</el-descriptions-item>
          <el-descriptions-item label="已出金额">¥{{ ship.plan.shippedAmount }}</el-descriptions-item>
          <el-descriptions-item label="在途出库">¥{{ ship.plan.inFlightAmount }}</el-descriptions-item>
          <el-descriptions-item label="剩余可出">¥{{ ship.plan.availableShipAmount }}</el-descriptions-item>
          <el-descriptions-item v-if="String(ship.plan?.planType) === '1'" label="剩余预付款">¥{{ remainingPrepaid }}（{{ ship.plan.commissionRate || 0 }}%折扣）</el-descriptions-item>
        </el-descriptions>
        <div style="margin: -4px 0 12px; color: #909399; font-size: 12px">出货按实付分摊单价扣减配赠额度（方案外货品按货值扣减），让利不占额度；单据金额仍按货值展示</div>

        <!-- 出货明细：默认加载方案内全部货品并预填可出数量，支持行内编辑数量/删除货品种类/添加货品 -->
        <div class="ship-items-header">
          <span class="ship-items-title">出货明细（可调整本次出货数量，不需要出货的货品可删除）</span>
          <el-button link type="primary" icon="Plus" @click="openProductPicker">添加货品</el-button>
        </div>
        <el-table :data="ship.items" border size="small" style="width: 100%">
          <el-table-column label="货品" min-width="150" show-overflow-tooltip>
            <template #default="scope">
              <span>{{ scope.row.productName }}</span>
              <el-tag v-if="scope.row.planItemId && !(scope.row.maxQuantity > 0)" type="info" size="small" style="margin-left: 4px">可出已用完</el-tag>
            </template>
          </el-table-column>
          <el-table-column label="换算" min-width="90" align="center">
            <template #default="scope">{{ scope.row.packQty > 1 ? '1' + getUnitLabel(scope.row.productUnit) + '=' + scope.row.packQty + getSpecLabel(scope.row.productSpec) : '-' }}</template>
          </el-table-column>
          <el-table-column label="方案可出" min-width="120" align="center">
            <template #default="scope">{{ scope.row.planItemId ? formatPlanRemaining(scope.row) : '数量不限' }}</template>
          </el-table-column>
          <el-table-column label="单位类型" min-width="110" align="center">
            <template #default="scope">
              <el-select v-model="scope.row.unitType" @change="onUnitTypeChange(scope.$index)" style="width: 100%">
                <el-option label="主单位(整)" value="1" />
                <el-option label="副单位(拆)" value="2" />
              </el-select>
            </template>
          </el-table-column>
          <el-table-column label="出货数量" min-width="130" align="center">
            <template #default="scope">
              <el-input-number v-model="scope.row.quantity" :min="0" :max="scope.row.planItemId ? scope.row.displayMaxQuantity : 999999" :precision="scope.row.unitType === '2' ? 0 : 2" @change="calcItemAmount(scope.$index)" controls-position="right" size="small" style="width: 110px" />
            </template>
          </el-table-column>
          <el-table-column label="出货价" min-width="90" align="right">
            <template #default="scope">¥{{ scope.row.salePrice }}</template>
          </el-table-column>
          <el-table-column label="金额" min-width="90" align="right">
            <template #default="scope">¥{{ scope.row.amount }}</template>
          </el-table-column>
          <el-table-column label="操作" width="70" align="center">
            <template #default="scope">
              <el-button link type="danger" icon="Delete" @click="removeItem(scope.$index)">删除</el-button>
            </template>
          </el-table-column>
        </el-table>

        <!-- 发货信息：出库仓库必选 + 发货方式/收货信息快照（发货时带出） -->
        <el-row :gutter="0" style="margin-top: 12px">
          <el-col :span="8">
            <el-form-item label="出库仓库" required>
              <el-select v-model="ship.warehouseId" placeholder="请选择仓库" style="width: 100%">
                <el-option v-for="w in warehouseList" :key="w.warehouseId" :label="w.warehouseName" :value="w.warehouseId" />
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="发货方式">
              <el-select v-model="ship.shipType" style="width: 100%">
                <el-option label="物流发货" value="2" />
                <el-option label="自提" value="1" />
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :span="8" v-if="ship.shipType === '2'">
            <el-form-item label="地址池">
              <el-select v-model="ship.addressId" placeholder="选择企业收货地址（可手动填写）" clearable filterable style="width: 100%" @change="onAddressSelect">
                <el-option v-for="a in ship.addressOptions" :key="a.addressId" :label="(a.receiverName || '') + ' ' + (a.receiverPhone || '') + ' ' + (a.receiverAddress || '')" :value="a.addressId" />
              </el-select>
            </el-form-item>
          </el-col>
        </el-row>
        <el-row :gutter="0" v-if="ship.shipType === '2'">
          <el-col :span="8">
            <el-form-item label="收货人">
              <el-input v-model="ship.contactPerson" placeholder="收货人" />
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="联系电话">
              <el-input v-model="ship.contactPhone" placeholder="联系电话" />
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="收货地址">
              <el-input v-model="ship.shippingAddress" placeholder="收货地址（可手动填写）" />
            </el-form-item>
          </el-col>
        </el-row>
        <el-row :gutter="0" v-if="ship.shipType === '2'">
          <el-col :span="8">
            <el-form-item label="">
              <el-checkbox v-model="ship.saveAddress">保存为收货地址（存入企业地址池）</el-checkbox>
            </el-form-item>
          </el-col>
        </el-row>
      </template>
    </el-form>

    <template #footer>
      <div class="ship-footer">
        <div class="ship-footer-info">
          <span>本次出货总金额（货值）：<strong>¥{{ totalAmount }}</strong></span>
          <span class="ship-footer-sub">本次扣减额度（实付分摊）：<strong :style="{ color: overLimit ? '#f56c6c' : '#FF6B35' }">¥{{ totalConsumeAmount }}</strong></span>
          <span class="ship-footer-sub">方案剩余可出金额：<strong>¥{{ availableShipAmount }}</strong></span>
          <span v-if="overLimit" class="ship-footer-warn">超出方案剩余可出金额</span>
        </div>
        <span>
          <el-button type="primary" :loading="submitting" @click="submitShip">确认出货</el-button>
          <el-button @click="handleClose">取 消</el-button>
        </span>
      </div>
    </template>
  </el-dialog>

  <!-- 添加货品：方案内货品受明细可出上限约束，方案外货品仅受方案剩余可出金额限制 -->
  <el-dialog title="添加货品" v-model="productPickerOpen" width="640px" append-to-body>
    <el-input v-model="productKeyword" placeholder="搜索货品名称/编码" clearable style="margin-bottom: 10px" @input="onProductSearch">
      <template #prefix><el-icon><Search /></el-icon></template>
    </el-input>
    <el-table :data="productOptions" v-loading="productLoading" height="360px" size="small" style="width: 100%; cursor: pointer" @row-click="selectProduct">
      <el-table-column label="货品" prop="productName" min-width="150" show-overflow-tooltip />
      <el-table-column label="换算" min-width="100" align="center">
        <template #default="scope">{{ scope.row.packQty > 1 ? '1' + getUnitLabel(scope.row.unit) + '=' + scope.row.packQty + getSpecLabel(scope.row.spec) : '-' }}</template>
      </el-table-column>
      <el-table-column label="出货价(副单位)" min-width="110" align="right">
        <template #default="scope">¥{{ getProductSubPrice(scope.row) }}</template>
      </el-table-column>
    </el-table>
    <div class="product-picker-tip">选择即添加到出货明细；方案内货品限量出货，方案外货品数量不限（仅受方案剩余额度限制）</div>
  </el-dialog>
</template>

<script setup name="PlanShipDialog">
/**
 * @description 方案出货弹窗（Web端共用）：从方案分批直出，生成「方案出库」出库单
 * @description 出货明细默认加载方案内全部货品并预填可出数量，支持行内编辑数量/删除货品种类/添加货品
 * @description 数量按主/副单位等值换算（换算后总量不变），价格取方案明细快照（服务端权威）
 * @description 提交后生成挂方案明细的出库单，进销存-出库管理仅需完成 确认出库→发货→收货
 * @property {Boolean} open 弹窗显隐（v-model:open）
 * @property {Number|String} planId 指定方案ID（方案管理入口传入，直接加载该方案）
 * @property {Boolean} showPlanSelect 是否显示方案选择器（出库管理「从方案出货」入口用）
 */
import { ref, computed, watch } from 'vue'
import { listPlan, getPlan } from '@/api/business/plan'
import { createStockOutFromPlan } from '@/api/wms/stockOut'
import { searchProduct } from '@/api/wms/product'
import { listAddress } from '@/api/business/address'
import { useWarehouse } from '@/composables/useWarehouse'
import { Search } from '@element-plus/icons-vue'

const props = defineProps({
  open: { type: Boolean, default: false },
  planId: { type: [Number, String], default: undefined },
  showPlanSelect: { type: Boolean, default: false }
})
const emit = defineEmits(['update:open', 'success'])

const { proxy } = getCurrentInstance()
const { currentWarehouseId, warehouseList, loadWarehouses } = useWarehouse()
const { biz_product_unit, biz_product_spec } = useDict('biz_product_unit', 'biz_product_spec')

const submitting = ref(false)
const planLoading = ref(false)
const planOptions = ref([])
const productPickerOpen = ref(false)
const productKeyword = ref('')
const productOptions = ref([])
const productLoading = ref(false)
let productSearchTimer = null

const ship = ref({
  planId: undefined, plan: null, items: [], warehouseId: undefined, shipType: '2',
  addressId: undefined, contactPerson: '', contactPhone: '', shippingAddress: '',
  saveAddress: false, addressOptions: []
})

const totalAmount = computed(() => (ship.value.items || []).reduce((s, i) => s + (parseFloat(i.amount) || 0), 0).toFixed(2))
// 本次扣减额度（消耗口径）：方案内行按实付分摊单价×副单位数量扣减，方案外行按货值全价（与服务端一致）
const totalConsumeAmount = computed(() => (ship.value.items || []).reduce((s, i) => {
  if (i.planItemId) {
    const packQty = Number(i.packQty) > 0 ? Number(i.packQty) : 1
    const qtySub = String(i.unitType) === '1' ? (Number(i.quantity) || 0) * packQty : (Number(i.quantity) || 0)
    return s + qtySub * (Number(i.specConsumePrice) || 0)
  }
  return s + (parseFloat(i.amount) || 0)
}, 0).toFixed(2))
// 剩余可出金额：后端随方案详情返回（剩余金额-在途出库），兜底 remainingAmount-inFlightAmount
const availableShipAmount = computed(() => {
  const p = ship.value.plan || {}
  if (p.availableShipAmount !== undefined && p.availableShipAmount !== null && p.availableShipAmount !== '') return parseFloat(p.availableShipAmount) || 0
  return (parseFloat(p.remainingAmount) || 0) - (parseFloat(p.inFlightAmount) || 0)
})
// 剩余预付款 = 剩余可出（配货口径）× 折扣率
const remainingPrepaid = computed(() => {
  const rate = parseFloat(ship.value.plan?.commissionRate) || 0
  return ((availableShipAmount.value * rate) / 100).toFixed(2)
})
// 超限以扣减额度判断（让利不占额度，货值总额可能高于配赠额度）
const overLimit = computed(() => parseFloat(totalConsumeAmount.value) > availableShipAmount.value + 0.001)

watch(() => props.open, val => { if (val) initDialog() })

function initDialog() {
  ship.value = {
    planId: undefined, plan: null, items: [], warehouseId: currentWarehouseId.value || undefined, shipType: '2',
    addressId: undefined, contactPerson: '', contactPhone: '', shippingAddress: '',
    saveAddress: false, addressOptions: []
  }
  planOptions.value = []
  loadWarehouses()
  if (props.planId) {
    ship.value.planId = props.planId
    onPlanSelect(props.planId)
    if (props.showPlanSelect) searchPlanList('')
  } else if (props.showPlanSelect) {
    searchPlanList('')
  }
}

function handleClose() {
  emit('update:open', false)
}

function searchPlanList(keyword) {
  planLoading.value = true
  const params = { pageNum: 1, pageSize: 20, auditStatus: '2' }
  if (keyword) params.keyword = keyword
  listPlan(params).then(res => {
    planOptions.value = res.rows || []
  }).finally(() => { planLoading.value = false })
}

function onPlanSelect(planId) {
  if (!planId) { ship.value.plan = null; ship.value.items = []; return }
  getPlan(planId).then(res => {
    const data = res.data || res
    ship.value.plan = data
    // 出货明细 = 方案配赠明细（可出=方案数量-已出货-在途出库），价格取方案快照（服务端权威）
    ship.value.items = (data.items || []).map(item => {
      const packQty = Number(item.packQty) || 1
      const unitType = '1'
      let maxQuantity = item.availableQuantity !== undefined && item.availableQuantity !== null
        ? Number(item.availableQuantity) || 0
        : (Number(item.remainingQuantity) || 0)
      if (maxQuantity < 0) maxQuantity = 0
      // 后端 biz_plan_item.sale_price 恒为副单位价快照，主单位显示价=副价×packQty
      const backendSalePrice = Number(item.salePrice) || 0
      const displayPrice = unitType === '1' && packQty > 1
        ? Math.round(backendSalePrice * packQty * 100) / 100
        : backendSalePrice
      const displayMaxQuantity = unitType === '1' && packQty > 1
        ? Math.round((maxQuantity / packQty) * 10000) / 10000
        : maxQuantity
      // 默认预填可出数量（全出剩余），操作者可调小分批出货
      const quantity = displayMaxQuantity
      return {
        planItemId: item.itemId,
        productId: item.productId,
        productName: item.productName,
        supplierId: item.supplierId,
        supplierName: item.supplierName,
        productUnit: item.product?.unit,
        productSpec: item.product?.spec,
        packQty,
        unitType,
        _prevUnitType: unitType,
        salePrice: displayPrice,
        // 扣减口径：实付分摊单价（副单位快照），历史行 NULL 回退货值价
        specConsumePrice: Number(item.consumeUnitPrice) > 0 ? Number(item.consumeUnitPrice) : backendSalePrice,
        quantity,
        maxQuantity,
        displayMaxQuantity,
        amount: Math.round(quantity * displayPrice * 100) / 100
      }
    })
    loadAddresses(data.enterpriseId)
  })
}

// 单位类型切换：数量与出货价等值随动（整→拆 数量×packQty、单价÷packQty；拆→整 反之），总金额不变
function onUnitTypeChange(index) {
  const item = ship.value.items[index]
  const packQty = Number(item.packQty) > 0 ? Number(item.packQty) : 1
  const newType = String(item.unitType)
  const oldType = item._prevUnitType
  if (!oldType || newType === oldType) return
  const q = Number(item.quantity) || 0
  const price = Number(item.salePrice) || 0
  if (newType === '1') {
    item.quantity = Math.round((q / packQty) * 10000) / 10000
    item.salePrice = Math.round(price * packQty * 100) / 100
    item.displayMaxQuantity = Math.round(((item.maxQuantity || 0) / packQty) * 10000) / 10000
  } else {
    item.quantity = Math.round(q * packQty * 10000) / 10000
    item.salePrice = Math.round((price / packQty) * 100) / 100
    item.displayMaxQuantity = item.maxQuantity || 0
  }
  item._prevUnitType = newType
  calcItemAmount(index)
}

function calcItemAmount(index) {
  const item = ship.value.items[index]
  let qty = Number(item.quantity) || 0
  if (item.planItemId) {
    const maxQty = Number(item.displayMaxQuantity) || 0
    if (qty > maxQty) qty = maxQty
  }
  if (qty < 0) qty = 0
  item.quantity = qty
  item.amount = Math.round(qty * (Number(item.salePrice) || 0) * 100) / 100
}

// 方案可出数量展示：主单位时 "2盒（20支）"，副单位时 "20支"
function formatPlanRemaining(item) {
  const qty = Number(item.maxQuantity) || 0
  const packQty = Number(item.packQty) || 1
  const mainUnit = getUnitLabel(item.productUnit)
  const subUnit = getSpecLabel(item.productSpec)
  if (packQty <= 1 || !mainUnit || !subUnit) {
    return qty + (String(item.unitType) === '1' ? mainUnit : subUnit)
  }
  if (String(item.unitType) === '1') {
    const mainQty = qty / packQty
    return (Number.isInteger(mainQty) ? mainQty : mainQty.toFixed(2)) + mainUnit + '（' + qty + subUnit + '）'
  }
  return qty + subUnit
}

function getUnitLabel(value) { if (!value) return ''; const dict = biz_product_unit.value?.find(d => d.value === String(value)); return dict ? dict.label : '' }
function getSpecLabel(value) { if (!value) return ''; const dict = biz_product_spec.value?.find(d => d.value === String(value)); return dict ? dict.label : '' }

/** 删除出货货品行（可通过「添加货品」重新加入） */
function removeItem(index) {
  proxy.$modal.confirm('确认删除该货品？删除后可通过「添加货品」重新加入。').then(() => {
    ship.value.items.splice(index, 1)
  }).catch(() => {})
}

/* ---------------- 添加货品（方案内限量 / 方案外仅受总额限制） ---------------- */
function openProductPicker() {
  productKeyword.value = ''
  productPickerOpen.value = true
  loadProducts('')
}

function loadProducts(keyword) {
  productLoading.value = true
  searchProduct(keyword || '').then(res => {
    productOptions.value = res.data || []
  }).finally(() => { productLoading.value = false })
}

function onProductSearch() {
  if (productSearchTimer) clearTimeout(productSearchTimer)
  productSearchTimer = setTimeout(() => loadProducts(productKeyword.value), 400)
}

// 副单位价口径：salePriceSpec 为空时按主单位价/packQty 兜底折算
function getProductSubPrice(p) {
  const packQty = Number(p.packQty) || 1
  const subPrice = Number(p.salePriceSpec) > 0
    ? Number(p.salePriceSpec)
    : (packQty > 1 ? Math.round(((Number(p.salePrice) || 0) / packQty) * 100) / 100 : (Number(p.salePrice) || 0))
  return subPrice.toFixed(2)
}

function selectProduct(p) {
  const exists = ship.value.items.find(item => item.productId === p.productId)
  if (exists) { proxy.$modal.msgWarning('该货品已添加'); return }
  const packQty = Number(p.packQty) || 1
  const productUnit = p.unit
  const productSpec = p.spec
  const backendSalePrice = Number(p.salePriceSpec) > 0
    ? Number(p.salePriceSpec)
    : (packQty > 1 ? Math.round(((Number(p.salePrice) || 0) / packQty) * 100) / 100 : (Number(p.salePrice) || 0))
  const mainPrice = packQty > 1 ? Math.round(backendSalePrice * packQty * 100) / 100 : backendSalePrice

  // 方案内货品：数量受明细可出上限约束（可出=方案数量-已出货-在途出库）
  const planItem = (ship.value.plan?.items || []).find(it => it.productId === p.productId)
  if (planItem) {
    let maxQuantity = planItem.availableQuantity !== undefined && planItem.availableQuantity !== null
      ? Number(planItem.availableQuantity) || 0
      : (Number(planItem.remainingQuantity) || 0)
    if (maxQuantity < 0) maxQuantity = 0
    if (maxQuantity <= 0) { proxy.$modal.msgWarning('该货品方案可出数量已用完，无法添加'); return }
    // 方案明细快照价优先（副单位价），主单位显示价=副价×packQty
    const planSalePrice = Number(planItem.salePrice) > 0 ? Number(planItem.salePrice) : backendSalePrice
    const planMainPrice = packQty > 1 ? Math.round(planSalePrice * packQty * 100) / 100 : planSalePrice
    const displayMaxQuantity = packQty > 1 ? Math.round((maxQuantity / packQty) * 10000) / 10000 : maxQuantity
    ship.value.items.push({
      planItemId: planItem.itemId,
      productId: p.productId,
      productName: p.productName,
      supplierId: planItem.supplierId ?? p.supplierId,
      supplierName: planItem.supplierName || p.supplierName || '',
      productUnit,
      productSpec,
      packQty,
      unitType: '1',
      _prevUnitType: '1',
      salePrice: planMainPrice,
      quantity: displayMaxQuantity,
      maxQuantity,
      displayMaxQuantity,
      amount: Math.round(displayMaxQuantity * planMainPrice * 100) / 100
    })
    productPickerOpen.value = false
    return
  }

  // 方案外货品：无数量上限，仅受方案剩余可出金额限制（金额硬拦截）
  ship.value.items.push({
    planItemId: undefined,
    productId: p.productId,
    productName: p.productName,
    supplierId: p.supplierId,
    supplierName: p.supplierName || '',
    productUnit,
    productSpec,
    packQty,
    unitType: '1',
    _prevUnitType: '1',
    salePrice: mainPrice,
    quantity: 0,
    maxQuantity: 0,
    displayMaxQuantity: 0,
    amount: 0
  })
  productPickerOpen.value = false
}

/* ---------------- 收货地址池 ---------------- */
function loadAddresses(enterpriseId) {
  ship.value.addressOptions = []
  ship.value.addressId = undefined
  if (!enterpriseId) return
  listAddress({ enterpriseId, pageNum: 1, pageSize: 100 }).then(res => {
    ship.value.addressOptions = res.rows || []
    const def = ship.value.addressOptions.find(a => a.isDefault === '1')
    if (def) onAddressSelect(def.addressId)
  })
}

function onAddressSelect(addressId) {
  const a = ship.value.addressOptions.find(x => String(x.addressId) === String(addressId))
  if (a) {
    ship.value.contactPerson = a.receiverName || ''
    ship.value.contactPhone = a.receiverPhone || ''
    ship.value.shippingAddress = a.receiverAddress || ''
    ship.value.addressId = a.addressId
  }
}

/* ---------------- 提交出货 ---------------- */
function submitShip() {
  if (!ship.value.planId || !ship.value.plan) { proxy.$modal.msgWarning('请选择方案'); return }
  const items = ship.value.items
    .filter(i => (Number(i.quantity) || 0) > 0)
    .map(i => ({ planItemId: i.planItemId, productId: i.productId, unitType: i.unitType, originalQuantity: Number(i.quantity) || 0 }))
  if (items.length === 0) { proxy.$modal.msgWarning('请至少填写一项出货数量'); return }
  if (!ship.value.warehouseId) { proxy.$modal.msgWarning('请选择出库仓库'); return }
  // 金额硬上限：超出剩余可出金额直接拦截（服务端同口径硬校验，按扣减额度判断）
  if (overLimit.value) {
    proxy.$modal.msgError(`本次出货扣减额度 ${totalConsumeAmount.value} 超出方案剩余可出金额，请调整出货数量`)
    return
  }
  submitting.value = true
  createStockOutFromPlan({
    planId: ship.value.planId,
    items,
    warehouseId: ship.value.warehouseId,
    shipData: {
      shipType: ship.value.shipType,
      contactPerson: ship.value.contactPerson || '',
      contactPhone: ship.value.contactPhone || '',
      shippingAddress: ship.value.shippingAddress || '',
      addressId: ship.value.addressId,
      saveAddress: ship.value.saveAddress ? 1 : 0
    }
  }).then(res => {
    // 超预付款出货单需财务审核：追加提示，避免用户误以为已可出库
    if (res?.msg && String(res.msg).includes('财务审核')) {
      proxy.$modal.msgWarning(res.msg)
    }
    emit('success', res?.data || null)
    emit('update:open', false)
  }).catch(() => {}).finally(() => { submitting.value = false })
}
</script>

<style scoped>
.ship-items-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin: 4px 0 8px;
}
.ship-items-title {
  font-weight: 600;
}
.ship-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  width: 100%;
}
.ship-footer-info {
  display: flex;
  align-items: center;
  gap: 16px;
}
.ship-footer-sub {
  color: var(--el-text-color-secondary);
}
.ship-footer-sub strong {
  color: var(--el-color-primary);
}
.ship-footer-warn {
  color: #f56c6c;
  margin-left: 8px;
}
.product-picker-tip {
  margin-top: 8px;
  font-size: 12px;
  color: var(--el-text-color-secondary);
}
</style>
