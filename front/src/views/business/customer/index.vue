<template>
  <div class="app-container">
    <el-form :model="queryParams" ref="queryRef" :inline="true" v-show="showSearch" label-width="68px">
      <el-form-item label="企业" prop="enterpriseId">
        <el-select v-model="queryParams.enterpriseId" placeholder="请选择企业" clearable filterable remote
          :remote-method="handleSearchEnterprise" :loading="enterpriseLoading" style="width: 200px">
          <el-option v-for="item in enterpriseOptions" :key="item.enterpriseId" :label="item.enterpriseName" :value="item.enterpriseId" />
        </el-select>
      </el-form-item>
      <el-form-item label="门店" prop="storeId">
        <el-select v-model="queryParams.storeId" placeholder="请选择门店" clearable filterable remote
          :remote-method="handleSearchStore" :loading="storeLoading" style="width: 200px">
          <el-option v-for="item in storeOptions" :key="item.storeId" :label="item.storeName" :value="item.storeId" />
        </el-select>
      </el-form-item>
      <el-form-item label="客户姓名" prop="customerName">
        <el-input v-model="queryParams.customerName" placeholder="请输入客户姓名" clearable style="width: 180px" @keyup.enter="handleQuery" />
      </el-form-item>
      <el-form-item label="电话" prop="phone">
        <el-input v-model="queryParams.phone" placeholder="请输入电话" clearable style="width: 180px" @keyup.enter="handleQuery" />
      </el-form-item>
      <el-form-item label="状态" prop="status">
        <el-select v-model="queryParams.status" placeholder="全部" clearable style="width: 120px">
          <el-option label="正常" value="0" />
          <el-option label="停用" value="1" />
        </el-select>
      </el-form-item>
      <el-form-item>
        <el-button type="primary" icon="Search" @click="handleQuery">搜索</el-button>
        <el-button icon="Refresh" @click="resetQuery">重置</el-button>
      </el-form-item>
    </el-form>

    <el-row :gutter="10" class="mb8">
      <el-col :span="1.5">
        <el-button type="warning" plain icon="Download" @click="handleExport" v-hasPermi="['business:customer:export']">导出</el-button>
      </el-col>
      <right-toolbar v-model:showSearch="showSearch" @queryTable="getList"></right-toolbar>
    </el-row>

    <el-table v-loading="loading" :data="customerList">
      <el-table-column label="客户姓名" prop="customerName" width="100" />
      <el-table-column label="性别" width="60" align="center">
        <template #default="scope">
          {{ scope.row.gender === '1' ? '女' : '男' }}
        </template>
      </el-table-column>
      <el-table-column label="年龄" prop="age" width="60" align="center" />
      <el-table-column label="电话" prop="phone" width="120" />
      <el-table-column label="微信" prop="wechat" width="120" show-overflow-tooltip />
      <el-table-column label="标签" min-width="120" show-overflow-tooltip>
        <template #default="scope">
          <el-tag v-for="tag in splitTags(scope.row.tag)" :key="tag" class="mr4" size="small">{{ tagLabel(tag) }}</el-tag>
          <span v-if="!splitTags(scope.row.tag).length">-</span>
        </template>
      </el-table-column>
      <el-table-column label="状态" width="70" align="center">
        <template #default="scope">
          <el-tag v-if="String(scope.row.status) === '0'" type="success">正常</el-tag>
          <el-tag v-else type="danger">停用</el-tag>
        </template>
      </el-table-column>
      <el-table-column label="企业名称" prop="enterpriseName" min-width="130" show-overflow-tooltip />
      <el-table-column label="门店名称" prop="storeName" min-width="120" show-overflow-tooltip />
      <el-table-column label="满意度" prop="avgSatisfaction" width="80" align="center">
        <template #default="scope">
          {{ scope.row.avgSatisfaction || '-' }}
        </template>
      </el-table-column>
      <el-table-column label="成交额" prop="dealAmount" width="100" align="right" />
      <el-table-column label="剩余次数" width="90" align="center">
        <template #default="scope">
          <el-tag :type="Number(scope.row.remainingCount) > 0 ? 'success' : 'info'">{{ scope.row.remainingCount || 0 }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column label="剩余金额" width="100" align="right">
        <template #default="scope">
          <span :class="{ 'text-warning': Number(scope.row.remainingAmount) > 0 }">¥{{ scope.row.remainingAmount || 0 }}</span>
        </template>
      </el-table-column>
      <el-table-column label="创建时间" prop="createTime" width="160" />
      <el-table-column label="操作" align="center" width="80" class-name="small-padding fixed-width">
        <template #default="scope">
          <el-button link type="primary" icon="View" @click="handleDetail(scope.row)">详情</el-button>
        </template>
      </el-table-column>
    </el-table>

    <pagination v-show="total > 0" :total="total" v-model:page="queryParams.pageNum" v-model:limit="queryParams.pageSize" @pagination="getList" />

    <el-drawer v-model="detailVisible" title="客户详情" size="720px" append-to-body>
      <el-tabs v-model="detailTab">
        <el-tab-pane label="基础信息" name="base">
          <el-descriptions :column="2" border>
            <el-descriptions-item label="客户姓名">{{ detail.customerName || '-' }}</el-descriptions-item>
            <el-descriptions-item label="性别">{{ detail.gender === '1' ? '女' : '男' }}</el-descriptions-item>
            <el-descriptions-item label="年龄">{{ detail.age || '-' }}</el-descriptions-item>
            <el-descriptions-item label="电话">{{ detail.phone || '-' }}</el-descriptions-item>
            <el-descriptions-item label="微信">{{ detail.wechat || '-' }}</el-descriptions-item>
            <el-descriptions-item label="状态">
              <el-tag v-if="String(detail.status) === '0'" type="success">正常</el-tag>
              <el-tag v-else type="danger">停用</el-tag>
            </el-descriptions-item>
            <el-descriptions-item label="企业名称">{{ detail.enterpriseName || '-' }}</el-descriptions-item>
            <el-descriptions-item label="门店名称">{{ detail.storeName || '-' }}</el-descriptions-item>
            <el-descriptions-item label="标签" :span="2">
              <el-tag v-for="tag in splitTags(detail.tag)" :key="tag" class="mr4" size="small">{{ tagLabel(tag) }}</el-tag>
              <span v-if="!splitTags(detail.tag).length">-</span>
            </el-descriptions-item>
            <el-descriptions-item label="备注" :span="2">{{ detail.remark || '-' }}</el-descriptions-item>
            <el-descriptions-item label="创建时间">{{ detail.createTime || '-' }}</el-descriptions-item>
            <el-descriptions-item label="创建人">{{ detail.createBy || '-' }}</el-descriptions-item>
          </el-descriptions>
        </el-tab-pane>

        <el-tab-pane label="卡余信息" name="card">
          <el-row :gutter="12" class="mb12">
            <el-col :span="12">
              <el-card shadow="never">
                <div class="balance-card">
                  <div class="balance-value">{{ detail.remainingCount || 0 }} 次</div>
                  <div class="balance-label">剩余次数</div>
                </div>
              </el-card>
            </el-col>
            <el-col :span="12">
              <el-card shadow="never">
                <div class="balance-card">
                  <div class="balance-value text-warning">¥{{ detail.remainingAmount || 0 }}</div>
                  <div class="balance-label">剩余金额（剩余次数×单次价）</div>
                </div>
              </el-card>
            </el-col>
          </el-row>

          <el-table v-loading="cardLoading" :data="cardRows" border>
            <el-table-column label="套餐名称" prop="packageName" min-width="130" show-overflow-tooltip />
            <el-table-column label="套餐状态" width="90" align="center">
              <template #default="scope">
                <el-tag v-if="String(scope.row.status) === '0'" type="info">未使用</el-tag>
                <el-tag v-else-if="String(scope.row.status) === '1'" type="success">使用中</el-tag>
                <el-tag v-else type="danger">已用完</el-tag>
              </template>
            </el-table-column>
            <el-table-column label="到期日期" prop="expireDate" width="110" />
            <el-table-column label="卡项（品项）" min-width="130" show-overflow-tooltip>
              <template #default="scope">
                {{ scope.row.cardItemName || scope.row.productName }}
              </template>
            </el-table-column>
            <el-table-column label="剩余次数" width="90" align="center">
              <template #default="scope">
                <el-tag :type="Number(scope.row.remainingQuantity) > 0 ? 'success' : 'info'">{{ scope.row.remainingQuantity }}</el-tag>
              </template>
            </el-table-column>
            <el-table-column label="总次数" prop="totalQuantity" width="80" align="center" />
            <el-table-column label="剩余金额" width="100" align="right">
              <template #default="scope">
                <span class="text-warning">¥{{ formatItemRemaining(scope.row) }}</span>
              </template>
            </el-table-column>
          </el-table>
        </el-tab-pane>
      </el-tabs>
    </el-drawer>
  </div>
</template>

<script setup name="BusinessCustomer">
import { listCustomer, getCustomer } from "@/api/business/customer"
import { getPackageByCustomer } from "@/api/business/customerPackage"
import { listEnterprise } from "@/api/business/enterprise"
import { listStore } from "@/api/business/store"

const { proxy } = getCurrentInstance()
const { biz_customer_tag } = useDict("biz_customer_tag")

const customerList = ref([])
const loading = ref(true)
const showSearch = ref(true)
const total = ref(0)
const enterpriseOptions = ref([])
const enterpriseLoading = ref(false)
const storeOptions = ref([])
const storeLoading = ref(false)

const detailVisible = ref(false)
const detailTab = ref('base')
const detail = ref({})
const cardLoading = ref(false)
const cardRows = ref([])

const queryParams = ref({
  pageNum: 1,
  pageSize: 10,
  enterpriseId: undefined,
  storeId: undefined,
  customerName: undefined,
  phone: undefined,
  status: undefined
})

function getList() {
  loading.value = true
  listCustomer(queryParams.value).then(response => {
    customerList.value = response.rows || []
    total.value = response.total || 0
    loading.value = false
  }).catch(() => { loading.value = false })
}

function handleQuery() {
  queryParams.value.pageNum = 1
  getList()
}

function resetQuery() {
  proxy.resetForm("queryRef")
  handleQuery()
}

/** 导出客户数据（基础信息+卡余），沿用当前筛选条件 */
function handleExport() {
  proxy.download("business/customer/export", { ...queryParams.value }, `客户数据_${new Date().getTime()}.xlsx`)
}

function handleSearchEnterprise(keyword) {
  enterpriseLoading.value = true
  listEnterprise({ pageNum: 1, pageSize: 50, enterpriseName: keyword || undefined }).then(res => {
    enterpriseOptions.value = res.rows || []
    enterpriseLoading.value = false
  }).catch(() => { enterpriseLoading.value = false })
}

function handleSearchStore(keyword) {
  storeLoading.value = true
  listStore({ pageNum: 1, pageSize: 50, storeName: keyword || undefined }).then(res => {
    storeOptions.value = res.rows || []
    storeLoading.value = false
  }).catch(() => { storeLoading.value = false })
}

/** 逗号分隔标签拆分为数组 */
function splitTags(tag) {
  return tag ? String(tag).split(',').filter(Boolean) : []
}

/** 标签字典值转中文 */
function tagLabel(value) {
  const item = (biz_customer_tag.value || []).find(d => String(d.value) === String(value))
  return item ? item.label : value
}

/** 卡项剩余金额（剩余次数×单次价折算） */
function formatItemRemaining(row) {
  return (Number(row.remainingQuantity || 0) * Number(row.unitPrice || 0)).toFixed(2)
}

/** 打开客户详情：基础信息 + 卡余（持卡明细按套餐/卡项展开） */
function handleDetail(row) {
  detailTab.value = 'base'
  detail.value = { ...row }
  cardRows.value = []
  detailVisible.value = true

  getCustomer(row.customerId).then(res => {
    detail.value = res.data || res || {}
  }).catch(() => {})

  cardLoading.value = true
  getPackageByCustomer(row.customerId, 'all').then(res => {
    const packages = res.data || res || []
    const rows = []
    packages.forEach(pkg => {
      (pkg.items || []).forEach(item => {
        rows.push({
          ...item,
          packageName: pkg.packageName,
          status: pkg.status,
          expireDate: pkg.expireDate
        })
      })
    })
    cardRows.value = rows
    cardLoading.value = false
  }).catch(() => { cardLoading.value = false })
}

onMounted(() => {
  getList()
  handleSearchEnterprise()
  handleSearchStore()
})
</script>

<style scoped>
.mb12 {
  margin-bottom: 12px;
}

.mr4 {
  margin-right: 4px;
}

.text-warning {
  color: #e6a23c;
  font-weight: 500;
}

.balance-card {
  text-align: center;
  padding: 8px 0;
}

.balance-value {
  font-size: 22px;
  font-weight: 600;
  color: #e6a23c;
}

.balance-label {
  margin-top: 6px;
  font-size: 13px;
  color: #909399;
}
</style>
