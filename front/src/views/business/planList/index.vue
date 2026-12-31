<template>
  <div class="app-container">
    <el-form :model="queryParams" ref="queryRef" :inline="true" v-show="showSearch" label-width="68px">
      <el-form-item label="企业名称" prop="enterpriseIds">
        <el-select v-model="queryParams.enterpriseIds" multiple filterable remote reserve-keyword clearable :remote-method="searchEnterpriseOptions" :loading="enterpriseOptionLoading" placeholder="请选择企业（可多选）" style="width: 220px">
          <el-option v-for="item in enterpriseOptions" :key="item.enterpriseId" :label="item.enterpriseName" :value="item.enterpriseId" />
        </el-select>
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
        <el-button type="primary" plain icon="Plus" @click="handleAddPlan" v-hasPermi="['business:plan:add']">新增预付方案</el-button>
        <el-button type="warning" plain icon="DocumentAdd" @click="handleAddOrderPlan" v-hasPermi="['business:plan:add']">新增订单方案</el-button>
      </el-col>
      <el-col :span="1.5">
        <el-button type="warning" plain icon="Download" @click="handleExport" v-hasPermi="['business:plan:export']">导出</el-button>
      </el-col>
    </el-row>

    <el-table v-loading="loading" :data="planList" @selection-change="handleSelectionChange">
      <el-table-column type="selection" width="50" align="center" />
      <el-table-column label="方案编号" prop="planNo" min-width="120" show-overflow-tooltip />
      <el-table-column label="企业名称" prop="enterpriseName" min-width="120" show-overflow-tooltip />
      <el-table-column label="方案名称" prop="planName" min-width="150" show-overflow-tooltip />
      <el-table-column label="方案类型" prop="planType" align="center" min-width="90">
        <template #default="scope">
          <el-tag :type="scope.row.planType === '2' ? 'warning' : 'primary'" size="small">{{ scope.row.planType === '2' ? '订单方案' : '预付方案' }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column label="回款比例" prop="commissionRate" align="center" min-width="90">
        <template #default="scope">{{ scope.row.commissionRate }}%</template>
      </el-table-column>
      <el-table-column label="方案金额" prop="planAmount" align="right" min-width="100" />
      <el-table-column label="出货金额" prop="shippedAmount" align="right" min-width="100">
        <template #default="scope">
          <span :style="{ color: parseFloat(scope.row.shippedAmount) > 0 ? '#67c23a' : '' }">{{ scope.row.shippedAmount ?? 0 }}</span>
        </template>
      </el-table-column>
      <el-table-column label="操作消耗" prop="operationConsumedAmount" align="right" min-width="100">
        <template #default="scope">
          <span :style="{ color: parseFloat(scope.row.operationConsumedAmount) > 0 ? '#e6a23c' : '' }">{{ scope.row.operationConsumedAmount ?? 0 }}</span>
        </template>
      </el-table-column>
      <el-table-column label="退款回收" prop="refundRecycledAmount" align="right" min-width="100">
        <template #default="scope">
          <span :style="{ color: parseFloat(scope.row.refundRecycledAmount) > 0 ? '#f56c6c' : '' }">{{ scope.row.refundRecycledAmount ?? 0 }}</span>
        </template>
      </el-table-column>
      <el-table-column label="剩余金额" prop="remainingAmount" align="right" min-width="110">
        <template #default="scope">
          <span :style="{ color: parseFloat(scope.row.remainingAmount) < 0 ? '#f56c6c' : '' }">{{ scope.row.remainingAmount }}</span>
        </template>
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
      <el-table-column label="操作" align="center" width="360" fixed="right">
        <template #default="scope">
          <el-button link type="primary" icon="View" @click="handleViewPlanDetail(scope.row)">详情</el-button>
          <el-button link type="warning" icon="Sell" @click="handleShipPlan(scope.row)" v-if="(scope.row.canShip || checkPermi('wms:stockOut:add')) && (scope.row.auditStatus === '2' || scope.row.auditStatus === '3')">出货</el-button>
          <el-button link type="danger" icon="Money" @click="handleRemaining(scope.row)" v-hasPermi="['business:plan:edit']" v-if="scope.row.auditStatus === '2' && parseFloat(scope.row.remainingAmount) > 0">剩余处理</el-button>
          <el-button link type="primary" icon="Edit" @click="handleEditPlan(scope.row)" v-hasPermi="['business:plan:edit']" v-if="scope.row.auditStatus === '0' || scope.row.auditStatus === '4'">修改</el-button>
          <el-button link type="primary" icon="Check" @click="handleSubmitAudit(scope.row)" v-hasPermi="['business:plan:submitAudit']" v-if="scope.row.auditStatus === '0' || scope.row.auditStatus === '4'">提交审核</el-button>
          <el-button link type="primary" icon="Select" @click="handleAuditPlan(scope.row, true)" v-hasPermi="['business:plan:audit']" v-if="scope.row.auditStatus === '1'">通过</el-button>
          <el-button link type="danger" icon="CloseBold" @click="handleAuditPlan(scope.row, false)" v-hasPermi="['business:plan:audit']" v-if="scope.row.auditStatus === '1'">驳回</el-button>
          <el-button link type="warning" icon="Unlock" @click="handleCloseAudit(scope.row)" v-hasPermi="['business:plan:closeAudit']" v-if="scope.row.auditStatus === '2' || scope.row.auditStatus === '3'">关闭审核</el-button>

        </template>
      </el-table-column>
    </el-table>

    <pagination v-show="total > 0" :total="total" v-model:page="queryParams.pageNum" v-model:limit="queryParams.pageSize" @pagination="getList" />

    <!-- 方案出货：选择出货数量（可分批），提交后生成「方案出库」出库单 -->
    <PlanShipDialog v-model:open="shipOpen" :plan-id="shipPlanId" @success="onShipSuccess" />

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

    <el-dialog :title="orderPlanTitle" v-model="orderPlanOpen" width="1300px" append-to-body @close="editingPlanId = undefined">
      <el-form label-width="100px" style="margin-bottom: 10px">
        <el-row>
          <el-col :span="8">
            <el-form-item label="方案名称" required>
              <el-input v-model="orderPlanForm.planName" placeholder="请输入方案名称" />
            </el-form-item>
          </el-col>
          <el-col :span="16">
            <el-form-item label="搜索订单">
              <el-input v-model="orderPlanQuery.keyword" placeholder="订单编号/客户姓名/门店" clearable @keyup.enter="loadOrderPlanList" @clear="loadOrderPlanList" />
            </el-form-item>
          </el-col>
        </el-row>
        <el-row>
          <el-col :span="8">
            <el-form-item label="回款比例(%)">
              <el-input-number v-model="orderPlanForm.commissionRate" :precision="2" :min="0" :max="100" controls-position="right" placeholder="选填，仅登记" style="width: 100%" />
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="配货金额" required>
              <el-input-number v-model="orderPlanForm.giftAmount" :precision="2" :min="0" controls-position="right" style="width: 100%" @change="orderGiftManuallyModified = true" />
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="订单实付总额">
              <el-input :model-value="orderSelectionPaidTotal.toFixed(2)" disabled />
            </el-form-item>
          </el-col>
        </el-row>
        <div class="form-tip" style="margin-bottom: 8px">回款比例仅登记（选填）；配货金额默认=订单实付合计（统一实付口径），可手动调整，货品货值合计与货品实付的差额为让利（驻店/服务卡额度进操作消耗）；出货按实付分摊单价从配货金额中扣减，方案外货品按货值扣减；让利仅展示，不占额度</div>
      </el-form>
      <el-table :data="orderList" ref="orderTableRef" v-loading="orderPlanLoading" @selection-change="onOrderSelectionChange" border size="small">
        <el-table-column type="selection" width="45" align="center" :selectable="(row) => row.refundFlag !== '1'" />
        <el-table-column label="订单编号" prop="orderNo" min-width="150">
          <template #default="scope">
            <span>{{ scope.row.orderNo }}</span>
            <el-tag v-if="scope.row.refundFlag === '1'" type="danger" size="small" style="margin-left: 6px">退单</el-tag>
          </template>
        </el-table-column>
        <el-table-column label="客户姓名" prop="customerName" min-width="90" />
        <el-table-column label="门店" prop="storeName" min-width="110" show-overflow-tooltip />
        <el-table-column label="套餐名称" prop="packageName" min-width="120" show-overflow-tooltip />
        <el-table-column label="成交金额" prop="dealAmount" min-width="90" align="right" />
        <el-table-column label="实付金额" prop="paidAmount" min-width="90" align="right" />
        <el-table-column label="欠款金额" prop="owedAmount" min-width="90" align="right" />
        <el-table-column label="创建时间" prop="createTime" min-width="150" align="center" />
      </el-table>
      <pagination v-show="orderTotal > 0" :total="orderTotal" v-model:page="orderPlanQuery.pageNum" v-model:limit="orderPlanQuery.pageSize" @pagination="loadOrderPlanList" />
      <div style="margin: 10px 0 6px; display: flex; align-items: center; gap: 12px">
        <span style="font-weight: 600">预出货货品（根据所选订单自动生成，可勾选/调整数量）</span>
        <el-select v-model="preShipAddProductId" placeholder="添加其他货品" filterable remote :remote-method="searchPreShipProduct" @focus="() => searchPreShipProduct('')" @change="addPreShipItem" clearable style="width: 220px">
          <el-option v-for="p in preShipProductOptions" :key="p.productId" :label="p.productName" :value="p.productId" />
        </el-select>
      </div>
      <el-table :data="preShipItems" border size="small" max-height="260">
        <el-table-column width="50" align="center">
          <template #default="scope">
            <el-checkbox v-model="scope.row._checked" />
          </template>
        </el-table-column>
        <el-table-column label="货品名称" prop="productName" min-width="130" show-overflow-tooltip />
        <el-table-column label="单位类型" min-width="100" align="center">
          <template #default="scope">
            <el-select v-model="scope.row.unitType" size="small" @change="onPreShipUnitChange(scope.row)" style="width: 92px">
              <el-option label="主单位(整)" value="1" />
              <el-option label="副单位(拆)" value="2" />
            </el-select>
          </template>
        </el-table-column>
        <el-table-column label="换算" min-width="100" align="center">
          <template #default="scope">
            <span v-if="scope.row.packQty > 1" style="color: #909399; font-size: 12px">1{{ scope.row.unitLabel }}={{ scope.row.packQty }}{{ scope.row.specLabel }}</span>
            <span v-else style="color: #909399">-</span>
          </template>
        </el-table-column>
        <el-table-column label="数量" min-width="130" align="center">
          <template #default="scope">
            <el-input-number v-model="scope.row.quantity" :min="1" :precision="2" size="small" controls-position="right" style="width: 110px" @change="onPreShipQtyChange(scope.row)" />
          </template>
        </el-table-column>
        <el-table-column label="规格" min-width="70" align="center">
          <template #default="scope">{{ scope.row.unitType === '1' ? scope.row.unitLabel : scope.row.specLabel }}</template>
        </el-table-column>
        <el-table-column label="单价" min-width="90" align="right">
          <template #default="scope">{{ Number(scope.row.salePrice || 0).toFixed(2) }}</template>
        </el-table-column>
        <el-table-column label="金额" min-width="90" align="right">
          <template #default="scope">{{ (Number(scope.row.quantity || 0) * Number(scope.row.salePrice || 0)).toFixed(2) }}</template>
        </el-table-column>
        <el-table-column label="配货核对" min-width="160" align="center">
          <template #default="scope">
            <el-tooltip v-if="Number(scope.row.diffQty) > 0" placement="top">
              <template #content>按成交次数应配 {{ scope.row.quantity }} {{ scope.row.specLabel }}，卡项整套配 {{ scope.row.definedQty }}，零头 {{ scope.row.diffQty }} 需拆套/补货，可手工调整数量</template>
              <el-tag type="warning" size="small">零头 {{ scope.row.diffQty }} 需拆套/补货</el-tag>
            </el-tooltip>
            <span v-else style="color: #909399">-</span>
          </template>
        </el-table-column>
        <el-table-column label="操作" width="70" align="center">
          <template #default="scope">
            <el-button link type="danger" icon="Delete" @click="removePreShipItem(scope.$index)">删除</el-button>
          </template>
        </el-table-column>
      </el-table>
      <div v-if="preShipItems.length === 0" style="color: #909399; font-size: 12px; margin: 6px 0">未选择订单或所选订单无可映射货品，可在上方手动添加货品</div>
      <div style="margin-top: 10px; font-weight: 600">已选 {{ orderSelection.length }} 单，实付合计（默认配货金额）：¥{{ orderSelectionPaidTotal.toFixed(2) }}（货品实付 ¥{{ goodsPaidTotal.toFixed(2) }} + 服务额度 ¥{{ (orderSelectionPaidTotal - goodsPaidTotal).toFixed(2) }}）；勾选货品 {{ preShipCheckedCount }} 种，货值合计：¥{{ preShipCheckedTotal.toFixed(2) }}，货品让利差额：¥{{ (preShipCheckedTotal - goodsPaidTotal).toFixed(2) }}</div>
      <template #footer>
        <el-button type="primary" :disabled="orderSelection.length === 0" @click="submitOrderPlanForm">{{ editingPlanId ? '保存修改' : '生成订单方案' }}</el-button>
        <el-button @click="orderPlanOpen = false">取 消</el-button>
      </template>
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
            <el-form-item label="回款比例(%)" prop="commissionRate" required>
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
        <div class="form-tip" style="margin-bottom: 8px">方案金额=预存金额；配货金额按 预存÷(回款比例/100) 自动预估（如预存 40000、25% → 160000），可手动调整；回款比例仅登记与预估用</div>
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
              <el-input-number v-model="planForm.remainingAmount" :precision="2" :min="0" controls-position="right" :disabled="!canAdjustRemaining" @change="remainingManuallyModified = true" style="width: 100%" />
            </el-form-item>
            <div class="form-tip" v-if="!canAdjustRemaining" style="margin-top: -12px">默认=配货金额−已出货金额，自动计算；手工调整需"额度调整"权限</div>
          </el-col>
          <el-col :span="12">
            <el-form-item label="备注" prop="remark">
              <el-input v-model="planForm.remark" placeholder="请输入备注" />
            </el-form-item>
          </el-col>
        </el-row>
        <el-row v-if="remainingManuallyModified">
          <el-col :span="24">
            <el-form-item label="调整原因" required>
              <el-input v-model="planForm.adjustReason" placeholder="手工调整剩余金额必填调整原因（写入审核备注留痕）" />
            </el-form-item>
          </el-col>
        </el-row>
        <el-divider content-position="left">配赠明细</el-divider>
        <div class="form-tip" style="margin-bottom: 8px">配赠明细的货品支持分批出货，单次出货数量不能超过明细剩余可出数量，累计出货总金额不超过配赠金额</div>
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
          <el-table-column label="单位" min-width="60" align="center">
            <template #default="scope">{{ scope.row.unitType === '1' ? (scope.row.unitLabel || getUnitLabel(scope.row.product?.unit) || '-') : (scope.row.specLabel || getSpecLabel(scope.row.product?.spec) || '-') }}</template>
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

    <el-dialog title="方案详情" v-model="planDetailOpen" width="1200px" append-to-body>
      <el-descriptions :column="3" border>
        <el-descriptions-item label="方案编号">{{ currentPlan.planNo }}</el-descriptions-item>
        <el-descriptions-item label="企业名称">{{ currentPlan.enterpriseName || currentPlan.enterprise?.enterpriseName }}</el-descriptions-item>
        <el-descriptions-item label="方案名称">{{ currentPlan.planName }}</el-descriptions-item>
        <el-descriptions-item label="回款比例">{{ currentPlan.commissionRate }}%</el-descriptions-item>
        <el-descriptions-item label="方案金额">{{ currentPlan.planAmount }}</el-descriptions-item>
        <el-descriptions-item label="配货金额">{{ currentPlan.giftAmount }}</el-descriptions-item>
        <el-descriptions-item label="货值合计">{{ currentPlan.goodsAmount ?? '-' }}</el-descriptions-item>
        <el-descriptions-item v-if="currentPlan.planType !== '1'" label="让利差额(货品侧)">
          <span :style="{ color: parseFloat(currentPlan.discountDiff) > 0 ? '#e6a23c' : '' }">{{ currentPlan.discountDiff ?? '-' }}</span>
        </el-descriptions-item>
        <el-descriptions-item label="服务额度(驻店操作)">{{ currentPlan.serviceQuota ?? 0 }}</el-descriptions-item>
        <el-descriptions-item label="发货消耗">{{ currentPlan.shippedAmount ?? 0 }}</el-descriptions-item>
        <el-descriptions-item label="操作消耗">
          <span :style="{ color: parseFloat(currentPlan.operationConsumedAmount) > 0 ? '#e6a23c' : '' }">{{ currentPlan.operationConsumedAmount ?? 0 }}</span>
        </el-descriptions-item>
        <el-descriptions-item label="退款回收">
          <span :style="{ color: parseFloat(currentPlan.refundRecycledAmount) > 0 ? '#f56c6c' : '' }">{{ currentPlan.refundRecycledAmount ?? 0 }}</span>
        </el-descriptions-item>
        <el-descriptions-item label="剩余金额">
          <span :style="{ color: parseFloat(currentPlan.remainingAmount) < 0 ? '#f56c6c' : '' }">{{ currentPlan.remainingAmount }}</span>
        </el-descriptions-item>
        <el-descriptions-item v-if="currentPlan.usedPrepaid != null" label="已消耗预付款">{{ currentPlan.usedPrepaid }}</el-descriptions-item>
        <el-descriptions-item v-if="currentPlan.remainingPrepaid != null" label="剩余预付款">{{ currentPlan.remainingPrepaid }}</el-descriptions-item>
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
          <div style="margin-bottom: 8px">
            <el-radio-group v-model="detailUnitMode" size="small">
              <el-radio-button value="1">主单位(整)</el-radio-button>
              <el-radio-button value="2">副单位(拆)</el-radio-button>
            </el-radio-group>
          </div>
          <el-table :data="currentPlan.items || []" border size="small">
            <el-table-column label="货品名称" prop="productName" min-width="130" show-overflow-tooltip />
            <el-table-column label="供货商" prop="supplierName" min-width="100" show-overflow-tooltip />
            <el-table-column label="单位" min-width="90" align="center">
              <template #default="scope">{{ detailUnitName(scope.row) }}</template>
            </el-table-column>
            <el-table-column label="数量" min-width="80" align="center">
              <template #default="scope">{{ detailDisplayQty(scope.row.quantity, scope.row.packQty) }}</template>
            </el-table-column>
            <el-table-column label="单价" min-width="90" align="right">
              <template #default="scope">{{ detailDisplayPrice(scope.row.salePrice, scope.row.packQty) }}</template>
            </el-table-column>
            <el-table-column label="总金额" prop="amount" min-width="100" align="right" />
            <el-table-column label="已出数量" min-width="80" align="center">
              <template #default="scope">{{ detailDisplayQty(scope.row.shippedQuantity, scope.row.packQty) }}</template>
            </el-table-column>
            <el-table-column label="剩余数量" min-width="80" align="center">
              <template #default="scope">{{ detailDisplayQty(scope.row.remainingQuantity, scope.row.packQty) }}</template>
            </el-table-column>
          </el-table>
        </el-tab-pane>
        <el-tab-pane label="额度变动流水" name="ledger">
          <el-table :data="planLedgerRows" border size="small" v-loading="planLedgerLoading">
            <el-table-column label="时间" prop="createTime" min-width="140" />
            <el-table-column label="变动类型" min-width="100" align="center">
              <template #default="scope">
                <el-tag :type="ledgerTagType(scope.row.changeType)" size="small">{{ ledgerTypeName(scope.row.changeType) }}</el-tag>
              </template>
            </el-table-column>
            <el-table-column label="变动金额" min-width="90" align="right">
              <template #default="scope">
                <span :style="{ color: parseFloat(scope.row.amount) > 0 ? '#f56c6c' : '#67c23a' }">{{ parseFloat(scope.row.amount) > 0 ? '-' : '+' }}{{ Math.abs(parseFloat(scope.row.amount)).toFixed(2) }}</span>
              </template>
            </el-table-column>
            <el-table-column label="变动前剩余" prop="beforeAmount" min-width="90" align="right">
              <template #default="scope">{{ Number(scope.row.beforeAmount ?? 0).toFixed(2) }}</template>
            </el-table-column>
            <el-table-column label="变动后剩余" prop="afterAmount" min-width="90" align="right">
              <template #default="scope">{{ Number(scope.row.afterAmount ?? 0).toFixed(2) }}</template>
            </el-table-column>
            <el-table-column label="备注" prop="remark" min-width="160" show-overflow-tooltip />
            <el-table-column label="操作人" prop="createBy" min-width="90" />
          </el-table>
          <div style="margin-top: 6px; color: #909399; font-size: 12px">变动金额：正数=剩余减少（消耗/回收），负数=剩余增加（回滚/返还）；剩余=配货−发货−操作−退款回收</div>
        </el-tab-pane>
      </el-tabs>

    </el-dialog>

    <!-- 剩余额度处理弹窗 -->
    <el-dialog title="剩余额度处理" v-model="remainingOpen" width="660px" append-to-body>
      <el-form label-width="100px">
        <el-form-item label="方案名称">{{ remainingForm.planName }}</el-form-item>
        <el-form-item label="剩余额度">{{ remainingForm.remainingAmount }} 元</el-form-item>
        <el-form-item v-if="remainingForm.planType === '1'" label="剩余预付款">{{ remainingForm.remainingPrepaid }} 元（{{ remainingForm.commissionRate }}% 折扣）</el-form-item>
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
import { listPlan, getPlan, addPlan, updatePlan, submitAuditPlan, auditPlan, closeAuditPlan, changePlanStatus, handlePlanRemaining, listOrdersForPlan, orderItemsForPlan, listPlanLedger } from "@/api/business/plan"
import { listEnterprise } from "@/api/business/enterprise"
import { listProduct } from "@/api/wms/product"
import { checkPermi } from "@/utils/permission"
import PlanShipDialog from "@/components/PlanShipDialog/index.vue"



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

// 剩余金额手工调整（需 business:plan:adjustAmount 权限，改动时必填调整原因）
const remainingManuallyModified = ref(false)
const canAdjustRemaining = computed(() => checkPermi('business:plan:adjustAmount'))

// 剩余额度处理
const remainingOpen = ref(false)
const remainingSubmitting = ref(false)
const remainingForm = reactive({
  planId: null, planName: '', planType: '', remainingAmount: 0, remainingPrepaid: 0,
  commissionRate: 0, refundAmount: 0, action: 'REFUND', remark: ''
})

/** 打开剩余额度处理弹窗 */
function handleRemaining(row) {
  const rate = parseFloat(row.commissionRate) || 0
  const remaining = parseFloat(row.remainingAmount) || 0
  remainingForm.planId = row.planId
  remainingForm.planName = row.planName
  remainingForm.planType = String(row.planType ?? '')
  remainingForm.remainingAmount = remaining.toFixed(2)
  remainingForm.remainingPrepaid = (remaining * rate / 100).toFixed(2)
  remainingForm.commissionRate = rate
  // 预付方案退款=剩余预付款（额度×回款比例）；订单方案回款比例仅登记，按剩余额度全额退
  remainingForm.refundAmount = remainingForm.planType === '1' ? (remaining * rate / 100).toFixed(2) : remaining.toFixed(2)
  remainingForm.action = 'REFUND'
  remainingForm.remark = ''
  remainingOpen.value = true
}

/** 提交剩余额度处理 */
function submitRemaining() {
  const isRefund = remainingForm.action === 'REFUND'
  const tip = isRefund
    ? `确认退款完结？退款金额 ${remainingForm.refundAmount} 元，方案将标记为已完成`
    : remainingForm.planType === '1'
      ? '确认核销完结？剩余额度将作废（对应预付款不退回），方案标记为已完成'
      : '确认核销完结？剩余额度将作废，方案标记为已完成'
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
const enterpriseOptions = ref([])
const enterpriseOptionLoading = ref(false)
const giftAmountManuallyModified = ref(false)
const isAutoCalc = ref(false)
const planNameManuallyModified = ref(false)

// 方案详情 tab（配赠明细/关联订单）
const planDetailTab = ref('items')

// 方案详情明细单位显示模式（默认主单位整，与App端一致）
const detailUnitMode = ref('1')

// 单位名称按显示模式取货品字典：整→主单位名（如盒），拆→副单位名（如支）
function detailUnitName(row) {
  const isMain = detailUnitMode.value === '1'
  const dictValue = row.product ? (isMain ? row.product.unit : row.product.spec) : ''
  const name = (dictValue ? (isMain ? getUnitLabel(dictValue) : getSpecLabel(dictValue)) : '') || row.spec || '-'
  return name + (isMain ? '（整）' : '（拆）')
}

// 副单位存储值换算为显示口径（主单位：数量÷packQty、单价×packQty，总金额不变）
function detailDisplayQty(qty, packQty) {
  const n = Number(qty) || 0
  const pk = Number(packQty) > 0 ? Number(packQty) : 1
  return detailUnitMode.value === '1' && pk > 1 ? Math.round(n / pk * 100) / 100 : n
}

function detailDisplayPrice(price, packQty) {
  const p = Number(price) || 0
  const pk = Number(packQty) > 0 ? Number(packQty) : 1
  return detailUnitMode.value === '1' && pk > 1 ? Math.round(p * pk * 100) / 100 : p
}

const data = reactive({
  queryParams: { pageNum: 1, pageSize: 10, enterpriseIds: [], planName: undefined, auditStatus: undefined },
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

const selectedPlans = ref([])

function handleSelectionChange(selection) {
  selectedPlans.value = selection
}

// 查询/导出参数：企业多选以逗号分隔传后端
function buildQueryParams() {
  const params = { ...queryParams.value }
  params.enterpriseIds = (params.enterpriseIds || []).join(',')
  return params
}

function handleExport() {
  if (!selectedPlans.value.length) {
    proxy.$modal.msgWarning("请先勾选要导出的方案")
    return
  }
  proxy.download("business/plan/export", {
    ...buildQueryParams(),
    planIds: selectedPlans.value.map(row => row.planId).join(','),
  }, `plan_${new Date().getTime()}.xlsx`)
}

function getList() {
  loading.value = true
  listPlan(buildQueryParams()).then(res => {
    planList.value = res.rows
    total.value = res.total
    loading.value = false
  })
}

// 企业多选下拉远程搜索
function searchEnterpriseOptions(keyword) {
  enterpriseOptionLoading.value = true
  listEnterprise({ pageNum: 1, pageSize: 50, enterpriseName: keyword || undefined }).then(res => {
    enterpriseOptions.value = res.rows || []
  }).finally(() => {
    enterpriseOptionLoading.value = false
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
  enterpriseSelectTarget.value = 'prepaid'
  enterpriseSelectOpen.value = true
  getEnterpriseList()
}

function handleAddOrderPlan() {
  enterpriseSelectTarget.value = 'order'
  enterpriseSelectOpen.value = true
  getEnterpriseList()
}

function handleEnterpriseSelect(row) {
  if (row) {
    enterpriseSelectOpen.value = false
    if (enterpriseSelectTarget.value === 'order') {
      // 订单方案：选企业后打开选单弹窗
      editingPlanId.value = undefined
      orderPlanEnterprise.value = row
      orderPlanForm.value = { planName: row.enterpriseName + '订单方案', commissionRate: 0, giftAmount: 0 }
      orderGiftManuallyModified.value = false
      orderPlanQuery.value.enterpriseId = row.enterpriseId
      orderPlanQuery.value.keyword = undefined
      orderPlanQuery.value.pageNum = 1
      orderSelection.value = []
      lockedOrderIds.value = new Set()
      preShipItems.value = []
      orderPlanOpen.value = true
      orderPlanTitle.value = "新增订单方案 - " + row.enterpriseName
      loadOrderPlanList()
      return
    }
    resetPlanForm()
    planForm.value.enterpriseId = row.enterpriseId
    planForm.value.enterpriseName = row.enterpriseName
    planForm.value.planName = row.enterpriseName
    planOpen.value = true
    planTitle.value = "新增预付方案 - " + row.enterpriseName
  }
}

// ============ 新增/修改订单方案 ============
const enterpriseSelectTarget = ref('prepaid')
const orderPlanOpen = ref(false)
const orderPlanTitle = ref("")
const orderPlanLoading = ref(false)
const orderPlanEnterprise = ref(null)
const orderList = ref([])
const orderTotal = ref(0)
const orderSelection = ref([])
const orderPlanQuery = ref({ pageNum: 1, pageSize: 10, keyword: undefined, enterpriseId: undefined })
const orderPlanForm = ref({ planName: undefined, commissionRate: 0, giftAmount: 0 })
const editingPlanId = ref(undefined) // 非空表示修改订单方案模式
const lockedOrderIds = ref(new Set()) // 已退款订单ID集合（锁定选中，平账基准）
const orderGiftManuallyModified = ref(false) // 配货金额是否手动调整过（默认联动预出货货品金额合计）

const orderSelectionTotal = computed(() => {
  return orderSelection.value.reduce((sum, o) => sum + (parseFloat(o.dealAmount) || 0), 0)
})

function loadOrderPlanList() {
  orderPlanLoading.value = true
  const params = { ...orderPlanQuery.value }
  if (editingPlanId.value) {
    // 编辑模式：保留本方案已占用订单可选
    params.excludePlanId = editingPlanId.value
  }
  listOrdersForPlan(params).then(res => {
    orderList.value = res.rows || []
    orderTotal.value = res.total || 0
    orderPlanLoading.value = false
    // 回显已选订单的勾选状态
    nextTick(() => {
      const table = proxy.refs?.orderTableRef || proxy.$refs?.orderTableRef
      if (!table) return
      // 延时回勾：el-table 数据更新后有异步 watch 清空 selection，须等其稳定后再勾（快照式匹配防 selection-change 中途回写）
      setTimeout(() => {
        const toCheck = [...orderSelection.value]
        orderList.value.forEach(row => {
          const sel = toCheck.find(o => String(o.orderId) === String(row.orderId))
          if (sel) {
            // 组件层签名 toggleRowSelection(row, selected, ignoreSelectable)：第3参=ignoreSelectable（无 emitChange 参数）
            // 已退款锁定行勾选框禁用，需 ignoreSelectable 强制选中（平账基准必须在选中集合内）
            table.toggleRowSelection(row, true, true)
          }
        })
      }, 0)
    })
  }).catch(() => { orderPlanLoading.value = false })
}

function onOrderSelectionChange(selection) {
  // 已退款锁定行始终保留在选中集合（平账基准，不可被取消勾选/全选清空波及）
  const lockedIds = lockedOrderIds.value
  const ids = new Set(selection.map(o => String(o.orderId)))
  const merged = [...selection]
  orderSelection.value.forEach(o => {
    if (lockedIds.has(String(o.orderId)) && !ids.has(String(o.orderId))) {
      merged.push(o)
    }
  })
  // 补 _locked 标记（selection 传回的表格行对象不带该标记）
  orderSelection.value = merged.map(o => (
    lockedIds.has(String(o.orderId)) ? { ...o, _locked: true } : o
  ))
  // 锁定行勾选态被数据刷新波及时重新勾上（组件层第3参=ignoreSelectable，强制勾选禁用行）
  nextTick(() => {
    const table = proxy.refs?.orderTableRef || proxy.$refs?.orderTableRef
    if (!table) return
    orderList.value.forEach(row => {
      if (lockedIds.has(String(row.orderId)) && !ids.has(String(row.orderId))) {
        table.toggleRowSelection(row, true, true)
      }
    })
  })
  loadPreShipItems()
}

// ============ 预出货货品（订单品项→货品展开，可勾选/调整数量） ============
const preShipItems = ref([])
const preShipAddProductId = ref(undefined)
const preShipProductOptions = ref([])
const preShipCheckedCount = computed(() => preShipItems.value.filter(r => r._checked).length)
// 勾选的预出货货品金额合计（副单位数量×副单位价）
const preShipCheckedTotal = computed(() => preShipItems.value.filter(r => r._checked)
  .reduce((sum, r) => sum + (Number(r.qtySub) || 0) * (Number(r.specPrice) || 0), 0))

// 货品实付合计（实付分摊单价×副单位数量）；驻店/服务卡实付=服务额度，不计货品让利
const goodsPaidTotal = computed(() => preShipItems.value.filter(r => r._checked && Number(r.qtySub) > 0)
  .reduce((sum, r) => {
    const unitPrice = Number(r.consumeUnitPrice) > 0 ? Number(r.consumeUnitPrice) : Number(r.specPrice || 0)
    return sum + Number(r.qtySub || 0) * unitPrice
  }, 0))

// 已选订单实付合计（统一实付口径）
const orderSelectionPaidTotal = computed(() => {
  return orderSelection.value.reduce((sum, o) => sum + (parseFloat(o.paidAmount) || 0), 0)
})

// 配货金额默认=订单实付合计（统一实付口径），手动调整后不再联动
watch(orderSelectionPaidTotal, v => {
  if (!orderGiftManuallyModified.value) {
    orderPlanForm.value.giftAmount = Math.round(v * 100) / 100
  }
})

function loadPreShipItems() {
  const ids = orderSelection.value.map(o => o.orderId)
  if (ids.length === 0) {
    preShipItems.value = []
    return
  }
  orderItemsForPlan({ orderIds: ids.join(',') }).then(res => {
    const rows = res.data || []
    // 保留用户已调整的数量/勾选/单位状态，新增默认勾选（默认主单位）
    const old = new Map(preShipItems.value.map(r => [r.productId, r]))
    preShipItems.value = rows.map(r => {
      const prev = old.get(r.productId)
      const base = {
        ...r,
        packQty: r.packQty || 1,
        mainPrice: Number(r.mainPrice ?? r.salePrice ?? 0),
        specPrice: Number(r.specPrice ?? r.salePrice ?? 0),
        unitLabel: getUnitLabel(r.unit),
        specLabel: getSpecLabel(r.spec),
        unitType: '1',
        qtySub: Number(r.quantity) || 0, // 副单位总量（换算基准）
        quantity: +((Number(r.quantity) || 0) / (r.packQty || 1)).toFixed(2),
        salePrice: Number(r.mainPrice ?? r.salePrice ?? 0),
        _checked: true
      }
      if (prev) {
        base.unitType = prev.unitType
        base.salePrice = prev.salePrice
        base._checked = prev._checked
        base._manual = !!prev._manual
        base._manualAdd = !!prev._manualAdd
        base._saved = !!prev._saved
        // 数量默认随所选订单叠加刷新，仅手动调整过的行保留用户输入
        if (prev._manual) {
          base.qtySub = prev.qtySub
          base.quantity = prev.quantity
        }
      }
      return base
    })
    // 保留手动添加/手动调整/方案已存的货品（不在订单展开结果中的行，从旧数据提取）
    const expandIds = new Set(rows.map(r => String(r.productId)))
    const extras = [...old.values()].filter(r => !expandIds.has(String(r.productId)) && (r._manualAdd || r._manual || r._saved))
    if (extras.length > 0) {
      preShipItems.value = [...preShipItems.value, ...extras]
    }
  })
}

// 单位类型切换：数量/单价自动换算，保持副单位总量不变
function onPreShipUnitChange(row) {
  row._manual = true
  const packQty = row.packQty || 1
  if (row.unitType === '1') {
    row.quantity = Math.round((row.qtySub / packQty) * 100) / 100
    row.salePrice = row.mainPrice
  } else {
    row.quantity = row.qtySub
    row.salePrice = row.specPrice
  }
}

// 数量调整：换算回副单位总量
function onPreShipQtyChange(row) {
  row._manual = true
  const q = Number(row.quantity) || 0
  row.qtySub = row.unitType === '1' ? Math.round(q * (row.packQty || 1)) : Math.round(q)
}

function searchPreShipProduct(query) {
  listProduct({ productName: query || '', status: '0', pageNum: 1, pageSize: 20 }).then(res => {
    preShipProductOptions.value = (res.rows || []).filter(p => !preShipItems.value.some(r => String(r.productId) === String(p.productId)))
  })
}

function addPreShipItem(productId) {
  const p = preShipProductOptions.value.find(x => String(x.productId) === String(productId))
  if (p && !preShipItems.value.some(r => String(r.productId) === String(p.productId))) {
    const mainPrice = Number(p.salePrice || 0)
    const specPrice = Number(p.salePriceSpec ?? p.salePrice ?? 0)
    preShipItems.value.push({
      productId: p.productId, productName: p.productName,
      spec: p.spec, unit: p.unit,
      unitLabel: getUnitLabel(p.unit), specLabel: getSpecLabel(p.spec),
      packQty: p.packQty || 1, unitType: '1',
      qtySub: packQty, quantity: 1,
      mainPrice, specPrice, salePrice: mainPrice,
      _checked: true, _manualAdd: true
    })
  }
  preShipAddProductId.value = undefined
}

function removePreShipItem(index) {
  preShipItems.value.splice(index, 1)
}

function submitOrderPlanForm() {
  if (!orderPlanForm.value.planName) {
    proxy.$modal.msgError("方案名称不能为空")
    return
  }
  if (orderSelection.value.length === 0) {
    proxy.$modal.msgError("请选择至少一个销售订单")
    return
  }
  const checkedItems = preShipItems.value.filter(r => r._checked && Number(r.qtySub) > 0)
  if (!(parseFloat(orderPlanForm.value.giftAmount) > 0)) {
    proxy.$modal.msgError("请填写配货金额（可出货额度）")
    return
  }
  const payload = {
    enterpriseId: orderPlanQuery.value.enterpriseId,
    planName: orderPlanForm.value.planName,
    // 回款比例仅登记（选填）；配货金额=可出货额度（可与订单实付总额不一致）
    commissionRate: parseFloat(orderPlanForm.value.commissionRate) || 0,
    giftAmount: parseFloat(orderPlanForm.value.giftAmount) || 0,
    orderIds: orderSelection.value.map(o => o.orderId),
    items: checkedItems.map(r => ({
      itemId: r.itemId || undefined,
      productId: r.productId,
      productName: r.productName,
      spec: r.specLabel || r.unitLabel || '',
      quantity: Number(r.qtySub),
      salePrice: r.specPrice,
      consumeUnitPrice: r.consumeUnitPrice, // 实付分摊单价（发货消耗扣减用），手工添加行无此值按货值扣
      unitType: '2',
      packQty: r.packQty || 1
    }))
  }
  if (editingPlanId.value) {
    // 修改模式：带 planId 走编辑接口（仅草稿/已驳回可改）
    updatePlan({ ...payload, planId: editingPlanId.value }).then(() => {
      proxy.$modal.msgSuccess("订单方案修改成功")
      orderPlanOpen.value = false
      getList()
    }).catch(() => {})
  } else {
    addPlan({ ...payload, planType: '2' }).then(() => {
      proxy.$modal.msgSuccess("订单方案创建成功，已保存为草稿，请提交审核")
      orderPlanOpen.value = false
      getList()
    }).catch(() => {})
  }
}

function handleEditPlan(row) {
  if (row.planType === '2') {
    // 订单方案：打开订单方案弹窗修改（可调整订单与预出货货品）
    handleEditOrderPlan(row)
    return
  }
  giftAmountManuallyModified.value = false
  planNameManuallyModified.value = true
  remainingManuallyModified.value = false
  getPlan(row.planId).then(res => {
    // 存储恒为拆值，回载按 unitType 反换算为显示口径（'1'：数量÷packQty、单价×packQty）
    planForm.value = {
      ...res.data,
      items: (res.data.items || []).map(item => {
        const packQty = item.packQty > 0 ? item.packQty : 1
        const isMain = (item.unitType ?? '1') === '1'
        const qty = Number(item.quantity) || 0
        const price = Number(item.salePrice) || 0
        return {
          ...item,
          packQty,
          quantity: isMain ? Math.round((qty / packQty) * 10000) / 10000 : qty,
          salePrice: isMain ? Math.round(price * packQty * 100) / 100 : price,
          _mainPrice: Math.round(price * packQty * 100) / 100,
          _prevUnitType: isMain ? '1' : '2'
        }
      })
    }
    planOpen.value = true
    planTitle.value = "修改方案"
  })
}

// 修改订单方案：回填方案名称、已选订单、预出货货品
function handleEditOrderPlan(row) {
  getPlan(row.planId).then(async res => {
    const plan = res.data || {}
    editingPlanId.value = row.planId
    orderPlanEnterprise.value = { enterpriseId: plan.enterpriseId, enterpriseName: plan.enterpriseName }
    orderPlanForm.value.planName = plan.planName
    orderPlanForm.value.commissionRate = Number(plan.commissionRate) || 0
    orderPlanForm.value.giftAmount = Number(plan.giftAmount) || 0
    orderGiftManuallyModified.value = true // 修改模式保留已存配货金额，不随预出货货品联动
    orderPlanQuery.value.enterpriseId = plan.enterpriseId
    orderPlanQuery.value.keyword = undefined
    orderPlanQuery.value.pageNum = 1
    // 回填已选订单（biz_plan_order 快照 → 选单行结构）
    // 已退款订单锁定为选中态（_locked）：平账基准必须保留其关联，勾选框禁用+"退单"tag，不可取消勾选
    lockedOrderIds.value = new Set(
      (plan.orders || []).filter(o => (o.refundFlag ?? '0') === '1').map(o => String(o.orderId))
    )
    orderSelection.value = (plan.orders || []).map(o => ({
      orderId: o.orderId,
      orderNo: o.orderNo,
      customerName: o.customerName,
      storeName: o.storeName,
      packageName: o.packageName,
      dealAmount: o.orderAmount,
      paidAmount: o.paidAmount,
      owedAmount: o.owedAmount,
      _locked: (o.refundFlag ?? '0') === '1'
    }))
    // 回填预出货货品（方案明细 → 预出货行结构，quantity/salePrice 均为副单位口径；带 itemId 供增量更新）
    preShipItems.value = (plan.items || []).map(it => ({
      itemId: it.itemId,
      productId: it.productId,
      productName: it.productName,
      spec: it.spec, unit: undefined,
      unitLabel: getUnitLabel(it.product?.unit) || it.spec || '', specLabel: getSpecLabel(it.product?.spec) || it.spec || '',
      packQty: it.packQty || 1,
      unitType: '1',
      qtySub: Number(it.quantity) || 0,
      quantity: +((Number(it.quantity) || 0) / (it.packQty || 1)).toFixed(2),
      mainPrice: (Number(it.salePrice) || 0) * (it.packQty || 1),
      specPrice: Number(it.salePrice) || 0,
      salePrice: (Number(it.salePrice) || 0) * (it.packQty || 1),
      _checked: true, _saved: true
    }))
    orderPlanOpen.value = true
    orderPlanTitle.value = "修改订单方案 - " + (plan.enterpriseName || '')
    loadOrderPlanList()
  })
}

function resetPlanForm() {
  giftAmountManuallyModified.value = false
  planNameManuallyModified.value = false
  remainingManuallyModified.value = false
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
    _mainPrice: null, _prevUnitType: '1'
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
    item._prevUnitType = '1'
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
  const prevType = item._prevUnitType ?? item.unitType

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

  // 数量等量换算：保持副单位总量不变（规格/出货价/总价随单位联动）
  if (prevType !== item.unitType) {
    const q = parseFloat(item.quantity) || 0
    if (q > 0) {
      if (item.unitType === '1') {
        item.quantity = packQty > 1 ? Math.round((q / packQty) * 100) / 100 : q
      } else {
        item.quantity = Math.round(q * packQty * 100) / 100
      }
    }
  }
  item._prevUnitType = item.unitType

  onItemQuantityChange(index)
}

function onItemQuantityChange(index) {
  const item = planForm.value.items[index]
  item.amount = (parseFloat(item.salePrice) || 0) * (parseFloat(item.quantity) || 0)
}

function submitPlanForm() {
  proxy.$refs["planRef"].validate(valid => {
    if (valid) {
      if (remainingManuallyModified.value && !String(planForm.value.adjustReason || '').trim()) {
        proxy.$modal.msgError('手工调整剩余金额必须填写调整原因')
        return
      }
      const payload = { ...planForm.value }
      if (!remainingManuallyModified.value) {
        // 未手工调整时不传剩余金额，由后端按 配货金额−已出货金额 自动计算
        delete payload.remainingAmount
        delete payload.adjustReason
      }
      if (planForm.value.planId != undefined) {
        updatePlan(payload).then(() => { proxy.$modal.msgSuccess("修改成功"); planOpen.value = false; getList() })
      } else {
        addPlan({ ...payload, planType: '1' }).then(() => { proxy.$modal.msgSuccess("新增成功"); planOpen.value = false; getList() })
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

// 财务关闭审核：方案回已驳回，可修改后重新提交审核
function handleCloseAudit(row) {
  proxy.$modal.confirm('确认关闭方案"' + row.planName + '"的审核？关闭后回到已驳回状态，可修改后重新提交审核。').then(() => {
    return closeAuditPlan(row.planId)
  }).then(() => {
    proxy.$modal.msgSuccess("已关闭审核，方案可修改后重新提交")
    getList()
  }).catch(() => {})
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
    detailUnitMode.value = '1'
    planDetailOpen.value = true
    // 懒加载额度变动流水（铁律2：变动走流水，剩余靠汇总）
    planLedgerRows.value = []
    planLedgerLoading.value = true
    listPlanLedger(row.planId).then(r2 => {
      planLedgerRows.value = r2.data ?? []
    }).finally(() => {
      planLedgerLoading.value = false
    })
  })
}

// ============ 方案额度变动流水 ============
const planLedgerRows = ref([])
const planLedgerLoading = ref(false)
function ledgerTypeName(t) {
  const map = { '1': '发货消耗', '2': '操作消耗', '3': '出库回滚', '4': '操作回滚', '5': '退款回收', '6': '手工调整', '7': '剩余额度处理' }
  return map[String(t)] || '其他'
}
function ledgerTagType(t) {
  const map = { '1': 'primary', '2': 'warning', '3': 'success', '4': 'success', '5': 'danger', '6': 'info', '7': 'info' }
  return map[String(t)] || 'info'
}

// ============ 方案出货：选择本次出货数量，提交后在进销存-出库管理生成「方案出库」出库单 ============
const shipOpen = ref(false)
const shipPlanId = ref(undefined)

function handleShipPlan(row) {
  shipPlanId.value = row.planId
  shipOpen.value = true
}

// 出货单已生成：出库操作人只需在进销存-出库管理完成 确认出库→发货→收货
function onShipSuccess(stockOut) {
  proxy.$modal.msgSuccess((stockOut?.stockOutNo ? '出货单 ' + stockOut.stockOutNo + ' 已生成' : '出货成功') + '，可到进销存-出库管理完成确认出库、发货、收货')
  getList()
}

searchEnterpriseOptions('')
getList()
</script>
