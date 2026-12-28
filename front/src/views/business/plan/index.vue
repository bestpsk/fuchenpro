<template>
  <div class="app-container">
    <el-form :model="queryParams" ref="queryRef" :inline="true" v-show="showSearch" label-width="68px">
      <el-form-item label="企业名称" prop="enterpriseName">
        <el-input v-model="queryParams.enterpriseName" placeholder="请输入企业名称" clearable style="width: 160px" @keyup.enter="handleQuery" />
      </el-form-item>
      <el-form-item>
        <el-button type="primary" icon="Search" @click="handleQuery">搜索</el-button>
        <el-button icon="Refresh" @click="resetQuery">重置</el-button>
      </el-form-item>
    </el-form>

    <el-table v-loading="loading" :data="enterpriseList">
      <el-table-column label="企业名称" align="center" prop="enterpriseName" />
      <el-table-column label="开始合作" align="center" prop="cooperationStartDate" />
      <el-table-column label="结束合作" align="center" prop="cooperationEndDate" />
      <el-table-column label="方案数量" align="center">
        <template #default="scope">
          <el-button link type="primary" @click="handleViewPlans(scope.row)">{{ scope.row.planCount || 0 }}</el-button>
        </template>
      </el-table-column>
      <el-table-column label="状态" align="center" prop="status">
        <template #default="scope">
          <el-switch v-model="scope.row.status" active-value="0" inactive-value="1" @change="(val) => handleEnterpriseStatusChange(scope.row, val)" v-hasPermi="['business:enterprise:edit']" />
        </template>
      </el-table-column>
      <el-table-column label="操作" align="center">
        <template #default="scope">
          <el-button link type="primary" icon="View" @click="handleViewPlans(scope.row)">查看方案</el-button>
          <el-button link type="primary" icon="Plus" @click="handleAddPlan(scope.row)" v-hasPermi="['business:plan:add']">新增预付方案</el-button>
          <el-button link type="primary" icon="DocumentAdd" @click="handleAddOrderPlan(scope.row)" v-hasPermi="['business:plan:add']">新增订单方案</el-button>
        </template>
      </el-table-column>
    </el-table>

    <pagination v-show="total > 0" :total="total" v-model:page="queryParams.pageNum" v-model:limit="queryParams.pageSize" @pagination="getList" />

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
            <el-form-item label="配赠金额" prop="giftAmount">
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
        <el-table :data="planForm.items" border style="width: 100%" size="small">
          <el-table-column label="货品名称" min-width="150">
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

    <el-dialog title="方案列表" v-model="planListOpen" width="1300px" append-to-body>
      <el-table :data="planList" v-loading="planListLoading">
        <el-table-column label="方案编号" prop="planNo" show-overflow-tooltip />
        <el-table-column label="方案名称" prop="planName" show-overflow-tooltip />
        <el-table-column label="方案类型" prop="planType" align="center" width="90">
          <template #default="scope">
            <el-tag :type="scope.row.planType === '2' ? 'warning' : 'primary'" size="small">{{ scope.row.planType === '2' ? '订单方案' : '预付方案' }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column label="分成比例" prop="commissionRate" align="center">
          <template #default="scope">{{ scope.row.commissionRate }}%</template>
        </el-table-column>
        <el-table-column label="方案金额" prop="planAmount" align="right" />
        <el-table-column label="配赠金额" prop="giftAmount" align="right" />
        <el-table-column label="操作消耗" prop="operationConsumedAmount" align="right">
          <template #default="scope">
            <span :style="{ color: parseFloat(scope.row.operationConsumedAmount) > 0 ? '#e6a23c' : '' }">{{ scope.row.operationConsumedAmount ?? 0 }}</span>
          </template>
        </el-table-column>
        <el-table-column label="剩余金额" prop="remainingAmount" align="right">
          <template #default="scope">
            <span :style="{ color: parseFloat(scope.row.remainingAmount) < 0 ? '#f56c6c' : '' }">{{ scope.row.remainingAmount }}</span>
          </template>
        </el-table-column>
        <el-table-column label="审核状态" prop="auditStatus" align="center">
          <template #default="scope">
            <el-tag :type="auditStatusType(scope.row.auditStatus)">{{ auditStatusLabel(scope.row.auditStatus) }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column label="启用" prop="status" align="center">
          <template #default="scope">
            <el-switch v-model="scope.row.status" active-value="0" inactive-value="1" @change="(val) => handlePlanStatusChange(scope.row, val)" v-hasPermi="['business:plan:edit']" />
          </template>
        </el-table-column>
        <el-table-column label="操作" align="center" width="260">
          <template #default="scope">
            <el-button link type="primary" icon="View" @click="handleViewPlanDetail(scope.row)">详情</el-button>
            <el-button link type="primary" icon="Edit" @click="handleEditPlan(scope.row)" v-hasPermi="['business:plan:edit']" v-if="scope.row.auditStatus === '0' || scope.row.auditStatus === '4'">修改</el-button>
            <el-button link type="primary" icon="Check" @click="handleSubmitAudit(scope.row)" v-hasPermi="['business:plan:submitAudit']" v-if="scope.row.auditStatus === '0' || scope.row.auditStatus === '4'">提交审核</el-button>
            <el-button link type="primary" icon="Select" @click="handleAuditPlan(scope.row, true)" v-hasPermi="['business:plan:audit']" v-if="scope.row.auditStatus === '1'">通过</el-button>
            <el-button link type="danger" icon="CloseBold" @click="handleAuditPlan(scope.row, false)" v-hasPermi="['business:plan:audit']" v-if="scope.row.auditStatus === '1'">驳回</el-button>

          </template>
        </el-table-column>
      </el-table>
    </el-dialog>

    <el-dialog title="方案详情" v-model="planDetailOpen" width="1200px" append-to-body>
      <el-descriptions :column="3" border>
        <el-descriptions-item label="方案编号">{{ currentPlan.planNo }}</el-descriptions-item>
        <el-descriptions-item label="方案名称">{{ currentPlan.planName }}</el-descriptions-item>
        <el-descriptions-item label="方案类型">
          <el-tag :type="currentPlan.planType === '2' ? 'warning' : 'primary'" size="small">{{ currentPlan.planType === '2' ? '订单方案' : '预付方案' }}</el-tag>
        </el-descriptions-item>
        <el-descriptions-item label="分成比例">{{ currentPlan.commissionRate }}%</el-descriptions-item>
        <el-descriptions-item label="方案金额">{{ currentPlan.planAmount }}</el-descriptions-item>
        <el-descriptions-item label="配赠金额">{{ currentPlan.giftAmount }}</el-descriptions-item>
        <el-descriptions-item label="货值合计">{{ currentPlan.goodsAmount ?? '-' }}</el-descriptions-item>
        <el-descriptions-item label="让利差额(货品侧)">
          <span :style="{ color: parseFloat(currentPlan.discountDiff) > 0 ? '#e6a23c' : '' }">{{ currentPlan.discountDiff ?? '-' }}</span>
        </el-descriptions-item>
        <el-descriptions-item label="服务额度(驻店操作)">{{ currentPlan.serviceQuota ?? 0 }}</el-descriptions-item>
        <el-descriptions-item label="发货消耗">{{ currentPlan.shippedAmount ?? 0 }}</el-descriptions-item>
        <el-descriptions-item label="操作消耗">
          <span :style="{ color: parseFloat(currentPlan.operationConsumedAmount) > 0 ? '#e6a23c' : '' }">{{ currentPlan.operationConsumedAmount ?? 0 }}</span>
        </el-descriptions-item>
        <el-descriptions-item label="剩余金额">
          <span :style="{ color: parseFloat(currentPlan.remainingAmount) < 0 ? '#f56c6c' : '' }">{{ currentPlan.remainingAmount }}</span>
        </el-descriptions-item>
        <el-descriptions-item label="生效日期">{{ currentPlan.effectiveDate }}</el-descriptions-item>
        <el-descriptions-item label="失效日期">{{ currentPlan.expiryDate }}</el-descriptions-item>
        <el-descriptions-item label="审核状态">
          <el-tag :type="auditStatusType(currentPlan.auditStatus)">{{ auditStatusLabel(currentPlan.auditStatus) }}</el-tag>
        </el-descriptions-item>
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
      <el-divider content-position="left">配赠明细</el-divider>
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

      <template v-if="currentPlan.planType === '2'">
        <el-divider content-position="left">关联订单</el-divider>
        <el-table :data="currentPlan.orders || []" border size="small">
          <el-table-column label="订单编号" prop="orderNo" min-width="150" />
          <el-table-column label="客户姓名" prop="customerName" min-width="90" />
          <el-table-column label="门店" prop="storeName" min-width="110" show-overflow-tooltip />
          <el-table-column label="套餐名称" prop="packageName" min-width="120" show-overflow-tooltip />
          <el-table-column label="成交金额" prop="orderAmount" min-width="90" align="right" />
          <el-table-column label="实付金额" prop="paidAmount" min-width="90" align="right" />
          <el-table-column label="欠款金额" prop="owedAmount" min-width="90" align="right" />
        </el-table>
      </template>

    </el-dialog>

    <el-dialog :title="orderPlanTitle" v-model="orderPlanOpen" width="1300px" append-to-body @close="editingPlanId = undefined">
      <el-form label-width="100px" style="margin-bottom: 10px">
        <el-row>
          <el-col :span="10">
            <el-form-item label="方案名称" required>
              <el-input v-model="orderPlanForm.planName" placeholder="请输入方案名称" />
            </el-form-item>
          </el-col>
          <el-col :span="10">
            <el-form-item label="搜索订单">
              <el-input v-model="orderPlanQuery.keyword" placeholder="订单编号/客户姓名/门店" clearable @keyup.enter="loadOrderPlanList" @clear="loadOrderPlanList" />
            </el-form-item>
          </el-col>
        </el-row>
      </el-form>
      <el-table ref="orderPlanTableRef" :data="orderList" v-loading="orderPlanLoading" @selection-change="onOrderSelectionChange" border size="small">
        <el-table-column type="selection" width="45" align="center" />
        <el-table-column label="订单编号" prop="orderNo" min-width="150" />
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
      <div style="margin-top: 10px; font-weight: 600">已选 {{ orderSelection.length }} 单，实付合计（默认配赠金额）：¥{{ orderSelectionPaidTotal.toFixed(2) }}（货品实付 ¥{{ goodsPaidTotal.toFixed(2) }} + 服务额度 ¥{{ (orderSelectionPaidTotal - goodsPaidTotal).toFixed(2) }}）；勾选货品 {{ preShipCheckedCount }} 种，货值合计：¥{{ preShipGoodsTotal.toFixed(2) }}，货品让利差额：¥{{ (preShipGoodsTotal - goodsPaidTotal).toFixed(2) }}</div>
      <div style="margin-top: 4px; color: #909399; font-size: 12px">配赠金额默认=订单实付合计（可在方案详情中手工调整）；发货消耗按实付分摊单价扣减配赠额度，方案外货品按货值扣减；驻店/服务卡额度进操作消耗；让利仅展示，不占额度</div>
      <template #footer>
        <el-button type="primary" :disabled="orderSelection.length === 0" @click="submitOrderPlanForm">{{ editingPlanId ? '保存修改' : '生成订单方案' }}</el-button>
        <el-button @click="orderPlanOpen = false">取 消</el-button>
      </template>
    </el-dialog>


  </div>
</template>

<script setup name="Plan">
/**
 * @description 方案管理页面（企业维度）- 按企业查看/开方案/审核
 * @description 以企业为维度展示方案列表，提供方案开立（含品项明细/单位切换/金额计算）、
 * 方案审核/提交/状态切换等功能
 */
import { listEnterprise, listPlan, getPlan, addPlan, updatePlan, delPlan, submitAuditPlan, auditPlan, changePlanStatus, listOrdersForPlan, orderItemsForPlan } from "@/api/business/plan"
import { listProduct } from "@/api/wms/product"
import { changeEnterpriseStatus } from "@/api/business/enterprise"

const { proxy } = getCurrentInstance()
const { biz_product_unit, biz_product_spec } = proxy.useDict("biz_product_unit", "biz_product_spec")

function getUnitLabel(unit) {
  return proxy.selectDictLabel(biz_product_unit.value, unit)
}
function getSpecLabel(spec) {
  return proxy.selectDictLabel(biz_product_spec.value, spec)
}

const enterpriseList = ref([])
const loading = ref(true)
const showSearch = ref(true)
const total = ref(0)
const planOpen = ref(false)
const planTitle = ref("")
const planListOpen = ref(false)
const planList = ref([])
const planListLoading = ref(false)
const planDetailOpen = ref(false)
const currentPlan = ref({})
const currentEnterprise = ref({})
const productOptions = ref([])
const giftAmountManuallyModified = ref(false)
const isAutoCalc = ref(false)
const planNameManuallyModified = ref(false)

const data = reactive({
  queryParams: { pageNum: 1, pageSize: 10, enterpriseName: undefined },
  planForm: {},
  planRules: {
    planName: [{ required: true, message: "方案名称不能为空", trigger: "blur" }],
    commissionRate: [{ required: true, message: "分成比例不能为空", trigger: "blur" }],
    planAmount: [{ required: true, message: "方案金额不能为空", trigger: "blur" }],
    giftAmount: [{ required: true, message: "配赠金额不能为空", trigger: "blur" }]
  }
})

const { queryParams, planForm, planRules } = toRefs(data)

function auditStatusType(status) {
  const map = { '0': 'info', '1': 'warning', '2': 'success', '3': '', '4': 'danger' }
  return map[status] || 'info'
}

function auditStatusLabel(status) {
  const map = { '0': '草稿', '1': '待审核', '2': '已审核', '3': '已完成', '4': '已驳回' }
  return map[status] || '未知'
}

function getList() {
  loading.value = true
  listEnterprise(queryParams.value).then(res => {
    enterpriseList.value = res.rows
    total.value = res.total
    loading.value = false
  })
}

function handleQuery() { queryParams.value.pageNum = 1; getList() }
function resetQuery() { proxy.resetForm("queryRef"); handleQuery() }

function handleEnterpriseStatusChange(row, val) {
  const text = val === "0" ? "启用" : "停用"
  proxy.$modal.confirm('确认要"' + text + '""' + row.enterpriseName + '"吗？').then(() => {
    return changeEnterpriseStatus(row.enterpriseId, val)
  }).then(() => { proxy.$modal.msgSuccess(text + "成功") }).catch(() => { row.status = val === "0" ? "1" : "0" })
}

function handleViewPlans(row) {
  currentEnterprise.value = row
  planListOpen.value = true
  planListLoading.value = true
  listPlan({ enterpriseId: row.enterpriseId, pageNum: 1, pageSize: 100 }).then(res => {
    planList.value = res.rows
    planListLoading.value = false
  })
}

function handleAddPlan(row) {
  resetPlanForm()
  currentEnterprise.value = row
  planForm.value.enterpriseId = row.enterpriseId
  planForm.value.enterpriseName = row.enterpriseName
  planForm.value.planName = row.enterpriseName
  planOpen.value = true
  planTitle.value = "开方案 - " + row.enterpriseName
}

function handleEditPlan(row) {
  if (row.planType === '2') {
    // 订单方案：打开订单方案弹窗修改（可调整订单与预出货货品）
    handleEditOrderPlan(row)
    return
  }
  giftAmountManuallyModified.value = false
  planNameManuallyModified.value = true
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
    orderPlanForm.value.planName = plan.planName
    orderPlanQuery.enterpriseId = plan.enterpriseId
    orderPlanQuery.keyword = undefined
    orderPlanQuery.pageNum = 1
    currentEnterprise.value = { enterpriseId: plan.enterpriseId, enterpriseName: plan.enterpriseName }
    // 回填已选订单（biz_plan_order 快照 → 选单行结构）
    orderSelection.value = (plan.orders || []).map(o => ({
      orderId: o.orderId,
      orderNo: o.orderNo,
      customerName: o.customerName,
      storeName: o.storeName,
      packageName: o.packageName,
      dealAmount: o.orderAmount,
      paidAmount: o.paidAmount,
      owedAmount: o.owedAmount
    }))
    // 回填预出货货品（方案明细 → 预出货行结构，quantity/salePrice 均为副单位口径）
    preShipItems.value = (plan.items || []).map(it => ({
      productId: it.productId,
      productName: it.productName,
      spec: it.spec, unit: undefined,
      unitLabel: getUnitLabel(it.product?.unit) || it.spec || '', specLabel: getSpecLabel(it.product?.spec) || it.spec || '',
      packQty: it.packQty || 1,
      unitType: '2',
      qtySub: Number(it.quantity) || 0,
      quantity: Number(it.quantity) || 0,
      mainPrice: (Number(it.salePrice) || 0) * (it.packQty || 1),
      specPrice: Number(it.salePrice) || 0,
      salePrice: Number(it.salePrice) || 0,
      _checked: true
    }))
    orderPlanOpen.value = true
    orderPlanTitle.value = "修改订单方案 - " + (plan.enterpriseName || '')
    loadOrderPlanList()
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
    unitType: '1', _prevUnitType: '1', packQty: 1, quantity: 1, spec: '', salePrice: 0, amount: 0,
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
  const packQty = item.packQty > 0 ? item.packQty : 1
  const prevType = item._prevUnitType ?? item.unitType ?? '1'

  // _mainPrice 始终表示主单位价：按原单位口径回推后再随动单价
  if (!item._mainPrice && item.salePrice) {
    item._mainPrice = prevType === '2'
      ? Math.round((Number(item.salePrice) || 0) * packQty * 100) / 100
      : Math.round((Number(item.salePrice) || 0) * 100) / 100
  }

  if (item.unitType === '1') {
    item.salePrice = Math.round((item._mainPrice || 0) * 100) / 100
    item.spec = item.unitLabel || ''
  } else {
    item.salePrice = Math.round(((item._mainPrice || 0) / packQty) * 100) / 100
    item.spec = item.specLabel || ''
  }

  // 数量等值随动：整→拆 ×packQty、拆→整 ÷packQty
  if (prevType !== item.unitType) {
    const q = Number(item.quantity) || 0
    item.quantity = item.unitType === '1'
      ? Math.round((q / packQty) * 10000) / 10000
      : Math.round(q * packQty * 100) / 100
    item._prevUnitType = item.unitType
  }

  onItemQuantityChange(index)
}

function onItemQuantityChange(index) {
  const item = planForm.value.items[index]
  item.amount = (parseFloat(item.salePrice) || 0) * (parseFloat(item.quantity) || 0)
}

function submitPlanForm() {
  proxy.$refs["planRef"].validate(valid => {
    if (valid) {
      if (planForm.value.planId != undefined) {
        updatePlan(planForm.value).then(() => { proxy.$modal.msgSuccess("修改成功"); planOpen.value = false; handleViewPlans(currentEnterprise.value) })
      } else {
        addPlan({ ...planForm.value, planType: '1' }).then(() => { proxy.$modal.msgSuccess("新增成功"); planOpen.value = false; handleViewPlans(currentEnterprise.value) })
      }
    }
  })
}

function handleSubmitAudit(row) {
  proxy.$modal.confirm('确认提交审核？').then(() => {
    return submitAuditPlan(row.planId)
  }).then(() => { proxy.$modal.msgSuccess("提交成功"); handleViewPlans(currentEnterprise.value) }).catch(() => {})
}

function handleAuditPlan(row, passed) {
  const text = passed ? '通过' : '驳回'
  proxy.$modal.confirm('确认' + text + '？').then(() => {
    return auditPlan({ planId: row.planId, passed })
  }).then(() => { proxy.$modal.msgSuccess(text + "成功"); handleViewPlans(currentEnterprise.value) }).catch(() => {})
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
    detailUnitMode.value = '1'
    planDetailOpen.value = true
  })
}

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

// ============ 新增/修改订单方案 ============
const orderPlanOpen = ref(false)
const orderPlanTitle = ref("")
const orderPlanLoading = ref(false)
const orderList = ref([])
const orderTotal = ref(0)
const orderSelection = ref([])
const orderPlanQuery = reactive({ pageNum: 1, pageSize: 10, keyword: undefined, enterpriseId: undefined })
const orderPlanForm = ref({ planName: undefined })
const editingPlanId = ref(undefined) // 非空表示修改订单方案模式

// 已选订单实付合计（统一实付口径：默认配赠金额）
const orderSelectionPaidTotal = computed(() => {
  return orderSelection.value.reduce((sum, o) => sum + (parseFloat(o.paidAmount) || 0), 0)
})

// 勾选货品货值合计
const preShipGoodsTotal = computed(() => {
  return preShipItems.value
    .filter(r => r._checked && Number(r.qtySub) > 0)
    .reduce((sum, r) => sum + Number(r.qtySub || 0) * Number(r.specPrice || 0), 0)
})

// 货品实付合计（实付分摊单价×副单位数量）；驻店/服务卡实付=服务额度，不计货品让利
const goodsPaidTotal = computed(() => {
  return preShipItems.value
    .filter(r => r._checked && Number(r.qtySub) > 0)
    .reduce((sum, r) => {
      const unitPrice = Number(r.consumeUnitPrice) > 0 ? Number(r.consumeUnitPrice) : Number(r.specPrice || 0)
      return sum + Number(r.qtySub || 0) * unitPrice
    }, 0)
})

function handleAddOrderPlan(row) {
  editingPlanId.value = undefined
  orderPlanForm.value.planName = row.enterpriseName + '订单方案'
  orderPlanQuery.enterpriseId = row.enterpriseId
  orderPlanQuery.keyword = undefined
  orderPlanQuery.pageNum = 1
  orderSelection.value = []
  preShipItems.value = []
  currentEnterprise.value = row
  orderPlanTitle.value = "新增订单方案 - " + row.enterpriseName
  orderPlanOpen.value = true
  loadOrderPlanList()
}

function loadOrderPlanList() {
  orderPlanLoading.value = true
  const params = { ...orderPlanQuery }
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
      const table = proxy.refs?.orderPlanTableRef || proxy.$refs?.orderPlanTableRef
      if (!table) return
      orderList.value.forEach(row => {
        if (orderSelection.value.some(o => String(o.orderId) === String(row.orderId))) {
          table.toggleRowSelection(row, true)
        }
      })
    })
  }).catch(() => { orderPlanLoading.value = false })
}

function onOrderSelectionChange(selection) {
  orderSelection.value = selection
  loadPreShipItems()
}

// ============ 预出货货品（订单品项→货品展开，可勾选/调整数量） ============
const preShipItems = ref([])
const preShipAddProductId = ref(undefined)
const preShipProductOptions = ref([])
const preShipCheckedCount = computed(() => preShipItems.value.filter(r => r._checked).length)

function loadPreShipItems() {
  const ids = orderSelection.value.map(o => o.orderId)
  if (ids.length === 0) {
    preShipItems.value = []
    return
  }
  orderItemsForPlan({ orderIds: ids.join(',') }).then(res => {
    const rows = res.data || []
    // 保留用户已调整的数量/勾选/单位状态，新增默认勾选（默认副单位，与数量口径一致）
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
        unitType: '2',
        qtySub: Number(r.quantity) || 0, // 副单位总量（换算基准）
        quantity: Number(r.quantity) || 0,
        salePrice: Number(r.specPrice ?? r.salePrice ?? 0),
        _checked: true
      }
      if (prev) {
        base.unitType = prev.unitType
        base.qtySub = prev.qtySub
        base.quantity = prev.quantity
        base.salePrice = prev.salePrice
        base._checked = prev._checked
      }
      return base
    })
    // 保留手动添加的货品（不在订单展开结果中的行，从旧数据提取）
    const expandIds = new Set(rows.map(r => String(r.productId)))
    const extras = [...old.values()].filter(r => !expandIds.has(String(r.productId)))
    if (extras.length > 0) {
      preShipItems.value = [...preShipItems.value, ...extras]
    }
  })
}

// 单位类型切换：数量/单价自动换算，保持副单位总量不变
function onPreShipUnitChange(row) {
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
      packQty: p.packQty || 1, unitType: '2',
      qtySub: 1, quantity: 1,
      mainPrice, specPrice, salePrice: specPrice,
      _checked: true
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
  const payload = {
    enterpriseId: orderPlanQuery.enterpriseId,
    planName: orderPlanForm.value.planName,
    orderIds: orderSelection.value.map(o => o.orderId),
    items: checkedItems.map(r => ({
      productId: r.productId,
      productName: r.productName,
      spec: r.unitType === '1' ? (r.unitLabel || '') : (r.specLabel || ''),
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
      handleViewPlans(currentEnterprise.value)
    }).catch(() => {})
  } else {
    addPlan({ ...payload, planType: '2' }).then(() => {
      proxy.$modal.msgSuccess("订单方案创建成功，已保存为草稿，请提交审核")
      orderPlanOpen.value = false
      handleViewPlans(currentEnterprise.value)
    }).catch(() => {})
  }
}

getList()
</script>
