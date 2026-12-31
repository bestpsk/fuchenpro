<template>
  <div class="app-container">
    <el-form :model="queryParams" ref="queryRef" :inline="true" v-show="showSearch" label-width="68px">
      <el-form-item label="订单编号" prop="orderNo">
        <el-input v-model="queryParams.orderNo" placeholder="请输入订单编号" clearable style="width: 160px" @keyup.enter="handleQuery" />
      </el-form-item>
      <el-form-item label="客户姓名" prop="customerName">
        <el-input v-model="queryParams.customerName" placeholder="请输入客户姓名" clearable style="width: 120px" @keyup.enter="handleQuery" />
      </el-form-item>
      <el-form-item label="企业" prop="enterpriseId">
        <el-select v-model="queryParams.enterpriseId" placeholder="请选择企业" filterable clearable style="width: 160px" @change="handleEnterpriseChange">
          <el-option v-for="item in enterpriseOptions" :key="item.enterpriseId" :label="item.enterpriseName" :value="item.enterpriseId" />
        </el-select>
      </el-form-item>
      <el-form-item label="门店" prop="storeId">
        <el-select v-model="queryParams.storeId" placeholder="请选择门店" filterable clearable style="width: 140px">
          <el-option v-for="item in storeOptions" :key="item.storeId" :label="item.storeName" :value="item.storeId" />
        </el-select>
      </el-form-item>
      <el-form-item label="订单状态" prop="orderStatus">
        <el-select v-model="queryParams.orderStatus" placeholder="订单状态" clearable style="width: 100px">
          <el-option label="待确认" value="0" />
          <el-option label="企业已审" value="1" />
          <el-option label="财务已审" value="2" />
          <el-option label="已取消" value="4" />
          <el-option label="已退款" value="5" />
        </el-select>
      </el-form-item>
      <el-form-item label="来源类型" prop="sourceType">
        <el-select v-model="queryParams.sourceType" placeholder="来源类型" clearable style="width: 100px">
          <el-option label="开单" value="0" />
          <el-option label="操作" value="1" />
          <el-option label="还款" value="2" />
          <el-option label="手动" value="3" />
        </el-select>
      </el-form-item>
      <el-form-item label="创建时间" prop="dateRange">
        <el-date-picker v-model="dateRange" type="daterange" range-separator="-" start-placeholder="开始日期" end-placeholder="结束日期" value-format="YYYY-MM-DD" style="width: 200px" />
      </el-form-item>
      <el-form-item>
        <el-button type="primary" icon="Search" @click="handleQuery">搜索</el-button>
        <el-button icon="Refresh" @click="resetQuery">重置</el-button>
      </el-form-item>
    </el-form>

    <el-row :gutter="10" class="mb8">
      <el-col :span="1.5">
        <el-button type="warning" plain icon="Download" @click="handleExport" v-hasPermi="['business:order:export']">导出</el-button>
      </el-col>
      <right-toolbar v-model:showSearch="showSearch" :columns="columns" storageKey="business-order-columns" @queryTable="getList"></right-toolbar>
    </el-row>

    <el-table v-loading="loading" :data="orderList">
      <el-table-column label="订单编号" align="center" prop="orderNo" min-width="150" v-if="columns[0].visible" />
      <el-table-column label="类别" align="center" min-width="80" v-if="columns[1].visible">
        <template #default="scope">
          <el-tag :type="getSourceTypeTagType(scope.row.sourceType)" size="small">{{ getSourceTypeLabel(scope.row.sourceType) }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column label="关联方案" align="center" min-width="140" show-overflow-tooltip v-if="columns[21].visible">
        <template #default="scope">
          <span v-if="scope.row.planNo" style="color: #409eff">{{ scope.row.planNo }}{{ scope.row.planName ? ' ' + scope.row.planName : '' }}</span>
          <span v-else style="color: #909399">-</span>
        </template>
      </el-table-column>
      <el-table-column label="企业名称" align="center" prop="enterpriseName" :show-overflow-tooltip="true" min-width="120" v-if="columns[2].visible" />
      <el-table-column label="门店名称" align="center" prop="storeName" min-width="100" :show-overflow-tooltip="true" v-if="columns[3].visible" />
      <el-table-column label="客户姓名" align="center" prop="customerName" min-width="100" v-if="columns[4].visible" />
      <el-table-column label="门店成交人" align="center" prop="storeDealer" min-width="100" v-if="columns[5].visible" />
      <el-table-column label="套餐名称" align="center" prop="packageName" min-width="120" :show-overflow-tooltip="true" v-if="columns[6].visible" />
      <el-table-column label="成交金额" align="right" prop="dealAmount" min-width="100" v-if="columns[7].visible">
        <template #default="scope">
          <span v-if="Number(scope.row.dealAmount || 0) > 0" style="color: #409eff; font-weight: 500">{{ Number(scope.row.dealAmount).toFixed(2) }}</span>
          <span v-else style="color: #909399">-</span>
        </template>
      </el-table-column>
      <el-table-column label="实付金额" align="right" prop="paidAmount" min-width="100" v-if="columns[8].visible">
        <template #default="scope">
          <span v-if="Number(scope.row.paidAmount || 0) > 0" style="color: #67c23a; font-weight: 500">{{ Number(scope.row.paidAmount).toFixed(2) }}</span>
          <span v-else style="color: #909399">-</span>
        </template>
      </el-table-column>
      <el-table-column label="现金" align="right" min-width="90" v-if="columns[9].visible">
        <template #default="scope">
          <span v-if="getOrderMethodAmount(scope.row, 'cash') > 0">{{ getOrderMethodAmount(scope.row, 'cash').toFixed(2) }}</span>
          <span v-else style="color: #909399">-</span>
        </template>
      </el-table-column>
      <el-table-column label="耗卡" align="right" min-width="170" v-if="columns[10].visible">
        <template #default="scope">
          <span v-if="getOrderCardSlots(scope.row).length > 0" style="color: #67c23a">{{ getOrderCardSlots(scope.row).join(' / ') }}</span>
          <span v-else style="color: #909399">-</span>
        </template>
      </el-table-column>
      <el-table-column label="赠送" align="right" min-width="90" v-if="columns[11].visible">
        <template #default="scope">
          <span v-if="getOrderMethodAmount(scope.row, 'gift') > 0" style="color: #e6a23c">{{ getOrderMethodAmount(scope.row, 'gift').toFixed(2) }}</span>
          <span v-else style="color: #909399">-</span>
        </template>
      </el-table-column>
      <el-table-column label="欠款金额" align="right" prop="owedAmount" min-width="100" v-if="columns[12].visible">
        <template #default="scope">
          <span v-if="Number(scope.row.owedAmount || 0) > 0" style="color: #f56c6c; font-weight: 500">{{ Number(scope.row.owedAmount).toFixed(2) }}</span>
          <span v-else style="color: #909399">-</span>
        </template>
      </el-table-column>
      <el-table-column label="订单状态" align="center" min-width="110" v-if="columns[13].visible">
        <template #default="scope">
          <el-tag v-if="scope.row.refundStatus === '1'" type="warning" size="small">退单申请中</el-tag>
          <el-tag v-else-if="scope.row.refundStatus === '2'" type="warning" size="small">退单审核中</el-tag>
          <el-tag v-else-if="scope.row.refundStatus === '4'" type="warning" size="small">部分退款 ¥{{ Number(scope.row.refundAmount || 0).toFixed(2) }}</el-tag>
          <el-tag v-else-if="scope.row.orderStatus === '5'" type="info" size="small">已退款 ¥{{ Number(scope.row.refundAmount || 0).toFixed(2) }}</el-tag>
          <el-tag v-else :type="getOrderStatusTagType(scope.row.orderStatus)" size="small">{{ scope.row.sourceType === '1' && scope.row.orderStatus === '0' ? '待审核' : getOrderStatusName(scope.row.orderStatus) }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column label="企业审核" align="center" min-width="100" v-if="columns[14].visible">
        <template #default="scope">
          <el-switch v-model="scope.row.enterpriseAuditStatus" active-value="1" inactive-value="0" :disabled="scope.row.financeAuditStatus === '1' || isRefundLocked(scope.row) || getAuditLoading(scope.row, 'e') || getAuditLoading(scope.row, 'f')" :loading="getAuditLoading(scope.row, 'e')" @change="handleEnterpriseAudit(scope.row)" v-hasPermi="['business:order:enterpriseAudit']" />
        </template>
      </el-table-column>
      <el-table-column label="财务审核" align="center" min-width="100" v-if="columns[15].visible">
        <template #default="scope">
          <el-switch v-model="scope.row.financeAuditStatus" active-value="1" inactive-value="0" :disabled="scope.row.enterpriseAuditStatus !== '1' || isRefundLocked(scope.row) || getAuditLoading(scope.row, 'e') || getAuditLoading(scope.row, 'f')" :loading="getAuditLoading(scope.row, 'f')" @change="handleFinanceAudit(scope.row)" v-hasPermi="['business:order:financeAudit']" />
        </template>
      </el-table-column>
      <el-table-column label="所属部门" align="center" prop="deptName" min-width="100" show-overflow-tooltip v-if="columns[16].visible" />
      <el-table-column label="销售人" align="center" prop="salespersonNames" min-width="100" show-overflow-tooltip v-if="columns[17].visible" />
      <el-table-column label="管理人" align="center" prop="managerNames" min-width="100" show-overflow-tooltip v-if="columns[18].visible" />
      <el-table-column label="开单员工" align="center" prop="creatorUserName" min-width="90" v-if="columns[19].visible" />
      <el-table-column label="创建时间" align="center" prop="createTime" min-width="160" v-if="columns[20].visible">
        <template #default="scope"><span>{{ parseTime(scope.row.createTime) }}</span></template>
      </el-table-column>
      <el-table-column label="操作" align="center" width="200" fixed="right" class-name="small-padding fixed-width">
        <template #default="scope">
          <el-button link type="primary" icon="View" @click="handleView(scope.row)" v-hasPermi="['business:order:query']">详情</el-button>
          <el-button link type="primary" icon="Edit" @click="handleEdit(scope.row)" v-if="scope.row.sourceType === '0' && scope.row.enterpriseAuditStatus === '0' && scope.row.financeAuditStatus === '0' && scope.row.orderStatus !== '4' && scope.row.prepStatus !== '1' && !isRefundLocked(scope.row)" v-hasPermi="['business:sales:edit']">编辑</el-button>
          <el-button link type="danger" icon="Close" @click="handleCancel(scope.row)" v-if="scope.row.orderStatus !== '4' && scope.row.orderStatus !== '5' && !isRefundLocked(scope.row) && scope.row.enterpriseAuditStatus === '0' && scope.row.financeAuditStatus === '0' && (scope.row.sourceType !== '0' || (!scope.row.hasTrace && scope.row.prepStatus !== '1'))" v-hasPermi="['business:order:cancel']">取消</el-button>
          <el-button link type="warning" icon="RefreshLeft" :loading="refundCalcLoading" @click="handleRefundApply(scope.row)" v-if="scope.row.sourceType === '0' && scope.row.orderStatus !== '4' && scope.row.orderStatus !== '5' && scope.row.refundStatus !== '1' && scope.row.refundStatus !== '2' && scope.row.enterpriseAuditStatus === '1' && scope.row.financeAuditStatus === '1'" v-hasPermi="['business:order:refund']">退单</el-button>
          <span v-else-if="scope.row.sourceType === '0' && scope.row.orderStatus !== '4' && scope.row.orderStatus !== '5' && scope.row.refundStatus !== '1' && scope.row.refundStatus !== '2' && scope.row.enterpriseAuditStatus === '1' && scope.row.financeAuditStatus !== '1'" title="订单未生效（企业已审、财务未审），不可退单：请先完成财务审核，或关闭企业审核后取消订单" v-hasPermi="['business:order:refund']" style="margin-left: 12px; color: #909399; cursor: not-allowed; font-size: 12px">退单</span>
          <el-button link type="warning" icon="RefreshLeft" @click="handleRefundCancel(scope.row)" v-if="scope.row.refundStatus === '1' || scope.row.refundStatus === '2'" v-hasPermi="['business:order:refund']">撤回退单</el-button>
          <el-button link type="success" icon="Checked" @click="handleRefundAudit(scope.row)" v-if="scope.row.refundStatus === '1' || scope.row.refundStatus === '2'" v-hasPermi="['business:order:refundAudit']">退单审核</el-button>
          <el-button link type="primary" icon="DocumentAdd" @click="handleReorder(scope.row)" v-if="scope.row.orderStatus === '5' && scope.row.sourceType === '0'" v-hasPermi="['business:sales:add']">重新开单</el-button>
        </template>
      </el-table-column>
    </el-table>

    <pagination v-show="total > 0" :total="total" v-model:page="queryParams.pageNum" v-model:limit="queryParams.pageSize" @pagination="getList" />

    <el-dialog title="订单详情" v-model="viewOpen" width="700px" append-to-body>
      <el-descriptions :column="2" border>
        <el-descriptions-item label="订单编号">{{ viewForm.orderNo }}</el-descriptions-item>
        <el-descriptions-item label="类别">
          <el-tag :type="getSourceTypeTagType(viewForm.sourceType)" size="small">{{ getSourceTypeLabel(viewForm.sourceType) }}</el-tag>
        </el-descriptions-item>
        <el-descriptions-item label="客户姓名">{{ viewForm.customerName }}</el-descriptions-item>
        <el-descriptions-item label="企业名称">{{ viewForm.enterpriseName }}</el-descriptions-item>
        <el-descriptions-item label="门店名称">{{ viewForm.storeName }}</el-descriptions-item>
        <el-descriptions-item label="门店成交人">{{ viewForm.storeDealer || '-' }}</el-descriptions-item>
        <el-descriptions-item label="所属部门">{{ viewForm.deptName || '-' }}</el-descriptions-item>
        <el-descriptions-item label="销售人">{{ viewForm.salespersonNames || '-' }}</el-descriptions-item>
        <el-descriptions-item label="管理人">{{ viewForm.managerNames || '-' }}</el-descriptions-item>
        <el-descriptions-item label="套餐名称" :span="2">{{ viewForm.packageName || '-' }}</el-descriptions-item>
        <el-descriptions-item label="关联方案" :span="2" v-if="viewForm.planNo || viewForm.planName">{{ viewForm.planNo || '' }} {{ viewForm.planName || '' }}</el-descriptions-item>
        <el-descriptions-item label="成交金额">{{ Number(viewForm.dealAmount || 0) > 0 ? Number(viewForm.dealAmount).toFixed(2) + ' 元' : '-' }}</el-descriptions-item>
        <el-descriptions-item label="实付金额">{{ Number(viewForm.paidAmount || 0) > 0 ? Number(viewForm.paidAmount).toFixed(2) + ' 元' : '-' }}</el-descriptions-item>
        <el-descriptions-item label="欠款金额">{{ Number(viewForm.owedAmount || 0) > 0 ? Number(viewForm.owedAmount).toFixed(2) + ' 元' : '-' }}</el-descriptions-item>
        <el-descriptions-item label="订单状态">
          <el-tag v-if="viewForm.refundStatus === '1'" type="warning" size="small">退单申请中</el-tag>
          <el-tag v-else-if="viewForm.refundStatus === '2'" type="warning" size="small">退单审核中</el-tag>
          <el-tag v-else-if="viewForm.refundStatus === '4'" type="warning" size="small">部分退款 ¥{{ Number(viewForm.refundAmount || 0).toFixed(2) }}</el-tag>
          <el-tag v-else-if="viewForm.orderStatus === '5'" type="info" size="small">已退款 ¥{{ Number(viewForm.refundAmount || 0).toFixed(2) }}</el-tag>
          <el-tag v-else :type="getOrderStatusTagType(viewForm.orderStatus)" size="small">{{ getOrderStatusName(viewForm.orderStatus) }}</el-tag>
        </el-descriptions-item>
        <el-descriptions-item label="企业审核">
          <el-tag :type="viewForm.enterpriseAuditStatus === '1' ? 'success' : 'warning'" size="small">{{ viewForm.enterpriseAuditStatus === '1' ? '已审核' : '未审核' }}</el-tag>
        </el-descriptions-item>
        <el-descriptions-item label="财务审核">
          <el-tag :type="viewForm.financeAuditStatus === '1' ? 'success' : 'warning'" size="small">{{ viewForm.financeAuditStatus === '1' ? '已审核' : '未审核' }}</el-tag>
        </el-descriptions-item>
        <el-descriptions-item label="开单员工">{{ viewForm.creatorUserName }}</el-descriptions-item>
        <el-descriptions-item label="创建时间">{{ parseTime(viewForm.createTime) }}</el-descriptions-item>
        <el-descriptions-item label="顾客反馈" :span="2">{{ viewForm.customerFeedback || '-' }}</el-descriptions-item>
        <el-descriptions-item label="备注" :span="2">{{ viewForm.remark || '-' }}</el-descriptions-item>
      </el-descriptions>
      <div style="margin-top: 16px" v-if="viewForm.items && viewForm.items.length > 0">
        <h4 style="margin-bottom: 12px">订单明细</h4>
        <el-table :data="viewForm.items" border size="small">
          <el-table-column label="品项名称" min-width="150">
            <template #default="scope">
              <span>{{ scope.row.productName }}</span>
              <el-tag v-if="scope.row.serviceType === '2'" type="warning" size="small" style="margin-left: 4px">驻店操作</el-tag>
              <el-tag v-else-if="scope.row.cardItemId" type="success" size="small" style="margin-left: 4px">门店操作</el-tag>
            </template>
          </el-table-column>
          <el-table-column label="次数" prop="quantity" min-width="70" align="center" />
          <el-table-column label="成交金额" prop="dealAmount" min-width="100" align="right">
            <template #default="scope">{{ Number(scope.row.dealAmount || 0).toFixed(2) }}</template>
          </el-table-column>
          <el-table-column label="付款明细" min-width="180">
            <template #default="scope">
              <div v-if="scope.row.paymentDetails">
                <div v-for="(d, idx) in parsePaymentDetails(scope.row.paymentDetails)" :key="idx" style="font-size: 12px">
                  {{ getPaymentDetailLabel(d) }}: ¥{{ Number(d.amount).toFixed(2) }}
                </div>
              </div>
              <div v-else>
                <el-tag v-if="getItemPaymentMethod(scope.row)" :type="getItemPaymentTagType(scope.row)" size="small">{{ getItemPaymentMethod(scope.row) }}</el-tag>
                <span style="margin-left: 4px">¥{{ Number(scope.row.paidAmount || 0).toFixed(2) }}</span>
              </div>
            </template>
          </el-table-column>
          <el-table-column label="欠款金额" prop="owedAmount" min-width="100" align="right">
            <template #default="scope">
              <span :style="{ color: Number(scope.row.owedAmount || 0) > 0 ? '#f56c6c' : '#909399' }">{{ Number(scope.row.owedAmount || 0).toFixed(2) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="备注" prop="remark" :show-overflow-tooltip="true" />
        </el-table>
      </div>
      <div style="margin-top: 16px" v-if="viewForm.refund">
        <h4 style="margin-bottom: 12px">退单信息</h4>
        <el-descriptions :column="2" border size="small">
          <el-descriptions-item label="退单状态">
            <el-tag :type="getRefundStatusTagType(viewForm.refundStatus)" size="small">{{ getRefundStatusName(viewForm.refundStatus) }}</el-tag>
          </el-descriptions-item>
          <el-descriptions-item label="退款金额">¥{{ Number(viewForm.refund.refundAmount || 0).toFixed(2) }}</el-descriptions-item>
          <el-descriptions-item label="已收金额">¥{{ Number(viewForm.refund.receivedAmount || 0).toFixed(2) }}</el-descriptions-item>
          <el-descriptions-item label="已消耗价值">¥{{ Number(viewForm.refund.consumedAmount || 0).toFixed(2) }}</el-descriptions-item>
          <el-descriptions-item label="默认换算退款额">¥{{ Number(viewForm.refund.calcAmount || 0).toFixed(2) }}</el-descriptions-item>
          <el-descriptions-item label="申请人">{{ viewForm.refund.applyBy || '-' }}</el-descriptions-item>
          <el-descriptions-item label="申请时间">{{ parseTime(viewForm.refund.applyTime) || '-' }}</el-descriptions-item>
          <el-descriptions-item label="退单原因" :span="2">{{ viewForm.refund.refundReason || '-' }}</el-descriptions-item>
          <el-descriptions-item label="企业审核">{{ viewForm.refund.enterpriseAuditBy ? viewForm.refund.enterpriseAuditBy + ' / ' + parseTime(viewForm.refund.enterpriseAuditTime) : '未审核' }}</el-descriptions-item>
          <el-descriptions-item label="财务审核">{{ viewForm.refund.financeAuditBy ? viewForm.refund.financeAuditBy + ' / ' + parseTime(viewForm.refund.financeAuditTime) : '未审核' }}</el-descriptions-item>
        </el-descriptions>
        <el-table v-if="viewForm.refund.items && viewForm.refund.items.length > 0" :data="viewForm.refund.items" border size="small" style="margin-top: 8px">
          <el-table-column label="品项名称" prop="productName" />
          <el-table-column label="单价" prop="unitPrice" min-width="80" align="right">
            <template #default="scope">{{ Number(scope.row.unitPrice || 0).toFixed(2) }}</template>
          </el-table-column>
          <el-table-column label="购买次数" prop="quantity" min-width="80" align="center" />
          <el-table-column label="已消耗次数" prop="usedQuantity" min-width="90" align="center" />
          <el-table-column label="消耗价值" prop="consumedAmount" min-width="90" align="right">
            <template #default="scope">¥{{ Number(scope.row.consumedAmount || 0).toFixed(2) }}</template>
          </el-table-column>
          <el-table-column label="本次退数量" prop="refundQuantity" min-width="90" align="center" />
          <el-table-column label="本次退金额" prop="refundAmount" min-width="95" align="right">
            <template #default="scope">¥{{ Number(scope.row.refundAmount || 0).toFixed(2) }}</template>
          </el-table-column>
        </el-table>
      </div>
      <template #footer>
        <el-button @click="viewOpen = false">关 闭</el-button>
      </template>
    </el-dialog>

    <el-dialog :title="editDialogTitle" v-model="editOpen" width="1500px" append-to-body>
      <!-- 开单订单编辑（品项表格；操作/还款订单不可修改，取消后重新开单） -->
      <div>
      <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 8px">
        <span class="stat-label">套餐名称</span>
        <el-input v-model="editForm.packageName" placeholder="请输入套餐名称" clearable style="width: 220px" />
        <span class="stat-label">开单时间</span>
        <el-date-picker v-model="editForm.orderTime" type="datetime" placeholder="选择开单时间" value-format="YYYY-MM-DD HH:mm:ss" style="width: 200px" :disabled="!editAllowTimeModify" />
        <span class="stat-label">所属部门</span>
        <el-select v-model="editDeptId" filterable clearable placeholder="搜索选择部门" style="width: 160px" @change="handleEditDeptChange">
          <el-option v-for="d in editDeptOptions" :key="d.deptId" :label="d.deptName" :value="d.deptId" />
        </el-select>
        <span class="stat-label">销售人</span>
        <el-select v-model="editSalespersonIds" multiple filterable placeholder="搜索选择销售人" clearable style="width: 180px">
          <el-option v-for="u in editUserOptions" :key="u.userId" :label="u.nick_name || u.nickName || u.userName || '未设置姓名'" :value="u.userId" />
        </el-select>
        <span class="stat-label">管理人</span>
        <el-select v-model="editManagerIds" multiple filterable placeholder="搜索选择管理人" clearable style="width: 180px">
          <el-option v-for="u in editUserOptions" :key="u.userId" :label="u.nick_name || u.nickName || u.userName || '未设置姓名'" :value="u.userId" />
        </el-select>
        <span class="stat-label">门店成交人</span>
        <el-input v-model="editForm.storeDealer" placeholder="请输入门店成交人" clearable style="width: 160px" />
        <el-button type="primary" plain icon="Plus" @click="addEditItemRow" style="margin-left: auto">添加品项</el-button>
      </div>
      <el-table :data="editItems" border style="width: 100%">
        <el-table-column label="品项" min-width="150">
          <template #default="scope">
            <el-select v-model="scope.row.cardItemId" filterable remote :remote-method="handleSearchCardItem" :loading="cardItemSearchLoading" placeholder="搜索卡项" clearable style="width: 100%" @focus="handleCardItemFocus" @change="(val) => onCardItemSelect(scope.$index, val)">
              <el-option v-for="item in cardItemOptions" :key="item.cardItemId" :label="item.cardItemName" :value="item.cardItemId">
                <span>{{ item.cardItemName }}</span>
                <span style="float: right; color: #8492a6; font-size: 12px">{{ item.defaultQuantity }}次 ¥{{ item.suggestedPrice }}</span>
              </el-option>
            </el-select>
          </template>
        </el-table-column>
        <el-table-column label="次数" min-width="90">
          <template #default="scope">
            <el-input-number v-model="scope.row.quantity" :min="1" :disabled="!editQuantityEditable" controls-position="right" style="width: 100%" @change="onQuantityChange(scope.$index)" />
          </template>
        </el-table-column>
        <el-table-column label="单次价" min-width="90" align="center">
          <template #default="scope">
            <span style="font-size: 14px">{{ Number(scope.row.unitPrice || 0).toFixed(2) }}</span>
          </template>
        </el-table-column>
        <el-table-column label="成交金额" min-width="110">
          <template #default="scope">
            <el-input-number v-model="scope.row.dealAmount" :min="0" :precision="2" controls-position="right" style="width: 100%" :disabled="!editDealAmountEditable" @change="onDealAmountChange(scope.$index)" />
          </template>
        </el-table-column>
        <el-table-column label="付款方式" min-width="260">
          <template #default="scope">
            <div class="payment-details-cell">
              <div v-for="(detail, dIdx) in scope.row.paymentDetails" :key="dIdx" class="payment-detail-row">
                <el-tag :type="getPaymentMethodTagType(detail.method)" effect="light" style="margin-right: 4px; width: 54px; text-align: center">{{ getPaymentDetailLabel(detail) }}</el-tag>
                <el-input-number v-model="detail.amount" :min="0" :precision="2" :controls="false" placeholder="金额" style="width: 130px" @change="onPaymentDetailChange(scope.$index)" />
                <el-button link type="danger" icon="Delete" @click="scope.row.paymentDetails.splice(dIdx, 1); onPaymentDetailChange(scope.$index)" v-if="scope.row.paymentDetails.length > 1" />
                <el-dropdown v-if="dIdx === scope.row.paymentDetails.length - 1 && getAvailableMethods(scope.row).length > 0" trigger="click" @command="(m) => addPaymentMethod(scope.$index, m)">
                  <el-button link type="primary" icon="Plus">添加</el-button>
                  <template #dropdown>
                    <el-dropdown-menu>
                      <el-dropdown-item v-for="m in getAvailableMethods(scope.row)" :key="m.value" :command="m.value">{{ m.label }}</el-dropdown-item>
                    </el-dropdown-menu>
                  </template>
                </el-dropdown>
              </div>
            </div>
          </template>
        </el-table-column>
        <el-table-column label="实付" min-width="90" align="right">
          <template #default="scope">
            <span style="color: #67c23a; font-weight: 500; font-size: 14px">{{ getDetailPaidAmount(scope.row).toFixed(2) }}</span>
          </template>
        </el-table-column>
        <el-table-column label="欠款" min-width="90" align="right" v-if="editAllowOwed">
          <template #default="scope">
            <span :style="{color: getDetailOwedAmount(scope.row) > 0 ? '#f56c6c' : '#909399', fontWeight: getDetailOwedAmount(scope.row) > 0 ? 600 : 400, fontSize: '14px'}">{{ getDetailOwedAmount(scope.row).toFixed(2) }}</span>
          </template>
        </el-table-column>
        <el-table-column label="操作" width="65" align="center">
          <template #default="scope">
            <el-button link type="danger" icon="Delete" @click="editItems.splice(scope.$index, 1)" />
          </template>
        </el-table-column>
      </el-table>
      <div style="margin-top: 12px; background: var(--el-fill-color-lighter); padding: 12px; border-radius: 4px">
        <div style="margin-bottom: 6px; font-size:13px">顾客反馈</div>
        <el-input v-model="editForm.customerFeedback" type="textarea" :rows="2" placeholder="请输入顾客反馈（选填）" size="small" />
        <div style="margin: 10px 0 6px; font-size:13px">备注</div>
        <el-input v-model="editForm.remark" type="textarea" :rows="2" placeholder="请输入备注（选填）" size="small" />
      </div>
      </div>
      <template #footer>
        <el-button @click="editOpen = false">取 消</el-button>
        <el-button type="primary" :loading="editSubmitting" @click="submitEdit">提交修改</el-button>
      </template>
    </el-dialog>

    <!-- 退单申请对话框 -->
    <el-dialog title="退单申请" v-model="refundApplyOpen" width="960px" append-to-body>
      <el-alert type="warning" :closable="false" style="margin-bottom: 12px"
        title="勾选要退的品项并填写退数量（可只退部分品项/部分数量）。退单审核通过后：全部退完=订单终结、套餐作废；部分退=核减对应次数与金额后继续使用。已核销/已退部分不可退。" />
      <div v-loading="refundCalcLoading">
        <!-- 开单订单：品项勾选+退数量（铁律3：退单关联 order_item 明细行） -->
        <template v-if="refundCalc.sourceType === '0' && refundCalc.items && refundCalc.items.length > 0">
          <div class="refund-section-title">退单品项（勾选并填写退数量，可退数量=购买−已核销−已退）</div>
          <el-table :data="refundCalc.items" border size="small" @selection-change="handleRefundItemSelect">
            <el-table-column type="selection" width="45" :selectable="row => row.refundableQuantity > 0" />
            <el-table-column label="品项名称" prop="productName" />
            <el-table-column label="单价" min-width="80" align="right">
              <template #default="scope">¥{{ Number(scope.row.unitPrice || 0).toFixed(2) }}</template>
            </el-table-column>
            <el-table-column label="购买次数" prop="quantity" min-width="80" align="center" />
            <el-table-column label="已核销" prop="usedQuantity" min-width="80" align="center" />
            <el-table-column label="已退" prop="refundedQuantity" min-width="70" align="center" />
            <el-table-column label="可退数量" prop="refundableQuantity" min-width="85" align="center">
              <template #default="scope"><span style="color: #67c23a; font-weight: 600">{{ scope.row.refundableQuantity }}</span></template>
            </el-table-column>
            <el-table-column label="本次退数量" min-width="140" align="center">
              <template #default="scope">
                <el-input-number v-model="scope.row.refundQuantity" :min="0" :max="scope.row.refundableQuantity" :precision="0" controls-position="right" size="small" style="width: 110px" :disabled="!isRefundItemSelected(scope.row)" />
              </template>
            </el-table-column>
            <el-table-column label="本次退金额" min-width="95" align="right">
              <template #default="scope">¥{{ (isRefundItemSelected(scope.row) ? (scope.row.refundQuantity || 0) * scope.row.unitPrice : 0).toFixed(2) }}</template>
            </el-table-column>
          </el-table>
          <el-descriptions :column="2" border size="small" style="margin-top: 8px">
            <el-descriptions-item label="已收金额"><span class="refund-amount received">¥{{ Number(refundCalc.receivedAmount || 0).toFixed(2) }}</span></el-descriptions-item>
            <el-descriptions-item label="已核销价值合计"><span class="refund-amount consumed">¥{{ Number(refundCalc.consumedAmount || 0).toFixed(2) }}</span></el-descriptions-item>
            <el-descriptions-item label="本次退款金额"><span class="refund-amount calc">¥{{ refundSelectedAmount.toFixed(2) }}</span></el-descriptions-item>
            <el-descriptions-item label="可退上限（已收−已核销−已退）"><span class="refund-amount consumed">¥{{ Number(refundCalc.refundableAmount || 0).toFixed(2) }}</span></el-descriptions-item>
          </el-descriptions>
        </template>
        <!-- 还款/操作订单：仅金额 -->
        <el-descriptions v-else :column="2" border size="small">
          <el-descriptions-item label="已收金额"><span class="refund-amount received">¥{{ Number(refundCalc.receivedAmount || 0).toFixed(2) }}</span></el-descriptions-item>
          <el-descriptions-item label="已消耗价值"><span class="refund-amount consumed">¥{{ Number(refundCalc.consumedAmount || 0).toFixed(2) }}</span></el-descriptions-item>
        </el-descriptions>
        <el-form label-width="120px" style="margin-top: 12px">
          <el-form-item v-if="refundCalc.sourceType !== '0'" label="实际退款金额" required>
            <el-input-number v-model="refundApplyForm.refundAmount" :min="0.01" :max="Number(refundCalc.receivedAmount || 0)" :precision="2" controls-position="right" style="width: 220px" />
            <span style="margin-left: 8px; color: #909399; font-size: 12px">默认=换算退款额 ¥{{ Number(refundCalc.calcAmount || 0).toFixed(2) }}，上限=已收金额，可微调</span>
          </el-form-item>
          <el-form-item label="退单原因" required>
            <el-input v-model="refundApplyForm.refundReason" type="textarea" :rows="3" maxlength="500" show-word-limit placeholder="请输入退单原因（必填）" />
          </el-form-item>
        </el-form>
      </div>
      <template #footer>
        <el-button @click="refundApplyOpen = false">取 消</el-button>
        <el-button type="primary" :disabled="refundCalcLoading" @click="submitRefundApply">提交退单申请</el-button>
      </template>
    </el-dialog>

    <!-- 退单财务终审对话框 -->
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

<script setup name="Order">
import { listSalesOrder, getSalesOrder, updateSalesOrder, enterpriseAudit, financeAudit, cancelOrder, reorder, calcRefund, applyRefund, refundEnterpriseAudit, refundFinanceAudit, cancelRefund } from "@/api/business/salesOrder"
import { searchEnterprise } from "@/api/business/enterprise"
import { searchStore } from "@/api/business/store"
import { searchCardItem } from "@/api/business/cardItem"
import { getConfigKey } from '@/api/system/config'
import { listUser, deptTreeSelect } from '@/api/system/user'

const { proxy } = getCurrentInstance()
const { biz_payment_method } = useDict("biz_payment_method")

function getOrderStatusName(status) {
  const map = { '0': '待确认', '1': '企业已审', '2': '财务已审', '4': '已取消', '5': '已退款' }
  return map[status] || '未知'
}

function getOrderStatusTagType(status) {
  const map = { '0': 'warning', '1': '', '2': 'success', '4': 'info', '5': 'danger' }
  return map[status] || 'info'
}

function getRefundStatusName(status) {
  const map = { '0': '无', '1': '申请中', '2': '企业已审', '3': '已生效', '4': '部分退款' }
  return map[status] || '无'
}

function getRefundStatusTagType(status) {
  const map = { '0': 'info', '1': 'warning', '2': 'primary', '3': 'success', '4': 'warning' }
  return map[status] || 'info'
}

function getSourceTypeLabel(type) {
  const map = { '0': '开单', '1': '操作', '2': '还款', '3': '手动' }
  return map[type] || '未知'
}

function getSourceTypeTagType(type) {
  const map = { '0': '', '1': 'success', '2': 'warning', '3': 'info' }
  return map[type] || 'info'
}

function getItemPaymentMethod(item) {
  const method = item.paymentMethod || item.payment_method
  if (!method) return ''
  const map = { cash: '现金', card: '耗卡', gift: '赠送' }
  return map[method] || ''
}

function getPaymentMethodName(method) {
  const map = { cash: '现金', card: '耗卡', gift: '赠送' }
  return map[method] || method
}

function parsePaymentDetails(details) {
  if (!details) return []
  try {
    const arr = typeof details === 'string' ? JSON.parse(details) : details
    return Array.isArray(arr) ? normalizeDetailSlots(arr.map(d => ({ ...d }))) : []
  } catch {
    return []
  }
}

// 耗卡固定槽位归一化：无槽位旧数据按出现顺序补1-3，保证列表展示与导出列对位一致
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

// 付款明细行标签：耗卡按固定槽位显示耗卡1/耗卡2/耗卡3，与导出列一一对应
function getPaymentDetailLabel(detail) {
  if (detail.method === 'card') return '耗卡' + (detail.slot || '')
  return getPaymentMethodName(detail.method)
}

// 订单耗卡槽位明细：跨品项按槽位合计，集中展示耗卡1/耗卡2/耗卡3（空槽位不显示）
function getOrderCardSlots(row) {
  const totals = {}
  const items = row.items || []
  items.forEach(it => {
    const details = parsePaymentDetails(it.paymentDetails || it.payment_details)
    if (details.length > 0) {
      details.forEach(d => {
        if (d.method === 'card') totals[d.slot] = (totals[d.slot] || 0) + (Number(d.amount) || 0)
      })
    } else if ((it.paymentMethod || it.payment_method) === 'card' && Number(it.paidAmount ?? it.paid_amount) > 0) {
      // 兼容无付款拆分明细的旧数据：主方式为耗卡时记入槽位1
      totals[1] = (totals[1] || 0) + (Number(it.paidAmount ?? it.paid_amount) || 0)
    }
  })
  return [1, 2, 3].filter(s => (totals[s] || 0) > 0).map(s => `耗卡${s}: ${(totals[s] || 0).toFixed(2)}`)
}

// 按付款方式汇总订单下所有品项的金额（现金/耗卡/赠送）
function getOrderMethodAmount(row, method) {
  const items = row.items || []
  let sum = 0
  items.forEach(it => {
    const details = parsePaymentDetails(it.paymentDetails)
    if (details.length > 0) {
      details.forEach(d => {
        if (d.method === method) sum += Number(d.amount) || 0
      })
    } else if (it.paymentMethod === method && Number(it.paidAmount) > 0) {
      // 兼容无付款拆分明细的旧数据：按主付款方式归类实付金额
      sum += Number(it.paidAmount) || 0
    }
  })
  return Math.round(sum * 100) / 100
}

function getItemPaymentTagType(item) {
  const method = item.paymentMethod || item.payment_method
  const map = { cash: 'warning', card: 'success', gift: '' }
  return map[method] || 'info'
}

// 列显隐配置（右上角列设置勾选控制，显隐状态由 right-toolbar 持久化记忆；默认隐藏：订单编号/门店成交人/套餐名称/创建时间）
const columns = ref([
  { key: 0, label: '订单编号', visible: false },
  { key: 1, label: '类别', visible: true },
  { key: 2, label: '企业名称', visible: true },
  { key: 3, label: '门店名称', visible: true },
  { key: 4, label: '客户姓名', visible: true },
  { key: 5, label: '门店成交人', visible: false },
  { key: 6, label: '套餐名称', visible: false },
  { key: 7, label: '成交金额', visible: true },
  { key: 8, label: '实付金额', visible: true },
  { key: 9, label: '现金', visible: true },
  { key: 10, label: '耗卡', visible: true },
  { key: 11, label: '赠送', visible: true },
  { key: 12, label: '欠款金额', visible: true },
  { key: 13, label: '订单状态', visible: true },
  { key: 14, label: '企业审核', visible: true },
  { key: 15, label: '财务审核', visible: true },
  { key: 16, label: '所属部门', visible: true },
  { key: 17, label: '销售人', visible: true },
  { key: 18, label: '管理人', visible: true },
  { key: 19, label: '开单员工', visible: true },
  { key: 20, label: '创建时间', visible: false },
  { key: 21, label: '关联方案', visible: true }
])

const orderList = ref([])
const loading = ref(true)
const showSearch = ref(true)
const total = ref(0)
const dateRange = ref([])
const enterpriseOptions = ref([])
const storeOptions = ref([])
const viewOpen = ref(false)
const viewForm = ref({})
// 订单审核行级 loading 锁：key = `${orderId}_${type}`  type: e=企业 / f=财务
const auditLoadingMap = reactive({})
function getAuditLoading(row, type) { return !!auditLoadingMap[`${row.orderId}_${type}`] }
function setAuditLoading(row, type, v) { auditLoadingMap[`${row.orderId}_${type}`] = !!v }

const data = reactive({
  queryParams: {
    pageNum: 1,
    pageSize: 10,
    orderNo: undefined,
    customerName: undefined,
    enterpriseId: undefined,
    storeId: undefined,
    orderStatus: undefined,
    enterpriseAuditStatus: undefined,
    financeAuditStatus: undefined,
    sourceType: undefined
  }
})

const { queryParams } = toRefs(data)

function getList() {
  loading.value = true
  const params = { ...queryParams.value }
  if (dateRange.value && dateRange.value.length === 2) {
    params.startDate = dateRange.value[0]
    params.endDate = dateRange.value[1]
  }
  listSalesOrder(params).then(response => {
    orderList.value = response.rows
    total.value = response.total
    loading.value = false
  })
}

function loadEnterpriseList() {
  searchEnterprise('').then(res => {
    enterpriseOptions.value = res.data || []
  })
}

function handleEnterpriseChange(val) {
  queryParams.value.storeId = undefined
  storeOptions.value = []
  if (val) {
    searchStore('', val).then(res => {
      storeOptions.value = res.data || []
    })
  }
}

function handleQuery() {
  queryParams.value.pageNum = 1
  getList()
}

function resetQuery() {
  dateRange.value = []
  proxy.resetForm("queryRef")
  handleQuery()
}

function handleView(row) {
  getSalesOrder(row.orderId).then(response => {
    viewForm.value = response.data
    viewOpen.value = true
  })
}

function handleEnterpriseAudit(row) {
  const action = row.enterpriseAuditStatus === '1' ? 'open' : 'close'
  const msg = action === 'open' ? '确认企业审核通过吗？' : '确认取消企业审核吗？取消后订单可修改。'
  setAuditLoading(row, 'e', true)
  proxy.$modal.confirm(msg).then(() => {
    return enterpriseAudit(row.orderId, action)
  }).then(() => {
    proxy.$modal.msgSuccess(action === 'open' ? '企业审核成功' : '已取消企业审核')
    getList()
  }).catch(() => {
    // 取消或失败时回滚开关状态
    row.enterpriseAuditStatus = action === 'open' ? '0' : '1'
  }).finally(() => {
    setAuditLoading(row, 'e', false)
  })
}

function handleFinanceAudit(row) {
  const action = row.financeAuditStatus === '1' ? 'open' : 'close'
  const msg = action === 'open' ? '确认财务审核通过吗？' : '确认取消财务审核吗？取消后订单回退至企业已审状态，可修改后重新审核。'
  setAuditLoading(row, 'f', true)
  proxy.$modal.confirm(msg).then(() => {
    return financeAudit(row.orderId, action)
  }).then((res) => {
    // 操作订单扣减方案余存透支等提示优先展示
    const hint = res && res.msg && res.msg !== '操作成功' ? res.msg : null
    proxy.$modal.msgSuccess(hint || (action === 'open' ? '财务审核成功' : '已取消财务审核'))
    getList()
  }).catch(() => {
    // 取消或失败时回滚开关状态
    row.financeAuditStatus = action === 'open' ? '0' : '1'
  }).finally(() => {
    setAuditLoading(row, 'f', false)
  })
}

function handleExport() {
  proxy.download("business/sales/export", {
    ...queryParams.value,
  }, `salesOrder_${new Date().getTime()}.xlsx`)
}

function handleCancel(row) {
  proxy.$modal.confirm('确认取消该订单？取消后不可恢复。').then(() => {
    cancelOrder(row.orderId).then(() => {
      proxy.$modal.msgSuccess("取消成功")
      getList()
    })
  }).catch(() => {})
}

// ===== 退单流程 =====

// 退单进行中或订单已退款终结时锁定编辑/取消/审核开关
function isRefundLocked(row) {
  return row.refundStatus === '1' || row.refundStatus === '2' || row.orderStatus === '5'
}

const refundApplyOpen = ref(false)
const refundCalcLoading = ref(false)
const refundCalc = ref({})
const refundApplyForm = ref({ orderId: null, refundAmount: 0, refundReason: '' })
const refundSelectedItems = ref([])

// 退单品项勾选（铁律3：退某几项不退某几项）
function handleRefundItemSelect(rows) {
  refundSelectedItems.value = rows
}
function isRefundItemSelected(row) {
  return refundSelectedItems.value.some(r => r.orderItemId === row.orderItemId)
}
// 本次退款金额 = Σ(勾选行的退数量 × 实付单价)（铁律4：与权益减量同口径）
const refundSelectedAmount = computed(() => {
  return refundSelectedItems.value.reduce((sum, r) => sum + (Number(r.refundQuantity) || 0) * (Number(r.unitPrice) || 0), 0)
})

// 打开退单申请对话框：先请求换算数据，成功后才打开弹窗（避免请求失败导致弹窗闪退）
function handleRefundApply(row) {
  refundApplyForm.value = { orderId: row.orderId, refundAmount: 0, refundReason: '' }
  refundCalc.value = {}
  refundSelectedItems.value = []
  refundCalcLoading.value = true
  calcRefund(row.orderId).then(res => {
    // AjaxResult 对关联数组平铺到响应根级（无 data 包装），兼容两种结构
    const d = res.data ?? res ?? {}
    // 默认全退：预填全部可退数量并勾选（整单退=全部退完）
    if (Array.isArray(d.items)) {
      d.items = d.items.map(it => ({ ...it, refundQuantity: it.refundableQuantity || 0 }))
      refundSelectedItems.value = d.items.filter(it => it.refundableQuantity > 0)
    }
    refundCalc.value = d
    refundApplyForm.value.refundAmount = Number(d.calcAmount || 0)
    refundApplyOpen.value = true // 数据就绪后才打开弹窗；失败时弹窗从未打开，无闪退
  }).catch(() => {
    // 错误提示由 request.js 响应拦截器统一弹出（401/403/500/网络异常均有具体提示），此处无需重复提示
  }).finally(() => {
    refundCalcLoading.value = false
  })
}

function submitRefundApply() {
  const form = refundApplyForm.value
  if (!form.refundReason || !form.refundReason.trim()) {
    return proxy.$modal.msgWarning('请填写退单原因')
  }
  // 开单订单：按勾选品项+退数量提交（部分退/整单退统一走明细行）
  if (refundCalc.value.sourceType === '0') {
    const items = refundSelectedItems.value
      .filter(r => (Number(r.refundQuantity) || 0) > 0)
      .map(r => ({ orderItemId: r.orderItemId, refundQuantity: Number(r.refundQuantity) }))
    if (items.length === 0) {
      return proxy.$modal.msgWarning('请勾选退单品项并填写退数量')
    }
    if (refundSelectedAmount.value <= 0) {
      return proxy.$modal.msgWarning('本次退款金额必须大于0')
    }
    applyRefund({ orderId: form.orderId, items, refundReason: form.refundReason }).then(() => {
      proxy.$modal.msgSuccess("退单申请已提交，请等待企业审核与财务审核")
      refundApplyOpen.value = false
      getList()
    })
    return
  }
  // 还款/操作订单：仅金额
  if (!form.refundAmount || form.refundAmount <= 0) {
    return proxy.$modal.msgWarning('退款金额必须大于0')
  }
  if (Number(form.refundAmount) > Number(refundCalc.value.receivedAmount || 0) + 0.001) {
    return proxy.$modal.msgWarning('退款金额不能超过已收金额')
  }
  applyRefund({ orderId: form.orderId, refundAmount: form.refundAmount, refundReason: form.refundReason }).then(() => {
    proxy.$modal.msgSuccess("退单申请已提交，请等待企业审核与财务审核")
    refundApplyOpen.value = false
    getList()
  })
}

// 撤回退单（申请中/企业已审可撤回）
function handleRefundCancel(row) {
  getSalesOrder(row.orderId).then(res => {
    const refund = res.data.refund
    if (!refund) return proxy.$modal.msgWarning('退单记录不存在')
    proxy.$modal.confirm('确认撤回该退单申请？撤回后订单恢复正常状态。').then(() => {
      return cancelRefund(refund.refundId)
    }).then(() => {
      proxy.$modal.msgSuccess("退单已撤回")
      getList()
    }).catch(() => {})
  })
}

// 退单审核：refundStatus='1' 一审（企业审确认）；'2' 打开财务终审对话框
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
    proxy.$modal.msgSuccess("退款已生效，订单已终结")
    refundAuditOpen.value = false
    getList()
  }).catch(() => {})
}

// ===== 订单编辑（仅开单订单可编辑；操作/还款订单取消后重新开单） =====

const editOpen = ref(false)
const editSubmitting = ref(false)
const editItems = ref([])
const cardItemOptions = ref([])
const cardItemSearchLoading = ref(false)
const editAllowOwed = ref(true)
const editAllowTimeModify = ref(true)
const editQuantityEditable = ref(true)
const editDealAmountEditable = ref(true)
const editForm = ref({
  orderId: null, sourceType: '0', packageName: '', storeDealer: '', customerFeedback: '', orderTime: '', remark: ''
})
const editSalespersonIds = ref([])
const editManagerIds = ref([])
const editUserOptions = ref([])
const editDeptId = ref('')
const editDeptOptions = ref([])

const editDialogTitle = computed(() => '修改开单订单')

async function loadEditConfig() {
  try {
    const [qtyRes, dealRes, owedRes, timeRes] = await Promise.all([
      getConfigKey('biz.sales.packageQuantityEditable'),
      getConfigKey('biz.sales.packageDealAmountEditable'),
      getConfigKey('biz.sales.allowOwed'),
      getConfigKey('biz.sales.allowTimeModify')
    ])
    editQuantityEditable.value = qtyRes.data !== 'false'
    editDealAmountEditable.value = dealRes.data !== 'false'
    editAllowOwed.value = owedRes.data !== 'false'
    editAllowTimeModify.value = timeRes.data !== 'false'
  } catch (e) {
    // 读取失败时使用默认值（全部可编辑，允许欠款）
  }
}

function handleCardItemFocus() {
  if (cardItemOptions.value.length === 0) {
    handleSearchCardItem('')
  }
}

function handleSearchCardItem(keyword) {
  cardItemSearchLoading.value = true
  searchCardItem(keyword || '').then(res => {
    const options = res.data || []
    // 保留订单已有品项的回显选项（可能不在搜索结果中）
    const existing = editItems.value.filter(i => i.cardItemId && !options.some(o => o.cardItemId === i.cardItemId))
      .map(i => ({ cardItemId: i.cardItemId, cardItemName: i.productName }))
    cardItemOptions.value = [...existing, ...options]
  }).finally(() => {
    cardItemSearchLoading.value = false
  })
}

function addEditItemRow() {
  editItems.value.push({
    cardItemId: null, productName: '', quantity: 1, dealAmount: 0, unitPrice: 0,
    paymentDetails: [{ method: 'cash', amount: 0 }]
  })
}

function onCardItemSelect(index, cardItemId) {
  const item = editItems.value[index]
  if (!cardItemId) {
    item.cardItemId = null
    item.productName = ''
    item.quantity = 1
    item.dealAmount = 0
    item.unitPrice = 0
    item.paymentDetails = [{ method: 'cash', amount: 0 }]
    return
  }
  const cardItem = cardItemOptions.value.find(c => c.cardItemId === cardItemId)
  if (cardItem) {
    item.cardItemId = cardItemId
    item.productName = cardItem.cardItemName
    item.quantity = cardItem.defaultQuantity || 1
    item.dealAmount = parseFloat(cardItem.suggestedPrice) || 0
    item.unitPrice = item.quantity > 0 ? Math.round(item.dealAmount / item.quantity * 100) / 100 : 0
    if (item.paymentDetails.length > 0) {
      item.paymentDetails[0].amount = item.dealAmount
    } else {
      item.paymentDetails = [{ method: 'cash', amount: item.dealAmount }]
    }
  }
}

function onQuantityChange(index) {
  const item = editItems.value[index]
  const qty = parseInt(item.quantity) || 1
  item.dealAmount = Math.round((parseFloat(item.unitPrice) || 0) * qty * 100) / 100
  if (item.paymentDetails.length === 1 && item.paymentDetails[0].method === 'cash') {
    item.paymentDetails[0].amount = item.dealAmount
  }
}

function onDealAmountChange(index) {
  const item = editItems.value[index]
  const qty = parseInt(item.quantity) || 1
  item.unitPrice = Math.round((parseFloat(item.dealAmount) || 0) / qty * 100) / 100
  if (item.paymentDetails.length === 1 && item.paymentDetails[0].method === 'cash') {
    item.paymentDetails[0].amount = parseFloat(item.dealAmount) || 0
  }
}

function onPaymentDetailChange(index) {
  const item = editItems.value[index]
  const paid = getDetailPaidAmount(item)
  if (!editAllowOwed.value && item.dealAmount > paid) {
    if (item.paymentDetails.length > 0) {
      item.paymentDetails[0].amount = (parseFloat(item.paymentDetails[0].amount) || 0) + (item.dealAmount - paid)
    }
  }
}

function getDetailPaidAmount(item) {
  return (item.paymentDetails || []).reduce((sum, d) => sum + (parseFloat(d.amount) || 0), 0)
}

function getDetailOwedAmount(item) {
  return (parseFloat(item.dealAmount) || 0) - getDetailPaidAmount(item)
}

function getAvailableMethods(item) {
  const details = item.paymentDetails || []
  const cardCount = details.filter(d => d.method === 'card').length
  // 耗卡最多3个（固定槽位1-3，对应合作门店不同卡种的消耗）；现金、赠送各限一行
  return (biz_payment_method.value || []).filter(m => {
    if (m.value === 'card') return cardCount < 3
    return !details.some(d => d.method === m.value)
  })
}

function addPaymentMethod(index, method) {
  const details = editItems.value[index].paymentDetails
  const entry = { method, amount: 0 }
  if (method === 'card') {
    // 固定槽位：优先占用最小空闲槽位，删除行后槽位释放可再补（导出按槽位对列）
    const used = details.filter(d => d.method === 'card').map(d => Number(d.slot))
    let slot = 1
    while (used.includes(slot)) slot++
    entry.slot = slot
  }
  details.push(entry)
}

function getPaymentMethodTagType(method) {
  const map = { cash: 'warning', card: 'success', gift: 'info' }
  return map[method] || 'info'
}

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
  const method = item.paymentMethod || item.payment_method || 'cash'
  const paid = parseFloat(item.paidAmount ?? item.paid_amount) || 0
  return normalizeDetailSlots([{ method, amount: paid }])
}

function handleEdit(row) {
  // 防御：仅开单订单可编辑（操作/还款订单取消后重新开单）
  if (row.sourceType !== '0') {
    return proxy.$modal.msgWarning('操作/还款订单不可修改，请取消后重新开单')
  }
  getSalesOrder(row.orderId).then(response => {
    const order = response.data

    editForm.value = {
      orderId: order.orderId,
      sourceType: '0',
      packageName: order.packageName || order.package_name || '',
      storeDealer: order.storeDealer || order.store_dealer || '',
      customerFeedback: order.customerFeedback || order.customer_feedback || '',
      orderTime: order.createTime || order.create_time || '',
      remark: order.remark || ''
    }
    editSalespersonIds.value = (order.salespersonIds ?? order.salesperson_ids ?? '') ? String(order.salespersonIds ?? order.salesperson_ids).split(',').filter(Boolean).map(Number) : []
    editManagerIds.value = (order.managerIds ?? order.manager_ids ?? '') ? String(order.managerIds ?? order.manager_ids).split(',').filter(Boolean).map(Number) : []
    editDeptId.value = order.deptId ?? order.dept_id ?? ''
    // 订单已有销售人/管理人可能不在员工列表中，按ids/names配对合并进选项保证回显
    const mergeUserOptions = (ids, namesStr) => {
      const names = String(namesStr ?? '').split(',')
      ids.forEach((id, idx) => {
        if (!editUserOptions.value.some(u => u.userId === id)) {
          editUserOptions.value.push({ userId: id, nickName: names[idx] || ('员工' + id) })
        }
      })
    }
    mergeUserOptions(editSalespersonIds.value, order.salespersonNames ?? order.salesperson_names)
    mergeUserOptions(editManagerIds.value, order.managerNames ?? order.manager_names)
    editItems.value = (order.items || []).map(i => ({
      cardItemId: i.cardItemId ?? i.card_item_id ?? null,
      productName: i.productName || i.product_name || '',
      quantity: i.quantity || 1,
      dealAmount: parseFloat(i.dealAmount ?? i.deal_amount) || 0,
      unitPrice: parseFloat(i.unitPrice ?? i.unit_price) || 0,
      paymentDetails: parseItemPaymentDetails(i)
    }))
    // 回显已有卡项到下拉选项
    const existing = editItems.value.filter(i => i.cardItemId)
      .map(i => ({ cardItemId: i.cardItemId, cardItemName: i.productName }))
    cardItemOptions.value = existing
    editOpen.value = true
  })
}

function submitEdit() {
  if (editSubmitting.value) return
  // 开单订单：品项表格提交
  if (editItems.value.length === 0) return proxy.$modal.msgWarning('请添加品项')
  const hasEmpty = editItems.value.some(i => !i.productName)
  if (hasEmpty) return proxy.$modal.msgWarning('请选择品项')
  if (!editAllowOwed.value) {
    const hasOwed = editItems.value.some(i => getDetailOwedAmount(i) > 0.01)
    if (hasOwed) return proxy.$modal.msgWarning('系统配置不允许欠款，请检查实付金额')
  }
  const data = {
    orderId: editForm.value.orderId,
    packageName: editForm.value.packageName,
    storeDealer: editForm.value.storeDealer,
    deptId: editDeptId.value,
    deptName: getEditDeptName(editDeptId.value),
    salespersonIds: editSalespersonIds.value.join(','),
    salespersonNames: getEditEmployeeNames(editSalespersonIds.value),
    managerIds: editManagerIds.value.join(','),
    managerNames: getEditEmployeeNames(editManagerIds.value),
    customerFeedback: editForm.value.customerFeedback,
    orderTime: editForm.value.orderTime || '',
    remark: editForm.value.remark,
    items: editItems.value.map(i => ({
      cardItemId: i.cardItemId,
      productName: i.productName,
      quantity: i.quantity,
      dealAmount: i.dealAmount,
      unitPrice: i.unitPrice,
      paymentDetails: i.paymentDetails.map(d => {
        const entry = { method: d.method, amount: d.amount }
        if (d.method === 'card' && d.slot) entry.slot = Number(d.slot)
        return entry
      })
    }))
  }
  editSubmitting.value = true
  updateSalesOrder(data).then(() => {
    proxy.$modal.msgSuccess("修改成功")
    editOpen.value = false
    getList()
  }).catch(() => {
    proxy.$modal.msgError("修改失败，请重试")
  }).finally(() => {
    editSubmitting.value = false
  })
}

// 按员工ID列表取姓名，逗号拼接（销售人/管理人）
function getEditEmployeeNames(userIds) {
  return (userIds || [])
    .map(id => {
      const u = editUserOptions.value.find(x => x.userId === id)
      return u ? (u.nick_name || u.nickName || u.userName || '') : ''
    })
    .filter(Boolean)
    .join(',')
}

// 部门树拍平为下拉选项（支持搜索部门）
function flattenDeptTree(nodes, out = []) {
  (nodes || []).forEach(n => {
    out.push({ deptId: n.id, deptName: n.label })
    if (n.children && n.children.length) flattenDeptTree(n.children, out)
  })
  return out
}

function getEditDeptName(deptId) {
  const d = editDeptOptions.value.find(x => String(x.deptId) === String(deptId))
  return d ? d.deptName : ''
}

// 换部门时清掉不属于该部门的销售人/管理人（部门未知的保留）
function handleEditDeptChange(val) {
  if (!val) return
  const filter = (ids) => (ids || []).filter(id => {
    const u = editUserOptions.value.find(x => x.userId === id)
    const du = u ? (u.deptId ?? (u.dept ? u.dept.deptId : undefined)) : undefined
    return du === undefined || du === null || du === '' || String(du) === String(val)
  })
  editSalespersonIds.value = filter(editSalespersonIds.value)
  editManagerIds.value = filter(editManagerIds.value)
}

// 重新开单：基于已退款终结的订单复制生成新订单（单号-R{n}递增，付款明细置空重新填）
function handleReorder(row) {
  proxy.$modal.confirm('确认基于该订单重新开单？\n将复制原单客户/套餐信息生成新订单（原单号-R序号），付款明细需重新填写。').then(() => {
    return reorder(row.orderId)
  }).then(res => {
    const newNo = res.data ?? res.newOrderNo ?? ''
    proxy.$modal.msgSuccess(`重新开单成功，新单号：${newNo}，请前往编辑完善并审核`)
    getList()
  }).catch(() => {})
}

loadEditConfig()
loadEnterpriseList()
// 加载员工列表供销售人/管理人选择
listUser({ pageSize: 200 }).then(res => { editUserOptions.value = res.rows || [] })
// 加载部门列表供所属部门选择
deptTreeSelect().then(res => { editDeptOptions.value = flattenDeptTree(res.data || []) })
getList()
</script>

<style scoped>
.stat-label {
  color: #909399;
  font-size: 12px;
  white-space: nowrap;
}
.payment-details-cell {
  display: flex;
  flex-direction: column;
  gap: 4px;
}
.payment-detail-row {
  display: flex;
  align-items: center;
  gap: 4px;
  min-height: 32px;
}
/* 退单弹窗：小节标题（主题色竖条） */
.refund-section-title {
  position: relative;
  padding-left: 10px;
  margin-bottom: 10px;
  font-size: 14px;
  font-weight: 600;
  color: #303133;
  line-height: 22px;
}
.refund-section-title::before {
  content: '';
  position: absolute;
  left: 0;
  top: 50%;
  transform: translateY(-50%);
  width: 3px;
  height: 14px;
  border-radius: 2px;
  background: var(--el-color-primary);
}
/* 退单弹窗：金额着色加粗 */
.refund-amount {
  font-weight: 600;
}
.refund-amount.received {
  color: var(--el-color-primary);
}
.refund-amount.consumed {
  color: var(--el-color-warning);
}
</style>
