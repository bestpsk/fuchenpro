<template>
  <div class="app-container" v-hasPermi="['statistics:prepare:list']">
    <el-tabs v-model="activeTab">
      <el-tab-pane label="方案执行" name="plan">
        <el-form :inline="true" style="margin-bottom: 12px">
          <el-form-item label="所属部门">
            <el-select v-model="planQuery.deptId" placeholder="全部部门" filterable clearable style="width: 160px">
              <el-option v-for="d in deptOptions" :key="d.deptId" :label="d.deptName" :value="d.deptId" />
            </el-select>
          </el-form-item>
          <el-form-item label="销售人">
            <el-select v-model="planQuery.salespersonId" placeholder="全部销售人" filterable clearable style="width: 160px">
              <el-option v-for="u in userOptions" :key="u.userId" :label="u.nick_name || u.nickName || u.userName || '未设置姓名'" :value="u.userId" />
            </el-select>
          </el-form-item>
          <el-form-item>
            <el-button type="primary" icon="Search" @click="loadPlan">查询</el-button>
            <el-button type="warning" plain icon="Download" @click="handleExportPlan">导出</el-button>
          </el-form-item>
        </el-form>
        <el-table :data="planList" border v-loading="planLoading">
          <el-table-column label="方案编号" prop="planNo" min-width="140" show-overflow-tooltip />
          <el-table-column label="方案名称" prop="planName" min-width="140" show-overflow-tooltip />
          <el-table-column label="企业名称" prop="enterpriseName" min-width="140" show-overflow-tooltip />
          <el-table-column label="所属部门" prop="deptName" min-width="110" show-overflow-tooltip />
          <el-table-column label="销售人" prop="salespersonNames" min-width="110" show-overflow-tooltip />
          <el-table-column label="配赠金额" min-width="120" align="right">
            <template #default="{ row }">
              <span class="amount-blue">{{ formatMoney(row.giftAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="在途出库金额" min-width="120" align="right">
            <template #default="{ row }">
              <span class="amount-orange">{{ formatMoney(row.inFlightAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="已出金额" min-width="120" align="right">
            <template #default="{ row }">
              <span class="amount-blue">{{ formatMoney(row.shippedAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="剩余可出" min-width="120" align="right">
            <template #default="{ row }">
              <span :class="row.remainingAvailable <= 0 ? 'amount-red' : 'amount-green'">{{ formatMoney(row.remainingAvailable) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="执行率" min-width="100" align="center">
            <template #default="{ row }">
              <span :class="getRateClass(row.executionRate)">{{ row.executionRate }}%</span>
            </template>
          </el-table-column>
        </el-table>
      </el-tab-pane>

      <el-tab-pane label="出库率" name="shipment">
        <el-form :inline="true" style="margin-bottom: 12px">
          <el-form-item label="日期范围">
            <el-date-picker v-model="shipDateRange" type="daterange" range-separator="-" start-placeholder="开始日期" end-placeholder="结束日期" value-format="YYYY-MM-DD" style="width: 240px" />
          </el-form-item>
          <el-form-item label="所属部门">
            <el-select v-model="shipQuery.deptId" placeholder="全部部门" filterable clearable style="width: 160px">
              <el-option v-for="d in deptOptions" :key="d.deptId" :label="d.deptName" :value="d.deptId" />
            </el-select>
          </el-form-item>
          <el-form-item label="销售人">
            <el-select v-model="shipQuery.salespersonId" placeholder="全部销售人" filterable clearable style="width: 160px">
              <el-option v-for="u in userOptions" :key="u.userId" :label="u.nick_name || u.nickName || u.userName || '未设置姓名'" :value="u.userId" />
            </el-select>
          </el-form-item>
          <el-form-item>
            <el-button type="primary" icon="Search" @click="loadShipmentRate">查询</el-button>
          </el-form-item>
        </el-form>
        <el-table :data="shipList" border v-loading="shipLoading">
          <el-table-column label="企业名称" prop="enterpriseName" min-width="160" show-overflow-tooltip />
          <el-table-column label="所属部门" prop="deptName" min-width="110" show-overflow-tooltip />
          <el-table-column label="销售人" prop="salespersonNames" min-width="110" show-overflow-tooltip />
          <el-table-column label="方案数" prop="planCount" min-width="100" align="center" />
          <el-table-column label="方案金额" min-width="130" align="right">
            <template #default="{ row }">
              <span class="amount-blue">{{ formatMoney(row.totalAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="已出金额" min-width="130" align="right">
            <template #default="{ row }">
              <span class="amount-blue">{{ formatMoney(row.shippedAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="剩余金额" min-width="130" align="right">
            <template #default="{ row }">
              <span :class="row.remainingAmount > 0 ? 'amount-red' : 'amount-gray'">{{ formatMoney(row.remainingAmount) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="出库率" min-width="100" align="center">
            <template #default="{ row }">
              <span :class="getRateClass(row.shipmentRate * 100)">{{ (row.shipmentRate * 100).toFixed(2) }}%</span>
            </template>
          </el-table-column>
        </el-table>
      </el-tab-pane>
    </el-tabs>
  </div>
</template>

<script setup name="PrepareStats">
import { ref, onMounted } from 'vue'
import { planExecution, shipmentRate } from '@/api/statistics/prepare'
import { listUser, deptTreeSelect } from '@/api/system/user'

const { proxy } = getCurrentInstance()
const activeTab = ref('plan')

const planList = ref([])
const planLoading = ref(false)
const planQuery = ref({ deptId: '', salespersonId: '' })

const shipList = ref([])
const shipLoading = ref(false)
const shipDateRange = ref([])
const shipQuery = ref({ deptId: '', salespersonId: '' })

const deptOptions = ref([])
const userOptions = ref([])

function flattenDeptTree(nodes, out = []) {
  for (const n of nodes || []) {
    out.push({ deptId: n.id, deptName: n.label })
    if (n.children && n.children.length) flattenDeptTree(n.children, out)
  }
  return out
}

onMounted(() => {
  loadPlan()
  deptTreeSelect().then(res => { deptOptions.value = flattenDeptTree(res.data || []) })
  listUser({ pageSize: 200 }).then(res => {
    userOptions.value = res.rows || []
  })
})

function loadPlan() {
  planLoading.value = true
  const params = {}
  if (planQuery.value.deptId) params.deptId = planQuery.value.deptId
  if (planQuery.value.salespersonId) params.salespersonId = planQuery.value.salespersonId
  planExecution(params).then(res => {
    planList.value = res.data || res || []
  }).finally(() => {
    planLoading.value = false
  })
}

function loadShipmentRate() {
  shipLoading.value = true
  const params = {}
  if (shipDateRange.value && shipDateRange.value.length === 2) {
    params.startDate = shipDateRange.value[0]
    params.endDate = shipDateRange.value[1]
  }
  if (shipQuery.value.deptId) params.deptId = shipQuery.value.deptId
  if (shipQuery.value.salespersonId) params.salespersonId = shipQuery.value.salespersonId
  shipmentRate(params).then(res => {
    shipList.value = res.data || res || []
  }).finally(() => {
    shipLoading.value = false
  })
}

function handleExportPlan() {
  const params = {}
  if (planQuery.value.deptId) params.deptId = planQuery.value.deptId
  if (planQuery.value.salespersonId) params.salespersonId = planQuery.value.salespersonId
  proxy.download('statistics/prepare/exportPlanExecution', params, `方案执行统计_${new Date().getTime()}.xlsx`)
}

function getRateClass(rate) {
  if (rate >= 80) return 'amount-green'
  if (rate >= 50) return 'amount-blue'
  if (rate >= 20) return 'amount-orange'
  return 'amount-red'
}

function formatMoney(value) {
  const num = Number(value) || 0
  return '¥' + num.toLocaleString('zh-CN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}
</script>

<style scoped lang="scss">
.amount-blue { color: #3D6DF7; font-weight: 500; }
.amount-red { color: #f56c6c; font-weight: 500; }
.amount-orange { color: #e6a23c; font-weight: 500; }
.amount-green { color: #67c23a; font-weight: 500; }
.amount-gray { color: #c0c4cc; }
</style>
