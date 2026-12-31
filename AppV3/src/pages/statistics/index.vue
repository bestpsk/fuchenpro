<template>
  <view class="stats-page">
    <view class="tab-bar">
      <view
        v-for="(tab, idx) in tabs"
        :key="idx"
        class="tab-item"
        :class="{ active: currentTab === idx }"
        @click="switchTab(idx)"
      >
        <text class="tab-text">{{ tab.label }}</text>
        <view v-if="currentTab === idx" class="tab-indicator"></view>
      </view>
    </view>

    <scroll-view scroll-y class="tab-content">

      <view v-if="currentTab === 0" class="biz-section">
        <view class="time-filter">
          <view
            v-for="t in bizTimeOptions"
            :key="t.value"
            class="time-tag"
            :class="{ active: bizTimeType === t.value }"
            @click="selectBizTime(t.value)"
          >{{ t.label }}</view>
        </view>

        <view v-if="bizTimeType === 'custom'" class="date-range-picker">
          <view class="date-item" @click="showStartDatePicker = true">
            <u-icon name="calendar" size="14" color="#86909C"></u-icon>
            <text :class="{ 'date-placeholder': !customStartDate }">{{ customStartDate || '开始日期' }}</text>
          </view>
          <text class="date-separator">至</text>
          <view class="date-item" @click="showEndDatePicker = true">
            <u-icon name="calendar" size="14" color="#86909C"></u-icon>
            <text :class="{ 'date-placeholder': !customEndDate }">{{ customEndDate || '结束日期' }}</text>
          </view>
          <view class="date-confirm-btn" @click="confirmCustomDate">
            <text>查询</text>
          </view>
        </view>

        <u-datetime-picker
          :show="showStartDatePicker"
          v-model="startDatePickerValue"
          mode="date"
          title="选择开始日期"
          @confirm="onStartDateConfirm"
          @cancel="showStartDatePicker = false"
          @close="showStartDatePicker = false"
        ></u-datetime-picker>

        <u-datetime-picker
          :show="showEndDatePicker"
          v-model="endDatePickerValue"
          mode="date"
          title="选择结束日期"
          @confirm="onEndDateConfirm"
          @cancel="showEndDatePicker = false"
          @close="showEndDatePicker = false"
        ></u-datetime-picker>

        <view class="dept-filter">
          <view class="dept-select" @click="openDeptSelect">
            <u-icon name="home" size="14" color="#3D6DF7"></u-icon>
            <text class="dept-select-text" :class="{ 'date-placeholder': !bizDeptId }">{{ getDeptNameById(bizDeptId) || '全部部门' }}</text>
            <u-icon name="arrow-right" size="12" color="#86909C"></u-icon>
          </view>
        </view>

        <view class="stat-cards-grid">
          <view class="stat-card blue-card">
            <text class="sc-label">成交客数</text>
            <text class="sc-value">{{ currentBizData.dealCustomer }}</text>
          </view>
          <view class="stat-card blue-card">
            <text class="sc-label">成交金额</text>
            <text class="sc-value">{{ currentBizData.dealAmount }}</text>
          </view>
          <view class="stat-card blue-card">
            <text class="sc-label">实付金额</text>
            <text class="sc-value">{{ currentBizData.paidAmount }}</text>
          </view>
          <view class="stat-card orange-card">
            <text class="sc-label">欠款金额</text>
            <text class="sc-value">{{ currentBizData.owedAmount }}</text>
          </view>
          <view class="stat-card orange-card">
            <text class="sc-label">现金</text>
            <text class="sc-value">{{ currentBizData.cashAmount }}</text>
          </view>
          <view class="stat-card orange-card">
            <text class="sc-label">耗卡</text>
            <text class="sc-value">{{ currentBizData.cardAmount }}</text>
          </view>
          <view class="stat-card purple-card">
            <text class="sc-label">赠送金额</text>
            <text class="sc-value">{{ currentBizData.giftAmount }}</text>
          </view>
          <view class="stat-card purple-card">
            <text class="sc-label">操作客数</text>
            <text class="sc-value">{{ currentBizData.operationCustomer }}</text>
          </view>
          <view class="stat-card purple-card">
            <text class="sc-label">操作金额</text>
            <text class="sc-value">{{ currentBizData.operationAmount }}</text>
          </view>
        </view>

        <view class="section-block">
          <view class="block-title">企业数据统计</view>
          <view v-if="enterpriseStats.length > 0" class="enterprise-list">
            <view v-for="item in enterpriseStats" :key="item.enterpriseId" class="enterprise-item">
              <view class="enterprise-header">
                <u-icon name="column-line" size="15" color="#3D6DF7"></u-icon>
                <text class="enterprise-name">{{ item.enterpriseName }}</text>
              </view>
              <view class="enterprise-stats-grid">
                <view class="es-item">
                  <text class="es-label">成交客户</text>
                  <text class="es-value blue">{{ item.dealCustomerCount }}</text>
                </view>
                <view class="es-item">
                  <text class="es-label">成交金额</text>
                  <text class="es-value blue">{{ formatAmount(item.dealAmount) }}</text>
                </view>
                <view class="es-item">
                  <text class="es-label">实付金额</text>
                  <text class="es-value blue">{{ formatAmount(item.paidAmount) }}</text>
                </view>
                <view class="es-item">
                  <text class="es-label">欠款金额</text>
                  <text class="es-value orange">{{ formatAmount(item.owedAmount) }}</text>
                </view>
                <view class="es-item">
                  <text class="es-label">现金</text>
                  <text class="es-value orange">{{ formatAmount(item.cashAmount) }}</text>
                </view>
                <view class="es-item">
                  <text class="es-label">耗卡</text>
                  <text class="es-value orange">{{ formatAmount(item.cardAmount) }}</text>
                </view>
                <view class="es-item">
                  <text class="es-label">赠送金额</text>
                  <text class="es-value purple">{{ formatAmount(item.giftAmount) }}</text>
                </view>
                <view class="es-item">
                  <text class="es-label">操作客数</text>
                  <text class="es-value purple">{{ item.operationCustomerCount }}</text>
                </view>
                <view class="es-item">
                  <text class="es-label">操作金额</text>
                  <text class="es-value purple">{{ formatAmount(item.operationAmount) }}</text>
                </view>
              </view>
            </view>
          </view>
          <view v-else class="empty-block">
            <text class="empty-text">暂无企业统计数据</text>
          </view>
        </view>

        <view class="section-block">
          <view class="block-title">销售排行</view>
          <view v-if="deptTop.length" class="rank-block">
            <view class="rank-subtitle">部门 TOP{{ deptTop.length }}（按成交金额）</view>
            <view v-for="(r, idx) in deptTop" :key="'d' + idx" class="rank-item">
              <view class="rank-no" :class="'top-' + (idx + 1)">{{ idx + 1 }}</view>
              <view class="rank-main">
                <view class="rank-name-row">
                  <u-icon name="column-line" size="15" color="#3D6DF7" style="margin-right: 8rpx; flex-shrink: 0;" />
                  <text class="rank-name">{{ r.deptName || '未知部门' }}</text>
                </view>
                <text class="rank-sub">成交客数 {{ r.dealCustomerCount || 0 }}</text>
              </view>
              <text class="rank-amount">{{ formatAmount(r.dealAmount) }}</text>
            </view>
          </view>
          <view v-if="userTop.length" class="rank-block">
            <view class="rank-subtitle">个人 TOP{{ userTop.length }}（按成交金额）</view>
            <view v-for="(r, idx) in userTop" :key="'u' + idx" class="rank-item">
              <view class="rank-no" :class="'top-' + (idx + 1)">{{ idx + 1 }}</view>
              <view class="rank-main">
                <view class="rank-name-row">
                  <u-icon name="column-line" size="15" color="#3D6DF7" style="margin-right: 8rpx; flex-shrink: 0;" />
                  <text class="rank-name">{{ r.userName || '-' }}</text>
                </view>
                <text class="rank-sub">{{ r.deptName ? r.deptName + ' · ' : '' }}成交客数 {{ r.dealCustomerCount || 0 }}</text>
              </view>
              <text class="rank-amount">{{ formatAmount(r.dealAmount) }}</text>
            </view>
          </view>
          <view v-if="!deptTop.length && !userTop.length" class="empty-block">
            <text class="empty-text">暂无排行数据</text>
          </view>
        </view>
      </view>

      <u-popup :show="showDeptSelect" mode="bottom" round="16" @close="showDeptSelect = false">
        <view class="dept-popup">
          <view class="dp-header">
            <text class="dp-title">选择部门</text>
            <view class="dp-close" @click="showDeptSelect = false">
              <u-icon name="close" size="18" color="#86909C"></u-icon>
            </view>
          </view>
          <view class="dp-search">
            <u-search v-model="deptKeyword" placeholder="搜索部门名称" :showAction="false"></u-search>
          </view>
          <scroll-view scroll-y class="dp-list">
            <view class="dp-option" @click="selectDept(null)">
              <text class="dp-name">全部部门</text>
              <u-icon v-if="!bizDeptId" name="checkmark" size="16" color="#3D6DF7"></u-icon>
            </view>
            <view v-for="d in filteredDeptOptions" :key="d.deptId" class="dp-option" @click="selectDept(d)">
              <text class="dp-name">{{ d.deptName }}</text>
              <u-icon v-if="String(bizDeptId) === String(d.deptId)" name="checkmark" size="16" color="#3D6DF7"></u-icon>
            </view>
            <view v-if="filteredDeptOptions.length === 0" class="empty-block">
              <text class="empty-text">未找到部门</text>
            </view>
          </scroll-view>
        </view>
      </u-popup>

      <view v-if="currentTab === 1" class="wms-section">
        <view class="time-filter">
          <view
            v-for="t in wmsTimeOptions"
            :key="t.value"
            class="time-tag"
            :class="{ active: wmsTimeType === t.value }"
            @click="changeWmsTime(t.value)"
          >{{ t.label }}</view>
        </view>

        <view class="stat-cards-grid">
          <view class="stat-card green-card">
            <text class="sc-label">入库金额</text>
            <text class="sc-value">{{ wmsSummary.stockInAmount }}</text>
            <text class="sc-sub">{{ wmsSummary.stockInCount }}种货品</text>
          </view>
          <view class="stat-card green-card">
            <text class="sc-label">出库金额</text>
            <text class="sc-value">{{ wmsSummary.stockOutAmount }}</text>
            <text class="sc-sub">{{ wmsSummary.stockOutCount }}种货品</text>
          </view>
        </view>

        <view class="section-block">
          <view class="block-header" @click="stockInExpanded = !stockInExpanded">
            <text class="block-title">入库汇总</text>
            <u-icon :name="stockInExpanded ? 'arrow-up' : 'arrow-down'" size="12" color="#86909C"></u-icon>
          </view>
          <view v-if="stockInExpanded" class="detail-list">
            <view v-for="(item, idx) in stockInData" :key="idx" class="detail-item">
              <view class="detail-left">
                <u-icon name="column-line" size="15" color="#3D6DF7" style="margin-right: 8rpx; flex-shrink: 0;" />
                <text class="detail-name">{{ item.productName }}</text>
              </view>
              <view class="detail-right">
                <text class="detail-qty">{{ item.totalQuantity || 0 }}件</text>
                <text class="detail-amount">¥{{ formatNum(item.totalAmount) }}</text>
              </view>
            </view>
            <view v-if="stockInData.length === 0" class="empty-block">
              <text class="empty-text">暂无入库数据</text>
            </view>
          </view>
        </view>

        <view class="section-block">
          <view class="block-header" @click="stockOutExpanded = !stockOutExpanded">
            <text class="block-title">出库汇总</text>
            <u-icon :name="stockOutExpanded ? 'arrow-up' : 'arrow-down'" size="12" color="#86909C"></u-icon>
          </view>
          <view v-if="stockOutExpanded" class="detail-list">
            <view v-for="(item, idx) in stockOutData" :key="idx" class="detail-item">
              <view class="detail-left">
                <u-icon name="column-line" size="15" color="#3D6DF7" style="margin-right: 8rpx; flex-shrink: 0;" />
                <text class="detail-name">{{ item.productName }}</text>
              </view>
              <view class="detail-right">
                <text class="detail-qty">{{ item.totalQuantity || 0 }}件</text>
                <text class="detail-amount">¥{{ formatNum(item.totalAmount) }}</text>
              </view>
            </view>
            <view v-if="stockOutData.length === 0" class="empty-block">
              <text class="empty-text">暂无出库数据</text>
            </view>
          </view>
        </view>

        <view class="section-block">
          <view class="block-header" @click="turnoverExpanded = !turnoverExpanded">
            <text class="block-title">库存周转</text>
            <u-icon :name="turnoverExpanded ? 'arrow-up' : 'arrow-down'" size="12" color="#86909C"></u-icon>
          </view>
          <view v-if="turnoverExpanded" class="detail-list">
            <view v-for="(item, idx) in turnoverData" :key="idx" class="detail-item turnover-item">
              <view class="detail-left">
                <u-icon name="column-line" size="15" color="#3D6DF7" style="margin-right: 8rpx; flex-shrink: 0;" />
                <text class="detail-name">{{ item.productName }}</text>
              </view>
              <view class="turnover-row">
                <view class="turnover-cell">
                  <text class="turnover-label">期初</text>
                  <text class="turnover-val">{{ item.beginQuantity || 0 }}</text>
                </view>
                <view class="turnover-cell in">
                  <text class="turnover-label">入</text>
                  <text class="turnover-val">{{ item.periodInQuantity || 0 }}</text>
                </view>
                <view class="turnover-cell out">
                  <text class="turnover-label">出</text>
                  <text class="turnover-val">{{ item.periodOutQuantity || 0 }}</text>
                </view>
                <view class="turnover-cell">
                  <text class="turnover-label">期末</text>
                  <text class="turnover-val end">{{ item.endQuantity || 0 }}</text>
                </view>
              </view>
            </view>
            <view v-if="turnoverData.length === 0" class="empty-block">
              <text class="empty-text">暂无周转数据</text>
            </view>
          </view>
        </view>
      </view>

      <view v-if="currentTab === 2" class="attend-section">
        <view class="month-selector">
          <view class="month-arrow" @click="changeMonth(-1)"><u-icon name="arrow-left" size="16" color="#4E5969"></u-icon></view>
          <text class="month-text">{{ attendMonthLabel }}</text>
          <view class="month-arrow" @click="changeMonth(1)"><u-icon name="arrow-right" size="16" color="#4E5969"></u-icon></view>
        </view>

        <view class="attend-grid">
          <view class="attend-item green-item">
            <text class="attend-val green">{{ attendStats.normal }}</text>
            <text class="attend-label">正常</text>
          </view>
          <view class="attend-item orange-item">
            <text class="attend-val orange">{{ attendStats.late }}</text>
            <text class="attend-label">迟到</text>
          </view>
          <view class="attend-item orange-item">
            <text class="attend-val orange">{{ attendStats.early }}</text>
            <text class="attend-label">早退</text>
          </view>
          <view class="attend-item red-item">
            <text class="attend-val red">{{ attendStats.absent }}</text>
            <text class="attend-label">缺勤</text>
          </view>
        </view>

        <view class="section-block">
          <view class="block-title">出勤率</view>
          <view class="progress-bar">
            <view class="progress-fill" :style="{ width: attendStats.rate + '%' }"></view>
          </view>
          <text class="progress-text">{{ attendStats.rate }}%</text>
        </view>
      </view>

      <view v-if="currentTab === 3" class="overview-section">
        <view class="stat-cards-grid">
          <view class="stat-card red-card" @click="goToCustomerList">
            <text class="sc-label">应收账款</text>
            <text class="sc-value">{{ overviewData.receivableAmount }}</text>
            <text class="sc-sub">点击查看详情</text>
          </view>
          <view class="stat-card orange-card" @click="goToChurnList">
            <text class="sc-label">流失预警</text>
            <text class="sc-value">{{ overviewData.churnCount }}</text>
            <text class="sc-sub">90天未下单客户</text>
          </view>
          <view class="stat-card orange-card" @click="goToInventoryWarning">
            <text class="sc-label">库存预警</text>
            <text class="sc-value">{{ overviewData.inventoryWarningCount }}</text>
            <text class="sc-sub">低于安全库存</text>
          </view>
        </view>

        <view class="section-block">
          <view class="block-header">
            <text class="block-title">销售排行 TOP3</text>
          </view>
          <view class="detail-list">
            <view v-for="item in overviewData.salesTop3" :key="item.rank" class="detail-item">
              <view class="detail-left">
                <text class="rank-badge" :class="'rank-' + item.rank">{{ item.rank }}</text>
                <u-icon name="column-line" size="15" color="#3D6DF7" style="margin-right: 8rpx; flex-shrink: 0;" />
                <text class="detail-name">{{ item.productName }}</text>
              </view>
              <view class="detail-right">
                <text class="detail-qty">{{ item.qty }}件</text>
                <text class="detail-amount">{{ item.amount }}</text>
              </view>
            </view>
            <view v-if="overviewData.salesTop3.length === 0" class="empty-block">
              <text class="empty-text">暂无销售数据</text>
            </view>
          </view>
        </view>
      </view>

      <view class="bottom-spacer"></view>
    </scroll-view>
  </view>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { getTodayStats, getEnterpriseStats, getStatsOverview, getPerformanceTop } from '@/api/home'
import { deptTreeSelect } from '@/api/system/user'
import { stockInSummary, stockOutSummary, inventoryTurnover } from '@/api/wms/report'
import { getMonthStats } from '@/api/attendance'

const currentTab = ref(0)
const tabs = [
  { label: '业务统计' },
  { label: '仓储统计' },
  { label: '考勤统计' },
  { label: '经营概览' }
]

const bizStats = reactive({
  dealCustomerToday: '0',
  dealCustomerMonth: '0',
  dealCustomerYear: '0',
  dealCustomerCustom: '0',
  dealAmountToday: '¥0',
  dealAmountMonth: '¥0',
  dealAmountYear: '¥0',
  dealAmountCustom: '¥0',
  paidAmountToday: '¥0',
  paidAmountMonth: '¥0',
  paidAmountYear: '¥0',
  paidAmountCustom: '¥0',
  owedAmountToday: '¥0',
  owedAmountMonth: '¥0',
  owedAmountYear: '¥0',
  owedAmountCustom: '¥0',
  cashAmountToday: '¥0',
  cashAmountMonth: '¥0',
  cashAmountYear: '¥0',
  cashAmountCustom: '¥0',
  cardAmountToday: '¥0',
  cardAmountMonth: '¥0',
  cardAmountYear: '¥0',
  cardAmountCustom: '¥0',
  giftAmountToday: '¥0',
  giftAmountMonth: '¥0',
  giftAmountYear: '¥0',
  giftAmountCustom: '¥0',
  operationCustomerToday: '0',
  operationCustomerMonth: '0',
  operationCustomerYear: '0',
  operationCustomerCustom: '0',
  operationAmountToday: '¥0',
  operationAmountMonth: '¥0',
  operationAmountYear: '¥0',
  operationAmountCustom: '¥0'
})

const bizTimeType = ref('today')
const bizTimeOptions = [
  { label: '今日', value: 'today' },
  { label: '本月', value: 'month' },
  { label: '本年', value: 'year' },
  { label: '自定义', value: 'custom' }
]

const customStartDate = ref('')
const customEndDate = ref('')
const showStartDatePicker = ref(false)
const showEndDatePicker = ref(false)
const startDatePickerValue = ref(Date.now())
const endDatePickerValue = ref(Date.now())

const enterpriseStats = ref([])

// 部门筛选（指标卡按单据/记录归属部门过滤；底部弹窗+搜索模式）
const bizDeptId = ref('')
const showDeptSelect = ref(false)
const deptKeyword = ref('')
const deptOptions = ref([])

// 销售排行（部门TOP/个人TOP，复用业绩统计均摊口径）
const deptTop = ref([])
const userTop = ref([])

const currentBizData = computed(() => {
  const suffixMap = {
    today: 'Today',
    month: 'Month',
    year: 'Year',
    custom: 'Custom'
  }
  const suffix = suffixMap[bizTimeType.value] || 'Today'
  return {
    dealCustomer: bizStats['dealCustomer' + suffix],
    dealAmount: bizStats['dealAmount' + suffix],
    paidAmount: bizStats['paidAmount' + suffix],
    owedAmount: bizStats['owedAmount' + suffix],
    cashAmount: bizStats['cashAmount' + suffix],
    cardAmount: bizStats['cardAmount' + suffix],
    giftAmount: bizStats['giftAmount' + suffix],
    operationCustomer: bizStats['operationCustomer' + suffix],
    operationAmount: bizStats['operationAmount' + suffix]
  }
})

const wmsTimeType = ref('month')
const wmsTimeOptions = [
  { label: '本月', value: 'month' },
  { label: '近3月', value: 'quarter' }
]

const stockInData = ref([])
const stockOutData = ref([])
const turnoverData = ref([])
const stockInExpanded = ref(true)
const stockOutExpanded = ref(true)
const turnoverExpanded = ref(false)

const wmsSummary = computed(() => {
  const inTotal = stockInData.value.reduce((s, i) => s + (parseFloat(i.totalAmount) || 0), 0)
  const outTotal = stockOutData.value.reduce((s, i) => s + (parseFloat(i.totalAmount) || 0), 0)
  return {
    stockInAmount: '¥' + formatNum(inTotal),
    stockOutAmount: '¥' + formatNum(outTotal),
    stockInCount: stockInData.value.length,
    stockOutCount: stockOutData.value.length
  }
})

const attendMonth = ref(new Date())
const attendStats = reactive({
  normal: 0,
  late: 0,
  early: 0,
  absent: 0,
  rate: 0
})

const attendMonthLabel = computed(() => {
  const d = attendMonth.value
  return d.getFullYear() + '年' + (d.getMonth() + 1) + '月'
})

function switchTab(idx) {
  currentTab.value = idx
  if (idx === 1 && stockInData.value.length === 0) loadWmsData()
  if (idx === 2 && attendStats.normal === 0 && attendStats.late === 0) loadAttendData()
  if (idx === 3 && !overviewLoaded.value) loadOverviewData()
}

function selectBizTime(value) {
  bizTimeType.value = value
  if (value === 'today' || value === 'month' || value === 'year') {
    loadEnterpriseStats()
    loadPerformanceTop()
  }
}

function formatDateFromTimestamp(ts) {
  const date = new Date(ts)
  const y = date.getFullYear()
  const m = String(date.getMonth() + 1).padStart(2, '0')
  const d = String(date.getDate()).padStart(2, '0')
  return `${y}-${m}-${d}`
}

function onStartDateConfirm(e) {
  customStartDate.value = formatDateFromTimestamp(e.value)
  showStartDatePicker.value = false
}

function onEndDateConfirm(e) {
  customEndDate.value = formatDateFromTimestamp(e.value)
  showEndDatePicker.value = false
}

function confirmCustomDate() {
  if (!customStartDate.value || !customEndDate.value) {
    uni.showToast({ title: '请选择完整日期范围', icon: 'none' })
    return
  }
  if (customStartDate.value > customEndDate.value) {
    uni.showToast({ title: '开始日期不能大于结束日期', icon: 'none' })
    return
  }
  loadBizDataCustom()
  loadEnterpriseStats()
  loadPerformanceTop()
}

// 部门选择（树拍平 + 关键词过滤 + 选中后刷新指标卡）
function flattenDeptTree(nodes, list = []) {
  if (!Array.isArray(nodes)) return list
  nodes.forEach(node => {
    list.push({ deptId: node.id, deptName: node.label })
    if (node.children && node.children.length > 0) flattenDeptTree(node.children, list)
  })
  return list
}

const filteredDeptOptions = computed(() => {
  const kw = deptKeyword.value.trim()
  return kw ? deptOptions.value.filter(d => (d.deptName || '').includes(kw)) : deptOptions.value
})

function getDeptNameById(id) {
  if (!id) return ''
  const d = deptOptions.value.find(o => String(o.deptId) === String(id))
  return d ? d.deptName : ''
}

function openDeptSelect() {
  deptKeyword.value = ''
  showDeptSelect.value = true
}

function selectDept(d) {
  bizDeptId.value = d ? String(d.deptId) : ''
  showDeptSelect.value = false
  loadBizData()
  if (customStartDate.value && customEndDate.value) loadBizDataCustom()
}

async function loadPerformanceTop() {
  try {
    const params = { limit: 5 }
    if (bizTimeType.value === 'custom') {
      if (!customStartDate.value || !customEndDate.value) return
      params.startDate = customStartDate.value
      params.endDate = customEndDate.value
    } else {
      const range = getDateRange(bizTimeType.value)
      params.startDate = range.start
      params.endDate = range.end
    }
    const res = await getPerformanceTop(params)
    const data = res.data || res || {}
    deptTop.value = data.deptTop || []
    userTop.value = data.userTop || []
  } catch (e) {
    console.error('加载销售排行失败:', e)
    deptTop.value = []
    userTop.value = []
  }
}

function formatNum(val) {
  const num = parseFloat(val) || 0
  return num.toFixed(0)
}

function getDateRange(type) {
  const now = new Date()
  const y = now.getFullYear()
  const m = now.getMonth()
  const d = now.getDate()
  const pad = n => String(n).padStart(2, '0')
  const today = `${y}-${pad(m + 1)}-${pad(d)}`

  if (type === 'month') {
    const start = `${y}-${pad(m + 1)}-01`
    return { start, end: today }
  }
  if (type === 'year') {
    const start = `${y}-01-01`
    return { start, end: today }
  }
  if (type === 'quarter') {
    const qStart = new Date(y, m - 2, 1)
    const start = `${qStart.getFullYear()}-${pad(qStart.getMonth() + 1)}-01`
    return { start, end: today }
  }
  return { start: today, end: today }
}

async function loadBizData() {
  try {
    const res = await getTodayStats({ deptId: bizDeptId.value || undefined })
    const data = res.data || res || {}
    const dc = data.dealCustomerCount || {}
    const da = data.dealAmount || {}
    const pa = data.paidAmount || {}
    const oa_field = data.owedAmount || {}
    const ca = data.cashAmount || {}
    const cda = data.cardAmount || {}
    const gc = data.giftAmount || {}
    const oc = data.operationCustomerCount || {}
    const oa = data.operationAmount || {}

    bizStats.dealCustomerToday = String(dc.today || 0)
    bizStats.dealCustomerMonth = String(dc.month || 0)
    bizStats.dealCustomerYear = String(dc.year || 0)
    bizStats.dealAmountToday = formatAmount(da.today || 0)
    bizStats.dealAmountMonth = formatAmount(da.month || 0)
    bizStats.dealAmountYear = formatAmount(da.year || 0)
    bizStats.paidAmountToday = formatAmount(pa.today || 0)
    bizStats.paidAmountMonth = formatAmount(pa.month || 0)
    bizStats.paidAmountYear = formatAmount(pa.year || 0)
    bizStats.owedAmountToday = formatAmount(oa_field.today || 0)
    bizStats.owedAmountMonth = formatAmount(oa_field.month || 0)
    bizStats.owedAmountYear = formatAmount(oa_field.year || 0)
    bizStats.cashAmountToday = formatAmount(ca.today || 0)
    bizStats.cashAmountMonth = formatAmount(ca.month || 0)
    bizStats.cashAmountYear = formatAmount(ca.year || 0)
    bizStats.cardAmountToday = formatAmount(cda.today || 0)
    bizStats.cardAmountMonth = formatAmount(cda.month || 0)
    bizStats.cardAmountYear = formatAmount(cda.year || 0)
    bizStats.giftAmountToday = formatAmount(gc.today || 0)
    bizStats.giftAmountMonth = formatAmount(gc.month || 0)
    bizStats.giftAmountYear = formatAmount(gc.year || 0)
    bizStats.operationCustomerToday = String(oc.today || 0)
    bizStats.operationCustomerMonth = String(oc.month || 0)
    bizStats.operationCustomerYear = String(oc.year || 0)
    bizStats.operationAmountToday = formatAmount(oa.today || 0)
    bizStats.operationAmountMonth = formatAmount(oa.month || 0)
    bizStats.operationAmountYear = formatAmount(oa.year || 0)
  } catch (e) {
    console.error('加载业务统计失败:', e)
  }
}

async function loadBizDataCustom() {
  try {
    const res = await getTodayStats({
      startDate: customStartDate.value,
      endDate: customEndDate.value,
      deptId: bizDeptId.value || undefined
    })
    const data = res.data || res || {}
    const dc = data.dealCustomerCount || {}
    const da = data.dealAmount || {}
    const pa = data.paidAmount || {}
    const oa_field = data.owedAmount || {}
    const ca = data.cashAmount || {}
    const cda = data.cardAmount || {}
    const gc = data.giftAmount || {}
    const oc = data.operationCustomerCount || {}
    const oa = data.operationAmount || {}

    bizStats.dealCustomerCustom = String(dc.custom || 0)
    bizStats.dealAmountCustom = formatAmount(da.custom || 0)
    bizStats.paidAmountCustom = formatAmount(pa.custom || 0)
    bizStats.owedAmountCustom = formatAmount(oa_field.custom || 0)
    bizStats.cashAmountCustom = formatAmount(ca.custom || 0)
    bizStats.cardAmountCustom = formatAmount(cda.custom || 0)
    bizStats.giftAmountCustom = formatAmount(gc.custom || 0)
    bizStats.operationCustomerCustom = String(oc.custom || 0)
    bizStats.operationAmountCustom = formatAmount(oa.custom || 0)
  } catch (e) {
    console.error('加载自定义业务统计失败:', e)
  }
}

async function loadEnterpriseStats() {
  let startDate, endDate
  if (bizTimeType.value === 'custom') {
    startDate = customStartDate.value
    endDate = customEndDate.value
    if (!startDate || !endDate) {
      enterpriseStats.value = []
      return
    }
  } else {
    const range = getDateRange(bizTimeType.value)
    startDate = range.start
    endDate = range.end
  }

  try {
    const res = await getEnterpriseStats({ startDate, endDate })
    enterpriseStats.value = res.data || res || []
  } catch (e) {
    console.error('加载企业统计失败:', e)
    enterpriseStats.value = []
  }
}

async function loadWmsData() {
  const range = getDateRange(wmsTimeType.value)
  try {
    const [inRes, outRes, turnRes] = await Promise.all([
      stockInSummary({ stock_in_date_start: range.start, stock_in_date_end: range.end }),
      stockOutSummary({ stock_out_date_start: range.start, stock_out_date_end: range.end }),
      inventoryTurnover({ start_date: range.start, end_date: range.end })
    ])
    stockInData.value = (inRes.data || inRes || [])
    stockOutData.value = (outRes.data || outRes || [])
    turnoverData.value = (turnRes.data || turnRes || [])
  } catch (e) {
    console.error('加载仓储统计失败:', e)
  }
}

function changeWmsTime(type) {
  wmsTimeType.value = type
  loadWmsData()
}

async function loadAttendData() {
  const d = attendMonth.value
  const monthStr = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0')
  try {
    const res = await getMonthStats({ month: monthStr })
    const data = res.data || res || {}
    attendStats.normal = data.normal || 0
    attendStats.late = data.late || 0
    attendStats.early = data.early || 0
    attendStats.absent = data.absent || 0
    const total = data.total || (attendStats.normal + attendStats.late + attendStats.early + attendStats.absent)
    attendStats.rate = total > 0 ? Math.round((attendStats.normal / total) * 100) : 0
  } catch (e) {
    console.error('加载考勤统计失败:', e)
  }
}

function changeMonth(delta) {
  const d = new Date(attendMonth.value)
  d.setMonth(d.getMonth() + delta)
  attendMonth.value = d
  loadAttendData()
}

// 经营概览数据
const overviewData = reactive({
  receivableAmount: '¥0',
  churnCount: 0,
  inventoryWarningCount: 0,
  salesTop3: []
})
const overviewLoaded = ref(false)

async function loadOverviewData() {
  try {
    const res = await getStatsOverview()
    const data = res.data || res || {}
    overviewData.receivableAmount = formatAmount(data.receivable_amount || 0)
    overviewData.churnCount = data.churn_count || 0
    overviewData.inventoryWarningCount = data.inventory_warning_count || 0
    overviewData.salesTop3 = (data.sales_top3 || []).map((item, idx) => ({
      rank: idx + 1,
      productName: item.product_name || '-',
      amount: formatAmount(item.total_amount || 0),
      qty: item.total_qty || 0
    }))
    overviewLoaded.value = true
  } catch (e) {
    console.error('加载经营概览失败:', e)
  }
}

function goToCustomerList() {
  uni.navigateTo({ url: '/pages/business/customer/index' })
}

function goToChurnList() {
  uni.navigateTo({ url: '/pages/business/customer/index?filter=churn' })
}

function goToInventoryWarning() {
  uni.navigateTo({ url: '/pages/wms/stock/index' })
}

function formatAmount(value) {
  const num = Number(value) || 0
  return '¥' + Math.round(num)
}

onMounted(() => {
  loadBizData()
  loadEnterpriseStats()
  loadPerformanceTop()
  deptTreeSelect().then(res => {
    deptOptions.value = flattenDeptTree(res.data || res || [])
  }).catch(() => {})
})
</script>

<style lang="scss" scoped>
page { background-color: #F5F7FA; height: 100%; overflow: hidden; }
.stats-page { display: flex; flex-direction: column; height: 100%; background: #F5F7FA; padding: 0 24rpx; overflow: hidden; box-sizing: border-box; }

.tab-bar {
  display: flex;
  margin: 24rpx 0 0;
  background: #fff;
  border-radius: 16rpx;
  padding: 8rpx;
  flex-shrink: 0;
  box-shadow: 0 2rpx 12rpx rgba(61,109,247,0.06);
}
.tab-item {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 16rpx 0;
  position: relative;
  &.active .tab-text { color: #3D6DF7; font-weight: 600; }
}
.tab-text { font-size: 28rpx; color: #86909C; }
.tab-indicator {
  position: absolute;
  bottom: 0;
  width: 48rpx;
  height: 6rpx;
  background: #3D6DF7;
  border-radius: 3rpx;
}

.tab-content { padding: 0; flex: 1; overflow: hidden; }

.time-filter {
  display: flex;
  gap: 16rpx;
  margin: 24rpx 0;
}
.time-tag {
  padding: 10rpx 28rpx;
  border-radius: 24rpx;
  font-size: 24rpx;
  color: #4E5969;
  background: #F2F3F5;
  &.active { background: #E8F0FE; color: #3D6DF7; font-weight: 500; }
}

.date-range-picker {
  display: flex;
  align-items: center;
  gap: 12rpx;
  margin-bottom: 20rpx;
  padding: 16rpx 20rpx;
  background: #fff;
  border-radius: 12rpx;
  box-shadow: 0 2rpx 12rpx rgba(61,109,247,0.06);
}
.date-item {
  flex: 1;
  display: flex;
  align-items: center;
  gap: 8rpx;
  padding: 12rpx 16rpx;
  background: #F7F8FA;
  border-radius: 8rpx;
  font-size: 26rpx;
  color: #1D2129;
  .date-placeholder { color: #C9CDD4; }
}
.date-separator { font-size: 26rpx; color: #86909C; flex-shrink: 0; }
.date-confirm-btn {
  flex-shrink: 0;
  padding: 12rpx 24rpx;
  background: #3D6DF7;
  border-radius: 8rpx;
  text { font-size: 26rpx; color: #fff; font-weight: 500; }
  &:active { opacity: 0.8; }
}

.stat-cards-grid {
  display: flex;
  flex-wrap: wrap;
  gap: 16rpx;
  overflow: hidden;
}
/* 经营概览：指标卡与上方页签栏、下方「销售排行」标题区块拉开间距 */
.overview-section {
  padding-top: 24rpx;
}
.overview-section .section-block {
  margin-top: 24rpx;
}
.stat-card {
  flex: 1;
  min-width: calc(33.33% - 12rpx);
  box-sizing: border-box;
  border-radius: 16rpx;
  padding: 22rpx 16rpx;
  display: flex;
  flex-direction: column;
  gap: 8rpx;
  box-shadow: 0 4rpx 16rpx rgba(83, 92, 180, 0.08);
  &.blue-card {
    background: linear-gradient(135deg, #EDF2FF 0%, #DCE6FF 100%);
    .sc-label { color: #6C82C4; }
    .sc-value { color: #2B4FC8; }
    .sc-sub { color: #97A8E2; }
  }
  &.orange-card {
    background: linear-gradient(135deg, #ECEAFF 0%, #DAD4FF 100%);
    .sc-label { color: #7A70C2; }
    .sc-value { color: #4A3CC6; }
    .sc-sub { color: #A79CE8; }
  }
  &.purple-card {
    background: linear-gradient(135deg, #F3EBFF 0%, #E5D8FF 100%);
    .sc-label { color: #8B6FC6; }
    .sc-value { color: #6B3CC4; }
    .sc-sub { color: #B5A0E8; }
  }
  &.green-card {
    background: linear-gradient(135deg, #E7F4FA 0%, #D1E8F4 100%);
    .sc-label { color: #5C8DA6; }
    .sc-value { color: #1A6E94; }
    .sc-sub { color: #8FBAD2; }
  }
  &.red-card {
    background: linear-gradient(135deg, #FBEAF3 0%, #F2D6E6 100%);
    .sc-label { color: #AE658C; }
    .sc-value { color: #A23D74; }
    .sc-sub { color: #D69FC0; }
  }
}
.sc-label { font-size: 22rpx; }
.sc-value { font-size: 32rpx; font-weight: 700; line-height: 1.2; }
.sc-sub { font-size: 22rpx; }

.section-block {
  background: #fff;
  border-radius: 16rpx;
  padding: 24rpx;
  margin-top: 20rpx;
  box-shadow: 0 2rpx 12rpx rgba(61,109,247,0.06);
}
.block-title { font-size: 28rpx; font-weight: 600; color: #1D2129; }
.block-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.enterprise-list { display: flex; flex-direction: column; gap: 16rpx; margin-top: 16rpx; }
.enterprise-item {
  padding: 20rpx;
  background: #F7F8FA;
  border-radius: 12rpx;
  border-left: 4rpx solid #3D6DF7;
}
.enterprise-header {
  display: flex;
  align-items: center;
  gap: 8rpx;
  margin-bottom: 16rpx;
}
.enterprise-name { font-size: 28rpx; font-weight: 600; color: #1D2129; }
.enterprise-stats-grid {
  display: flex;
  flex-wrap: wrap;
  gap: 12rpx;
}
.es-item {
  width: calc(33.33% - 8rpx);
  display: flex;
  flex-direction: column;
  gap: 4rpx;
  padding: 10rpx 12rpx;
  background: #fff;
  border-radius: 8rpx;
  box-sizing: border-box;
}
.es-label { font-size: 20rpx; color: #86909C; }
.es-value {
  font-size: 26rpx; font-weight: 700; line-height: 1.2;
  &.blue { color: #2B4FC8; }
  &.orange { color: #4A3CC6; }
  &.green { color: #1A6E94; }
  &.red { color: #A23D74; }
  &.purple { color: #6B3CC4; }
}

.detail-list { display: flex; flex-direction: column; gap: 12rpx; margin-top: 16rpx; }
.detail-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16rpx 20rpx;
  background: #F7F8FA;
  border-radius: 12rpx;
}
.detail-left { flex: 1; display: flex; align-items: center; gap: 12rpx; }
.detail-name { font-size: 26rpx; color: #1D2129; font-weight: 500; }
.detail-right { display: flex; align-items: center; gap: 20rpx; }
.detail-qty { font-size: 24rpx; color: #4E5969; }
.detail-amount { font-size: 26rpx; color: #3D6DF7; font-weight: 600; }

.rank-badge {
  width: 36rpx; height: 36rpx; border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  font-size: 22rpx; font-weight: 700; color: #fff;
  background: #C9CDD4;
  &.rank-1 { background: #6B3CC4; }
  &.rank-2 { background: #4A3CC6; }
  &.rank-3 { background: #2B4FC8; }
}

.turnover-item { flex-direction: column; gap: 12rpx; }
.turnover-row { display: flex; gap: 0; width: 100%; }
.turnover-cell {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 4rpx;
  &.in .turnover-val { color: #3D6DF7; }
  &.out .turnover-val { color: #FF6B35; }
}
.turnover-label { font-size: 22rpx; color: #C9CDD4; }
.turnover-val { font-size: 26rpx; color: #4E5969; font-weight: 500;
  &.end { color: #3D6DF7; font-weight: 600; }
}

.month-selector {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 32rpx;
  margin: 24rpx 0;
}
.month-arrow { width: 56rpx; height: 56rpx; display: flex; align-items: center; justify-content: center; border-radius: 50%; background: #F2F3F5; }
.month-text { font-size: 30rpx; font-weight: 600; color: #1D2129; }

.attend-grid {
  display: flex;
  gap: 16rpx;
  overflow: hidden;
}
.attend-item {
  flex: 1;
  box-sizing: border-box;
  min-width: 0;
  border-radius: 16rpx;
  padding: 24rpx 16rpx;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8rpx;
  box-shadow: 0 4rpx 16rpx rgba(83, 92, 180, 0.08);
  &.green-item { background: linear-gradient(135deg, #E7F4FA 0%, #D1E8F4 100%); }
  &.orange-item { background: linear-gradient(135deg, #ECEAFF 0%, #DAD4FF 100%); }
  &.red-item { background: linear-gradient(135deg, #FBEAF3 0%, #F2D6E6 100%); }
}
.attend-val { font-size: 40rpx; font-weight: 700; line-height: 1;
  &.green { color: #1A6E94; }
  &.orange { color: #4A3CC6; }
  &.red { color: #A23D74; }
}
.attend-label { font-size: 24rpx; color: #86909C; }

.progress-bar {
  height: 16rpx;
  background: #F2F3F5;
  border-radius: 8rpx;
  overflow: hidden;
  margin-top: 16rpx;
}
.progress-fill {
  height: 100%;
  background: linear-gradient(90deg, #2B4FC8, #6B3CC4);
  border-radius: 8rpx;
  transition: width 0.3s ease;
}
.progress-text {
  display: block;
  text-align: right;
  font-size: 28rpx;
  color: #4A3CC6;
  font-weight: 600;
  margin-top: 8rpx;
}

.empty-block { padding: 32rpx 0; text-align: center; }
.empty-text { font-size: 26rpx; color: #C9CDD4; }
.bottom-spacer { height: 40rpx; }

/* 部门筛选 */
.dept-filter { margin-top: 16rpx; }
.dept-select {
  display: flex;
  align-items: center;
  gap: 8rpx;
  background: #fff;
  border-radius: 12rpx;
  padding: 18rpx 24rpx;
  box-shadow: 0 2rpx 12rpx rgba(61,109,247,0.06);
}
.dept-select-text { flex: 1; font-size: 26rpx; color: #1D2129; &.date-placeholder { color: #86909C; } }

.dept-popup { padding: 24rpx; }
.dp-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20rpx;
}
.dp-title { font-size: 30rpx; font-weight: 600; color: #1D2129; }
.dp-close { padding: 8rpx; }
.dp-search { margin-bottom: 16rpx; }
.dp-list { max-height: 520rpx; }
.dp-option {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 24rpx 16rpx;
  border-bottom: 1rpx solid #F2F3F5;
}
.dp-name { font-size: 28rpx; color: #1D2129; }

/* 销售排行 */
.rank-block { margin-top: 16rpx; }
.rank-subtitle { font-size: 24rpx; color: #86909C; margin-bottom: 12rpx; }
.rank-item {
  display: flex;
  align-items: center;
  gap: 16rpx;
  padding: 18rpx 8rpx;
  border-bottom: 1rpx solid #F2F3F5;
  &:last-child { border-bottom: none; }
}
.rank-no {
  width: 40rpx;
  height: 40rpx;
  border-radius: 50%;
  background: #F2F3F5;
  color: #86909C;
  font-size: 22rpx;
  font-weight: 600;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  &.top-1 { background: #F0E9FF; color: #6B3CC4; }
  &.top-2 { background: #ECEAFF; color: #4A3CC6; }
  &.top-3 { background: #E4EDFF; color: #2B4FC8; }
}
.rank-main { flex: 1; display: flex; flex-direction: column; gap: 4rpx; overflow: hidden; }
.rank-name-row { display: flex; align-items: center; }
.rank-name { font-size: 28rpx; color: #1D2129; font-weight: 500; }
.rank-sub { font-size: 22rpx; color: #86909C; }
.rank-amount { font-size: 28rpx; color: #3D6DF7; font-weight: 600; flex-shrink: 0; }
</style>
