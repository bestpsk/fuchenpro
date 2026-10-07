<template>
  <div class="app-container">
    <el-form :model="queryParams" ref="queryRef" :inline="true" v-show="showSearch" label-width="68px">
      <el-form-item label="企业名称" prop="enterpriseName">
        <el-input v-model="queryParams.enterpriseName" placeholder="请输入企业名称" clearable style="width: 160px" @keyup.enter="handleQuery" />
      </el-form-item>
      <el-form-item label="方案名称" prop="planName">
        <el-input v-model="queryParams.planName" placeholder="请输入方案名称" clearable style="width: 160px" @keyup.enter="handleQuery" />
      </el-form-item>
      <el-form-item label="审核状态" prop="auditStatus">
        <el-select v-model="queryParams.auditStatus" placeholder="全部" clearable style="width: 120px">
          <el-option label="草稿" value="0" />
          <el-option label="待审核" value="1" />
          <el-option label="已审核" value="2" />
          <el-option label="已完成" value="3" />
          <el-option label="已驳回" value="4" />
        </el-select>
      </el-form-item>
      <el-form-item>
        <el-button type="primary" icon="Search" @click="handleQuery">搜索</el-button>
        <el-button icon="Refresh" @click="resetQuery">重置</el-button>
      </el-form-item>
    </el-form>

    <el-row :gutter="10" class="mb8" style="margin-bottom: 15px">
      <el-col :span="1.5">
        <el-button type="primary" plain icon="Plus" @click="handleAddPlan" v-hasPermi="['business:plan:add']">新增方案</el-button>
      </el-col>
      <el-col :span="1.5">
        <el-button type="warning" plain icon="Download" @click="handleExport" v-hasPermi="['business:plan:export']">导出</el-button>
      </el-col>
    </el-row>

    <el-table v-loading="loading" :data="planList">
      <el-table-column label="方案编号" prop="planNo" min-width="120" show-overflow-tooltip />
      <el-table-column label="企业名称" prop="enterpriseName" min-width="120" show-overflow-tooltip />
      <el-table-column label="方案名称" prop="planName" min-width="150" show-overflow-tooltip />
      <el-table-column label="回款比例" prop="commissionRate" align="center" min-width="90">
        <template #default="scope">{{ scope.row.commissionRate }}%</template>
      </el-table-column>
      <el-table-column label="方案金额" prop="planAmount" align="right" min-width="100" />
      <el-table-column label="配货金额" prop="giftAmount" align="right" min-width="100" />
      <el-table-column label="剩余金额" prop="remainingAmount" align="right" min-width="100">
        <template #default="scope">
          <span :style="{ color: parseFloat(scope.row.remainingAmount) < 0 ? '#f56c6c' : '' }">{{ scope.row.remainingAmount }}</span>
        </template>
      </el-table-column>
      <el-table-column label="剩余预付款" prop="remainingPrepaid" align="right" min-width="110">
        <template #default="scope">{{ scope.row.remainingPrepaid ?? 0 }}</template>
      </el-table-column>
      <el-table-column label="审核状态" prop="auditStatus" align="center" min-width="90">
        <template #default="scope">
          <el-tag :type="auditStatusType(scope.row.auditStatus)">{{ auditStatusLabel(scope.row.auditStatus) }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column label="启用" prop="status" align="center" min-width="70">
        <template #default="scope">
          <el-switch v-model="scope.row.status" active-value="0" inactive-value="1" @change="(val) => handlePlanStatusChange(scope.row, val)" v-hasPermi="['business:plan:edit']" />
        </template>
      </el-table-column>
      <el-table-column label="操作" align="center" width="240" fixed="right">
        <template #default="scope">
          <el-button link type="primary" icon="View" @click="handleViewPlanDetail(scope.row)">详情</el-button>
          <el-button link type="warning" icon="Box" @click="handleOpenStockPrepare(scope.row)" v-hasPermi="['business:plan:edit']" :disabled="scope.row.auditStatus !== '2'">备货</el-button>
          <el-button link type="danger" icon="Money" @click="handleRemaining(scope.row)" v-hasPermi="['business:plan:edit']" v-if="scope.row.auditStatus === '2' && parseFloat(scope.row.remainingAmount) > 0">剩余处理</el-button>
          <el-button link type="primary" icon="Edit" @click="handleEditPlan(scope.row)" v-hasPermi="['business:plan:edit']" v-if="scope.row.auditStatus === '0' || scope.row.auditStatus === '4'">编辑</el-button>
          <el-button link type="primary" icon="Check" @click="handleSubmitAudit(scope.row)" v-hasPermi="['business:plan:submitAudit']" v-if="scope.row.auditStatus === '0' || scope.row.auditStatus === '4'">提交审核</el-button>
          <el-button link type="primary" icon="Select" @click="handleAuditPlan(scope.row, true)" v-hasPermi="['business:plan:audit']" v-if="scope.row.auditStatus === '1'">通过</el-button>
          <el-button link type="danger" icon="CloseBold" @click="handleAuditPlan(scope.row, false)" v-hasPermi="['business:plan:audit']" v-if="scope.row.auditStatus === '1'">驳回</el-button>

        </template>
      </el-table-column>
    </el-table>

    <pagination v-show="total > 0" :total="total" v-model:page="queryParams.pageNum" v-model:limit="queryParams.pageSize" @pagination="getList" />

    <el-dialog title="选择企业" v-model="enterpriseSelectOpen" width="800px" append-to-body>
      <el-form :inline="true" style="margin-bottom: 12px">
        <el-form-item>
          <el-input v-model="enterpriseQueryParams.enterpriseName" placeholder="搜索企业名称" clearable style="width: 240px" @keyup.enter="searchEnterprise" />
        </el-form-item>
        <el-form-item>
          <el-button type="primary" icon="Search" @click="searchEnterprise">搜索</el-button>
        </el-form-item>
      </el-form>
      <el-table :data="enterpriseList" v-loading="enterpriseLoading" highlight-current-row @current-change="handleEnterpriseSelect" style="cursor: pointer">
        <el-table-column label="企业名称" prop="enterpriseName" min-width="160" show-overflow-tooltip />
        <el-table-column label="老板" prop="bossName" min-width="80" />
        <el-table-column label="企业类型" min-width="80" align="center">
          <template #default="scope">
            {{ scope.row.enterpriseType === '1' ? '直营' : scope.row.enterpriseType === '2' ? '加盟' : scope.row.enterpriseType === '3' ? '合作' : '-' }}
          </template>
        </el-table-column>
        <el-table-column label="门店数" prop="storeCount" min-width="70" align="center" />
        <el-table-column label="级别" min-width="60" align="center">
          <template #default="scope">
            {{ scope.row.enterpriseLevel === '1' ? 'A' : scope.row.enterpriseLevel === '2' ? 'B' : 'C' }}
          </template>
        </el-table-column>
        <el-table-column label="服务人" prop="serverUserName" min-width="100" />
        <el-table-column label="状态" min-width="80" align="center">
          <template #default="scope">
            <el-tag :type="scope.row.status === '0' ? 'success' : 'info'" size="small">
              {{ scope.row.status === '0' ? '合作中' : '已停止' }}
            </el-tag>
          </template>
        </el-table-column>
      </el-table>
      <pagination v-show="enterpriseTotal > 0" :total="enterpriseTotal" v-model:page="enterpriseQueryParams.pageNum" v-model:limit="enterpriseQueryParams.pageSize" @pagination="getEnterpriseList" />
    </el-dialog>

    <el-dialog :title="planTitle" v-model="planOpen" width="1200px" append-to-body>
      <el-form ref="planRef" :model="planForm" :rules="planRules" label-width="100px">
        <el-row>
          <el-col :span="12">
            <el-form-item label="方案名称" prop="planName">
              <el-input v-model="planForm.planName" @change="onPlanNameChange" placeholder="请输入方案名称" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="分成比例(%)" prop="commissionRate" required>
              <el-input-number v-model="planForm.commissionRate" :precision="2" :min="0" :max="100" controls-position="right" style="width: 100%" />
            </el-form-item>
          </el-col>
        </el-row>
        <el-row>
          <el-col :span="12">
            <el-form-item label="方案金额" prop="planAmount" required>
              <el-input-number v-model="planForm.planAmount" :precision="2" :min="0" controls-position="right" style="width: 100%" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="配货金额" prop="giftAmount">
              <el-input-number v-model="planForm.giftAmount" :precision="2" :min="0" controls-position="right" style="width: 100%" @change="onGiftAmountChange" />
            </el-form-item>
          </el-col>
        </el-row>
        <el-row>
          <el-col :span="12">
            <el-form-item label="生效日期" prop="effectiveDate">
              <el-date-picker v-model="planForm.effectiveDate" type="date" value-format="YYYY-MM-DD" placeholder="选择生效日期" style="width: 100%" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="失效日期" prop="expiryDate">
              <el-date-picker v-model="planForm.expiryDate" type="date" value-format="YYYY-MM-DD" placeholder="选择失效日期" style="width: 100%" />
            </el-form-item>
          </el-col>
        </el-row>
        <el-row>
          <el-col :span="12">
            <el-form-item label="剩余金额">
              <el-input-number v-model="planForm.remainingAmount" :precision="2" :min="0" controls-position="right" disabled style="width: 100%" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="备注" prop="remark">
              <el-input v-model="planForm.remark" placeholder="请输入备注" />
            </el-form-item>
          </el-col>
        </el-row>
        <el-divider content-position="left">配赠明细</el-divider>
        <div class="form-tip" style="margin-bottom: 8px">配赠明细中绑定的货品，备货时数量不能超过明细剩余数量；未绑定的其他货品备货时可任意选择，总金额不超过配货金额即可</div>
        <el-table :data="planForm.items" border style="width: 100%" size="small">
          <el-table-column label="货品名称" min-width="130">
            <template #default="scope">
              <el-select v-model="scope.row.productId" placeholder="选择货品" filterable remote :remote-method="searchProduct" @focus="() => searchProduct('')" @change="(val) => onProductSelect(scope.$index, val)" style="width: 100%">
                <el-option v-for="p in productOptions" :key="p.productId" :label="p.productName" :value="p.productId" />
              </el-select>
            </template>
          </el-table-column>
          <el-table-column label="供货商">
            <template #default="scope">
              <span>{{ scope.row.supplierName || '-' }}</span>
            </template>
          </el-table-column>
          <el-table-column label="单位类型" min-width="120">
            <template #default="scope">
              <el-select v-model="scope.row.unitType" @change="onUnitTypeChange(scope.$index)" style="width: 100%">
                <el-option label="主单位-整" value="1" />
                <el-option label="副单位-拆" value="2" />
              </el-select>
            </template>
          </el-table-column>
          <el-table-column label="换算">
            <template #default="scope">
              <span v-if="scope.row.packQty > 1">1{{ scope.row.unitLabel }}={{ scope.row.packQty }}{{ scope.row.specLabel }}</span>
              <span v-else>-</span>
            </template>
          </el-table-column>
          <el-table-column label="数量">
            <template #default="scope">
              <el-input-number v-model="scope.row.quantity" :min="1" controls-position="right" @change="onItemQuantityChange(scope.$index)" style="width: 100%" />
            </template>
          </el-table-column>
          <el-table-column label="规格" min-width="60" align="center">
            <template #default="scope">
              <span>{{ scope.row.spec || '-' }}</span>
            </template>
          </el-table-column>
          <el-table-column label="单价" align="right">
            <template #default="scope">
              <span>{{ scope.row.salePrice || 0 }}</span>
            </template>
          </el-table-column>
          <el-table-column label="总金额" align="right">
            <template #default="scope">
              <span>{{ scope.row.amount || 0 }}</span>
            </template>
          </el-table-column>
          <el-table-column label="操作" width="60" align="center">
            <template #default="scope">
              <el-button link type="danger" icon="Delete" @click="removePlanItem(scope.$index)" />
            </template>
          </el-table-column>
        </el-table>
        <el-button type="primary" link icon="Plus" @click="addPlanItem" style="margin-top: 10px">添加明细</el-button>
      </el-form>
      <template #footer>
        <el-button type="primary" @click="submitPlanForm">确 定</el-button>
        <el-button @click="planOpen = false">取 消</el-button>
      </template>
    </el-dialog>

    <el-dialog title="方案详情" v-model="planDetailOpen" width="900px" append-to-body>
      <el-descriptions :column="3" border>
        <el-descriptions-item label="方案编号">{{ currentPlan.planNo }}</el-descriptions-item>
        <el-descriptions-item label="企业名称">{{ currentPlan.enterpriseName || currentPlan.enterprise?.enterpriseName }}</el-descriptions-item>
        <el-descriptions-item label="方案名称">{{ currentPlan.planName }}</el-descriptions-item>
        <el-descriptions-item label="分成比例">{{ currentPlan.commissionRate }}%</el-descriptions-item>
        <el-descriptions-item label="方案金额">{{ currentPlan.planAmount }}</el-descriptions-item>
        <el-descriptions-item label="配货金额">{{ currentPlan.giftAmount }}</el-descriptions-item>
        <el-descriptions-item label="剩余金额">
          <span :style="{ color: parseFloat(currentPlan.remainingAmount) < 0 ? '#f56c6c' : '' }">{{ currentPlan.remainingAmount }}</span>
        </el-descriptions-item>
        <el-descriptions-item label="已消耗预付款">{{ currentPlan.usedPrepaid ?? 0 }}</el-descriptions-item>
        <el-descriptions-item label="剩余预付款">{{ currentPlan.remainingPrepaid ?? 0 }}</el-descriptions-item>
        <el-descriptions-item label="生效日期">{{ currentPlan.effectiveDate }}</el-descriptions-item>
        <el-descriptions-item label="失效日期">{{ currentPlan.expiryDate }}</el-descriptions-item>
        <el-descriptions-item label="审核状态">
          <el-tag :type="auditStatusType(currentPlan.auditStatus)">{{ auditStatusLabel(currentPlan.auditStatus) }}</el-tag>
        </el-descriptions-item>
        <el-descriptions-item label="剩余处理方式" :span="2">
          <el-tag v-if="currentPlan.remainingAction === 'REFUND'" type="warning">退款完结</el-tag>
          <el-tag v-else-if="currentPlan.remainingAction === 'WRITE_OFF'" type="info">核销完结</el-tag>
          <span v-else>-</span>
          <span v-if="currentPlan.remainingAction === 'REFUND' && currentPlan.refundAmount > 0" style="margin-left: 8px">退款金额：{{ currentPlan.refundAmount }} 元</span>
        </el-descriptions-item>
        <el-descriptions-item v-if="currentPlan.remainingAction" label="处理时间">{{ currentPlan.remainingActionTime || '-' }}</el-descriptions-item>
        <el-descriptions-item v-if="currentPlan.remainingAction" label="处理人">{{ currentPlan.remainingActionBy || '-' }}</el-descriptions-item>
      </el-descriptions>
      <el-divider content-position="left">操作记录</el-divider>
      <el-descriptions :column="2" border>
        <el-descriptions-item label="创建人">{{ currentPlan.createBy || '-' }}</el-descriptions-item>
        <el-descriptions-item label="创建时间">{{ currentPlan.createTime || '-' }}</el-descriptions-item>
        <el-descriptions-item label="提交审核人">{{ currentPlan.submitBy || '-' }}</el-descriptions-item>
        <el-descriptions-item label="提交审核时间">{{ currentPlan.submitTime || '-' }}</el-descriptions-item>
        <el-descriptions-item label="审核人">{{ currentPlan.auditBy || '-' }}</el-descriptions-item>
        <el-descriptions-item label="审核时间">{{ currentPlan.auditTime || '-' }}</el-descriptions-item>
        <el-descriptions-item label="审核备注" :span="2">{{ currentPlan.auditRemark || '-' }}</el-descriptions-item>
      </el-descriptions>
      <el-tabs v-model="planDetailTab" style="margin-top: 12px;">
        <el-tab-pane label="配赠明细" name="items">
          <el-table :data="currentPlan.items || []" border size="small">
            <el-table-column label="货品名称" prop="productName" />
            <el-table-column label="供货商" prop="supplierName" />
            <el-table-column label="单位类型" min-width="80" align="center">
              <template #default="scope">{{ scope.row.unitType === '1' ? '主单位整' : '副单位拆' }}</template>
            </el-table-column>
            <el-table-column label="数量" prop="quantity" min-width="80" align="center" />
            <el-table-column label="规格" prop="spec" min-width="60" align="center" />
            <el-table-column label="单价" prop="salePrice" min-width="90" align="right" />
            <el-table-column label="总金额" prop="amount" min-width="100" align="right" />
            <el-table-column label="已出数量" prop="shippedQuantity" min-width="80" align="center" />
            <el-table-column label="剩余数量" prop="remainingQuantity" min-width="80" align="center" />
          </el-table>
        </el-tab-pane>
      </el-tabs>

    </el-dialog>

    <!-- 剩余额度处理弹窗 -->
    <el-dialog title="剩余额度处理" v-model="remainingOpen" width="500px" append-to-body>
      <el-form label-width="100px">
        <el-form-item label="方案名称">{{ remainingForm.planName }}</el-form-item>
        <el-form-item label="剩余额度">{{ remainingForm.remainingAmount }} 元</el-form-item>
        <el-form-item label="剩余预付款">{{ remainingForm.remainingPrepaid }} 元（{{ remainingForm.commissionRate }}% 折扣）</el-form-item>
        <el-form-item label="处理方式">
          <el-radio-group v-model="remainingForm.action">
            <el-radio value="REFUND">退款完结（退 {{ remainingForm.refundAmount }} 元）</el-radio>
            <el-radio value="WRITE_OFF">核销完结（剩余额度作废）</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="处理说明">
          <el-input v-model="remainingForm.remark" type="textarea" :rows="2" placeholder="选填，如退款原因" maxlength="500" />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="remainingOpen = false">取 消</el-button>
        <el-button type="primary" :loading="remainingSubmitting" @click="submitRemaining">确 认</el-button>
      </template>
    </el-dialog>

  </div>
</template>

<script setup name="PlanList">
/**
 * @description 方案列表页面（方案维度）- 方案查询/开立/审核
 * @description 以方案为维度展示所有方案，支持按企业名/方案名/审核状态筛选，
 * 提供方案开立（先选企业）、审核/提交/状态切换等功能
 */
import { listPlan, getPlan, addPlan, updatePlan, submitAuditPlan, auditPlan, changePlanStatus, handlePlanRemaining } from "@/api/business/plan"
import { listEnterprise } from "@/api/business/enterprise"
import { listProduct } from "@/api/wms/product"



const { proxy } = getCurrentInstance()

const { biz_product_unit, biz_product_spec } = useDict("biz_product_unit", "biz_product_spec")

function getUnitLabel(value) { if (!value) return ''; const dict = biz_product_unit.value?.find(d => d.value === value); return dict ? dict.label : '' }
function getSpecLabel(value) { if (!value) return ''; const dict = biz_product_spec.value?.find(d => d.value === value); return dict ? dict.label : '' }

const planList = ref([])
const loading = ref(true)
const showSearch = ref(true)
const total = ref(0)
const planOpen = ref(false)
const planTitle = ref("")
const planDetailOpen = ref(false)
const currentPlan = ref({})

// 剩余额度处理
const remainingOpen = ref(false)
const remainingSubmitting = ref(false)
const remainingForm = reactive({
  planId: null, planName: '', remainingAmount: 0, remainingPrepaid: 0,
  commissionRate: 0, refundAmount: 0, action: 'REFUND', remark: ''
})

/** 打开剩余额度处理弹窗 */
function handleRemaining(row) {
  const rate = parseFloat(row.commissionRate) || 0
  const remaining = parseFloat(row.remainingAmount) || 0
  remainingForm.planId = row.planId
  remainingForm.planName = row.planName
  remainingForm.remainingAmount = remaining.toFixed(2)
  remainingForm.remainingPrepaid = (remaining * rate / 100).toFixed(2)
  remainingForm.commissionRate = rate
  remainingForm.refundAmount = (remaining * rate / 100).toFixed(2)
  remainingForm.action = 'REFUND'
  remainingForm.remark = ''
  remainingOpen.value = true
}

/** 提交剩余额度处理 */
function submitRemaining() {
  const isRefund = remainingForm.action === 'REFUND'
  const tip = isRefund
    ? `确认退款完结？退款金额 ${remainingForm.refundAmount} 元，方案将标记为已完成`
    : '确认核销完结？剩余额度将作废（对应预付款不退回），方案标记为已完成'
  proxy.$modal.confirm(tip).then(() => {
    remainingSubmitting.value = true
    return handlePlanRemaining({
      planId: remainingForm.planId,
      action: remainingForm.action,
      remark: remainingForm.remark
    })
  }).then(res => {
    remainingSubmitting.value = false
    remainingOpen.value = false
    proxy.$modal.msgSuccess(res.msg || '处理成功')
    getList()
  }).catch((e) => {
    remainingSubmitting.value = false
    if (e && e.msg) proxy.$modal.msgError(e.msg)
  })
}
const productOptions = ref([])
const enterpriseSelectOpen = ref(false)
const enterpriseList = ref([])
const enterpriseLoading = ref(false)
const enterpriseTotal = ref(0)
const giftAmountManuallyModified = ref(false)
const isAutoCalc = ref(false)
const planNameManuallyModified = ref(false)

// 备货相关
const planDetailTab = ref('items')

const data = reactive({
  queryParams: { pageNum: 1, pageSize: 10, enterpriseName: undefined, planName: undefined, auditStatus: undefined },
  enterpriseQueryParams: { pageNum: 1, pageSize: 10, enterpriseName: undefined },
  planForm: {},
  planRules: {
    planName: [{ required: true, message: "方案名称不能为空", trigger: "blur" }],
    commissionRate: [{ required: true, message: "分成比例不能为空", trigger: "blur" }],
    planAmount: [{ required: true, message: "方案金额不能为空", trigger: "blur" }],
    giftAmount: [{ required: true, message: "配货金额不能为空", trigger: "blur" }]
  }
})

const { queryParams, enterpriseQueryParams, planForm, planRules } = toRefs(data)

function auditStatusType(status) {
  const map = { '0': 'info', '1': 'warning', '2': 'success', '3': '', '4': 'danger' }
  return map[status] || 'info'
}

function auditStatusLabel(status) {
  const map = { '0': '草稿', '1': '待审核', '2': '已审核', '3': '已完成', '4': '已驳回' }
  return map[status] || '未知'
}

function handleExport() {
  proxy.download("business/plan/export", {
    ...queryParams.value,
  }, `plan_${new Date().getTime()}.xlsx`)
}

function getList() {
  loading.value = true
  listPlan(queryParams.value).then(res => {
    planList.value = res.rows
    total.value = res.total
    loading.value = false
  })
}

function getEnterpriseList() {
  enterpriseLoading.value = true
  listEnterprise(enterpriseQueryParams.value).then(res => {
    enterpriseList.value = res.rows
    enterpriseTotal.value = res.total
    enterpriseLoading.value = false
  })
}

function searchEnterprise() {
  enterpriseQueryParams.value.pageNum = 1
  getEnterpriseList()
}

function handleQuery() { queryParams.value.pageNum = 1; getList() }
function resetQuery() { proxy.resetForm("queryRef"); handleQuery() }

function handleAddPlan() {
  enterpriseSelectOpen.value = true
  getEnterpriseList()
}

function handleEnterpriseSelect(row) {
  if (row) {
    enterpriseSelectOpen.value = false
    resetPlanForm()
    planForm.value.enterpriseId = row.enterpriseId
    planForm.value.enterpriseName = row.enterpriseName
    planForm.value.planName = row.enterpriseName
    planOpen.value = true
    planTitle.value = "开方案 - " + row.enterpriseName
  }
}

function handleEditPlan(row) {
  giftAmountManuallyModified.value = false
  planNameManuallyModified.value = true
  getPlan(row.planId).then(res => {
    planForm.value = { ...res.data, items: (res.data.items || []).map(item => ({ ...item })) }
    planOpen.value = true
    planTitle.value = "修改方案"
  })
}

function resetPlanForm() {
  giftAmountManuallyModified.value = false
  planNameManuallyModified.value = false
  planForm.value = {
    planId: undefined, enterpriseId: undefined, enterpriseName: undefined, planName: undefined,
    commissionRate: 0, planAmount: 0, giftAmount: 0, remainingAmount: 0,
    effectiveDate: undefined, expiryDate: undefined, remark: undefined, items: []
  }
  proxy.resetForm("planRef")
}

function onGiftAmountChange() {
  if (isAutoCalc.value) return
  giftAmountManuallyModified.value = true
  planForm.value.remainingAmount = planForm.value.giftAmount
}

function calcGiftAmount() {
  if (giftAmountManuallyModified.value) return
  const planAmount = parseFloat(planForm.value.planAmount)
  const commissionRate = parseFloat(planForm.value.commissionRate)
  if (planAmount > 0 && commissionRate > 0) {
    isAutoCalc.value = true
    planForm.value.giftAmount = Math.round(planAmount * 100 / commissionRate * 100) / 100
    planForm.value.remainingAmount = planForm.value.giftAmount
    nextTick(() => { isAutoCalc.value = false })
  }
}

function updatePlanName() {
  if (planNameManuallyModified.value) return
  const enterpriseName = planForm.value.enterpriseName || ''
  const rate = parseFloat(planForm.value.commissionRate)
  if (rate > 0) {
    planForm.value.planName = `${enterpriseName}-${rate}%`
  } else {
    planForm.value.planName = enterpriseName
  }
}

function onPlanNameChange() {
  planNameManuallyModified.value = true
}

watch(() => planForm.value.planAmount, () => calcGiftAmount())
watch(() => planForm.value.commissionRate, () => { calcGiftAmount(); updatePlanName() })

function addPlanItem() {
  planForm.value.items.push({
    productId: undefined, productName: '', supplierId: undefined, supplierName: '',
    unitType: '1', packQty: 1, quantity: 1, spec: '', salePrice: 0, amount: 0,
    unitLabel: '', specLabel: '',
    _mainPrice: null
  })
}

function removePlanItem(index) { planForm.value.items.splice(index, 1) }

function searchProduct(query) {
  listProduct({ productName: query || '', status: '0', pageNum: 1, pageSize: 20 }).then(res => {
    productOptions.value = res.rows || []
  })
}

function onProductSelect(index, productId) {
  const product = productOptions.value.find(p => p.productId === productId)
  if (product) {
    const item = planForm.value.items[index]
    item.productId = product.productId
    item.productName = product.productName
    item.supplierId = product.supplierId
    item.supplierName = product.supplierName || ''
    item.packQty = product.packQty || 1
    item.unitType = '1'
    item._mainPrice = product.salePrice || 0
    item.salePrice = product.salePrice || 0
    item.unitLabel = getUnitLabel(product.unit)
    item.specLabel = getSpecLabel(product.spec)
    onUnitTypeChange(index)
  }
}

function onUnitTypeChange(index) {
  const item = planForm.value.items[index]
  const packQty = item.packQty || 1

  if (item.unitType === '1') {
    if (item._mainPrice) {
      item.salePrice = item._mainPrice
    }
    item.spec = item.unitLabel || ''
  } else {
    if (!item._mainPrice && item.salePrice) {
      item._mainPrice = item.salePrice
    }
    if (item._mainPrice && packQty > 0) {
      item.salePrice = Math.round((item._mainPrice / packQty) * 100) / 100
    }
    item.spec = item.specLabel || ''
  }

  onItemQuantityChange(index)
}

function onItemQuantityChange(index) {
  const item = planForm.value.items[index]
  item.amount = (parseFloat(item.salePrice) || 0) * (parseInt(item.quantity) || 0)
}

function submitPlanForm() {
  proxy.$refs["planRef"].validate(valid => {
    if (valid) {
      if (planForm.value.planId != undefined) {
        updatePlan(planForm.value).then(() => { proxy.$modal.msgSuccess("修改成功"); planOpen.value = false; getList() })
      } else {
        addPlan(planForm.value).then(() => { proxy.$modal.msgSuccess("新增成功"); planOpen.value = false; getList() })
      }
    }
  })
}

function handleSubmitAudit(row) {
  proxy.$modal.confirm('确认提交审核？').then(() => {
    return submitAuditPlan(row.planId)
  }).then(() => { proxy.$modal.msgSuccess("提交成功"); getList() }).catch(() => {})
}

function handleAuditPlan(row, passed) {
  const text = passed ? '通过' : '驳回'
  proxy.$modal.confirm('确认' + text + '？').then(() => {
    return auditPlan({ planId: row.planId, passed })
  }).then(() => { proxy.$modal.msgSuccess(text + "成功"); getList() }).catch(() => {})
}

function handlePlanStatusChange(row, val) {
  const text = val === "0" ? "启用" : "停用"
  proxy.$modal.confirm('确认"' + text + '"该方案？').then(() => {
    return changePlanStatus(row.planId, val)
  }).then(() => { proxy.$modal.msgSuccess(text + "成功") }).catch(() => { row.status = val === "0" ? "1" : "0" })
}

function handleViewPlanDetail(row) {
  getPlan(row.planId).then(res => {
    currentPlan.value = res.data
    planDetailTab.value = 'items'
    planDetailOpen.value = true
  })
}

function handleOpenStockPrepare(row) {
  proxy.$router.push({ path: '/business/stockPrepare', query: { prepareType: 'plan', planId: row.planId } })
}

getList()
</script>
