<template>
  <div class="app-container">
    <el-tabs v-model="queryParams.prepareType" @tab-change="handleQuery" style="margin-bottom: 12px">
      <el-tab-pane label="全部" name="" />
      <el-tab-pane label="订单备货" name="order" />
      <el-tab-pane label="方案备货" name="plan" />
    </el-tabs>
    <el-form :model="queryParams" ref="queryRef" :inline="true" v-show="showSearch">
      <el-form-item label="企业名称" prop="enterpriseId">
        <el-select v-model="queryParams.enterpriseId" filterable remote :remote-method="searchEnterpriseList" :loading="enterpriseLoading" placeholder="请选择企业" clearable style="width: 200px" @change="handleEnterpriseChange">
          <el-option v-for="item in enterpriseOptions" :key="item.enterpriseId" :label="item.enterpriseName" :value="item.enterpriseId" />
        </el-select>
      </el-form-item>
      <el-form-item label="门店名称" prop="storeId">
        <el-select v-model="queryParams.storeId" filterable remote :remote-method="searchStoreList" :loading="storeLoading" placeholder="请选择门店" clearable style="width: 200px">
          <el-option v-for="item in storeOptions" :key="item.storeId" :label="item.storeName" :value="item.storeId" />
        </el-select>
      </el-form-item>
      <el-form-item label="备货编号" prop="prepareNo">
        <el-input v-model="queryParams.prepareNo" placeholder="请输入备货编号" clearable style="width: 160px" @keyup.enter="handleQuery" />
      </el-form-item>
      <el-form-item label="状态" prop="status">
        <el-select v-model="queryParams.status" placeholder="请选择状态" clearable style="width: 160px">
          <el-option v-for="dict in biz_stock_prepare_status" :key="dict.value" :label="dict.label" :value="dict.value" />
        </el-select>
      </el-form-item>
      <el-form-item label="审核状态" prop="auditStatus" v-if="queryParams.prepareType !== 'plan'">
        <el-select v-model="queryParams.auditStatus" placeholder="请选择审核状态" clearable style="width: 160px">
          <el-option v-for="dict in biz_prepare_audit_status" :key="dict.value" :label="dict.label" :value="dict.value" />
        </el-select>
      </el-form-item>
      <el-form-item>
        <el-button type="primary" icon="Search" @click="handleQuery">搜索</el-button>
        <el-button icon="Refresh" @click="resetQuery">重置</el-button>
      </el-form-item>
    </el-form>

    <el-row :gutter="10" class="mb8">
      <el-col :span="1.5">
        <el-button type="primary" plain icon="Box" @click="handleOpenStockPrepare" v-hasPermi="['business:plan:edit']">方案备货</el-button>
      </el-col>
      <el-col :span="1.5">
        <el-button type="success" plain icon="ShoppingCart" @click="handleOpenOrderPrepare">订单备货</el-button>
      </el-col>
      <el-col :span="1.5">
        <el-button type="warning" plain icon="Download" @click="handleExport" v-hasPermi="['business:stockPrepare:export']">导出</el-button>
      </el-col>
      <right-toolbar v-model:showSearch="showSearch" @queryTable="getList" />
    </el-row>

    <el-table v-loading="loading" :data="stockPrepareList">
      <el-table-column label="企业名称" prop="enterpriseName" min-width="140" show-overflow-tooltip />
      <el-table-column label="来源" min-width="140" align="center">
        <template #default="scope">
          <span v-if="scope.row.planId" class="link-type" @click="viewPlan(scope.row)">{{ scope.row.planNo }}</span>
          <span v-else>订单备货</span>
        </template>
      </el-table-column>
      <el-table-column label="门店名称" prop="storeName" min-width="120" show-overflow-tooltip />
      <el-table-column label="备货进度" min-width="100" align="center">
        <template #default="scope">
          {{ scope.row.prepareProgress || '-' }}
        </template>
      </el-table-column>
      <el-table-column label="货品种类数" min-width="100" align="center">
        <template #default="scope">
          {{ scope.row.productCount || 0 }}
        </template>
      </el-table-column>
      <el-table-column label="总数量（整）" min-width="130" align="center">
        <template #default="scope">
          {{ calcMainTotalQty(scope.row.items, 'quantity') }}
        </template>
      </el-table-column>
      <el-table-column label="总金额" prop="totalAmount" min-width="110" align="right">
        <template #default="scope">
          ¥{{ scope.row.totalAmount }}
        </template>
      </el-table-column>
      <el-table-column label="已出库数量（整）" min-width="140" align="center">
        <template #default="scope">
          {{ calcMainTotalQty(scope.row.items, 'shippedQuantity') }}
        </template>
      </el-table-column>
      <el-table-column label="已出库金额" prop="shippedAmount" min-width="110" align="right">
        <template #default="scope">
          ¥{{ scope.row.shippedAmount }}
        </template>
      </el-table-column>
      <el-table-column label="待出库数量（整）" min-width="140" align="center">
        <template #default="scope">
          {{ calcMainTotalQty(scope.row.items, 'remainingQuantity') }}
        </template>
      </el-table-column>
      <el-table-column label="待出库金额" prop="pendingAmount" min-width="110" align="right">
        <template #default="scope">
          ¥{{ scope.row.pendingAmount }}
        </template>
      </el-table-column>
      <el-table-column label="状态" prop="status" min-width="90" align="center">
        <template #default="scope">
          <dict-tag :options="biz_stock_prepare_status" :value="scope.row.status" />
        </template>
      </el-table-column>
      <el-table-column label="审核状态" min-width="100" align="center">
        <template #default="scope">
          <dict-tag v-if="scope.row.auditStatus && scope.row.auditStatus !== '0'" :options="biz_prepare_audit_status" :value="scope.row.auditStatus" />
          <span v-else>-</span>
        </template>
      </el-table-column>
      <el-table-column label="操作" width="300" align="center" fixed="right">
        <template #default="scope">
          <el-button link type="primary" icon="View" @click="handleDetail(scope.row)">详情</el-button>
          <el-button link type="primary" icon="Edit" @click="scope.row.planId ? handleEditPlanPrepare(scope.row) : handleEditProducts(scope.row)" v-if="scope.row.status === '0' && scope.row.auditStatus === '0'" v-hasPermi="['business:stockPrepare:edit']">编辑</el-button>
          <el-button link type="primary" icon="Promotion" @click="handleSubmit(scope.row)" v-if="scope.row.status === '0' && scope.row.auditStatus === '0'" v-hasPermi="['business:stockPrepare:edit']">提交审核</el-button>
          <el-button link type="warning" icon="Stamp" @click="handleEnterpriseAudit(scope.row)" v-if="scope.row.status === '0' && scope.row.auditStatus === '1'" v-hasPermi="['business:stockPrepare:enterpriseAudit']">企业审核</el-button>
          <el-button link type="warning" icon="Stamp" @click="handleFinanceAudit(scope.row)" v-if="scope.row.status === '0' && scope.row.auditStatus === '3'" v-hasPermi="['business:stockPrepare:financeAudit']">财务审核</el-button>
          <el-button link type="primary" icon="Sell" @click="handleStockOut(scope.row)" v-if="scope.row.status !== '2' && scope.row.status !== '3' && scope.row.auditStatus === '4'" v-hasPermi="['business:stockPrepare:createStockOut']">出库</el-button>
          <el-button link type="danger" icon="CircleClose" @click="handleCancel(scope.row)" v-if="scope.row.status === '0' && scope.row.auditStatus === '0'" v-hasPermi="['business:stockPrepare:edit']">取消</el-button>
          <el-button link type="danger" icon="Delete" @click="handleDelete(scope.row)" v-if="scope.row.status === '3'" v-hasPermi="['business:stockPrepare:remove']">删除</el-button>
        </template>
      </el-table-column>
    </el-table>

    <pagination v-show="total > 0" :total="total" v-model:page="queryParams.pageNum" v-model:limit="queryParams.pageSize" @pagination="getList" />

    <el-dialog title="备货详情" v-model="detailOpen" width="1500px" append-to-body>
      <el-alert v-if="!detailData.planId && Number(detailData.totalDebtAmount) > 0" type="warning" :closable="false" style="margin-bottom: 8px"
        :title="'当前勾选订单存在未结清欠款合计 ' + detailData.totalDebtAmount + ' 元，涉及货品约 ' + (detailData.debtAffectQuantity || 0) + ' 支，请确认实际发货数量'" />
      <div v-if="!detailData.planId && detailData.auditStatus === '0' && detailData.status === '0'" style="margin-bottom: 12px">
        <el-button type="warning" plain icon="Scissor" @click="handleDebtAdjust('ratio')">按欠款比例扣减</el-button>
        <el-button type="danger" plain icon="CircleClose" @click="handleDebtAdjust('no_ship')">欠款订单整单不发</el-button>
        <el-button type="success" plain icon="Promotion" @click="handleDebtAdjust('ship_all')">忽略全部照发</el-button>
      </div>
      <el-descriptions :column="4" border size="small" style="margin-bottom: 12px">
        <el-descriptions-item label="备货单号">{{ detailData.prepareNo }}</el-descriptions-item>
        <el-descriptions-item label="企业名称">{{ detailData.enterpriseName }}</el-descriptions-item>
        <el-descriptions-item label="审核状态">
          <dict-tag v-if="detailData.auditStatus" :options="biz_prepare_audit_status" :value="detailData.auditStatus" />
          <span v-else>-</span>
        </el-descriptions-item>
        <el-descriptions-item label="出库状态">
          <dict-tag :options="biz_stock_prepare_status" :value="detailData.status" />
        </el-descriptions-item>
        <el-descriptions-item label="涉及门店数">{{ detailData.storeCount || 0 }}</el-descriptions-item>
        <el-descriptions-item label="涉及订单数">{{ detailData.orderCount || 0 }}</el-descriptions-item>
        <el-descriptions-item label="理论总数量（拆）">{{ detailData.totalQuantity || 0 }}</el-descriptions-item>
        <el-descriptions-item label="实际发货总数（拆）">{{ detailData.totalActualQuantity || 0 }}</el-descriptions-item>
        <el-descriptions-item label="欠款汇总金额">
          <span :style="{ color: Number(detailData.totalDebtAmount) > 0 ? '#f56c6c' : '' }">¥{{ detailData.totalDebtAmount || 0 }}</span>
        </el-descriptions-item>
        <el-descriptions-item label="欠款对应货品数">{{ detailData.debtAffectQuantity || 0 }}</el-descriptions-item>
        <el-descriptions-item label="企业审核人">{{ detailData.enterpriseApproverName || '-' }}</el-descriptions-item>
        <el-descriptions-item label="企业审核时间">{{ detailData.enterpriseApprovedAt || '-' }}</el-descriptions-item>
        <el-descriptions-item label="财务审核人">{{ detailData.financeApproverName || '-' }}</el-descriptions-item>
        <el-descriptions-item label="财务审核时间">{{ detailData.financeApprovedAt || '-' }}</el-descriptions-item>
        <el-descriptions-item :label="detailData.planId ? '调整原因' : '欠款处理决策'" :span="2" v-if="detailData.adjustReason">
          <span style="color: #e6a23c;">{{ detailData.adjustReason }}</span>
        </el-descriptions-item>
        <el-descriptions-item label="企业驳回原因" :span="2" v-if="detailData.enterpriseRejectReason">
          <span style="color: #f56c6c;">{{ detailData.enterpriseRejectReason }}</span>
        </el-descriptions-item>
        <el-descriptions-item label="财务驳回原因" :span="2" v-if="detailData.financeRejectReason">
          <span style="color: #f56c6c;">{{ detailData.financeRejectReason }}</span>
        </el-descriptions-item>
      </el-descriptions>
      <el-tabs v-model="detailActiveTab">
        <el-tab-pane label="库存明细" name="items">
          <el-table :data="detailData.items" border size="small">
            <el-table-column type="expand">
              <template #default="scope">
                <div style="padding: 8px 24px; color: #606266; font-size: 13px;">
                  <div v-if="scope.row.adjustReason">调整原因：{{ scope.row.adjustReason }}</div>
                  <div v-else style="color: #909399;">无调整（理论数量=实际数量）</div>
                </div>
              </template>
            </el-table-column>
            <el-table-column label="货品名称" prop="productName" min-width="140" />
            <el-table-column label="单位(整)" min-width="80" align="center">
              <template #default="scope">
                <dict-tag :options="biz_product_unit" :value="scope.row.unit" />
              </template>
            </el-table-column>
            <el-table-column label="规格(拆)" min-width="80" align="center">
              <template #default="scope">
                <dict-tag :options="biz_product_spec" :value="scope.row.spec" />
              </template>
            </el-table-column>
            <el-table-column label="换算" min-width="120" align="center">
              <template #default="scope">
                <span v-if="scope.row.packQty > 1">1{{ getUnitLabel(scope.row.unit) }}={{ scope.row.packQty }}{{ getSpecLabel(scope.row.spec) }}</span>
                <span v-else>-</span>
              </template>
            </el-table-column>
            <el-table-column label="出货价(整)" prop="mainSalePrice" min-width="100" align="right" />
            <el-table-column label="出货价(拆)" prop="salePriceSpec" min-width="100" align="right" />
            <el-table-column label="理论数量（拆）" min-width="110" align="center">
              <template #default="scope">
                {{ scope.row.theoryQuantity ?? scope.row.quantity }}
              </template>
            </el-table-column>
            <el-table-column label="实际数量（拆）" min-width="110" align="center">
              <template #default="scope">
                {{ scope.row.actualQuantity ?? scope.row.quantity }}
              </template>
            </el-table-column>
            <el-table-column label="差异数量（拆）" min-width="110" align="center">
              <template #default="scope">
                <span :style="{ color: calcItemDiff(scope.row) !== 0 ? '#f56c6c' : '' }">{{ calcItemDiff(scope.row) }}</span>
              </template>
            </el-table-column>
            <el-table-column label="金额" prop="amount" min-width="100" align="right" />
            <el-table-column label="已出库（拆）" min-width="110" align="center">
              <template #default="scope">
                {{ scope.row.shippedQuantity }}
              </template>
            </el-table-column>
            <el-table-column label="待出库（拆）" min-width="110" align="center">
              <template #default="scope">
                {{ scope.row.remainingQuantity }}
              </template>
            </el-table-column>
            <el-table-column label="待出库金额" prop="remainingAmount" min-width="100" align="right" />
          </el-table>
        </el-tab-pane>
        <el-tab-pane :label="detailData.planId ? '关联方案' : '关联订单'" name="orders">
          <el-descriptions v-if="detailData.planId" :column="2" border size="small">
            <el-descriptions-item label="方案编号">{{ detailData.planNo }}</el-descriptions-item>
            <el-descriptions-item label="方案名称">{{ detailData.planName }}</el-descriptions-item>
            <el-descriptions-item label="方案金额">¥{{ detailData.planAmount || 0 }}</el-descriptions-item>
            <el-descriptions-item label="配赠金额">¥{{ detailData.giftAmount || 0 }}</el-descriptions-item>
            <el-descriptions-item label="已出库金额">¥{{ detailData.shippedAmount || 0 }}</el-descriptions-item>
            <el-descriptions-item label="剩余可备金额">¥{{ detailData.remainingAmount || 0 }}</el-descriptions-item>
          </el-descriptions>
          <template v-else>
            <div style="margin-bottom: 8px; color: #606266; font-size: 13px;">
              金额合计：订单 <b>¥{{ orderSnapshotSum('orderAmount') }}</b>，现金 <b style="color: #67c23a;">¥{{ orderSnapshotSum('cashAmount') }}</b>，耗卡 <b style="color: #e6a23c;">¥{{ orderSnapshotSum('consumedAmount') }}</b>，赠送 <b style="color: #909399;">¥{{ orderSnapshotSum('giftAmount') }}</b>，欠款 <b style="color: #f56c6c;">¥{{ orderSnapshotSum('debtAmount') }}</b>
            </div>
            <el-table :data="detailData.orders" border size="small">
              <el-table-column type="expand">
                <template #default="scope">
                  <div style="padding: 8px 24px;">
                    <div style="margin-bottom: 6px; color: #606266; font-weight: bold;">套餐品项明细</div>
                    <el-table :data="scope.row.orderItems" border size="small">
                      <el-table-column label="品项名称" prop="productName" min-width="140" />
                      <el-table-column label="数量" prop="quantity" min-width="70" align="center" />
                      <el-table-column label="单次价" prop="unitPrice" min-width="90" align="right" />
                      <el-table-column label="成交金额" prop="dealAmount" min-width="90" align="right" />
                      <el-table-column label="实付金额" prop="paidAmount" min-width="90" align="right" />
                      <el-table-column label="欠款金额" prop="owedAmount" min-width="90" align="right" />
                    </el-table>
                  </div>
                </template>
              </el-table-column>
              <el-table-column label="订单编号" prop="orderNo" min-width="150" />
              <el-table-column label="客户姓名" prop="customerName" min-width="90" />
              <el-table-column label="门店名称" prop="storeName" min-width="100" show-overflow-tooltip />
              <el-table-column label="套餐名称" prop="packageName" min-width="110" show-overflow-tooltip />
              <el-table-column label="订单金额" prop="orderAmount" min-width="90" align="right" />
              <el-table-column label="现金" prop="cashAmount" min-width="80" align="right" />
              <el-table-column label="耗卡" prop="consumedAmount" min-width="80" align="right" />
              <el-table-column label="赠送" prop="giftAmount" min-width="80" align="right" />
              <el-table-column label="欠款" prop="debtAmount" min-width="80" align="right" />
              <el-table-column label="订单状态" prop="orderStatus" min-width="90" align="center">
                <template #default="scope">
                  <el-tag v-if="scope.row.orderStatusSnapshot === '5'" type="danger" size="small">已退单</el-tag>
                  <span v-else>{{ scope.row.orderStatus === '2' ? '已完成' : scope.row.orderStatus === '5' ? '已退款' : '-' }}</span>
                </template>
              </el-table-column>
              <el-table-column label="开单员工" prop="creatorUserName" min-width="90" />
              <el-table-column label="创建时间" prop="createTime" min-width="150" />
            </el-table>
          </template>
        </el-tab-pane>
      </el-tabs>
    </el-dialog>

    <el-dialog title="统一出货" v-model="stockOutOpen" width="1200px" append-to-body>
      <el-form label-width="100px" style="margin-bottom: 12px">
        <el-form-item label="出库仓库">
          <el-select v-model="stockOutWarehouseId" placeholder="请选择仓库" style="width: 240px" :disabled="warehouseList.length === 0">
            <el-option v-for="w in warehouseList" :key="w.warehouseId" :label="w.warehouseName" :value="w.warehouseId" />
          </el-select>
          <span v-if="warehouseList.length === 0" style="margin-left: 12px; color: #f56c6c; font-size: 12px;">您没有仓库权限，请联系管理员分配仓库后再出库</span>
        </el-form-item>
      </el-form>
      <el-table ref="stockOutTableRef" :data="stockOutDetails" border size="small">
        <el-table-column label="货品名称" prop="productName" min-width="140" />
        <el-table-column label="单位类型" min-width="120" align="center">
          <template #default="scope">
            <el-select v-model="scope.row.unitType" @change="onStockOutUnitTypeChange(scope.$index)" style="width: 100%">
              <el-option label="主单位(整)" value="1" />
              <el-option label="副单位(拆)" value="2" />
            </el-select>
          </template>
        </el-table-column>
        <el-table-column label="换算/库存" min-width="140" align="center">
          <template #default="scope">
            <div v-if="scope.row.packQty > 1" style="color: #909399; font-size: 12px;">
              <div>1{{ getUnitLabel(scope.row.unit) }}={{ scope.row.packQty }}{{ getSpecLabel(scope.row.spec) }}</div>
              <div style="color: #67c23a;">待出库: {{ scope.row.remainingQuantity }}{{ getSpecLabel(scope.row.spec) }}</div>
            </div>
            <div v-else style="color: #67c23a; font-size: 12px;">待出库: {{ scope.row.remainingQuantity }}{{ getSpecLabel(scope.row.spec) }}</div>
          </template>
        </el-table-column>
        <el-table-column label="数量" min-width="140" align="center">
          <template #default="scope">
            <el-input-number v-model="scope.row.outQuantity" :min="0" :max="getStockOutMaxQty(scope.row)" size="small" style="width: 100%" @change="calcStockOutAmount(scope.$index)" />
          </template>
        </el-table-column>
        <el-table-column label="规格" min-width="80" align="center">
          <template #default="scope">
            <span>{{ scope.row.unitType === '1' ? getUnitLabel(scope.row.unit) : getSpecLabel(scope.row.spec) }}</span>
          </template>
        </el-table-column>
        <el-table-column label="出货单价" min-width="120" align="center">
          <template #default="scope">
            <span>{{ Number(scope.row.outSalePrice || 0).toFixed(2) }}</span>
          </template>
        </el-table-column>
        <el-table-column label="金额" min-width="100" align="right">
          <template #default="scope">
            {{ scope.row.outAmount }}
          </template>
        </el-table-column>
      </el-table>
      <div style="margin-top: 16px; text-align: right; font-size: 14px;">
        <span>本次出库总数量：<b>{{ stockOutTotalDisplayQty }}</b></span>
        <span style="margin-left: 24px;">本次出库总金额：<b>¥{{ stockOutTotalAmount }}</b></span>
      </div>
      <template #footer>
        <el-button type="primary" :loading="stockOutSubmitting" @click="submitStockOut">确 定</el-button>
        <el-button @click="stockOutOpen = false">取 消</el-button>
      </template>
    </el-dialog>

    <!-- 方案备货对话框 -->
    <el-dialog title="方案备货" v-model="stockPrepareOpen" width="900px" append-to-body>
      <el-form :inline="true" :model="planQueryParams" style="margin-bottom: 12px">
        <el-form-item label="企业名称">
          <el-input v-model="planQueryParams.enterpriseName" placeholder="请输入企业名称" clearable style="width: 180px" @keyup.enter="handlePlanQuery" />
        </el-form-item>
        <el-form-item label="方案名称">
          <el-input v-model="planQueryParams.planName" placeholder="请输入方案名称" clearable style="width: 180px" @keyup.enter="handlePlanQuery" />
        </el-form-item>
        <el-form-item>
          <el-button type="primary" icon="Search" @click="handlePlanQuery">搜索</el-button>
          <el-button icon="Refresh" @click="resetPlanQuery">重置</el-button>
        </el-form-item>
      </el-form>
      <el-table v-loading="planLoading" :data="planOptions" size="small" highlight-current-row @current-change="onPlanRowSelect">
        <el-table-column label="选择" width="55" align="center">
          <template #default="scope">
            <el-radio v-model="stockPreparePlanId" :value="scope.row.planId">&nbsp;</el-radio>
          </template>
        </el-table-column>
        <el-table-column label="企业名称" prop="enterpriseName" min-width="140" show-overflow-tooltip />
        <el-table-column label="方案名称" prop="planName" min-width="140" show-overflow-tooltip />
        <el-table-column label="方案编号" prop="planNo" min-width="120" />
        <el-table-column label="配赠金额" prop="giftAmount" min-width="100" align="right" />
        <el-table-column label="审核状态" min-width="90" align="center">
          <template #default>
            <el-tag type="success" size="small">已审核</el-tag>
          </template>
        </el-table-column>
      </el-table>
      <pagination v-show="planTotal > 0" :total="planTotal" v-model:page="planQueryParams.pageNum" v-model:limit="planQueryParams.pageSize" @pagination="searchPlanList" />
      <div style="margin-top: 16px">
      <div v-if="stockPrepareItems.length > 0">
        <el-table :data="stockPrepareItems" border size="small">
          <el-table-column label="货品名称" prop="productName" min-width="120" />
          <el-table-column label="单位类型" min-width="120">
            <template #default="scope">
              <el-select v-model="scope.row.unitType" @change="onStockPreparePlanUnitTypeChange(scope.$index)" style="width: 100%">
                <el-option label="主单位(整)" value="1" />
                <el-option label="副单位(拆)" value="2" />
              </el-select>
            </template>
          </el-table-column>
          <el-table-column label="换算/剩余" min-width="160" align="center">
            <template #default="scope">
              <div v-if="scope.row.packQty > 1" style="color: #909399; font-size: 12px;">
                <div>1{{ getUnitLabel(scope.row.unit) }}={{ scope.row.packQty }}{{ getSpecLabel(scope.row.specKey) }}</div>
                <div style="color: #67c23a;">剩余: {{ formatRemainingDisplay(scope.row) }}</div>
              </div>
              <div v-else style="color: #67c23a; font-size: 12px;">剩余: {{ scope.row.remainingQuantity }}{{ getSpecLabel(scope.row.specKey) }}</div>
            </template>
          </el-table-column>
          <el-table-column label="规格" min-width="80" align="center">
            <template #default="scope">
              <span>{{ scope.row.unitType === '1' ? getUnitLabel(scope.row.unit) : getSpecLabel(scope.row.specKey) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="出货价" prop="salePrice" min-width="90" align="right" />
          <el-table-column label="本次备货数量" min-width="140" align="center">
            <template #default="scope">
              <el-input-number v-model="scope.row.quantity" :min="0" :max="scope.row.displayMaxQuantity" controls-position="right" size="small" style="width: 120px" @change="onStockPrepareQuantityChange" />
            </template>
          </el-table-column>
          <el-table-column label="总价" min-width="100" align="right">
            <template #default="scope">
              {{ ((scope.row.salePrice || 0) * (scope.row.quantity || 0)).toFixed(2) }}
            </template>
          </el-table-column>
        </el-table>
      </div>
      <div v-if="stockPreparePlanId" style="margin-top: 16px;">
        <el-button type="primary" icon="Plus" @click="addStockPrepareManualItem">添加货品</el-button>
        <el-table :data="stockPrepareManualItems" border size="small" style="margin-top: 10px" v-if="stockPrepareManualItems.length > 0">
          <el-table-column label="货品名称" min-width="130">
            <template #default="scope">
              <el-select v-model="scope.row.productId" placeholder="选择货品" filterable remote :remote-method="searchProduct" @focus="() => searchProduct('')" @change="(val) => onStockPrepareProductSelect(scope.$index, val)" style="width: 100%">
                <el-option v-for="p in productOptions" :key="p.productId" :label="p.productName" :value="p.productId" />
              </el-select>
            </template>
          </el-table-column>
          <el-table-column label="单位类型" min-width="120">
            <template #default="scope">
              <el-select v-model="scope.row.unitType" @change="onStockPrepareUnitTypeChange(scope.$index)" style="width: 100%">
                <el-option label="主单位(整)" value="1" />
                <el-option label="副单位(拆)" value="2" />
              </el-select>
            </template>
          </el-table-column>
          <el-table-column label="换算/剩余" min-width="160" align="center">
            <template #default="scope">
              <div v-if="scope.row.packQty > 1" style="color: #909399; font-size: 12px;">
                <div>1{{ getUnitLabel(scope.row.unit) }}={{ scope.row.packQty }}{{ getSpecLabel(scope.row.specKey) }}</div>
                <div style="color: #67c23a;">剩余: 不限</div>
              </div>
              <div v-else style="color: #67c23a; font-size: 12px;">剩余: 不限</div>
            </template>
          </el-table-column>
          <el-table-column label="规格" min-width="80" align="center">
            <template #default="scope">
              <span>{{ scope.row.unitType === '1' ? getUnitLabel(scope.row.unit) : getSpecLabel(scope.row.specKey) }}</span>
            </template>
          </el-table-column>
          <el-table-column label="出货价" prop="salePrice" min-width="90" align="right" />
          <el-table-column label="本次备货数量" min-width="140" align="center">
            <template #default="scope">
              <el-input-number v-model="scope.row.quantity" :min="0" controls-position="right" size="small" style="width: 120px" @change="onStockPrepareManualQuantityChange(scope.$index)" />
            </template>
          </el-table-column>
          <el-table-column label="总价" min-width="100" align="right">
            <template #default="scope">
              {{ ((scope.row.salePrice || 0) * (scope.row.quantity || 0)).toFixed(2) }}
            </template>
          </el-table-column>
          <el-table-column label="操作" width="60" align="center">
            <template #default="scope">
              <el-button link type="danger" icon="Delete" @click="stockPrepareManualItems.splice(scope.$index, 1)" />
            </template>
          </el-table-column>
        </el-table>
      </div>
      <el-descriptions :column="2" border size="small" v-if="stockPreparePlan">
        <el-descriptions-item label="方案配赠金额">¥{{ stockPreparePlan?.giftAmount || 0 }}</el-descriptions-item>
        <el-descriptions-item label="已出库金额">¥{{ stockPrepareShippedAmount || 0 }}</el-descriptions-item>
        <el-descriptions-item label="备货中金额">¥{{ stockPrepareActiveAmount || 0 }}</el-descriptions-item>
        <el-descriptions-item label="剩余可备货金额">
          <span :style="{ color: stockPrepareRemainingAmount < 0 ? '#f56c6c' : '#67c23a' }">¥{{ stockPrepareRemainingAmount.toFixed(2) }}</span>
        </el-descriptions-item>
        <el-descriptions-item label="剩余预付款">
          <span style="color: #e6a23c;">¥{{ stockPrepareRemainingPrepaid.toFixed(2) }}（{{ stockPreparePlan?.commissionRate || 0 }}%折扣）</span>
        </el-descriptions-item>
      </el-descriptions>
      </div>
      <template #footer>
        <el-button type="primary" @click="submitStockPrepare" :loading="stockPrepareSubmitting">确认备货</el-button>
        <el-button @click="stockPrepareOpen = false">取 消</el-button>
      </template>
    </el-dialog>

    <!-- 订单备货对话框 -->
    <el-dialog :title="orderPrepareEditId ? '调整关联订单' : '订单备货'" v-model="orderPrepareOpen" width="1100px" append-to-body @closed="orderPrepareEditId = undefined">
      <el-form :inline="true" :model="orderQueryParams" style="margin-bottom: 12px">
        <el-form-item label="企业">
          <el-select v-model="orderQueryParams.enterpriseId" filterable remote :remote-method="searchOrderEnterpriseList" :loading="orderEnterpriseLoading" placeholder="请选择企业" clearable style="width: 180px" @change="handleOrderEnterpriseChange">
            <el-option v-for="item in orderEnterpriseOptions" :key="item.enterpriseId" :label="item.enterpriseName" :value="item.enterpriseId" />
          </el-select>
        </el-form-item>
        <el-form-item label="门店">
          <el-select v-model="orderQueryParams.storeId" filterable remote :remote-method="searchOrderStoreList" :loading="orderStoreLoading" placeholder="请选择门店" clearable style="width: 160px">
            <el-option v-for="item in orderStoreOptions" :key="item.storeId" :label="item.storeName" :value="item.storeId" />
          </el-select>
        </el-form-item>
        <el-form-item label="下单时间">
          <el-date-picker v-model="orderQueryParams.dateRange" type="daterange" value-format="YYYY-MM-DD" range-separator="至" start-placeholder="开始日期" end-placeholder="结束日期" style="width: 240px" />
        </el-form-item>
        <el-form-item label="订单编号">
          <el-input v-model="orderQueryParams.orderNo" placeholder="请输入" clearable style="width: 150px" @keyup.enter="handleOrderQuery" />
        </el-form-item>
        <el-form-item label="客户名称">
          <el-input v-model="orderQueryParams.customerName" placeholder="请输入" clearable style="width: 130px" @keyup.enter="handleOrderQuery" />
        </el-form-item>
        <el-form-item>
          <el-button type="primary" icon="Search" @click="handleOrderQuery">搜索</el-button>
          <el-button icon="Refresh" @click="resetOrderQuery">重置</el-button>
        </el-form-item>
      </el-form>
      <el-table v-loading="orderLoading" :data="orderList" size="small" @selection-change="handleOrderSelectionChange" ref="orderTableRef" row-key="orderId">
        <el-table-column type="selection" width="45" :selectable="canSelectOrder" reserve-selection />
        <el-table-column label="订单编号" prop="orderNo" min-width="140" />
        <el-table-column label="企业" prop="enterpriseName" min-width="110" show-overflow-tooltip />
        <el-table-column label="门店" prop="storeName" min-width="110" show-overflow-tooltip />
        <el-table-column label="顾客" prop="customerName" min-width="90" show-overflow-tooltip />
        <el-table-column label="套餐" prop="packageName" min-width="110" show-overflow-tooltip>
          <template #default="scope">
            {{ scope.row.packageName || '-' }}
          </template>
        </el-table-column>
        <el-table-column label="金额" prop="dealAmount" min-width="90" align="right" />
        <el-table-column label="备货状态" min-width="80" align="center">
          <template #default="scope">
            <el-tag v-if="scope.row.prepareStatus === '1'" type="info" size="small">已备货</el-tag>
            <el-tag v-else type="success" size="small">未备货</el-tag>
          </template>
        </el-table-column>
        <el-table-column label="下单时间" prop="createTime" min-width="160" />
      </el-table>
      <pagination v-show="orderTotal > 0" :total="orderTotal" v-model:page="orderQueryParams.pageNum" v-model:limit="orderQueryParams.pageSize" @pagination="getOrderList" />
      <template #footer>
        <div style="text-align: right">
          <span style="float: left; line-height: 32px; color: #909399;">
            已选 {{ selectedOrderIds.length }} 单
            <template v-if="orderPrepareEditId">（含原关联订单，调整后重新汇总）</template>
          </span>
          <el-button @click="orderPrepareOpen = false">取 消</el-button>
          <el-button v-if="orderPrepareEditId" type="primary" :disabled="selectedOrderIds.length === 0" :loading="batchPrepareLoading" @click="handleUpdateOrders">确认调整</el-button>
          <el-button v-else type="primary" :disabled="selectedOrderIds.length === 0" :loading="batchPrepareLoading" @click="handleBatchPrepare">生成备货单</el-button>
        </div>
      </template>
    </el-dialog>

    <!-- 编辑备货货品对话框（草稿状态） -->
    <el-dialog title="编辑备货货品" v-model="editProductsOpen" width="1000px" append-to-body>
      <el-alert type="info" :closable="false" style="margin-bottom: 12px"
        title="理论数量由订单套餐自动汇总（只读）；实际数量为发货数量，可调整但不能超过理论数量；调整后请填写调整原因。" />
      <el-table :data="editProductsItems" border size="small">
        <el-table-column label="货品名称" prop="productName" min-width="140" />
        <el-table-column label="单位(整)" min-width="70" align="center">
          <template #default="scope">
            <dict-tag :options="biz_product_unit" :value="scope.row.unit" />
          </template>
        </el-table-column>
        <el-table-column label="换算" min-width="110" align="center">
          <template #default="scope">
            <span v-if="scope.row.packQty > 1">1{{ getUnitLabel(scope.row.unit) }}={{ scope.row.packQty }}{{ getSpecLabel(scope.row.spec) }}</span>
            <span v-else>-</span>
          </template>
        </el-table-column>
        <el-table-column label="出货价(拆)" prop="salePriceSpec" min-width="90" align="right" />
        <el-table-column label="理论数量（拆）" min-width="100" align="center">
          <template #default="scope">
            {{ scope.row.theoryQuantity ?? scope.row.quantity }}
          </template>
        </el-table-column>
        <el-table-column label="实际数量（拆）" min-width="140" align="center">
          <template #default="scope">
            <el-input-number v-model="scope.row.actualQuantity" :min="0" :max="scope.row.theoryQuantity ?? scope.row.quantity" size="small" style="width: 120px" />
          </template>
        </el-table-column>
        <el-table-column label="差异数量（拆）" min-width="100" align="center">
          <template #default="scope">
            <span :style="{ color: calcItemDiff(scope.row) !== 0 ? '#f56c6c' : '' }">{{ calcItemDiff(scope.row) }}</span>
          </template>
        </el-table-column>
        <el-table-column label="调整原因" min-width="180">
          <template #default="scope">
            <el-input v-model="scope.row.adjustReason" placeholder="请输入调整原因" size="small" maxlength="200" />
          </template>
        </el-table-column>
      </el-table>
      <template #footer>
        <el-button type="success" plain icon="ShoppingCart" @click="handleEditOrders">调整关联订单</el-button>
        <el-button @click="editProductsOpen = false">取 消</el-button>
        <el-button type="primary" :loading="editProductsSubmitting" @click="submitEditProducts">保 存</el-button>
      </template>
    </el-dialog>

    <!-- 编辑方案备货明细（草稿） -->
    <el-dialog title="编辑方案备货" v-model="editPlanOpen" width="1100px" append-to-body>
      <el-alert type="info" :closable="false" style="margin-bottom: 12px"
        title="草稿状态下可调整备货数量、增删货品；备货总金额超过本单可用额度时需填写调整原因，提交审核后经企业审核、财务审核方可出库。" />
      <el-descriptions :column="3" border size="small" style="margin-bottom: 12px">
        <el-descriptions-item label="方案名称">{{ editPlanInfo.planName }}</el-descriptions-item>
        <el-descriptions-item label="方案配赠金额">¥{{ editPlanInfo.giftAmount || 0 }}</el-descriptions-item>
        <el-descriptions-item label="已出库金额">¥{{ editPlanInfo.shippedAmount || 0 }}</el-descriptions-item>
        <el-descriptions-item label="其他备货中金额">¥{{ (editPlanInfo.otherActiveAmount || 0).toFixed(2) }}</el-descriptions-item>
        <el-descriptions-item label="本单可用额度">
          <span :style="{ color: editPlanAvailable < 0 ? '#f56c6c' : '#67c23a' }">¥{{ editPlanAvailable.toFixed(2) }}</span>
        </el-descriptions-item>
        <el-descriptions-item label="本次备货总金额">
          <span :style="{ color: editPlanTotalAmount > editPlanAvailable ? '#f56c6c' : '' }">¥{{ editPlanTotalAmount.toFixed(2) }}</span>
        </el-descriptions-item>
      </el-descriptions>
      <el-table :data="editPlanItems" border size="small">
        <el-table-column label="货品名称" prop="productName" min-width="130" />
        <el-table-column label="单位类型" min-width="110">
          <template #default="scope">
            <el-select v-model="scope.row.unitType" @change="onEditPlanUnitTypeChange(scope.$index)" style="width: 100%">
              <el-option label="主单位(整)" value="1" />
              <el-option label="副单位(拆)" value="2" />
            </el-select>
          </template>
        </el-table-column>
        <el-table-column label="换算" min-width="110" align="center">
          <template #default="scope">
            <span v-if="scope.row.packQty > 1">1{{ getUnitLabel(scope.row.unit) }}={{ scope.row.packQty }}{{ getSpecLabel(scope.row.spec) }}</span>
            <span v-else>-</span>
          </template>
        </el-table-column>
        <el-table-column label="规格" min-width="70" align="center">
          <template #default="scope">
            <span>{{ scope.row.unitType === '1' ? getUnitLabel(scope.row.unit) : getSpecLabel(scope.row.spec) }}</span>
          </template>
        </el-table-column>
        <el-table-column label="配赠剩余" min-width="90" align="center">
          <template #default="scope">
            <span v-if="scope.row.planRemaining !== undefined">{{ scope.row.planRemaining }}{{ getSpecLabel(scope.row.spec) }}</span>
            <span v-else style="color: #909399;">不限</span>
          </template>
        </el-table-column>
        <el-table-column label="出货价" min-width="90" align="right">
          <template #default="scope">
            <span>{{ editPlanItemPrice(scope.row).toFixed(2) }}</span>
          </template>
        </el-table-column>
        <el-table-column label="备货数量" min-width="140" align="center">
          <template #default="scope">
            <el-input-number v-model="scope.row.quantity" :min="0" controls-position="right" size="small" style="width: 120px" />
          </template>
        </el-table-column>
        <el-table-column label="金额" min-width="100" align="right">
          <template #default="scope">
            {{ editPlanItemAmount(scope.row) }}
          </template>
        </el-table-column>
        <el-table-column label="操作" width="60" align="center">
          <template #default="scope">
            <el-button link type="danger" icon="Delete" @click="editPlanItems.splice(scope.$index, 1)" />
          </template>
        </el-table-column>
      </el-table>
      <div style="margin-top: 12px">
        <el-button type="primary" icon="Plus" @click="addEditPlanManualItem">添加货品</el-button>
      </div>
      <el-table :data="editPlanManualItems" border size="small" style="margin-top: 10px" v-if="editPlanManualItems.length > 0">
        <el-table-column label="货品名称" min-width="130">
          <template #default="scope">
            <el-select v-model="scope.row.productId" placeholder="选择货品" filterable remote :remote-method="searchProduct" @focus="() => searchProduct('')" @change="(val) => onEditPlanProductSelect(scope.$index, val)" style="width: 100%">
              <el-option v-for="p in productOptions" :key="p.productId" :label="p.productName" :value="p.productId" />
            </el-select>
          </template>
        </el-table-column>
        <el-table-column label="单位类型" min-width="110">
          <template #default="scope">
            <el-select v-model="scope.row.unitType" @change="onEditPlanManualUnitTypeChange(scope.$index)" style="width: 100%">
              <el-option label="主单位(整)" value="1" />
              <el-option label="副单位(拆)" value="2" />
            </el-select>
          </template>
        </el-table-column>
        <el-table-column label="换算" min-width="110" align="center">
          <template #default="scope">
            <span v-if="scope.row.packQty > 1">1{{ getUnitLabel(scope.row.unit) }}={{ scope.row.packQty }}{{ getSpecLabel(scope.row.spec) }}</span>
            <span v-else>-</span>
          </template>
        </el-table-column>
        <el-table-column label="规格" min-width="70" align="center">
          <template #default="scope">
            <span>{{ scope.row.unitType === '1' ? getUnitLabel(scope.row.unit) : getSpecLabel(scope.row.spec) }}</span>
          </template>
        </el-table-column>
        <el-table-column label="配赠剩余" min-width="90" align="center">
          <template #default="scope">
            <span style="color: #909399;">不限</span>
          </template>
        </el-table-column>
        <el-table-column label="出货价" min-width="90" align="right">
          <template #default="scope">
            <span>{{ editPlanItemPrice(scope.row).toFixed(2) }}</span>
          </template>
        </el-table-column>
        <el-table-column label="备货数量" min-width="130" align="center">
          <template #default="scope">
            <el-input-number v-model="scope.row.quantity" :min="0" controls-position="right" size="small" style="width: 110px" />
          </template>
        </el-table-column>
        <el-table-column label="金额" min-width="100" align="right">
          <template #default="scope">
            {{ editPlanItemAmount(scope.row) }}
          </template>
        </el-table-column>
        <el-table-column label="操作" width="60" align="center">
          <template #default="scope">
            <el-button link type="danger" icon="Delete" @click="editPlanManualItems.splice(scope.$index, 1)" />
          </template>
        </el-table-column>
      </el-table>
      <el-form label-width="90px" style="margin-top: 12px" v-if="editPlanTotalAmount > editPlanAvailable">
        <el-form-item label="调整原因" required>
          <el-input v-model="editPlanAdjustReason" type="textarea" :rows="2" maxlength="500" show-word-limit
            placeholder="备货总金额超过本单可用额度，请填写调整原因（如：余额不足以出单件货品，凑足配货金额补货）" />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="editPlanOpen = false">取 消</el-button>
        <el-button type="primary" :loading="editPlanSubmitting" @click="submitEditPlanItems">保 存</el-button>
      </template>
    </el-dialog>

    <!-- 审核对话框（通过/驳回） -->
    <el-dialog :title="auditTitle" v-model="auditOpen" width="480px" append-to-body>
      <el-form label-width="90px">
        <el-form-item label="备货单号">{{ auditForm.prepareNo }}</el-form-item>
        <el-form-item label="审核结果">
          <el-radio-group v-model="auditForm.action">
            <el-radio label="approve">通过</el-radio>
            <el-radio label="reject">驳回</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="驳回原因" v-if="auditForm.action === 'reject'" required>
          <el-input v-model="auditForm.reason" type="textarea" :rows="3" placeholder="请填写驳回原因（必填）" maxlength="500" show-word-limit />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="auditOpen = false">取 消</el-button>
        <el-button type="primary" :loading="auditSubmitting" @click="submitAudit">确 定</el-button>
      </template>
    </el-dialog>

    <!-- 忽略全部照发确认对话框 -->
    <el-dialog title="忽略全部照发" v-model="debtAdjustOpen" width="480px" append-to-body>
      <el-form label-width="90px">
        <el-form-item label="确认说明" required>
          <el-input v-model="debtAdjustForm.reason" type="textarea" :rows="3" placeholder="如：已确认欠款订单仍全额发货，需跟进回款" maxlength="500" show-word-limit />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="debtAdjustOpen = false">取 消</el-button>
        <el-button type="primary" :loading="debtAdjustSubmitting" @click="submitDebtShipAll">确 定</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup name="BusinessStockPrepare">
import { listStockPrepare, getStockPrepare, createStockOutFromPrepare, createFromPlan, getActivePreparedAmount, orderListForPrepare, createFromOrder, batchCreateFromOrder, cancelPrepare, deleteStockPrepare, submitPrepare, enterpriseAuditPrepare, financeAuditPrepare, updatePrepareProducts, updatePlanItems, updatePrepareOrders, debtQuickAdjust } from "@/api/business/stockPrepare"
import { searchEnterprise } from "@/api/business/enterprise"
import { searchStore } from "@/api/business/store"
import { listPlan, getPlan } from "@/api/business/plan"
import { listProduct } from "@/api/wms/product"
import { useWarehouse } from '@/composables/useWarehouse'

const { proxy } = getCurrentInstance()
const { biz_stock_prepare_status, biz_prepare_audit_status, biz_product_unit, biz_product_spec } = useDict("biz_stock_prepare_status", "biz_prepare_audit_status", "biz_product_unit", "biz_product_spec")
const { currentWarehouseId, warehouseList, loadWarehouses } = useWarehouse()

const stockPrepareList = ref([])
const loading = ref(true)
const showSearch = ref(true)
const total = ref(0)
const detailOpen = ref(false)
const detailData = ref({})
const detailActiveTab = ref('items')
const stockOutOpen = ref(false)
const stockOutDetails = ref([])
const currentPrepareId = ref(undefined)
const stockOutTableRef = ref(null)
const stockOutWarehouseId = ref(null)
const stockOutSubmitting = ref(false)

const enterpriseOptions = ref([])
const enterpriseLoading = ref(false)
const storeOptions = ref([])
const storeLoading = ref(false)

// 方案备货相关
const stockPrepareOpen = ref(false)
const stockPreparePlanId = ref(undefined)
const stockPreparePlan = ref(null)
const stockPrepareItems = ref([])
const stockPrepareManualItems = ref([])
const stockPrepareActiveAmount = ref(0)
const stockPrepareShippedAmount = ref(0)
const stockPrepareSubmitting = ref(false)
const planOptions = ref([])
const planLoading = ref(false)
const planTotal = ref(0)
const planQueryParams = reactive({
  pageNum: 1,
  pageSize: 10,
  enterpriseName: '',
  planName: '',
  auditStatus: '2'
})
const productOptions = ref([])

const stockPrepareTotalAmount = computed(() => {
  const planAmount = stockPrepareItems.value.reduce((sum, item) => sum + (parseFloat(item.salePrice) || 0) * (parseFloat(item.quantity) || 0), 0)
  const manualAmount = stockPrepareManualItems.value.reduce((sum, item) => sum + (parseFloat(item.salePrice) || 0) * (parseFloat(item.quantity) || 0), 0)
  return planAmount + manualAmount
})

const stockPrepareRemainingAmount = computed(() => {
  const giftAmount = parseFloat(stockPreparePlan.value?.giftAmount) || 0
  return giftAmount - stockPrepareActiveAmount.value - stockPrepareShippedAmount.value
})

// 剩余预付款 = 剩余可备货（配货口径）× 折扣率
const stockPrepareRemainingPrepaid = computed(() => {
  const rate = parseFloat(stockPreparePlan.value?.commissionRate) || 0
  return Math.round(stockPrepareRemainingAmount.value * rate) / 100
})

const data = reactive({
  queryParams: { pageNum: 1, pageSize: 10, enterpriseId: undefined, storeId: undefined, prepareNo: undefined, status: undefined, auditStatus: undefined, prepareType: '' }
})
const { queryParams } = toRefs(data)

const stockOutTotalDisplayQty = computed(() => {
  return stockOutDetails.value.filter(item => item.outQuantity > 0).map(item => {
    const label = item.unitType === '1' ? getUnitLabel(item.unit) : getSpecLabel(item.spec)
    return (item.outQuantity || 0) + label
  }).join(' + ') || '0'
})

const stockOutTotalAmount = computed(() => {
  return stockOutDetails.value.reduce((sum, item) => sum + parseFloat(item.outAmount || 0), 0).toFixed(2)
})

function getUnitLabel(value) { if (!value) return ''; const dict = biz_product_unit.value?.find(d => d.value === String(value)); return dict ? dict.label : '' }
function getSpecLabel(value) { if (!value) return ''; const dict = biz_product_spec.value?.find(d => d.value === String(value)); return dict ? dict.label : '' }

function formatMainQty(qty, packQty, unit, spec) {
  const unitLabel = getUnitLabel(unit)
  const specLabel = getSpecLabel(spec)
  const pq = packQty || 1
  if (pq > 1 && specLabel) {
    const mainQty = qty / pq
    const mainQtyStr = Number.isInteger(mainQty) ? mainQty : mainQty.toFixed(1).replace(/\.0$/, '')
    return mainQtyStr + unitLabel + '（' + qty + specLabel + '）'
  } else if (unitLabel) {
    return qty + unitLabel
  } else {
    return qty
  }
}

function calcMainTotalQty(items, field) {
  if (!items || items.length === 0) return 0
  return items.reduce((sum, item) => {
    const packQty = item.packQty || 1
    const qty = item[field] || 0
    return sum + (packQty > 1 ? qty / packQty : qty)
  }, 0)
}

function formatMainQtyFromTotal(totalQty, items) {
  if (!totalQty) return 0
  if (!items || items.length === 0) return totalQty
  // 逐个item换算后求和
  let mainQty = 0
  for (const item of items) {
    const packQty = item.packQty || 1
    mainQty += Math.floor((item.quantity || 0) / packQty)
  }
  return mainQty
}

function searchEnterpriseList(keyword) {
  enterpriseLoading.value = true
  searchEnterprise(keyword).then(response => {
    enterpriseOptions.value = response.data || []
  }).finally(() => {
    enterpriseLoading.value = false
  })
}

function searchStoreList(keyword) {
  storeLoading.value = true
  searchStore(keyword, queryParams.value.enterpriseId).then(response => {
    storeOptions.value = response.data || []
  }).finally(() => {
    storeLoading.value = false
  })
}

function handleEnterpriseChange(val) {
  queryParams.value.storeId = undefined
  storeOptions.value = []
  if (val) {
    searchStoreList('')
  }
}

watch(() => queryParams.value.enterpriseId, (val) => {
  if (!val) {
    queryParams.value.storeId = undefined
    storeOptions.value = []
  }
})

function getList() {
  loading.value = true
  listStockPrepare(queryParams.value).then(response => {
    stockPrepareList.value = response.rows
    total.value = response.total
    loading.value = false
  })
}

function handleExport() {
  proxy.download("business/stockPrepare/export", {
    ...queryParams.value,
  }, `stockPrepare_${new Date().getTime()}.xlsx`)
}

// ===== 订单备货相关 =====
const orderPrepareOpen = ref(false)
const orderPrepareEditId = ref(undefined)
const orderLoading = ref(false)
const orderList = ref([])
const orderTotal = ref(0)
const orderQueryParams = reactive({
  pageNum: 1,
  pageSize: 10,
  orderNo: '',
  customerName: '',
  prepareStatus: '',
  enterpriseId: undefined,
  storeId: undefined,
  dateRange: []
})
const orderEnterpriseOptions = ref([])
const orderEnterpriseLoading = ref(false)
const orderStoreOptions = ref([])
const orderStoreLoading = ref(false)
const selectedOrderIds = ref([])
const batchPrepareLoading = ref(false)
const orderTableRef = ref(null)

// 编辑货品（草稿）
const editProductsOpen = ref(false)
const editProductsItems = ref([])
const editProductsSubmitting = ref(false)
const editProductsPrepareId = ref(undefined)
const editProductsRow = ref(null)

// 编辑方案备货明细（草稿）
const editPlanOpen = ref(false)
const editPlanSubmitting = ref(false)
const editPlanPrepareId = ref(undefined)
const editPlanInfo = reactive({ planId: undefined, planName: '', giftAmount: 0, shippedAmount: 0, otherActiveAmount: 0, selfAmount: 0 })
const editPlanItems = ref([])
const editPlanManualItems = ref([])
const editPlanAdjustReason = ref('')

// 明细出货价：unitType=1 主单位价（副单位价×packQty），否则副单位价
function editPlanItemPrice(row) {
  const subPrice = parseFloat(row._subPrice ?? row.salePrice) || 0
  const packQty = row.packQty || 1
  return row.unitType === '1' && packQty > 1 ? Math.round(subPrice * packQty * 100) / 100 : subPrice
}

// 明细金额 = 出货价 × 数量
function editPlanItemAmount(row) {
  return (editPlanItemPrice(row) * (parseFloat(row.quantity) || 0)).toFixed(2)
}

// 本次备货总金额（原有明细 + 手动新增）
const editPlanTotalAmount = computed(() => {
  return [...editPlanItems.value, ...editPlanManualItems.value]
    .reduce((sum, item) => sum + (editPlanItemPrice(item) * (parseFloat(item.quantity) || 0)), 0)
})

// 本单可用额度 = 配赠金额 - 已出库 - 其他备货中（本单自身占用加回）
const editPlanAvailable = computed(() => {
  return parseFloat(editPlanInfo.giftAmount) || 0
    - (parseFloat(editPlanInfo.shippedAmount) || 0)
    - (parseFloat(editPlanInfo.otherActiveAmount) || 0)
})

// 审核对话框
const auditOpen = ref(false)
const auditSubmitting = ref(false)
const auditTitle = ref('备货审核')
const auditForm = reactive({ prepareId: undefined, prepareNo: '', type: 'enterprise', action: 'approve', reason: '' })

// 欠款快捷处理（忽略全部照发确认弹窗）
const debtAdjustOpen = ref(false)
const debtAdjustSubmitting = ref(false)
const debtAdjustForm = reactive({ reason: '' })

// 明细差异数量 = 理论 - 实际
function calcItemDiff(row) {
  return (row.theoryQuantity ?? row.quantity ?? 0) - (row.actualQuantity ?? row.quantity ?? 0)
}

function handleDebtAdjust(action) {
  if (action === 'ship_all') {
    debtAdjustForm.reason = ''
    debtAdjustOpen.value = true
    return
  }
  const tip = action === 'ratio'
    ? '将按欠款金额占订单金额的比例扣减实际发货数量（实际数量=理论数量-应扣数量），是否继续？'
    : '存在未结清欠款的订单所对应的货品将全部不发（实际数量=理论数量-欠款订单货品量），是否继续？'
  proxy.$modal.confirm(tip).then(() => {
    return debtQuickAdjust(detailData.value.prepareId, action)
  }).then(() => {
    proxy.$modal.msgSuccess('欠款处理已应用')
    loadDetailData(detailData.value.prepareId)
    getList()
  }).catch(() => {})
}

function submitDebtShipAll() {
  if (!debtAdjustForm.reason.trim()) {
    proxy.$modal.msgWarning('请填写确认全额发货的说明')
    return
  }
  debtAdjustSubmitting.value = true
  debtQuickAdjust(detailData.value.prepareId, 'ship_all', debtAdjustForm.reason).then(() => {
    proxy.$modal.msgSuccess('已忽略欠款，全部照发')
    debtAdjustOpen.value = false
    loadDetailData(detailData.value.prepareId)
    getList()
  }).finally(() => {
    debtAdjustSubmitting.value = false
  })
}

function searchOrderEnterpriseList(keyword) {
  orderEnterpriseLoading.value = true
  searchEnterprise(keyword).then(response => {
    orderEnterpriseOptions.value = response.data || []
  }).finally(() => {
    orderEnterpriseLoading.value = false
  })
}

function searchOrderStoreList(keyword) {
  orderStoreLoading.value = true
  searchStore(keyword, orderQueryParams.enterpriseId).then(response => {
    orderStoreOptions.value = response.data || []
  }).finally(() => {
    orderStoreLoading.value = false
  })
}

function handleOrderEnterpriseChange(val) {
  orderQueryParams.storeId = undefined
  orderStoreOptions.value = []
  if (val) {
    searchOrderStoreList('')
  }
}

function handleOpenOrderPrepare() {
  resetOrderQuery()
  selectedOrderIds.value = []
  orderTableRef.value?.clearSelection()
  orderPrepareEditId.value = undefined
  orderPrepareOpen.value = true
  searchOrderEnterpriseList('')
  getOrderList()
}

function handleOrderQuery() {
  orderQueryParams.pageNum = 1
  getOrderList()
}

function resetOrderQuery() {
  orderQueryParams.pageNum = 1
  orderQueryParams.orderNo = ''
  orderQueryParams.customerName = ''
  orderQueryParams.prepareStatus = ''
  orderQueryParams.enterpriseId = undefined
  orderQueryParams.storeId = undefined
  orderQueryParams.dateRange = []
  orderStoreOptions.value = []
}

function getOrderList() {
  orderLoading.value = true
  const params = { ...orderQueryParams }
  if (params.dateRange && params.dateRange.length === 2) {
    params.beginTime = params.dateRange[0]
    params.endTime = params.dateRange[1]
  }
  delete params.dateRange
  orderListForPrepare(params).then(response => {
    orderList.value = response.rows
    orderTotal.value = response.total
  }).finally(() => {
    orderLoading.value = false
  })
}

// 已备货的行不可勾选（编辑模式下本单已关联订单可勾选）
function canSelectOrder(row) {
  if (row.prepareStatus !== '1') return true
  return orderPrepareEditId.value !== undefined && selectedOrderIds.value.includes(row.orderId)
}

function handleOrderSelectionChange(selection) {
  selectedOrderIds.value = selection.map(item => item.orderId)
}

function handleBatchPrepare() {
  if (selectedOrderIds.value.length === 0) return
  proxy.$modal.confirm('确认为选中的 ' + selectedOrderIds.value.length + ' 个订单生成备货单吗？').then(() => {
    batchPrepareLoading.value = true
    return batchCreateFromOrder(selectedOrderIds.value)
  }).then(response => {
    // 后端 AjaxResult::success 将关联数组 merge 到响应顶层且转驼峰
    const successCount = response.successCount || 0
    const skippedCount = response.skippedCount || 0
    const failedCount = response.failedCount || 0
    let msg = '成功 ' + successCount + ' 个'
    if (skippedCount > 0) msg += '，跳过 ' + skippedCount + ' 个'
    if (failedCount > 0) msg += '，失败 ' + failedCount + ' 个'
    proxy.$modal.msgSuccess(msg)
    // 先清空选中、关闭弹窗，再刷新列表，防止刷新过程中用户重复操作
    selectedOrderIds.value = []
    orderPrepareOpen.value = false
    getList()
  }).catch((err) => {
    // 只吞掉用户取消确认的异常，其他异常显示错误提示
    if (err !== 'cancel' && err !== 'close') {
      proxy.$modal.msgError(err.message || '生成备货单失败')
    }
  }).finally(() => {
    batchPrepareLoading.value = false
  })
}

// ===== 草稿编辑：货品实际数量 =====
function handleEditProducts(row) {
  editProductsPrepareId.value = row.prepareId
  editProductsRow.value = row
  getStockPrepare(row.prepareId).then(response => {
    editProductsItems.value = (response.data.items || []).map(item => ({
      ...item,
      theoryQuantity: item.theoryQuantity ?? item.quantity,
      actualQuantity: item.actualQuantity ?? item.quantity,
      adjustReason: item.adjustReason || ''
    }))
    editProductsOpen.value = true
  })
}

function submitEditProducts() {
  const invalidItem = editProductsItems.value.find(item =>
    item.actualQuantity !== (item.theoryQuantity ?? item.quantity) && !(item.adjustReason || '').trim())
  if (invalidItem) {
    proxy.$modal.msgWarning('货品【' + invalidItem.productName + '】实际数量与理论数量不一致，请填写调整原因')
    return
  }
  const items = editProductsItems.value.map(item => ({
    itemId: item.itemId,
    actualQuantity: item.actualQuantity,
    adjustReason: item.adjustReason
  }))
  editProductsSubmitting.value = true
  updatePrepareProducts(editProductsPrepareId.value, items).then(() => {
    proxy.$modal.msgSuccess('货品数量已更新')
    editProductsOpen.value = false
    getList()
  }).finally(() => {
    editProductsSubmitting.value = false
  })
}

// ===== 草稿编辑：方案备货明细 =====
function handleEditPlanPrepare(row) {
  editPlanPrepareId.value = row.prepareId
  editPlanManualItems.value = []
  getStockPrepare(row.prepareId).then(response => {
    const data = response.data
    editPlanAdjustReason.value = data.adjustReason || ''
    // 草稿无出库记录（后端已守卫），本单自身占用即备货总额
    const selfAmount = parseFloat(data.totalAmount) || 0
    editPlanInfo.planId = data.planId
    editPlanInfo.planName = data.planName
    editPlanInfo.giftAmount = 0
    editPlanInfo.shippedAmount = 0
    editPlanInfo.selfAmount = selfAmount
    editPlanInfo.otherActiveAmount = 0
    editPlanItems.value = (data.items || []).map(item => {
      const packQty = Number(item.packQty) || 1
      const unitType = String(item.unitType || '2')
      // 存量 quantity 为副单位（最小单位），按单位类型换算为展示数量
      const displayQty = unitType === '1' && packQty > 1
        ? Math.floor((Number(item.quantity) || 0) / packQty)
        : Number(item.quantity) || 0
      return {
        planItemId: item.planItemId || undefined,
        productId: item.productId,
        productName: item.productName,
        unitType: unitType,
        packQty: packQty,
        unit: item.unit,
        spec: item.spec,
        _subPrice: parseFloat(item.salePrice) || 0,
        quantity: displayQty
      }
    })
    // 加载方案信息：配赠金额/已出库金额/配赠明细剩余数量（方案口径，避免与备货单同名字段混淆）
    getPlan(data.planId).then(res => {
      const plan = res.data
      editPlanInfo.giftAmount = parseFloat(plan.giftAmount) || 0
      editPlanInfo.shippedAmount = parseFloat(plan.shippedAmount) || 0
      const planItemMap = {}
      ;(plan.items || []).forEach(pi => { planItemMap[pi.planItemId] = Number(pi.remainingQuantity) || 0 })
      editPlanItems.value.forEach(item => {
        if (item.planItemId && planItemMap[item.planItemId] !== undefined) {
          item.planRemaining = planItemMap[item.planItemId]
        }
      })
    })
    getActivePreparedAmount(data.planId).then(res2 => {
      // 其他备货中金额 = 活跃备货总额 - 本单自身占用
      const active = parseFloat(res2.data?.activePreparedAmount) || 0
      editPlanInfo.otherActiveAmount = Math.max(0, active - selfAmount)
    })
    editPlanOpen.value = true
  })
}

// 已有明细切换单位类型：数量按换算比例转换，避免金额跳变
function onEditPlanUnitTypeChange(index) {
  const item = editPlanItems.value[index]
  const packQty = item.packQty || 1
  if (packQty > 1) {
    if (item.unitType === '1') {
      item.quantity = Math.floor((parseFloat(item.quantity) || 0) / packQty)
    } else {
      item.quantity = (parseFloat(item.quantity) || 0) * packQty
    }
  }
}

function addEditPlanManualItem() {
  editPlanManualItems.value.push({
    productId: '',
    unitType: '1',
    unit: '',
    spec: '',
    packQty: 1,
    _subPrice: 0,
    quantity: 0
  })
}

function onEditPlanProductSelect(index, productId) {
  const product = productOptions.value.find(p => p.productId === productId)
  if (!product) return
  const item = editPlanManualItems.value[index]
  item.productId = product.productId
  item.productName = product.productName
  item.packQty = product.packQty || 1
  item.unit = product.unit
  item.spec = product.spec
  // 与后端口径一致：出货价统一用副单位价 salePriceSpec
  item._subPrice = parseFloat(product.salePriceSpec) || 0
}

function onEditPlanManualUnitTypeChange() {
  // 价格展示由 editPlanItemPrice 动态计算，无需额外处理
}

function submitEditPlanItems() {
  const items = [...editPlanItems.value, ...editPlanManualItems.value]
    .filter(item => item.productId && (parseFloat(item.quantity) || 0) > 0)
  if (items.length === 0) {
    proxy.$modal.msgWarning('请至少保留一个货品且数量大于0')
    return
  }
  const overLimit = editPlanTotalAmount.value > editPlanAvailable.value
  if (overLimit && !editPlanAdjustReason.value.trim()) {
    proxy.$modal.msgWarning('备货总金额超过本单可用额度，请填写调整原因')
    return
  }
  const submitItems = items.map(item => ({
    planItemId: item.planItemId,
    productId: item.productId,
    unitType: item.unitType,
    quantity: parseFloat(item.quantity) || 0
  }))
  editPlanSubmitting.value = true
  updatePlanItems(editPlanPrepareId.value, submitItems, editPlanAdjustReason.value.trim()).then(() => {
    proxy.$modal.msgSuccess('备货明细已更新')
    editPlanOpen.value = false
    getList()
  }).finally(() => {
    editPlanSubmitting.value = false
  })
}

// ===== 草稿编辑：调整关联订单（复用订单备货对话框） =====
function handleEditOrders() {
  getStockPrepare(editProductsPrepareId.value).then(response => {
    const data = response.data
    editProductsOpen.value = false
    orderPrepareEditId.value = editProductsPrepareId.value
    selectedOrderIds.value = (data.orders || []).map(o => o.orderId)
    orderPrepareOpen.value = true
    searchOrderEnterpriseList('')
    // 加载订单列表后预勾选本单已关联订单
    getOrderList().then(() => {
      nextTick(() => {
        if (orderList.value.length > 0 && orderTableRef.value) {
          orderList.value.forEach(row => {
            if (selectedOrderIds.value.includes(row.orderId)) {
              orderTableRef.value.toggleRowSelection(row, true)
            }
          })
        }
      })
    })
  })
}

function handleUpdateOrders() {
  if (selectedOrderIds.value.length === 0) return
  proxy.$modal.confirm('确认按当前勾选的 ' + selectedOrderIds.value.length + ' 个订单重新汇总备货明细吗？').then(() => {
    batchPrepareLoading.value = true
    return updatePrepareOrders(orderPrepareEditId.value, selectedOrderIds.value)
  }).then(() => {
    proxy.$modal.msgSuccess('关联订单已更新')
    selectedOrderIds.value = []
    orderPrepareOpen.value = false
    editProductsOpen.value = false
    getList()
  }).catch((err) => {
    if (err !== 'cancel' && err !== 'close') {
      proxy.$modal.msgError(err.message || '更新关联订单失败')
    }
  }).finally(() => {
    batchPrepareLoading.value = false
  })
}

// ===== 提交审核 / 企业审核 / 财务审核 =====
function handleSubmit(row) {
  proxy.$modal.confirm('确认提交备货单「' + row.prepareNo + '」进行企业审核吗？').then(() => {
    return submitPrepare(row.prepareId)
  }).then(() => {
    proxy.$modal.msgSuccess('已提交企业审核')
    getList()
  }).catch(() => {})
}

function handleEnterpriseAudit(row) {
  auditForm.prepareId = row.prepareId
  auditForm.prepareNo = row.prepareNo
  auditForm.type = 'enterprise'
  auditForm.action = 'approve'
  auditForm.reason = ''
  auditTitle.value = '备货单企业审核'
  auditOpen.value = true
}

function handleFinanceAudit(row) {
  auditForm.prepareId = row.prepareId
  auditForm.prepareNo = row.prepareNo
  auditForm.type = 'finance'
  auditForm.action = 'approve'
  auditForm.reason = ''
  auditTitle.value = '备货单财务审核'
  auditOpen.value = true
}

function submitAudit() {
  if (auditForm.action === 'reject' && !auditForm.reason) {
    proxy.$modal.msgWarning('请填写驳回原因')
    return
  }
  auditSubmitting.value = true
  const request = auditForm.type === 'enterprise'
    ? enterpriseAuditPrepare(auditForm.prepareId, auditForm.action, auditForm.reason)
    : financeAuditPrepare(auditForm.prepareId, auditForm.action, auditForm.reason)
  request.then(response => {
    proxy.$modal.msgSuccess(response.msg || '审核成功')
    auditOpen.value = false
    getList()
  }).finally(() => {
    auditSubmitting.value = false
  })
}

// 详情订单金额快照合计
function orderSnapshotSum(field) {
  const orders = detailData.value.orders || []
  const sum = orders.reduce((acc, o) => acc + (parseFloat(o[field]) || 0), 0)
  return sum.toFixed(2)
}

function handleQuery() { queryParams.value.pageNum = 1; getList() }
function resetQuery() { proxy.resetForm("queryRef"); handleQuery() }

function loadDetailData(prepareId) {
  getStockPrepare(prepareId).then(response => {
    detailData.value = response.data
  })
}

function handleDetail(row) {
  getStockPrepare(row.prepareId).then(response => {
    detailData.value = response.data
    detailActiveTab.value = 'items'
    detailOpen.value = true
  })
}

function viewPlan(row) {
  proxy.$router.push({ path: '/business/planList', query: { planId: row.planId } })
}

function handleCancel(row) {
  proxy.$modal.confirm('确认取消备货单「' + row.prepareNo + '」吗？取消后可重新备货。').then(() => {
    cancelPrepare(row.prepareId).then(() => {
      proxy.$modal.msgSuccess('取消成功')
      getList()
    })
  }).catch(() => {})
}

function handleDelete(row) {
  proxy.$modal.confirm('确认删除备货单「' + row.prepareNo + '」吗？删除后不可恢复。').then(() => {
    deleteStockPrepare(row.prepareId).then(() => {
      proxy.$modal.msgSuccess('删除成功')
      getList()
    })
  }).catch(() => {})
}

function handleStockOut(row) {
  currentPrepareId.value = row.prepareId
  getStockPrepare(row.prepareId).then(response => {
    stockOutDetails.value = (response.data.items || []).map(item => {
      const packQty = item.packQty || 1
      // 继承备货明细单位类型（方案备货支持副单位/拆零备货；订单备货明细默认主单位）
      const unitType = String(item.unitType || '1')
      const maxQty = unitType === '1' && packQty > 1
        ? Math.floor(item.remainingQuantity / packQty)
        : item.remainingQuantity
      // 计价基准：备货明细快照拆单价（与后端出库计价一致）
      const snapshotSpecPrice = Number(item.salePrice) || 0
      const mainPrice = packQty > 1 ? snapshotSpecPrice * packQty : snapshotSpecPrice
      const outSalePrice = unitType === '1' ? mainPrice : snapshotSpecPrice
      return {
        ...item,
        unitType: unitType,
        outQuantity: maxQty,
        outSalePrice: outSalePrice,
        _mainPrice: mainPrice,
        _specPrice: snapshotSpecPrice,
        outAmount: (maxQty * outSalePrice).toFixed(2)
      }
    })
    stockOutOpen.value = true
    loadWarehouses().then(() => {
      stockOutWarehouseId.value = currentWarehouseId.value
    })
  })
}

function getStockOutMaxQty(row) {
  if (row.unitType === '1' && row.packQty > 1) {
    return Math.floor(row.remainingQuantity / row.packQty)
  }
  return row.remainingQuantity
}

function onStockOutUnitTypeChange(index) {
  const item = stockOutDetails.value[index]
  if (item.unitType === '1') {
    item.outSalePrice = item._mainPrice || 0
  } else {
    item.outSalePrice = item._specPrice || 0
  }
  item.outQuantity = 0
  calcStockOutAmount(index)
}

function calcStockOutAmount(index) {
  const item = stockOutDetails.value[index]
  item.outAmount = (item.outQuantity * item.outSalePrice).toFixed(2)
}

function submitStockOut() {
  if (stockOutSubmitting.value) return
  const items = stockOutDetails.value.filter(item => item.outQuantity > 0).map(item => ({
    itemId: item.itemId,
    unitType: item.unitType,
    originalQuantity: item.outQuantity
  }))
  if (items.length === 0) {
    proxy.$modal.msgWarning("请至少填写一项出库数量")
    return
  }
  if (warehouseList.value.length === 0) {
    proxy.$modal.msgWarning("您没有仓库权限，无法出库，请联系管理员分配仓库")
    return
  }
  if (!stockOutWarehouseId.value) {
    proxy.$modal.msgWarning("请选择出库仓库")
    return
  }
  stockOutSubmitting.value = true
  createStockOutFromPrepare({ prepareId: currentPrepareId.value, items, warehouseId: stockOutWarehouseId.value }).then(() => {
    proxy.$modal.msgSuccess("出库单创建成功")
    stockOutOpen.value = false
    getList()
  }).catch(() => {
    // 失败保留弹窗与已填数量，便于修改后重试
    proxy.$modal.msgError("出库失败，请重试")
  }).finally(() => {
    stockOutSubmitting.value = false
  })
}

// ============ 方案备货相关方法 ============
function searchPlanList() {
  planLoading.value = true
  return listPlan(planQueryParams).then(res => {
    planOptions.value = res.rows || []
    planTotal.value = res.total || 0
  }).finally(() => {
    planLoading.value = false
  })
}

function handlePlanQuery() {
  planQueryParams.pageNum = 1
  searchPlanList()
}

function resetPlanQuery() {
  planQueryParams.enterpriseName = ''
  planQueryParams.planName = ''
  planQueryParams.pageNum = 1
  searchPlanList()
}

function onPlanRowSelect(row) {
  if (row) {
    stockPreparePlanId.value = row.planId
    onPlanSelect(row.planId)
  }
}

function handleOpenStockPrepare() {
  stockPreparePlanId.value = undefined
  stockPreparePlan.value = null
  stockPrepareItems.value = []
  stockPrepareManualItems.value = []
  stockPrepareActiveAmount.value = 0
  stockPrepareShippedAmount.value = 0
  resetPlanQuery()
  stockPrepareOpen.value = true
}

function onPlanSelect(planId) {
  if (!planId) {
    stockPreparePlan.value = null
    stockPrepareItems.value = []
    stockPrepareManualItems.value = []
    stockPrepareActiveAmount.value = 0
    stockPrepareShippedAmount.value = 0
    return
  }
  getPlan(planId).then(res => {
    const plan = res.data
    stockPreparePlan.value = plan
    const items = plan.items || []
    if (items.length > 0) {
      stockPrepareItems.value = items
        .filter(item => (item.remainingQuantity || 0) > 0)
        .map(item => {
          const unitType = String(item.unitType || '1')
          const packQty = Number(item.packQty) || 1
          const remainingQuantity = Number(item.remainingQuantity) || 0
          // 后端 biz_plan_item.sale_price 恒为副单位价（由 BizPlanService::syncPlanItems 统一归一化）
          const backendSalePrice = Number(item.salePrice) || 0
          // 主单位价：packQty>1 时 = 后端价 * packQty；否则 = 后端价
          const mainPrice = packQty > 1
            ? Math.round(backendSalePrice * packQty * 100) / 100
            : backendSalePrice
          // 按当前单位类型决定显示价
          const displayPrice = unitType === '1' ? mainPrice : backendSalePrice
          // 根据单位类型计算显示用最大数量
          const displayMaxQuantity = unitType === '1' && packQty > 1
            ? Math.floor(remainingQuantity / packQty)
            : remainingQuantity
          return {
            planItemId: item.planItemId,
            productId: item.productId,
            productName: item.productName,
            unitType: unitType,
            packQty: packQty,
            unit: item.product?.unit,
            specKey: item.product?.spec,
            spec: item.spec,
            salePrice: displayPrice,
            _mainPrice: mainPrice,
            remainingQuantity: remainingQuantity,
            displayMaxQuantity: displayMaxQuantity,
            quantity: 0
          }
        })
      stockPrepareManualItems.value = []
    } else {
      stockPrepareItems.value = []
      stockPrepareManualItems.value = []
    }
    getActivePreparedAmount(plan.planId).then(res2 => {
      stockPrepareActiveAmount.value = res2.data?.activePreparedAmount || 0
      stockPrepareShippedAmount.value = plan.shippedAmount || 0
    }).catch(() => {
      stockPrepareActiveAmount.value = 0
      stockPrepareShippedAmount.value = 0
    })
  })
}

function searchProduct(query) {
  listProduct({ productName: query || '', status: '0', pageNum: 1, pageSize: 20 }).then(res => {
    productOptions.value = res.rows || []
  })
}

function onStockPrepareProductSelect(index, productId) {
  const product = productOptions.value.find(p => p.productId === productId)
  if (product) {
    const item = stockPrepareManualItems.value[index]
    item.productId = product.productId
    item.productName = product.productName
    item.packQty = product.packQty || 1
    item.unitType = '1'
    item._mainPrice = product.salePrice || 0
    item.salePrice = product.salePrice || 0
    item.unit = product.unit
    item.specKey = product.spec
    item.unitLabel = getUnitLabel(product.unit)
    item.specLabel = getSpecLabel(product.spec)
    onStockPrepareUnitTypeChange(index)
  }
}

function onStockPrepareUnitTypeChange(index) {
  const item = stockPrepareManualItems.value[index]
  const packQty = item.packQty || 1
  if (item.unitType === '1') {
    if (item._mainPrice) { item.salePrice = item._mainPrice }
    item.spec = item.unitLabel || ''
  } else {
    if (!item._mainPrice && item.salePrice) { item._mainPrice = item.salePrice }
    if (item._mainPrice && packQty > 0) { item.salePrice = Math.round((item._mainPrice / packQty) * 100) / 100 }
    item.spec = item.specLabel || ''
  }
  onStockPrepareManualQuantityChange(index)
}

function onStockPrepareManualQuantityChange(index) {
  if (stockPrepareTotalAmount.value > stockPrepareRemainingAmount.value) {
    proxy.$modal.msgWarning('剩余出货金额不足，请减少备货数量')
  }
}

function onStockPrepareQuantityChange() {
  if (stockPrepareTotalAmount.value > stockPrepareRemainingAmount.value) {
    proxy.$modal.msgWarning('剩余出货金额不足，请减少备货数量')
  }
}

// 方案明细切换单位类型：转换出货价与显示最大数量
function onStockPreparePlanUnitTypeChange(index) {
  const item = stockPrepareItems.value[index]
  const packQty = item.packQty || 1
  if (item.unitType === '1') {
    // 切换到主单位：还原主单位价，最大数量为 remainingQuantity / packQty
    item.salePrice = item._mainPrice || 0
    item.displayMaxQuantity = packQty > 1 ? Math.floor(item.remainingQuantity / packQty) : item.remainingQuantity
  } else {
    // 切换到副单位：计算副单位价，最大数量为 remainingQuantity
    const subPrice = item._mainPrice && packQty > 0 ? Math.round((item._mainPrice / packQty) * 100) / 100 : item.salePrice
    item.salePrice = subPrice
    item.displayMaxQuantity = item.remainingQuantity
  }
  // 数量超出新上限时重置为 0
  if (Number(item.quantity) > Number(item.displayMaxQuantity)) {
    item.quantity = 0
  }
  onStockPrepareQuantityChange()
}

// 格式化方案剩余数量显示
function formatRemainingDisplay(row) {
  const packQty = row.packQty || 1
  const unitLabel = getUnitLabel(row.unit)
  const specLabel = getSpecLabel(row.specKey)
  if (row.unitType === '1' && packQty > 1 && unitLabel && specLabel) {
    const mainQty = Math.floor(row.remainingQuantity / packQty)
    return mainQty + unitLabel + '（' + row.remainingQuantity + specLabel + '）'
  }
  return row.remainingQuantity + (specLabel || unitLabel || '')
}

function addStockPrepareManualItem() {
  stockPrepareManualItems.value.push({
    productId: '',
    unitType: '1',
    spec: '',
    unit: '',
    specKey: '',
    salePrice: 0,
    packQty: 1,
    quantity: 0,
  })
}

function submitStockPrepare() {
  const items = [...stockPrepareItems.value, ...stockPrepareManualItems.value]
  const validItems = items.filter(item => item.quantity > 0)
  if (validItems.length === 0) {
    proxy.$modal.msgWarning('请至少选择一个货品且数量大于0')
    return
  }
  if (stockPrepareTotalAmount.value > stockPrepareRemainingAmount.value) {
    proxy.$modal.msgWarning(`本次备货金额 ${stockPrepareTotalAmount.value.toFixed(2)} 超过剩余可备货金额 ${stockPrepareRemainingAmount.value.toFixed(2)}`)
    return
  }
  stockPrepareSubmitting.value = true
  const submitItems = validItems.map(item => ({
    planItemId: item.planItemId,
    productId: item.productId,
    productName: item.productName,
    spec: item.spec,
    unitType: item.unitType,
    salePrice: item.salePrice,
    quantity: item.quantity
  }))
  createFromPlan(stockPreparePlan.value.planId, submitItems).then(() => {
    proxy.$modal.msgSuccess('备货成功')
    stockPrepareOpen.value = false
    queryParams.value.prepareType = 'plan'
    getList()
  }).catch(() => {}).finally(() => { stockPrepareSubmitting.value = false })
}

searchEnterpriseList('')
getList()

// 从方案管理页面跳转过来时，自动打开方案备货对话框并预选方案
const route = proxy.$route
if (route.query.prepareType === 'plan' && route.query.planId) {
  queryParams.value.prepareType = 'plan'
  getList()
  stockPreparePlanId.value = Number(route.query.planId)
  nextTick(() => {
    searchPlanList().then(() => {
      onPlanSelect(stockPreparePlanId.value)
      stockPrepareOpen.value = true
    })
  })
}
</script>
