<template>
  <view class="order-container">
    <view class="search-section">
      <view class="search-box">
        <u-icon name="search" size="16" color="#86909C"></u-icon>
        <input class="search-input" type="text" v-model="queryParams.keyword" placeholder="搜索订单编号/客户" placeholder-class="search-placeholder" confirm-type="search" @input="onSearchInput" @confirm="handleSearch" />
        <view v-if="queryParams.keyword" class="clear-btn" @click="clearKeyword">
          <u-icon name="close-circle-fill" size="14" color="#C9CDD4"></u-icon>
        </view>
        <view class="filter-btn" @click="toggleFilter">
          <text>筛选</text>
          <u-icon name="arrow-down" size="12" :class="{ 'icon-rotate': showFilter }"></u-icon>
        </view>
      </view>
    </view>

    <view v-if="hasActiveFilters" class="active-filters">
      <scroll-view scroll-x class="filter-scroll">
        <view class="filter-tags">
          <view v-if="queryParams.enterpriseId" class="filter-tag active" @click="clearFilter('enterpriseId')">
            <text>{{ getEnterpriseName(queryParams.enterpriseId) }}</text><u-icon name="close" size="12"></u-icon>
          </view>
          <view v-if="queryParams.storeId" class="filter-tag active" @click="clearFilter('storeId')">
            <text>{{ getStoreName(queryParams.storeId) }}</text><u-icon name="close" size="12"></u-icon>
          </view>
          <view v-if="queryParams.creatorUserId" class="filter-tag active" @click="clearFilter('creatorUserId')">
            <text>{{ getEmployeeName(queryParams.creatorUserId) }}</text><u-icon name="close" size="12"></u-icon>
          </view>
          <view v-if="queryParams.deptId" class="filter-tag active" @click="clearFilter('deptId')">
            <text>部门:{{ getDeptName(queryParams.deptId) }}</text><u-icon name="close" size="12"></u-icon>
          </view>
          <view v-if="queryParams.salespersonId" class="filter-tag active" @click="clearFilter('salespersonId')">
            <text>销售:{{ getEmployeeName(queryParams.salespersonId) }}</text><u-icon name="close" size="12"></u-icon>
          </view>
          <view v-if="queryParams.managerId" class="filter-tag active" @click="clearFilter('managerId')">
            <text>管理:{{ getEmployeeName(queryParams.managerId) }}</text><u-icon name="close" size="12"></u-icon>
          </view>
          <view v-if="queryParams.sourceType" class="filter-tag active" @click="clearFilter('sourceType')">
            <text>{{ getSourceTypeName(queryParams.sourceType) }}</text><u-icon name="close" size="12"></u-icon>
          </view>
          <view v-if="queryParams.beginTime" class="filter-tag active" @click="clearFilter('beginTime')">
            <text>起:{{ queryParams.beginTime }}</text><u-icon name="close" size="12"></u-icon>
          </view>
          <view v-if="queryParams.endTime" class="filter-tag active" @click="clearFilter('endTime')">
            <text>止:{{ queryParams.endTime }}</text><u-icon name="close" size="12"></u-icon>
          </view>
          <view v-if="queryParams.status !== '' && queryParams.status !== undefined" class="filter-tag active" @click="clearFilter('status')">
            <text>{{ getOrderStatusName(queryParams.status) }}</text><u-icon name="close" size="12"></u-icon>
          </view>
        </view>
      </scroll-view>
    </view>

    <u-popup :show="showFilter" mode="top" round="16" @close="toggleFilter">
      <view class="popup-content">
        <view class="popup-title">筛选条件</view>
        <view class="form-item">
          <view class="form-label">企业</view>
          <view class="form-select" @click="showEnterprisePicker = true">
            <text :class="queryParams.enterpriseId ? 'selected-text' : 'placeholder-text'">
              {{ queryParams.enterpriseId ? getEnterpriseName(queryParams.enterpriseId) : '请选择企业' }}
            </text>
            <u-icon name="arrow-right" size="14" color="#C9CDD4"></u-icon>
          </view>
        </view>
        <view class="form-item">
          <view class="form-label">门店</view>
          <view class="form-select" @click="showStorePicker = true">
            <text :class="queryParams.storeId ? 'selected-text' : 'placeholder-text'">
              {{ queryParams.storeId ? getStoreName(queryParams.storeId) : '请选择门店' }}
            </text>
            <u-icon name="arrow-right" size="14" color="#C9CDD4"></u-icon>
          </view>
        </view>
        <view class="form-item">
          <view class="form-label">开单员工</view>
          <view class="form-select" @click="openAttrSelect('creator')">
            <text :class="queryParams.creatorUserId ? 'selected-text' : 'placeholder-text'">
              {{ queryParams.creatorUserId ? getEmployeeName(queryParams.creatorUserId) : '请选择员工' }}
            </text>
            <u-icon name="arrow-right" size="14" color="#C9CDD4"></u-icon>
          </view>
        </view>
        <view class="form-item">
          <view class="form-label">所属部门</view>
          <view class="form-select" @click="openAttrSelect('dept')">
            <text :class="queryParams.deptId ? 'selected-text' : 'placeholder-text'">
              {{ queryParams.deptId ? getDeptName(queryParams.deptId) : '请选择部门' }}
            </text>
            <u-icon name="arrow-right" size="14" color="#C9CDD4"></u-icon>
          </view>
        </view>
        <view class="form-item">
          <view class="form-label">销售人</view>
          <view class="form-select" @click="openAttrSelect('salesperson')">
            <text :class="queryParams.salespersonId ? 'selected-text' : 'placeholder-text'">
              {{ queryParams.salespersonId ? getEmployeeName(queryParams.salespersonId) : '请选择销售人' }}
            </text>
            <u-icon name="arrow-right" size="14" color="#C9CDD4"></u-icon>
          </view>
        </view>
        <view class="form-item">
          <view class="form-label">管理人</view>
          <view class="form-select" @click="openAttrSelect('manager')">
            <text :class="queryParams.managerId ? 'selected-text' : 'placeholder-text'">
              {{ queryParams.managerId ? getEmployeeName(queryParams.managerId) : '请选择管理人' }}
            </text>
            <u-icon name="arrow-right" size="14" color="#C9CDD4"></u-icon>
          </view>
        </view>
        <view class="form-item">
          <view class="form-label">来源类型</view>
          <view class="form-options">
            <view v-for="item in sourceTypeOptions" :key="item.value" class="option-tag" :class="{ active: queryParams.sourceType === item.value }" @click="queryParams.sourceType = queryParams.sourceType === item.value ? '' : item.value">{{ item.label }}</view>
          </view>
        </view>
        <view class="form-item">
          <view class="form-label">开始日期</view>
          <view class="form-select" @click="openStartDatePicker()">
            <text :class="queryParams.beginTime ? 'selected-text' : 'placeholder-text'">
              {{ queryParams.beginTime || '请选择开始日期' }}
            </text>
            <u-icon name="arrow-right" size="14" color="#C9CDD4"></u-icon>
          </view>
        </view>
        <view class="form-item">
          <view class="form-label">结束日期</view>
          <view class="form-select" @click="openEndDatePicker()">
            <text :class="queryParams.endTime ? 'selected-text' : 'placeholder-text'">
              {{ queryParams.endTime || '请选择结束日期' }}
            </text>
            <u-icon name="arrow-right" size="14" color="#C9CDD4"></u-icon>
          </view>
        </view>
        <view class="form-item">
          <view class="form-label">订单状态</view>
          <view class="form-options">
            <view v-for="item in orderStatusOptions" :key="item.value" class="option-tag" :class="{ active: queryParams.status === item.value }" @click="queryParams.status = queryParams.status === item.value ? '' : item.value">{{ item.label }}</view>
          </view>
        </view>
        <view class="popup-actions">
          <u-button type="info" plain text="重置" @click="resetFilter"></u-button>
          <u-button type="primary" text="确定" @click="confirmFilter"></u-button>
        </view>
      </view>
    </u-popup>

    <!-- 归属/员工筛选选择弹窗：底部弹窗+搜索+单选，部门/员工统一交互 -->
    <u-popup :show="showAttrSelect" mode="bottom" round="16" @close="showAttrSelect = false">
      <view class="attr-select-popup">
        <view class="attr-popup-header">
          <text class="popup-title">{{ attrSelectTitle }}</text>
          <view class="attr-popup-close" @click="showAttrSelect = false">
            <u-icon name="close" size="20" color="#86909C"></u-icon>
          </view>
        </view>
        <view class="attr-popup-body">
          <view class="attr-search-bar">
            <u-search v-model="attrKeyword" :placeholder="'搜索' + attrSelectTitle" :showAction="false"></u-search>
          </view>
          <scroll-view scroll-y class="attr-list">
            <view
              v-for="opt in filteredAttrOptions"
              :key="opt.value"
              class="attr-option"
              @click="selectAttrOption(opt)"
            >
              <text class="attr-name">{{ opt.label }}</text>
              <u-icon v-if="currentAttrValue === opt.value" name="checkmark-circle-fill" size="22" color="#3D6DF7"></u-icon>
              <view v-else class="radio-empty"></view>
            </view>
            <u-empty v-if="filteredAttrOptions.length === 0" mode="search" text="未找到选项" :marginTop="20"></u-empty>
          </scroll-view>
        </view>
      </view>
    </u-popup>

    <view class="picker-placeholder">
      <u-picker :show="showEnterprisePicker" :columns="enterprisePickerColumns" keyName="enterpriseName" @confirm="onEnterprisePickerConfirm" @cancel="showEnterprisePicker = false" @close="showEnterprisePicker = false"></u-picker>
      <u-picker :show="showStorePicker" :columns="storePickerColumns" keyName="storeName" @confirm="onStorePickerConfirm" @cancel="showStorePicker = false" @close="showStorePicker = false"></u-picker>
      <u-datetime-picker :show="showStartDatePicker" mode="date" v-model="startDatePickerModel" @confirm="onStartDateConfirm" @cancel="showStartDatePicker = false" @close="showStartDatePicker = false"></u-datetime-picker>
      <u-datetime-picker :show="showEndDatePicker" mode="date" v-model="endDatePickerModel" @confirm="onEndDateConfirm" @cancel="showEndDatePicker = false" @close="showEndDatePicker = false"></u-datetime-picker>
    </view>

    <!-- 退单申请弹窗（支持品项/数量级部分退：勾选品项+退数量） -->
    <u-popup :show="refundApplyOpen" mode="bottom" round="16" @close="refundApplyOpen = false">
      <view class="refund-popup">
        <view class="refund-title">退单申请</view>
        <view class="refund-info-card">
          <view class="refund-info-row"><text class="ri-label">已收金额</text><text class="ri-value">¥{{ Number(refundCalc.receivedAmount || 0).toFixed(2) }}</text></view>
          <view class="refund-info-row"><text class="ri-label">已核销价值</text><text class="ri-value">¥{{ Number(refundCalc.consumedAmount || 0).toFixed(2) }}</text></view>
          <view class="refund-info-row"><text class="ri-label">可退上限</text><text class="ri-value">¥{{ Number(refundCalc.refundableAmount || 0).toFixed(2) }}</text></view>
          <view class="refund-info-row"><text class="ri-label">本次退款金额</text><text class="ri-value primary">¥{{ refundSelectedAmount.toFixed(2) }}</text></view>
        </view>
        <view v-if="refundCalc.items && refundCalc.items.length > 0" class="refund-items">
          <view class="ri-items-title">退单品项（勾选并填写退数量，可退=购买−已核销−已退）</view>
          <view v-for="(ri, idx) in refundCalc.items" :key="idx" class="ri-item-row">
            <view class="ri-item-check" @click="toggleRefundItem(ri)">
              <u-icon :name="ri._checked ? 'checkbox-mark' : ''" :color="ri._checked ? '#2979ff' : '#c8c9cc'" size="16" />
            </view>
            <view class="ri-item-main">
              <view class="ri-item-line">
                <text class="ri-item-name">{{ ri.productName }}</text>
                <text class="ri-item-amt">¥{{ ((ri._checked ? (ri.refundQuantity || 0) : 0) * ri.unitPrice).toFixed(2) }}</text>
              </view>
              <view class="ri-item-line">
                <text class="ri-item-sub">¥{{ Number(ri.unitPrice || 0).toFixed(2) }} × 可退 {{ ri.refundableQuantity }}</text>
                <view class="ri-item-qty" v-if="ri._checked">
                  <text class="qty-btn" @click="stepRefundQty(ri, -1)">−</text>
                  <input class="qty-input" type="number" v-model="ri.refundQuantity" :disabled="ri.refundableQuantity <= 0" />
                  <text class="qty-btn" @click="stepRefundQty(ri, 1)">+</text>
                </view>
              </view>
              <!-- 已核销/已退 独立第二行显示，避免长文本折行不规整 -->
              <view class="ri-item-line">
                <text class="ri-item-sub">（已核销 {{ ri.usedQuantity }}、已退 {{ ri.refundedQuantity || 0 }}）</text>
              </view>
            </view>
          </view>
        </view>
        <view class="refund-form-item">
          <view class="refund-form-label"><text>*</text> 退单原因</view>
          <textarea class="refund-reason-input" v-model="refundApplyForm.refundReason" placeholder="请输入退单原因" :maxlength="200" />
        </view>
        <view class="refund-actions">
          <u-button type="info" plain text="取 消" @click="refundApplyOpen = false"></u-button>
          <u-button type="primary" text="提交申请" :loading="refundSubmitting" @click="submitRefundApply"></u-button>
        </view>
      </view>
    </u-popup>

    <!-- 财务终审弹窗 -->
    <u-popup :show="refundAuditOpen" mode="bottom" round="16" @close="refundAuditOpen = false">
      <view class="refund-popup">
        <view class="refund-title">退单财务终审</view>
        <view class="refund-info-card">
          <view class="refund-info-row"><text class="ri-label">订单编号</text><text class="ri-value">{{ refundAuditForm.orderNo }}</text></view>
          <view class="refund-info-row"><text class="ri-label">申请人</text><text class="ri-value">{{ refundAuditForm.applyBy || '-' }}</text></view>
          <view class="refund-info-row"><text class="ri-label">已收金额</text><text class="ri-value">¥{{ Number(refundAuditForm.receivedAmount || 0).toFixed(2) }}</text></view>
          <view class="refund-info-row"><text class="ri-label">已消耗价值</text><text class="ri-value">¥{{ Number(refundAuditForm.consumedAmount || 0).toFixed(2) }}</text></view>
          <view class="refund-info-row"><text class="ri-label">申请退款额</text><text class="ri-value primary">¥{{ Number(refundAuditForm.refundAmount || 0).toFixed(2) }}</text></view>
          <view class="refund-info-row reason-row"><text class="ri-label">退单原因</text><text class="ri-value reason-text">{{ refundAuditForm.refundReason || '-' }}</text></view>
        </view>
        <view v-if="refundAuditForm.items && refundAuditForm.items.length > 0" class="refund-items">
          <view class="ri-items-title">品项消耗明细</view>
          <view v-for="(ri, idx) in refundAuditForm.items" :key="idx" class="ri-item-row">
            <text class="ri-item-name">{{ ri.productName }}</text>
            <text class="ri-item-qty">退{{ ri.refundQuantity }}次</text>
            <text class="ri-item-amt">¥{{ Number(ri.refundAmount || 0).toFixed(2) }}</text>
          </view>
        </view>
        <view class="refund-form-item">
          <view class="refund-form-label"><text>*</text> 最终退款金额</view>
          <view class="refund-amount-row">
            <input class="refund-amount-input" type="digit" v-model="refundAuditForm.finalAmount" placeholder="0.00" />
            <text class="refund-max-btn" @click="refundAuditForm.finalAmount = refundAuditForm.refundAmount">申请额</text>
          </view>
        </view>
        <view class="refund-warn">退款生效后订单立即终结、套餐作废，不可恢复！</view>
        <view class="refund-actions">
          <u-button type="info" plain text="取 消" @click="refundAuditOpen = false"></u-button>
          <u-button type="error" text="确认退款生效" :loading="refundAuditSubmitting" @click="submitRefundFinanceAudit"></u-button>
        </view>
      </view>
    </u-popup>

    <scroll-view scroll-y class="list-scroll" @scrolltolower="loadMore" refresher-enabled :refresher-triggered="refreshing" @refresherrefresh="onPullDownRefresh">
      <view v-if="orderList.length > 0" class="card-list">
        <view v-for="item in orderList" :key="item.order_id || item.orderId" class="order-card" @click="goDetail(item)">
          <view class="card-header">
            <view class="header-left">
              <u-icon name="order" size="15" color="#3D6DF7" style="margin-right: 8rpx; flex-shrink: 0;" />
              <text class="order-no">{{ displayOrderNo(item) }}</text>
              <u-tag :text="getSourceTypeLabel(item)" size="mini" :type="getSourceTagType(item)" />
              <u-tag v-if="getPaymentMethodLabel(item)" :text="getPaymentMethodLabel(item)" size="mini" :type="getPaymentMethodTagType(item)" />
            </view>
            <view class="status-tag" :class="getStatusTagClass(item)">{{ getStatusTagText(item) }}</view>
          </view>
          <view class="card-body">
            <view class="info-row">
              <view class="info-item"><text class="label">企业</text><text class="value">{{ item.enterprise_name || item.enterpriseName || '-' }}</text></view>
              <view class="info-item"><text class="label">门店</text><text class="value">{{ item.store_name || item.storeName || '-' }}</text></view>
            </view>
            <view class="info-row">
              <view class="info-item"><text class="label">客户</text><text class="value">{{ item.customer_name || item.customerName || '-' }}</text></view>
              <view class="info-item"><text class="label">店销</text><text class="value">{{ item.store_dealer || item.storeDealer || '-' }}</text></view>
            </view>
            <view class="info-row">
              <view class="info-item"><text class="label">开单</text><text class="value">{{ item.creator_user_name || item.creatorUserName || '-' }}</text></view>
              <view class="info-item"><text class="label">部门</text><text class="value">{{ item.dept_name || item.deptName || '-' }}</text></view>
            </view>
            <view class="info-row" v-if="item.salesperson_names || item.salespersonNames || item.manager_names || item.managerNames">
              <view class="info-item"><text class="label">销售</text><text class="value">{{ item.salesperson_names || item.salespersonNames || '-' }}</text></view>
              <view class="info-item"><text class="label">管理</text><text class="value">{{ item.manager_names || item.managerNames || '-' }}</text></view>
            </view>
            <view class="info-row">
              <view class="info-item"><text class="label">金额</text><text class="value amount">¥{{ getDisplayAmount(item) }}</text></view>
              <view class="info-item"><text class="label">时间</text><text class="value">{{ formatTime(item.create_time || item.createTime) }}</text></view>
            </view>
            <!-- 双审开关（与Web端 order/index.vue 对齐；退单锁定或订单已取消/已退款时禁用） -->
            <view v-if="canShowAuditRow(item)" class="audit-row" @click.stop>
              <view class="audit-col" v-if="canShowEnterpriseAuditSwitch(item)">
                <text class="audit-label">企业审核</text>
                <u-switch
                  :modelValue="fEnterpriseAudit(item) === '1'"
                  :disabled="!!getAuditLoading(fOrderId(item), 'e')"
                  size="22"
                  activeColor="#3D6DF7"
                  inactiveColor="#C9CDD4"
                  @change="(val) => handleEnterpriseAuditChange(item, val)"
                />
              </view>
              <view class="audit-col" v-if="canShowFinanceAuditSwitch(item)">
                <text class="audit-label">财务审核</text>
                <u-switch
                  :modelValue="fFinanceAudit(item) === '1'"
                  :disabled="!!getAuditLoading(fOrderId(item), 'f') || fEnterpriseAudit(item) !== '1'"
                  size="22"
                  activeColor="#18A058"
                  inactiveColor="#C9CDD4"
                  @change="(val) => handleFinanceAuditChange(item, val)"
                />
              </view>
            </view>
          </view>
          <view class="card-actions" v-if="hasAnyAction(item)">
            <view class="action-btn edit" v-if="canEditOrder(item) && checkPermi('business:sales:edit')" @click.stop="goEdit(item)">编辑</view>
            <view class="action-btn refund" v-if="canRefundOrder(item) && checkPermi('business:order:refund')" @click.stop="handleRefundApply(item)">退单</view>
            <view class="action-btn refund disabled" v-else-if="isRefundHint(item) && checkPermi('business:order:refund')" @click.stop="showRefundHint">退单</view>
            <view class="action-btn refund" v-if="canWithdrawRefund(item) && checkPermi('business:order:refund')" @click.stop="handleRefundCancel(item)">撤回退单</view>
            <view class="action-btn audit" v-if="canRefundAudit(item) && checkPermi('business:order:refundAudit')" @click.stop="handleRefundAudit(item)">退单审核</view>
            <view class="action-btn reorder" v-if="canReorder(item) && checkPermi('business:sales:add')" @click.stop="handleReorder(item)">重新开单</view>
            <view class="action-btn cancel" v-if="canCancelOrder(item) && checkPermi('business:order:cancel')" @click.stop="cancelOrder(item)">取消订单</view>
          </view>
        </view>
      </view>
      <u-empty v-else-if="!loading" mode="data" text="暂无订单数据" :marginTop="100"></u-empty>
      <u-loadmore :status="loadStatus" :loading-text="'加载中...'" :loadmore-text="'上拉加载更多'" :nomore-text="'没有更多了'" :marginTop="20" />
    </scroll-view>
  </view>
</template>

<script setup>
import { ref, reactive, onMounted, computed, onUnmounted } from 'vue'
import { onShow } from '@dcloudio/uni-app'
import { listSalesOrder, cancelOrder as cancelOrderApi, getSalesOrder, reorder, calcRefund, applyRefund, refundEnterpriseAudit, refundFinanceAudit, cancelRefund, enterpriseAudit, financeAudit } from '@/api/business/salesOrder'
import { listEnterprise } from '@/api/business/enterprise'
import { listStore } from '@/api/business/store'
import { listEmployeeConfig } from '@/api/business/employeeConfig'
import { deptTreeSelect } from '@/api/system/user'
import { useDictStore } from '@/store/modules/dict'
import { usePaymentMethod } from '@/composables/usePaymentMethod'
import { checkPermi } from '@/utils/permission'


const dictStore = useDictStore()
const orderList = ref([])
const loading = ref(false)
const refreshing = ref(false)
const loadStatus = ref('loadmore')
const showFilter = ref(false)
const showEnterprisePicker = ref(false)
const showStorePicker = ref(false)
// 归属/员工筛选选择弹窗（部门/开单员工/销售人/管理人共用）
const showAttrSelect = ref(false)
const attrSelectTarget = ref('dept')
const attrKeyword = ref('')

const enterpriseOptions = ref([])
const storeOptions = ref([])
const employeeOptions = ref([])
const deptOptions = ref([])

let searchTimer = null
onUnmounted(() => { clearTimeout(searchTimer) })

const hasActiveFilters = computed(() => queryParams.enterpriseId || queryParams.storeId || queryParams.creatorUserId || queryParams.deptId || queryParams.salespersonId || queryParams.managerId || queryParams.sourceType || queryParams.beginTime || queryParams.endTime || (queryParams.status !== '' && queryParams.status !== undefined))

const queryParams = reactive({ pageNum: 1, pageSize: 10, keyword: '', enterpriseId: '', storeId: '', creatorUserId: '', deptId: '', salespersonId: '', managerId: '', sourceType: '', beginTime: '', endTime: '', status: '' })

const orderStatusOptions = ref([
  { label: '待确认', value: '0' },
  { label: '企业已审', value: '1' },
  { label: '财务已审', value: '2' },
  { label: '已取消', value: '4' },
  { label: '已退款', value: '5' }
])

const sourceTypeOptions = ref([
  { label: '开单', value: '0' },
  { label: '操作', value: '1' },
  { label: '还款', value: '2' },
  { label: '手动', value: '3' }
])

const showStartDatePicker = ref(false)
const showEndDatePicker = ref(false)
const startDatePickerModel = ref(Date.now())
const endDatePickerModel = ref(Date.now())

function openStartDatePicker() {
  startDatePickerModel.value = queryParams.beginTime ? new Date(queryParams.beginTime).getTime() : Date.now()
  showStartDatePicker.value = true
}

function openEndDatePicker() {
  endDatePickerModel.value = queryParams.endTime ? new Date(queryParams.endTime).getTime() : Date.now()
  showEndDatePicker.value = true
}

function getSourceTypeName(value) {
  const item = sourceTypeOptions.value.find(t => t.value === String(value))
  return item ? item.label : ''
}

function formatDate(timestamp) {
  const d = new Date(timestamp)
  const y = d.getFullYear()
  const m = String(d.getMonth() + 1).padStart(2, '0')
  const day = String(d.getDate()).padStart(2, '0')
  return `${y}-${m}-${day}`
}

function onStartDateConfirm(e) {
  queryParams.beginTime = formatDate(e.value)
  showStartDatePicker.value = false
}

function onEndDateConfirm(e) {
  queryParams.endTime = formatDate(e.value)
  showEndDatePicker.value = false
}

const enterprisePickerColumns = computed(() => [enterpriseOptions.value])
const storePickerColumns = computed(() => [storeOptions.value])
// 归属/员工选择弹窗：选项/标题按目标切换（部门/开单员工/销售人/管理人共用一套底部弹窗+搜索交互）
const attrSelectTitle = computed(() => ({ dept: '所属部门', creator: '开单员工', salesperson: '销售人', manager: '管理人' }[attrSelectTarget.value] || '请选择'))
const attrOptions = computed(() => {
  if (attrSelectTarget.value === 'dept') {
    return deptOptions.value.map(d => ({ value: d.deptId, label: d.deptName }))
  }
  return employeeOptions.value.map(u => ({ value: u.userId, label: u.nickName || u.userName || '未设置姓名' }))
})
const filteredAttrOptions = computed(() => {
  const kw = attrKeyword.value.trim()
  return kw ? attrOptions.value.filter(o => (o.label || '').includes(kw)) : attrOptions.value
})
const currentAttrValue = computed(() => {
  const map = { dept: queryParams.deptId, creator: queryParams.creatorUserId, salesperson: queryParams.salespersonId, manager: queryParams.managerId }
  return map[attrSelectTarget.value]
})

function openAttrSelect(target) {
  attrSelectTarget.value = target
  attrKeyword.value = ''
  showAttrSelect.value = true
}

function selectAttrOption(opt) {
  const map = { dept: 'deptId', creator: 'creatorUserId', salesperson: 'salespersonId', manager: 'managerId' }
  queryParams[map[attrSelectTarget.value]] = opt.value
  showAttrSelect.value = false
}

function displayOrderNo(item) {
  const no = item.order_no || item.orderNo
  if (no) return no
  const id = item.order_id || item.orderId
  if (!id) return '-'
  return 'SO' + String(id).padStart(8, '0')
}

function getSourceTypeLabel(item) {
  const source = String(item.source_type || item.sourceType || '0')
  return dictStore.getDictLabel('biz_source_type', source)
}

function getSourceTagType(item) {
  const source = String(item.source_type || item.sourceType || '0')
  return dictStore.getDictTagType('biz_source_type', source)
}

/** 付款方式名称：统一从字典 biz_payment_method 加载 */
const { loadPaymentMethods, getPaymentMethodName: dictPaymentMethodName } = usePaymentMethod()
function getPaymentMethodLabel(item) {
  const method = item.payment_method || item.paymentMethod
  if (!method) return ''
  return dictPaymentMethodName(method)
}

function getPaymentMethodTagType(item) {
  const method = item.payment_method || item.paymentMethod
  const map = { cash: 'warning', card: 'success', gift: '' }
  return map[method] || 'info'
}

function getOrderStatusName(status) {
  const s = String(status === null || status === undefined ? '' : status)
  const item = orderStatusOptions.value.find(opt => opt.value === s)
  return item ? item.label : '未知'
}

function formatTime(time) {
  if (!time) return ''
  return time.substring(0, 10)
}

async function loadEnterpriseOptions() {
  try {
    const response = await listEnterprise({ pageNum: 1, pageSize: 100 })
    const data = response.data || response
    enterpriseOptions.value = data.rows || []
  } catch (e) { console.error('获取企业列表失败:', e) }
}

async function loadStoreOptions() {
  try {
    const params = { pageNum: 1, pageSize: 100, ...(queryParams.enterpriseId ? { enterpriseId: queryParams.enterpriseId } : {}) }
    const response = await listStore(params)
    const data = response.data || response
    storeOptions.value = data.rows || []
  } catch (e) { console.error('获取门店列表失败:', e) }
}

async function loadEmployeeOptions() {
  try {
    const response = await listEmployeeConfig({ pageNum: 1, pageSize: 100 })
    const data = response.data || response
    employeeOptions.value = data.rows || []
  } catch (e) { console.error('获取员工列表失败:', e) }
}

function onEnterprisePickerConfirm({ value }) {
  const selected = value[0]
  if (selected) {
    queryParams.enterpriseId = selected.enterpriseId
    queryParams.storeId = ''
    storeOptions.value = []
    loadStoreOptions()
  }
  showEnterprisePicker.value = false
}

function onStorePickerConfirm({ value }) {
  const selected = value[0]
  if (selected) {
    queryParams.storeId = selected.storeId
  }
  showStorePicker.value = false
}

function getEnterpriseName(id) {
  const item = enterpriseOptions.value.find(e => String(e.enterpriseId) === String(id))
  return item ? item.enterpriseName : ''
}

function getStoreName(id) {
  const item = storeOptions.value.find(s => String(s.storeId) === String(id))
  return item ? item.storeName : ''
}

function getEmployeeName(id) {
  const item = employeeOptions.value.find(e => String(e.userId) === String(id))
  return item ? (item.nickName || item.userName || '') : ''
}

function getDeptName(id) {
  const item = deptOptions.value.find(d => String(d.deptId) === String(id))
  return item ? item.deptName : ''
}

function flattenDeptTree(nodes, out = []) {
  for (const n of nodes || []) {
    out.push({ deptId: n.id, deptName: n.label })
    if (n.children && n.children.length) flattenDeptTree(n.children, out)
  }
  return out
}

function getDisplayAmount(item) {
  const sourceType = item.source_type || item.sourceType
  if (sourceType === '2') {
    return Number(item.paid_amount || item.paidAmount || 0).toFixed(2)
  }
  return Number(item.deal_amount || item.dealAmount || 0).toFixed(2)
}

async function getList(isRefresh = false) {
  if (loading.value) return
  loading.value = true
  if (isRefresh) { queryParams.pageNum = 1; loadStatus.value = 'loadmore' }
  try {
    const params = { ...queryParams }
    if (params.keyword) { params.orderNo = params.keyword; params.customerName = params.keyword }
    delete params.keyword
    // 筛选参数名对齐后端 selectOrderList 口径（与 PC 订单列表一致）
    params.orderStatus = params.status
    params.startDate = params.beginTime
    params.endDate = params.endTime
    delete params.status
    delete params.beginTime
    delete params.endTime
    const response = await listSalesOrder(params)
    const data = response.data || response
    const list = data.rows || []
    const total = data.total || 0
    orderList.value = isRefresh ? list : [...orderList.value, ...list]
    loadStatus.value = orderList.value.length >= total ? 'nomore' : 'loadmore'
  } catch (e) { console.error('获取订单列表失败:', e); loadStatus.value = 'error'; if (!isRefresh) queryParams.pageNum-- }
  finally { loading.value = false; refreshing.value = false }
}

function loadMore() { if (loading.value || loadStatus.value === 'nomore') return; loadStatus.value = 'loading'; queryParams.pageNum++; getList() }
function onPullDownRefresh() { refreshing.value = true; getList(true) }
function handleSearch() { getList(true) }
function onSearchInput() { if (searchTimer) clearTimeout(searchTimer); searchTimer = setTimeout(() => handleSearch(), 500) }
function clearKeyword() { queryParams.keyword = ''; handleSearch() }
function toggleFilter() { showFilter.value = !showFilter.value }
function resetFilter() { queryParams.enterpriseId = ''; queryParams.storeId = ''; queryParams.creatorUserId = ''; queryParams.deptId = ''; queryParams.salespersonId = ''; queryParams.managerId = ''; queryParams.sourceType = ''; queryParams.beginTime = ''; queryParams.endTime = ''; queryParams.status = ''; storeOptions.value = [] }
function confirmFilter() { showFilter.value = false; getList(true) }
function clearFilter(field) {
  if (field === 'enterpriseId') {
    queryParams.enterpriseId = ''
    queryParams.storeId = ''
    storeOptions.value = []
    loadStoreOptions()
  } else {
    queryParams[field] = ''
  }
  getList(true)
}

function goDetail(item) {
  const sourceType = String(item.source_type || item.sourceType || '0')
  const id = item.order_id || item.orderId
  if (sourceType === '1') {
    const cid = item.customer_id || item.customerId || ''
    const cname = encodeURIComponent(item.customer_name || item.customerName || '')
    const sname = encodeURIComponent(item.store_name || item.storeName || '')
    const ename = encodeURIComponent(item.enterprise_name || item.enterpriseName || '')
    uni.navigateTo({ url: `/pages/business/sales/operation?customerId=${cid}&customerName=${cname}&storeName=${sname}&enterpriseName=${ename}` })
  } else {
    uni.navigateTo({ url: `/pages/business/order/detail?id=${id}` })
  }
}

async function cancelOrder(item) {
  try {
    uni.showModal({
      title: '提示',
      content: '确定要取消该订单吗？',
      success: async (res) => {
        if (res.confirm) {
          await cancelOrderApi(item.order_id || item.orderId)
          uni.$u.toast('取消成功')
          getList(true)
        }
      }
    })
  } catch (e) {
    uni.$u.toast(e.message || '取消失败')
  }
}

/* ===== 字段取值（兼容蛇形/驼峰） ===== */
function fOrderStatus(item) { return String(item.order_status ?? item.orderStatus ?? item.status ?? '') }
function fRefundStatus(item) { return String(item.refund_status ?? item.refundStatus ?? '0') }
function fSourceType(item) { return String(item.source_type ?? item.sourceType ?? '0') }
function fPrepStatus(item) { return String(item.prep_status ?? item.prepStatus ?? '0') }
function fEnterpriseAudit(item) { return String(item.enterprise_audit_status ?? item.enterpriseAuditStatus ?? '0') }
function fFinanceAudit(item) { return String(item.finance_audit_status ?? item.financeAuditStatus ?? '0') }
function fOrderId(item) { return item.order_id || item.orderId }

/* ===== 订单双审（UI 开关 与 Web 端对齐） ===== */
const auditLoadingMap = reactive({}) // key: `${orderId}:${'e'|'f'}` → bool loading
function getAuditLoading(orderId, type) { return auditLoadingMap[`${orderId}:${type}`] || false }
function setAuditLoading(orderId, type, v) { auditLoadingMap[`${orderId}:${type}`] = !!v }
function canShowAuditRow(item) { return canShowEnterpriseAuditSwitch(item) || canShowFinanceAuditSwitch(item) }
function canShowEnterpriseAuditSwitch(item) {
  if (fOrderStatus(item) === '4' || fOrderStatus(item) === '5') return false
  if (isRefundLocked(item)) return false
  // 财务审核通过后，企业审开关灰掉即可，隐藏更清爽；用户需要关闭时先关财审
  if (fFinanceAudit(item) === '1') return false
  return checkPermi('business:sales:enterpriseAudit') || checkPermi('business:order:enterpriseAudit') || checkPermi('business:sales:edit') || checkPermi('*')
}
function canShowFinanceAuditSwitch(item) {
  if (fOrderStatus(item) === '4' || fOrderStatus(item) === '5') return false
  if (isRefundLocked(item)) return false
  // 与 Web 端 v-hasPermi 对齐：仅拥有财务审核权限才显示开关（'*:*:*' 超管标识由 checkPermi 内部放行）
  return checkPermi(['business:sales:financeAudit', 'business:order:financeAudit'])
}
async function handleEnterpriseAuditChange(item, newValue) {
  const orderId = fOrderId(item)
  const action = newValue ? 'open' : 'close'
  const tip = newValue ? '确定要通过企业审核吗？' : '确定要撤销企业审核吗？（订单将回到待确认状态）'
  setAuditLoading(orderId, 'e', true)
  try {
    await new Promise((resolve, reject) => {
      uni.showModal({
        title: '企业审核', content: tip, confirmText: '确定', cancelText: '取消',
        success: (r) => { if (r.confirm) resolve(); else reject(new Error('cancel')) },
        fail: () => reject(new Error('cancel'))
      })
    })
    await enterpriseAudit(orderId, action)
    // 成功：本地同步字段，避免重新请求
    if (item.enterprise_audit_status !== undefined) item.enterprise_audit_status = newValue ? '1' : '0'
    if (item.enterpriseAuditStatus !== undefined) item.enterpriseAuditStatus = newValue ? '1' : '0'
    // 企业审关闭后，财务审自动置 0（与后端逻辑一致）
    if (!newValue) {
      if (item.finance_audit_status !== undefined) item.finance_audit_status = '0'
      if (item.financeAuditStatus !== undefined) item.financeAuditStatus = '0'
    }
    uni.$u.toast(newValue ? '企业审核已通过' : '企业审核已撤销')
  } catch (e) {
    // 取消或失败：不做字段回滚（因为我们用的是 :checked 取 item 原始值，而不是 v-model 直接写回）
    if (e && e.message !== 'cancel') uni.$u.toast(e.message || '操作失败')
  } finally {
    setAuditLoading(orderId, 'e', false)
  }
}
async function handleFinanceAuditChange(item, newValue) {
  const orderId = fOrderId(item)
  if (fEnterpriseAudit(item) !== '1' && newValue) {
    uni.$u.toast('请先通过企业审核')
    return
  }
  const action = newValue ? 'open' : 'close'
  const tip = newValue ? '确定要通过财务审核吗？通过后订单将进入出库流程' : '确定要撤销财务审核吗？'
  setAuditLoading(orderId, 'f', true)
  try {
    await new Promise((resolve, reject) => {
      uni.showModal({
        title: '财务审核', content: tip, confirmText: '确定', cancelText: '取消',
        success: (r) => { if (r.confirm) resolve(); else reject(new Error('cancel')) },
        fail: () => reject(new Error('cancel'))
      })
    })
    const ret = await financeAudit(orderId, action)
    if (item.finance_audit_status !== undefined) item.finance_audit_status = newValue ? '1' : '0'
    if (item.financeAuditStatus !== undefined) item.financeAuditStatus = newValue ? '1' : '0'
    const hint = ret && ret.msg && ret.msg !== '操作成功' ? ret.msg : (newValue ? '财务审核已通过' : '财务审核已撤销')
    uni.$u.toast(hint)
  } catch (e) {
    if (e && e.message !== 'cancel') uni.$u.toast(e.message || '操作失败')
  } finally {
    setAuditLoading(orderId, 'f', false)
  }
}

/** 退单进行中或订单已退款终结时锁定编辑/取消/审核 */
function isRefundLocked(item) {
  return ['1', '2'].includes(fRefundStatus(item)) || fOrderStatus(item) === '5'
}

/* ===== 操作按钮显隐（对齐 Web 端 order/index.vue L108-113） ===== */
function canEditOrder(item) {
  return fSourceType(item) === '0' && fEnterpriseAudit(item) === '0' && fFinanceAudit(item) === '0' && fOrderStatus(item) !== '4' && fPrepStatus(item) !== '1' && !isRefundLocked(item)
}
function canCancelOrder(item) {
  const os = fOrderStatus(item)
  return os !== '4' && os !== '5' && !isRefundLocked(item) && fEnterpriseAudit(item) === '0' && fFinanceAudit(item) === '0' && (fSourceType(item) !== '0' || (!item.has_trace && !item.hasTrace && fPrepStatus(item) !== '1'))
}
function canRefundOrder(item) {
  const os = fOrderStatus(item)
  // 双开（企业+财务均审核）才可退单：退单=对已生效交易的冲销；未生效订单走取消
  return fSourceType(item) === '0' && os !== '4' && os !== '5' && !['1', '2'].includes(fRefundStatus(item)) && fEnterpriseAudit(item) === '1' && fFinanceAudit(item) === '1'
}
/** 部分审核态（企业已审、财务未审）：未生效不可退，仅作灰字提示 */
function isRefundHint(item) {
  const os = fOrderStatus(item)
  return fSourceType(item) === '0' && os !== '4' && os !== '5' && !['1', '2'].includes(fRefundStatus(item)) && fEnterpriseAudit(item) === '1' && fFinanceAudit(item) !== '1'
}
function refundHintText() {
  return '订单未生效（企业已审、财务未审），不可退单：请先完成财务审核，或关闭企业审核后取消订单'
}
function showRefundHint() {
  uni.$u.toast(refundHintText())
}
function canWithdrawRefund(item) {
  return ['1', '2'].includes(fRefundStatus(item))
}
function canRefundAudit(item) {
  return ['1', '2'].includes(fRefundStatus(item))
}
function canReorder(item) {
  return fOrderStatus(item) === '5' && fSourceType(item) === '0'
}
function hasAnyAction(item) {
  return (canEditOrder(item) && checkPermi('business:sales:edit'))
    || (canRefundOrder(item) && checkPermi('business:order:refund'))
    || (isRefundHint(item) && checkPermi('business:order:refund'))
    || (canWithdrawRefund(item) && checkPermi('business:order:refund'))
    || (canRefundAudit(item) && checkPermi('business:order:refundAudit'))
    || (canReorder(item) && checkPermi('business:sales:add'))
    || (canCancelOrder(item) && checkPermi('business:order:cancel'))
}

/* ===== 状态标签（退单状态优先） ===== */
function getStatusTagText(item) {
  const rs = fRefundStatus(item)
  if (rs === '1') return '退单申请中'
  if (rs === '2') return '退单审核中'
  const os = fOrderStatus(item)
  if (os === '5') return `已退款 ¥${Number(item.refund_amount ?? item.refundAmount ?? 0).toFixed(2)}`
  if (rs === '4') return '部分退款'
  return getOrderStatusName(os)
}
function getStatusTagClass(item) {
  const rs = fRefundStatus(item)
  if (rs === '1' || rs === '2') return 'status-refund'
  const os = fOrderStatus(item)
  if (os === '5') return 'status-4'
  if (rs === '4') return 'status-refund'
  return 'status-' + os
}

/* ===== 编辑 ===== */
function goEdit(item) {
  uni.navigateTo({ url: `/pages/business/order/edit?orderId=${fOrderId(item)}` })
}

/* ===== 退单申请：先请求换算数据成功后再打开弹窗 ===== */
const refundApplyOpen = ref(false)
const refundCalcLoading = ref(false)
const refundCalc = ref({})
const refundSubmitting = ref(false)
const refundApplyForm = reactive({ orderId: null, refundAmount: 0, refundReason: '' })

// 退单品项勾选/步进（铁律3：退某几项不退某几项，铁律4：退款=Σ退数量×实付单价）
function toggleRefundItem(ri) {
  if ((ri.refundableQuantity || 0) <= 0) return
  ri._checked = !ri._checked
  if (ri._checked && !(Number(ri.refundQuantity) > 0)) {
    ri.refundQuantity = ri.refundableQuantity
  }
}
function stepRefundQty(ri, delta) {
  const max = Number(ri.refundableQuantity) || 0
  let v = Number(ri.refundQuantity) || 0
  v = Math.max(0, Math.min(max, v + delta))
  ri.refundQuantity = v
}
const refundSelectedAmount = computed(() => {
  const items = refundCalc.value.items || []
  return items.reduce((sum, ri) => sum + (ri._checked ? (Number(ri.refundQuantity) || 0) * (Number(ri.unitPrice) || 0) : 0), 0)
})

function handleRefundApply(item) {
  refundApplyForm.orderId = fOrderId(item)
  refundApplyForm.refundAmount = 0
  refundApplyForm.refundReason = ''
  refundCalc.value = {}
  refundCalcLoading.value = true
  uni.showLoading({ title: '计算中', mask: true })
  calcRefund(fOrderId(item)).then(res => {
    const d = res.data ?? res ?? {}
    // 默认全退：预填全部可退数量并勾选
    if (Array.isArray(d.items)) {
      d.items = d.items.map(it => ({ ...it, _checked: (it.refundableQuantity || 0) > 0, refundQuantity: it.refundableQuantity || 0 }))
    }
    refundCalc.value = d
    refundApplyForm.refundAmount = Number(d.calcAmount || 0)
    refundApplyOpen.value = true
  }).catch(() => {
    // 错误提示由 request 拦截器统一弹出，失败时不打开弹窗
  }).finally(() => {
    refundCalcLoading.value = false
    uni.hideLoading()
  })
}

function submitRefundApply() {
  if (!refundApplyForm.refundReason || !refundApplyForm.refundReason.trim()) {
    return uni.$u.toast('请填写退单原因')
  }
  // 开单订单：按勾选品项+退数量提交（部分退/整单退统一走明细行）
  const items = (refundCalc.value.items || [])
    .filter(ri => ri._checked && (Number(ri.refundQuantity) || 0) > 0)
    .map(ri => ({ orderItemId: ri.orderItemId, refundQuantity: Number(ri.refundQuantity) }))
  if ((refundCalc.value.sourceType ?? '0') === '0') {
    if (items.length === 0) {
      return uni.$u.toast('请勾选退单品项并填写退数量')
    }
    if (refundSelectedAmount.value <= 0) {
      return uni.$u.toast('本次退款金额必须大于0')
    }
    refundSubmitting.value = true
    applyRefund({ orderId: refundApplyForm.orderId, items, refundReason: refundApplyForm.refundReason }).then(() => {
      uni.$u.toast('退单申请已提交，请等待企业审核与财务审核')
      refundApplyOpen.value = false
      getList(true)
    }).finally(() => {
      refundSubmitting.value = false
    })
    return
  }
  // 还款/操作订单：仅金额
  const amount = Number(refundApplyForm.refundAmount)
  if (!amount || amount <= 0) {
    return uni.$u.toast('退款金额必须大于0')
  }
  if (amount > Number(refundCalc.value.receivedAmount || 0) + 0.001) {
    return uni.$u.toast('退款金额不能超过已收金额')
  }
  refundSubmitting.value = true
  applyRefund({ orderId: refundApplyForm.orderId, refundAmount: amount, refundReason: refundApplyForm.refundReason }).then(() => {
    uni.$u.toast('退单申请已提交，请等待企业审核与财务审核')
    refundApplyOpen.value = false
    getList(true)
  }).finally(() => {
    refundSubmitting.value = false
  })
}

/* ===== 撤回退单 ===== */
function handleRefundCancel(item) {
  getSalesOrder(fOrderId(item)).then(res => {
    const refund = res.data?.refund
    if (!refund) return uni.$u.toast('退单记录不存在')
    uni.showModal({
      title: '撤回退单',
      content: '确认撤回该退单申请？撤回后订单恢复正常状态。',
      success: async (modalRes) => {
        if (modalRes.confirm) {
          await cancelRefund(refund.refundId)
          uni.$u.toast('退单已撤回')
          getList(true)
        }
      }
    })
  })
}

/* ===== 退单审核：'1'企业一审 / '2'财务终审 ===== */
const refundAuditOpen = ref(false)
const refundAuditSubmitting = ref(false)
const refundAuditForm = reactive({ refundId: null, orderNo: '', applyBy: '', receivedAmount: 0, consumedAmount: 0, calcAmount: 0, refundAmount: 0, refundReason: '', finalAmount: 0, items: [] })

function handleRefundAudit(item) {
  getSalesOrder(fOrderId(item)).then(res => {
    const order = res.data ?? res ?? {}
    const refund = order.refund
    if (!refund) return uni.$u.toast('退单记录不存在')
    if (fRefundStatus(item) === '1') {
      // 企业审核：一审确认
      uni.showModal({
        title: '企业审核确认',
        content: `确认企业审核通过该退单申请？\n订单号：${order.orderNo}\n申请退款金额：¥${Number(refund.refundAmount || 0).toFixed(2)}\n\n通过后进入财务审核（终审）。`,
        success: async (modalRes) => {
          if (modalRes.confirm) {
            await refundEnterpriseAudit(refund.refundId)
            uni.$u.toast('企业审核已通过，等待财务审核')
            getList(true)
          }
        }
      })
    } else if (fRefundStatus(item) === '2') {
      Object.assign(refundAuditForm, {
        refundId: refund.refundId,
        orderNo: order.orderNo || '',
        applyBy: refund.applyBy || refund.apply_by || '',
        receivedAmount: Number(refund.receivedAmount || 0),
        consumedAmount: Number(refund.consumedAmount || 0),
        calcAmount: Number(refund.calcAmount || 0),
        refundAmount: Number(refund.refundAmount || 0),
        refundReason: refund.refundReason || refund.refund_reason || '',
        finalAmount: Number(refund.refundAmount || 0),
        items: refund.items || []
      })
      refundAuditOpen.value = true
    }
  })
}

function submitRefundFinanceAudit() {
  const finalAmount = Number(refundAuditForm.finalAmount)
  if (!finalAmount || finalAmount <= 0) {
    return uni.$u.toast('最终退款金额必须大于0')
  }
  if (finalAmount > Number(refundAuditForm.receivedAmount || 0) + 0.001) {
    return uni.$u.toast('最终退款金额不能超过已收金额')
  }
  uni.showModal({
    title: '退款生效确认',
    content: `确认退款生效？\n最终退款金额：¥${finalAmount.toFixed(2)}\n退款生效后订单立即终结、套餐作废，不可恢复！`,
    confirmColor: '#F53F3F',
    success: async (modalRes) => {
      if (modalRes.confirm) {
        refundAuditSubmitting.value = true
        try {
          await refundFinanceAudit(refundAuditForm.refundId, finalAmount)
          uni.$u.toast('退款已生效，订单已终结')
          refundAuditOpen.value = false
          getList(true)
        } finally {
          refundAuditSubmitting.value = false
        }
      }
    }
  })
}

/* ===== 重新开单 ===== */
function handleReorder(item) {
  uni.showModal({
    title: '重新开单',
    content: '确认基于该订单重新开单？\n将复制原单客户/套餐信息生成新订单（原单号-R序号），付款明细需重新填写。',
    success: async (modalRes) => {
      if (modalRes.confirm) {
        try {
          const res = await reorder(fOrderId(item))
          const newNo = res.data ?? res.newOrderNo ?? ''
          uni.$u.toast(`重新开单成功，新单号：${newNo}，请前往编辑完善并审核`)
          getList(true)
        } catch (e) {
          uni.$u.toast(e.message || '重新开单失败')
        }
      }
    }
  })
}

onMounted(() => {
  dictStore.loadDict('biz_source_type'); loadPaymentMethods(); loadEnterpriseOptions(); loadStoreOptions(); loadEmployeeOptions()
  deptTreeSelect().then(res => { deptOptions.value = flattenDeptTree(res.data || []) })
  getList(true)
})

onShow(() => {
  getList(true)
})
</script>

<style lang="scss" scoped>
page { background-color: #F5F7FA; height: 100%; overflow: hidden; }
.order-container { display: flex; flex-direction: column; height: 100%; overflow: hidden; padding: 0 24rpx;
  :deep(.u-popup) { flex: none !important; }
}

.search-section { flex-shrink: 0; padding: 20rpx 24rpx; margin-left: -24rpx; margin-right: -24rpx; background: linear-gradient(180deg, #3D6DF7 0%, #4A7AEF 100%); }
.search-box { display: flex; align-items: center; background: #fff; border-radius: 36rpx; padding: 0 8rpx 0 28rpx; height: 72rpx; gap: 12rpx; box-sizing: border-box; }
.search-input { flex: 1; font-size: 28rpx; color: #1D2129; height: 72rpx; min-width: 0; }
.search-placeholder { color: #86909C; font-size: 28rpx; }
.clear-btn { flex-shrink: 0; padding: 8rpx; display: flex; align-items: center; }
.filter-btn { flex-shrink: 0; display: flex; align-items: center; justify-content: center; gap: 4rpx; height: 56rpx; padding: 0 22rpx; background: #E8F0FE; border-radius: 28rpx;
  text { font-size: 26rpx; color: #3D6DF7; font-weight: 500; white-space: nowrap; }
  .icon-rotate { transform: rotate(180deg); transition: transform 0.3s ease; }
}

.active-filters { flex-shrink: 0; padding: 12rpx 24rpx 16rpx; margin-left: -24rpx; margin-right: -24rpx; background: linear-gradient(180deg, #4A7AEF 0%, #F5F7FA 100%); }
.filter-scroll { white-space: nowrap; }
.filter-tags { display: inline-flex; gap: 16rpx; padding: 16rpx 0; }
.filter-tag { display: inline-flex; align-items: center; gap: 8rpx; padding: 10rpx 20rpx; background: rgba(255,255,255,0.2); border-radius: 28rpx; font-size: 24rpx; color: #fff;
  &.active { background: #fff; color: #3D6DF7; }
}

.popup-content { padding: 30rpx; background: #fff; }
.popup-title { font-size: 32rpx; font-weight: 600; color: #1D2129; margin-bottom: 30rpx; }
.form-item { margin-bottom: 30rpx; }
.form-label { font-size: 28rpx; color: #1D2129; font-weight: 500; margin-bottom: 16rpx; }
.form-select { display: flex; justify-content: space-between; align-items: center; padding: 20rpx 24rpx; background: #F5F7FA; border-radius: 8rpx; }
.selected-text { font-size: 26rpx; color: #1D2129; }
.placeholder-text { font-size: 26rpx; color: #C9CDD4; }

/* 归属/员工选择弹窗 */
.attr-select-popup { background: #fff; border-radius: 20rpx 20rpx 0 0; max-height: 80vh; }
.attr-popup-header { display: flex; justify-content: space-between; align-items: center; padding: 28rpx; border-bottom: 1rpx solid #F2F3F5; }
.attr-popup-close { padding: 8rpx; }
.attr-popup-body { padding: 20rpx 28rpx; max-height: 60vh; overflow-y: auto; }
.attr-search-bar { margin-bottom: 16rpx; }
.attr-list { display: flex; flex-direction: column; gap: 12rpx; max-height: 52vh; }
.attr-option { display: flex; justify-content: space-between; align-items: center; padding: 20rpx 24rpx; background: #F7F8FA; border-radius: 12rpx; }
/* 未选中圆圈：uview-plus 图标库无 circle 图标，用样式绘制，避免显示英文 */
.radio-empty { width: 20px; height: 20px; border: 2px solid #C9CCD4; border-radius: 50%; box-sizing: border-box; flex-shrink: 0; }
.attr-name { font-size: 28rpx; font-weight: 500; color: #1D2129; }
.form-options { display: flex; flex-wrap: wrap; gap: 16rpx; }
.option-tag { padding: 14rpx 28rpx; background: #F5F7FA; border-radius: 8rpx; font-size: 26rpx; color: #4E5969; border: 2rpx solid transparent;
  &.active { background: #E8F0FE; color: #3D6DF7; border-color: #3D6DF7; }
}
.popup-actions { display: flex; gap: 20rpx; margin-top: 40rpx; padding-top: 30rpx; border-top: 1rpx solid #E5E6EB; .u-button { flex: 1; } }

.list-scroll { flex: 1; overflow: hidden; padding: 20rpx 0; }
.card-list { display: flex; flex-direction: column; gap: 20rpx; }

.order-card { background: #fff; border-radius: 16rpx; padding: 28rpx; box-shadow: 0 2rpx 12rpx rgba(61,109,247,0.06);
  &:active { transform: scale(0.98); opacity: 0.9; }
}
.card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20rpx; }

.header-left { display: flex; align-items: center; gap: 12rpx; flex: 1; min-width: 0;
  .order-no { font-size: 28rpx; font-weight: 600; color: #1D2129; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
}
.status-tag { padding: 6rpx 16rpx; border-radius: 6rpx; font-size: 22rpx; font-weight: 500; flex-shrink: 0;
  &.status-0 { background: #FFF7E8; color: #FF7D00; }
  &.status-1 { background: #E8F0FE; color: #3D6DF7; }
  &.status-2 { background: #E8FFEA; color: #00B42A; }
  &.status-4 { background: #F2F3F5; color: #86909C; }
  &.status-refund { background: #FFF7E8; color: #FF7D00; }
}

.card-body { padding: 20rpx 0; border-top: 1rpx solid #F2F3F5; }
.card-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 14rpx; padding-top: 16rpx; border-top: 1rpx solid #F2F3F5; margin-top: 16rpx; }
.action-btn { padding: 10rpx 24rpx; border-radius: 8rpx; font-size: 26rpx; font-weight: 500;
  &.cancel { color: #F53F3F; background: #FFF2F0; }
  &.edit { color: #3D6DF7; background: #E8F0FE; }
  &.refund { color: #FF7D00; background: #FFF7E8; }
  &.disabled { color: #C9CDD4; background: #F2F3F5; }
  &.audit { color: #00B42A; background: #E8FFEA; }
  &.reorder { color: #3D6DF7; background: #E8F0FE; }
}
.info-row { display: flex; margin-bottom: 16rpx; &:last-child { margin-bottom: 0; } }
.info-item { flex: 1; display: flex; align-items: center; gap: 12rpx;
  .label { font-size: 24rpx; color: #86909C; min-width: 60rpx; }
  .value { font-size: 26rpx; color: #1D2129;
    &.amount { color: #FF6B35; font-weight: 600; font-size: 30rpx; }
  }
}
.picker-placeholder { position: fixed; height: 0; overflow: hidden; }

/* ===== 退单弹窗 ===== */
.refund-popup { padding: 30rpx 30rpx calc(30rpx + env(safe-area-inset-bottom)); background: #fff; max-height: 75vh; overflow-y: auto; box-sizing: border-box; }
.refund-title { font-size: 32rpx; font-weight: 600; color: #1D2129; margin-bottom: 24rpx; }
.refund-info-card { background: #F5F7FA; border-radius: 12rpx; padding: 20rpx 24rpx; margin-bottom: 24rpx; }
.refund-info-row { display: flex; justify-content: space-between; align-items: center; padding: 10rpx 0;
  .ri-label { font-size: 26rpx; color: #86909C; }
  .ri-value { font-size: 26rpx; color: #1D2129; font-weight: 500; max-width: 60%;
    &.primary { color: #3D6DF7; font-weight: 600; }
    &.reason-text { font-weight: 400; text-align: right; }
  }
  &.reason-row { align-items: flex-start; }
}
.refund-items { background: #FAFBFC; border-radius: 12rpx; padding: 20rpx 24rpx; margin-bottom: 24rpx; }
.ri-items-title { font-size: 24rpx; color: #86909C; margin-bottom: 12rpx; }
.ri-item-row { display: flex; align-items: flex-start; padding: 12rpx 0; border-bottom: 1rpx solid #F2F3F5;
  .ri-item-check { width: 44rpx; height: 44rpx; display: flex; align-items: center; justify-content: center; margin-right: 12rpx; }
  .ri-item-main { flex: 1; }
  .ri-item-line { display: flex; align-items: center; justify-content: space-between; min-height: 44rpx; }
  .ri-item-name { flex: 1; font-size: 26rpx; color: #1D2129; }
  .ri-item-sub { flex: 1; font-size: 22rpx; color: #86909C; }
  .ri-item-amt { font-size: 26rpx; color: #FF7D00; font-weight: 500; margin-left: 12rpx; }
  .ri-item-qty { display: flex; align-items: center; margin-left: 12rpx;
    .qty-btn { width: 48rpx; height: 48rpx; line-height: 48rpx; text-align: center; background: #F2F3F5; border-radius: 8rpx; font-size: 28rpx; color: #1D2129; }
    .qty-input { width: 88rpx; height: 48rpx; line-height: 48rpx; text-align: center; background: #FFF; border: 1rpx solid #E5E6EB; border-radius: 8rpx; margin: 0 8rpx; font-size: 26rpx; }
  }
}
.refund-form-item { margin-bottom: 24rpx; }
.refund-form-label { font-size: 26rpx; color: #1D2129; font-weight: 500; margin-bottom: 12rpx;
  text { color: #F53F3F; margin-right: 4rpx; }
}
.refund-amount-row { display: flex; align-items: center; gap: 16rpx; }
.refund-amount-input { flex: 1; height: 72rpx; background: #F5F7FA; border-radius: 8rpx; padding: 0 24rpx; font-size: 28rpx; color: #1D2129; }
.refund-max-btn { flex-shrink: 0; padding: 12rpx 20rpx; background: #E8F0FE; color: #3D6DF7; border-radius: 8rpx; font-size: 24rpx; }
/* 固定高度+内部滚动：内容多长都不会把底部按钮顶出可视区 */
.refund-reason-input { width: 100%; height: 200rpx; min-height: 200rpx; max-height: 200rpx; overflow-y: auto; background: #F5F7FA; border-radius: 8rpx; padding: 16rpx 24rpx; font-size: 26rpx; color: #1D2129; box-sizing: border-box; }
.refund-warn { background: #FFF7E8; color: #FF7D00; font-size: 24rpx; border-radius: 8rpx; padding: 16rpx 20rpx; margin-bottom: 24rpx; }
/* 吸底按钮：弹窗内容超出滚动时始终可见 */
.refund-actions { position: sticky; bottom: 0; z-index: 2; display: flex; gap: 20rpx; background: #fff; padding-top: 20rpx; .u-button { flex: 1; } }

/* ===== 订单双审开关行 ===== */
.audit-row { display: flex; gap: 32rpx; padding: 20rpx 0 4rpx; border-top: 1rpx solid #F0F1F5; margin-top: 16rpx; }
.audit-col { display: flex; align-items: center; gap: 12rpx; flex: 1; }
.audit-label { font-size: 26rpx; color: #4E5969; }
</style>
