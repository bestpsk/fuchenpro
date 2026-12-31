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
      <el-form-item label="关键词" prop="keyword">
        <el-input v-model="queryParams.keyword" placeholder="客户/套餐编号/品项" clearable style="width: 200px" @keyup.enter="handleQuery" />
      </el-form-item>
      <el-form-item label="套餐状态" prop="status">
        <el-select v-model="queryParams.status" placeholder="全部" clearable style="width: 140px">
          <el-option label="未使用" value="0" />
          <el-option label="使用中" value="1" />
          <el-option label="已用完" value="2" />
        </el-select>
      </el-form-item>
      <el-form-item label="卡余" prop="remaining">
        <el-select v-model="queryParams.remaining" placeholder="全部" clearable style="width: 120px">
          <el-option label="有卡余" value="1" />
          <el-option label="已用完" value="0" />
        </el-select>
      </el-form-item>
      <el-form-item>
        <el-button type="primary" icon="Search" @click="handleQuery">搜索</el-button>
        <el-button icon="Refresh" @click="resetQuery">重置</el-button>
      </el-form-item>
    </el-form>

    <el-row :gutter="10" class="mb8">
      <el-col :span="1.5">
        <el-button type="warning" plain icon="Download" @click="handleExport" v-hasPermi="['business:customerCard:export']">导出</el-button>
      </el-col>
      <right-toolbar v-model:showSearch="showSearch" @queryTable="getList"></right-toolbar>
    </el-row>

    <el-table v-loading="loading" :data="customerCardList">
      <el-table-column label="企业名称" prop="enterpriseName" min-width="140" show-overflow-tooltip />
      <el-table-column label="门店名称" prop="storeName" min-width="120" show-overflow-tooltip />
      <el-table-column label="客户姓名" prop="customerName" width="100" />
      <el-table-column label="套餐名称" prop="packageName" min-width="130" show-overflow-tooltip />
      <el-table-column label="套餐编号" prop="packageNo" width="160" />
      <el-table-column label="卡项名称" min-width="130" show-overflow-tooltip>
        <template #default="scope">
          {{ scope.row.cardItemName || scope.row.productName }}
        </template>
      </el-table-column>
      <el-table-column label="服务类别" width="100">
        <template #default="scope">
          <el-tag v-if="String(scope.row.serviceType) === '1'" type="warning">门店操作</el-tag>
          <el-tag v-else-if="String(scope.row.serviceType) === '2'" type="primary">驻店操作</el-tag>
          <span v-else>-</span>
        </template>
      </el-table-column>
      <el-table-column label="品项名称" prop="productName" min-width="120" show-overflow-tooltip />
      <el-table-column label="单次价" prop="unitPrice" width="90" align="right" />
      <el-table-column label="总次数" prop="totalQuantity" width="80" align="center" />
      <el-table-column label="已用次数" prop="usedQuantity" width="80" align="center" />
      <el-table-column label="剩余次数" width="90" align="center">
        <template #default="scope">
          <el-tag :type="Number(scope.row.remainingQuantity) > 0 ? 'success' : 'info'">{{ scope.row.remainingQuantity }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column label="成交价" prop="dealPrice" width="90" align="right" />
      <el-table-column label="实付" prop="paidAmount" width="90" align="right" />
      <el-table-column label="现金" prop="cashAmount" width="90" align="right" />
      <el-table-column label="消卡" prop="cardAmount" width="90" align="right" />
      <el-table-column label="欠款" prop="owedAmount" width="90" align="right" />
      <el-table-column label="赠送" prop="giftAmount" width="90" align="right" />
      <el-table-column label="消耗" prop="consumedAmount" width="90" align="right">
        <template #default="scope">
          <span :style="{ color: Number(scope.row.consumedAmount) > 0 ? '#f56c6c' : '#c0c4cc' }">{{ scope.row.consumedAmount ?? 0 }}</span>
        </template>
      </el-table-column>
      <el-table-column label="套餐状态" width="90">
        <template #default="scope">
          <el-tag v-if="String(scope.row.status) === '0'" type="info">未使用</el-tag>
          <el-tag v-else-if="String(scope.row.status) === '1'" type="success">使用中</el-tag>
          <el-tag v-else-if="String(scope.row.status) === '2'" type="danger">已用完</el-tag>
          <span v-else>-</span>
        </template>
      </el-table-column>
      <el-table-column label="到期日期" prop="expireDate" width="110" />
      <el-table-column label="购买时间" prop="createTime" width="160" />
    </el-table>

    <pagination v-show="total > 0" :total="total" v-model:page="queryParams.pageNum" v-model:limit="queryParams.pageSize" @pagination="getList" />
  </div>
</template>

<script setup name="CustomerCard">
import { listCustomerCard } from "@/api/business/customerCard"
import { listEnterprise } from "@/api/business/enterprise"
import { listStore } from "@/api/business/store"

const { proxy } = getCurrentInstance()

const customerCardList = ref([])
const loading = ref(true)
const showSearch = ref(true)
const total = ref(0)
const enterpriseOptions = ref([])
const enterpriseLoading = ref(false)
const storeOptions = ref([])
const storeLoading = ref(false)

const queryParams = ref({
  pageNum: 1,
  pageSize: 10,
  enterpriseId: undefined,
  storeId: undefined,
  keyword: undefined,
  status: undefined,
  remaining: undefined
})

function getList() {
  loading.value = true
  listCustomerCard(queryParams.value).then(response => {
    customerCardList.value = response.rows || []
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

function handleExport() {
  proxy.download("business/customerCard/export", { ...queryParams.value }, `客户卡数据_${new Date().getTime()}.xlsx`)
}

onMounted(() => {
  getList()
  handleSearchEnterprise()
  handleSearchStore()
})
</script>
