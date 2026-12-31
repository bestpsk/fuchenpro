<template>
  <div class="app-container" v-hasPermi="['statistics:performance:list']">
    <el-tabs v-model="activeTab" @tab-click="handleTabClick">
      <el-tab-pane label="按部门" name="dept">
        <el-form :inline="true" :model="deptQuery">
          <el-form-item label="日期范围" required>
            <el-button-group style="margin-right: 12px">
              <el-button
                v-for="opt in shortcutOptions"
                :key="opt.value"
                size="small"
                :type="deptShortcut === opt.value ? 'primary' : ''"
                @click="applyDeptShortcut(opt.value)"
              >{{ opt.label }}</el-button>
            </el-button-group>
            <el-date-picker v-model="deptDateRange" type="daterange" range-separator="-" start-placeholder="开始日期" end-placeholder="结束日期" value-format="YYYY-MM-DD" style="width: 240px" @change="onDeptDateChange" />
          </el-form-item>
          <el-form-item>
            <el-button type="primary" icon="Search" @click="getDeptData">查询</el-button>
            <el-button type="warning" plain icon="Download" @click="handleExportDept">导出</el-button>
          </el-form-item>
        </el-form>
        <el-table :data="deptData" border v-loading="deptLoading" style="width: 100%" show-summary :summary-method="getDeptSummary">
          <el-table-column label="部门名称" prop="deptName" min-width="120" show-overflow-tooltip />
          <el-table-column label="成交客数" prop="dealCustomerCount" min-width="100" align="center" />
          <el-table-column label="成交金额" min-width="120" align="right">
            <template #default="{ row }">
              <span class="amount-blue">{{ formatMoney(row.dealAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="实付金额" min-width="120" align="right">
            <template #default="{ row }">
              <span class="amount-blue">{{ formatMoney(row.paidAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="欠款金额" min-width="120" align="right">
            <template #default="{ row }">
              <span :class="row.owedAmount > 0 ? 'amount-red' : 'amount-gray'">{{ formatMoney(row.owedAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="现金金额" min-width="120" align="right">
            <template #default="{ row }">
              <span class="amount-blue">{{ formatMoney(row.cashAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="耗卡金额" min-width="120" align="right">
            <template #default="{ row }">
              <span class="amount-blue">{{ formatMoney(row.cardAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="赠送金额" min-width="110" align="right">
            <template #default="{ row }">
              <span class="amount-blue">{{ formatMoney(row.giftAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="操作客数" prop="operationCustomerCount" min-width="100" align="center" />
        </el-table>
      </el-tab-pane>

      <el-tab-pane label="按个人" name="user">
        <el-form :inline="true" :model="userQuery">
          <el-form-item label="日期范围" required>
            <el-button-group style="margin-right: 12px">
              <el-button
                v-for="opt in shortcutOptions"
                :key="opt.value"
                size="small"
                :type="userShortcut === opt.value ? 'primary' : ''"
                @click="applyUserShortcut(opt.value)"
              >{{ opt.label }}</el-button>
            </el-button-group>
            <el-date-picker v-model="userDateRange" type="daterange" range-separator="-" start-placeholder="开始日期" end-placeholder="结束日期" value-format="YYYY-MM-DD" style="width: 240px" @change="onUserDateChange" />
          </el-form-item>
          <el-form-item>
            <el-button type="primary" icon="Search" @click="getUserData">查询</el-button>
            <el-button type="warning" plain icon="Download" @click="handleExportUser">导出</el-button>
          </el-form-item>
        </el-form>
        <el-table :data="userData" border v-loading="userLoading" style="width: 100%" show-summary :summary-method="getUserSummary">
          <el-table-column label="员工姓名" prop="userName" min-width="100" show-overflow-tooltip />
          <el-table-column label="所属部门" prop="deptName" min-width="120" show-overflow-tooltip />
          <el-table-column label="成交客数" prop="dealCustomerCount" min-width="100" align="center" />
          <el-table-column label="成交金额" min-width="120" align="right">
            <template #default="{ row }">
              <span class="amount-blue">{{ formatMoney(row.dealAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="实付金额" min-width="120" align="right">
            <template #default="{ row }">
              <span class="amount-blue">{{ formatMoney(row.paidAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="欠款金额" min-width="120" align="right">
            <template #default="{ row }">
              <span :class="row.owedAmount > 0 ? 'amount-red' : 'amount-gray'">{{ formatMoney(row.owedAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="现金金额" min-width="120" align="right">
            <template #default="{ row }">
              <span class="amount-blue">{{ formatMoney(row.cashAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="耗卡金额" min-width="120" align="right">
            <template #default="{ row }">
              <span class="amount-blue">{{ formatMoney(row.cardAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="赠送金额" min-width="110" align="right">
            <template #default="{ row }">
              <span class="amount-blue">{{ formatMoney(row.giftAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="操作客数" prop="operationCustomerCount" min-width="100" align="center" />
        </el-table>
      </el-tab-pane>

      <el-tab-pane label="按企业" name="enterprise">
        <el-form :inline="true" :model="enterpriseQuery">
          <el-form-item label="日期范围" required>
            <el-button-group style="margin-right: 12px">
              <el-button
                v-for="opt in shortcutOptions"
                :key="opt.value"
                size="small"
                :type="enterpriseShortcut === opt.value ? 'primary' : ''"
                @click="applyEnterpriseShortcut(opt.value)"
              >{{ opt.label }}</el-button>
            </el-button-group>
            <el-date-picker v-model="enterpriseDateRange" type="daterange" range-separator="-" start-placeholder="开始日期" end-placeholder="结束日期" value-format="YYYY-MM-DD" style="width: 240px" @change="onEnterpriseDateChange" />
          </el-form-item>
          <el-form-item>
            <el-button type="primary" icon="Search" @click="getEnterpriseData">查询</el-button>
            <el-button type="warning" plain icon="Download" @click="handleExportEnterprise">导出</el-button>
          </el-form-item>
        </el-form>
        <el-table :data="enterpriseData" border v-loading="enterpriseLoading" style="width: 100%" show-summary :summary-method="getEnterpriseSummary">
          <el-table-column label="企业名称" prop="enterpriseName" min-width="140" show-overflow-tooltip />
          <el-table-column label="成交客数" prop="dealCustomerCount" min-width="100" align="center" />
          <el-table-column label="成交金额" min-width="120" align="right">
            <template #default="{ row }">
              <span class="amount-blue">{{ formatMoney(row.dealAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="实付金额" min-width="120" align="right">
            <template #default="{ row }">
              <span class="amount-blue">{{ formatMoney(row.paidAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="欠款金额" min-width="120" align="right">
            <template #default="{ row }">
              <span :class="row.owedAmount > 0 ? 'amount-red' : 'amount-gray'">{{ formatMoney(row.owedAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="现金金额" min-width="120" align="right">
            <template #default="{ row }">
              <span class="amount-blue">{{ formatMoney(row.cashAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="耗卡金额" min-width="120" align="right">
            <template #default="{ row }">
              <span class="amount-blue">{{ formatMoney(row.cardAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="赠送金额" min-width="110" align="right">
            <template #default="{ row }">
              <span class="amount-blue">{{ formatMoney(row.giftAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="操作客数" prop="operationCustomerCount" min-width="100" align="center" />
        </el-table>
      </el-tab-pane>

      <el-tab-pane label="按门店" name="store">
        <el-form :inline="true" :model="storeQuery">
          <el-form-item label="日期范围" required>
            <el-button-group style="margin-right: 12px">
              <el-button
                v-for="opt in shortcutOptions"
                :key="opt.value"
                size="small"
                :type="storeShortcut === opt.value ? 'primary' : ''"
                @click="applyStoreShortcut(opt.value)"
              >{{ opt.label }}</el-button>
            </el-button-group>
            <el-date-picker v-model="storeDateRange" type="daterange" range-separator="-" start-placeholder="开始日期" end-placeholder="结束日期" value-format="YYYY-MM-DD" style="width: 240px" @change="onStoreDateChange" />
          </el-form-item>
          <el-form-item>
            <el-button type="primary" icon="Search" @click="getStoreData">查询</el-button>
            <el-button type="warning" plain icon="Download" @click="handleExportStore">导出</el-button>
          </el-form-item>
        </el-form>
        <el-table :data="storeData" border v-loading="storeLoading" style="width: 100%" show-summary :summary-method="getStoreSummary">
          <el-table-column label="门店名称" prop="storeName" min-width="120" show-overflow-tooltip />
          <el-table-column label="所属企业" prop="enterpriseName" min-width="140" show-overflow-tooltip />
          <el-table-column label="成交客数" prop="dealCustomerCount" min-width="100" align="center" />
          <el-table-column label="成交金额" min-width="120" align="right">
            <template #default="{ row }">
              <span class="amount-blue">{{ formatMoney(row.dealAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="实付金额" min-width="120" align="right">
            <template #default="{ row }">
              <span class="amount-blue">{{ formatMoney(row.paidAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="欠款金额" min-width="120" align="right">
            <template #default="{ row }">
              <span :class="row.owedAmount > 0 ? 'amount-red' : 'amount-gray'">{{ formatMoney(row.owedAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="现金金额" min-width="120" align="right">
            <template #default="{ row }">
              <span class="amount-blue">{{ formatMoney(row.cashAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="耗卡金额" min-width="120" align="right">
            <template #default="{ row }">
              <span class="amount-blue">{{ formatMoney(row.cardAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="赠送金额" min-width="110" align="right">
            <template #default="{ row }">
              <span class="amount-blue">{{ formatMoney(row.giftAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="操作客数" prop="operationCustomerCount" min-width="100" align="center" />
        </el-table>
      </el-tab-pane>

      <el-tab-pane label="按卡项" name="cardItem">
        <el-form :inline="true" :model="cardItemQuery">
          <el-form-item label="日期范围" required>
            <el-button-group style="margin-right: 12px">
              <el-button
                v-for="opt in shortcutOptions"
                :key="opt.value"
                size="small"
                :type="cardItemShortcut === opt.value ? 'primary' : ''"
                @click="applyCardItemShortcut(opt.value)"
              >{{ opt.label }}</el-button>
            </el-button-group>
            <el-date-picker v-model="cardItemDateRange" type="daterange" range-separator="-" start-placeholder="开始日期" end-placeholder="结束日期" value-format="YYYY-MM-DD" style="width: 240px" @change="onCardItemDateChange" />
          </el-form-item>
          <el-form-item>
            <el-button type="primary" icon="Search" @click="getCardItemData">查询</el-button>
            <el-button type="warning" plain icon="Download" @click="handleExportCardItem">导出</el-button>
          </el-form-item>
        </el-form>
        <el-table :data="cardItemData" border v-loading="cardItemLoading" style="width: 100%" show-summary :summary-method="getCardItemSummary">
          <el-table-column label="卡项名称" prop="cardItemName" min-width="140" show-overflow-tooltip />
          <el-table-column label="成交客数" prop="dealCustomerCount" min-width="100" align="center" />
          <el-table-column label="成交金额" min-width="120" align="right">
            <template #default="{ row }">
              <span class="amount-blue">{{ formatMoney(row.dealAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="实付金额" min-width="120" align="right">
            <template #default="{ row }">
              <span class="amount-blue">{{ formatMoney(row.paidAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="欠款金额" min-width="120" align="right">
            <template #default="{ row }">
              <span :class="row.owedAmount > 0 ? 'amount-red' : 'amount-gray'">{{ formatMoney(row.owedAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="现金金额" min-width="120" align="right">
            <template #default="{ row }">
              <span class="amount-blue">{{ formatMoney(row.cashAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="耗卡金额" min-width="120" align="right">
            <template #default="{ row }">
              <span class="amount-blue">{{ formatMoney(row.cardAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="赠送金额" min-width="110" align="right">
            <template #default="{ row }">
              <span class="amount-blue">{{ formatMoney(row.giftAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="操作客数" prop="operationCustomerCount" min-width="100" align="center" />
        </el-table>
      </el-tab-pane>
    </el-tabs>
  </div>
</template>

<script setup name="PerformanceStats">
import { deptPerformance, userPerformance, enterprisePerformance, storePerformance, cardItemPerformance } from '@/api/statistics/performance'

const { proxy } = getCurrentInstance()

const activeTab = ref('dept')

// 部门
const deptQuery = ref({})
const deptDateRange = ref([])
const deptData = ref([])
const deptLoading = ref(false)
const deptShortcut = ref('')

// 个人
const userQuery = ref({})
const userDateRange = ref([])
const userData = ref([])
const userLoading = ref(false)
const userShortcut = ref('')

// 企业
const enterpriseQuery = ref({})
const enterpriseDateRange = ref([])
const enterpriseData = ref([])
const enterpriseLoading = ref(false)
const enterpriseShortcut = ref('')

// 门店
const storeQuery = ref({})
const storeDateRange = ref([])
const storeData = ref([])
const storeLoading = ref(false)
const storeShortcut = ref('')

// 卡项
const cardItemQuery = ref({})
const cardItemDateRange = ref([])
const cardItemData = ref([])
const cardItemLoading = ref(false)
const cardItemShortcut = ref('')

// 快捷选项
const shortcutOptions = [
  { label: '今日', value: 'today' },
  { label: '本周', value: 'week' },
  { label: '本月', value: 'month' },
  { label: '近3月', value: 'quarter' }
]

// 日期格式化为 YYYY-MM-DD
function formatDate(date) {
  const y = date.getFullYear()
  const m = String(date.getMonth() + 1).padStart(2, '0')
  const d = String(date.getDate()).padStart(2, '0')
  return `${y}-${m}-${d}`
}

// 根据快捷类型计算日期范围
function getShortcutRange(type) {
  const now = new Date()
  const end = new Date(now)
  const start = new Date(now)
  if (type === 'today') {
    // [今天, 今天]
  } else if (type === 'week') {
    // 本周一到今天（周一为一周开始）
    const day = now.getDay() || 7
    start.setDate(now.getDate() - day + 1)
  } else if (type === 'month') {
    // 本月1号到今天
    start.setDate(1)
  } else if (type === 'quarter') {
    // 近3月：3个月前的今天到今天
    start.setMonth(now.getMonth() - 3)
  }
  return [formatDate(start), formatDate(end)]
}

// ============ 部门 ============
function applyDeptShortcut(value) {
  deptShortcut.value = value
  deptDateRange.value = getShortcutRange(value)
  getDeptData()
}
function onDeptDateChange() {
  deptShortcut.value = ''
}
function getDeptData() {
  if (!deptDateRange.value || deptDateRange.value.length !== 2) {
    return proxy.$modal.msgWarning('请选择日期范围')
  }
  deptLoading.value = true
  const params = {
    startDate: deptDateRange.value[0],
    endDate: deptDateRange.value[1]
  }
  deptPerformance(params).then(res => {
    deptData.value = res.data || []
  }).finally(() => {
    deptLoading.value = false
  })
}
function handleExportDept() {
  if (!deptDateRange.value || deptDateRange.value.length !== 2) {
    return proxy.$modal.msgWarning('请选择日期范围')
  }
  const params = {
    startDate: deptDateRange.value[0],
    endDate: deptDateRange.value[1]
  }
  proxy.download('statistics/performance/exportDept', params, `部门业绩统计_${new Date().getTime()}.xlsx`)
}

// ============ 个人 ============
function applyUserShortcut(value) {
  userShortcut.value = value
  userDateRange.value = getShortcutRange(value)
  getUserData()
}
function onUserDateChange() {
  userShortcut.value = ''
}
function getUserData() {
  if (!userDateRange.value || userDateRange.value.length !== 2) {
    return proxy.$modal.msgWarning('请选择日期范围')
  }
  userLoading.value = true
  const params = {
    startDate: userDateRange.value[0],
    endDate: userDateRange.value[1]
  }
  userPerformance(params).then(res => {
    userData.value = res.data || []
  }).finally(() => {
    userLoading.value = false
  })
}
function handleExportUser() {
  if (!userDateRange.value || userDateRange.value.length !== 2) {
    return proxy.$modal.msgWarning('请选择日期范围')
  }
  const params = {
    startDate: userDateRange.value[0],
    endDate: userDateRange.value[1]
  }
  proxy.download('statistics/performance/exportUser', params, `个人业绩统计_${new Date().getTime()}.xlsx`)
}

// ============ 企业 ============
function applyEnterpriseShortcut(value) {
  enterpriseShortcut.value = value
  enterpriseDateRange.value = getShortcutRange(value)
  getEnterpriseData()
}
function onEnterpriseDateChange() {
  enterpriseShortcut.value = ''
}
function getEnterpriseData() {
  if (!enterpriseDateRange.value || enterpriseDateRange.value.length !== 2) {
    return proxy.$modal.msgWarning('请选择日期范围')
  }
  enterpriseLoading.value = true
  const params = {
    startDate: enterpriseDateRange.value[0],
    endDate: enterpriseDateRange.value[1]
  }
  enterprisePerformance(params).then(res => {
    enterpriseData.value = res.data || []
  }).finally(() => {
    enterpriseLoading.value = false
  })
}
function handleExportEnterprise() {
  if (!enterpriseDateRange.value || enterpriseDateRange.value.length !== 2) {
    return proxy.$modal.msgWarning('请选择日期范围')
  }
  const params = {
    startDate: enterpriseDateRange.value[0],
    endDate: enterpriseDateRange.value[1]
  }
  proxy.download('statistics/performance/exportEnterprise', params, `企业业绩统计_${new Date().getTime()}.xlsx`)
}

// ============ 门店 ============
function applyStoreShortcut(value) {
  storeShortcut.value = value
  storeDateRange.value = getShortcutRange(value)
  getStoreData()
}
function onStoreDateChange() {
  storeShortcut.value = ''
}
function getStoreData() {
  if (!storeDateRange.value || storeDateRange.value.length !== 2) {
    return proxy.$modal.msgWarning('请选择日期范围')
  }
  storeLoading.value = true
  const params = {
    startDate: storeDateRange.value[0],
    endDate: storeDateRange.value[1]
  }
  storePerformance(params).then(res => {
    storeData.value = res.data || []
  }).finally(() => {
    storeLoading.value = false
  })
}
function handleExportStore() {
  if (!storeDateRange.value || storeDateRange.value.length !== 2) {
    return proxy.$modal.msgWarning('请选择日期范围')
  }
  const params = {
    startDate: storeDateRange.value[0],
    endDate: storeDateRange.value[1]
  }
  proxy.download('statistics/performance/exportStore', params, `门店业绩统计_${new Date().getTime()}.xlsx`)
}

// ============ 卡项 ============
function applyCardItemShortcut(value) {
  cardItemShortcut.value = value
  cardItemDateRange.value = getShortcutRange(value)
  getCardItemData()
}
function onCardItemDateChange() {
  cardItemShortcut.value = ''
}
function getCardItemData() {
  if (!cardItemDateRange.value || cardItemDateRange.value.length !== 2) {
    return proxy.$modal.msgWarning('请选择日期范围')
  }
  cardItemLoading.value = true
  const params = {
    startDate: cardItemDateRange.value[0],
    endDate: cardItemDateRange.value[1]
  }
  cardItemPerformance(params).then(res => {
    cardItemData.value = res.data || []
  }).finally(() => {
    cardItemLoading.value = false
  })
}
function handleExportCardItem() {
  if (!cardItemDateRange.value || cardItemDateRange.value.length !== 2) {
    return proxy.$modal.msgWarning('请选择日期范围')
  }
  const params = {
    startDate: cardItemDateRange.value[0],
    endDate: cardItemDateRange.value[1]
  }
  proxy.download('statistics/performance/exportCardItem', params, `卡项业绩统计_${new Date().getTime()}.xlsx`)
}

function handleTabClick(tab) {
  // 切换标签页时不自动加载，用户需手动查询
}

function formatMoney(value) {
  const num = Number(value) || 0
  return '¥' + num.toLocaleString('zh-CN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

// 通用合计方法：startSkip为开头跳过的列数（不含合计列），如部门=1（仅部门名称），个人=2（姓名+部门），门店=2（门店+企业）
function buildSummary({ columns, data }, skipColumns = 1) {
  const sums = []
  columns.forEach((column, index) => {
    if (index === 0) {
      sums[index] = '合计'
      return
    }
    if (index <= skipColumns) {
      sums[index] = ''
      return
    }
    const fields = ['dealCustomerCount', 'dealAmount', 'paidAmount', 'owedAmount', 'cashAmount', 'cardAmount', 'giftAmount', 'operationCustomerCount']
    if (fields.includes(column.property)) {
      const values = data.map(item => Number(item[column.property]))
      const sum = values.reduce((prev, curr) => prev + curr, 0)
      const amountFields = ['dealAmount', 'paidAmount', 'owedAmount', 'cashAmount', 'cardAmount', 'giftAmount']
      sums[index] = amountFields.includes(column.property) ? formatMoney(sum) : sum
    } else {
      sums[index] = ''
    }
  })
  return sums
}

function getDeptSummary(param) {
  return buildSummary(param, 1)
}
function getUserSummary(param) {
  return buildSummary(param, 2)
}
function getEnterpriseSummary(param) {
  return buildSummary(param, 1)
}
function getStoreSummary(param) {
  return buildSummary(param, 2)
}
function getCardItemSummary(param) {
  return buildSummary(param, 1)
}
</script>

<style scoped lang="scss">
.amount-blue {
  color: #3D6DF7;
  font-weight: 500;
}
.amount-red {
  color: #f56c6c;
  font-weight: 500;
}
.amount-gray {
  color: #c0c4cc;
}
</style>
