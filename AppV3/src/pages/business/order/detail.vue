<template>
  <view class="detail-container">
    <view class="order-info">
      <view class="info-header">
        <text class="order-no">{{ orderInfo.orderNo || ('ORD' + orderInfo.orderId) }}</text>
        <view class="status-tag" :class="'status-' + getStatusClass()">
          {{ getStatusText() }}
        </view>
      </view>

      <view class="info-body">
        <!-- 一行两列：企业|门店、客户|店销、销售|管理、部门|开单 -->
        <view class="info-row">
          <view class="info-cell">
            <text class="label">企业</text>
            <text class="value">{{ orderInfo.enterpriseName || orderInfo.enterprise_name || '-' }}</text>
          </view>
          <view class="info-cell">
            <text class="label">门店</text>
            <text class="value">{{ orderInfo.storeName || orderInfo.store_name || '-' }}</text>
          </view>
        </view>

        <view class="info-row">
          <view class="info-cell">
            <text class="label">客户</text>
            <text class="value">{{ orderInfo.customerName || orderInfo.customer_name || '-' }}</text>
          </view>
          <view class="info-cell" v-if="detailMode !== 'operation'">
            <text class="label">店销</text>
            <text class="value">{{ orderInfo.storeDealer || orderInfo.store_dealer || '-' }}</text>
          </view>
          <view class="info-cell" v-else>
            <text class="label">操作人</text>
            <text class="value">{{ orderInfo.operatorName || '-' }}</text>
          </view>
        </view>

        <view class="info-row" v-if="detailMode !== 'operation'">
          <view class="info-cell">
            <text class="label">销售</text>
            <text class="value">{{ orderInfo.salespersonNames || orderInfo.salesperson_names || '-' }}</text>
          </view>
          <view class="info-cell">
            <text class="label">管理</text>
            <text class="value">{{ orderInfo.managerNames || orderInfo.manager_names || '-' }}</text>
          </view>
        </view>

        <view class="info-row" v-if="detailMode !== 'operation'">
          <view class="info-cell">
            <text class="label">部门</text>
            <text class="value">{{ orderInfo.deptName || orderInfo.dept_name || '-' }}</text>
          </view>
          <view class="info-cell">
            <text class="label">开单</text>
            <text class="value">{{ orderInfo.creatorUserName || orderInfo.creator_user_name || '-' }}</text>
          </view>
        </view>

        <view class="info-row" v-if="detailMode !== 'operation' && !isRepayment && (orderInfo.packageName || orderInfo.package_name)">
          <view class="info-cell">
            <text class="label">套餐</text>
            <text class="value">{{ orderInfo.packageName || orderInfo.package_name }}</text>
          </view>
        </view>

        <!-- 金额组：成交|实付一行，欠款独占一行 -->
        <view class="info-row amount-row" v-if="detailMode !== 'operation'">
          <view class="info-cell">
            <text class="label">成交</text>
            <text class="value amount">¥{{ orderInfo.dealAmount || orderInfo.deal_amount || orderInfo.totalAmount || '0.00' }}</text>
          </view>
          <view class="info-cell">
            <text class="label">实付</text>
            <text v-if="Number(orderInfo.paidAmount || orderInfo.paid_amount || 0) > 0" class="value paid">¥{{ Number(orderInfo.paidAmount || orderInfo.paid_amount || 0).toFixed(2) }}</text>
            <text v-else class="value">-</text>
          </view>
        </view>
        <view class="info-row" v-if="detailMode !== 'operation' && Number(orderInfo.owedAmount || orderInfo.owed_amount || 0) > 0">
          <view class="info-cell">
            <text class="label">欠款</text>
            <text class="value owed">¥{{ Number(orderInfo.owedAmount || orderInfo.owed_amount || 0).toFixed(2) }}</text>
          </view>
        </view>

        <view class="info-row amount-row" v-if="detailMode === 'operation'">
          <view class="info-cell">
            <text class="label">金额</text>
            <text class="value amount">¥{{ orderInfo.dealAmount || orderInfo.deal_amount || orderInfo.totalAmount || '0.00' }}</text>
          </view>
          <view class="info-cell">
            <text class="label">时间</text>
            <text class="value">{{ formatTime(orderInfo.createTime) || '-' }}</text>
          </view>
        </view>

        <!-- 双审状态一行两列 -->
        <view class="info-row" v-if="detailMode !== 'operation'">
          <view class="info-cell">
            <text class="label">企业审核</text>
            <text class="audit-badge" :class="String(orderInfo.enterpriseAuditStatus ?? orderInfo.enterprise_audit_status ?? '0') === '1' ? 'passed' : 'pending'">
              {{ String(orderInfo.enterpriseAuditStatus ?? orderInfo.enterprise_audit_status ?? '0') === '1' ? '已审核' : '未审核' }}
            </text>
          </view>
          <view class="info-cell">
            <text class="label">财务审核</text>
            <text class="audit-badge" :class="String(orderInfo.financeAuditStatus ?? orderInfo.finance_audit_status ?? '0') === '1' ? 'passed' : 'pending'">
              {{ String(orderInfo.financeAuditStatus ?? orderInfo.finance_audit_status ?? '0') === '1' ? '已审核' : '未审核' }}
            </text>
          </view>
        </view>

        <view class="info-row" v-if="detailMode !== 'operation'">
          <view class="info-cell">
            <text class="label">时间</text>
            <text class="value">{{ formatTime(orderInfo.createTime) || '-' }}</text>
          </view>
        </view>

        <!-- 满意度（操作模式） -->
        <view v-if="detailMode === 'operation' && orderInfo.satisfaction != null && orderInfo.satisfaction !== ''" class="info-row">
          <view class="info-cell">
            <text class="label">满意度</text>
            <view class="star-list">
              <u-icon v-for="i in 5" :key="i"
                :name="i <= satisfactionValue ? 'star-fill' : 'star'"
                :size="28"
                :color="i <= satisfactionValue ? '#FFB800' : '#E5E6EB'">
              </u-icon>
            </view>
          </view>
        </view>

        <view v-if="detailMode === 'operation' && orderInfo.photos && orderInfo.photos.length > 0" class="info-row photo-row">
          <text class="label">照片</text>
          <scroll-view scroll-x class="photo-scroll">
            <view class="photo-list">
              <image v-for="(url, idx) in orderInfo.photos" :key="idx" :src="getImgUrl(url)" mode="aspectFill" class="photo-img" @click="previewImage(url, orderInfo.photos)" />
            </view>
          </scroll-view>
        </view>

        <view v-if="detailMode === 'operation' && orderInfo.feedback" class="info-row">
          <view class="info-cell">
            <text class="label">反馈</text>
            <text class="value remark-text">{{ orderInfo.feedback }}</text>
          </view>
        </view>

        <view v-if="detailMode !== 'operation' && (orderInfo.customerFeedback || orderInfo.customer_feedback)" class="info-row">
          <view class="info-cell">
            <text class="label">顾客反馈</text>
            <text class="value remark-text">{{ orderInfo.customerFeedback || orderInfo.customer_feedback }}</text>
          </view>
        </view>

        <view v-if="!detailMode || detailMode === 'order'" class="info-row" v-show="orderInfo.remark">
          <view class="info-cell">
            <text class="label">备注</text>
            <text class="value remark-text">{{ orderInfo.remark }}</text>
          </view>
        </view>
        <view v-else-if="detailMode === 'operation' && orderInfo.remark" class="info-row">
          <view class="info-cell">
            <text class="label">备注</text>
            <text class="value remark-text">{{ orderInfo.remark }}</text>
          </view>
        </view>
      </view>
    </view>

    <view class="items-section" v-if="orderItems.length > 0">
      <view class="section-header">
        <u-icon name="list" size="26" color="#86909C" />
        <text class="section-title">订单项目</text>
        <text class="item-count">{{ orderItems.length }}项</text>
      </view>

      <view v-for="(item, idx) in orderItems" :key="idx" class="item-card">
        <view class="item-header">
          <view class="item-left">
            <text class="item-index">{{ idx + 1 }}.</text>
            <text class="item-name">{{ item.productName || item.product_name || item.itemName || '-' }}</text>
            <u-tag v-if="item.serviceType === '2' || item.service_type === '2'" text="驻店操作" size="mini" type="warning" plain />
            <u-tag v-else-if="item.cardItemId || item.card_item_id" text="门店操作" size="mini" type="success" plain />
            <u-tag v-if="detailMode !== 'operation' && getItemPaymentMethod(item)" :text="getItemPaymentMethod(item)" size="mini" :type="getItemPaymentTagType(item)" plain />
          </view>
          <view class="item-right">
            <text class="item-count">{{ item.quantity || item.count || 0 }}次</text>
          </view>
        </view>

        <view class="item-body">
          <template v-if="detailMode !== 'operation'">
          <view class="info-line">
            <view class="info-left">
              <text class="info-label">单价</text>
              <text class="info-value price">¥{{ getUnitPrice(item) }}</text>
            </view>
            <view class="info-right">
              <text class="info-label">成交价</text>
              <text class="info-value amount">¥{{ getDisplayDealAmount(item) }}</text>
            </view>
          </view>

          <view class="info-line payment-detail-line" v-if="parseItemPaymentDetails(item).length > 0">
            <view class="info-left">
              <text class="info-label">付款</text>
            </view>
            <view class="payment-detail-lines">
              <view v-for="(d, di) in parseItemPaymentDetails(item)" :key="di" class="payment-detail-line-item">
                <text class="pd-method">{{ getPaymentDetailLabel(d) }}</text>
                <text class="pd-amount">¥{{ Number(d.amount || 0).toFixed(2) }}</text>
              </view>
            </view>
          </view>

          <view class="info-line summary-line">
            <view class="info-left">
              <template v-if="getOwedAmount(item) > 0">
                <text class="info-label">欠款</text>
                <text class="info-value owed">¥{{ getOwedAmount(item) }}</text>
              </template>
            </view>
            <view class="info-right">
              <text class="info-label">实付</text>
              <text class="info-value paid">¥{{ getDisplayPaidAmount(item) }}</text>
            </view>
          </view>
          </template>

          <template v-else>
          <view class="info-line">
            <view class="info-left">
              <text class="info-label">单价</text>
              <text class="info-value price">¥{{ getUnitPrice(item) }}</text>
            </view>
            <view class="info-right">
              <text class="info-label">消耗金额</text>
              <text class="info-value amount">¥{{ item.dealAmount || item.deal_amount || '0.00' }}</text>
            </view>
          </view>
          </template>
        </view>
      </view>
    </view>

    <view class="audit-section" v-if="detailMode !== 'operation' && canAudit && !isRefundLocked()">
      <view class="section-title">审核操作</view>
      <view class="audit-btns">
        <u-button v-if="fEnterpriseAudit() !== '1' && fFinanceAudit() !== '1' && checkPermi('business:order:enterpriseAudit')" type="primary" text="企业审核" @click="handleEnterpriseAudit"></u-button>
        <u-button v-if="fEnterpriseAudit() === '1' && fFinanceAudit() !== '1' && checkPermi('business:order:enterpriseAudit')" type="warning" plain text="关闭企业审核" @click="handleEnterpriseAuditClose"></u-button>
        <u-button v-if="fEnterpriseAudit() === '1' && fFinanceAudit() !== '1' && checkPermi('business:order:financeAudit')" type="success" text="财务审核" @click="handleFinanceAudit"></u-button>
        <u-button v-if="fFinanceAudit() === '1' && fPrepStatus() !== '1' && checkPermi('business:order:financeAudit')" type="warning" plain text="关闭财务审核" @click="handleFinanceAuditClose"></u-button>
        <u-button v-if="fOrderStatus() !== '4' && fOrderStatus() !== '5' && fEnterpriseAudit() !== '1' && fFinanceAudit() !== '1' && fPrepStatus() !== '1' && checkPermi('business:order:cancel')" type="error" plain text="取消订单" @click="handleCancelOrder"></u-button>
      </view>
    </view>
  </view>
</template>

<script setup>
/**
 * @description 订单详情页 - 订单/操作记录详情与审核
 * @description 支持两种详情模式：order（订单模式，展示品项/金额/审核）和
 * operation（操作记录模式，展示满意度/照片/反馈），支持企业审核和财务审核操作
 */
import { ref, computed, onMounted } from 'vue'
import { getSalesOrder, enterpriseAudit, financeAudit, cancelOrder } from '@/api/business/salesOrder'
import { getOperationRecord } from '@/api/business/operationRecord'
import { getRepayment } from '@/api/business/repayment'
import { usePaymentMethod } from '@/composables/usePaymentMethod'
import { checkPermi } from '@/utils/permission'

const orderInfo = ref({})
const orderItems = ref([])
const orderId = ref(null)
/** 详情模式：order-订单 / operation-操作记录 */
const detailMode = ref('order')

/** 是否还款订单（sourceType='2'），还款订单不展示套餐 */
const isRepayment = computed(() => String(orderInfo.value.sourceType ?? orderInfo.value.source_type ?? '') === '2')

/** 是否可审核：订单未取消/未退款终结时展示审核操作区 */
const canAudit = computed(() => {
  const status = String(orderInfo.value.orderStatus ?? orderInfo.value.status ?? '')
  return status !== '4' && status !== '5'
})

/* ===== 字段取值（兼容蛇形/驼峰） ===== */
function fOrderStatus() { return String(orderInfo.value.order_status ?? orderInfo.value.orderStatus ?? orderInfo.value.status ?? '') }
function fRefundStatus() { return String(orderInfo.value.refund_status ?? orderInfo.value.refundStatus ?? '0') }
function fEnterpriseAudit() { return String(orderInfo.value.enterprise_audit_status ?? orderInfo.value.enterpriseAuditStatus ?? '0') }
function fFinanceAudit() { return String(orderInfo.value.finance_audit_status ?? orderInfo.value.financeAuditStatus ?? '0') }
function fPrepStatus() { return String(orderInfo.value.prep_status ?? orderInfo.value.prepStatus ?? '0') }

/** 退单进行中或订单已退款终结时锁定审核/取消 */
function isRefundLocked() {
  return ['1', '2'].includes(fRefundStatus()) || fOrderStatus() === '5'
}

const satisfactionValue = ref(0)

/** 订单状态编码映射为中文名称 */
function getOrderStatusName(status) {
  if (!status && status !== 0) return '未知'
  const statusMap = {
    '0': '待确认',
    '1': '企业已审',
    '2': '财务已审',
    '4': '已取消'
  }
  return statusMap[String(status)] || '未知'
}

function getStatusText() {
  if (detailMode.value === 'operation') {
    const opType = orderInfo.value.operationType || orderInfo.value.operation_type
    const typeMap = { '0': '持卡操作', '1': '体验操作' }
    return typeMap[String(opType)] || '操作'
  }
  // 退单状态优先展示（对齐 Web 端）
  const rs = fRefundStatus()
  if (rs === '1') return '退单申请中'
  if (rs === '2') return '退单审核中'
  if (fOrderStatus() === '5') return `已退款 ¥${Number(orderInfo.value.refund_amount ?? orderInfo.value.refundAmount ?? 0).toFixed(2)}`
  return getOrderStatusName(orderInfo.value.orderStatus || orderInfo.value.status)
}

function getStatusClass() {
  if (detailMode.value === 'operation') {
    const opType = orderInfo.value.operationType || orderInfo.value.operation_type
    return String(opType) === '1' ? '4' : '1'
  }
  const rs = fRefundStatus()
  if (rs === '1' || rs === '2') return 'refund'
  if (fOrderStatus() === '5') return '4'
  return String(orderInfo.value.orderStatus || orderInfo.value.status || '0')
}

function formatTime(time) { if (!time) return ''; return String(time).substring(0, 16) }

/** 计算品项单次价：方案价÷次数 */
function getUnitPrice(item) {
  const qty = Number(item.quantity || item.count || 1)
  const price = Number(item.dealAmount || item.deal_amount || 0)
  if (qty <= 0) return '0.00'
  return (price / qty).toFixed(2)
}

/** 计算品项欠款金额：成交金额-实付金额，最小为0 */
function getOwedAmount(item) {
  const deal = Number(item.dealAmount || item.deal_amount || 0)
  const paid = Number(item.paidAmount || item.paid_amount || 0)
  return Math.max(0, deal - paid).toFixed(2)
}

/** 显示成交金额：根据订单类型判断 */
function getDisplayDealAmount(item) {
  const sourceType = orderInfo.value.sourceType || orderInfo.value.source_type
  if (sourceType === '2') return '-'
  return Number(item.dealAmount || item.deal_amount || 0).toFixed(2)
}

/** 显示实付金额：根据订单类型判断 */
function getDisplayPaidAmount(item) {
  const sourceType = orderInfo.value.sourceType || orderInfo.value.source_type
  const paid = Number(item.paidAmount || item.paid_amount || 0)
  if (sourceType === '1') return '-'
  return paid.toFixed(2)
}

/** 付款方式名称：统一从字典 biz_payment_method 加载 */
const { loadPaymentMethods, getPaymentMethodName: dictPaymentMethodName } = usePaymentMethod()
function getItemPaymentMethod(item) {
  const method = item.paymentMethod || item.payment_method
  if (!method) return ''
  return dictPaymentMethodName(method)
}

/** 付款方式编码映射为中文名称（含明细行使用） */
function getPaymentMethodName(method) {
  return dictPaymentMethodName(method) || '-'
}

/** 付款明细行标签：耗卡按固定槽位显示耗卡1/耗卡2/耗卡3，与导出列一一对应 */
function getPaymentDetailLabel(detail) {
  if (detail.method === 'card') return '耗卡' + (detail.slot || '')
  return getPaymentMethodName(detail.method)
}

/** 耗卡固定槽位归一化：无槽位旧数据按出现顺序补1-3，保证展示与导出列对位一致 */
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

/** 解析品项付款明细（JSON字符串或回退单方式，对齐 Web parsePaymentDetails） */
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
  const method = item.paymentMethod || item.payment_method
  if (!method) return []
  const paid = parseFloat(item.paidAmount ?? item.paid_amount) || 0
  return normalizeDetailSlots([{ method, amount: paid }])
}

function getItemPaymentTagType(item) {
  const method = item.paymentMethod || item.payment_method
  const map = { cash: 'warning', card: 'success', gift: '' }
  return map[method] || 'info'
}

/** 聚合操作项照片（操作前/操作后字段兼容逗号分隔字符串与JSON数组），去重后返回路径列表 */
function collectPhotos(items) {
  const out = []
  ;(items || []).forEach(it => {
    ;[it.beforePhoto || it.before_photo, it.afterPhoto || it.after_photo].forEach(raw => {
      if (!raw) return
      let arr = []
      if (Array.isArray(raw)) arr = raw
      else {
        const s = String(raw).trim()
        if (s.startsWith('[')) {
          try { arr = JSON.parse(s) || [] } catch (e) { arr = [s] }
        } else {
          arr = s.split(',')
        }
      }
      arr.forEach(p => {
        const v = String(p).trim()
        if (v && !out.includes(v)) out.push(v)
      })
    })
  })
  return out
}

/** 根据图片路径拼接完整URL，处理相对路径和绝对路径 */
function getImgUrl(path) {
  if (!path) return ''
  if (String(path).startsWith('http')) return path
  if (String(path).startsWith('/profile/')) return path
  return '/profile/upload/' + path
}

/** 预览图片，使用uni.previewImage全屏查看 */
function previewImage(current, urls) {
  const fullUrls = urls.map(url => getImgUrl(url)).filter(Boolean)
  uni.previewImage({ current: getImgUrl(current), urls: fullUrls })
}

/** 加载订单/操作记录详情，根据detailMode区分两种模式，操作记录模式需额外映射字段 */
async function loadDetail() {
  if (!orderId.value) return
  try {
    uni.showLoading({ title: '加载中...' })

    let data
    if (detailMode.value === 'operation') {
      const response = await getOperationRecord(orderId.value)
      data = response.data || response

      const record = data.record || data
      const items = (data.items && data.items.length > 0) ? data.items : [record]

      orderInfo.value = {
        recordId: record.recordId || record.record_id,
        orderNo: record.packageNo || ('OPR' + (record.recordId || record.record_id)),
        operationType: record.operationType || record.operation_type,
        customerName: record.customerName || record.customer_name,
        enterpriseName: data.enterpriseName || data.enterprise_name || record.enterpriseName || record.enterprise_name,
        storeName: data.storeName || data.store_name || record.storeName || record.store_name,
        dealAmount: data.totalAmount || data.total_amount || record.consumeAmount || record.consume_amount || 0,
        totalAmount: data.totalAmount || data.total_amount || record.consumeAmount || record.consume_amount || 0,
        createTime: record.operationDate || record.operation_date || record.createTime || record.create_time,
        remark: record.remark,
        operatorName: record.operatorUserName || record.operator_user_name,
        satisfaction: record.satisfaction,
        feedback: record.customerFeedback || record.customer_feedback,
        photos: collectPhotos(items)
      }

      satisfactionValue.value = Number(record.satisfaction) || 0

      orderItems.value = items.map(item => ({
        product_name: item.productName || item.product_name,
        productName: item.productName || item.product_name,
        quantity: item.operationQuantity || item.operation_quantity,
        count: item.operationQuantity || item.operation_quantity,
        planPrice: Number(item.consumeAmount || item.consume_amount || item.trialPrice || item.trial_price || 0),
        dealAmount: Number(item.consumeAmount || item.consume_amount || item.trialPrice || item.trial_price || 0),
        paidAmount: Number(item.consumeAmount || item.consume_amount || item.trialPrice || item.trial_price || 0)
      }))
    } else if (detailMode.value === 'repayment') {
      // 还款档案 source_id 为还款记录ID（历史档案也可能直接存还款订单ID）：
      // 先按还款记录取其还款订单，取不到（记录不存在）时再按订单ID兜底查询
      let rid = null
      try {
        const rpRes = await getRepayment(orderId.value)
        const rp = rpRes ? rpRes.data : null
        if (rp) rid = rp.repaymentOrderId || rp.repayment_order_id || rp.orderId || rp.order_id || null
      } catch (e) {
        // 仅“还款记录不存在”允许按订单ID兜底；权限等其他错误直接抛出，避免误查到无关订单
        const msg = (e && e.message) || ''
        if (!msg.includes('不存在')) throw e
      }
      if (rid) {
        orderId.value = rid
        // 已定位到订单，后续刷新/审核按订单处理
        detailMode.value = 'order'
      }
      const response = await getSalesOrder(orderId.value)
      data = response.data || response
      orderInfo.value = data
      orderItems.value = data.items || []
    } else {
      const response = await getSalesOrder(orderId.value)
      data = response.data || response
      orderInfo.value = data
      orderItems.value = data.items || []
    }
  } catch (e) { console.error('加载订单详情失败:', e); uni.showToast({ title: '加载失败', icon: 'none' }) }
  finally { uni.hideLoading() }
}

/** 企业审核，弹出确认框后调用企业审核接口，成功后刷新详情 */
async function handleEnterpriseAudit() {
  uni.showModal({ title: '提示', content: '确认企业审核通过?', success: async (res) => {
    if (res.confirm) {
      try { await enterpriseAudit(orderId.value); uni.showToast({ title: '审核成功', icon: 'success' }); loadDetail() }
      catch (e) { console.error('审核失败:', e) }
    }
  }})
}

/** 关闭企业审核（回退至未审核） */
async function handleEnterpriseAuditClose() {
  uni.showModal({ title: '提示', content: '确认关闭企业审核？关闭后订单回退至未审核状态。', success: async (res) => {
    if (res.confirm) {
      try { await enterpriseAudit(orderId.value, 'close'); uni.showToast({ title: '已关闭企业审核', icon: 'success' }); loadDetail() }
      catch (e) { console.error('关闭企业审核失败:', e) }
    }
  }})
}

/** 财务审核，弹出确认框后调用财务审核接口，成功后刷新详情（透支等提示随接口返回展示） */
async function handleFinanceAudit() {
  uni.showModal({ title: '提示', content: '确认财务审核通过?', success: async (res) => {
    if (res.confirm) {
      try {
        const ret = await financeAudit(orderId.value)
        const hint = ret && ret.msg && ret.msg !== '操作成功' ? ret.msg : '审核成功'
        uni.showToast({ title: hint, icon: 'none' })
        loadDetail()
      }
      catch (e) { console.error('审核失败:', e) }
    }
  }})
}

/** 关闭财务审核（回退至企业已审） */
async function handleFinanceAuditClose() {
  uni.showModal({ title: '提示', content: '确认关闭财务审核？关闭后订单回退至企业已审状态。', success: async (res) => {
    if (res.confirm) {
      try { await financeAudit(orderId.value, 'close'); uni.showToast({ title: '已关闭财务审核', icon: 'success' }); loadDetail() }
      catch (e) { console.error('关闭财务审核失败:', e) }
    }
  }})
}

async function handleCancelOrder() {
  uni.showModal({ title: '提示', content: '确认取消该订单？取消后不可恢复。', success: async (res) => {
    if (res.confirm) {
      try { await cancelOrder(orderId.value); uni.showToast({ title: '取消成功', icon: 'success' }); loadDetail() }
      catch (e) { console.error('取消失败:', e) }
    }
  }})
}

onMounted(() => {
  const pages = getCurrentPages()
  const options = pages[pages.length - 1].options || {}
  orderId.value = options.id ? parseInt(options.id) : null
  detailMode.value = options.type || 'order'
  loadPaymentMethods()

  uni.setNavigationBarTitle({
    title: detailMode.value === 'operation' ? '操作详情' : detailMode.value === 'repayment' ? '还款详情' : '订单详情'
  })

  if (detailMode.value === 'order' && orderId.value) {
    getSalesOrder(orderId.value).then(response => {
      const data = response.data || response
      if (String(data.source_type || data.sourceType || '0') === '1') {
        detailMode.value = 'operation'
        uni.setNavigationBarTitle({ title: '操作详情' })
      }
    }).catch(() => {})
  }

  loadDetail()
})
</script>

<style lang="scss" scoped>
page { background-color: #F5F7FA; }
.detail-container { min-height: 100vh; padding: 24rpx; }

/* ========== 订单基本信息卡片 ========== */
.order-info {
  background: #fff;
  border-radius: 20rpx;
  padding: 32rpx 28rpx;
  margin-bottom: 24rpx;
  box-shadow: 0 8rpx 24rpx rgba(29, 56, 140, 0.07);
}

.info-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 26rpx;
  padding-bottom: 22rpx;
  border-bottom: 1rpx solid #F2F3F5;
}

.order-no {
  font-size: 32rpx;
  font-weight: 700;
  color: #1D2129;
  letter-spacing: 1rpx;
}

.status-tag {
  padding: 8rpx 24rpx;
  border-radius: 999rpx;
  font-size: 22rpx;
  font-weight: 600;
  letter-spacing: 1rpx;

  &.status-0 { background: #FFF7E8; color: #FF7D00; }
  &.status-1 { background: #E8F0FE; color: #3D6DF7; }
  &.status-2 { background: #E8FFEA; color: #00B42A; }
  &.status-4 { background: #F2F3F5; color: #86909C; }
  &.status-refund { background: #FFF7E8; color: #FF7D00; }
}

/* 审核状态徽标 */
.audit-badge {
  padding: 6rpx 18rpx;
  border-radius: 999rpx;
  font-size: 22rpx;
  font-weight: 500;
  &.passed { background: #E8FFEA; color: #00B42A; }
  &.pending { background: #FFF7E8; color: #FF7D00; }
}

/* 品项付款明细行 */
.payment-detail-line { align-items: flex-start; }
.payment-detail-lines { flex: 1; display: flex; flex-direction: column; gap: 6rpx; }
.payment-detail-line-item { display: flex; align-items: center; justify-content: flex-end; gap: 12rpx; }
.pd-method { font-size: 22rpx; color: #FF7D00; background: #FFF7E8; border-radius: 16rpx; padding: 2rpx 14rpx; }
.pd-amount { font-size: 24rpx; color: #1D2129; font-weight: 500; }

.info-body {
  display: flex;
  flex-direction: column;
  gap: 18rpx;
}

/* 一行两列信息行：标签统一宽度、内容左对齐 */
.info-row {
  display: flex;
  align-items: flex-start;
  gap: 24rpx;

  &.amount-row {
    margin-top: 8rpx;
    padding: 18rpx 20rpx;
    background: linear-gradient(90deg, #F3F7FF 0%, #FAFCFF 100%);
    border-radius: 12rpx;
  }

  &.photo-row {
    align-items: flex-start;

    .photo-scroll {
      flex: 1;
      white-space: nowrap;
    }

    .photo-list {
      display: inline-flex;
      gap: 12rpx;
    }

    .photo-img {
      width: 120rpx;
      height: 120rpx;
      border-radius: 8rpx;
      border: 1rpx solid #EBEEF5;
    }
  }
}

.info-cell {
  flex: 1;
  min-width: 0;
  display: flex;
  align-items: flex-start;
  gap: 12rpx;
}

.star-list {
  display: flex;
  align-items: center;
  gap: 4rpx;
  flex: 1;
}

.label {
  font-size: 24rpx;
  color: #86909C;
  /* 标签统一宽度，内容左对齐成列 */
  width: 100rpx;
  flex-shrink: 0;
  line-height: 1.5;
}

.value {
  font-size: 26rpx;
  color: #1D2129;
  flex: 1;
  min-width: 0;
  line-height: 1.5;
  word-break: break-all;

  &.amount {
    color: #1D2129;
    font-weight: 600;
    font-size: 28rpx;
    white-space: nowrap;
  }

  &.paid {
    color: #00B42A;
    font-weight: 600;
    white-space: nowrap;
  }

  &.owed {
    color: #F53F3F;
    font-weight: 600;
    white-space: nowrap;
  }

  &.remark-text {
    word-break: break-all;
  }
}

/* ========== 订单项目区域（扁平化设计）========== */
.items-section {
  background: #fff;
  border-radius: 20rpx;
  padding: 28rpx;
  margin-bottom: 24rpx;
  box-shadow: 0 8rpx 24rpx rgba(29, 56, 140, 0.07);
}

.section-header {
  display: flex;
  align-items: center;
  gap: 10rpx;
  margin-bottom: 20rpx;
  padding-bottom: 16rpx;
  border-bottom: 1rpx solid #F2F3F5;

  .section-title {
    font-size: 29rpx;
    font-weight: 600;
    color: #1D2129;
  }

  .item-count {
    font-size: 22rpx;
    color: #3D6DF7;
    background: #EDF2FE;
    padding: 4rpx 16rpx;
    border-radius: 999rpx;
    margin-left: auto;
  }
}

.item-card {
  padding: 20rpx;
  margin-bottom: 16rpx;
  background: #F8FAFF;
  border: 1rpx solid #EEF2FB;
  border-radius: 14rpx;

  &:last-child {
    margin-bottom: 0;
  }
}

.item-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16rpx;

  .item-left {
    display: flex;
    align-items: baseline;
    gap: 12rpx;
    flex: 1;
  }

  .item-right {
    display: flex;
    align-items: center;
    gap: 12rpx;
    flex-shrink: 0;
    margin-left: auto;
  }

  .item-index {
    font-size: 26rpx;
    color: #86909C;
    font-weight: 500;
  }

  .item-name {
    font-size: 27rpx;
    color: #1D2129;
    font-weight: 500;
  }

  .item-count {
    font-size: 24rpx;
    color: #3D6DF7;
    font-weight: 600;
  }

  .deal-tag {
    font-size: 21rpx;
    color: #00B42A;
    background: transparent;
    border: 1rpx solid #00B42A;
    padding: 2rpx 12rpx;
    border-radius: 4rpx;
    white-space: nowrap;
  }
}

.item-body {
  display: flex;
  flex-direction: column;
  gap: 12rpx;
}

.info-line {
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 25rpx;
  line-height: 1.6;

  .info-left {
    display: flex;
    align-items: center;
    gap: 8rpx;
    flex: 1;
  }

  .info-right {
    display: flex;
    align-items: center;
    gap: 8rpx;
    flex-shrink: 0;
    margin-left: auto;
  }

  .info-label {
    color: #86909C;
    white-space: nowrap;
    font-size: 24rpx;
  }

  .info-value {
    color: #4E5969;
    font-size: 25rpx;

    &.price {
      color: #1D2129;
      font-weight: 500;
    }

    &.amount {
      color: #FF6B35;
      font-weight: 600;
    }

    &.paid {
      color: #00B42A;
      font-weight: 500;
    }

    &.owed {
      color: #F56C6C;
      font-weight: 500;
    }
  }

  .info-gap {
    width: 16rpx;
  }

  &.summary-line {
    margin-top: 4rpx;
    padding-top: 6rpx;
  }
}

/* ========== 审核操作区域 ========== */
.audit-section {
  background: #fff;
  border-radius: 20rpx;
  padding: 28rpx;
  box-shadow: 0 8rpx 24rpx rgba(29, 56, 140, 0.07);

  .section-title {
    display: flex;
    align-items: center;
    font-size: 29rpx;
    font-weight: 600;
    color: #1D2129;
    margin-bottom: 20rpx;

    &::before {
      content: '';
      width: 6rpx;
      height: 28rpx;
      border-radius: 3rpx;
      background: linear-gradient(180deg, #3D6DF7 0%, #5B8FF9 100%);
      margin-right: 12rpx;
    }
  }
}

.audit-btns {
  display: flex;
  gap: 20rpx;

  .u-button {
    flex: 1;
  }
}
</style>
