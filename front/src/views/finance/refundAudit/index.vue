<template>
  <div class="app-container">
    <el-form :model="queryParams" ref="queryRef" :inline="true" v-show="showSearch" label-width="68px">
      <el-form-item label="订单编号" prop="orderNo">
        <el-input v-model="queryParams.orderNo" placeholder="请输入订单编号" clearable style="width: 160px" @keyup.enter="handleQuery" />
      </el-form-item>
      <el-form-item label="客户姓名" prop="customerName">
        <el-input v-model="queryParams.customerName" placeholder="请输入客户姓名" clearable style="width: 120px" @keyup.enter="handleQuery" />
      </el-form-item>
      <el-form-item label="退单状态" prop="refundStatus">
        <el-select v-model="queryParams.refundStatus" placeholder="退单状态" style="width: 140px">
          <el-option label="全部退单中" value="1,2" />
          <el-option label="申请中" value="1" />
          <el-option label="待财务审核" value="2" />
          <el-option label="已生效" value="3" />
        </el-select>
      </el-form-item>
      <el-form-item>
        <el-button type="primary" icon="Search" @click="handleQuery">搜索</el-button>
        <el-button icon="Refresh" @click="resetQuery">重置</el-button>
      </el-form-item>
    </el-form>

    <el-table v-loading="loading" :data="orderList">
      <el-table-column label="订单编号" align="center" prop="orderNo" min-width="150" />
      <el-table-column label="客户姓名" align="center" prop="customerName" min-width="90" />
      <el-table-column label="企业名称" align="center" prop="enterpriseName" min-width="140" show-overflow-tooltip />
      <el-table-column label="订单金额" align="center" prop="totalAmount" min-width="110">
        <template #default="scope">¥{{ Number(scope.row.totalAmount || 0).toFixed(2) }}</template>
      </el-table-column>
      <el-table-column label="申请退款金额" align="center" min-width="110">
        <template #default="scope">
          <span style="color: #f56c6c; font-weight: bold">¥{{ Number(scope.row.refund?.refundAmount || 0).toFixed(2) }}</span>
        </template>
      </el-table-column>
      <el-table-column label="退单状态" align="center" prop="refundStatus" min-width="100">
        <template #default="scope">
          <el-tag v-if="scope.row.refundStatus === '1'" type="warning" size="small">申请中</el-tag>
          <el-tag v-else-if="scope.row.refundStatus === '2'" type="danger" size="small">待财务审核</el-tag>
          <el-tag v-else-if="scope.row.refundStatus === '3'" type="info" size="small">已生效</el-tag>
        </template>
      </el-table-column>
      <el-table-column label="申请人" align="center" min-width="90">
        <template #default="scope">{{ scope.row.refund?.applyBy || '-' }}</template>
      </el-table-column>
      <el-table-column label="申请时间" align="center" min-width="160">
        <template #default="scope">{{ scope.row.refund?.applyTime || '-' }}</template>
      </el-table-column>
      <el-table-column label="操作" align="center" width="100" fixed="right">
        <template #default="scope">
          <el-button v-if="scope.row.refundStatus === '1' || scope.row.refundStatus === '2'" link type="warning" icon="Checked" @click="handleRefundAudit(scope.row)" v-hasPermi="['business:order:refundAudit']">审核</el-button>
        </template>
      </el-table-column>
    </el-table>

    <pagination v-show="total > 0" :total="total" v-model:page="queryParams.pageNum" v-model:limit="queryParams.pageSize" @pagination="getList" />

    <!-- 退单财务终审对话框（与订单管理页一致：换算明细 + 最终退款金额微调） -->
    <el-dialog title="退单财务审核（终审）" v-model="refundAuditOpen" width="860px" append-to-body>
      <el-alert type="error" :closable="false" style="margin-bottom: 12px"
        title="退款生效后：全部退完=订单终结、套餐作废不可恢复；部分退=核减对应次数/金额后继续使用。请仔细核对明细与退款金额！" />
      <el-descriptions :column="2" border size="small">
        <el-descriptions-item label="订单编号">{{ refundAuditForm.orderNo }}</el-descriptions-item>
        <el-descriptions-item label="申请人">{{ refundAuditForm.applyBy || '-' }}</el-descriptions-item>
        <el-descriptions-item label="已收金额">¥{{ Number(refundAuditForm.receivedAmount || 0).toFixed(2) }}</el-descriptions-item>
        <el-descriptions-item label="已消耗价值">¥{{ Number(refundAuditForm.consumedAmount || 0).toFixed(2) }}</el-descriptions-item>
        <el-descriptions-item label="默认换算退款额">¥{{ Number(refundAuditForm.calcAmount || 0).toFixed(2) }}</el-descriptions-item>
        <el-descriptions-item label="申请退款金额">¥{{ Number(refundAuditForm.refundAmount || 0).toFixed(2) }}</el-descriptions-item>
        <el-descriptions-item label="退单原因" :span="2">{{ refundAuditForm.refundReason || '-' }}</el-descriptions-item>
      </el-descriptions>
      <el-table v-if="refundAuditForm.items && refundAuditForm.items.length > 0" :data="refundAuditForm.items" border size="small" style="margin-top: 8px">
        <el-table-column label="品项名称" prop="productName" />
        <el-table-column label="单价" min-width="80" align="right">
          <template #default="scope">¥{{ Number(scope.row.unitPrice || 0).toFixed(2) }}</template>
        </el-table-column>
        <el-table-column label="购买次数" prop="quantity" min-width="80" align="center" />
        <el-table-column label="已消耗次数" prop="usedQuantity" min-width="90" align="center" />
        <el-table-column label="消耗价值" min-width="90" align="right">
          <template #default="scope">¥{{ Number(scope.row.consumedAmount || 0).toFixed(2) }}</template>
        </el-table-column>
        <el-table-column label="本次退数量" prop="refundQuantity" min-width="90" align="center" />
        <el-table-column label="本次退金额" min-width="95" align="right">
          <template #default="scope">¥{{ Number(scope.row.refundAmount || 0).toFixed(2) }}</template>
        </el-table-column>
      </el-table>
      <el-form label-width="120px" style="margin-top: 12px">
        <el-form-item label="最终退款金额" required>
          <el-input-number v-model="refundAuditForm.finalAmount" :min="0.01" :max="Number(refundAuditForm.refundAmount || 0)" :precision="2" controls-position="right" style="width: 220px" />
          <span style="margin-left: 8px; color: #909399; font-size: 12px">默认=申请退款金额，可微调（不超过申请金额）</span>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="refundAuditOpen = false">取 消</el-button>
        <el-button type="danger" @click="submitRefundFinanceAudit">确认退款生效</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup name="FinanceRefundAudit">
import { listSalesOrder, getSalesOrder, refundEnterpriseAudit, refundFinanceAudit } from "@/api/business/salesOrder"

const { proxy } = getCurrentInstance()

const orderList = ref([])
const loading = ref(true)
const showSearch = ref(true)
const total = ref(0)

const queryParams = ref({
  pageNum: 1,
  pageSize: 10,
  orderNo: undefined,
  customerName: undefined,
  refundStatus: '1,2'
})

function getList() {
  loading.value = true
  listSalesOrder(queryParams.value).then(response => {
    orderList.value = response.rows
    total.value = response.total
    loading.value = false
  })
}

function handleQuery() {
  queryParams.value.pageNum = 1
  getList()
}

function resetQuery() {
  queryParams.value.refundStatus = '1,2'
  proxy.resetForm('queryRef')
  handleQuery()
}

// 退单审核：refundStatus='1' 一审（企业审确认）；'2' 打开财务终审对话框（与订单管理页逻辑一致）
const refundAuditOpen = ref(false)
const refundAuditForm = ref({ refundId: null, orderNo: '', applyBy: '', receivedAmount: 0, consumedAmount: 0, calcAmount: 0, refundAmount: 0, refundReason: '', finalAmount: 0, items: [] })

function handleRefundAudit(row) {
  getSalesOrder(row.orderId).then(res => {
    const order = res.data
    const refund = order.refund
    if (!refund) return proxy.$modal.msgWarning('退单记录不存在')
    if (row.refundStatus === '1') {
      // 企业审核：一审确认
      proxy.$modal.confirm(`确认企业审核通过该退单申请？\n订单号：${order.orderNo}\n申请退款金额：¥${Number(refund.refundAmount || 0).toFixed(2)}\n\n通过后进入财务审核（终审）。`).then(() => {
        return refundEnterpriseAudit(refund.refundId)
      }).then(() => {
        proxy.$modal.msgSuccess("企业审核已通过，等待财务审核")
        getList()
      }).catch(() => {})
    } else if (row.refundStatus === '2') {
      // 财务审核：打开终审对话框（换算明细+可微调最终金额）
      refundAuditForm.value = {
        refundId: refund.refundId,
        orderNo: order.orderNo,
        applyBy: refund.applyBy,
        receivedAmount: Number(refund.receivedAmount || 0),
        consumedAmount: Number(refund.consumedAmount || 0),
        calcAmount: Number(refund.calcAmount || 0),
        refundAmount: Number(refund.refundAmount || 0),
        refundReason: refund.refundReason,
        finalAmount: Number(refund.refundAmount || 0),
        items: refund.items || []
      }
      refundAuditOpen.value = true
    }
  })
}

function submitRefundFinanceAudit() {
  const form = refundAuditForm.value
  if (!form.finalAmount || form.finalAmount <= 0) {
    return proxy.$modal.msgWarning('最终退款金额必须大于0')
  }
  if (form.finalAmount > form.refundAmount + 0.001) {
    return proxy.$modal.msgWarning('最终退款金额不能超过申请退款金额')
  }
  proxy.$modal.confirm(`确认退款生效？\n最终退款金额：¥${Number(form.finalAmount).toFixed(2)}\n全部退完=订单终结、套餐作废不可恢复；部分退=核减后继续使用。`).then(() => {
    return refundFinanceAudit(form.refundId, form.finalAmount)
  }).then(() => {
    proxy.$modal.msgSuccess("退款已生效（全部退完订单终结，部分退核减后继续可用）")
    refundAuditOpen.value = false
    getList()
  }).catch(() => {})
}

getList()
</script>
